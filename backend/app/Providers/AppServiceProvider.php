<?php

namespace App\Providers;

use App\Http\Middleware\ApiAuthenticate;
use App\Support\TenantContext;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
        $this->app->bind(Authenticate::class, ApiAuthenticate::class);
    }

    public function boot(): void
    {
        //
    }
}
