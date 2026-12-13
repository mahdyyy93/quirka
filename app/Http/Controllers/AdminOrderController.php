<?php

namespace App\Http\Controllers;

use App\Contracts\PrintletClient;
use App\Enums\OrderStatus;
use App\Jobs\Printlet\CommitFulfillmentPaymentJob;
use App\Jobs\Printlet\SubmitOrderToPrintletJob;
use App\Models\FulfillmentSetting;
use App\Models\Order;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\Orders\FulfillmentPayment;
use App\Services\Printlet\Orders\PrintletOrderStatusMapper;
use App\Services\Printlet\PrintletConfig;
use App\Services\Printlet\PrintletOperations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Store administrator actions on fulfillment orders: COD and Instapay verification, paying Printlet
 * from the wallet, and cancellation.
 */
class AdminOrderController extends Controller
{
    public function __construct(
        protected PrintletClient $printlet,
        protected PrintletOperations $operations,
        protected PrintletOrderStatusMapper $mapper,
    ) {}

    /**
     * Verify a COD order with Printlet (setCodVerification).
     */
    public function verifyCod(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        if ($order->payment_method !== 'cod') {
            return $this->fail($request, 'Cannot verify non-COD order (Payment method: '.$order->payment_method.').', 422);
        }

        if (! $order->printlet_order_id) {
            return $this->fail($request, 'Order is missing an external Printlet order ID.', 422);
        }

        $validated = $request->validate(['reference' => 'nullable|string|max:255']);
        $reference = $validated['reference'] ?? ('ADMIN-VERIFY-'.$request->user()->id.'-'.$order->id);

        try {
            $remote = $this->operations->run(
                $order,
                'setCodVerification',
                ['order' => $order->printlet_order_id, 'status' => 'verified', 'reference' => $reference],
                fn (string $key) => $this->printlet->setCodVerification($key, $order->printlet_order_id, 'verified', $reference),
                fn ($remote) => $remote->id,
            );
        } catch (PrintletException $e) {
            Log::warning('COD verification failed', ['order_id' => $order->id, 'code' => $e->errorCode, 'request_id' => $e->requestId]);

            return $this->fail($request, 'Printlet COD verification failed: '.$e->getMessage(), 502);
        }

        $order->update(['cod_reference' => $reference, 'payment_status' => 'verified']);
        $this->mapper->apply($order, $remote);

        if ($order->status === OrderStatus::PENDING_VERIFICATION) {
            $order->update(['status' => OrderStatus::PROCESSING]);
        }

        if (FulfillmentSetting::current()->auto_commit_cod) {
            CommitFulfillmentPaymentJob::dispatch($order->id);
        }

        return $this->ok($request, 'COD order verified successfully.', $order);
    }

    /**
     * Confirm an Instapay transfer, then hand the order to Printlet.
     */
    public function verifyInstapay(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        if ($order->payment_method !== 'instapay') {
            return $this->fail($request, 'Cannot verify non-Instapay order (Payment method: '.$order->payment_method.').', 422);
        }

        $order->update(['payment_status' => 'paid', 'status' => 'processing']);

        Log::info('Instapay order payment verified by admin', ['order_id' => $order->id, 'payment_reference' => $order->payment_reference]);

        if (app(PrintletConfig::class)->isConfigured() && $order->isPendingSubmission()) {
            SubmitOrderToPrintletJob::dispatch($order->id)->afterCommit();
        }

        return $this->ok($request, 'Instapay payment verified successfully.', $order);
    }

    /**
     * Pay Printlet for this order from the merchant wallet.
     */
    public function payFulfillment(Request $request, Order $order, FulfillmentPayment $payment): RedirectResponse|JsonResponse
    {
        try {
            $payment->commitFromWallet($order);
        } catch (PrintletException $e) {
            return $this->fail($request, 'Wallet payment to Printlet failed: '.$e->getMessage(), 502);
        }

        return $this->ok($request, 'Printlet was paid from the wallet.', $order);
    }

    /**
     * Cancel an order, asking Printlet to cancel it too when it has been submitted (cancelOrder).
     */
    public function cancel(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        if (in_array($order->status, [OrderStatus::CANCELLED, OrderStatus::DELIVERED, OrderStatus::COMPLETED], true)) {
            return $this->fail($request, 'This order can no longer be cancelled.', 422);
        }

        if ($order->printlet_order_id) {
            try {
                $remote = $this->operations->run(
                    $order,
                    'cancelOrder',
                    ['order' => $order->printlet_order_id],
                    fn (string $key) => $this->printlet->cancelOrder($key, $order->printlet_order_id),
                    fn ($remote) => $remote->id,
                );
            } catch (PrintletException $e) {
                return $this->fail($request, 'Printlet cancellation failed: '.$e->getMessage(), 502);
            }

            $this->mapper->apply($order, $remote);

            // Printlet may accept the request without cancelling immediately; the order stays open until it does.
            return $this->ok($request, 'Cancellation requested from Printlet.', $order);
        }

        $order->update(['status' => OrderStatus::CANCELLED]);

        return $this->ok($request, 'Order cancelled.', $order);
    }

    protected function ok(Request $request, string $message, Order $order): RedirectResponse|JsonResponse
    {
        return $request->wantsJson()
            ? response()->json(['message' => $message, 'order' => $order->fresh()])
            : redirect()->back()->with('success', $message);
    }

    protected function fail(Request $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        return $request->wantsJson()
            ? response()->json(['error' => $message], $status)
            : redirect()->back()->with('error', $message);
    }
}
