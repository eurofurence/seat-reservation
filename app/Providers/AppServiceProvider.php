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

        DB::listen(fn (QueryExecuted $query) => $this->app->make(PageStats::class)->recordQuery($query->time));
    }
}
