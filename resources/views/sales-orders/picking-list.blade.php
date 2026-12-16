{{-- Picking list SO (dompdf): sisa qty per item + batch FEFO yang disarankan. QR = INV:DOC:{nomor}. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Picking List {{ $so->number }}</title>
    @include('orders._pdf-style')
</head>
<body>
    <table>
        <tr>
            <td>
                <h1>PICKING LIST</h1>
                <div>{{ setting('company_name') }} — {{ $so->warehouse->name }} ({{ $so->warehouse->branch->name }})</div>
                <div class="muted">SO {{ $so->number }} · {{ $so->customer->name }} · Dicetak {{ now()->translatedFormat('d M Y H:i') }}</div>
            </td>
            <td class="right" style="width: 90px;"><img src="{{ $qr }}" alt="QR {{ $so->number }}" style="width: 80px; height: 80px;"></td>
        </tr>
    </table>

    <table class="items" style="margin-top: 12px;">
        <thead>
            <tr><th style="width: 24px;">No</th><th>Produk</th><th>SKU</th><th class="right">Qty Ambil</th><th>Satuan</th><th>Batch Disarankan (FEFO) · Lokasi</th><th style="width: 50px;">Cek</th></tr>
        </thead>
        <tbody>
            @foreach ($so->items->filter(fn ($i) => (float) $i->remaining() > 0) as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ $item->product->sku }}</td>
                    <td class="right">{{ qty($item->remaining()) }}</td>
                    <td>{{ $item->unit->code }}</td>
                    <td>
                        @forelse ($batches[$item->id] as $b)
                            {{ $b->batch?->batch_no ?? 'Tanpa batch' }}{{ $b->batch?->expired_at ? ' (Exp '.$b->batch->expired_at->translatedFormat('d M y').')' : '' }} — {{ qty($b->qty_on_hand) }}<br>
                        @empty
                            —
                        @endforelse
                    </td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sign" style="margin-top: 24px;">
        <tr>
            <td>( .................. )<br><span class="muted">Picker</span></td>
            <td>( .................. )<br><span class="muted">Checker</span></td>
            <td>( .................. )<br><span class="muted">Kepala Gudang</span></td>
        </tr>
    </table>
</body>
</html>
