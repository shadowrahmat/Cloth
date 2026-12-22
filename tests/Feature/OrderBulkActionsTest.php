<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\SteadfastCourier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderBulkActionsTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('role', 'admin')->first();
    }

    private function order(string $status = 'pending', string $phone = '01712345678'): Order
    {
        return Order::create([
            'order_number' => 'ORD-BULK-' . strtoupper(uniqid()),
            'customer_name' => 'Karim',
            'customer_email' => 'karim@example.test',
            'customer_phone' => $phone,
            'shipping_address' => ['address_line_1' => 'Dhanmondi 27', 'city' => 'Dhaka'],
            'subtotal' => 940, 'discount_amount' => 0, 'shipping_amount' => 60, 'tax_amount' => 0, 'total' => 1000,
            'payment_method' => 'cod', 'payment_status' => 'pending', 'order_status' => $status,
        ]);
    }

    public function test_bulk_confirm_changes_every_ticked_order(): void
    {
        $a = $this->order();
        $b = $this->order();

        $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/v1/admin/orders/bulk-status', ['ids' => [$a->id, $b->id], 'order_status' => 'confirmed', 'notify_customer' => false])
            ->assertOk()->assertJsonPath('updated', 2);

        $this->assertSame('confirmed', $a->fresh()->order_status);
        $this->assertSame('confirmed', $b->fresh()->order_status);
    }

    public function test_bulk_status_rejects_unknown_status(): void
    {
        $a = $this->order();
        $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/v1/admin/orders/bulk-status', ['ids' => [$a->id], 'order_status' => 'refunded'])
            ->assertStatus(422);
    }

    public function test_bulk_book_skips_unconfirmed_and_bad_phones(): void
    {
        app(SteadfastCourier::class)->saveSettings(['api_key' => 'k', 'secret_key' => 's', 'auto_status' => true]);
        Http::fake([
            'portal.packzy.com/api/v1/create_order' => Http::response([
                'status' => 200,
                'consignment' => ['consignment_id' => 555001, 'tracking_code' => 'TRK1', 'status' => 'in_review'],
            ]),
        ]);
        $good = $this->order('confirmed', '+880 1812-345678');
        $pending = $this->order('pending');
        $badPhone = $this->order('confirmed', '12345');

        $res = $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/v1/admin/logistics/bulk-book', ['order_ids' => [$good->id, $pending->id, $badPhone->id]])
            ->assertOk();

        $this->assertCount(1, $res->json('booked'));
        $this->assertCount(2, $res->json('skipped'));
        $this->assertSame(1, $good->shipments()->count());
        Http::assertSent(fn ($r) => $r['recipient_phone'] === '01812345678' && (float) $r['cod_amount'] === 1000.0);
    }

    public function test_bulk_invoices_returns_one_pdf(): void
    {
        $a = $this->order();
        $b = $this->order();

        $res = $this->actingAs($this->admin(), 'sanctum')->get("/api/v1/admin/orders/invoices?ids={$a->id},{$b->id}");
        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
    }

    public function test_dashboard_lists_todays_work_and_setup_steps(): void
    {
        $a = $this->order();

        $data = $this->actingAs($this->admin(), 'sanctum')->getJson('/api/v1/admin/dashboard')->assertOk()->json('data');

        $this->assertGreaterThanOrEqual(1, $data['today']['to_confirm']);
        $this->assertContains($a->id, $data['today']['to_confirm_ids']);
        $this->assertEqualsCanonicalizing(['courier', 'email', 'contact', 'invoice', 'pages'], array_column($data['setup'], 'key'));
    }
}
