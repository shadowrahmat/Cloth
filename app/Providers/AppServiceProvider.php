<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\SocialGalleryItem;
use App\Models\Testimonial;
use App\Support\PublicCache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $flush = static fn () => PublicCache::flush();

        foreach ([HomepageSection::class, Category::class, Product::class, Testimonial::class, SocialGalleryItem::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }
    }
}
