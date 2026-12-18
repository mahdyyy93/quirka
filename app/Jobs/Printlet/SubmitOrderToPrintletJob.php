<?php

namespace App\Jobs\Printlet;

use App\Contracts\PrintletClient;
use App\Enums\OrderStatus;
use App\Models\CatalogCountry;
use App\Models\FulfillmentSetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Printlet\Catalog\CatalogCityResolver;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\Orders\PrintletOrderStatusMapper;
use App\Services\Printlet\PrintletConfig;
use App\Services\Printlet\PrintletOperations;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Hands a local order to Printlet: createQuote (recipient + configured items), a margin guard against
 * the price snapshot, then createOrder from the validated quote. Instapay orders are only sent once
 * payment has been verified; COD orders are sent immediately and verified afterwards (automatically when
 * the customer proved the phone by WhatsApp code, see VerifyCodOrderJob).
 */
class SubmitOrderToPrintletJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 8;

    public function __construct(public readonly int $orderId) {}

    public function handle(
        PrintletClient $client,
        PrintletOperations $operations,
        CatalogCityResolver $cities,
        PrintletOrderStatusMapper $mapper,
        PrintletConfig $config,
    ): void {
        $order = Order::with('items.design')->find($this->orderId);

        if (! $order || ! $order->isPendingSubmission() || $order->status === OrderStatus::CANCELLED) {
            return;
        }

        if ($order->payment_method === 'instapay' && $order->payment_status !== 'paid') {
            return;
        }

        try {
            $payload = $this->quotePayload($order, $config, $cities);
            $quote = $operations->run($order, 'createQuote', $payload, fn (string $key) => $client->createQuote($key, $payload), fn ($quote) => $quote->id);

            $expectedCost = (int) round($order->items->sum(fn ($item) => (float) $item->print_cost * $item->quantity) * 100);

            if ($quote->itemsCostMinorUnits() > $expectedCost) {
                $this->hold($order, 'Printlet quoted '.number_format($quote->itemsCostMinorUnits() / 100, 2).' for the items, above the '.number_format($expectedCost / 100, 2).' the price was built on. Review pricing before fulfilling.', $quote->id);

                return;
            }

            $orderPayload = $this->orderPayload($order, $quote->id);
            $remote = $operations->run($order, 'createOrder', $orderPayload, fn (string $key) => $client->createOrder($key, $orderPayload), fn ($remote) => $remote->id);

            $order->update([
                'printlet_quote_id' => $quote->id,
                'printlet_submitted_at' => now(),
                'submission_error' => null,
                'status' => $order->status === OrderStatus::ON_HOLD
                    ? ($order->payment_method === 'cod' ? OrderStatus::PENDING_VERIFICATION : OrderStatus::PROCESSING)
                    : $order->status,
            ]);
            $mapper->apply($order, $remote);

            if (FulfillmentSetting::current()->auto_commit_prepaid && $order->payment_method !== 'cod') {
                CommitFulfillmentPaymentJob::dispatch($order->id);
            }

            if ($order->payment_method === 'cod' && $order->phone_verified_at !== null) {
                VerifyCodOrderJob::dispatch($order->id);
            }
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn (PrintletException $e) => $this->hold($order, 'Printlet submission failed ['.($e->errorCode ?? 'error').']: '.$e->getMessage().($e->requestId ? " (request {$e->requestId})" : '')));
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function quotePayload(Order $order, PrintletConfig $config, CatalogCityResolver $cities): array
    {
        $country = CatalogCountry::where('code', $config->countryCode)->first()
            ?? throw new PrintletException('The Printlet catalog has not been synced.', errorCode: 'catalog_not_synced');

        $recipient = $order->recipient ?? [];
        $destination = $cities->resolve((string) ($recipient['city_name'] ?? ''))
            ?? throw new PrintletException('No Printlet shipping rate covers the delivery city.', errorCode: 'city_unresolved');

        return [
            'merchant_quote_id' => 'quote-'.$order->merchant_order_id,
            'market' => ['country_id' => $country->printlet_id, 'currency' => $country->currency],
            'items' => $order->items->map(fn ($item) => [
                'merchant_line_id' => $item->merchant_line_id,
                'configuration' => $this->configuration($item),
            ])->values()->all(),
            'shipping' => [
                'method_id' => $destination['method_id'],
                'recipient' => array_filter([
                    'name' => $recipient['name'] ?? null,
                    'phone' => $recipient['phone'] ?? null,
                    'email' => $recipient['email'] ?? null,
                    'address_line_1' => $recipient['address_line_1'] ?? null,
                    'city_id' => $destination['city_id'],
                    'country' => $country->code,
                ], fn ($value) => $value !== null),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function configuration(OrderItem $item): array
    {
        $snapshot = $item->printlet_configuration ?? [];
        $design = $item->design;

        if (! $design || ! $design->printlet_artwork_id || $design->artwork_status !== 'ready') {
            throw new PrintletException('The design artwork is not ready at Printlet.', errorCode: 'artwork_not_ready');
        }

        $artwork = ['id' => $design->printlet_artwork_id, 'revision' => (int) $design->artwork_revision];

        return array_filter([
            'variant' => $snapshot['variant'],
            'quantity' => $item->quantity,
            'phone_model' => $snapshot['phone_model'] ?? null,
            'print_areas' => array_map(fn (array $area) => $area + ['artwork' => $artwork], $snapshot['print_areas'] ?? []),
        ], fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    protected function orderPayload(Order $order, string $quoteId): array
    {
        $currency = CatalogCountry::where('code', app(PrintletConfig::class)->countryCode)->value('currency');

        return array_filter([
            'merchant_order_id' => $order->merchant_order_id,
            'merchant_order_number' => 'ORD-'.$order->id,
            'quote_id' => $quoteId,
            'end_customer_payment' => $order->payment_method === 'cod'
                ? ['method' => 'cod', 'currency' => $currency, 'collection_amount' => number_format((float) $order->total_price, 2, '.', ''), 'includes_merchant_shipping' => true]
                : ['method' => 'prepaid', 'currency' => $currency],
            'notes' => $order->notes,
            'metadata' => ['source' => 'storefront', 'local_order_id' => (string) $order->id],
        ], fn ($value) => $value !== null);
    }

    protected function hold(Order $order, string $message, ?string $quoteId = null): void
    {
        $order->update(array_filter([
            'status' => OrderStatus::ON_HOLD,
            'submission_error' => $message,
            'printlet_quote_id' => $quoteId,
        ], fn ($value) => $value !== null));
    }
}
