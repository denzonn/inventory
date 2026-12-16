{{-- Sel expired Posisi Stok. $days=true -> badge "N Hari" bila <= 90 hari, false -> badge berisi tanggal. --}}
@php $left = $batch?->daysToExpiry(); @endphp
@if ($left === null)
    <span class="font-body text-body-sm text-muted">—</span>
@elseif ($left <= 90)
    <span @class(['inline-flex items-center px-2 py-0.5 rounded-full', 'bg-status-rejected-bg text-status-rejected' => $left <= 14, 'bg-status-pending-bg text-status-pending' => $left > 14])>
        <span class="font-label text-label-sm tabular-nums">{{ $left < 0 ? 'Expired' : ($days ? $left.' Hari' : $batch->expired_at->translatedFormat('d M Y')) }}</span>
    </span>
@else
    <span class="font-body text-body-sm text-on-surface-variant tabular-nums">{{ $batch->expired_at->translatedFormat('d M Y') }}</span>
@endif
