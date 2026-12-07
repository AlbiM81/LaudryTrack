<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define('access-owner', fn (User $user): bool => $user->hasRole('PEMILIK'));
        Gate::define('access-staff', fn (User $user): bool => $user->hasAnyRole(['KASIR', 'PEMILIK']));
        Gate::define('manage-orders', fn (User $user): bool => $user->hasRole('KASIR') && ! $user->hasRole('PEMILIK'));
        Gate::define('manage-customers', fn (User $user): bool => $user->hasRole('KASIR') && ! $user->hasRole('PEMILIK'));
    }
}
