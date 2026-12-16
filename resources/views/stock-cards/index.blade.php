@extends('layouts.app', ['title' => 'Kartu Stok'])

{{-- Desain: public/html/inventra_kartu_stok.html --}}
@section('content')
    @php
        $field = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $unit = $product?->baseUnit->code;
        $signed = fn ($v) => ($v > 0 ? '+' : '').qty($v);
    @endphp

    <x-page-header title="Kartu Stok" :breadcrumbs="['Persediaan' => null, 'Kartu Stok' => null]">
        @if ($product && auth()->user()->can('stok.export'))
            <a href="{{ route('stock-cards.export', request()->query() + ['product_id' => $product->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16 text-primary" aria-hidden="true">download</span>
                <span class="font-label text-label-md">Export Kartu Stok</span>
            </a>
        @endif
    </x-page-header>

    <form method="GET" action="{{ route('stock-cards.index') }}" class="bg-surface rounded border border-outline-variant shadow-subtle p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
        <div class="lg:col-span-4 flex items-center gap-3 p-2.5 rounded border border-outline-variant bg-surface-container-low">
            <div class="w-11 h-11 rounded bg-primary-container text-primary flex items-center justify-center shrink-0 border border-outline-variant">
                <span class="material-symbols-outlined icon-20" aria-hidden="true">inventory_2</span>
            </div>
            <div class="flex flex-col min-w-0 flex-1">
                <span class="font-mono text-mono-sm text-primary">{{ $product?->sku ?? '—' }}</span>
                <span class="font-label text-label-md text-on-surface truncate">{{ $product?->name ?? 'Pilih produk' }}</span>
            </div>
            <div class="relative shrink-0" data-dropdown>
                <button type="button" class="dropdown-trigger inline-flex items-center gap-1 px-2.5 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change" aria-expanded="false">
                    <span class="font-label text-label-sm">Ganti</span>
                    <span class="material-symbols-outlined icon-14" aria-hidden="true">expand_more</span>
                </button>
                <div class="dropdown-menu hidden absolute right-0 mt-1 w-80 bg-surface border border-outline-variant rounded shadow-dropdown p-2 z-30">
                    {{-- ponytail: semua produk aktif dalam satu select; ganti ke pencarian server bila produk ribuan. --}}
                    <select name="product_id" data-autosubmit aria-label="Pilih produk" class="{{ $field }}">
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}" @selected($product?->id === $p->id)>{{ $p->sku }} — {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="flex flex-col gap-1">
                <label for="ks-gudang" class="font-label text-label-sm text-muted">Gudang</label>
                <select id="ks-gudang" name="warehouse_id" data-autosubmit class="{{ $field }}">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouseId === $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                    <option value="" @selected(! $warehouseId)>Semua Gudang</option>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="ks-batch" class="font-label text-label-sm text-muted">Batch (Opsional)</label>
                <select id="ks-batch" name="batch_id" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Batch</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected($batchId === $batch->id)>{{ $batch->batch_no }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="ks-daterange" class="font-label text-label-sm text-muted">Rentang Tanggal</label>
                <div class="flex items-center gap-1.5">
                    <input id="ks-daterange" type="date" name="date_from" value="{{ $from->toDateString() }}" data-autosubmit aria-label="Dari tanggal" class="w-full min-w-0 px-2 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                    <span class="text-muted">–</span>
                    <input type="date" name="date_to" value="{{ $to->toDateString() }}" data-autosubmit aria-label="Sampai tanggal" class="w-full min-w-0 px-2 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
            </div>
        </div>
    </form>

    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        @foreach ([
            ['Saldo Awal', qty($opening), 'text-on-surface', 'bg-surface-container text-on-surface-variant', 'inventory_2'],
            ['Total Masuk', $signed($in), 'text-status-approved', 'bg-status-approved-bg text-status-approved', 'arrow_downward'],
            ['Total Keluar', qty($out), 'text-status-rejected', 'bg-status-rejected-bg text-status-rejected', 'arrow_upward'],
            ['Saldo Akhir', qty($closing), 'text-primary', 'bg-primary-container text-primary', 'account_balance_wallet'],
        ] as [$label, $value, $valueClass, $iconClass, $icon])
            <div class="h-full bg-surface rounded border border-outline-variant shadow-subtle p-4 flex items-center justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface-variant">{{ $label }}</span>
                    <span class="font-headline text-headline-lg {{ $valueClass }} tabular-nums">{{ $value }} {{ $unit }}</span>
                </div>
                <div class="w-9 h-9 rounded {{ $iconClass }} flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $icon }}</span>
                </div>
            </div>
        @endforeach
    </section>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        @foreach (['Tanggal & Jam', 'No. Dokumen', 'Tipe', 'Batch', 'Keterangan', 'Masuk', 'Keluar', 'Saldo', 'User'] as $th)
                            <th @class(['px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider', 'whitespace-nowrap' => $th !== 'Keterangan', 'text-right' => in_array($th, ['Masuk', 'Keluar', 'Saldo'])])>{{ $th }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($movements ?? [] as $m)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $m->moved_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                @if ($m->reference && method_exists($m->reference, 'url'))
                                    <a href="{{ $m->reference->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $m->reference->number }}</a>
                                @else
                                    <span class="font-mono text-mono-sm text-muted">{{ $m->reference->number ?? '—' }}</span>
                                @endif
                            </td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $m->type->badgeClass() }}">
                                    <span class="font-label text-label-sm">{{ $m->type->label() }}</span>
                                </span>
                            </td>
                            <td class="px-2.5 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $m->batch?->batch_no ?? '—' }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface">{{ $m->notes ?? '—' }}</td>
                            @if ($m->qty > 0)
                                <td class="px-2.5 py-2.5 font-label text-label-md text-status-approved text-right tabular-nums whitespace-nowrap">{{ $signed($m->qty) }}</td>
                                <td class="px-2.5 py-2.5 font-body text-body-sm text-muted text-right whitespace-nowrap">—</td>
                            @else
                                <td class="px-2.5 py-2.5 font-body text-body-sm text-muted text-right whitespace-nowrap">—</td>
                                <td class="px-2.5 py-2.5 font-label text-label-md text-status-rejected text-right tabular-nums whitespace-nowrap">{{ qty($m->qty) }}</td>
                            @endif
                            <td class="px-2.5 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($m->running) }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $m->user?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="9">{{ $product ? 'Tidak ada mutasi pada periode terpilih.' : 'Belum ada mutasi stok. Pilih produk untuk melihat kartu stok.' }}</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements)
            <x-pagination :paginator="$movements" variant="arrows" label="mutasi pada periode terpilih" />
        @endif
    </section>
@endsection
