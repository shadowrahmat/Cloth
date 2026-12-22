<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomepageDataTest extends TestCase
{
    use DatabaseTransactions;

    private function product(string $name, array $extra = []): Product
    {
        $tag = Str::lower(Str::random(6));
        $cat = Category::firstOrCreate(['slug' => 'home-test-cat'], ['name' => 'Home Test', 'is_active' => true]);

        return Product::create($extra + [
            'name' => $name, 'slug' => Str::slug($name) . "-{$tag}", 'sku' => "HD-{$tag}",
            'price' => 1290, 'stock' => 10, 'category_id' => $cat->id, 'status' => 'published',
            'featured_image' => "/storage/uploads/{$tag}.jpg",
        ]);
    }

    private function sell(Product $p, int $qty, string $status = 'delivered'): void
    {
        $order = Order::create([
            'order_number' => 'ORD-HD-' . strtoupper(uniqid()), 'customer_name' => 'Test', 'customer_email' => 't@example.test',
            'customer_phone' => '01712345678', 'shipping_address' => ['address_line_1' => 'x', 'city' => 'Dhaka'],
            'subtotal' => 1290 * $qty, 'discount_amount' => 0, 'shipping_amount' => 0, 'tax_amount' => 0, 'total' => 1290 * $qty,
            'payment_method' => 'cod', 'payment_status' => 'paid', 'order_status' => $status,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p->id, 'product_name' => $p->name, 'sku' => $p->sku, 'price' => 1290, 'quantity' => $qty, 'subtotal' => 1290 * $qty]);
    }

    public function test_best_sellers_follow_real_sales_and_ignore_cancelled_orders(): void
    {
        $top = $this->product('Top Seller Tee');
        $second = $this->product('Second Seller Tee');
        $cancelled = $this->product('Cancelled Only Tee');
        $this->sell($top, 900);
        $this->sell($second, 800);
        $this->sell($cancelled, 5000, 'cancelled');

        $best = $this->getJson('/api/v1/public/homepage')->assertOk()->json('data.home.best_sellers');

        $this->assertCount(6, $best);
        $this->assertSame($top->id, $best[0]['id']);
        $this->assertSame($second->id, $best[1]['id']);
        $this->assertNotSame($cancelled->id, $best[0]['id']);
    }

    public function test_spotlight_has_colours_with_sizes_and_stock(): void
    {
        $p = $this->product('Spotlight Hoodie');
        foreach ([['Black', '#111111', 'M', 4], ['Black', '#111111', 'L', 0], ['Sand', '#D8CCBC', 'M', 2]] as [$color, $code, $size, $stock]) {
            ProductVariant::create(['product_id' => $p->id, 'title' => 'Variant', 'sku' => "{$p->sku}-{$color}-{$size}", 'color' => $color, 'color_code' => $code, 'size' => $size, 'stock' => $stock, 'is_active' => true, 'price' => 1290]);
        }
        HomepageSection::where('type', 'spotlight')->update(['content' => ['product_slug' => $p->slug, 'colors' => [['name' => 'Sand', 'tint' => '#F2EEE7', 'image' => '/storage/uploads/sand.webp']]]]);

        $spot = $this->getJson('/api/v1/public/homepage')->assertOk()->json('data.home.spotlight');

        $this->assertSame($p->id, $spot['id']);
        $colors = collect($spot['spot_colors'])->keyBy('name');
        $this->assertSame(['M', 'L'], array_column($colors['Black']['sizes'], 'size'));   // S-XXL order
        $this->assertSame(0, $colors['Black']['sizes'][1]['stock']);                      // out of stock shown, not hidden
        $this->assertSame('#F2EEE7', $colors['Sand']['tint']);                            // admin tint per colour
        $this->assertSame('/storage/uploads/sand.webp', $colors['Sand']['image']);
    }

    public function test_cards_carry_real_price_sale_and_colours(): void
    {
        $p = $this->product('Sale Card Tee', ['sale_price' => 990]);
        ProductVariant::create(['product_id' => $p->id, 'title' => 'Variant', 'sku' => "{$p->sku}-n", 'color' => 'Navy', 'color_code' => '#1F2A44', 'size' => 'M', 'stock' => 3, 'is_active' => true, 'price' => 990]);

        $card = collect($this->getJson('/api/v1/public/homepage')->assertOk()->json('data.home.new_arrivals'))->firstWhere('id', $p->id);

        $this->assertEquals(990, $card['price']);
        $this->assertEquals(1290, $card['compare_at_price']);
        $this->assertSame(23, $card['discount']);
        $this->assertSame('Navy', $card['colors'][0]['name']);
        $this->assertTrue($card['in_stock']);
    }

    public function test_shop_the_look_uses_admin_products_and_hotspots(): void
    {
        $a = $this->product('Look Jacket');
        $b = $this->product('Look Pants');
        HomepageSection::where('type', 'shop_the_look')->update(['content' => ['image' => '/storage/uploads/look.webp', 'items' => [
            ['product_slug' => $a->slug, 'x' => 40, 'y' => 30],
            ['product_slug' => $b->slug, 'x' => 55, 'y' => 70],
        ]]]);

        $look = $this->getJson('/api/v1/public/homepage')->assertOk()->json('data.home.look');

        $this->assertSame('/storage/uploads/look.webp', $look['image']);
        $this->assertSame([$a->id, $b->id], array_map(fn ($i) => $i['product']['id'], $look['items']));
        $this->assertEquals([40, 30], [$look['items'][0]['x'], $look['items'][0]['y']]);
    }
}
