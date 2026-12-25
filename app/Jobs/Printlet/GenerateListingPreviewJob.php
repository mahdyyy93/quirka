<?php

namespace App\Jobs\Printlet;

use App\Contracts\PrintletClient;
use App\Models\CatalogCountry;
use App\Models\ListingPreview;
use App\Models\ListingVariant;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletConfig;
use App\Services\Printlet\PrintletOperations;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Requests Printlet's mockup for a listing variant (createPreview) using only catalog placement
 * presets and the validated artwork, then follows it to completion.
 */
class GenerateListingPreviewJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    /** Error codes meaning Printlet would refuse to print this artwork on this product. */
    public const UNPRINTABLE_CODES = ['artwork_dpi_too_low'];

    public int $tries = 6;

    public function __construct(public readonly int $listingVariantId) {}

    public function handle(PrintletClient $client, PrintletOperations $operations, PrintletConfig $config): void
    {
        $variant = ListingVariant::with(['catalogVariant', 'listing.design', 'listing.catalogProduct', 'listing.printAreas.printArea', 'listing.printAreas.technique'])->find($this->listingVariantId);

        if (! $variant || $variant->preview?->status === 'ready') {
            return;
        }

        $design = $variant->listing->design;

        if (! $design->printlet_artwork_id || $design->artwork_status !== 'ready') {
            return;
        }

        $preview = ListingPreview::firstOrCreate(['listing_variant_id' => $variant->id]);

        try {
            $country = CatalogCountry::where('code', $config->countryCode)->firstOrFail();
            $configuration = $this->configuration($variant);

            $remote = $operations->run(
                $preview,
                'createPreview',
                $configuration,
                fn (string $key) => $client->createPreview($key, $country->printlet_id, $configuration, wait: 15),
                fn ($remote) => $remote->id,
            );

            $preview->update(['printlet_preview_id' => $remote->id, 'status' => $remote->status]);
            // Accepted, so the artwork is now good enough for this product.
            $variant->listing->update(['print_check_error' => null]);

            RefreshListingPreviewJob::dispatch($preview->id)->delay($remote->isTerminal() ? 0 : 5);
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, function (PrintletException $e) use ($preview, $variant) {
                $preview->update(['status' => 'failed', 'error' => $e->getMessage()]);

                if (in_array($e->errorCode, self::UNPRINTABLE_CODES, true)) {
                    $variant->listing->update(['print_check_error' => Str::limit($e->getMessage(), 490)]);
                }
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function configuration(ListingVariant $variant): array
    {
        $listing = $variant->listing;
        $design = $listing->design;
        $product = $listing->catalogProduct;
        $artwork = ['id' => $design->printlet_artwork_id, 'revision' => (int) $design->artwork_revision];

        return array_filter([
            'variant' => ['id' => $variant->catalogVariant->printlet_id, 'revision' => $variant->catalogVariant->revision],
            'phone_model' => $product->requires_phone_model ? ($product->phone_models[0] ?? null) : null,
            'print_areas' => $listing->printAreas->map(fn ($area) => [
                'print_area' => ['id' => $area->printArea->printlet_id, 'revision' => $area->printArea->revision],
                'technique' => ['id' => $area->technique->printlet_id, 'revision' => $area->technique->revision],
                'placement_preset' => $area->placement_preset,
                'artwork' => $artwork,
            ])->values()->all(),
        ], fn ($value) => $value !== null);
    }
}
