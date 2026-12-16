@extends('layouts.app', ['title' => 'Dashboard'])

{{-- Desain: public/html/inventra_dashboard.html --}}
@section('content')
    @php
        $period = $from->isSameYear($to) ? $from->translatedFormat('j M').' – '.$to->translatedFormat('j M Y') : $from->translatedFormat('j M Y').' – '.$to->translatedFormat('j M Y');
        $days = $from->diffInDays($to) + 1;
        $statusBadge = [
            'approved' => 'bg-status-approved-bg text-status-approved',
            'pending' => 'bg-status-pending-bg text-status-pending',
            'rejected' => 'bg-status-rejected-bg text-status-rejected',
            'progress' => 'bg-status-progress-bg text-status-progress',
            'draft' => 'bg-status-draft-bg text-status-draft',
            'secondary' => 'bg-secondary-container text-on-secondary-container',
        ];
        $canCreatePo = auth()->user()->can('purchase-order.create');
    @endphp

    <!-- Page Header: Breadcrumb, Title & Top-Right Filters + Date Range Picker -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Dashboard' => null]" />
            <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Dashboard</h1>
        </div>

        <!-- Top-Right Dashboard Filters & Date Range Picker -->
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="from" value="{{ $from->toDateString() }}">
            <input type="hidden" name="to" value="{{ $to->toDateString() }}">
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded bg-surface border border-outline shadow-subtle">
                <span class="material-symbols-outlined ms-16 text-secondary shrink-0" aria-hidden="true">apartment</span>
                <span class="font-label text-label-md text-on-surface-variant sr-only">Filter Cabang</span>
                <select name="branch_id" data-autosubmit aria-label="Filter Cabang Dashboard" class="border-0 bg-transparent p-0 pr-5 font-label text-label-md text-on-surface focus:ring-0">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                    <option value="" @selected(! $branchId)>Semua Cabang</option>
                </select>
            </label>

            <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded bg-surface border border-outline shadow-subtle">
                <span class="material-symbols-outlined ms-16 text-on-surface-variant shrink-0" aria-hidden="true">warehouse</span>
                <span class="font-label text-label-md text-on-surface-variant sr-only">Filter Gudang</span>
                <select name="warehouse_id" data-autosubmit aria-label="Filter Gudang Dashboard" class="border-0 bg-transparent p-0 pr-5 font-label text-label-md text-on-surface focus:ring-0">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouseId == $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </label>

            <div class="relative" data-dropdown>
                <button type="button" aria-label="Pilih rentang tanggal" aria-haspopup="menu" aria-expanded="false" class="dropdown-trigger inline-flex items-center gap-2 px-3 py-1.5 rounded bg-surface border border-outline shadow-subtle hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined ms-16 text-primary shrink-0" aria-hidden="true">calendar_today</span>
                    <span class="font-label text-label-md text-on-surface tabular-nums">{{ $period }}</span>
                    <span class="material-symbols-outlined ms-16 text-on-surface-variant shrink-0" aria-hidden="true">expand_more</span>
                </button>
                <div class="dropdown-menu hidden right-0 absolute mt-1.5 w-64 rounded bg-surface border border-outline-variant shadow-dropdown p-3 z-30 flex flex-col gap-2" role="menu">
                    @foreach ([7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '90 hari terakhir'] as $n => $label)
                        <a role="menuitem" href="{{ request()->fullUrlWithQuery(['from' => today()->subDays($n - 1)->toDateString(), 'to' => today()->toDateString()]) }}" class="px-2 py-1.5 rounded text-body-sm text-on-surface hover:bg-surface-container-low">{{ ucfirst($label) }}</a>
                    @endforeach
                    <a role="menuitem" href="{{ request()->fullUrlWithQuery(['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()]) }}" class="px-2 py-1.5 rounded text-body-sm text-on-surface hover:bg-surface-container-low">Bulan ini</a>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-outline-variant">
                        <input type="date" aria-label="Dari tanggal" data-range="from" value="{{ $from->toDateString() }}" class="w-full rounded border border-outline bg-surface px-2 py-1 text-body-sm">
                        <input type="date" aria-label="Sampai tanggal" data-range="to" value="{{ $to->toDateString() }}" class="w-full rounded border border-outline bg-surface px-2 py-1 text-body-sm">
                    </div>
                    <button type="submit" class="px-3 py-1.5 rounded bg-primary text-on-primary font-label text-label-md">Terapkan</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Row 1: 4 KPI Cards -->
    <section aria-label="Ringkasan metrik utama" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
        <!-- KPI 1: Nilai Persediaan -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-3 h-full">
            <div class="flex items-center justify-between gap-2">
                <span class="font-label text-label-md text-on-surface-variant">Nilai Persediaan</span>
                <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">payments</span>
                </div>
            </div>
            <div class="flex flex-col items-start gap-1.5">
                <span class="font-headline text-headline-lg text-on-surface tabular-nums whitespace-nowrap">{{ rupiah_short($value) }}</span>
                @if ($valueChange !== null)
                    @php $up = $valueChange >= 0; @endphp
                    <span @class(['inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-label text-label-sm tabular-nums whitespace-nowrap', 'bg-status-approved-bg text-status-approved' => $up, 'bg-status-rejected-bg text-status-rejected' => ! $up])>
                        <span class="material-symbols-outlined ms-14" aria-hidden="true">{{ $up ? 'trending_up' : 'trending_down' }}</span>
                        <span>{{ ($up ? '+' : '').number_format($valueChange, 0, ',', '.') }}% vs bulan lalu</span>
                    </span>
                @endif
            </div>
        </article>

        <!-- KPI 2: Total SKU -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-3 h-full">
            <div class="flex items-center justify-between gap-2">
                <span class="font-label text-label-md text-on-surface-variant">Total SKU</span>
                <div class="w-8 h-8 rounded bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">qr_code</span>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <span class="font-headline text-headline-lg text-on-surface tabular-nums">{{ number_format($skuCount, 0, ',', '.') }}</span>
                <span class="font-body text-body-sm text-on-surface-variant">Aktif di {{ $stockedWarehouses }} gudang</span>
            </div>
        </article>

        <!-- KPI 3: Stok di Bawah Minimum -->
        <a href="{{ route('stocks.index', ['low_stock' => 1]) }}" class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-3 h-full">
            <div class="flex items-center justify-between gap-2">
                <span class="font-label text-label-md text-on-surface-variant">Stok di Bawah Minimum</span>
                <div class="w-8 h-8 rounded bg-status-rejected-bg text-status-rejected flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">warning</span>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <span class="font-headline text-headline-lg text-status-rejected tabular-nums">{{ number_format($lowCount, 0, ',', '.') }}</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-rejected-bg text-status-rejected font-label text-label-sm">Perlu Restok</span>
            </div>
        </a>

        <!-- KPI 4: Akan Expired <= N hari -->
        <a href="{{ route('expiry.index', ['range' => 'soon']) }}" class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-3 h-full">
            <div class="flex items-center justify-between gap-2">
                <span class="font-label text-label-md text-on-surface-variant">Akan Expired ≤{{ $alertDays }} hari</span>
                <div class="w-8 h-8 rounded bg-status-pending-bg text-status-pending flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">schedule</span>
                </div>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <span class="font-headline text-headline-lg text-status-pending tabular-nums">{{ number_format($expiringCount, 0, ',', '.') }}</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-pending-bg text-status-pending font-label text-label-sm">Prioritas Keluar</span>
            </div>
        </a>
    </section>

    <!-- Row 2: Bar Chart (2/3) & Donut Chart (1/3) -->
    <section aria-label="Grafik pergerakan dan nilai stok" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Bar Chart: Mutasi Stok Masuk vs Keluar -->
        <article class="lg:col-span-8 bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col justify-between gap-4 h-full">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-headline text-headline-sm text-on-surface">Mutasi Stok Masuk vs Keluar</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">{{ $days }} hari {{ $to->isToday() ? 'terakhir' : '('.$period.')' }} (unit barang)</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-primary shrink-0" aria-hidden="true"></span>
                        <span class="font-label text-label-md text-on-surface-variant">Stok Masuk</span>
                    </div>
                    <div class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-secondary shrink-0" aria-hidden="true"></span>
                        <span class="font-label text-label-md text-on-surface-variant">Stok Keluar</span>
                    </div>
                </div>
            </div>

            <div class="w-full">
                <svg viewBox="0 0 640 210" class="w-full h-auto" role="img" aria-label="Grafik batang mutasi stok masuk vs keluar {{ $period }}">
                    @foreach ($chart['ticks'] as $i => $tick)
                        <line x1="42" y1="{{ $tick['y'] }}" x2="628" y2="{{ $tick['y'] }}" stroke="{{ $loop->last ? '#CBD5E1' : '#E2E8F0' }}" stroke-width="1" @if (! $loop->first && ! $loop->last) stroke-dasharray="3 3" @endif></line>
                        <text x="34" y="{{ $tick['y'] + 4 }}" text-anchor="end" fill="#64748B" font-size="11" font-family="Inter, sans-serif">{{ $tick['label'] }}</text>
                    @endforeach
                    @foreach ($chart['bars'] as $bar)
                        <rect x="{{ $bar['x'] }}" y="{{ 184 - $bar['hIn'] }}" width="16" height="{{ $bar['hIn'] }}" rx="3" fill="#1E40AF"><title>Masuk {{ $bar['label'] }}: {{ qty($bar['in']) }}</title></rect>
                        <rect x="{{ $bar['x'] + 19 }}" y="{{ 184 - $bar['hOut'] }}" width="16" height="{{ $bar['hOut'] }}" rx="3" fill="#0D9488"><title>Keluar {{ $bar['label'] }}: {{ qty($bar['out']) }}</title></rect>
                        <text x="{{ $bar['x'] + 17 }}" y="202" text-anchor="middle" fill="#64748B" font-size="10" font-family="Inter, sans-serif">{{ $bar['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </article>

        <!-- Donut Chart: Nilai Stok per Gudang -->
        <article class="lg:col-span-4 bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col justify-between gap-4 h-full">
            <div>
                <h2 class="font-headline text-headline-sm text-on-surface">Nilai Stok per Gudang</h2>
                <p class="font-body text-body-sm text-on-surface-variant">Distribusi nilai inventori aktif</p>
            </div>

            <div class="flex items-center justify-center py-1">
                <div class="relative w-36 h-36">
                    <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" role="img" aria-label="Grafik donat nilai stok per gudang">
                        <circle cx="60" cy="60" r="44" fill="none" stroke="#E2E8F0" stroke-width="16"></circle>
                        @foreach ($donut as $slice)
                            <circle cx="60" cy="60" r="44" fill="none" stroke="{{ $slice['stroke'] }}" stroke-width="16" stroke-dasharray="{{ $slice['dash'] }}" stroke-dashoffset="{{ $slice['offset'] }}"></circle>
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="font-label text-label-sm text-muted">Total</span>
                        <span class="font-headline text-headline-sm text-on-surface tabular-nums">{{ rupiah_short($value) }}</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                @forelse ($donut as $slice)
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full {{ $slice['dot'] }} shrink-0" aria-hidden="true"></span>
                            <span class="font-body text-body-sm text-on-surface truncate">{{ $slice['name'] }}</span>
                        </div>
                        <span class="font-label text-label-md text-on-surface tabular-nums shrink-0">{{ rupiah_short($slice['value']) }} ({{ $slice['percent'] }}%)</span>
                    </div>
                @empty
                    <span class="font-body text-body-sm text-muted text-center">Belum ada stok.</span>
                @endforelse
            </div>
        </article>
    </section>

    <!-- Row 3: Three Actionable Operational Cards -->
    <section aria-label="Dokumen menunggu tindakan" class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
        <!-- Card 1: Menunggu Approval Saya -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-3 h-full">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">Menunggu Approval Saya</h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-badge-danger text-on-badge-danger font-label text-label-sm tabular-nums">{{ $approvalCount }}</span>
            </div>

            <div class="flex flex-col divide-y divide-outline-variant">
                @forelse ($approvals as $approval)
                    <div @class(['flex items-center justify-between gap-2', 'py-2' => ! $loop->last, 'pt-2' => $loop->last])>
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $approval->document_type->badgeClass() }} font-label text-label-sm shrink-0">{{ $approval->document_type->short() }}</span>
                            <div class="flex flex-col min-w-0">
                                <span class="font-mono text-mono-sm text-on-surface truncate">{{ $approval->approvable?->number }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant tabular-nums">{{ rupiah_short($approval->amount) }}</span>
                            </div>
                        </div>
                        <a href="{{ route('approvals.index', ['approval' => $approval->id]) }}" class="px-2.5 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low font-label text-label-md shrink-0">Tinjau</a>
                    </div>
                @empty
                    <p class="py-6 text-center font-body text-body-sm text-muted">Tidak ada approval yang menunggu Anda.</p>
                @endforelse
            </div>
        </article>

        <!-- Card 2: PO Outstanding -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-3 h-full">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">PO Outstanding</h2>
                @can('purchase-order.view')
                    <a href="{{ route('purchase-orders.index', ['status' => 'approved,sent,partially_received']) }}" class="font-label text-label-md text-primary hover:underline">Lihat Semua</a>
                @endcan
            </div>

            <div class="flex flex-col divide-y divide-outline-variant">
                @forelse ($purchaseOrders as $po)
                    <a href="{{ $po->url() }}" @class(['flex items-center justify-between gap-2', 'py-2.5' => ! $loop->last, 'pt-2.5' => $loop->last])>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label text-label-md text-on-surface truncate">{{ $po->supplier->name }}</span>
                            <span class="font-mono text-mono-sm text-on-surface-variant">{{ $po->number }}</span>
                        </div>
                        <span title="{{ $po->status->label() }}" class="inline-flex items-center px-2 py-0.5 rounded-full {{ $statusBadge[$po->status->variant()] }} font-label text-label-sm tabular-nums shrink-0">{{ $po->expected_date?->translatedFormat('d M Y') ?? $po->status->label() }}</span>
                    </a>
                @empty
                    <p class="py-6 text-center font-body text-body-sm text-muted">Tidak ada PO outstanding.</p>
                @endforelse
            </div>
        </article>

        <!-- Card 3: SO Outstanding -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-3 h-full">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">SO Outstanding</h2>
                @can('sales-order.view')
                    <a href="{{ route('sales-orders.index', ['status' => 'pending_approval,approved,picking,partially_delivered']) }}" class="font-label text-label-md text-primary hover:underline">Lihat Semua</a>
                @endcan
            </div>

            <div class="flex flex-col divide-y divide-outline-variant">
                @forelse ($salesOrders as $so)
                    <a href="{{ $so->url() }}" @class(['flex items-center justify-between gap-2', 'py-2.5' => ! $loop->last, 'pt-2.5' => $loop->last])>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label text-label-md text-on-surface truncate">{{ $so->customer->name }}</span>
                            <span class="font-mono text-mono-sm text-on-surface-variant">{{ $so->number }}</span>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full {{ $statusBadge[$so->status->variant()] }} font-label text-label-sm shrink-0">{{ $so->status->label() }}</span>
                    </a>
                @empty
                    <p class="py-6 text-center font-body text-body-sm text-muted">Tidak ada SO outstanding.</p>
                @endforelse
            </div>
        </article>
    </section>

    <!-- Row 4: Two Compact Data-Dense Tables -->
    <section aria-label="Peringatan stok menipis dan produk segera expired" class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-stretch">
        <!-- Table 1: Stok Menipis -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col h-full overflow-hidden">
            <div class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-2">
                <h2 class="font-headline text-headline-sm text-on-surface">Stok Menipis</h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-rejected-bg text-status-rejected font-label text-label-sm tabular-nums">{{ number_format($lowCount, 0, ',', '.') }} Item</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container-low border-b border-outline-variant">
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase">Produk</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase">Gudang</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase text-right">Stok</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase text-right">Min</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse ($lowStock as $row)
                            <tr class="hover:bg-surface-container-low">
                                <td class="px-3 py-2 font-body text-body-sm text-on-surface">{{ $row->product->name }}</td>
                                <td class="px-3 py-2 font-body text-body-sm text-on-surface-variant">{{ $row->warehouse->name }}</td>
                                <td class="px-3 py-2 font-label text-label-md text-status-rejected text-right tabular-nums">{{ qty($row->on_hand) }}</td>
                                <td class="px-3 py-2 font-body text-body-sm text-on-surface-variant text-right tabular-nums">{{ qty($row->product->min_stock) }}</td>
                                <td class="px-3 py-2 text-right">
                                    @if ($canCreatePo)
                                        <a href="{{ route('purchase-orders.create', ['warehouse_id' => $row->warehouse_id, 'product_id' => $row->product_id]) }}" class="px-2 py-1 rounded bg-primary-container text-primary hover:bg-primary hover:text-on-primary font-label text-label-sm whitespace-nowrap transition-colors duration-state-change">Buat PO</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="5">Semua stok di atas batas minimum.</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <!-- Table 2: Segera Expired -->
        <article class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col h-full overflow-hidden">
            <div class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-2">
                <h2 class="font-headline text-headline-sm text-on-surface">Segera Expired</h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-pending-bg text-status-pending font-label text-label-sm tabular-nums">{{ number_format($expiringCount, 0, ',', '.') }} Batch</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container-low border-b border-outline-variant">
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase">Produk</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase">Batch</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase">Tgl Expired</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase">Sisa</th>
                            <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse ($expiring as $row)
                            @php $left = (int) today()->diffInDays($row->batch->expired_at); @endphp
                            <tr class="hover:bg-surface-container-low">
                                <td class="px-3 py-2 font-body text-body-sm text-on-surface">{{ $row->product->name }}</td>
                                <td class="px-3 py-2 font-mono text-mono-sm text-on-surface-variant">{{ $row->batch->batch_no }}</td>
                                <td class="px-3 py-2 font-body text-body-sm text-on-surface-variant tabular-nums">{{ $row->batch->expired_at->translatedFormat('d M Y') }}</td>
                                <td class="px-3 py-2">
                                    <span @class(['inline-flex items-center px-2 py-0.5 rounded-full font-label text-label-sm tabular-nums whitespace-nowrap', 'bg-status-rejected-bg text-status-rejected' => $left <= $alertDays / 3, 'bg-status-pending-bg text-status-pending' => $left > $alertDays / 3])>{{ $left }} hari</span>
                                </td>
                                <td class="px-3 py-2 font-label text-label-md text-on-surface text-right tabular-nums">{{ qty($row->qty) }}</td>
                            </tr>
                        @empty
                            <x-empty-row colspan="5">Tidak ada batch yang akan expired dalam {{ $alertDays }} hari.</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection

@push('scripts')
    <script>
        // Rentang tanggal kustom: salin input tanggal ke hidden from/to sebelum submit.
        document.querySelectorAll('[data-range]').forEach((input) => {
            input.addEventListener('change', () => {
                input.form.querySelector(`input[type=hidden][name=${input.dataset.range}]`).value = input.value;
            });
        });
    </script>
@endpush
