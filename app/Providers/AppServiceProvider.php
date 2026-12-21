<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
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

        Gate::define('manage-products', static fn (User $user): bool => (bool) $user->is_admin);
        Gate::define('manage-seller-products', static fn (User $user): bool => $user->isSeller());

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
