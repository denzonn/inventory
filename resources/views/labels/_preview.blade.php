{{-- Pratinjau lembar cetak (maks. 12 label pertama). Vars: $type, $labels, $size, $show --}}
@php
    $sizes = \App\Services\LabelService::SIZES;
    $preview = $labels->flatMap(fn ($l) => array_fill(0, min($l['qty'], 12), $l))->take(12);
    $price = fn ($v) => $v >= 1000 ? 'Rp '.number_format($v / 1000, 0, ',', '.').'rb' : rupiah($v);
@endphp
<div class="flex items-center justify-between gap-2 pb-3 border-b border-outline-variant">
    <h2 class="font-headline text-headline-sm text-on-surface">Pratinjau Lembar Cetak</h2>
    <span class="font-label text-label-sm text-muted tabular-nums">{{ $size === 'a4' ? 'A4 · 3 × 10' : $sizes[$size][2].' · '.$sizes[$size][3] }}</span>
</div>

<div class="p-3 rounded border border-outline-variant bg-surface-container flex flex-col gap-3">
    <div class="bg-surface rounded border border-outline-variant p-3 shadow-subtle grid grid-cols-2 gap-2.5">
        @forelse ($preview as $label)
            @if ($type === 'barcode')
                <div class="p-2.5 rounded-sm border border-dashed border-outline bg-surface flex flex-col gap-1">
                    @if ($show['name'])
                        <span class="font-label text-label-sm text-on-surface truncate">{{ $label['title'] }}</span>
                    @endif
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-mono text-mono-sm text-on-surface-variant">{{ $show['sku'] ? $label['caption'] : '' }}</span>
                        @if ($show['price'])
                            <span class="font-label text-label-sm text-on-surface tabular-nums">{{ $price($label['price']) }}</span>
                        @endif
                    </div>
                    <img src="{{ \App\Services\LabelService::dataUri($label['svg']) }}" alt="Barcode {{ $label['code'] }}" class="w-full h-8">
                    <span class="font-mono text-mono-sm text-muted tabular-nums">{{ $label['code'] }}</span>
                </div>
            @else
                <div class="p-2.5 rounded-sm border border-dashed border-outline bg-surface flex items-center gap-2.5">
                    <img src="{{ \App\Services\LabelService::dataUri($label['svg']) }}" alt="QR Code {{ $type === 'qr-batch' ? 'Batch' : 'Lokasi Rak' }} {{ $label['code'] }}" class="w-12 h-12 shrink-0">
                    <div class="flex flex-col min-w-0">
                        @if ($type === 'qr-batch')
                            @if ($show['name'])
                                <span class="font-label text-label-sm text-on-surface truncate">{{ $label['title'] }}</span>
                            @endif
                            <span class="font-mono text-mono-sm text-primary">{{ $label['code'] }}</span>
                            @if ($show['sku'])
                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $label['caption'] }}</span>
                            @endif
                            @if ($show['expiry'] && $label['expiry'])
                                <span class="font-body text-body-sm text-muted tabular-nums">Exp: {{ $label['expiry']->translatedFormat('d M Y') }}</span>
                            @endif
                        @else
                            <span class="font-label text-label-sm text-on-secondary-container">Lokasi Rak</span>
                            <span class="font-headline text-headline-sm text-on-surface font-mono">{{ $label['code'] }}</span>
                            <span class="font-body text-body-sm text-muted truncate">{{ $label['caption'] }}</span>
                        @endif
                    </div>
                </div>
            @endif
        @empty
            <p class="col-span-2 py-8 text-center font-body text-body-sm text-muted">Pratinjau muncul setelah item ditambahkan.</p>
        @endforelse
    </div>
</div>
