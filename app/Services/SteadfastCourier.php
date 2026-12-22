<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\SiteSetting;
use App\Support\EmailTemplateDefaults;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Steadfast Courier (Packzy) API.
 *
 * Keys are entered in Admin → Courier settings and stored in site_settings
 * (the secret and webhook token encrypted). Endpoints and headers follow the
 * official steadfast-it/SteadFast-Laravel-Package: base
 * https://portal.packzy.com/api/v1, headers Api-Key / Secret-Key, JSON bodies.
 */
class SteadfastCourier
{
    public const BASE_URL = 'https://portal.packzy.com/api/v1';

    public const SETTING_KEYS = ['steadfast_api_key', 'steadfast_secret_key', 'steadfast_webhook_token', 'steadfast_auto_status'];

    /** Steadfast delivery_status → our shipment status and (optionally) the order status it implies. */
    public const STATUS_MAP = [
        'in_review' => ['consignment_created', 'ready_to_ship'],
        'pending' => ['in_transit', 'shipped'],
        'hold' => ['hold', null],
        'delivered_approval_pending' => ['delivered', 'delivered'],
        'partial_delivered_approval_pending' => ['partial_delivered', 'delivered'],
        'cancelled_approval_pending' => ['returned', null],
        'unknown_approval_pending' => ['unknown', null],
        'delivered' => ['delivered', 'delivered'],
        'partial_delivered' => ['partial_delivered', 'delivered'],
        'cancelled' => ['returned', null],
        'unknown' => ['unknown', null],
    ];

    /** Shipment statuses that will not change any more. */
    public const FINAL = ['delivered', 'partial_delivered', 'returned', 'cancelled'];

    public function settings(): array
    {
        $raw = SiteSetting::whereIn('key', self::SETTING_KEYS)->pluck('value', 'key');

        return [
            'api_key' => (string) ($raw['steadfast_api_key'] ?? ''),
            'has_secret' => ! empty($raw['steadfast_secret_key']),
            'has_webhook_token' => ! empty($raw['steadfast_webhook_token']),
            'auto_status' => ($raw['steadfast_auto_status'] ?? '1') !== '0',
            'webhook_url' => url('/api/v1/webhooks/steadfast'),
        ];
    }

    public function saveSettings(array $data): void
    {
        SiteSetting::set('steadfast_api_key', trim((string) ($data['api_key'] ?? '')), 'courier');
        if (! empty($data['secret_key'])) {
            SiteSetting::set('steadfast_secret_key', Crypt::encryptString(trim($data['secret_key'])), 'courier');
        }
        if (array_key_exists('auto_status', $data)) {
            SiteSetting::set('steadfast_auto_status', $data['auto_status'] ? '1' : '0', 'courier', 'boolean');
        }
    }

    /** Create (or replace) the token Steadfast must send with webhook calls; returned once so it can be copied. */
    public function rotateWebhookToken(): string
    {
        $token = Str::random(40);
        SiteSetting::set('steadfast_webhook_token', Crypt::encryptString($token), 'courier');

        return $token;
    }

    public function webhookTokenMatches(?string $bearer): bool
    {
        $stored = (string) SiteSetting::where('key', 'steadfast_webhook_token')->value('value');
        if ($stored === '' || ! $bearer) {
            return false;
        }
        try {
            return hash_equals(Crypt::decryptString($stored), $bearer);
        } catch (\Throwable) {
            return false;
        }
    }

    public function isConfigured(): bool
    {
        $s = $this->settings();

        return $s['api_key'] !== '' && $s['has_secret'];
    }

    private function secret(): string
    {
        $stored = (string) SiteSetting::where('key', 'steadfast_secret_key')->value('value');
        try {
            return $stored !== '' ? Crypt::decryptString($stored) : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private function client()
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Steadfast-এর API Key ও Secret Key দেওয়া হয়নি। কুরিয়ার সেটিং থেকে দিন।');
        }

        return Http::withHeaders([
            'Api-Key' => $this->settings()['api_key'],
            'Secret-Key' => $this->secret(),
            'Accept' => 'application/json',
        ])->asJson()->timeout(30)->baseUrl(self::BASE_URL);
    }

    /** Call the API; throws with Steadfast's own message when it refuses. */
    private function call(string $method, string $uri, array $body = []): array
    {
        try {
            $res = $method === 'POST' ? $this->client()->post($uri, $body) : $this->client()->get($uri);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new RuntimeException('Steadfast-এর সার্ভারে যোগাযোগ করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।');
        }

        $json = $res->json() ?? [];
        if ($res->status() === 401 || $res->status() === 403) {
            throw new RuntimeException('Steadfast API Key বা Secret Key ভুল। কুরিয়ার সেটিং দেখে নিন।');
        }
        if (! $res->successful() || (int) ($json['status'] ?? 200) !== 200) {
            $msg = $json['message'] ?? null;
            if (! $msg && isset($json['errors'])) {
                $msg = collect($json['errors'])->flatten()->implode(' ');
            }
            throw new RuntimeException('Steadfast: ' . ($msg ?: 'অনুরোধ গ্রহণ করেনি (HTTP ' . $res->status() . ')'));
        }

        return $json;
    }

