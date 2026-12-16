<table>
    <thead>
        <tr><th>Produk</th><th>SKU</th><th>Batch</th><th>Gudang</th><th>Lokasi</th><th>Tgl Expired</th><th>Sisa Hari</th><th>Qty</th><th>Satuan</th><th>Nilai (Rp)</th><th>Supplier</th></tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row->product->name }}</td>
                <td>{{ $row->product->sku }}</td>
                <td>{{ $row->batch->batch_no }}</td>
                <td>{{ $row->warehouse->name }}</td>
                <td>{{ $row->location?->code }}</td>
                <td>{{ $row->batch->expired_at->toDateString() }}</td>
                <td>{{ $row->batch->daysToExpiry() }}</td>
                <td>{{ (float) $row->qty_on_hand }}</td>
                <td>{{ $row->product->baseUnit->code }}</td>
                <td>{{ round($row->qty_on_hand * $row->product->cost_price) }}</td>
                <td>{{ $row->batch->supplier?->name }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
