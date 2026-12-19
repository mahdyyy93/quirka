<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Printlet's configurator-equivalent mockup for one listing variant. Printlet's mockup URLs are signed
 * and expire, so the images are copied to local storage when the preview is ready.
 *
 * @property array<int, string>|null $mockup_paths
 */
class ListingPreview extends Model
{
    protected $fillable = ['listing_variant_id', 'printlet_preview_id', 'status', 'mockup_paths', 'error'];

    protected function casts(): array
    {
        return ['mockup_paths' => 'array'];
    }

    /**
     * @return BelongsTo<ListingVariant, $this>
     */
    public function listingVariant(): BelongsTo
    {
        return $this->belongsTo(ListingVariant::class);
    }

    /** Public disk holding the copied mockups. */
    public static function disk(): string
    {
        return config('filesystems.public_media');
    }

    public function isReady(): bool
    {
        return $this->status === 'ready' && ! empty($this->mockup_paths);
    }

    /**
     * @return list<string>
     */
    public function mockupUrls(): array
    {
        return array_values(array_map(fn (string $path) => Storage::disk(self::disk())->url($path), $this->mockup_paths ?? []));
    }
}
