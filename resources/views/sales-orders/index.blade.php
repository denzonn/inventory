@extends('layouts.app', ['title' => 'Sales Order'])

{{-- Desain: public/html/inventra_sales_order.html --}}
@use('App\Enums\SalesOrderStatus', 'Status')

@section('content')
    @php
        $th = 'px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider';
        $iconBtn = 'inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change';
        $user = auth()->user();
    @endphp

    <x-page-header title="Sales Order" :breadcrumbs="['Penjualan' => null, 'Sales Order' => null]">
        @can('sales-order.create')
            <a href="{{ route('sales-orders.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                <span class="font-label text-label-md">Buat SO</span>
            </a>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        @include('orders._tabs', ['tabs' => Status::tabs(), 'counts' => $statusCounts, 'label' => 'Filter status sales order'])
        @include('orders._filters', ['partyLabel' => 'Customer', 'searchLabel' => 'Cari SO', 'searchPlaceholder' => 'No. SO atau customer...'])

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th class="{{ $th }} whitespace-nowrap">No. SO</th>
                        <th class="{{ $th }} whitespace-nowrap">Tanggal</th>
                        <th class="{{ $th }} whitespace-nowrap">Customer</th>
                        <th class="{{ $th }} whitespace-nowrap">Gudang</th>
                        <th class="{{ $th }} text-right whitespace-nowrap">Total (Rp)</th>
                        <th class="{{ $th }} leading-tight">Progres Pengiriman</th>
                        <th class="{{ $th }} whitespace-nowrap">Status</th>
                        <th class="{{ $th }} text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($orders as $so)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2 py-3 whitespace-nowrap">
                                <a href="{{ $so->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $so->number }}</a>
                            </td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $so->order_date->translatedFormat('d M Y') }}</td>
                            <td class="px-2 py-3">
                                <span class="font-label text-label-md text-on-surface block">{{ $so->customer->name }}</span>
                                <span class="font-body text-body-sm text-muted block">{{ $so->customer->code }}</span>
                            </td>
                            <td class="px-2 py-3">
                                <span class="font-body text-body-sm text-on-surface block">{{ $so->warehouse->name }}</span>
                                <span class="font-body text-body-sm text-on-secondary-container block">{{ $so->warehouse->branch->name }}</span>
                            </td>
                            <td class="px-2 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ rupiah($so->total) }}</td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                @include('orders._progress', ['percent' => \App\Models\PurchaseOrder::percent($so->delivered_base, $so->qty_base), 'variant' => $so->status->variant(), 'width' => 'w-14', 'label' => 'Progres pengiriman'])
                            </td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                <x-status-badge :variant="$so->status->variant()">{{ $so->status->label() }}</x-status-badge>
                            </td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    @if (in_array($so->status, [Status::Picking, Status::PartiallyDelivered], true) && $user->can('stok.create'))
                                        <a href="{{ $so->url() }}#delivery" class="px-2 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Kirim</span>
                                        </a>
                                    @elseif ($so->status === Status::Approved && $user->can('sales-order.update'))
                                        <a href="{{ $so->url() }}" class="px-2 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Picking</span>
                                        </a>
                                    @elseif ($so->status === Status::PendingApproval)
                                        <a href="{{ $so->url() }}" class="px-2 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Tinjau</span>
                                        </a>
                                    @elseif ($so->isDraft() && $user->can('sales-order.create'))
                                        <a href="{{ route('sales-orders.edit', $so) }}" aria-label="Edit {{ $so->number }}" class="{{ $iconBtn }}">
                                            <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                                        </a>
                                    @endif
                                    <a href="{{ $so->url() }}" aria-label="Lihat detail {{ $so->number }}" class="{{ $iconBtn }}">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="8">Belum ada sales order.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$orders" variant="arrows" label="sales order" />
    </section>
@endsection
