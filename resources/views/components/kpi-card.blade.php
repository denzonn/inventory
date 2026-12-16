{{-- Kartu KPI (inventra_detail_supplier.html). iconClass = warna kotak ikon, hintClass = warna teks keterangan. --}}
@props(['label', 'value', 'icon', 'hint' => null, 'iconClass' => 'bg-primary-container text-primary', 'hintClass' => 'text-muted'])
<div class="h-full bg-surface rounded border border-outline-variant shadow-subtle p-5 flex items-center justify-between gap-4">
    <div class="flex flex-col gap-1">
        <span class="font-label text-label-md text-on-surface-variant">{{ $label }}</span>
        <span class="font-headline text-headline-lg text-on-surface tabular-nums">{{ $value }}</span>
        @if ($hint)
            <span class="font-body text-body-sm {{ $hintClass }} tabular-nums">{{ $hint }}</span>
        @endif
    </div>
    <div class="w-10 h-10 rounded {{ $iconClass }} flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined icon-20" aria-hidden="true">{{ $icon }}</span>
    </div>
</div>
