<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Product search shared by the search box and the shop page.
 *
 * - Every word must match somewhere: name, SKU, short description, category,
 *   brand, or a variant's colour / size ("black xl tee" works in any order).
 * - Bangla and common spellings are understood: "পাঞ্জাবি" finds Panjabi,
 *   "tshirt" / "tee" / "টি-শার্ট" find T-shirts, Bangla digits work.
 * - Results are ranked: name starts with the query, then name contains it,
 *   then everything else.
 */
class ProductSearch
{
    /** Bangla words and alternative spellings → what product data uses. */
    private const SYNONYMS = [
        'পাঞ্জাবি' => ['panjabi', 'punjabi'], 'পাঞ্জাবী' => ['panjabi', 'punjabi'], 'punjabi' => ['panjabi'], 'panjabi' => ['punjabi'],
        'টি-শার্ট' => ['t-shirt', 'tshirt', 'tee'], 'টিশার্ট' => ['t-shirt', 'tshirt', 'tee'], 'টি' => ['t-shirt', 'tee'],
        'tshirt' => ['t-shirt', 'tee'], 't-shirt' => ['tshirt', 'tee'], 'tee' => ['t-shirt', 'tshirt'], 'tees' => ['t-shirt', 'tee'],
        'শার্ট' => ['shirt'], 'shirts' => ['shirt'],
        'পোলো' => ['polo'],
        'প্যান্ট' => ['pant', 'pants', 'trouser'], 'প্যান্টস' => ['pant', 'pants'], 'pants' => ['pant', 'trouser'], 'pant' => ['pants', 'trouser'],
        'ট্রাউজার' => ['trouser'], 'trousers' => ['trouser'], 'trouser' => ['pant', 'pants'],
        'জিন্স' => ['jeans', 'denim'], 'jeans' => ['denim'], 'denim' => ['jeans'], 'ডেনিম' => ['denim', 'jeans'],
        'ব্যাগি' => ['baggy'], 'বক্সি' => ['boxy'], 'ওভারসাইজ' => ['oversized', 'oversize'], 'oversize' => ['oversized'],
        'ড্রপ' => ['drop'], 'শোল্ডার' => ['shoulder'], 'স্লিভলেস' => ['sleeveless'], 'হাফ' => ['half', 'short'], 'ফুল' => ['full'],
        'হাতা' => ['sleeve', 'sleeves'], 'স্লিভ' => ['sleeve', 'sleeves'],
        'লেডিস' => ['ladies', 'women'], 'মেয়েদের' => ['ladies', 'women'], 'women' => ['ladies'], 'ladies' => ['women'],
        'ছেলেদের' => ['men'], 'টপস' => ['tops', 'top'], 'বেল-বটম' => ['bell-bottom', 'bell bottom'],
        'ক্যাজুয়াল' => ['casual'], 'কটন' => ['cotton'], 'সুতি' => ['cotton'], 'জ্যাকেট' => ['jacket'], 'হুডি' => ['hoodie'],
        'কোয়ার্টার' => ['quarter'], 'শর্টস' => ['shorts', 'short'],
        'কালো' => ['black'], 'সাদা' => ['white'], 'নীল' => ['blue', 'navy'], 'নেভি' => ['navy'], 'লাল' => ['red', 'maroon'],
        'সবুজ' => ['green', 'olive'], 'ধূসর' => ['grey', 'gray'], 'গ্রে' => ['grey', 'gray'], 'grey' => ['gray'], 'gray' => ['grey'],
        'বাদামি' => ['brown'], 'খাকি' => ['khaki'], 'মেরুন' => ['maroon'], 'ক্রিম' => ['cream', 'off white'], 'হলুদ' => ['yellow'],
        'গোলাপি' => ['pink'], 'বেগুনি' => ['purple'], 'অলিভ' => ['olive'],
    ];

    /** Words that carry no meaning in a product search. */
    private const STOP = ['the', 'and', 'for', 'with', 'এর', 'জন্য', 'ও', 'আর'];

    /** @return list<list<string>> one list of alternatives per word */
    public static function terms(string $q): array
    {
        $q = mb_strtolower(trim($q));
        $q = strtr($q, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);

        // whole-phrase synonyms first (e.g. "টি-শার্ট" before splitting on "-")
        $groups = [];
        foreach (preg_split('/[\s,]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $word = trim($word, " \t.!?;:'\"()");
            if ($word === '' || in_array($word, self::STOP, true)) {
                continue;
            }
            $alts = [$word];
            if (isset(self::SYNONYMS[$word])) {
                $alts = array_merge($alts, self::SYNONYMS[$word]);
            }
            // simple plural: "shirts" → "shirt"
            if (preg_match('/^[a-z]{4,}s$/', $word)) {
                $alts[] = substr($word, 0, -1);
            }
            // "t-shirt" ⇄ "tshirt"
            if (str_contains($word, '-')) {
                $alts[] = str_replace('-', '', $word);
            }
            $groups[] = array_values(array_unique($alts));
        }

        return array_slice($groups, 0, 6);
    }

    /** Narrow a product query to the search words and rank by relevance. */
    /** $anyWord: match products that have at least one of the words (used when nothing has all of them). */
    public static function apply(Builder $query, string $q, bool $rank = true, bool $anyWord = false): Builder
    {
        $groups = self::terms($q);
        if (! $groups) {
            return $query;
        }

        $like = fn (string $s) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $s) . '%';

        if ($anyWord) {
            $groups = [array_values(array_unique(array_merge(...$groups)))];
        }

        foreach ($groups as $alts) {
            $query->where(function (Builder $w) use ($alts, $like) {
                foreach ($alts as $a) {
                    $l = $like($a);
                    $w->orWhere('products.name', 'like', $l)
                        ->orWhere('products.sku', 'like', $l)
                        ->orWhere('products.short_description', 'like', $l)
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $l)->orWhere('slug', 'like', $l))
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $l))
                        ->orWhereHas('variants', fn ($v) => $v->where('is_active', true)->where(fn ($x) => $x->where('color', 'like', $l)->orWhereRaw('LOWER(size) = ?', [$a])));
                }
            });
        }

        if ($rank && ($order = self::rankOrder($q))) {
            $query->orderByRaw($order[0], $order[1]);
        }

        return $query;
    }

    /**
     * ORDER BY for best match first: 0 name starts with the typed phrase,
     * 1 name contains it, 2 name has the first word (or a synonym), 3 the rest.
     *
     * @return array{0: string, 1: list<string>}|null
     */
    public static function rankOrder(string $q): ?array
    {
        $groups = self::terms($q);
        if (! $groups) {
            return null;
        }
        $esc = fn (string $s) => str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $s);
        $phrase = implode(' ', array_map(fn ($g) => $g[0], $groups));
        $cases = ['WHEN LOWER(products.name) LIKE ? THEN 0', 'WHEN LOWER(products.name) LIKE ? THEN 1'];
        $bindings = [$esc($phrase) . '%', '%' . $esc($phrase) . '%'];
        foreach ($groups[0] as $a) {
            $cases[] = 'WHEN LOWER(products.name) LIKE ? THEN 2';
            $bindings[] = '%' . $esc($a) . '%';
        }

        return ['CASE ' . implode(' ', $cases) . ' ELSE 3 END', $bindings];
    }
}
