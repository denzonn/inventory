@extends('layouts.app', ['title' => $delivery->number])

{{-- Detail surat jalan (read-only), mengikuti kartu & tabel public/html/inventra_detail_so_*.html. --}}

@section('content')
    @php
        $so = $delivery->salesOrder;
        $readonly = 'w-full px-3 py-2 rounded border border-outline-variant bg-surface-container-low cursor-default text-body-sm text-on-surface';
        $th = 'px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider';
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Penjualan' => null, 'Pengiriman' => route('deliveries.index'), $delivery->number => null]" />
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Surat Jalan {{ $delivery->number }}</h1>
                <a href="{{ $so->url() }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary-container hover:underline">
                    <span class="font-mono text-mono-sm">{{ $so->number }}</span>
                </a>
            </div>
        </div>
        <a href="{{ route('deliveries.print', $delivery) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
            <span class="material-symbols-outlined icon-16" aria-hidden="true">local_shipping</span>
            <span class="font-label text-label-sm">Cetak Surat Jalan</span>
        </a>
    </div>

    <section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            @foreach ([['Customer', $so->customer->name, 3], ['Gudang Asal', $delivery->warehouse->name, 3], ['Tanggal Kirim', $delivery->delivered_at->translatedFormat('d M Y'), 2], ['Alamat Kirim', $so->ship_address ?: ($so->customer->address ?? '—'), 4]] as [$label, $value, $span])
                <div class="md:col-span-{{ $span }} flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface-variant">{{ $label }}</span>
                    <input type="text" value="{{ $value }}" readonly aria-label="{{ $label }}" class="{{ $readonly }}">
                </div>
            @endforeach
        </div>
    </section>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        <div class="px-5 py-3.5 border-b border-outline-variant flex items-center justify-between gap-3">
            <h2 class="font-headline text-headline-sm text-on-surface">Item Dikirim</h2>
            <span class="font-body text-body-sm text-muted">Dibuat oleh {{ $delivery->creator?->name ?? '—' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th class="{{ $th }}">Produk</th>
                        <th class="{{ $th }}">Batch</th>
                        <th class="{{ $th }}">Expired</th>
                        <th class="{{ $th }} text-right">Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @foreach ($delivery->items as $item)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-3 py-3">
                                <span class="font-label text-label-md text-on-surface block">{{ $item->product->name }}</span>
                                <span class="font-mono text-mono-sm text-muted block">{{ $item->product->sku }} · {{ $item->orderItem->unit->code }}</span>
                            </td>
                            <td class="px-3 py-3 font-mono text-mono-sm text-on-surface">{{ $item->batch?->batch_no ?? '—' }}</td>
                            <td class="px-3 py-3 font-body text-body-sm text-on-surface-variant tabular-nums">{{ $item->batch?->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-3 py-3 text-right font-label text-label-md text-status-approved tabular-nums">{{ qty($item->qty) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
