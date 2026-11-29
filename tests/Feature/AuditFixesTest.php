<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_controller_whitelists_sort_and_caps_per_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/resources/shipping-methods?sort_by=non_existent_column&per_page=99999');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 100);
    }

    public function test_cart_service_rejects_quantity_greater_than_available_stock(): void
    {
        $product = Product::create([
            'name' => 'Limited Stock Jacket',
            'slug' => 'limited-stock-jacket',
            'price' => 3500,
            'stock' => 2,
            'track_inventory' => true,
            'status' => 'published',
        ]);

        $session = (string) Str::uuid();
        $response = $this->withHeader('X-Session-Id', $session)->postJson('/api/v1/public/cart/add', [
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_variant_stock_is_single_source_of_truth_on_checkout_and_cancel(): void
    {
        $product = Product::create([
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1200,
            'stock' => 50,
            'track_inventory' => true,
            'status' => 'published',
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'title' => 'Blue / M',
            'sku' => 'SHIRT-M-BLUE',
            'color' => 'Blue',
            'size' => 'M',
            'price' => 1200,
            'stock' => 10,
            'is_active' => true,
        ]);

        ShippingMethod::create([
            'name' => 'Standard',
            'code' => 'standard',
            'rate' => 60,
            'is_active' => true,
        ]);

        $session = (string) Str::uuid();
        $cart = Cart::create(['session_id' => $session]);
        $cart->items()->create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
            'price' => 1200,
        ]);

        $response = $this->withHeader('X-Session-Id', $session)->postJson('/api/v1/public/checkout', [
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'email' => 'alice@example.com',
            'address_line_1' => 'Road 1',
            'city' => 'Dhaka',
            'postal_code' => '1200',
            'payment_method' => 'cod',
            'shipping_method' => 'standard',
        ]);

        $response->assertStatus(201);

        // Product stock should remain 50, variant stock should decrement from 10 to 8
        $this->assertEquals(50, $product->fresh()->stock);
        $this->assertEquals(8, $variant->fresh()->stock);

        $orderId = $response->json('data.order_id');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // Cancel order
        $cancelResponse = $this->actingAs($admin)->putJson("/api/v1/admin/orders/{$orderId}/status", [
            'order_status' => 'cancelled',
        ]);
        $cancelResponse->assertStatus(200);

        // Variant stock restored to 10, product stock unchanged at 50
        $this->assertEquals(50, $product->fresh()->stock);
        $this->assertEquals(10, $variant->fresh()->stock);
    }
}
