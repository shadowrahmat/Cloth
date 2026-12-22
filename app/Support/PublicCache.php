<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class PublicCache
{
    public const HOMEPAGE_KEY = 'public:homepage:v1';
    public const HOMEPAGE_LITE_KEY = 'public:homepage_lite:v1';
    public const CATEGORIES_KEY = 'public:categories:v1';

    public static function shouldUse(): bool
    {
        return ! app()->runningUnitTests() && ! Preview::active();
    }

    public static function flush(): void
    {
        Cache::forget(self::HOMEPAGE_KEY);
        Cache::forget(self::HOMEPAGE_LITE_KEY);
        Cache::forget(self::CATEGORIES_KEY);
    }
}
