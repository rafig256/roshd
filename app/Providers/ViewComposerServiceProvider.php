<?php

namespace App\Providers;

use App\Models\InnovatorRequest;
use App\Models\Plan;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewComposerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        View::composer('admin.layouts.partials.sidebar-menu', function ($view) {

            $counts = Cache::remember('menu_badge_counts', 100, function () {
                return [
                    'pending_products' => Product::where('status', 'pending_review')->count(),
                    'pending_innovator_requests' => InnovatorRequest::where('status', 'pending')->count(),
                    'pending_plans' => Plan::where('status', 'pending')->count(),
                ];
            });

            $view->with('menuCounts', $counts);
        });
    }
}
