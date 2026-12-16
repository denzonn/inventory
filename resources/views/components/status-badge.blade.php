{{-- Badge status. Pakai :active untuk Aktif/Nonaktif, atau variant (approved|pending|rejected|progress|draft) + slot. --}}
@props(['active' => null, 'variant' => null])
@php
    $variant ??= $active ? 'approved' : 'draft';
    $colors = [
        'approved' => 'bg-status-approved-bg text-status-approved',
        'pending' => 'bg-status-pending-bg text-status-pending',
        'rejected' => 'bg-status-rejected-bg text-status-rejected',
        'progress' => 'bg-status-progress-bg text-status-progress',
        'draft' => 'bg-status-draft-bg text-status-draft',
    ][$variant];
@endphp
<span {{ $attributes->class("inline-flex items-center px-2.5 py-0.5 rounded-full $colors") }}>
    <span class="font-label text-label-sm">{{ $slot->isEmpty() ? ($active ? 'Aktif' : 'Nonaktif') : $slot }}</span>
</span>
