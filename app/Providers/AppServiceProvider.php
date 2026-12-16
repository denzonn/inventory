<?php

namespace App\Providers;

use App\Models\Approval;
use App\Services\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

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

        // Audit log: IP, perangkat (web/mobile) & event untuk log manual.
        Activity::saving(fn (Activity $activity) => AuditLog::stamp($activity));

        // Badge sidebar "Approval": jumlah approval yang menunggu keputusan user login.
        View::composer('layouts.app', fn ($view) => $view->with('pendingApprovals', auth()->check() ? Approval::awaiting(auth()->user())->count() : 0));
    }
}
