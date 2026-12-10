<?php

namespace App\Providers;

use App\Models\Event;
use App\Models\InnovatorRequest;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewComposerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->composeAdminSidebar();
        $this->composeHomeStats();
    }

    /* ---------------------------------------------------------
     |  پنل مدیریت: badgeهای منوی کناری
     * --------------------------------------------------------- */
    private function composeAdminSidebar(): void
    {
        View::composer('admin.layouts.partials.sidebar-menu', function ($view) {
            $view->with('menuCounts', $this->adminMenuCounts());
        });
    }

    private function adminMenuCounts(): array
    {
        return Cache::remember('menu_badge_counts', 100, fn () => [
            'pending_products'           => Product::where('status', 'pending_review')->count(),
            'pending_innovator_requests' => InnovatorRequest::where('status', 'pending')->count(),
            'pending_plans'              => Plan::where('status', 'pending')->count(),
        ]);
    }

    /* ---------------------------------------------------------
     |  صفحه اصلی: آمار داینامیک
     * --------------------------------------------------------- */
    private function composeHomeStats(): void
    {
        View::composer('home', function ($view) {
            $view->with('homeStats', $this->homeStats());
        });
    }

    private function homeStats(): array
    {
        // در محیط توسعه همیشه تازه، در production کش ۳۰ دقیقه‌ای
        if (app()->isLocal()) {
            return $this->computeHomeStats();
        }

        return Cache::remember('home_stats', now()->addMinutes(30), fn () => $this->computeHomeStats());
    }

    private function computeHomeStats(): array
    {
        return [
            ['value' => $this->formatStat(Organization::count()),  'label' => 'تیم فعال'],
            ['value' => $this->formatStat(Event::count()),   'label' => 'رویداد برگزار شده'],
            ['value' => $this->formatStat(Plan::count()),            'label' => 'ایده محوری'],
            ['value' => $this->formatStat(User::count()), 'label' => 'اعضا'],
        ];
    }

    private function formatStat(int $n): string
    {
        // ارقام فارسی + علامت +
        $fa = strtr((string) $n, [
            '0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴',
            '5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',
        ]);

        return $fa . '+';
    }
}
