<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Order::query();

        if ($user && ! $user->can('orders.view-all')) {
            // Artists only see orders containing their products, with only their items loaded
            $query->whereHas('items', fn ($q) => $q->where('artist_id', $user->id))
                ->with([
                    'customer.user',
                    'items' => fn ($iq) => $iq->where('artist_id', $user->id),
                ]);
        } else {
            $query->with(['customer.user', 'items', 'referrer:id,name']);
        }

        $orders = $query
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, function ($q, $s) {
                $q->where(function ($query) use ($s) {
                    $query->where('id', 'like', "%{$s}%")
                        ->orWhereHas('customer', function ($cq) use ($s) {
                            $cq->where('name', 'like', "%{$s}%")
                                ->orWhere('email', 'like', "%{$s}%");
                        });
                });
            })
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $target = OrderStatus::from($request->string('status')->toString());

        if ($target === $order->status) {
            return response()->json($order->load(['customer.user', 'items']));
        }

        if ($target === OrderStatus::CANCELLED && $order->printlet_order_id) {
            return response()->json(['message' => 'This order is already with Printlet. Use the Cancel action, which also cancels it there.'], 422);
        }

        if (! $order->status->canMoveTo($target)) {
            return response()->json(['message' => "An order cannot move from {$order->status->label()} to {$target->label()}."], 422);
        }

        $order->update(['status' => $target]);

        return response()->json($order->fresh(['customer.user', 'items']));
    }

    /**
     * Printlet does not report tracking yet, so the courier details are entered by hand.
     */
    public function updateTracking(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'carrier' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $order->update([
            'tracking_number' => $validated['tracking_number'] ?? null,
            'carrier' => $validated['carrier'] ?? null,
            'tracking_url' => $validated['tracking_url'] ?? null,
        ]);

        return response()->json($order->fresh(['customer.user', 'items']));
    }
}
