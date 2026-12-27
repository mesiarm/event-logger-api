<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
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
        // Scramble's API docs are local-only by default; this is a public demo.
        // The closure needs a nullable param, or Laravel treats it as guest-unsafe
        // and denies without even calling it for an unauthenticated request.
        Gate::define('viewApiDocs', fn ($user = null) => true);
    }
}
