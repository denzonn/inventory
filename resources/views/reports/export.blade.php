{{-- Export laporan generik (Excel via ViewExport, PDF via dompdf). Angka mentah agar bisa dijumlah di Excel. --}}
@if ($pdf ?? false)
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 3px 4px; }
        th { background: #eee; }
        .r { text-align: right; }
        .muted { color: #64748b; }
        .head td { border: 0; padding: 0; }
    </style>
    <table class="head">
        <tr>
            <td>
                <strong>{{ setting('company_name') }}</strong>
                @include('partials.pdf-company')
            </td>
        </tr>
    </table>
@endif
@php $width = count($columns) + (collect($columns)->contains('type', 'product') ? 1 : 0); @endphp
<table>
    <thead>
        <tr><th colspan="{{ $width }}">Laporan {{ $meta['title'] }}</th></tr>
        <tr><th colspan="{{ $width }}">{{ in_array('period', $meta['filters'], true) ? 'Periode '.$from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y') : 'Per '.now()->translatedFormat('d M Y H:i') }} · {{ $branchName }} · {{ $warehouseName }}</th></tr>
        <tr>
            @foreach ($columns as $col)
                @if ($col['type'] === 'product')
                    <th>SKU</th><th>Produk</th>
                @else
                    <th>{{ isset($col['group']) ? $groups[$col['group']][0].' - ' : '' }}{{ $col['label'] }}</th>
                @endif
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                @foreach ($columns as $col)
                    @php $v = $row[$col['key']]; @endphp
                    @if ($col['type'] === 'product')
                        <td>{{ $v['sku'] }}</td><td>{{ $v['name'] }}</td>
                    @elseif (is_array($v))
                        <td>{{ $v['text'] }}</td>
                    @elseif (is_float($v) || is_int($v))
                        <td class="r">{{ round($v, 4) }}</td>
                    @else
                        <td>{{ $v }}</td>
                    @endif
                @endforeach
            </tr>
        @endforeach
    </tbody>
    @if ($totals)
        <tfoot>
            <tr>
                @foreach ($columns as $col)
                    @if ($col['type'] === 'product')
                        <td></td><td><strong>{{ $loop->first ? 'TOTAL' : '' }}</strong></td>
                    @elseif (array_key_exists($col['key'], $totals))
                        <td class="r"><strong>{{ round($totals[$col['key']], 4) }}</strong></td>
                    @else
                        <td>{!! $loop->first ? '<strong>TOTAL</strong>' : '' !!}</td>
                    @endif
                @endforeach
            </tr>
        </tfoot>
    @endif
</table>
