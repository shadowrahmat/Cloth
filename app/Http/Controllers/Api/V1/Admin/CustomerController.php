<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customers as the shop sees them: everyone who has ordered, guest or not.
 *
 * Most orders are cash-on-delivery guest checkouts, so a list of registered
 * accounts misses nearly everyone. Customers are grouped by phone number
 * (falling back to email), which is how the shop recognises a returning buyer.
 */
class CustomerController extends Controller
{
    /** SQL for the grouping key: the phone number, or the lower-cased email when there is no phone. */
    private const KEY = "COALESCE(NULLIF(TRIM(customer_phone), ''), LOWER(TRIM(customer_email)))";

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'recent');

        // Work out the key per order first, then group on that plain column
        // (MySQL's ONLY_FULL_GROUP_BY rejects grouping on the expression itself).
        $orders = Order::query()->selectRaw(self::KEY . ' as customer_key, customer_name, customer_phone, customer_email, user_id, total, order_status, created_at');

        if ($search !== '') {
            $orders->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $query = DB::query()->fromSub($orders, 'o')
            ->select('customer_key')
            ->selectRaw('MAX(customer_name) as name, MAX(customer_phone) as phone, MAX(customer_email) as email, MAX(user_id) as user_id')
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw("SUM(CASE WHEN order_status IN ('cancelled','refunded') THEN 0 ELSE total END) as total_spent")
            ->selectRaw("SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count")
            ->selectRaw("SUM(CASE WHEN order_status IN ('cancelled','refunded') THEN 1 ELSE 0 END) as cancelled_count")
            ->selectRaw('MIN(created_at) as first_order_at, MAX(created_at) as last_order_at')
            ->groupBy('customer_key');

        match ($sort) {
            'spent' => $query->orderByDesc('total_spent'),
            'orders' => $query->orderByDesc('orders_count'),
            default => $query->orderByDesc('last_order_at'),
        };

        $customers = $query->paginate(min(100, max(1, (int) $request->query('per_page', 20))));

        $customers->getCollection()->transform(function ($c) {
            $c->orders_count = (int) $c->orders_count;
            $c->delivered_count = (int) $c->delivered_count;
            $c->cancelled_count = (int) $c->cancelled_count;
            $c->total_spent = (float) $c->total_spent;
            $c->has_account = (bool) $c->user_id;
            return $c;
        });

        $totals = DB::table('orders')->whereNull('deleted_at')
            ->selectRaw('COUNT(DISTINCT ' . self::KEY . ') as customers')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $customers,
            'summary' => [
                'customers' => (int) ($totals->customers ?? 0),
                'accounts' => User::where('role', 'customer')->count(),
            ],
        ]);
    }

    /** One customer's orders and saved details; `id` is the customer_key from the list. */
    public function show(string $id): JsonResponse
    {
        $key = trim($id); // the router already decoded it; decoding again would turn "+880" into " 880"

        $orders = Order::whereRaw(self::KEY . ' = ?', [$key])
            ->with('items:id,order_id,product_name,quantity,size,color')
            ->latest()
            ->get(['id', 'order_number', 'customer_name', 'customer_phone', 'customer_email', 'user_id', 'shipping_address', 'total', 'order_status', 'payment_status', 'payment_method', 'created_at']);

        abort_if($orders->isEmpty(), 404, 'Customer not found');

        $latest = $orders->first();
        $user = $latest->user_id ? User::with('addresses')->find($latest->user_id) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'customer_key' => $key,
                'name' => $latest->customer_name,
                'phone' => $latest->customer_phone,
                'email' => $latest->customer_email,
                'address' => $latest->shipping_address,
                'has_account' => (bool) $user,
                'account' => $user?->only(['id', 'name', 'email', 'phone', 'created_at']),
                'orders_count' => $orders->count(),
                'delivered_count' => $orders->where('order_status', 'delivered')->count(),
                'cancelled_count' => $orders->whereIn('order_status', ['cancelled', 'refunded'])->count(),
                'total_spent' => (float) $orders->whereNotIn('order_status', ['cancelled', 'refunded'])->sum('total'),
                'orders' => $orders,
            ],
        ]);
    }
}
