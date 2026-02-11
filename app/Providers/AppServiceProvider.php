<?php

namespace App\Providers;

use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\IdentifyTenant;
use App\Models\Task;
use App\Models\User;
use App\Observers\TaskObserver;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\TenantContext::class, function ($app) {
            return new \App\Services\TenantContext;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register middleware aliases
        $this->app['router']->aliasMiddleware('identify.tenant', IdentifyTenant::class);
        $this->app['router']->aliasMiddleware('ensure.tenant', EnsureTenantContext::class);

        // Register model observers
        Task::observe(TaskObserver::class);
        User::observe(UserObserver::class);
    }
}
