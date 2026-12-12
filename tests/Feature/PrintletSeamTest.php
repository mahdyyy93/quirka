<?php

namespace Tests\Feature;

use App\Contracts\PrintletClient;
use App\Services\Printlet\Data\Money;
use App\Services\Printlet\Data\Quote;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\UnavailablePrintletClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PrintletSeamTest extends TestCase
{
    public function test_client_is_bound_to_the_unavailable_implementation_and_never_calls_http(): void
    {
        Http::preventStrayRequests();

        $client = app(PrintletClient::class);

        $this->assertInstanceOf(UnavailablePrintletClient::class, $client);

        try {
            $client->listCatalogCountries();
            $this->fail('Expected PrintletException');
        } catch (PrintletException $e) {
            $this->assertSame('integration_not_enabled', $e->errorCode);
        }
    }

    public function test_money_parses_amount_strings_into_piastres(): void
    {
        $money = Money::fromArray(['amount' => '955.50', 'currency' => 'EGP']);

        $this->assertSame(95550, $money->minorUnits);
        $this->assertSame('955.50', $money->toAmountString());
    }

    public function test_quote_items_cost_excludes_shipping(): void
    {
        $quote = Quote::fromArray([
            'id' => 'q1',
            'status' => 'valid',
            'total' => ['amount' => '300.00', 'currency' => 'EGP'],
            'shipping' => ['amount' => '45.00', 'currency' => 'EGP'],
            'expires_at' => '2026-12-12T10:00:00Z',
        ]);

        $this->assertSame(25500, $quote->itemsCostMinorUnits());
    }
}
