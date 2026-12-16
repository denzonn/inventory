<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Super admin lolos semua permission.
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

        // Nama bulan/hari Indonesia untuk translatedFormat() (mis. "16 Des 2026").
        Carbon::setLocale('id');
    }
}
