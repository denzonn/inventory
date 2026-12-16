{{-- Lonceng notifikasi header (inventra_dashboard.html) + dropdown (inventra_audit_log.html). Buka = tandai dibaca & ke URL notifikasi. --}}
@php
    $notifUser = auth()->user();
    $unread = $notifUser->unreadNotifications()->count();
    $notifications = $notifUser->notifications()->latest()->limit(8)->get();
    $notifTones = [
        'primary' => ['bg-primary', 'bg-primary-container text-primary'],
        'approved' => ['bg-status-approved', 'bg-status-approved-bg text-status-approved'],
        'rejected' => ['bg-badge-danger', 'bg-status-rejected-bg text-status-rejected'],
        'pending' => ['bg-status-pending', 'bg-status-pending-bg text-status-pending'],
    ];
@endphp
<div class="relative" id="notif-wrapper" data-dropdown>
    <button type="button" id="notif-bell-btn" aria-label="Notifikasi: {{ $unread }} belum dibaca" aria-expanded="false" aria-haspopup="true" class="dropdown-trigger relative inline-flex items-center justify-center w-9 h-9 rounded border border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change shrink-0">
        <span class="material-symbols-outlined ms-20" aria-hidden="true">notifications</span>
        @if ($unread)
            <span id="notif-badge" aria-hidden="true" class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-4 h-4 px-1 rounded-full bg-badge-danger text-on-badge-danger tabular-nums">
                <span class="font-label text-label-sm">{{ $unread }}</span>
            </span>
        @endif
    </button>

    <div id="notif-dropdown" role="dialog" aria-label="Daftar Notifikasi" class="dropdown-menu hidden absolute right-0 top-full mt-2 w-96 bg-surface border border-outline-variant rounded-lg shadow-dropdown z-30 flex-col overflow-hidden">
        <div class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-2 bg-surface-container-low">
            <div class="flex items-center gap-2">
                <span class="font-headline text-headline-sm text-on-surface">Notifikasi</span>
                <span id="notif-unread-pill" class="inline-flex items-center px-2 py-0.5 rounded-full bg-primary-container text-primary tabular-nums">
                    <span class="font-label text-label-sm">{{ $unread }} baru</span>
                </span>
            </div>
            @if ($unread)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" id="btn-mark-all-read" class="font-label text-label-md text-primary hover:underline">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        <ul class="divide-y divide-outline-variant max-h-80 overflow-y-auto">
            @forelse ($notifications as $notification)
                @php [$dot, $iconTone] = $notifTones[$notification->data['tone'] ?? 'primary'] ?? $notifTones['primary']; @endphp
                <li>
                    <a href="{{ route('notifications.show', $notification->id) }}" class="notif-item px-4 py-3 flex items-start gap-3 hover:bg-surface-container-low transition-colors duration-state-change">
                        <span class="notif-dot w-2 h-2 rounded-full {{ $notification->read_at ? 'bg-outline-variant' : $dot }} shrink-0 mt-1.5" aria-label="{{ $notification->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}"></span>
                        <div class="w-8 h-8 rounded {{ $iconTone }} flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $notification->data['icon'] ?? 'notifications' }}</span>
                        </div>
                        <div class="flex flex-col gap-0.5 min-w-0 flex-1">
                            <span class="font-label text-label-md text-on-surface">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                            <span class="font-body text-body-sm text-on-surface-variant">{{ $notification->data['message'] ?? '' }}</span>
                            <span class="font-body text-body-sm text-muted tabular-nums">{{ $notification->created_at->diffForHumans() }}</span>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-6 text-center font-body text-body-sm text-muted">Belum ada notifikasi.</li>
            @endforelse
        </ul>
    </div>
</div>
