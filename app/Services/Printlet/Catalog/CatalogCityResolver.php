<?php

namespace App\Services\Printlet\Catalog;

use App\Models\CatalogShippingMethod;

/**
 * Maps a checkout city name to a Printlet shipping method and city id, using the synced
 * shipping-method rates. Printlet ids are never derived locally.
 */
class CatalogCityResolver
{
    /**
     * @return array{method_id: string, city_id: string}|null
     */
    public function resolve(string $cityName): ?array
    {
        $needle = mb_strtolower(trim($cityName));

        foreach (CatalogShippingMethod::orderBy('id')->get() as $method) {
            foreach ($method->rates as $rate) {
                foreach ($rate['cities'] ?? [] as $city) {
                    if (mb_strtolower((string) ($city['name'] ?? '')) === $needle) {
                        return ['method_id' => $method->printlet_id, 'city_id' => (string) $city['id']];
                    }
                }
            }
        }

        return null;
    }
}
