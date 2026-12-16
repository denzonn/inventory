@extends('layouts.app', ['title' => $po->exists ? 'Edit '.$po->number : 'Buat Purchase Order'])

{{-- Desain: public/html/inventra_buat_purchase_order.html --}}

@section('content')
    @php
        $field = 'w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $supplierId = (int) old('supplier_id', $po->supplier_id);
        $supplier = $suppliers->firstWhere('id', $supplierId);
        $term = fn ($s) => $s?->payment_term_days ? "Termin: NET {$s->payment_term_days} Hari" : 'Termin: Tunai';
        $warehouseId = (int) old('warehouse_id', $po->warehouse_id);
        $branchId = $warehouses->firstWhere('id', $warehouseId)?->branch_id;
        $title = $po->exists ? 'Edit '.$po->number : 'Buat Purchase Order';
    @endphp

    <form id="order-form" method="POST" action="{{ $po->exists ? route('purchase-orders.update', $po) : route('purchase-orders.store') }}" data-type="po" data-tax-rate="{{ config('inventory.tax_rate') }}" class="contents">
        @csrf
        @if ($po->exists)
            @method('PUT')
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-1">
                <x-breadcrumb :items="['Pembelian' => null, 'Purchase Order' => route('purchase-orders.index'), $title => null]" />
                <div class="flex items-center gap-3">
                    <a href="{{ $po->exists ? $po->url() : route('purchase-orders.index') }}" aria-label="Kembali ke daftar Purchase Order" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">arrow_back</span>
                    </a>
                    <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">{{ $title }}</h1>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-status-draft-bg text-status-draft">
                <span class="font-label text-label-sm">{{ $po->exists ? 'Draft' : 'Draft Baru' }}</span>
            </span>
        </div>

        @include('orders._alert')

        <section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="po-number" class="font-label text-label-md text-on-surface-variant">No. PO</label>
                    <input id="po-number" type="text" value="{{ $po->number ?? 'Otomatis saat disimpan' }}" readonly class="w-full px-3 py-2 rounded border border-outline-variant bg-surface-container-low font-mono text-mono-sm text-on-surface cursor-default focus-visible:ring-2 focus-visible:ring-primary">
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="po-date" class="font-label text-label-md text-on-surface-variant">Tanggal PO</label>
                    <input id="po-date" name="order_date" type="date" required value="{{ old('order_date', $po->order_date?->toDateString()) }}" class="{{ $field }} tabular-nums">
                    <x-error name="order_date" />
                </div>
                <div class="md:col-span-6 flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <label for="po-supplier" class="font-label text-label-md text-on-surface-variant">Supplier</label>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container">
                            <span class="material-symbols-outlined icon-14" aria-hidden="true">payments</span>
                            <span id="payment-term" class="font-label text-label-sm">{{ $supplier ? $term($supplier) : 'Termin: —' }}</span>
                        </span>
                    </div>
                    <div class="relative flex items-center">
                        <span aria-hidden="true" class="material-symbols-outlined icon-16 text-muted absolute left-3 pointer-events-none">search</span>
                        <input id="po-supplier" type="text" list="party-options" autocomplete="off" value="{{ $supplier ? "{$supplier->name} ({$supplier->code})" : '' }}" placeholder="Cari nama atau kode supplier..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                        <input type="hidden" id="party-id" name="supplier_id" value="{{ $supplierId ?: '' }}">
                        <datalist id="party-options">
                            @foreach ($suppliers as $s)
                                <option value="{{ $s->name }} ({{ $s->code }})" data-id="{{ $s->id }}" data-term="{{ $term($s) }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <x-error name="supplier_id" />
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="po-cabang" class="font-label text-label-md text-on-surface-variant">Cabang</label>
                    <select id="po-cabang" class="{{ $field }}">
                        @foreach ($branches->whereIn('id', $warehouses->pluck('branch_id')) as $branch)
                            <option value="{{ $branch->id }}" @selected($branch->id === $branchId)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4 flex flex-col gap-1">
                    <label for="po-gudang" class="font-label text-label-md text-on-surface-variant">Gudang Tujuan</label>
                    <select id="po-gudang" name="warehouse_id" required class="{{ $field }}">
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" data-branch="{{ $warehouse->branch_id }}" @selected($warehouse->id === $warehouseId)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                    <x-error name="warehouse_id" />
                </div>
                <div class="md:col-span-2 flex flex-col gap-1">
                    <label for="po-expected" class="font-label text-label-md text-on-surface-variant">Tgl Diharapkan</label>
                    <input id="po-expected" name="expected_date" type="date" value="{{ old('expected_date', $po->expected_date?->toDateString()) }}" class="w-full px-2.5 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="expected_date" />
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="po-notes" class="font-label text-label-md text-on-surface-variant">Catatan</label>
                    <input id="po-notes" name="notes" type="text" value="{{ old('notes', $po->notes) }}" maxlength="1000" placeholder="Catatan untuk supplier atau gudang..." class="{{ $field }} placeholder:text-muted">
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <section class="lg:col-span-9 bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
                <div class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="font-headline text-headline-sm text-on-surface">Daftar Item Pembelian</h2>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant">
                            <span id="item-count" class="font-label text-label-sm tabular-nums">{{ count($items) }} item</span>
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="low-stock-btn" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                            <span class="material-symbols-outlined icon-16 text-status-pending" aria-hidden="true">warning_amber</span>
                            <span class="font-label text-label-sm">Tambah dari Stok Menipis</span>
                        </button>
                        <button type="button" id="add-item-btn" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-primary-container text-on-primary-container hover:bg-surface-container transition-colors duration-state-change">
                            <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                            <span class="font-label text-label-sm">Tambah Item</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-surface-container-low">
                                @foreach (['Produk' => '', 'Satuan' => '', 'Qty' => 'text-right', 'Harga Satuan' => 'text-right', 'Diskon %' => 'text-right', 'Subtotal' => 'text-right'] as $label => $align)
                                    <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider {{ $align }}">{{ $label }}</th>
                                @endforeach
                                <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right"><span class="sr-only">Hapus</span></th>
                            </tr>
                        </thead>
                        <tbody id="po-items-body" class="divide-y divide-outline-variant">
                            @foreach (array_values($items) as $i => $item)
                                @include('orders._item-row', ['type' => 'po'])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <aside class="lg:col-span-3 flex flex-col gap-4">
                <section class="bg-surface rounded border border-outline-variant p-4 shadow-subtle flex flex-col gap-3">
                    <h2 class="font-headline text-headline-sm text-on-surface">Ringkasan Biaya</h2>
                    <div class="flex flex-col gap-2.5 border-t border-outline-variant pt-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-sm text-on-surface-variant">Subtotal</span>
                            <span id="summary-subtotal" class="font-label text-label-md text-on-surface tabular-nums">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-sm text-on-surface-variant">Diskon Item</span>
                            <span id="summary-discount" class="font-label text-label-md text-status-approved tabular-nums">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-1">
                            <label for="ppn-toggle" class="flex items-center gap-2 cursor-pointer">
                                <input type="hidden" name="tax_enabled" value="0">
                                <input id="ppn-toggle" name="tax_enabled" value="1" type="checkbox" @checked(old('tax_enabled', $po->tax_enabled)) class="w-4 h-4 rounded-sm border-outline text-primary focus:ring-primary">
                                <span class="font-body text-body-sm text-on-surface">PPN {{ config('inventory.tax_rate') }}%</span>
                            </label>
                            <span id="summary-ppn" class="font-label text-label-md text-on-surface tabular-nums">Rp 0</span>
                        </div>
                    </div>
                    <div class="border-t border-outline-variant pt-3 flex items-baseline justify-between gap-2">
                        <span class="font-label text-label-lg text-on-surface">Total PO</span>
                        <span id="summary-total" class="font-headline text-headline-md text-primary tabular-nums">Rp 0</span>
                    </div>
                    {{-- Fase 5: ganti dengan aturan approval yang berlaku (mis. "PO di atas Rp 10.000.000 memerlukan 2 level approval"). --}}
                    <div class="rounded border border-outline-variant bg-status-pending-bg px-3 py-2.5 flex items-start gap-2">
                        <span class="material-symbols-outlined icon-16 text-status-pending shrink-0 mt-0.5" aria-hidden="true">verified_user</span>
                        <p class="font-body text-body-sm text-status-pending text-pretty">PO harus disetujui sebelum dikirim ke supplier dan diterima di gudang.</p>
                    </div>
                </section>
            </aside>
        </div>

        <footer class="bg-surface rounded border border-outline-variant px-5 py-3.5 shadow-subtle flex flex-wrap items-center justify-between gap-3">
            <span class="font-body text-body-sm text-muted">Pastikan harga satuan dan tanggal diharapkan sudah sesuai kesepakatan supplier.</span>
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
        @include('orders._item-row', ['type' => 'po', 'i' => '__i__', 'item' => []])
    </template>
@endsection

@push('scripts')
    @include('orders._form-script', ['data' => compact('products', 'lastPrices', 'lowStock', 'minStock')])
@endpush
