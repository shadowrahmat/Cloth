<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $type = $request->query('type');
        $search = $request->query('search');

        $query = ReturnRequest::with(['order:id,order_number,customer_name,customer_phone,total', 'user:id,name', 'items.orderItem']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($oq) use ($search) {
                      $oq->where('order_number', 'like', "%{$search}%")
                         ->orWhere('customer_name', 'like', "%{$search}%")
                         ->orWhere('customer_phone', 'like', "%{$search}%");
                  });
            });
        }

        $returns = $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $returns,
            'counts' => ReturnRequest::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $return = ReturnRequest::with('items.orderItem')->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected,completed',
            'admin_notes' => 'nullable|string',
            'refund_amount' => 'nullable|numeric|min:0',
            'restock' => 'nullable|boolean',
        ]);

        $restock = (bool) ($validated['restock'] ?? false);
        unset($validated['restock']);

        $restocked = 0;
        DB::transaction(function () use ($return, $validated, $restock, $request, &$restocked) {
            // Put the returned pieces back into stock once, when the return is completed.
            if ($restock && $validated['status'] === 'completed' && $return->status !== 'completed') {
                foreach ($return->items as $item) {
                    $orderItem = $item->orderItem;
                    $product = $orderItem?->product_id ? Product::lockForUpdate()->find($orderItem->product_id) : null;
                    if (! $product || ! $product->track_inventory) {
                        continue;
                    }
                    $prev = $product->stock;
                    $product->increment('stock', $item->quantity);
                    if ($orderItem->variant_id && ($variant = ProductVariant::where('product_id', $product->id)->find($orderItem->variant_id))) {
                        $variant->increment('stock', $item->quantity);
                    }
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => $orderItem->variant_id,
                        'type' => 'return',
                        'quantity' => $item->quantity,
                        'previous_stock' => $prev,
                        'current_stock' => $prev + $item->quantity,
                        'reference_type' => 'ReturnRequest',
                        'reference_id' => (string) $return->id,
                        'notes' => "Returned with {$return->return_number}",
                        'created_by' => $request->user()?->id,
                    ]);
                    $restocked += $item->quantity;
                }
            }

            $return->update($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Return request updated successfully.',
            'data' => $return->fresh(['order', 'items.orderItem']),
            'restocked' => $restocked,
        ]);
    }
}
