<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use DatabaseTransactions;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tag = 'zq' . Str::lower(Str::random(5)); // unique word so other products never match
    }

    private function product(string $name, string $category, array $extra = []): Product
    {
        $cat = Category::firstOrCreate(['slug' => Str::slug($category) . '-' . $this->tag], ['name' => $category, 'is_active' => true]);

        return Product::create($extra + [
            'name' => "{$name} {$this->tag}", 'slug' => Str::slug($name) . '-' . Str::lower(Str::random(6)), 'sku' => 'PS-' . Str::upper(Str::random(6)),
            'price' => 990, 'stock' => 5, 'category_id' => $cat->id, 'status' => 'published', 'featured_image' => '/storage/uploads/x.jpg',
        ]);
    }

    private function search(string $q): array
    {
        return $this->getJson('/api/v1/public/search?q=' . rawurlencode($q))->assertOk()->json();
    }

    public function test_bangla_words_find_english_product_names(): void
    {
        $panjabi = $this->product('Heritage Panjabi', 'Panjabi');
        $tee = $this->product('Daily Comfort T-Shirt', 'T-shirt');

        $this->assertSame([$panjabi->id], array_column($this->search("পাঞ্জাবি {$this->tag}")['data'], 'id'));
        $this->assertSame([$tee->id], array_column($this->search("টি-শার্ট {$this->tag}")['data'], 'id'));
        $this->assertSame([$tee->id], array_column($this->search("tshirt {$this->tag}")['data'], 'id'));
    }

    public function test_every_word_must_match_in_any_order_and_fields(): void
    {
        $baggy = $this->product('Men Baggy Fit Pant', 'Trouser');
        $this->product('Slim Chino Pant', 'Trouser');
        $hoodie = $this->product('Winter Hoodie', 'Hoodie');
        ProductVariant::create(['product_id' => $hoodie->id, 'title' => 'Black / XL', 'sku' => $hoodie->sku . '-B', 'color' => 'Black', 'color_code' => '#111111', 'size' => 'XL', 'stock' => 2, 'is_active' => true, 'price' => 990]);

        $this->assertSame([$baggy->id], array_column($this->search("pant baggy {$this->tag}")['data'], 'id'));
        // colour + size come from variants, category from the category name
        $this->assertSame([$hoodie->id], array_column($this->search("কালো xl {$this->tag}")['data'], 'id'));
        $this->assertSame(2, $this->search("trouser {$this->tag}")['total']);
    }

    public function test_name_matches_rank_first(): void
    {
        $inDescription = $this->product('Cotton Shirt', 'Shirts', ['short_description' => 'Pairs well with a polo look']);
        $inName = $this->product('Classic Polo', 'Shirts');

        $ids = array_column($this->search("polo {$this->tag}")['data'], 'id');
        $this->assertSame([$inName->id, $inDescription->id], $ids);
    }

    public function test_no_match_offers_relaxed_results_or_suggestions(): void
    {
        $tee = $this->product('Daily Tee', 'T-shirt');

        // "red" matches nothing but the tag matches: shown as near results
        $r = $this->search("red {$this->tag}");
        $this->assertTrue($r['relaxed']);
        $this->assertContains($tee->id, array_column($r['data'], 'id'));

        $none = $this->search('qqqzzzxxx');
        $this->assertSame(0, $none['total']);
        $this->assertNotEmpty($none['suggestions']);
    }

    public function test_shop_page_uses_the_same_search(): void
    {
        $panjabi = $this->product('Eid Panjabi', 'Panjabi');

        $res = $this->getJson('/api/v1/public/products?search=' . rawurlencode("পাঞ্জাবি {$this->tag}"))->assertOk();
        $this->assertSame([$panjabi->id], array_column($res->json('data'), 'id'));
        $this->getJson('/api/v1/public/products/facets?search=' . rawurlencode("পাঞ্জাবি {$this->tag}"))->assertOk()->assertJsonPath('data.total', 1);
    }
}
