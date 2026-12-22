<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\SteadfastCourier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class LogisticsController extends Controller
{
    public function __construct(private SteadfastCourier $steadfast) {}

    public function index(Request $request): JsonResponse
    {
        $query = Shipment::with('order:id,order_number,customer_name,order_status,total');

        if ($status = $request->query('status')) {
            $status === 'active'
                ? $query->whereNotIn('status', SteadfastCourier::FINAL)
                : $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('consignment_id', 'like', "%{$search}%")
                  ->orWhere('tracking_code', 'like', "%{$search}%")
                  ->orWhere('recipient_name', 'like', "%{$search}%")
                  ->orWhere('recipient_phone', 'like', "%{$search}%")
                  ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$search}%"));
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(20),
            'counts' => Shipment::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'configured' => $this->steadfast->isConfigured(),
        ]);
    }

    /** Orders that can be sent: confirmed / processing / ready to ship, with no live parcel yet. */
    public function eligible(): JsonResponse
    {
        $orders = Order::whereIn('order_status', ['confirmed', 'processing', 'ready_to_ship'])
            ->whereDoesntHave('shipments', fn ($q) => $q->whereNotIn('status', ['returned', 'cancelled']))
            ->with('items:id,order_id,product_name,quantity,size')
            ->latest()
            ->limit(100)
            ->get(['id', 'order_number', 'customer_name', 'customer_phone', 'shipping_address', 'total', 'payment_status', 'payment_method', 'order_notes', 'created_at']);

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function createConsignment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'recipient_name' => 'required|string|max:100',
            'recipient_phone' => 'required|string|max:20',
            'recipient_address' => 'required|string|max:250',
            'cod_amount' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:500',
        ]);

        // Steadfast wants an 11-digit local number: 01XXXXXXXXX
        $phone = preg_replace('/\D+/', '', $validated['recipient_phone']);
        $phone = preg_replace('/^(?:00)?880/', '', $phone);
        $phone = str_starts_with($phone, '1') ? '0' . $phone : $phone;
        if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
            return response()->json([
                'success' => false,
                'message' => 'ফোন নম্বর ঠিক নেই — ১১ সংখ্যার মোবাইল নম্বর দিন (যেমন 01712345678)।',
                'errors' => ['recipient_phone' => ['Invalid phone number.']],
            ], 422);
        }
        $validated['recipient_phone'] = $phone;

        $order = Order::with('items')->findOrFail($validated['order_id']);
        if ($order->shipments()->whereNotIn('status', ['returned', 'cancelled'])->exists()) {
            return response()->json(['success' => false, 'message' => 'এই অর্ডারের পার্সেল আগেই বুক করা হয়েছে।'], 422);
        }

        $validated['item_description'] = $order->items->map(fn ($i) => $i->product_name . ($i->size ? " ({$i->size})" : '') . " x{$i->quantity}")->implode(', ');

        try {
            $shipment = $this->steadfast->createConsignment($order, $validated, $request->user()?->id);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'create_consignment',
            'model_type' => Order::class,
            'model_id' => $order->id,
            'description' => "Booked Steadfast parcel {$shipment->consignment_id} for order #{$order->order_number}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Steadfast-এ পার্সেল বুক হয়েছে।',
            'data' => $shipment->load('order:id,order_number,customer_name,order_status,total'),
        ], 201);
    }

    /**
     * Book several orders at once from the orders list, using each order's own
     * name, phone, address and COD amount (0 when already paid).
     */
    public function bulkBook(Request $request): JsonResponse
    {
        $data = $request->validate(['order_ids' => 'required|array|min:1|max:100', 'order_ids.*' => 'integer']);

        if (! $this->steadfast->isConfigured()) {
            return response()->json(['success' => false, 'message' => 'Steadfast-এর API Key ও Secret Key দেওয়া হয়নি। কুরিয়ার সেটিং থেকে দিন।'], 422);
        }

        $booked = [];
        $skipped = [];
        foreach (Order::with('items')->whereIn('id', $data['order_ids'])->get() as $order) {
            if ($order->shipments()->whereNotIn('status', ['returned', 'cancelled'])->exists()) {
                $skipped[] = ['order' => $order->order_number, 'reason' => 'আগেই বুক করা'];
                continue;
            }
            if (! in_array($order->order_status, ['confirmed', 'processing', 'ready_to_ship'], true)) {
                $skipped[] = ['order' => $order->order_number, 'reason' => 'কনফার্ম করা হয়নি'];
                continue;
            }

            $a = (array) $order->shipping_address;
            $phone = preg_replace('/^(?:00)?880/', '', preg_replace('/\D+/', '', (string) ($order->customer_phone ?: ($a['phone'] ?? ''))));
            $phone = str_starts_with($phone, '1') ? '0' . $phone : $phone;
            if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
                $skipped[] = ['order' => $order->order_number, 'reason' => 'ফোন নম্বর ঠিক নেই'];
                continue;
            }

            try {
                $shipment = $this->steadfast->createConsignment($order, [
                    'recipient_name' => $order->customer_name ?: 'Customer',
                    'recipient_phone' => $phone,
                    'recipient_address' => implode(', ', array_filter([$a['address_line_1'] ?? '', $a['address_line_2'] ?? '', $a['city'] ?? '', $a['state'] ?? ''])) ?: '—',
                    'cod_amount' => $order->payment_status === 'paid' ? 0 : round((float) $order->total),
                    'note' => $order->order_notes ? mb_substr($order->order_notes, 0, 500) : null,
                    'item_description' => $order->items->map(fn ($i) => $i->product_name . ($i->size ? " ({$i->size})" : '') . " x{$i->quantity}")->implode(', '),
                ], $request->user()?->id);
                $booked[] = ['order' => $order->order_number, 'consignment_id' => $shipment->consignment_id];
            } catch (RuntimeException $e) {
                $skipped[] = ['order' => $order->order_number, 'reason' => $e->getMessage()];
                if (str_contains($e->getMessage(), 'Key')) {
                    break; // wrong keys: stop instead of failing every order
                }
            }
        }

        if ($booked) {
            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => 'create_consignment',
                'model_type' => Order::class,
                'description' => 'Booked ' . count($booked) . ' Steadfast parcels from the orders list',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return response()->json(['success' => true, 'booked' => $booked, 'skipped' => $skipped]);
    }

    /** Ask Steadfast for one parcel's latest status. */
    public function trackStatus(int $id): JsonResponse
    {
        $shipment = Shipment::findOrFail($id);
        try {
            $shipment = $this->steadfast->refresh($shipment);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => $shipment->load('order:id,order_number,customer_name,order_status,total')]);
    }

    /** Refresh every parcel that is still on the way (up to 50 per click). */
    public function refreshAll(): JsonResponse
    {
        $updated = 0;
        $errors = [];
        foreach (Shipment::where('courier_name', 'steadfast')->whereNotIn('status', SteadfastCourier::FINAL)->oldest()->limit(50)->get() as $shipment) {
            try {
                $this->steadfast->refresh($shipment);
                $updated++;
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
                if (str_contains($e->getMessage(), 'Key')) {
                    break; // wrong or missing keys: no point trying the rest
                }
            }
        }

        return response()->json(['success' => ! $errors || $updated > 0, 'updated' => $updated, 'message' => $errors[0] ?? null]);
    }

    public function settings(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->steadfast->settings()]);
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'api_key' => 'nullable|string|max:255',
            'secret_key' => 'nullable|string|max:255',
            'auto_status' => 'nullable|boolean',
        ]);
        $this->steadfast->saveSettings($data);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'update_settings',
            'model_type' => SteadfastCourier::class,
            'description' => 'Updated Steadfast courier settings',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $balance = null;
        $error = null;
        if ($this->steadfast->isConfigured()) {
            try {
                $balance = $this->steadfast->balance(); // proves the keys work
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        return response()->json([
            'success' => true,
            'data' => $this->steadfast->settings() + ['balance' => $balance, 'check_error' => $error],
        ]);
    }

    public function rotateWebhookToken(): JsonResponse
    {
        return response()->json(['success' => true, 'token' => $this->steadfast->rotateWebhookToken()]);
    }

    public function balance(): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'balance' => $this->steadfast->balance()]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Status updates pushed by Steadfast. Register this URL and the token in the
     * Steadfast portal; requests must carry "Authorization: Bearer <token>".
     */
    public function webhook(Request $request): JsonResponse
    {
        if (! $this->steadfast->webhookTokenMatches($request->bearerToken())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $cid = (string) ($request->input('consignment_id') ?? '');
        $status = (string) ($request->input('status') ?? $request->input('delivery_status') ?? '');
        $shipment = $cid !== '' ? Shipment::where('courier_name', 'steadfast')->where('consignment_id', $cid)->first() : null;

        if ($shipment && isset(SteadfastCourier::STATUS_MAP[$status])) {
            $this->steadfast->applyStatus($shipment, $status);
        }

        return response()->json(['status' => 'success']);
    }
}
