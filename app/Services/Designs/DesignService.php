<?php

namespace App\Services\Designs;

use App\Enums\DesignStatus;
use App\Jobs\Printlet\GenerateListingPreviewJob;
use App\Jobs\Printlet\UploadDesignArtworkJob;
use App\Models\Design;
use App\Models\DesignStatusHistory;
use App\Models\User;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Imagick;

class DesignService
{
    public const MAX_BYTES = 25 * 1024 * 1024;

    public const MAX_DIMENSION = 10000;

    public const PREVIEW_WIDTH = 1200;

    /** @var list<string> */
    public const ALLOWED_MIMES = ['image/png', 'image/jpeg', 'image/webp'];

    /**
     * Store an artist's untouched original and a web preview as a draft design.
     *
     * @param  array{title: string, description?: ?string}  $data
     */
    public function create(User $artist, UploadedFile $file, array $data): Design
    {
        [$width, $height, $mime] = $this->inspect($file);

        $extension = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][$mime];
        $originalPath = 'designs/'.Str::uuid().'.'.$extension;
        $previewPath = 'design-previews/'.Str::uuid().'.jpg';

        Storage::disk(Design::disk())->putFileAs(dirname($originalPath), $file, basename($originalPath));
        Storage::disk(Design::previewDisk())->put($previewPath, $this->renderPreview($file->getRealPath()));

        return DB::transaction(function () use ($artist, $data, $originalPath, $previewPath, $mime, $width, $height, $file) {
            $design = Design::create([
                'user_id' => $artist->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'original_path' => $originalPath,
                'preview_path' => $previewPath,
                'mime' => $mime,
                'width' => $width,
                'height' => $height,
                'bytes' => $file->getSize(),
                'rights_attested_at' => now(),
                'status' => DesignStatus::DRAFT,
            ]);

            $this->recordHistory($design, null, DesignStatus::DRAFT, $artist);

            return $design;
        });
    }

    /**
     * The slug is left alone so links to the design keep working.
     *
     * @param  array{title: string, description: ?string}  $data
     */
    public function updateDetails(Design $design, array $data): Design
    {
        $design->update(['title' => $data['title'], 'description' => $data['description']]);

        return $design;
    }

    /**
     * Take a design off sale without losing its approval or products.
     */
    public function deactivate(Design $design): void
    {
        $design->update(['deactivated_at' => now()]);
    }

    public function reactivate(Design $design): void
    {
        $design->update(['deactivated_at' => null]);
    }

    /**
     * Soft delete: files and listings are kept because past and pending orders refer to them.
     */
    public function delete(Design $design): void
    {
        $design->delete();
    }

    public function submit(Design $design, User $actor): Design
    {
        $design = $this->transition($design, DesignStatus::SUBMITTED, $actor);

        if (app(PrintletConfig::class)->isConfigured() && ! in_array($design->artwork_status, ['processing', 'ready'], true)) {
            UploadDesignArtworkJob::dispatch($design->id)->afterCommit();
        }

        return $design;
    }

    public function approve(Design $design, User $actor): Design
    {
        abort_unless($actor->can('designs.moderate'), 403);

        $design = $this->transition($design, DesignStatus::APPROVED, $actor);

        if (app(PrintletConfig::class)->isConfigured()) {
            $design->listings()->with('variants')->get()->each(function ($listing) {
                $default = $listing->variants->first();

                if ($default) {
                    GenerateListingPreviewJob::dispatch($default->id)->afterCommit();
                }
            });
        }

        return $design;
    }

    public function reject(Design $design, User $actor, string $reason): Design
    {
        abort_unless($actor->can('designs.moderate'), 403);

        return $this->transition($design, DesignStatus::REJECTED, $actor, $reason);
    }

    protected function transition(Design $design, DesignStatus $to, User $actor, ?string $notes = null): Design
    {
        return DB::transaction(function () use ($design, $to, $actor, $notes) {
            $design = Design::query()->lockForUpdate()->findOrFail($design->id);
            $from = $design->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "A {$from->label()} design cannot become {$to->label()}.",
                ]);
            }

            $design->update([
                'status' => $to,
                'rejection_reason' => $to === DesignStatus::REJECTED ? $notes : null,
            ]);

            $this->recordHistory($design, $from, $to, $actor, $notes);

            return $design;
        });
    }

    protected function recordHistory(Design $design, ?DesignStatus $from, DesignStatus $to, User $actor, ?string $notes = null): void
    {
        DesignStatusHistory::create([
            'design_id' => $design->id,
            'actor_id' => $actor->id,
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    /**
     * @return array{0: int, 1: int, 2: string} width, height, mime
     */
    protected function inspect(UploadedFile $file): array
    {
        $info = @getimagesize($file->getRealPath());
        $mime = $info['mime'] ?? null;

        if (! $info || ! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages(['file' => 'The design must be a PNG, JPEG or WebP image.']);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => 'The design must be 25 MB or smaller.']);
        }

        if ($info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION) {
            throw ValidationException::withMessages(['file' => 'The design must be at most 10000 × 10000 pixels.']);
        }

        return [$info[0], $info[1], $mime];
    }

    protected function renderPreview(string $path): string
    {
        if (class_exists(Imagick::class)) {
            $image = new Imagick;
            $image->readImage($path.'[0]');
            $image->setImageBackgroundColor('white');
            $image = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
            $image->thumbnailImage(self::PREVIEW_WIDTH, 0);
            $image->setImageFormat('jpeg');
            $image->setImageCompressionQuality(82);
            $blob = $image->getImageBlob();
            $image->clear();

            return $blob;
        }

        $source = imagecreatefromstring((string) file_get_contents($path));
        $scaled = $source === false ? false : imagescale($source, self::PREVIEW_WIDTH);
        if ($scaled === false) {
            throw ValidationException::withMessages(['file' => 'The image could not be processed.']);
        }

        ob_start();
        imagejpeg($scaled, null, 82);

        return (string) ob_get_clean();
    }
}
