{{-- Lembar label untuk cetak browser (autoprint) & PDF dompdf. Ukuran fisik dari LabelService::SIZES. --}}
@php
    [$w, $h] = \App\Services\LabelService::SIZES[$size];
    $a4 = $size === 'a4';
    $fs = ['33x15' => 5, '50x25' => 7, '100x50' => 12, 'a4' => 7][$size];
    $all = $labels->flatMap(fn ($l) => array_fill(0, $l['qty'], $l))->values();
    $uri = fn ($svg) => \App\Services\LabelService::dataUri($svg);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label {{ \App\Services\LabelService::TYPES[$type] }}</title>
    <style>
        @page { size: {{ $a4 ? 'A4' : $w.'mm '.$h.'mm' }}; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, Arial, sans-serif; font-size: {{ $fs }}pt; color: #000; }
        table.sheet { border-collapse: collapse; table-layout: fixed; }
        td.label { width: {{ $w }}mm; height: {{ $h }}mm; padding: {{ $a4 ? 2 : 1 }}mm {{ $a4 ? 3 : 1.5 }}mm; vertical-align: middle; overflow: hidden; }
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .name { font-weight: bold; white-space: nowrap; overflow: hidden; }
        .row { width: 100%; }
        .right { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .bar { width: 100%; height: {{ round($h * 0.38, 1) }}mm; }
        .qr { width: {{ round($h * 0.8, 1) }}mm; height: {{ round($h * 0.8, 1) }}mm; }
        .big { font-size: {{ $fs * 1.6 }}pt; font-weight: bold; }
    </style>
</head>
<body>
    @foreach ($a4 ? $all->chunk(30) : $all->chunk(1) as $page)
        <div class="page">
            <table class="sheet">
                @foreach ($page->chunk($a4 ? 3 : 1) as $row)
                    <tr>
                        @foreach ($row as $label)
                            <td class="label">
                                @if ($type === 'barcode')
                                    @if ($show['name'])<div class="name">{{ $label['title'] }}</div>@endif
                                    <table class="row"><tr>
                                        <td class="mono">{{ $show['sku'] ? $label['caption'] : '' }}</td>
                                        <td class="right">{{ $show['price'] ? rupiah($label['price']) : '' }}</td>
                                    </tr></table>
                                    <img class="bar" src="{{ $uri($label['svg']) }}" alt="{{ $label['code'] }}">
                                    <div class="mono">{{ $label['code'] }}</div>
                                @else
                                    <table class="row"><tr>
                                        <td style="width: {{ round($h * 0.85, 1) }}mm;"><img class="qr" src="{{ $uri($label['svg']) }}" alt="{{ $label['code'] }}"></td>
                                        <td>
                                            @if ($type === 'qr-batch')
                                                @if ($show['name'])<div class="name">{{ $label['title'] }}</div>@endif
                                                <div class="mono big">{{ $label['code'] }}</div>
                                                @if ($show['sku'])<div class="mono">{{ $label['caption'] }}</div>@endif
                                                @if ($show['expiry'] && $label['expiry'])<div>Exp: {{ $label['expiry']->translatedFormat('d M Y') }}</div>@endif
                                            @else
                                                <div>Lokasi Rak</div>
                                                <div class="mono big">{{ $label['code'] }}</div>
                                                <div>{{ $label['caption'] }}</div>
                                            @endif
                                        </td>
                                    </tr></table>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach
    @if ($all->isEmpty())
        <p style="padding: 10mm;">Daftar cetak kosong.</p>
    @endif
    @if ($autoprint && $all->isNotEmpty())
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
