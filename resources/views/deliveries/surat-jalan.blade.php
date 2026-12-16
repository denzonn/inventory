{{-- Surat Jalan pengiriman SO (dompdf). QR = INV:DOC:{nomor}. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan {{ $delivery->number }}</title>
    @include('orders._pdf-style')
</head>
<body>
    @php $so = $delivery->salesOrder; @endphp
    <table>
        <tr>
            <td>
                <h1>SURAT JALAN</h1>
                <div>{{ setting('company_name') }} — Pengiriman Penjualan</div>
                <div class="muted">No. {{ $delivery->number }} · Tanggal {{ $delivery->delivered_at->translatedFormat('d M Y') }}</div>
                <div class="muted">Referensi SO: {{ $so->number }}</div>
            </td>
            <td class="right" style="width: 90px;"><img src="{{ $qr }}" alt="QR {{ $delivery->number }}" style="width: 80px; height: 80px;"></td>
        </tr>
    </table>

    <table style="margin: 12px 0;">
        <tr>
            <td class="box" style="width: 50%;">
                <div class="muted">DARI GUDANG</div>
                <strong>{{ $delivery->warehouse->name }}</strong><br>
                {{ $delivery->warehouse->branch->name }}<br>
                <span class="muted">{{ $delivery->warehouse->address }}</span>
            </td>
            <td class="box">
                <div class="muted">KEPADA</div>
                <strong>{{ $so->customer->name }}</strong> ({{ $so->customer->code }})<br>
                {{ $so->customer->contact_person }} {{ $so->customer->phone }}<br>
                <span class="muted">{{ $so->ship_address ?: $so->customer->address }}</span>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th style="width: 24px;">No</th><th>Produk</th><th>SKU</th><th>Batch</th><th>Expired</th><th class="right">Qty</th><th>Satuan</th></tr>
        </thead>
        <tbody>
            @foreach ($delivery->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ $item->product->sku }}</td>
                    <td>{{ $item->batch?->batch_no ?? '—' }}</td>
                    <td>{{ $item->batch?->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                    <td class="right">{{ qty($item->qty) }}</td>
                    <td>{{ $item->orderItem->unit->code }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($delivery->notes)
        <p><span class="muted">Catatan:</span> {{ $delivery->notes }}</p>
    @endif

    <table class="sign" style="margin-top: 24px;">
        <tr>
            <td>( {{ $delivery->creator?->name ?? '..................' }} )<br><span class="muted">Pengirim</span></td>
            <td>( .................. )<br><span class="muted">Pengemudi</span></td>
            <td>( .................. )<br><span class="muted">Penerima</span></td>
        </tr>
    </table>
</body>
</html>
