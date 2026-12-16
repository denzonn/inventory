<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/** Audit Log: activity log spatie + filter user, modul, aksi, rentang tanggal. */
class AuditLogController extends Controller
{
    public const RANGES = ['1' => 'Hari Ini', '7' => '7 Hari Terakhir', '30' => '30 Hari Terakhir', '' => 'Semua Waktu'];

    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'module' => ['nullable', 'string', 'in:'.implode(',', array_keys(AuditLog::MODULES))],
            'event' => ['nullable', 'string', 'in:'.implode(',', array_keys(AuditLog::ACTIONS))],
            'range' => ['nullable', 'in:1,7,30'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $user = $request->user();
        // Selain super admin hanya melihat aktivitas pengguna di cabang yang sama (CLAUDE.md aturan 4).
        $userIds = $user->isSuperAdmin() ? null : User::whereHas('branches', fn ($q) => $q->whereIn('branches.id', $user->accessibleBranchIds()))->pluck('id');
        $from = $data['from'] ?? (isset($data['range']) ? today()->subDays($data['range'] - 1)->toDateString() : null);

        $logs = Activity::query()
            ->when($userIds, fn ($q, $ids) => $q->whereIn('causer_id', $ids)->where('causer_type', $user->getMorphClass()))
            ->when($data['user_id'] ?? null, fn ($q, $id) => $q->where('causer_id', $id)->where('causer_type', $user->getMorphClass()))
            ->when($data['module'] ?? null, fn ($q, $m) => $m === 'auth' || $m === 'settings' ? $q->where('log_name', $m) : $q->where('subject_type', $m))
            ->when($data['event'] ?? null, fn ($q, $e) => $q->where('event', $e))
            ->when($from, fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->with(['causer', 'subject'])
            ->latest('id')->paginate(25)->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'users' => User::when($userIds, fn ($q, $ids) => $q->whereIn('id', $ids))->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
