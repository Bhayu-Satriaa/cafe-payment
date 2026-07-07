<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        } else {
            URL::forceScheme('http');
        }
        URL::forceRootUrl(config('app.url'));

        // Share site owner data to all views (public-facing layout variables)
        View::composer('*', function ($view) {
            static $shared = false;
            if ($shared) return;
            $shared = true;
            try {
                $siteOwner = User::where('role', 'owner')->where('is_active', true)->first();
                $siteName  = $siteOwner?->restaurant_name ?? 'Cafe';
                $view->getFactory()->share([
                    'siteOwner'   => $siteOwner,
                    'siteName'    => $siteName,
                    'siteInitial' => strtoupper(substr($siteName, 0, 1)),
                    'siteLogoUrl' => ($siteOwner && $siteOwner->cafe_logo)
                        ? Storage::url($siteOwner->cafe_logo)
                        : null,
                ]);
            } catch (\Throwable) {
                // DB not ready (migrations running etc.)
                $view->getFactory()->share([
                    'siteOwner' => null, 'siteName' => 'Cafe',
                    'siteInitial' => 'C', 'siteLogoUrl' => null,
                ]);
            }
        });

        // Per-session rate limiters untuk endpoint customer publik
        // Setiap pelanggan punya limit sendiri — tidak terpengaruh IP WiFi cafe
        RateLimiter::for('customer-order', function (Request $request) {
            // Per session: 10 order/menit
            // Per IP: 30 order/menit (cegah spam dari banyak session)
            return [
                Limit::perMinute(10)->by($request->session()->getId()),
                Limit::perMinute(30)->by($request->ip()),
            ];
        });

        RateLimiter::for('customer-action', function (Request $request) {
            return [
                Limit::perMinute(15)->by($request->session()->getId()),
                Limit::perMinute(45)->by($request->ip()),
            ];
        });

        RateLimiter::for('customer-poll', function (Request $request) {
            return [
                Limit::perMinute(30)->by($request->session()->getId()),
                Limit::perMinute(90)->by($request->ip()),
            ];
        });

        // Stricter limit for phone verification (prevent brute-force)
        RateLimiter::for('phone-verify', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->session()->getId()),
                Limit::perMinute(15)->by($request->ip()),
            ];
        });
    }
}
