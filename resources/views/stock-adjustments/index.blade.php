@extends('layouts.app', ['title' => $direction->label()])

{{-- Tanpa desain khusus: pola list inventra_purchase_order.html --}}
@section('content')
    @php
        $isIn = $direction === \App\Enums\StockDirection::In;
        $tabs = ['' => ['Semua', 'bg-primary-container text-on-primary-container']] + collect([\App\Enums\DocumentStatus::Draft, \App\Enums\DocumentStatus::PendingApproval, \App\Enums\DocumentStatus::Posted, \App\Enums\DocumentStatus::Cancelled])
            ->mapWithKeys(fn ($s) => [$s->value => [$s->label(), [
                'draft' => 'bg-surface-container text-on-surface-variant',
                'pending_approval' => 'bg-status-pending-bg text-status-pending',
                'posted' => 'bg-status-approved-bg text-status-approved',
                'cancelled' => 'bg-surface-container text-on-surface-variant',
            ][$s->value]]])->all();
        $field = 'w-full px-3 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
    @endphp

    <x-page-header :title="$direction->label()" :breadcrumbs="['Persediaan' => null, $direction->label() => null]">
        @can('stok.create')
            <a href="{{ route($direction->route('create')) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                <span class="font-label text-label-md">Buat {{ $direction->label() }}</span>
            </a>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        <div class="px-4 pt-2 border-b border-outline-variant">
            <div role="tablist" aria-label="Filter status dokumen" class="flex flex-wrap items-center gap-1">
                @foreach ($tabs as $value => [$label, $chip])
                    @php $active = (string) request('status') === (string) $value; @endphp
                    <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" @class([
                        'inline-flex items-center gap-1.5 px-2.5 py-2 border-b-2 transition-colors duration-state-change whitespace-nowrap',
                        'border-primary text-primary' => $active,
                        'border-transparent text-on-surface-variant hover:text-on-surface' => ! $active,
                    ])>
                        <span class="font-label text-label-md">{{ $label }}</span>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-full {{ $chip }}">
                            <span class="font-label text-label-sm tabular-nums">{{ $value === '' ? $statusCounts->sum() : ($statusCounts[$value] ?? 0) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        <form method="GET" class="p-4 border-b border-outline-variant bg-surface-container-low grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="md:col-span-3 flex flex-col gap-1">
                <label for="filter-warehouse" class="font-label text-label-md text-on-surface-variant">Gudang</label>
                <select id="filter-warehouse" name="warehouse_id" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex flex-col gap-1">
                <label for="filter-reason" class="font-label text-label-md text-on-surface-variant">Alasan</label>
                <select id="filter-reason" name="reason" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Alasan</option>
                    @foreach ($direction->reasons() as $reason)
                        <option value="{{ $reason->value }}" @selected(request('reason') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4 flex flex-col gap-1">
                <span class="font-label text-label-md text-on-surface-variant">Rentang Tanggal</span>
                <div class="flex items-center gap-2">
                    <input type="date" name="date_from" aria-label="Dari tanggal" value="{{ request('date_from') }}" data-autosubmit class="{{ $field }} min-w-0 tabular-nums">
                    <span class="text-muted">–</span>
                    <input type="date" name="date_to" aria-label="Sampai tanggal" value="{{ request('date_to') }}" data-autosubmit class="{{ $field }} min-w-0 tabular-nums">
                </div>
            </div>
            <div class="md:col-span-3 flex flex-col gap-1">
                <label for="filter-search" class="font-label text-label-md text-on-surface-variant">Cari Dokumen</label>
                <div class="relative flex items-center">
                    <span aria-hidden="true" class="material-symbols-outlined icon-16 text-muted absolute left-3 pointer-events-none">search</span>
                    <input id="filter-search" name="search" type="search" value="{{ request('search') }}" placeholder="No. dokumen..." class="w-full pl-9 pr-3 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        @foreach (['No. Dokumen', 'Tanggal', 'Gudang', 'Alasan', 'Item', 'Total Qty', $isIn ? 'Total (Rp)' : null, 'Dibuat Oleh', 'Status', 'Aksi'] as $th)
                            @if ($th)
                                <th @class(['px-1.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap', 'text-right' => in_array($th, ['Item', 'Total Qty', 'Total (Rp)', 'Aksi'])])>{{ $th }}</th>
                            @endif
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($documents as $doc)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-1.5 py-3 whitespace-nowrap">
                                <a href="{{ $doc->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $doc->number }}</a>
                            </td>
                            <td class="px-1.5 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $doc->date->translatedFormat('d M Y') }}</td>
                            <td class="px-1.5 py-3">
                                <span class="font-body text-body-sm text-on-surface block">{{ $doc->warehouse->name }}</span>
                                <span class="font-body text-body-sm text-on-secondary-container block">{{ $doc->warehouse->branch->name }}</span>
                            </td>
                            <td class="px-1.5 py-3 font-body text-body-sm text-on-surface">{{ $doc->reason->label() }}</td>
                            <td class="px-1.5 py-3 text-right font-body text-body-sm text-on-surface tabular-nums">{{ $doc->items_count }}</td>
                            <td class="px-1.5 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ qty($doc->total_qty) }}</td>
                            @if ($isIn)
                                <td class="px-1.5 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ rupiah($doc->total_value) }}</td>
                            @endif
                            <td class="px-1.5 py-3 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $doc->creator?->name ?? '—' }}</td>
                            <td class="px-1.5 py-3 whitespace-nowrap">
                                <x-status-badge :variant="$doc->status->variant()">{{ $doc->status->label() }}</x-status-badge>
                            </td>
                            <td class="px-1.5 py-3 text-right whitespace-nowrap">
                                <a href="{{ $doc->url() }}" aria-label="Lihat detail {{ $doc->number }}" class="inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                                    <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="$isIn ? 10 : 9">Belum ada dokumen {{ strtolower($direction->label()) }}.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$documents" variant="arrows" label="dokumen" />
    </section>
@endsection
