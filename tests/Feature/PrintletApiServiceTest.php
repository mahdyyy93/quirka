<?php

namespace Tests\Feature;

use App\Services\PrintletApiService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PrintletApiServiceTest extends TestCase
{
    public static function calls(): array
    {
        return [
            'quote' => [fn (PrintletApiService $s) => $s->createQuote(['merchant_quote_id' => 'q'])],
            'order' => [fn (PrintletApiService $s) => $s->createOrder(['merchant_order_id' => 'o'])],
            'cod verification' => [fn (PrintletApiService $s) => $s->verifyCodOrder('po_1', 'ref')],
            'events' => [fn (PrintletApiService $s) => $s->getEvents()],
            'countries' => [fn (PrintletApiService $s) => $s->getCountries()],
            'shipping methods' => [fn (PrintletApiService $s) => $s->getShippingMethods('c1')],
            'products' => [fn (PrintletApiService $s) => $s->getProducts('c1')],
            'product' => [fn (PrintletApiService $s) => $s->getProduct('p1', 'c1')],
        ];
    }

    /**
     * @dataProvider calls
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('calls')]
    public function test_a_rejected_api_key_is_an_error_never_a_fabricated_success(callable $call): void
    {
        // Even in the local environment (where mock responses used to be returned).
        $this->app['env'] = 'local';
        Http::fake(['*' => Http::response(['error' => ['code' => 'unauthorized']], 401)]);

        $this->expectException(RequestException::class);

        $call(app(PrintletApiService::class));
    }

    public function test_service_has_no_mock_fallback_setting(): void
    {
        $this->assertArrayNotHasKey('mock_fallback', config('services.printlet'));
    }
}
