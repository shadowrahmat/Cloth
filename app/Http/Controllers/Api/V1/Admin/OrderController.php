<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'user', 'shipments:id,order_id,status,consignment_id,tracking_code'])->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('order_status')) {
            $query->where('order_status', $status);
        }

        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        $perPage = (int) $request->input('per_page', 15);
        $orders = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                // numbers for the status tabs
                'counts' => Order::selectRaw('order_status, count(*) as c')->groupBy('order_status')->pluck('c', 'order_status')
                    ->map(fn ($c) => (int) $c)->put('all', Order::count()),
            ],
        ]);
    }

    public function show(string|int $id): JsonResponse
    {
        $order = Order::with(['items.product', 'items.variant', 'user', 'payments', 'shipments'])->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
            // lets the order screen offer one-click courier booking
            'courier_configured' => app(\App\Services\SteadfastCourier::class)->isConfigured(),
        ]);
    }

    public function updateStatus(Request $request, string|int $id): JsonResponse
    {
        $order = Order::with('items')->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $validated = $request->validate([
            'order_status' => 'nullable|in:pending,confirmed,processing,ready_to_ship,shipped,delivered,cancelled,refunded',
            'payment_status' => 'nullable|in:unpaid,pending,paid,failed,refunded',
            'tracking_number' => 'nullable|string|max:100',
            'order_notes' => 'nullable|string',
        ]);

        try {
            $this->applyStatus($order, $validated, $request);
        } catch (Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully',
            'data' => $order->fresh(['items', 'payments', 'shipments']),
        ]);
    }

    /** Change the status of many orders at once (e.g. confirm every new order). */
    public function bulkStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'integer',
            'order_status' => 'required|in:confirmed,processing,ready_to_ship,shipped,delivered,cancelled',
            'notify_customer' => 'nullable|boolean',
        ]);

        $updated = 0;
        $failed = [];
        foreach (Order::with('items')->whereIn('id', $data['ids'])->get() as $order) {
            if ($order->order_status === $data['order_status']) {
                continue;
            }
            try {
                $this->applyStatus($order, ['order_status' => $data['order_status']], $request);
                $updated++;
            } catch (Exception $e) {
                report($e);
                $failed[] = $order->order_number;
            }
        }

        return response()->json(['success' => true, 'updated' => $updated, 'failed' => $failed]);
    }

    /**
     * One status change, shared by single and bulk updates: puts stock back when
     * an order is cancelled/refunded, logs it, and emails the customer afterwards
     * (unless notify_customer is false).
     */
    private function applyStatus(Order $order, array $changes, Request $request): void
    {
        $oldStatus = $order->order_status;
        $newStatus = $changes['order_status'] ?? $oldStatus;

        DB::transaction(function () use ($order, $changes, $request, $oldStatus, $newStatus) {
            if (in_array($newStatus, ['cancelled', 'refunded'], true) && ! in_array($oldStatus, ['cancelled', 'refunded'], true)) {
                foreach ($order->items as $item) {
                    $product = $item->product_id ? Product::lockForUpdate()->find($item->product_id) : null;
                    // Checkout only took stock from products that track inventory, so only those get it back.
                    if (! $product || ! $product->track_inventory) {
                        continue;
                    }
                    $prev = $product->stock;
                    $product->increment('stock', $item->quantity);
                    if ($item->variant_id && ($variant = ProductVariant::where('product_id', $product->id)->find($item->variant_id))) {
                        $variant->increment('stock', $item->quantity);
                    }
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => $item->variant_id,
                        'type' => 'order_cancel',
                        'quantity' => $item->quantity,
                        'previous_stock' => $prev,
                        'current_stock' => $prev + $item->quantity,
                        'reference_type' => 'Order',
                        'reference_id' => (string) $order->id,
                        'notes' => "Restored stock due to order cancel (#{$order->order_number})",
                        'created_by' => $request->user()?->id,
                    ]);
                }
            }

            $order->update($changes);

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => 'update_order_status',
                'model_type' => Order::class,
                'model_id' => $order->id,
                'description' => "Updated order #{$order->order_number} status to '{$order->order_status}', payment '{$order->payment_status}'",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        // Tell the customer (confirmed / shipped / delivered / cancelled) unless the admin unticked it.
        $template = \App\Support\EmailTemplateDefaults::STATUS_TEMPLATES[$newStatus] ?? null;
        if ($template && $newStatus !== $oldStatus && $request->boolean('notify_customer', true)) {
            \App\Services\StoreMailer::afterResponse($template, $order->id);
        }
    }

    /** Several invoices in one PDF (one per page), for printing a day's parcels in one go. */
    public function bulkInvoices(Request $request)
    {
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('ids')))), 0, 100);
        $orders = Order::with(['items', 'user', 'payments'])->whereIn('id', $ids)->orderBy('id')->get();
        abort_if($orders->isEmpty(), 404, 'No orders found');

        $shop = self::invoiceShop();
        $style = '';
        $bodies = [];
        foreach ($orders as $order) {
            $html = view('pdf.invoice', compact('order', 'shop'))->render();
            if ($style === '' && preg_match('~<style[^>]*>.*?</style>~s', $html, $m)) {
                $style = $m[0];
            }
            $bodies[] = preg_match('~<body[^>]*>(.*)</body>~s', $html, $m) ? $m[1] : $html;
        }
        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">' . $style . '</head><body>'
            . implode('<div style="page-break-after: always;"></div>', $bodies) . '</body></html>';

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->download('invoices-' . now()->format('Ymd-His') . '.pdf');
    }

    public function downloadInvoice(Request $request, string|int $id)
    {
        $order = Order::with(['items', 'user', 'payments'])->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $shop = self::invoiceShop();
        $pdf = Pdf::loadView('pdf.invoice', compact('order', 'shop'));
        $pdf->setPaper('a4', 'portrait');

        $fileName = "invoice-{$order->order_number}.pdf";

        if ($request->boolean('stream')) {
            return $pdf->stream($fileName);
        }

        return $pdf->download($fileName);
    }
    /** Seller details printed on invoices (Settings → Invoice). PDF fonts are Latin-only, so these are kept in English. */
    public static function invoiceShop(): array
    {
        $s = \App\Models\SiteSetting::whereIn('key', ['invoice_business_name', 'invoice_address', 'invoice_phone', 'invoice_email', 'vat_bin_number', 'invoice_prefix', 'invoice_note'])->pluck('value', 'key');
        $pick = fn (string $k, string $default) => trim((string) ($s[$k] ?? '')) !== '' ? trim((string) $s[$k]) : $default;

        return [
            'name' => $pick('invoice_business_name', 'DRAWER CLOTHING'),
            'address' => $pick('invoice_address', 'Dhaka, Bangladesh'),
            'phone' => $pick('invoice_phone', ''),
            'email' => $pick('invoice_email', ''),
            'bin' => $pick('vat_bin_number', ''),
            'prefix' => $pick('invoice_prefix', 'INV-'),
            'note' => $pick('invoice_note', 'Thank you for shopping with us. Size or fit not right? Exchange within 7 days of delivery.'),
        ];
    }
}
