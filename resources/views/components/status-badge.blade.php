{{-- Badge status. Pakai :active untuk Aktif/Nonaktif, atau variant (approved|pending|rejected|progress|draft) + slot.
     :dot="true" = gaya header dokumen (titik + border, inventra_stok_masuk_baru.html). --}}
@props(['active' => null, 'variant' => null, 'dot' => false])
@php
    $variant ??= $active ? 'approved' : 'draft';
    $colors = [
        'approved' => 'bg-status-approved-bg text-status-approved',
        'pending' => 'bg-status-pending-bg text-status-pending',
        'rejected' => 'bg-status-rejected-bg text-status-rejected',
        'progress' => 'bg-status-progress-bg text-status-progress',
        'draft' => 'bg-status-draft-bg text-status-draft',
        'secondary' => 'bg-secondary-container text-on-secondary-container',
    ][$variant];
@endphp
<span {{ $attributes->class(["inline-flex items-center rounded-full $colors", 'gap-1.5 px-2.5 py-1 border border-outline-variant' => $dot, 'px-2.5 py-0.5' => ! $dot]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ ['approved' => 'bg-status-approved', 'pending' => 'bg-status-pending', 'rejected' => 'bg-status-rejected', 'progress' => 'bg-status-progress', 'draft' => 'bg-status-draft', 'secondary' => 'bg-secondary'][$variant] }}" aria-hidden="true"></span>
    @endif
    <span class="font-label text-label-sm">{{ $slot->isEmpty() ? ($active ? 'Aktif' : 'Nonaktif') : $slot }}</span>
</span>
