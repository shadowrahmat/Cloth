<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for a cash-on-delivery shop.
 *
 * Cancelled and refunded orders never count as sales. "Collected" is money
 * actually received (payment_status = paid); the rest of the live orders is
 * still to be collected by the courier.
 */
class ReportController extends Controller
{
    private const DEAD = ['cancelled', 'refunded'];

    public function index(Request $request): JsonResponse
    {
        [$start, $end] = $this->range($request);
        $inRange = fn () => Order::whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end);
        $live = fn () => $inRange()->whereNotIn('order_status', self::DEAD);

        $orderValue = (float) $live()->sum('total');
        $collected = (float) $live()->where('payment_status', 'paid')->sum('total');
        $liveOrders = $live()->count();

        $unitsSold = (int) OrderItem::whereHas('order', fn ($q) => $q
            ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
            ->whereNotIn('order_status', self::DEAD))->sum('quantity');

        $paymentMethods = $live()
            ->select('payment_method', DB::raw('count(*) as count'), DB::raw('sum(total) as total'))
            ->groupBy('payment_method')->get();

        $orderStatuses = $inRange()
            ->select('order_status', DB::raw('count(*) as count'), DB::raw('sum(total) as total'))
            ->groupBy('order_status')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'range' => ['start' => $start, 'end' => $end],
                'metrics' => [
                    'gross_sales' => $orderValue,                 // order value, cancelled excluded
                    'net_sales' => $collected,                    // money received
                    'pending_collection' => max(0, $orderValue - $collected),
                    'total_discounts' => (float) $live()->sum('discount_amount'),
                    'shipping_revenue' => (float) $live()->sum('shipping_amount'),
                    'tax_collected' => (float) $live()->sum('tax_amount'),
                    'refunded_amount' => (float) $inRange()->whereIn('order_status', self::DEAD)->sum('total'),
                    'cancelled_orders' => $inRange()->whereIn('order_status', self::DEAD)->count(),
                    'total_orders' => $liveOrders,
                    'total_units_sold' => $unitsSold,
                    'average_order_value' => $liveOrders > 0 ? round($orderValue / $liveOrders, 2) : 0,
                ],
                'timeline' => $this->timeline($start, $end),
                'top_products' => $this->topProducts($start, $end),
                'top_categories' => $this->topCategories($start, $end),
                'payment_methods' => $paymentMethods,
                'order_statuses' => $orderStatuses,
            ],
        ]);
    }

    /** Kept for older screens: last N days' timeline and top categories. */
    public function sales(Request $request): JsonResponse
    {
        $days = max(1, min(366, (int) $request->query('days', 30)));
        $start = Carbon::today()->subDays($days - 1)->toDateString();
        $end = Carbon::today()->toDateString();

        return response()->json([
            'success' => true,
            'data' => [
                'timeline' => $this->timeline($start, $end),
                'top_categories' => $this->topCategories($start, $end),
            ],
        ]);
    }

    /** start/end from the query (YYYY-MM-DD), default the last 30 days, at most a year. */
    private function range(Request $request): array
    {
        $end = Carbon::parse($request->query('end_date', Carbon::today()->toDateString()))->startOfDay();
        $start = Carbon::parse($request->query('start_date', $end->copy()->subDays(29)->toDateString()))->startOfDay();
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) > 366) {
            $start = $end->copy()->subDays(366);
        }

        return [$start->toDateString(), $end->toDateString()];
    }

    /** One row per day: order value (cancelled excluded) and order count, from a single grouped query. */
    private function timeline(string $start, string $end): array
    {
        $rows = Order::whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
            ->whereNotIn('order_status', self::DEAD)
            ->selectRaw('DATE(created_at) as day, SUM(total) as sales, COUNT(*) as orders')
            ->groupByRaw('DATE(created_at)')
            ->get()->keyBy(fn ($r) => (string) $r->day);

        $out = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $row = $rows->get($date->toDateString());
            $out[] = [
                'date' => $date->format('M d'),
                'day' => $date->toDateString(),
                'sales' => (float) ($row->sales ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        }

        return $out;
    }

    private function topProducts(string $start, string $end)
    {
        return DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereNull('orders.deleted_at')
            ->whereDate('orders.created_at', '>=', $start)->whereDate('orders.created_at', '<=', $end)
            ->whereNotIn('orders.order_status', self::DEAD)
            ->select('order_items.product_id', DB::raw('MAX(order_items.product_name) as name'),
                DB::raw('SUM(order_items.quantity) as units_sold'), DB::raw('SUM(order_items.subtotal) as revenue'))
            ->groupBy('order_items.product_id')
            ->orderByDesc('units_sold')
            ->take(8)
            ->get();
    }

    private function topCategories(string $start, string $end)
    {
        return DB::table('categories')
            ->join('products', 'categories.id', '=', 'products.category_id')
            ->join('order_items', 'products.id', '=', 'order_items.product_id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereNull('orders.deleted_at')
            ->whereDate('orders.created_at', '>=', $start)->whereDate('orders.created_at', '<=', $end)
            ->whereNotIn('orders.order_status', self::DEAD)
            ->select('categories.name', DB::raw('sum(order_items.quantity) as units_sold'), DB::raw('sum(order_items.subtotal) as revenue'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('revenue')
            ->take(5)
            ->get();
    }
}
