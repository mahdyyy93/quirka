<?php

namespace App\Services\Printlet\Catalog;

use App\Contracts\PrintletClient;
use App\Models\CatalogCountry;
use App\Models\CatalogProduct;
use App\Models\CatalogShippingMethod;
use App\Models\CatalogVariant;
use App\Models\PrintletSyncCursor;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Support\Facades\DB;

/**
 * Mirrors Printlet's catalog into local tables. Printlet ids are stored as opaque strings; rows that
 * disappear are deactivated, never deleted; the admin's `is_enabled` choice and variant labels are kept.
 */
class CatalogSync
{
    public const CHANGES_STREAM = 'catalog_changes';

    public function __construct(
        protected PrintletClient $client,
        protected PrintletConfig $config,
    ) {}

    /**
     * @return array{products: int, variants: int}
     */
    public function full(): array
    {
        $country = $this->syncCountries();
        $this->syncShippingMethods($country);

        $products = 0;
        $variants = 0;
        $after = null;

        do {
            $page = $this->client->listCatalogProducts($country->printlet_id, after: $after, limit: 100);

            foreach ($page->data as $summary) {
                $product = $this->syncProduct($this->client->getCatalogProduct((string) $summary['id'], $country->printlet_id));
                $products++;
                $variants += $product->variants()->count();
            }

            $after = $page->hasMore ? $page->nextCursor : null;
        } while ($after !== null);

        $this->advanceChangesCursorToLatest();

        return ['products' => $products, 'variants' => $variants];
    }

    /**
     * Apply catalog changes since the stored cursor. Changed products are refetched; any other
     * entity type triggers a full resync, because the contract does not enumerate entity types.
     *
     * @return array{changed_products: int, full_resync: bool}
     */
    public function changes(): array
    {
        $country = $this->market();
        $cursor = PrintletSyncCursor::get(self::CHANGES_STREAM);
        $productIds = [];
        $needsFullResync = false;

        do {
            $page = $this->client->listCatalogChanges($cursor, 100);

            foreach ($page->data as $change) {
                if (str_contains(strtolower((string) ($change['entity_type'] ?? '')), 'product') && ! str_contains(strtolower((string) $change['entity_type']), 'variant')) {
                    $productIds[(string) $change['id']] = $change;
                } else {
                    $needsFullResync = true;
                }
            }

            $cursor = $page->nextCursor ?? $cursor;
            $more = $page->hasMore;
        } while ($more);

        if ($needsFullResync) {
            $this->full();

            return ['changed_products' => 0, 'full_resync' => true];
        }

        foreach ($productIds as $id => $change) {
            if (($change['status'] ?? 'active') === 'retired') {
                CatalogProduct::where('printlet_id', $id)->update(['status' => 'retired']);

                continue;
            }

            $this->syncProduct($this->client->getCatalogProduct($id, $country->printlet_id));
        }

        PrintletSyncCursor::put(self::CHANGES_STREAM, $cursor);

        return ['changed_products' => count($productIds), 'full_resync' => false];
    }

    public function syncCountries(): CatalogCountry
    {
        foreach ($this->client->listCatalogCountries() as $row) {
            CatalogCountry::updateOrCreate(['printlet_id' => (string) $row['id']], [
                'revision' => (int) $row['revision'],
                'code' => strtoupper((string) $row['code']),
                'name' => (string) $row['name'],
                'currency' => strtoupper((string) $row['currency']),
            ]);
        }

        return $this->market();
    }

    public function market(): CatalogCountry
    {
        $country = CatalogCountry::where('code', $this->config->countryCode)->first()
            ?? ($this->client->listCatalogCountries() !== [] ? $this->resyncAndFind() : null);

        return $country ?? throw new PrintletException("Printlet market {$this->config->countryCode} is not available to this installation.", errorCode: 'market_unavailable');
    }

    public function syncShippingMethods(CatalogCountry $country): void
    {
        foreach ($this->client->listCatalogShippingMethods($country->printlet_id) as $row) {
            CatalogShippingMethod::updateOrCreate(
                ['catalog_country_id' => $country->id, 'printlet_id' => (string) $row['id']],
                [
                    'revision' => (int) $row['revision'],
                    'name' => (string) $row['name'],
                    'description' => $row['description'] ?? null,
                    'delivery_time' => $row['delivery_time'] ?? null,
                    'rates' => $row['rates'] ?? [],
                ],
            );
        }
    }

