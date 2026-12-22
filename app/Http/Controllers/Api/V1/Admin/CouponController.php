<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');

        $query = Coupon::query();

        if ($search) {
            $query->where('code', 'like', '%' . strtoupper($search) . '%');
        }

        // active = switched on and not past its expiry date; expired = past it
        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('is_active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
            } elseif ($status === 'expired') {
                $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $coupons = $query->latest()->paginate(min(100, max(1, (int) $request->query('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $coupons,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'type' => 'nullable|in:fixed,percentage',
            'discount_type' => 'nullable|in:fixed,percentage',
            'value' => 'nullable|numeric|min:0',
            'discount_value' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'min_spend' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        $coupon = Coupon::create([
            'code' => strtoupper($validated['code']),
            'type' => $validated['discount_type'] ?? $validated['type'] ?? 'percentage',
            'value' => $validated['discount_value'] ?? $validated['value'] ?? 10,
            'min_order_amount' => $validated['min_spend'] ?? $validated['min_order_amount'] ?? 0,
            'max_discount_amount' => $validated['max_discount'] ?? $validated['max_discount_amount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Coupon created successfully.',
            'data' => $coupon,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $coupon = Coupon::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code,' . $coupon->id,
            'type' => 'nullable|in:fixed,percentage',
            'discount_type' => 'nullable|in:fixed,percentage',
            'value' => 'nullable|numeric|min:0',
            'discount_value' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'min_spend' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        // A field that is sent (even empty) replaces the old value, so limits and
        // expiry dates can be removed again; a field that is left out is kept.
        $pick = function (array $keys, $current) use ($validated) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $validated)) {
                    return $validated[$key];
                }
            }
            return $current;
        };

        $coupon->update([
            'code' => strtoupper($validated['code']),
            'type' => $pick(['discount_type', 'type'], $coupon->type) ?? $coupon->type,
            'value' => $pick(['discount_value', 'value'], $coupon->value) ?? $coupon->value,
            'min_order_amount' => $pick(['min_spend', 'min_order_amount'], $coupon->min_order_amount) ?? 0,
            'max_discount_amount' => $pick(['max_discount', 'max_discount_amount'], $coupon->max_discount_amount),
            'usage_limit' => $pick(['usage_limit'], $coupon->usage_limit),
            'expires_at' => $pick(['expires_at'], $coupon->expires_at),
            'is_active' => $pick(['is_active'], $coupon->is_active) ?? $coupon->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Coupon updated successfully.',
            'data' => $coupon,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();

        return response()->json([
            'success' => true,
            'message' => 'Coupon deleted successfully.',
        ]);
    }
}
