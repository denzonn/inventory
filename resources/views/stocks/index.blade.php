@extends('layouts.app', ['title' => 'Posisi Stok', 'mainClass' => 'flex-1 p-6 flex flex-col gap-4'])

{{-- Desain: public/html/inventra_posisi_stok.html --}}
@section('content')
    @php
        $perBatch = request()->boolean('per_batch', true);
        $lowStock = request()->boolean('low_stock');
        $field = 'px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
    @endphp

    <x-page-header title="Posisi Stok" :breadcrumbs="['Persediaan' => null, 'Posisi Stok' => null]">
        @can('stok.export')
            <div class="flex items-center gap-2">
                <a href="{{ route('stocks.export', ['format' => 'xlsx'] + request()->query()) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16 text-status-approved" aria-hidden="true">table_view</span>
                    <span class="font-label text-label-md">Export Excel</span>
                </a>
                <a href="{{ route('stocks.export', ['format' => 'pdf'] + request()->query()) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16 text-status-rejected" aria-hidden="true">picture_as_pdf</span>
                    <span class="font-label text-label-md">Export PDF</span>
                </a>
            </div>
        @endcan
    </x-page-header>

    <form id="stock-filter" method="GET" action="{{ route('stocks.index') }}" class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <select name="branch_id" data-autosubmit aria-label="Filter Cabang" class="{{ $field }}">
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>Cabang: {{ $branch->name }}</option>
                @endforeach
                @if ($branches->count() > 1)
                    <option value="0" @selected(! $branchId)>Semua Cabang</option>
                @endif
            </select>

            <div class="relative" id="gudang-multiselect">
                <button type="button" id="gudang-multi-btn" aria-expanded="false" class="inline-flex items-center gap-2 px-3 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="font-body text-body-sm">Gudang: <span id="gudang-count-label">{{ $selectedWarehouseIds ? count($selectedWarehouseIds).' dipilih' : 'Semua' }}</span></span>
                    <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">expand_more</span>
                </button>
                <div id="gudang-multi-menu" hidden class="absolute left-0 mt-1 w-64 bg-surface border border-outline-variant rounded shadow-dropdown p-2 z-30 flex flex-col gap-1">
                    <input type="hidden" name="warehouse_ids[]" value="">
                    @foreach ($warehouses as $warehouse)
                        <label class="flex items-center gap-2 px-2 py-1.5 rounded hover:bg-surface-container-low cursor-pointer">
                            <input type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}" data-autosubmit @checked(in_array($warehouse->id, $selectedWarehouseIds, true)) class="gudang-chk rounded border-outline text-primary focus:ring-primary">
                            <span class="font-body text-body-sm text-on-surface">{{ $warehouse->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <select name="category_id" data-autosubmit aria-label="Filter Kategori" class="{{ $field }}">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>

            <label class="relative flex items-center flex-1 min-w-56">
                <span class="sr-only font-label text-label-md">Cari produk</span>
                <span class="material-symbols-outlined icon-18 text-muted absolute left-3 pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="stok-search" name="search" value="{{ request('search') }}" placeholder="Cari SKU atau nama produk..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface-container-low text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-outline-variant">
            <div class="flex flex-wrap items-center gap-5">
                @foreach ([['low_stock', $lowStock, 'Hanya stok menipis'], ['per_batch', $perBatch, 'Tampilkan per batch']] as [$name, $on, $label])
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="hidden" name="{{ $name }}" value="{{ $on ? 1 : 0 }}">
                        <button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" data-filter-switch @class(['switch-btn relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-state-change', 'bg-primary' => $on, 'bg-outline' => ! $on])>
                            <span @class(['switch-knob pointer-events-none inline-block h-4 w-4 transform rounded-full bg-surface shadow-subtle transition-transform duration-state-change', 'translate-x-4' => $on, 'translate-x-0' => ! $on])></span>
                        </button>
                        <span class="font-label text-label-md text-on-surface">{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container border border-outline-variant">
                    <span class="font-body text-body-sm text-on-surface-variant">Total Item:</span>
                    <span class="font-label text-label-md text-on-surface tabular-nums">{{ number_format($summary->items, 0, ',', '.') }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container border border-outline-variant">
                    <span class="font-body text-body-sm text-on-surface-variant">Total Qty:</span>
                    <span class="font-label text-label-md text-on-surface tabular-nums">{{ qty($summary->qty) }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-container border border-outline-variant">
                    <span class="font-body text-body-sm text-on-primary-container">Total Nilai:</span>
                    <span class="font-label text-label-md text-primary tabular-nums">{{ rupiah($summary->value) }}</span>
                </span>
            </div>
        </div>
    </form>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-2 py-2.5 w-8" aria-label="Perluas batch"></th>
                        @foreach (['SKU', 'Produk', 'Gudang', 'Lokasi', 'Batch', 'Expired', 'On Hand', 'Direservasi', 'Tersedia', 'Satuan', 'Nilai (Rp)', 'Aksi'] as $th)
                            <th @class(['px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider', 'whitespace-nowrap' => $th !== 'Produk', 'text-right' => in_array($th, ['On Hand', 'Direservasi', 'Tersedia', 'Nilai (Rp)', 'Aksi'])])>{{ $th }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant" id="posisi-stok-tbody">
                    @forelse ($groups as $n => $group)
                        @php
                            $rows = $children[$group->warehouse_id.':'.$group->product_id] ?? collect();
                            $single = $rows->count() === 1 ? $rows->first() : null;
                            $batched = $rows->filter(fn ($r) => $r->batch);
                            $nearest = $batched->first(fn ($r) => $r->batch->expired_at)?->batch;
                            $locations = $rows->pluck('location.code')->filter()->unique();
                            $available = (float) $group->on_hand - (float) $group->reserved;
                            $low = (float) $group->on_hand < (float) $group->product->min_stock;
                            $expandable = $perBatch && $rows->count() > 1;
                            $unit = $group->product->baseUnit->code;
                        @endphp
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2 py-2.5">
                                @if ($expandable)
                                    <button type="button" class="expand-batch-btn inline-flex items-center justify-center w-6 h-6 rounded hover:bg-surface-container text-on-surface-variant" data-group="grp-{{ $n }}" aria-expanded="true" aria-label="Tampilkan rincian batch">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">expand_more</span>
                                    </button>
                                @else
                                    <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded text-muted" aria-label="{{ $batched->isEmpty() ? 'Tanpa batch' : 'Satu batch' }}">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">{{ $batched->isEmpty() ? 'remove' : 'chevron_right' }}</span>
                                    </button>
                                @endif
                            </td>
                            <td class="px-2.5 py-2.5 font-mono text-mono-sm text-primary whitespace-nowrap">{{ $group->product->sku }}</td>
                            <td class="px-2.5 py-2.5 font-label text-label-md text-on-surface">{{ $group->product->name }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $group->warehouse->name }}</td>
                            <td class="px-2.5 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $locations->count() > 1 ? $locations->count().' Lokasi' : ($locations->first() ?? '—') }}</td>
                            @if ($batched->count() > 1)
                                <td class="px-2.5 py-2.5 font-body text-body-sm text-muted whitespace-nowrap">{{ $batched->pluck('batch_id')->unique()->count() }} Batch</td>
                                <td class="px-2.5 py-2.5 whitespace-nowrap">@include('stocks._expiry', ['batch' => $nearest, 'days' => true])</td>
                            @elseif ($batched->isNotEmpty())
                                <td class="px-2.5 py-2.5 font-mono text-mono-sm text-on-surface whitespace-nowrap">{{ $batched->first()->batch->batch_no }}</td>
                                <td class="px-2.5 py-2.5 whitespace-nowrap">@include('stocks._expiry', ['batch' => $batched->first()->batch, 'days' => true])</td>
                            @else
                                <td class="px-2.5 py-2.5 font-body text-body-sm text-muted whitespace-nowrap">—</td>
                                <td class="px-2.5 py-2.5 font-body text-body-sm text-muted whitespace-nowrap">—</td>
                            @endif
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($group->on_hand) }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant text-right tabular-nums whitespace-nowrap">{{ qty($group->reserved) }}</td>
                            <td class="px-2.5 py-2.5 font-headline text-headline-sm {{ $low ? 'text-status-rejected' : 'text-on-surface' }} text-right tabular-nums whitespace-nowrap" @if ($low) title="Di bawah stok minimum ({{ qty($group->product->min_stock) }})" @endif>{{ qty($available) }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $unit }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface text-right tabular-nums whitespace-nowrap">{{ rupiah($group->value, false) }}</td>
                            <td class="px-2.5 py-2.5 text-right whitespace-nowrap">
                                <a href="{{ route('stock-cards.index', ['product_id' => $group->product_id, 'warehouse_id' => $group->warehouse_id]) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded text-primary hover:bg-primary-container transition-colors duration-state-change">
                                    <span class="font-label text-label-sm">Lihat Kartu Stok</span>
                                </a>
                            </td>
                        </tr>

                        @if ($expandable)
                            @php $priority = $rows->first(fn ($r) => $r->batch && ! $r->batch->isExpired())?->id; @endphp
                            @foreach ($rows as $row)
                                <tr class="batch-child bg-surface-container-low" data-parent-group="grp-{{ $n }}">
                                    <td class="px-2 py-2"></td>
                                    <td class="px-2.5 py-2 font-mono text-mono-sm text-muted whitespace-nowrap">↳</td>
                                    <td class="px-2.5 py-2 font-body text-body-sm text-on-surface-variant">{{ ! $row->batch ? 'Tanpa batch' : ($row->batch->isExpired() ? 'Batch Expired' : ($row->id === $priority ? 'Batch Prioritas FEFO' : 'Batch Stok Baru')) }}</td>
                                    <td class="px-2.5 py-2 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $group->warehouse->name }}</td>
                                    <td class="px-2.5 py-2 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $row->location?->code ?? '—' }}</td>
                                    <td class="px-2.5 py-2 font-mono text-mono-sm text-on-surface whitespace-nowrap">{{ $row->batch?->batch_no ?? '—' }}</td>
                                    <td class="px-2.5 py-2 whitespace-nowrap">@include('stocks._expiry', ['batch' => $row->batch, 'days' => false])</td>
                                    <td class="px-2.5 py-2 font-body text-body-sm text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($row->qty_on_hand) }}</td>
                                    <td class="px-2.5 py-2 font-body text-body-sm text-on-surface-variant text-right tabular-nums whitespace-nowrap">{{ qty($row->qty_reserved) }}</td>
                                    <td class="px-2.5 py-2 font-headline text-headline-sm text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($row->available()) }}</td>
                                    <td class="px-2.5 py-2 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $unit }}</td>
                                    <td class="px-2.5 py-2 font-body text-body-sm text-on-surface text-right tabular-nums whitespace-nowrap">{{ rupiah((float) $row->qty_on_hand * (float) $group->product->cost_price, false) }}</td>
                                    <td class="px-2.5 py-2"></td>
                                </tr>
                            @endforeach
                        @endif
                    @empty
                        <x-empty-row colspan="13">Tidak ada stok untuk filter ini.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$groups" variant="arrows" label="item stok" />
    </section>
@endsection

@push('scripts')
    <script>
        // Dari <script> inventra_posisi_stok.html: multi-select gudang, switch filter (submit), baris batch expandable.
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById('gudang-multi-btn');
            const menu = document.getElementById('gudang-multi-menu');
            btn.addEventListener('click', () => {
                menu.hidden = !menu.hidden;
                btn.setAttribute('aria-expanded', String(!menu.hidden));
            });

            document.querySelectorAll('[data-filter-switch]').forEach((sw) => {
                sw.addEventListener('click', () => {
                    sw.previousElementSibling.value = sw.getAttribute('aria-checked') === 'true' ? 0 : 1;
                    sw.form.submit();
                });
            });

            document.querySelectorAll('.expand-batch-btn').forEach((b) => {
                b.addEventListener('click', () => {
                    const next = b.getAttribute('aria-expanded') !== 'true';
                    b.setAttribute('aria-expanded', String(next));
                    b.querySelector('.material-symbols-outlined').textContent = next ? 'expand_more' : 'chevron_right';
                    document.querySelectorAll('[data-parent-group="' + b.dataset.group + '"]').forEach((row) => row.hidden = !next);
                });
            });
        });
    </script>
@endpush
