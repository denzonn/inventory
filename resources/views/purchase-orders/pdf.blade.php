{{-- PDF Purchase Order (dompdf) — dicetak & dilampirkan ke email supplier. QR = INV:DOC:{nomor}. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order {{ $po->number }}</title>
    @include('orders._pdf-style')
</head>
<body>
    <table>
        <tr>
            <td>
                <h1>PURCHASE ORDER</h1>
                <div>{{ setting('company_name') }} — Cabang {{ $po->warehouse->branch->name }}</div>
                @include('partials.pdf-company')
                <div class="muted">No. {{ $po->number }} · Tanggal {{ $po->order_date->translatedFormat('d M Y') }}</div>
                <div class="muted">Status: {{ $po->status->label() }}{{ $po->expected_date ? ' · Diharapkan '.$po->expected_date->translatedFormat('d M Y') : '' }}</div>
            </td>
            <td class="right" style="width: 90px;"><img src="{{ $qr }}" alt="QR {{ $po->number }}" style="width: 80px; height: 80px;"></td>
        </tr>
    </table>

    <table style="margin: 12px 0;">
        <tr>
            <td class="box" style="width: 50%;">
                <div class="muted">SUPPLIER</div>
                <strong>{{ $po->supplier->name }}</strong> ({{ $po->supplier->code }})<br>
                {{ $po->supplier->contact_person }} {{ $po->supplier->phone }}<br>
                <span class="muted">{{ $po->supplier->address }}</span><br>
                Termin: {{ $po->supplier->payment_term_days ? "NET {$po->supplier->payment_term_days} hari" : 'Tunai' }}
            </td>
            <td class="box">
                <div class="muted">KIRIM KE</div>
                <strong>{{ $po->warehouse->name }}</strong><br>
                {{ $po->warehouse->branch->name }}<br>
                <span class="muted">{{ $po->warehouse->address }}</span>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th style="width: 24px;">No</th><th>Produk</th><th>SKU</th><th class="right">Qty</th><th>Satuan</th><th class="right">Harga</th><th class="right">Diskon</th><th class="right">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($po->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ $item->product->sku }}</td>
                    <td class="right">{{ qty($item->qty) }}</td>
                    <td>{{ $item->unit->code }}</td>
                    <td class="right">{{ rupiah($item->price) }}</td>
                    <td class="right">{{ qty($item->discount_percent) }}%</td>
                    <td class="right">{{ rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
            <tr><td colspan="7" class="right">Subtotal</td><td class="right">{{ rupiah(bcsub($po->gross, $po->discount, 2)) }}</td></tr>
            @if ($po->tax_enabled)
                <tr><td colspan="7" class="right">PPN {{ setting('tax_rate') }}%</td><td class="right">{{ rupiah($po->tax) }}</td></tr>
            @endif
            <tr><td colspan="7" class="right"><strong>Total</strong></td><td class="right"><strong>{{ rupiah($po->total) }}</strong></td></tr>
        </tbody>
    </table>

    @if ($po->notes)
        <p><span class="muted">Catatan:</span> {{ $po->notes }}</p>
    @endif

    <table class="sign" style="margin-top: 24px;">
        <tr>
            <td>( {{ $po->creator?->name ?? '..................' }} )<br><span class="muted">Dibuat</span></td>
            <td>( {{ $po->approver?->name ?? '..................' }} )<br><span class="muted">Disetujui</span></td>
            <td>( .................. )<br><span class="muted">Supplier</span></td>
        </tr>
    </table>
</body>
</html>