    public function balance(): float
    {
        return (float) ($this->call('GET', '/get_balance')['current_balance'] ?? 0);
    }

    /** Book a parcel for an order and record the shipment. */
    public function createConsignment(Order $order, array $data, ?int $userId = null): Shipment
    {
        $invoice = $order->order_number;
        $json = $this->call('POST', '/create_order', [
            'invoice' => $invoice,
            'recipient_name' => Str::limit($data['recipient_name'], 100, ''),
            'recipient_phone' => $data['recipient_phone'],
            'recipient_address' => Str::limit($data['recipient_address'], 250, ''),
            'cod_amount' => round((float) $data['cod_amount']),
            'note' => $data['note'] ?? null,
            'item_description' => $data['item_description'] ?? null,
        ]);

        $c = $json['consignment'] ?? [];
        if (empty($c['consignment_id'])) {
            throw new RuntimeException('Steadfast কনসাইনমেন্ট নম্বর ফেরত দেয়নি। Steadfast পোর্টালে দেখে নিন।');
        }

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier_name' => 'steadfast',
            'consignment_id' => (string) $c['consignment_id'],
            'tracking_code' => $c['tracking_code'] ?? null,
            'status' => self::STATUS_MAP[$c['status'] ?? 'in_review'][0] ?? 'consignment_created',
            'recipient_name' => $data['recipient_name'],
            'recipient_phone' => $data['recipient_phone'],
            'recipient_address' => $data['recipient_address'],
            'cod_amount' => $data['cod_amount'],
            'courier_response' => $json,
            'dispatched_at' => now(),
        ]);

        $order->update(['tracking_number' => $c['tracking_code'] ?? (string) $c['consignment_id'], 'shipping_method' => 'Steadfast Courier']);
        $this->applyOrderStatus($shipment, $c['status'] ?? 'in_review');

        return $shipment;
    }

    /** Ask Steadfast for the latest status and update the shipment (and order). */
    public function refresh(Shipment $shipment): Shipment
    {
        $json = $this->call('GET', '/status_by_cid/' . rawurlencode($shipment->consignment_id));

        return $this->applyStatus($shipment, (string) ($json['delivery_status'] ?? 'unknown'));
    }

    /** Record a Steadfast delivery_status (from a refresh or the webhook). */
    public function applyStatus(Shipment $shipment, string $deliveryStatus): Shipment
    {
        $mapped = self::STATUS_MAP[$deliveryStatus][0] ?? 'unknown';
        $response = (array) $shipment->courier_response;
        $response['last_status'] = ['delivery_status' => $deliveryStatus, 'at' => now()->toIso8601String()];

        $shipment->update([
            'status' => $mapped,
            'courier_response' => $response,
            'delivered_at' => in_array($mapped, ['delivered', 'partial_delivered'], true) ? ($shipment->delivered_at ?? now()) : $shipment->delivered_at,
        ]);
        $this->applyOrderStatus($shipment, $deliveryStatus);

        return $shipment;
    }

    /**
     * Move the order forward to match the courier (never backwards, never to
     * cancelled — a returned parcel is left for staff to cancel, which also
     * restocks the items). Sends the usual status email to the customer.
     */
    private function applyOrderStatus(Shipment $shipment, string $deliveryStatus): void
    {
        if (! $this->settings()['auto_status']) {
            return;
        }
        $target = self::STATUS_MAP[$deliveryStatus][1] ?? null;
        $order = $shipment->order;
        if (! $target || ! $order) {
            return;
        }

        $flow = ['pending', 'confirmed', 'processing', 'ready_to_ship', 'shipped', 'delivered'];
        $from = array_search($order->order_status, $flow, true);
        $to = array_search($target, $flow, true);
        if ($from === false || $to === false || $to <= $from) {
            return;
        }

        $changes = ['order_status' => $target];
        if ($target === 'delivered' && $order->payment_method === 'cod') {
            $changes['payment_status'] = 'paid'; // the courier collected the cash
        }
        $order->update($changes);

        if ($template = EmailTemplateDefaults::STATUS_TEMPLATES[$target] ?? null) {
            StoreMailer::afterResponse($template, $order->id);
        }
    }
}
