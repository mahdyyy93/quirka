<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderController extends Controller
{
    /** Customer-facing: render the My Orders page (JS will fetch JSON). */
    public function myOrders(): View
    {
        return view('my-orders');
    }

    /** Customer-facing JSON: paginated orders for the authenticated customer. */
    public function index(Request $request): JsonResponse
    {
        $orders = Auth::user()->customer?->orders()
            ->with(['items'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    /** Customer-facing: show a single order detail page (ownership-guarded). */
    public function show(Order $order): View
    {
        abort_if($order->customer_id !== Auth::user()->customer?->id, 403);

        $order->load('items.design', 'customer');

        return view('order-confirmation', compact('order'));
    }
}
