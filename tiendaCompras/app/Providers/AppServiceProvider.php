<?php

namespace App\Providers;

use App\Models\Batch;
use App\Models\Category;
use App\Models\InventoryLog;
use App\Models\Product;
use App\Observers\InvalidateAssistantCatalogCacheObserver;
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
        Product::observe(InvalidateAssistantCatalogCacheObserver::class);
        Batch::observe(InvalidateAssistantCatalogCacheObserver::class);
        Category::observe(InvalidateAssistantCatalogCacheObserver::class);
        InventoryLog::observe(InvalidateAssistantCatalogCacheObserver::class);
    }
}
