@php $tones = ['muted' => 'bg-muted', 'progress' => 'bg-primary', 'approved' => 'bg-status-approved', 'pending' => 'bg-status-pending', 'rejected' => 'bg-status-rejected']; @endphp
<section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle flex flex-col gap-4">
    <h2 class="font-headline text-headline-sm text-on-surface">Aktivitas</h2>
    <ol class="flex flex-col gap-3">
        @forelse ($activities as $activity)
            <li class="flex items-start gap-2.5">
                <span class="w-2 h-2 rounded-full {{ $tones[$activity->properties['tone'] ?? 'muted'] ?? 'bg-muted' }} mt-1.5 shrink-0" aria-hidden="true"></span>
                <div class="flex flex-col gap-0.5 min-w-0">
                    <span class="font-body text-body-sm text-on-surface">{{ $activity->causer?->name ?? 'Sistem' }} {{ $activity->description }}</span>
                    <span class="font-body text-body-sm text-muted tabular-nums">{{ $activity->created_at->translatedFormat('d M Y, H:i') }}</span>
                </div>
            </li>
        @empty
            <li class="font-body text-body-sm text-muted">Belum ada aktivitas.</li>
        @endforelse
    </ol>
</section>
