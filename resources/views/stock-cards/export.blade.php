{{-- Export Kartu Stok (Excel via ViewExport). --}}
<table>
    <thead>
        <tr><th colspan="9">Kartu Stok {{ $product->sku }} — {{ $product->name }} ({{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }})</th></tr>
        <tr>
            <th>Tanggal &amp; Jam</th><th>No. Dokumen</th><th>Tipe</th><th>Batch</th><th>Keterangan</th>
            <th>Masuk</th><th>Keluar</th><th>Saldo</th><th>User</th>
        </tr>
    </thead>
    <tbody>
        <tr><td colspan="7">Saldo Awal</td><td>{{ $opening }}</td><td></td></tr>
        @foreach ($movements as $m)
            <tr>
                <td>{{ $m->moved_at->format('Y-m-d H:i') }}</td>
                <td>{{ $m->reference->number ?? '' }}</td>
                <td>{{ $m->type->label() }}</td>
                <td>{{ $m->batch?->batch_no }}</td>
                <td>{{ $m->notes }}</td>
                <td>{{ $m->qty > 0 ? (float) $m->qty : '' }}</td>
                <td>{{ $m->qty < 0 ? (float) $m->qty : '' }}</td>
                <td>{{ $m->running }}</td>
                <td>{{ $m->user?->name }}</td>
            </tr>
        @endforeach
        <tr><td colspan="7">Saldo Akhir</td><td>{{ $closing }}</td><td></td></tr>
    </tbody>
</table>
