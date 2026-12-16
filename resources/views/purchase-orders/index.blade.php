@extends('layouts.app', ['title' => 'Purchase Order'])

{{-- Desain: public/html/inventra_purchase_order.html --}}
@use('App\Enums\PurchaseOrderStatus')

@section('content')
    @php
        $th = 'px-1.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider';
        $iconBtn = 'inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change';
        $user = auth()->user();
    @endphp

    <x-page-header title="Purchase Order" :breadcrumbs="['Pembelian' => null, 'Purchase Order' => null]">
        @can('purchase-order.create')
            <a href="{{ route('purchase-orders.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                <span class="font-label text-label-md">Buat PO</span>
            </a>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        @include('orders._tabs', ['tabs' => PurchaseOrderStatus::tabs(), 'counts' => $statusCounts, 'label' => 'Filter status purchase order'])
        @include('orders._filters', ['partyLabel' => 'Supplier', 'searchLabel' => 'Cari PO', 'searchPlaceholder' => 'No. PO atau supplier...'])

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th class="{{ $th }} whitespace-nowrap">No. PO</th>
                        <th class="{{ $th }} whitespace-nowrap">Tanggal</th>
                        <th class="{{ $th }} whitespace-nowrap">Supplier</th>
                        <th class="{{ $th }} leading-tight">Gudang Tujuan</th>
                        <th class="{{ $th }} leading-tight">Tgl Diharapkan</th>
                        <th class="{{ $th }} text-right whitespace-nowrap">Total (Rp)</th>
                        <th class="{{ $th }} leading-tight">Progres Penerimaan</th>
                        <th class="{{ $th }} whitespace-nowrap">Status</th>
                        <th class="{{ $th }} text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($orders as $po)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-1.5 py-3 whitespace-nowrap">
                                <a href="{{ $po->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $po->number }}</a>
                            </td>
                            <td class="px-1.5 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $po->order_date->translatedFormat('d M Y') }}</td>
                            <td class="px-1.5 py-3">
                                <span class="font-label text-label-md text-on-surface block">{{ $po->supplier->name }}</span>
                                <span class="font-body text-body-sm text-muted block">{{ $po->supplier->code }}</span>
                            </td>
                            <td class="px-1.5 py-3">
                                <span class="font-body text-body-sm text-on-surface block">{{ $po->warehouse->name }}</span>
                                <span class="font-body text-body-sm text-on-secondary-container block">{{ $po->warehouse->branch->name }}</span>
                            </td>
                            <td class="px-1.5 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $po->expected_date?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-1.5 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ rupiah($po->total) }}</td>
                            <td class="px-1.5 py-3 whitespace-nowrap">
                                @include('orders._progress', ['percent' => \App\Models\PurchaseOrder::percent($po->received_base, $po->qty_base), 'variant' => $po->status->variant(), 'label' => 'Progres penerimaan'])
                            </td>
                            <td class="px-1.5 py-3 whitespace-nowrap">
                                <x-status-badge :variant="$po->status->variant()">{{ $po->status->label() }}</x-status-badge>
                            </td>
                            <td class="px-1.5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    @if ($po->status->receivable() && $user->can('stok.create'))
                                        <a href="{{ route('goods-receipts.create', ['purchase_order' => $po->id]) }}" class="px-2 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Terima</span>
                                        </a>
                                    @elseif ($po->status === PurchaseOrderStatus::PendingApproval)
                                        <a href="{{ $po->url() }}" class="px-2 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Tinjau</span>
                                        </a>
                                    @elseif ($po->isDraft() && $user->can('purchase-order.create'))
                                        <a href="{{ route('purchase-orders.edit', $po) }}" aria-label="Edit {{ $po->number }}" class="{{ $iconBtn }}">
                                            <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                                        </a>
                                    @endif
                                    <a href="{{ $po->url() }}" aria-label="Lihat detail {{ $po->number }}" class="{{ $iconBtn }}">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="9">Belum ada purchase order.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$orders" variant="arrows" label="purchase order" />
    </section>
@endsection
