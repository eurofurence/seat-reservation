<?php

namespace App\Providers;

use App\Providers\Socialize\SocialiteIdentityProvider;
use App\Support\InertiaResponseFactory;
use App\Support\PageStats;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Inertia\ResponseFactory;
use Laravel\Socialite\Contracts\Factory;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(PageStats::class);
        $this->app->singleton(ResponseFactory::class, InertiaResponseFactory::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $socialite = $this->app->make(Factory::class);
        $socialite->extend('identity', function () use ($socialite) {
            $config = config('services.identity');

            return $socialite->buildProvider(SocialiteIdentityProvider::class, $config);
        });

        // app(), not $this->app: under Octane each request runs in its own container, with its own PageStats.
        DB::listen(fn (QueryExecuted $query) => app(PageStats::class)->recordQuery($query->time));
    }
}
