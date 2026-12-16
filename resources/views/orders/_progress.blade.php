{{-- Bar progres penerimaan/pengiriman. $percent, $variant (status), $width (w-12 / w-14 / w-10), $label (aria). --}}
@php
    $bar = ['draft' => 'bg-muted', 'rejected' => 'bg-muted', 'pending' => 'bg-status-pending', 'secondary' => 'bg-secondary', 'progress' => 'bg-status-progress', 'approved' => 'bg-status-approved'][$variant] ?? 'bg-muted';
    $text = $percent >= 100 ? 'text-status-approved' : ($percent > 0 ? 'text-on-surface' : 'text-muted');
@endphp
<div class="flex items-center gap-1.5">
    <div class="{{ $width ?? 'w-12' }} h-1.5 rounded-full bg-surface-container-high overflow-hidden" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $label ?? 'Progres' }} {{ $percent }}%">
        <div class="h-full {{ $bar }} rounded-full" style="width: {{ $percent }}%"></div>
    </div>
    <span class="font-label text-label-sm {{ $text }} tabular-nums">{{ $percent }}%</span>
</div>
