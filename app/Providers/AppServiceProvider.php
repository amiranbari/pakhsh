<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        Model::preventLazyLoading(! app()->isProduction());

        // Pin the host and scheme to the configured application URL. TLS often
        // ends at the edge, so PHP may see the request as http and build http
        // links for redirects, where the secure session cookie is not sent.
        $appUrl = rtrim((string) config('app.url'), '/');

        if ($appUrl !== '') {
            URL::forceRootUrl($appUrl);
        }

        if (str_starts_with($appUrl, 'https://') || app()->environment('production')) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();
    }

    /**
     * Define the per-IP limits that protect the public and admin routes.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for(
            'public-pages',
            static fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip())
        );

        RateLimiter::for(
            'public-feed',
            static fn (Request $request): Limit => Limit::perMinute(180)->by($request->ip())
        );

        RateLimiter::for(
            'admin',
            static fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip())
        );

        RateLimiter::for(
            'admin-login',
            static fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip())
        );

        RateLimiter::for(
            'admin-write',
            static fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip())
        );

        RateLimiter::for(
            'admin-uploads',
            static fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip())
        );

        RateLimiter::for(
            'admin-sms',
            static fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip())
        );
    }
}
