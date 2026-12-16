{{-- Surat Jalan transfer (dompdf). QR = INV:DOC:{nomor} untuk dibuka di aplikasi mobile. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan {{ $transfer->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        .items th, .items td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        .items th { background: #f1f5f9; font-size: 9px; text-transform: uppercase; }
        .right { text-align: right !important; }
        .muted { color: #64748b; }
        .box { border: 1px solid #cbd5e1; padding: 8px; vertical-align: top; }
        .sign td { height: 70px; vertical-align: bottom; text-align: center; width: 33%; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td>
                <h1>SURAT JALAN</h1>
                <div>{{ setting('company_name') }} — Transfer Antar Gudang</div>
                <div class="muted">No. {{ $transfer->number }} · Tanggal {{ $transfer->date->translatedFormat('d M Y') }}</div>
                <div class="muted">Status: {{ $transfer->status->label() }}{{ $transfer->sent_at ? ' · Dikirim '.$transfer->sent_at->translatedFormat('d M Y H:i') : '' }}</div>
            </td>
            <td class="right" style="width: 90px;"><img src="{{ $qr }}" alt="QR {{ $transfer->number }}" style="width: 80px; height: 80px;"></td>
        </tr>
    </table>

    <table style="margin: 12px 0;">
        <tr>
            <td class="box" style="width: 50%;">
                <div class="muted">DARI GUDANG</div>
                <strong>{{ $transfer->fromWarehouse->name }}</strong><br>
                {{ $transfer->fromWarehouse->branch->name }}<br>
                <span class="muted">{{ $transfer->fromWarehouse->address }}</span>
            </td>
            <td class="box">
                <div class="muted">KE GUDANG</div>
                <strong>{{ $transfer->toWarehouse->name }}</strong><br>
                {{ $transfer->toWarehouse->branch->name }}<br>
                <span class="muted">{{ $transfer->toWarehouse->address }}</span>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th style="width: 24px;">No</th><th>Produk</th><th>SKU</th><th>Batch</th><th>Expired</th><th class="right">Qty</th><th>Satuan</th></tr>
        </thead>
        <tbody>
            @foreach ($transfer->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ $item->product->sku }}</td>
                    <td>{{ $item->batch?->batch_no ?? '—' }}</td>
                    <td>{{ $item->batch?->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                    <td class="right">{{ qty($item->qty_sent) }}</td>
                    <td>{{ $item->unit->code }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($transfer->notes)
        <p><span class="muted">Catatan:</span> {{ $transfer->notes }}</p>
    @endif

    <table class="sign" style="margin-top: 24px;">
        <tr>
            <td>( {{ $transfer->sender?->name ?? $transfer->creator?->name ?? '..................' }} )<br><span class="muted">Pengirim</span></td>
            <td>( .................. )<br><span class="muted">Pengemudi</span></td>
            <td>( .................. )<br><span class="muted">Penerima</span></td>
        </tr>
    </table>
</body>
</html>
