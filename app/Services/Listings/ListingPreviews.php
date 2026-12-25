<?php

namespace App\Services\Listings;

use App\Jobs\Printlet\GenerateListingPreviewJob;
use App\Models\Listing;
use App\Models\ListingPreview;
use App\Models\ListingVariant;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Support\Collection;

/**
 * Mockups of a listing, one per colour: sizes of the same colour share it.
 */
class ListingPreviews
{
    public function __construct(private readonly PrintletConfig $config) {}

    /**
     * Ask Printlet for a mockup of every colour on sale that has none yet. Does nothing until
     * Printlet has validated the artwork.
     *
     * @param  bool  $retry  Also ask again for colours whose request failed or never finished.
     */
    public function request(Listing $listing, bool $retry = false): void
    {
        if (! $this->config->isConfigured() || $listing->design()->value('artwork_status') !== 'ready') {
            return;
        }

        foreach ($this->byColor($listing) as $variants) {
            $previews = $variants->pluck('preview')->filter();

            if ($previews->contains(fn (ListingPreview $preview) => $preview->status === 'ready')
                || (! $retry && $previews->isNotEmpty())) {
                continue;
            }

            // One request per colour, on its first size; rows left on other sizes are dropped.
            $variant = $variants->first();

            $previews->where('listing_variant_id', '!=', $variant->id)->each->delete();

            // Recorded before the job runs, so asking twice does not send two requests.
            ListingPreview::updateOrCreate(['listing_variant_id' => $variant->id], ['status' => 'queued', 'error' => null]);

            GenerateListingPreviewJob::dispatch($variant->id)->afterCommit();
        }
    }

    /**
     * @return array<int, array{color: string, url: ?string, failed: bool, pending: bool, error: ?string}>
     */
    public function summary(Listing $listing): array
    {
        return $this->byColor($listing)->map(function (Collection $variants, string $color) {
            $previews = $variants->pluck('preview')->filter();
            $ready = $previews->first(fn (ListingPreview $preview) => $preview->isReady());

            return [
                'color' => $color,
                'url' => $ready?->mockupUrls()[0] ?? null,
                'failed' => ! $ready && $previews->contains(fn (ListingPreview $preview) => $preview->status === 'failed'),
                'pending' => ! $ready && $previews->contains(fn (ListingPreview $preview) => in_array($preview->status, ['queued', 'processing'], true)),
                'error' => $ready ? null : $previews->firstWhere('status', 'failed')?->error,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, string> Mockup URL by listing variant id
     */
    public function urlsByVariant(Listing $listing): array
    {
        $urls = [];

        foreach ($this->byColor($listing) as $variants) {
            $url = $variants->pluck('preview')->filter()->first(fn (ListingPreview $preview) => $preview->isReady())?->mockupUrls()[0] ?? null;

            if ($url === null) {
                continue;
            }

            foreach ($variants as $variant) {
                $urls[$variant->id] = $variant->preview?->isReady() ? $variant->preview->mockupUrls()[0] : $url;
            }
        }

        return $urls;
    }

    /**
     * @return Collection<string, Collection<int, ListingVariant>> Variants on sale, keyed by colour
     */
    private function byColor(Listing $listing): Collection
    {
        return $listing->variants()
            ->with(['catalogVariant', 'preview'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (ListingVariant $variant) => $variant->catalogVariant->isOrderable())
            ->toBase()
            ->groupBy(fn (ListingVariant $variant) => $variant->catalogVariant->color());
    }
}
