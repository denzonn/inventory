@extends('layouts.app', ['title' => $so->exists ? 'Edit '.$so->number : 'Buat Sales Order'])

{{-- Desain: public/html/inventra_buat_sales_order.html --}}

@section('content')
    @php
        $field = 'w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $customerId = (int) old('customer_id', $so->customer_id);
        $customer = $customers->firstWhere('id', $customerId);
        $warehouseId = (int) old('warehouse_id', $so->warehouse_id);
        $branchId = $warehouses->firstWhere('id', $warehouseId)?->branch_id;
        $title = $so->exists ? 'Edit '.$so->number : 'Buat Sales Order';
    @endphp

    <form id="order-form" method="POST" action="{{ $so->exists ? route('sales-orders.update', $so) : route('sales-orders.store') }}" data-type="so" data-tax-rate="{{ config('inventory.tax_rate') }}" class="contents">
        @csrf
        @if ($so->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="tax_enabled" value="1">

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-1">
                <x-breadcrumb :items="['Penjualan' => null, 'Sales Order' => route('sales-orders.index'), $title => null]" />
                <div class="flex items-center gap-3">
                    <a href="{{ $so->exists ? $so->url() : route('sales-orders.index') }}" aria-label="Kembali ke daftar Sales Order" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">arrow_back</span>
                    </a>
                    <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">{{ $title }}</h1>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-status-draft-bg text-status-draft">
                <span class="font-label text-label-sm">{{ $so->exists ? 'Draft' : 'Draft Baru' }}</span>
            </span>
        </div>

        @include('orders._alert')

        <section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="so-number" class="font-label text-label-md text-on-surface-variant">No. SO</label>
                    <input id="so-number" type="text" value="{{ $so->number ?? 'Otomatis saat disimpan' }}" readonly class="w-full px-3 py-2 rounded border border-outline-variant bg-surface-container-low font-mono text-mono-sm text-on-surface cursor-default focus-visible:ring-2 focus-visible:ring-primary">
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="so-date" class="font-label text-label-md text-on-surface-variant">Tanggal SO</label>
                    <input id="so-date" name="order_date" type="date" required value="{{ old('order_date', $so->order_date?->toDateString()) }}" class="{{ $field }} tabular-nums">
                    <x-error name="order_date" />
                </div>
                <div class="md:col-span-6 flex flex-col gap-1">
                    <label for="so-customer" class="font-label text-label-md text-on-surface-variant">Customer</label>
                    <div class="relative flex items-center">
                        <span aria-hidden="true" class="material-symbols-outlined icon-16 text-muted absolute left-3 pointer-events-none">search</span>
                        <input id="so-customer" type="text" list="party-options" autocomplete="off" value="{{ $customer ? "{$customer->name} ({$customer->code})" : '' }}" placeholder="Cari nama atau kode customer..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                        <input type="hidden" id="party-id" name="customer_id" value="{{ $customerId ?: '' }}">
                        <datalist id="party-options">
                            @foreach ($customers as $c)
                                <option value="{{ $c->name }} ({{ $c->code }})" data-id="{{ $c->id }}" data-address="{{ $c->address ?: $c->city }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <x-error name="customer_id" />
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="so-cabang" class="font-label text-label-md text-on-surface-variant">Cabang</label>
                    <select id="so-cabang" class="{{ $field }}">
                        @foreach ($branches->whereIn('id', $warehouses->pluck('branch_id')) as $branch)
                            <option value="{{ $branch->id }}" @selected($branch->id === $branchId)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="so-gudang" class="font-label text-label-md text-on-surface-variant">Gudang Asal</label>
                    <select id="so-gudang" name="warehouse_id" required class="{{ $field }}">
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" data-branch="{{ $warehouse->branch_id }}" @selected($warehouse->id === $warehouseId)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                    <x-error name="warehouse_id" />
                </div>
                <div class="md:col-span-2 flex flex-col gap-1">
                    <label for="so-ship-date" class="font-label text-label-md text-on-surface-variant">Tanggal Kirim</label>
                    <input id="so-ship-date" name="ship_date" type="date" value="{{ old('ship_date', $so->ship_date?->toDateString()) }}" class="w-full px-2.5 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="ship_date" />
                </div>
                <div class="md:col-span-4 flex flex-col gap-1">
                    <label for="so-address" class="font-label text-label-md text-on-surface-variant">Alamat Kirim</label>
                    <input id="so-address" name="ship_address" type="text" maxlength="255" value="{{ old('ship_address', $so->ship_address) }}" class="{{ $field }}">
                </div>
                <div class="md:col-span-12 flex flex-col gap-1">
                    <label for="so-notes" class="font-label text-label-md text-on-surface-variant">Catatan</label>
                    <input id="so-notes" name="notes" type="text" maxlength="1000" value="{{ old('notes', $so->notes) }}" placeholder="Catatan pengiriman atau instruksi khusus..." class="{{ $field }} placeholder:text-muted">
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <section class="lg:col-span-9 bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
                <div class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="font-headline text-headline-sm text-on-surface">Daftar Item Penjualan</h2>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant">
                            <span id="item-count" class="font-label text-label-sm tabular-nums">{{ count($items) }} item</span>
                        </span>
                    </div>
                    <button type="button" id="add-item-btn" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-primary-container text-on-primary-container hover:bg-surface-container transition-colors duration-state-change">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                        <span class="font-label text-label-sm">Tambah Item</span>
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-surface-container-low">
                                @foreach (['Produk' => '', 'Satuan' => '', 'Stok Tersedia' => 'leading-tight', 'Qty' => 'text-right', 'Harga' => 'text-right', 'Diskon %' => 'text-right', 'Subtotal' => 'text-right'] as $label => $align)
                                    <th class="px-1.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider {{ $align }}">{{ $label }}</th>
                                @endforeach
                                <th class="px-1.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right"><span class="sr-only">Hapus</span></th>
                            </tr>
                        </thead>
                        <tbody id="so-items-body" class="divide-y divide-outline-variant">
                            @foreach (array_values($items) as $i => $item)
                                @include('orders._item-row', ['type' => 'so'])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <aside class="lg:col-span-3 flex flex-col gap-4">
                <section class="bg-surface rounded border border-outline-variant p-4 shadow-subtle flex flex-col gap-3">
                    <h2 class="font-headline text-headline-sm text-on-surface">Ringkasan Order</h2>
                    <div class="flex flex-col gap-2.5 border-t border-outline-variant pt-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-sm text-on-surface-variant">Subtotal</span>
                            <span id="summary-subtotal" class="font-label text-label-md text-on-surface tabular-nums">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-sm text-on-surface-variant">Diskon</span>
                            <span id="summary-discount" class="font-label text-label-md text-status-approved tabular-nums">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-sm text-on-surface-variant">PPN ({{ config('inventory.tax_rate') }}%)</span>
                            <span id="summary-ppn" class="font-label text-label-md text-on-surface tabular-nums">Rp 0</span>
                        </div>
                    </div>
                    <div class="border-t border-outline-variant pt-3 flex items-baseline justify-between gap-2">
                        <span class="font-label text-label-lg text-on-surface">Total</span>
                        <span id="summary-total" class="font-headline text-headline-md text-primary tabular-nums">Rp 0</span>
                    </div>
                    <div id="stock-warning-banner" hidden class="rounded border border-outline-variant bg-status-rejected-bg px-3 py-2.5 flex items-start gap-2">
                        <span class="material-symbols-outlined icon-16 text-status-rejected shrink-0 mt-0.5" aria-hidden="true">warning</span>
                        <p class="font-body text-body-sm text-status-rejected text-pretty"><span data-over-count>0</span> item melebihi stok tersedia di <span data-warehouse-name></span>.</p>
                    </div>
                </section>
            </aside>
        </div>

        <footer class="bg-surface rounded border border-outline-variant px-5 py-3.5 shadow-subtle flex flex-wrap items-center justify-between gap-3">
            <span class="font-body text-body-sm text-muted">Sesuaikan kuantitas item yang melebihi stok sebelum disetujui (stok direservasi saat disetujui).</span>
            <div class="flex items-center gap-2.5">
                <button type="submit" name="action" value="draft" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">save</span>
                    <span class="font-label text-label-md">Simpan Draft</span>
                </button>
                @if ($canApprove)
                    <button type="submit" name="action" value="approve" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">send</span>
                        <span class="font-label text-label-md">Simpan &amp; Setujui</span>
                    </button>
                @endif
            </div>
        </footer>
    </form>

    <template id="item-template">
        @include('orders._item-row', ['type' => 'so', 'i' => '__i__', 'item' => []])
    </template>
@endsection

@push('scripts')
    @include('orders._form-script', ['data' => compact('products', 'stock')])
@endpush
