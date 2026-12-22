<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\SteadfastCourier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SteadfastCourierTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('role', 'admin')->first();
    }

    private function order(string $status = 'confirmed'): Order
    {
        return Order::create([
            'order_number' => 'ORD-TEST-' . strtoupper(uniqid()),
            'customer_name' => 'Rahim Uddin',
            'customer_email' => 'rahim@example.test',
            'customer_phone' => '01712345678',
            'shipping_address' => ['address_line_1' => 'Mirpur 10', 'city' => 'Dhaka'],
            'subtotal' => 1140, 'discount_amount' => 0, 'shipping_amount' => 60, 'tax_amount' => 0, 'total' => 1200,
            'payment_method' => 'cod', 'payment_status' => 'pending', 'order_status' => $status,
        ]);
    }

    private function configure(): void
    {
        app(SteadfastCourier::class)->saveSettings(['api_key' => 'test-key', 'secret_key' => 'test-secret', 'auto_status' => true]);
    }

    public function test_booking_without_keys_is_refused_and_nothing_is_faked(): void
    {
        Http::fake();
        $order = $this->order();

        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/logistics/consignment', [
            'order_id' => $order->id, 'recipient_name' => 'Rahim', 'recipient_phone' => '01712345678',
            'recipient_address' => 'Mirpur, Dhaka', 'cod_amount' => 1200,
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertSame(0, $order->shipments()->count());
        Http::assertNothingSent();
    }

    public function test_booking_sends_steadfast_headers_and_records_the_real_consignment(): void
    {
        $this->configure();
        Http::fake([
            'portal.packzy.com/api/v1/create_order' => Http::response([
                'status' => 200,
                'message' => 'Consignment has been created successfully.',
                'consignment' => ['consignment_id' => 131822154, 'invoice' => 'X', 'tracking_code' => '7DB724A65D4', 'status' => 'in_review'],
            ]),
        ]);
        $order = $this->order();

        $res = $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/logistics/consignment', [
            'order_id' => $order->id, 'recipient_name' => 'Rahim', 'recipient_phone' => '+880 1712-345678',
            'recipient_address' => 'Mirpur, Dhaka', 'cod_amount' => 1200, 'note' => 'Call first',
        ])->assertCreated();

        $res->assertJsonPath('data.consignment_id', '131822154')->assertJsonPath('data.tracking_code', '7DB724A65D4');
        Http::assertSent(fn (HttpRequest $r) => $r->url() === SteadfastCourier::BASE_URL . '/create_order'
            && $r->hasHeader('Api-Key', 'test-key')
            && $r->hasHeader('Secret-Key', 'test-secret')
            && $r['invoice'] === $order->order_number
            && $r['recipient_phone'] === '01712345678'   // normalised to 11 digits
            && $r['cod_amount'] == 1200);

        $order->refresh();
        $this->assertSame('ready_to_ship', $order->order_status);
        $this->assertSame('7DB724A65D4', $order->tracking_number);

        // the same order cannot be booked twice
        $this->postJson('/api/v1/admin/logistics/consignment', [
            'order_id' => $order->id, 'recipient_name' => 'Rahim', 'recipient_phone' => '01712345678',
            'recipient_address' => 'Mirpur, Dhaka', 'cod_amount' => 1200,
        ])->assertStatus(422);
    }

    public function test_steadfast_error_message_is_shown_and_no_shipment_is_saved(): void
    {
        $this->configure();
        Http::fake(['portal.packzy.com/*' => Http::response(['status' => 400, 'message' => 'Invalid recipient address'], 200)]);
        $order = $this->order();

        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/logistics/consignment', [
            'order_id' => $order->id, 'recipient_name' => 'Rahim', 'recipient_phone' => '01712345678',
            'recipient_address' => 'x', 'cod_amount' => 0,
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Steadfast: Invalid recipient address']);

        $this->assertSame(0, $order->shipments()->count());
    }

    public function test_bad_phone_number_is_rejected_before_calling_steadfast(): void
    {
        $this->configure();
        Http::fake();
        $order = $this->order();

        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/logistics/consignment', [
            'order_id' => $order->id, 'recipient_name' => 'Rahim', 'recipient_phone' => '12345',
            'recipient_address' => 'Mirpur', 'cod_amount' => 100,
        ])->assertStatus(422)->assertJsonValidationErrors('recipient_phone');

        Http::assertNothingSent();
    }

    public function test_refresh_moves_order_forward_and_marks_cod_paid_on_delivery(): void
    {
        $this->configure();
        $order = $this->order('ready_to_ship');
        $shipment = Shipment::create([
            'order_id' => $order->id, 'courier_name' => 'steadfast', 'consignment_id' => '555', 'status' => 'consignment_created',
            'recipient_name' => 'R', 'recipient_phone' => '01712345678', 'recipient_address' => 'A', 'cod_amount' => 100,
        ]);

        Http::fake(['portal.packzy.com/api/v1/status_by_cid/555' => Http::sequence()
            ->push(['status' => 200, 'delivery_status' => 'pending'])
            ->push(['status' => 200, 'delivery_status' => 'delivered'])]);

        $this->actingAs($this->admin(), 'sanctum')->getJson("/api/v1/admin/logistics/{$shipment->id}/track")
            ->assertOk()->assertJsonPath('data.status', 'in_transit');
        $this->assertSame('shipped', $order->fresh()->order_status);

        $this->getJson("/api/v1/admin/logistics/{$shipment->id}/track")->assertOk()->assertJsonPath('data.status', 'delivered');
        $order->refresh();
        $this->assertSame('delivered', $order->order_status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($shipment->fresh()->delivered_at);
    }

    public function test_webhook_requires_the_token_and_updates_the_parcel(): void
    {
        $this->configure();
        $token = app(SteadfastCourier::class)->rotateWebhookToken();
        $order = $this->order('ready_to_ship');
        $shipment = Shipment::create([
            'order_id' => $order->id, 'courier_name' => 'steadfast', 'consignment_id' => '777', 'status' => 'consignment_created',
            'recipient_name' => 'R', 'recipient_phone' => '01712345678', 'recipient_address' => 'A', 'cod_amount' => 100,
        ]);
        $payload = ['consignment_id' => 777, 'status' => 'cancelled'];

        $this->postJson('/api/v1/webhooks/steadfast', $payload)->assertStatus(401);
        $this->withToken('wrong')->postJson('/api/v1/webhooks/steadfast', $payload)->assertStatus(401);
        $this->assertSame('consignment_created', $shipment->fresh()->status);

        $this->withToken($token)->postJson('/api/v1/webhooks/steadfast', $payload)->assertOk()->assertJson(['status' => 'success']);
        $this->assertSame('returned', $shipment->fresh()->status);
        $this->assertSame('ready_to_ship', $order->fresh()->order_status); // a return is left for staff to cancel
    }

    public function test_courier_keys_are_hidden_from_managers_and_generic_settings(): void
    {
        $this->configure();
        $manager = User::create(['name' => 'M', 'email' => 'm-' . uniqid() . '@example.test', 'password' => 'secret123', 'role' => 'manager', 'is_active' => true]);

        $this->actingAs($manager, 'sanctum')->getJson('/api/v1/admin/courier-settings')->assertStatus(403);

        $settings = $this->actingAs($this->admin(), 'sanctum')->getJson('/api/v1/admin/settings')->assertOk()->json('data');
        $this->assertArrayNotHasKey('steadfast_secret_key', $settings);
        $this->assertArrayNotHasKey('steadfast_api_key', $settings);

        $this->getJson('/api/v1/admin/courier-settings')->assertOk()
            ->assertJsonPath('data.api_key', 'test-key')
            ->assertJsonPath('data.has_secret', true)
            ->assertJsonMissing(['test-secret']);
    }
}
