@extends('layouts.app', ['title' => $supplier->name])

{{-- Desain: public/html/inventra_detail_supplier.html --}}
@section('content')
    @php
        $tabOn = 'border-primary text-primary';
        $tabOff = 'border-transparent text-on-surface-variant hover:text-on-surface';
        $th = 'px-6 py-3 font-label text-label-sm text-muted uppercase tracking-wider';
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <x-breadcrumb :items="['Master Data' => null, 'Supplier' => route('suppliers.index'), $supplier->name => null]" />

        <div class="flex items-center gap-2">
            <a href="{{ route('suppliers.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">arrow_back</span>
                <span class="font-label text-label-md">Kembali</span>
            </a>
            @can('master.update')
                <a href="{{ route('suppliers.index', ['edit' => $supplier->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                    <span class="font-label text-label-md">Edit Supplier</span>
                </a>
            @endcan
        </div>
    </div>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined icon-20" aria-hidden="true">local_shipping</span>
                </div>
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-headline text-headline-lg text-on-surface">{{ $supplier->name }}</h1>
                        <span class="font-mono text-mono-sm text-primary px-2 py-0.5 rounded bg-primary-container">{{ $supplier->code }}</span>
                        <x-status-badge :active="$supplier->is_active" />
                    </div>
                    <span class="font-body text-body-sm text-on-surface-variant">{{ $supplier->address ?? 'Alamat belum diisi' }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 pt-4 border-t border-outline-variant">
            <div class="flex flex-col gap-0.5">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Kontak Utama</span>
                <span class="font-label text-label-md text-on-surface">{{ $supplier->contact_person ?? '—' }}</span>
                <span class="font-body text-body-sm text-on-surface-variant tabular-nums">{{ $supplier->phone ?? '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Email</span>
                <span class="font-body text-body-sm text-on-surface">{{ $supplier->email ?? '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">NPWP</span>
                <span class="font-mono text-mono-sm text-on-surface tabular-nums">{{ $supplier->tax_number ?? '—' }}</span>
                <span class="font-body text-body-sm text-muted">{{ $supplier->tax_number ? 'PKP Terdaftar' : 'Non-PKP' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Termin Pembayaran</span>
                <span class="font-label text-label-md text-on-surface tabular-nums">{{ $supplier->payment_term_days ? "Net {$supplier->payment_term_days} Hari" : 'Tunai' }}</span>
            </div>
        </div>
    </section>

    {{-- KPI dari PO yang sudah disetujui (gudang yang bisa diakses); lead time = tanggal PO -> penerimaan pertama. --}}
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
        <x-kpi-card label="Total PO" :value="$kpi['count'].' PO'" :hint="$kpi['done'].' selesai • '.($kpi['count'] - $kpi['done']).' berjalan'" hint-class="text-status-approved" icon="shopping_cart" />
        <x-kpi-card label="Nilai Pembelian" :value="rupiah($kpi['year_total'])" hint="Tahun ini" hint-class="text-on-secondary-container" icon="payments" icon-class="bg-secondary-container text-on-secondary-container" />
        <x-kpi-card label="Rata-rata Lead Time" :value="$kpi['lead_time'] === null ? '—' : qty($kpi['lead_time']).' hari'" :hint="$kpi['lead_count'] ? 'Dari '.$kpi['lead_count'].' PO diterima' : 'Belum ada penerimaan'" hint-class="text-status-approved" icon="schedule" icon-class="bg-status-approved-bg text-status-approved" />
    </section>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
        <div class="px-6 pt-4 border-b border-outline-variant flex flex-wrap items-center gap-6" role="tablist" aria-label="Detail aktivitas supplier" data-tabs>
            @foreach (['produk' => ['package_2', 'Produk Disuplai', $supplier->products->count()], 'po' => ['receipt_long', 'Riwayat PO', $orders->count()], 'batch' => ['qr_code_scanner', 'Batch Diterima', $batches->count()]] as $key => [$icon, $label, $count])
                <button type="button" role="tab" id="tab-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="panel-{{ $key }}" data-tab-target="panel-{{ $key }}" data-on="{{ $tabOn }}" data-off="{{ $tabOff }}" class="tab-btn inline-flex items-center gap-2 pb-3 border-b-2 transition-colors duration-state-change {{ $loop->first ? $tabOn : $tabOff }}">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $icon }}</span>
                    <span class="font-label text-label-lg">{{ $label }}</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $loop->first ? 'bg-primary-container text-on-primary-container' : 'bg-surface-container text-on-surface-variant' }} font-label text-label-sm tabular-nums">{{ $count }}</span>
                </button>
            @endforeach
        </div>

        <div id="panel-produk" role="tabpanel" aria-labelledby="tab-produk" class="tab-panel overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="{{ $th }}">SKU</th>
                        <th class="{{ $th }}">Produk</th>
                        <th class="{{ $th }}">Satuan</th>
                        <th class="{{ $th }} text-right">Harga Terakhir</th>
                        <th class="{{ $th }}">Tanggal Pembelian Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($supplier->products as $product)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-6 py-3.5 font-mono text-mono-sm text-primary whitespace-nowrap">{{ $product->sku }}</td>
                            <td class="px-6 py-3.5 font-label text-label-md text-on-surface">{{ $product->name }}</td>
                            <td class="px-6 py-3.5 font-body text-body-sm text-on-surface-variant">{{ $product->baseUnit->code }}</td>
                            <td class="px-6 py-3.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ $product->pivot->last_price !== null ? rupiah($product->pivot->last_price) : '—' }}</td>
                            <td class="px-6 py-3.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $product->pivot->last_purchased_at ? \Illuminate\Support\Carbon::parse($product->pivot->last_purchased_at)->translatedFormat('d M Y') : '—' }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5">Belum ada produk yang ditautkan ke supplier ini.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="panel-po" role="tabpanel" aria-labelledby="tab-po" hidden class="tab-panel overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="{{ $th }}">Nomor PO</th>
                        <th class="{{ $th }}">Tanggal</th>
                        <th class="{{ $th }}">Gudang Tujuan</th>
                        <th class="{{ $th }} text-right">Total (Rp)</th>
                        <th class="{{ $th }}">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($orders as $po)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-6 py-3.5 whitespace-nowrap"><a href="{{ $po->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $po->number }}</a></td>
                            <td class="px-6 py-3.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $po->order_date->translatedFormat('d M Y') }}</td>
                            <td class="px-6 py-3.5 font-body text-body-sm text-on-surface">{{ $po->warehouse->name }}</td>
                            <td class="px-6 py-3.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ rupiah($po->total) }}</td>
                            <td class="px-6 py-3.5 whitespace-nowrap"><x-status-badge :variant="$po->status->variant()">{{ $po->status->label() }}</x-status-badge></td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5">Belum ada Purchase Order untuk supplier ini.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Batch dari supplier ini (batches.supplier_id); Fase 4 mengisinya lewat Penerimaan PO. --}}
        <div id="panel-batch" role="tabpanel" aria-labelledby="tab-batch" hidden class="tab-panel overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="{{ $th }}">Nomor Batch</th>
                        <th class="{{ $th }}">Produk</th>
                        <th class="{{ $th }}">Tanggal Expired</th>
                        <th class="{{ $th }}">Tanggal Diterima</th>
                        <th class="{{ $th }} text-right">Qty Diterima</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($batches as $batch)
                        <tr class="hover:bg-surface-container-low">
                            <td class="px-6 py-3.5 font-mono text-mono-sm text-primary">{{ $batch->batch_no }}</td>
                            <td class="px-6 py-3.5 font-label text-label-md text-on-surface">{{ $batch->product->name }}</td>
                            <td class="px-6 py-3.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $batch->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-6 py-3.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $batch->received_at ? \Illuminate\Support\Carbon::parse($batch->received_at)->translatedFormat('d M Y') : '—' }}</td>
                            <td class="px-6 py-3.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($batch->received_qty) }} {{ $batch->product->baseUnit->code }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5">Belum ada batch yang diterima dari supplier ini.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
