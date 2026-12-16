@extends('layouts.app', ['title' => $receipt->number])

{{-- Detail penerimaan (read-only), mengikuti header & tabel public/html/inventra_penerimaan_barang.html. --}}

@section('content')
    @php
        $po = $receipt->purchaseOrder;
        $readonly = 'w-full px-3 py-2 rounded border border-outline-variant bg-surface-container-low cursor-default text-body-sm text-on-surface';
        $th = 'px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider';
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Pembelian' => null, 'Penerimaan Barang' => route('goods-receipts.index'), $receipt->number => null]" />
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Penerimaan {{ $receipt->number }}</h1>
                <a href="{{ $po->url() }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary-container hover:underline">
                    <span class="font-mono text-mono-sm">{{ $po->number }}</span>
                </a>
            </div>
        </div>
        <x-status-badge :variant="$receipt->status->variant()">{{ $receipt->status->label() }}</x-status-badge>
    </div>

    <section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            @foreach ([['Supplier', $po->supplier->name, 3], ['Gudang Penerima', $receipt->warehouse->name, 3], ['Tanggal Terima', $receipt->received_at->translatedFormat('d M Y'), 2], ['No. Surat Jalan Supplier', $receipt->supplier_delivery_no ?? '—', 2], ['Penerima', $receipt->creator?->name ?? '—', 2]] as [$label, $value, $span])
                <div class="md:col-span-{{ $span }} flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface-variant">{{ $label }}</span>
                    <input type="text" value="{{ $value }}" readonly aria-label="{{ $label }}" class="{{ $readonly }}">
                </div>
            @endforeach
            @if ($receipt->photo_path)
                <div class="md:col-span-12">
                    <a href="{{ Storage::disk('public')->url($receipt->photo_path) }}" target="_blank" class="inline-flex items-center gap-1.5 font-label text-label-md text-primary hover:underline">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">description</span> Lihat foto surat jalan / dokumen
                    </a>
                </div>
            @endif
        </div>
    </section>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        <div class="px-5 py-3.5 border-b border-outline-variant">
            <h2 class="font-headline text-headline-sm text-on-surface">Item Diterima</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th class="{{ $th }}">Produk</th>
                        <th class="{{ $th }} text-right">Qty Diterima</th>
                        <th class="{{ $th }}">Batch No.</th>
                        <th class="{{ $th }}">Tgl Expired</th>
                        <th class="{{ $th }}">Lokasi Rak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @foreach ($receipt->items as $item)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2 py-3">
                                <span class="font-label text-label-md text-on-surface block">{{ $item->product->name }}</span>
                                <span class="font-mono text-mono-sm text-muted block">{{ $item->product->sku }} · {{ $item->orderItem->unit->code }}</span>
                            </td>
                            <td class="px-2 py-3 text-right font-label text-label-md text-status-approved tabular-nums">{{ qty($item->qty) }}</td>
                            <td class="px-2 py-3 font-mono text-mono-sm text-on-surface">{{ $item->batch_no ?? '—' }}</td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant tabular-nums">{{ $item->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-2 py-3 font-mono text-mono-sm text-on-surface-variant">{{ $item->location?->code ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
