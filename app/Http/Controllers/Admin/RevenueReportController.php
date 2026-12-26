<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RevenueReportController extends Controller
{
    /**
     * Revenue is only counted for realised orders (delivered or completed), within an optional date range
     * on the delivery date. Cancelled, unpaid and still-open orders never inflate the totals.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : null;
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : null;

        $realisedOrderIds = Order::query()
            ->whereIn('status', [OrderStatus::DELIVERED, OrderStatus::COMPLETED])
            ->when($from, fn ($query) => $query->whereRaw('COALESCE(delivered_at, created_at) >= ?', [$from]))
            ->when($to, fn ($query) => $query->whereRaw('COALESCE(delivered_at, created_at) <= ?', [$to]))
            ->select('id');

        // Totals aggregated by party
        $totals = OrderItem::query()
            ->whereIn('order_id', $realisedOrderIds)
            ->selectRaw('
                SUM(quantity * unit_price) as gross_sales,
                SUM(quantity * COALESCE(print_cost, 0)) as total_print_cost,
                SUM(quantity * COALESCE(artist_profit, 0) - artist_discount) as total_artist_profit,
                SUM(quantity * COALESCE(platform_cut, 0) - platform_discount) as total_platform_cut,
                SUM(artist_discount + platform_discount) as total_discounts
            ')
            ->first();

        // Per-artist revenue breakdown
        $artistPayouts = OrderItem::query()
            ->whereIn('order_items.order_id', $realisedOrderIds)
            ->join('users', 'order_items.artist_id', '=', 'users.id')
            ->select(
                'users.id as artist_id',
                'users.name as artist_name',
                DB::raw('SUM(order_items.quantity * order_items.artist_profit - order_items.artist_discount) as total_profit'),
                DB::raw('SUM(order_items.quantity) as items_sold')
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_profit')
            ->get();

        return view('admin.revenue-report', [
            'totals' => $totals,
            'artistPayouts' => $artistPayouts,
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
        ]);
    }
}