    /**
     * Upsert one ProductDetail (variants, print areas, techniques).
     *
     * @param  array<string, mixed>  $detail
     */
    public function syncProduct(array $detail): CatalogProduct
    {
        return DB::transaction(function () use ($detail) {
            $product = CatalogProduct::updateOrCreate(['printlet_id' => (string) $detail['id']], [
                'revision' => (int) $detail['revision'],
                'name' => (string) $detail['name'],
                'description' => $detail['description'] ?? null,
                'status' => (string) $detail['status'],
                'requires_phone_model' => (bool) ($detail['requires_phone_model'] ?? false),
                'phone_models' => ($detail['requires_phone_model'] ?? false) ? array_values($detail['phone_models'] ?? []) : null,
            ]);

            $seenVariants = [];
            foreach ($detail['variants'] ?? [] as $row) {
                $variant = $product->variants()->firstOrNew(['printlet_id' => (string) $row['id']]);
                $previousDefault = CatalogVariant::defaultLabel($variant->options, $variant->sku, $variant->printlet_id);
                $variant->fill([
                    'revision' => (int) $row['revision'],
                    'sku' => $row['sku'] ?? null,
                    'options' => $this->variantOptions($row['options'] ?? []),
                    'available' => (bool) $row['available'],
                ]);
                if (! $variant->exists || in_array($variant->label, [$previousDefault, $variant->sku, $variant->printlet_id], true)) {
                    $variant->label = CatalogVariant::defaultLabel($variant->options, $variant->sku, $variant->printlet_id);
                }
                $variant->is_active = true;
                $variant->save();
                $seenVariants[] = $variant->id;
            }
            $product->variants()->whereNotIn('id', $seenVariants)->update(['is_active' => false]);

            foreach ($detail['print_areas'] ?? [] as $areaRow) {
                $area = $product->printAreas()->updateOrCreate(['printlet_id' => (string) $areaRow['id']], [
                    'revision' => (int) $areaRow['revision'],
                    'key' => (string) $areaRow['key'],
                    'name' => (string) $areaRow['name'],
                ]);

                $seenTechniques = [];
                foreach ($areaRow['techniques'] ?? [] as $techniqueRow) {
                    $technique = $area->techniques()->updateOrCreate(['printlet_id' => (string) $techniqueRow['id']], [
                        'revision' => (int) $techniqueRow['revision'],
                        'name' => $techniqueRow['name'] ?? null,
                        'placement_presets' => array_values($techniqueRow['placement_presets'] ?? []),
                        'fill_mode' => $techniqueRow['fill_mode'] ?? null,
                        'design_box' => $techniqueRow['design_box'] ?? null,
                        'printlet_price' => $this->marketPrice($techniqueRow['market_prices'] ?? []),
                        'is_active' => true,
                    ]);
                    $seenTechniques[] = $technique->id;
                }
                $area->techniques()->whereNotIn('id', $seenTechniques)->update(['is_active' => false]);
            }

            return $product;
        });
    }

    /**
     * The printing price for our market from a technique's market_prices[], or null when absent.
     *
     * @param  array<int, mixed>  $prices
     */
    protected function marketPrice(array $prices): ?string
    {
        $countryId = CatalogCountry::where('code', $this->config->countryCode)->value('printlet_id');

        foreach ($prices as $price) {
            if (is_array($price) && ($price['country_id'] ?? null) === $countryId && is_numeric($price['amount'] ?? null)) {
                return (string) $price['amount'];
            }
        }

        return null;
    }

    /**
     * Keep the human-readable part of a variant's options[] (e.g. Size / XL, with a swatch colour).
     *
     * @param  array<int, mixed>  $options
     * @return list<array{name: string, value: string, color_hex: string|null}>|null
     */
    protected function variantOptions(array $options): ?array
    {
        $kept = [];

        foreach ($options as $option) {
            if (! is_array($option) || ! isset($option['name'], $option['value'])) {
                continue;
            }

            $kept[] = [
                'name' => (string) $option['name'],
                'value' => (string) $option['value'],
                'color_hex' => isset($option['color_hex']) ? (string) $option['color_hex'] : null,
            ];
        }

        return $kept === [] ? null : $kept;
    }

    protected function resyncAndFind(): ?CatalogCountry
    {
        foreach ($this->client->listCatalogCountries() as $row) {
            CatalogCountry::updateOrCreate(['printlet_id' => (string) $row['id']], [
                'revision' => (int) $row['revision'],
                'code' => strtoupper((string) $row['code']),
                'name' => (string) $row['name'],
                'currency' => strtoupper((string) $row['currency']),
            ]);
        }

        return CatalogCountry::where('code', $this->config->countryCode)->first();
    }

    /**
     * After a full sync everything up to "now" is reflected, so start incremental changes from the latest cursor.
     */
    protected function advanceChangesCursorToLatest(): void
    {
        $cursor = PrintletSyncCursor::get(self::CHANGES_STREAM);

        do {
            $page = $this->client->listCatalogChanges($cursor, 100);
            $cursor = $page->nextCursor ?? $cursor;
        } while ($page->hasMore);

        PrintletSyncCursor::put(self::CHANGES_STREAM, $cursor);
    }
}
