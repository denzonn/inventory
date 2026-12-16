@extends('layouts.app', ['title' => 'Penerimaan Barang'])

{{-- Tanpa desain khusus: mengikuti pola list public/html/inventra_purchase_order.html. --}}

@section('content')
    @php $th = 'px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap'; @endphp

    <x-page-header title="Penerimaan Barang" :breadcrumbs="['Pembelian' => null, 'Penerimaan Barang' => null]"
        description="Penerimaan dibuat dari halaman detail Purchase Order (tombol Terima Barang)." />

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        @include('orders._filters', ['partyLabel' => 'Supplier', 'searchLabel' => 'Cari Penerimaan', 'searchPlaceholder' => 'No. GR...'])

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        @foreach (['No. GR', 'Tanggal', 'No. PO', 'Supplier', 'Gudang', 'Surat Jalan Supplier', 'Jumlah Item', 'Penerima', 'Status', 'Aksi'] as $label)
                            <th @class([$th, 'text-right' => in_array($label, ['Jumlah Item', 'Aksi'])])>{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($receipts as $receipt)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2 py-3 whitespace-nowrap"><a href="{{ $receipt->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $receipt->number }}</a></td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $receipt->received_at->translatedFormat('d M Y') }}</td>
                            <td class="px-2 py-3 whitespace-nowrap"><a href="{{ $receipt->purchaseOrder->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $receipt->purchaseOrder->number }}</a></td>
                            <td class="px-2 py-3">
                                <span class="font-label text-label-md text-on-surface block">{{ $receipt->purchaseOrder->supplier->name }}</span>
                                <span class="font-body text-body-sm text-muted block">{{ $receipt->purchaseOrder->supplier->code }}</span>
                            </td>
                            <td class="px-2 py-3">
                                <span class="font-body text-body-sm text-on-surface block">{{ $receipt->warehouse->name }}</span>
                                <span class="font-body text-body-sm text-on-secondary-container block">{{ $receipt->warehouse->branch->name }}</span>
                            </td>
                            <td class="px-2 py-3 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $receipt->supplier_delivery_no ?? '—' }}</td>
                            <td class="px-2 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ qty($receipt->total_qty) }} unit ({{ $receipt->items_count }} baris)</td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $receipt->creator?->name ?? '—' }}</td>
                            <td class="px-2 py-3 whitespace-nowrap"><x-status-badge :variant="$receipt->status->variant()">{{ $receipt->status->label() }}</x-status-badge></td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">
                                <a href="{{ $receipt->url() }}" aria-label="Lihat detail {{ $receipt->number }}" class="inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                                    <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="10">Belum ada penerimaan barang.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$receipts" variant="arrows" label="penerimaan" />
    </section>
@endsection
