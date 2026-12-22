<?php

use App\Models\HomepageSection;
use Illuminate\Database\Migrations\Migration;

/**
 * New homepage: hero → marquee → categories → new arrivals → spotlight →
 * brand statement → shop the look → best sellers → promise band → newsletter.
 *
 * The old sections (3D favourites, runway editorial, category showcase, brand
 * story, testimonials, Instagram grid) are switched off, not deleted; their
 * previous on/off state is remembered so rollback can restore it.
 */
return new class extends Migration
{
    private const LEGACY = ['favourites_carousel', 'editorial', 'category_showcase', 'brand_story', 'testimonials', 'instagram_gallery'];

    private const TEXTS = [
        'category_grid' => ['eyebrow' => 'ক্যাটাগরি', 'heading' => 'আপনার স্টাইল খুঁজুন'],
        'new_arrivals' => ['eyebrow' => 'নতুন এসেছে', 'heading' => 'এই সপ্তাহের নতুন পোশাক'],
        'best_sellers' => ['eyebrow' => 'সবচেয়ে জনপ্রিয়', 'heading' => 'সর্বাধিক বিক্রিত', 'limit' => 6],
        'newsletter' => [
            'kicker' => 'নিউজলেটার',
            'heading' => 'নতুন কালেকশনের খবর সবার আগে',
            'description' => 'নতুন ড্রপ, সাইজ রিস্টক আর সাবস্ক্রাইবারদের জন্য বিশেষ অফার — মাসে দু-একবার, এর বেশি না।',
            'button_text' => 'সাবস্ক্রাইব',
            'placeholder' => 'name@gmail.com',
        ],
    ];

    private const ORDER = ['hero', 'marquee', 'category_grid', 'new_arrivals', 'spotlight', 'brand_statement', 'shop_the_look', 'best_sellers', 'promise', 'newsletter'];

    public function up(): void
    {
        $new = [
            'marquee' => ['title' => 'চলমান লেখার ব্যান্ড', 'content' => [
                'items' => ['প্রিমিয়াম কটন', '২৬০ GSM হেভিওয়েট', 'সারা দেশে ক্যাশ অন ডেলিভারি', '৭ দিনের সহজ সাইজ এক্সচেঞ্জ', 'নতুন সিজন ২০২৬'],
            ]],
            'spotlight' => ['title' => 'সপ্তাহের স্পটলাইট', 'content' => [
                'product_slug' => '',
                'description' => '',
                'colors' => [],
                'features' => ['২৬০ GSM হেভিওয়েট কম্বড কটন', 'ধোয়ার পরও আকার ঠিক থাকে', '৭ দিনের মধ্যে সহজ সাইজ এক্সচেঞ্জ'],
            ]],
            'brand_statement' => ['title' => 'ব্র্যান্ডের কথা', 'content' => [
                'eyebrow' => 'DRAWER-এর কথা',
                'text' => 'আমরা বানাই প্রতিদিনের পোশাক: ভারী কটন, পরিষ্কার কাট আর এমন ফিট, যা পরে আপনি থাকতে পারেন একদম নিজের মতো।',
                'link_text' => 'আমাদের গল্প পড়ুন',
                'link' => '/about',
            ]],
            'shop_the_look' => ['title' => 'শপ দ্য লুক', 'content' => [
                'image' => '',
                'items' => [],
            ]],
            'promise' => ['title' => 'আমাদের প্রতিশ্রুতি', 'content' => [
                'eyebrow' => 'আমাদের প্রতিশ্রুতি',
                'heading' => 'সততা ও মানের প্রতিশ্রুতি',
                'stats' => [
                    ['number' => '১০০', 'suffix' => '%', 'label' => 'প্রিমিয়াম কটন'],
                    ['number' => '২৬০', 'suffix' => ' GSM', 'label' => 'হেভিওয়েট টি-শার্টের কাপড়'],
                    ['number' => '৪০', 'suffix' => '+ ঘণ্টা', 'label' => 'কারিগরি ও টেইলারিং'],
                    ['number' => '৭', 'suffix' => ' দিন', 'label' => 'সহজ সাইজ এক্সচেঞ্জ'],
                ],
            ]],
        ];

        foreach ($new as $type => $row) {
            if (! HomepageSection::where('type', $type)->exists()) {
                HomepageSection::create(['type' => $type, 'title' => $row['title'], 'content' => $row['content'], 'is_active' => true, 'display_order' => 99]);
            }
        }

        foreach (HomepageSection::whereIn('type', self::LEGACY)->get() as $s) {
            $s->update(['content' => ((array) $s->content) + ['_was_active' => $s->is_active], 'is_active' => false]);
        }

        // new wording for kept sections; the old texts are stored for rollback
        foreach (self::TEXTS as $type => $texts) {
            if ($s = HomepageSection::where('type', $type)->first()) {
                $c = (array) $s->content;
                $c['_previous_texts'] = array_intersect_key($c, $texts);
                $s->update(['content' => array_merge($c, $texts)]);
            }
        }

        // page sections sit after announcement (1) and header (2); legacy ones go below, footer last
        $n = 3;
        foreach (self::ORDER as $type) {
            HomepageSection::where('type', $type)->update(['display_order' => $n++]);
        }
        foreach (self::LEGACY as $type) {
            HomepageSection::where('type', $type)->update(['display_order' => $n++]);
        }
        HomepageSection::where('type', 'footer')->update(['display_order' => $n]);
    }

    public function down(): void
    {
        HomepageSection::whereIn('type', ['marquee', 'spotlight', 'brand_statement', 'promise'])->delete();
        foreach (HomepageSection::whereIn('type', array_keys(self::TEXTS))->get() as $s) {
            $c = (array) $s->content;
            if (! array_key_exists('_previous_texts', $c)) {
                continue;
            }
            $prev = (array) $c['_previous_texts'];
            unset($c['_previous_texts']);
            // fields that did not exist before go away again
            $c = array_diff_key($c, array_diff_key(self::TEXTS[$s->type], $prev));
            $s->update(['content' => array_merge($c, $prev)]);
        }
        foreach (HomepageSection::whereIn('type', self::LEGACY)->get() as $s) {
            $c = (array) $s->content;
            $was = $c['_was_active'] ?? true;
            unset($c['_was_active']);
            $s->update(['content' => $c, 'is_active' => (bool) $was]);
        }
    }
};
