{{-- Export Posisi Stok (Excel via ViewExport, PDF via dompdf). --}}
@if ($pdf ?? false)
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 3px 4px; }
        th { background: #eee; }
        .r { text-align: right; }
    </style>
    <h3>Posisi Stok — {{ now()->translatedFormat('d M Y H:i') }}</h3>
@endif
<table>
    <thead>
        <tr>
            <th>SKU</th><th>Produk</th><th>Gudang</th><th>Lokasi</th><th>Batch</th><th>Expired</th>
            <th>On Hand</th><th>Direservasi</th><th>Tersedia</th><th>Satuan</th><th>Nilai (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($groups as $group)
            @php $rows = $children[$group->warehouse_id.':'.$group->product_id] ?? collect(); @endphp
            <tr>
                <td>{{ $group->product->sku }}</td>
                <td>{{ $group->product->name }}</td>
                <td>{{ $group->warehouse->name }}</td>
                <td>{{ $rows->count() === 1 ? $rows->first()->location?->code : '' }}</td>
                <td>{{ $rows->count() > 1 ? $rows->count().' baris' : $rows->first()?->batch?->batch_no }}</td>
                <td>{{ $rows->count() === 1 ? $rows->first()->batch?->expired_at?->format('Y-m-d') : '' }}</td>
                <td class="r">{{ (float) $group->on_hand }}</td>
                <td class="r">{{ (float) $group->reserved }}</td>
                <td class="r">{{ (float) $group->on_hand - (float) $group->reserved }}</td>
                <td>{{ $group->product->baseUnit->code }}</td>
                <td class="r">{{ (float) $group->value }}</td>
            </tr>
            @if ($rows->count() > 1)
                @foreach ($rows as $row)
                    <tr>
                        <td></td>
                        <td>↳</td>
                        <td></td>
                        <td>{{ $row->location?->code }}</td>
                        <td>{{ $row->batch?->batch_no }}</td>
                        <td>{{ $row->batch?->expired_at?->format('Y-m-d') }}</td>
                        <td class="r">{{ (float) $row->qty_on_hand }}</td>
                        <td class="r">{{ (float) $row->qty_reserved }}</td>
                        <td class="r">{{ (float) $row->available() }}</td>
                        <td></td>
                        <td class="r">{{ (float) $row->qty_on_hand * (float) $group->product->cost_price }}</td>
                    </tr>
                @endforeach
            @endif
        @endforeach
    </tbody>
</table>
