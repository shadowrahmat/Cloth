<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds the product data the storefront homepage needs, straight from real
 * products, variants, stock and sales. Section texts and images come from
 * Admin → হোমপেজ বিল্ডার; anything not set there falls back to real data.
 */
class HomepageData
{
    private const SIZE_ORDER = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL'];

    /** @param  Collection<int, \App\Models\HomepageSection>  $sections */
    public function build(Collection $sections): array
    {
        $content = fn (string $type) => (array) ($sections->firstWhere('type', $type)?->content ?? []);

        $newArrivals = $this->published()->latest()->orderByDesc('id')->take(8)->get();

        return [
            'hero' => $this->hero($content('hero')),
            'categories' => $this->categories($content('category_grid')),
            'new_arrivals' => $newArrivals->map(fn ($p) => $this->card($p))->values(),
            'spotlight' => $this->spotlight($content('spotlight'), $newArrivals),
            'look' => $this->look($content('shop_the_look')),
            'lookbook_looks' => $this->lookbookLooks($content('shop_the_look')),
            'lookbook_products' => $this->lookbookProducts(),
            'best_sellers' => $this->bestSellers()->map(fn ($p) => $this->card($p))->values(),
        ];
    }

    /** Resolve admin-configured runway looks (4 looks, up to 4 real products each) in one batch query. */
    private function lookbookLooks(array $c): array
    {
        $rawLooks = array_values(array_filter((array) ($c['looks'] ?? []), 'is_array'));
        if (empty($rawLooks)) {
            return [];
        }

        $allSlugs = [];
        foreach ($rawLooks as $lk) {
            foreach ((array) ($lk['product_slugs'] ?? []) as $slug) {
                if (is_string($slug) && $slug !== '') {
                    $allSlugs[] = $slug;
                }
            }
        }
        $bySlug = $allSlugs
            ? $this->published()->whereIn('slug', array_values(array_unique($allSlugs)))->get()->keyBy('slug')
            : collect();

        $out = [];
        foreach (array_slice($rawLooks, 0, 4) as $idx => $lk) {
            $products = [];
            foreach (array_slice((array) ($lk['product_slugs'] ?? []), 0, 4) as $slug) {
                if (is_string($slug) && $slug !== '' && $bySlug->has($slug)) {
                    $products[] = $this->card($bySlug->get($slug));
                }
            }
            $out[] = [
                'id' => 'look-0' . ($idx + 1),
                'index' => $idx + 1,
                'name' => trim((string) ($lk['name'] ?? '')),
                'tag' => trim((string) ($lk['tag'] ?? '')),
                'modelImage' => trim((string) ($lk['model_image'] ?? '')),
                'products' => $products,
            ];
        }

        return $out;
    }

    /** Up to 16 real published products with images for the 4-look editorial runway (4 per look). */
    private function lookbookProducts(): array
    {
        return $this->published()
            ->orderByDesc('is_featured')
            ->orderByDesc('is_bestseller')
            ->latest()
            ->orderByDesc('id')
            ->take(16)
            ->get()
            ->map(fn ($p) => $this->card($p))
            ->values()
            ->all();
    }

    private function published()
    {
        return Product::with(['category:id,name,slug', 'variants' => fn ($q) => $q->where('is_active', true)])
            ->where('status', 'published')
            ->whereNotNull('featured_image')->where('featured_image', '!=', '');
    }

