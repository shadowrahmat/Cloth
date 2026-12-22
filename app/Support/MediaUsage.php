<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where is an uploaded file used? Image references are stored as URLs/paths in
 * many columns (and inside JSON), so this searches those columns for the file
 * name. Upload names carry a timestamp + random suffix, so a match is reliable.
 */
class MediaUsage
{
    /** table => [label (Bangla), columns, admin link prefix, display column] */
    private const SOURCES = [
        'products' => ['পণ্য', ['featured_image', 'gallery'], '/admin/products?search=', 'name'],
        'product_variants' => ['পণ্যের সাইজ/রং', ['image'], null, 'sku'],
        'categories' => ['ক্যাটাগরি', ['image', 'banner_image'], '/admin/categories', 'name'],
        'collections' => ['কালেকশন', ['banner_image', 'mobile_banner'], '/admin/resources/collections', 'title'],
        'brands' => ['ব্র্যান্ড', ['logo'], '/admin/resources/brands', 'name'],
        'blog_posts' => ['ব্লগের লেখা', ['featured_image', 'blocks'], '/admin/blog?search=', 'title'],
        'pages' => ['পেজ', ['blocks'], '/admin/content', 'title'],
        'homepage_sections' => ['হোমপেজ সেকশন', ['content'], '/admin/homepage-builder', 'title'],
        'site_settings' => ['সাইট কাস্টমাইজ', ['value'], '/admin/appearance', 'key'],
        'social_gallery_items' => ['ইনস্টাগ্রাম ছবি', ['image'], '/admin/resources/social-gallery-items', 'title'],
        'testimonials' => ['গ্রাহকের মতামত', ['customer_image'], '/admin/resources/testimonials', 'customer_name'],
    ];

    /** Every place that references the file name, for the media details panel. */
    public static function find(string $fileName): array
    {
        $needle = basename($fileName);
        if ($needle === '') {
            return [];
        }

        $hits = [];
        foreach (self::sources() as $table => [$label, $columns, $link, $display]) {
            $rows = DB::table($table)
                ->where(function ($q) use ($columns, $needle) {
                    foreach ($columns as $col) {
                        $q->orWhere($col, 'like', '%' . self::escapeLike($needle) . '%');
                    }
                })
                ->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->limit(20)
                ->get(['id', $display]);

            foreach ($rows as $row) {
                $name = (string) ($row->{$display} ?? "#{$row->id}");
                $hits[] = [
                    'type' => $label,
                    'name' => $name,
                    'link' => $link ? (str_ends_with($link, '=') ? $link . urlencode($name) : $link) : null,
                ];
            }
        }

        return $hits;
    }

    /** All referenced text in one string, to test many files quickly (the "unused" filter). */
    public static function haystack(): string
    {
        $parts = [];
        foreach (self::sources() as $table => [, $columns]) {
            foreach (DB::table($table)->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->get($columns) as $row) {
                foreach ($columns as $col) {
                    $parts[] = (string) ($row->{$col} ?? '');
                }
            }
        }

        return implode("\n", $parts);
    }

    private static function sources(): array
    {
        return array_filter(self::SOURCES, fn ($src, $table) => Schema::hasTable($table)
            && collect($src[1])->every(fn ($c) => Schema::hasColumn($table, $c)), ARRAY_FILTER_USE_BOTH);
    }

    private static function escapeLike(string $s): string
    {
        return addcslashes($s, '%_\\');
    }
}
