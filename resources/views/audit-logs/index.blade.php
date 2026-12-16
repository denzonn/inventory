@extends('layouts.app', ['title' => 'Audit Log'])

{{-- Desain: public/html/inventra_audit_log.html --}}
@section('content')
    @php
        $field = 'w-full rounded border border-outline bg-surface px-2.5 py-1.5 font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $avatars = ['bg-primary-container text-on-primary-container', 'bg-secondary-container text-on-secondary-container', 'bg-status-progress-bg text-status-progress', 'bg-status-pending-bg text-status-pending'];
    @endphp

    <!-- Page Header -->
    <x-page-header title="Audit Log" :breadcrumbs="['Pengaturan' => null, 'Audit Log' => null]" description="Rekam jejak aktivitas pengguna, perubahan data, dan persetujuan dokumen di seluruh cabang." />

    <!-- Filters Card -->
    <form method="GET" aria-label="Filter Audit Log" class="bg-surface border border-outline-variant rounded-lg p-4 shadow-subtle grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <label class="flex flex-col gap-1">
            <span class="font-label text-label-md text-on-surface">User</span>
            <select name="user_id" data-autosubmit class="{{ $field }}">
                <option value="">Semua User</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1">
            <span class="font-label text-label-md text-on-surface">Modul</span>
            <select name="module" data-autosubmit class="{{ $field }}">
                <option value="">Semua Modul</option>
                @foreach (\App\Services\AuditLog::MODULES as $value => $label)
                    <option value="{{ $value }}" @selected(request('module') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1">
            <span class="font-label text-label-md text-on-surface">Aksi</span>
            <select name="event" data-autosubmit class="{{ $field }}">
                <option value="">Semua Aksi</option>
                @foreach (\App\Services\AuditLog::ACTIONS as $value => [$label])
                    <option value="{{ $value }}" @selected(request('event') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1">
            <span class="font-label text-label-md text-on-surface">Rentang Tanggal</span>
            <select name="range" data-autosubmit class="{{ $field }} tabular-nums">
                @foreach (\App\Http\Controllers\AuditLogController::RANGES as $value => $label)
                    <option value="{{ $value }}" @selected((string) request('range') === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </form>

    <!-- Audit Log Table -->
    <section aria-label="Tabel Audit Log" class="bg-surface border border-outline-variant rounded-lg shadow-subtle overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                    <tr>
                        @foreach (['Waktu', 'User', 'Aksi', 'Modul', 'Dokumen', 'Ringkasan', 'IP & Device'] as $th)
                            <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">{{ $th }}</th>
                        @endforeach
                        <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($logs as $log)
                        @php
                            [$actionLabel, $actionClass] = \App\Services\AuditLog::ACTIONS[$log->event] ?? ['Lainnya', 'bg-surface-container text-on-surface-variant'];
                            $doc = \App\Services\AuditLog::document($log);
                            $changes = \App\Services\AuditLog::changes($log);
                            $open = $loop->first && $changes;
                            $device = $log->properties['device'] ?? null;
                        @endphp
                        <tr @class(['bg-primary-container/20' => $open, 'hover:bg-surface-container-low transition-colors duration-state-change' => ! $open]) data-log-row>
                            <td class="px-2 py-2.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $log->created_at->translatedFormat('d M, H:i') }}</td>
                            <td class="px-2 py-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-full {{ $avatars[($log->causer_id ?? 0) % 4] }} inline-flex items-center justify-center shrink-0">
                                        <span class="font-label text-label-sm">{{ initials($log->causer?->name ?? 'Sistem') }}</span>
                                    </span>
                                    <span class="font-label text-label-md text-on-surface">{{ $log->causer?->name ?? 'Sistem' }}</span>
                                </div>
                            </td>
                            <td class="px-2 py-2.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $actionClass }}">
                                    <span class="font-label text-label-sm">{{ $actionLabel }}</span>
                                </span>
                            </td>
                            <td class="px-2 py-2.5 font-body text-body-sm text-on-surface">{{ \App\Services\AuditLog::module($log) }}</td>
                            <td class="px-2 py-2.5">
                                @if ($doc && $doc['url'])
                                    <a href="{{ $doc['url'] }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $doc['text'] }}</a>
                                @elseif ($doc)
                                    <span class="font-mono text-mono-sm text-on-surface-variant">{{ $doc['text'] }}</span>
                                @else
                                    <span class="font-body text-body-sm text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-2 py-2.5 font-body text-body-sm text-on-surface">{{ \App\Services\AuditLog::summary($log) }}</td>
                            <td class="px-2 py-2.5">
                                <div class="flex flex-col">
                                    <span class="font-mono text-mono-sm text-on-surface tabular-nums">{{ $log->properties['ip'] ?? '—' }}</span>
                                    <span @class(['font-label text-label-sm', 'text-on-secondary-container' => $device === 'mobile', 'text-muted' => $device !== 'mobile'])>{{ $device === 'mobile' ? 'Mobile' : ($device ? 'Web' : 'Sistem') }}</span>
                                </div>
                            </td>
                            <td class="px-2 py-2.5 text-right">
                                @if ($changes)
                                    <button type="button" data-diff-toggle="diff-{{ $log->id }}" @class(['toggle-diff-btn inline-flex items-center justify-center w-7 h-7 rounded', 'bg-primary-container text-primary' => $open, 'text-on-surface-variant hover:bg-surface-container' => ! $open]) aria-expanded="{{ $open ? 'true' : 'false' }}" aria-label="{{ $open ? 'Sembunyikan' : 'Tampilkan' }} detail perubahan">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">{{ $open ? 'expand_less' : 'expand_more' }}</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @if ($changes)
                            <tr id="diff-{{ $log->id }}" class="diff-row bg-surface-container-low" @if (! $open) hidden @endif>
                                <td colspan="8" class="px-4 py-3 border-t border-outline-variant">
                                    <div class="flex flex-col gap-2">
                                        <span class="font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Perubahan Data (Sebelum → Sesudah)</span>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            @foreach ($changes as $change)
                                                <div class="bg-surface border border-outline-variant rounded px-3 py-2 flex items-center justify-between gap-2">
                                                    <span class="font-label text-label-md text-on-surface">{{ \Illuminate\Support\Str::ucfirst($change['field']) }}</span>
                                                    <div class="flex items-center gap-2 tabular-nums min-w-0">
                                                        <span class="px-1.5 py-0.5 rounded bg-status-rejected-bg text-status-rejected line-through font-body text-body-sm break-all">{{ \Illuminate\Support\Str::limit($change['old'], 60) }}</span>
                                                        <span class="material-symbols-outlined icon-14 text-muted" aria-hidden="true">arrow_forward</span>
                                                        <span class="px-1.5 py-0.5 rounded bg-surface border border-status-approved text-status-approved font-label text-label-md break-all">{{ \Illuminate\Support\Str::limit($change['new'], 60) }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <x-empty-row colspan="8">Tidak ada aktivitas pada filter terpilih.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$logs" label="aktivitas" variant="arrows" />
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-diff-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const diffRow = document.getElementById(btn.dataset.diffToggle);
                const nextHidden = !diffRow.hidden;
                diffRow.hidden = nextHidden;
                btn.setAttribute('aria-expanded', String(!nextHidden));
                btn.setAttribute('aria-label', (nextHidden ? 'Tampilkan' : 'Sembunyikan') + ' detail perubahan');
                btn.querySelector('span').textContent = nextHidden ? 'expand_more' : 'expand_less';
                ['bg-primary-container', 'text-primary'].forEach((c) => btn.classList.toggle(c, !nextHidden));
                ['text-on-surface-variant', 'hover:bg-surface-container'].forEach((c) => btn.classList.toggle(c, nextHidden));
                const row = btn.closest('[data-log-row]');
                row.classList.toggle('bg-primary-container/20', !nextHidden);
            });
        });
    </script>
@endpush