    /** Compact product for cards, chips and rows. */
    public function card(Product $p): array
    {
        $sale = (float) $p->sale_price > 0 && (float) $p->sale_price < (float) $p->price;
        $variants = $p->variants->map(fn ($v) => [
            'id' => $v->id,
            'size' => $v->size,
            'color' => $v->color,
            'color_code' => $v->color_code,
            'stock' => (int) $v->stock,
            'image' => $v->image,
        ])->values();
        $colors = $p->variants->filter(fn ($v) => $v->color && $v->color_code)
            ->unique(fn ($v) => mb_strtolower($v->color))
            ->map(fn ($v) => ['name' => $v->color, 'code' => $v->color_code])->values();
        $inStock = $variants->isNotEmpty() ? $variants->sum('stock') > 0 : (! $p->track_inventory || (int) $p->stock > 0);

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'sku' => $p->sku,
            'image' => $p->featured_image,
            'category' => $p->category ? ['name' => $p->category->name, 'slug' => $p->category->slug] : null,
            'price' => (float) ($sale ? $p->sale_price : $p->price),
            'compare_at_price' => $sale ? (float) $p->price : null,
            'discount' => $sale ? (int) round((1 - $p->sale_price / $p->price) * 100) : 0,
            'is_new' => (bool) $p->is_new,
            'in_stock' => $inStock,
            'colors' => $colors,
            'variants' => $variants,
        ];
    }

    private function bySlug(?string $slug): ?Product
    {
        return $slug ? $this->published()->where('slug', $slug)->first() : null;
    }

    private function hero(array $c): array
    {
        // no saved slides yet = the storefront shows its 3 standard slides
        $slides = array_values(array_filter((array) ($c['slides'] ?? []), 'is_array')) ?: [[], [], []];
        $slugs = array_filter(array_map(fn ($s) => $s['product_slug'] ?? null, $slides));
        $products = $slugs ? $this->published()->whereIn('slug', $slugs)->get()->keyBy('slug') : collect();
        $fallback = $products->isEmpty() ? $this->published()->latest()->take(count($slides) ?: 3)->get()->values() : collect();

        $out = [];
        foreach ($slides as $i => $s) {
            $p = $products->get($s['product_slug'] ?? '') ?? $fallback->get($i);
            $out[] = ['product' => $p ? $this->card($p) : null];
        }

        return $out;
    }

    /** Up to 4 category cards: the builder's own cards, else the picked or first main categories. */
    private function categories(array $c): array
    {
        // Compute published product counts per category in one grouped query (eliminates N+1 count queries)
        $countsByCat = Product::where('status', 'published')
            ->selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $count = fn (Category $cat): int => (int) $cat->children
            ->pluck('id')
            ->push($cat->id)
            ->sum(fn ($id) => (int) ($countsByCat[$id] ?? 0));

        $slugs = array_values(array_filter((array) ($c['categories'] ?? []), 'is_string'));
        $cats = ($slugs
            ? Category::with('children:id,parent_id')->where('is_active', true)->whereIn('slug', $slugs)->get()
                ->sortBy(fn ($x) => array_search($x->slug, $slugs, true))->values()
            : Category::with('children:id,parent_id')->whereNull('parent_id')->where('is_active', true)->orderBy('display_order')->get()
        )->filter(fn ($x) => $count($x) > 0)->take(4)->values();

        $missingImgIds = $cats->filter(fn (Category $cat) => ! $cat->image)->pluck('id')->all();
        $fallbackImages = $missingImgIds
            ? Product::where('status', 'published')
                ->whereIn('category_id', $missingImgIds)
                ->whereNotNull('featured_image')
                ->where('featured_image', '!=', '')
                ->orderByDesc('id')
                ->get(['category_id', 'featured_image'])
                ->unique('category_id')
                ->pluck('featured_image', 'category_id')
            : collect();

        return $cats->map(function (Category $cat) use ($count, $fallbackImages) {
            $image = $cat->image ?: ($fallbackImages[$cat->id] ?? null);

            return [
                'slug' => $cat->slug,
                'name' => $cat->name,
                'count' => $count($cat),
                'image' => $image,
                'link' => "/category/{$cat->slug}",
            ];
        })->all();
    }

    /** One product with its colours (each with an image) and sizes with stock. */
    private function spotlight(array $c, Collection $newArrivals): ?array
    {
        $p = $this->bySlug($c['product_slug'] ?? null)
            ?? $newArrivals->sortByDesc(fn ($x) => $x->variants->count())->first();
        if (! $p) {
            return null;
        }

        $card = $this->card($p);
        $overrides = collect((array) ($c['colors'] ?? []))->keyBy(fn ($o) => mb_strtolower((string) ($o['name'] ?? '')));

        $groups = $p->variants->groupBy(fn ($v) => mb_strtolower((string) ($v->color ?: '')));
        $colors = $groups->map(function ($vs, $key) use ($p, $overrides) {
            $first = $vs->first();
            $o = (array) ($overrides->get($key) ?? []);

            return [
                'name' => $first->color ?: '',
                'code' => $first->color_code,
                'tint' => $o['tint'] ?? null,
                'image' => ($o['image'] ?? null) ?: ($vs->firstWhere('image')?->image ?: $p->featured_image),
                'sizes' => $vs->sortBy(fn ($v) => ($i = array_search(strtoupper((string) $v->size), self::SIZE_ORDER, true)) === false ? 99 : $i)
                    ->map(fn ($v) => ['variant_id' => $v->id, 'size' => $v->size, 'stock' => (int) $v->stock])->values(),
            ];
        })->values();

        if ($colors->isEmpty()) {
            $colors = collect([['name' => '', 'code' => null, 'tint' => null, 'image' => $p->featured_image, 'sizes' => []]]);
        }

        return $card + [
            'description' => trim((string) ($c['description'] ?? '')) ?: strip_tags((string) $p->short_description),
            'spot_colors' => $colors,
        ];
    }

    /** Model image plus up to 3 products with hotspot positions. */
    private function look(array $c): array
    {
        $items = array_values(array_filter((array) ($c['items'] ?? []), fn ($i) => is_array($i) && ! empty($i['product_slug'])));
        $defaults = [[50, 22], [46, 52], [52, 82]];
        $out = [];
        foreach (array_slice($items, 0, 3) as $i => $item) {
            if ($p = $this->bySlug($item['product_slug'])) {
                $out[] = ['x' => (float) ($item['x'] ?? $defaults[$i][0]), 'y' => (float) ($item['y'] ?? $defaults[$i][1]), 'product' => $this->card($p)];
            }
        }
        if (! $out) {
            foreach ($this->bestSellers()->take(3)->values() as $i => $p) {
                $out[] = ['x' => $defaults[$i][0], 'y' => $defaults[$i][1], 'product' => $this->card($p)];
            }
        }

        return ['image' => $c['image'] ?? '', 'items' => $out];
    }

    /** Top 6 by units sold (cancelled orders excluded); topped up with bestseller-flagged, then newest. */
    private function bestSellers(): Collection
    {
        $ids = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.order_status', ['cancelled', 'refunded'])
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->orderByRaw('SUM(order_items.quantity) DESC')
            ->limit(12)
            ->pluck('order_items.product_id')->all();

        $sold = $ids ? $this->published()->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values() : collect();
        if ($sold->count() < 6) {
            $sold = $sold->concat(
                $this->published()->whereNotIn('id', $sold->pluck('id'))->orderByDesc('is_bestseller')->latest()->take(6 - $sold->count())->get()
            );
        }

        return $sold->take(6)->values();
    }
}
