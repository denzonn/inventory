@extends('layouts.app', ['title' => $so->number])

{{-- Desain: public/html/inventra_detail_so_jkt_2026_12_0045.html --}}
@use('App\Enums\SalesOrderStatus', 'Status')

@section('content')
    @php
        $user = auth()->user();
        $status = $so->status;
        $percent = $so->deliveredPercent();
        $stamp = fn ($d) => $d?->translatedFormat('d M H:i') ?? '—';
        $delivered = in_array($status, [Status::Delivered, Status::Closed], true);
        $steps = [
            ['Draft', $stamp($so->created_at), null, true],
            ['Approval', $so->approved_at ? $stamp($so->approved_at) : ($status === Status::PendingApproval ? 'Menunggu' : '—'), null, (bool) $so->approved_at],
            ['Disetujui', $so->approved_at ? 'Stok Direservasi' : '—', $so->approved_at ? 'text-status-approved' : null, (bool) $so->approved_at],
            ['Picking', $so->picking_at ? $stamp($so->picking_at) : ($percent > 0 ? 'Dilewati' : '—'), null, $so->picking_at || $percent > 0],
            ['Dikirim', $delivered ? 'Penuh (100%)' : ($percent > 0 ? "Sebagian ({$percent}%)" : '—'), $percent > 0 && ! $delivered ? 'text-status-pending' : null, $delivered],
            ['Selesai', $so->closed_at ? $stamp($so->closed_at) : ($status === Status::Cancelled ? 'Dibatalkan' : ($percent > 0 ? 'Menunggu sisa' : '—')), null, (bool) $so->closed_at],
        ];
        $btn = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change';
        $primary = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change';
        $canUpdate = $user->can('sales-order.update');
        $reserved = $status->deliverable();
        $open = $so->items->filter(fn ($i) => (float) $i->remaining() > 0);
        $lastDelivery = $so->deliveries->first();
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Penjualan' => null, 'Sales Order' => route('sales-orders.index'), $so->number => null]" />
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('sales-orders.index') }}" aria-label="Kembali ke Sales Order" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">arrow_back</span>
                </a>
                <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Detail {{ $so->number }}</h1>
                <x-status-badge :variant="$status->variant()">{{ $status->label() }}</x-status-badge>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($reserved)
                <a href="{{ route('sales-orders.picking-list', $so) }}" target="_blank" class="{{ $btn }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">list_alt</span>
                    <span class="font-label text-label-sm">Cetak Picking List</span>
                </a>
            @endif
            @if ($lastDelivery)
                <a href="{{ route('deliveries.print', $lastDelivery) }}" target="_blank" class="{{ $btn }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">local_shipping</span>
                    <span class="font-label text-label-sm">Cetak Surat Jalan</span>
                </a>
            @endif
            @if ($so->isDraft() && $user->can('sales-order.create'))
                <a href="{{ route('sales-orders.edit', $so) }}" class="{{ $btn }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                    <span class="font-label text-label-sm">Edit</span>
                </a>
            @endif
            @if ($canUpdate && $status === Status::Approved)
                @include('orders._action-form', ['route' => route('sales-orders.picking', $so), 'icon' => 'inventory', 'label' => 'Mulai Picking', 'class' => $btn])
            @endif
            @if ($canUpdate && in_array($status, [Status::PartiallyDelivered, Status::Delivered], true))
                @include('orders._action-form', ['route' => route('sales-orders.close', $so), 'icon' => 'lock', 'label' => 'Tutup SO', 'class' => $btn, 'confirm' => "Tutup {$so->number}? Sisa reservasi akan dilepas."])
            @endif
            @if ($canUpdate && in_array($status, [Status::Draft, Status::PendingApproval, Status::Approved, Status::Picking], true))
                @include('orders._action-form', ['route' => route('sales-orders.cancel', $so), 'icon' => 'cancel', 'label' => 'Batalkan', 'class' => 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change', 'confirm' => "Batalkan {$so->number}? Reservasi stok akan dilepas."])
            @endif
            {{-- Fase 5: ganti dengan "Ajukan Approval" (draft -> pending_approval); reservasi saat approval terakhir. --}}
            @if ($so->isDraft() && $user->can('sales-order.approve'))
                @include('orders._action-form', ['route' => route('sales-orders.approve', $so), 'icon' => 'verified', 'label' => 'Setujui & Reservasi Stok', 'class' => $primary])
            @endif
        </div>
    </div>

    @include('orders._alert')

    @include('orders._stepper', ['label' => 'Progres status sales order', 'stopped' => $status === Status::Cancelled])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 flex flex-col gap-5">
            <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
                <div class="px-5 py-3.5 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-headline text-headline-sm text-on-surface">Item Sales Order</h2>
                        <span class="font-body text-body-sm text-muted">{{ $so->customer->name }} · {{ $so->warehouse->name }}{{ $so->ship_date ? ' · Kirim '.$so->ship_date->translatedFormat('d M Y') : '' }}</span>
                    </div>
                    <span class="font-body text-body-sm text-on-surface-variant tabular-nums">{{ $so->items->count() }} SKU · {{ qty($so->items->sum(fn ($i) => (float) $i->qty * (float) $i->conversion)) }} unit dipesan · {{ rupiah($so->total) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-surface-container-low">
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Produk</th>
                                @foreach (['Qty Dipesan', 'Direservasi', 'Terkirim'] as $th)
                                    <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right whitespace-nowrap">{{ $th }}</th>
                                @endforeach
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right whitespace-nowrap">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($so->items as $item)
                                @php $remaining = max(0, (float) $item->remaining()); @endphp
                                <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                    <td class="px-4 py-3">
                                        <span class="font-label text-label-md text-on-surface block">{{ $item->product->name }}</span>
                                        <span class="font-mono text-mono-sm text-muted block">{{ $item->product->sku }} · {{ $item->unit->code }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-right font-body text-body-sm text-on-surface tabular-nums">{{ qty($item->qty) }}</td>
                                    <td class="px-3 py-3 text-right font-label text-label-md text-primary tabular-nums">{{ qty($reserved ? $remaining : 0) }}</td>
                                    <td @class(['px-3 py-3 text-right tabular-nums', 'font-label text-label-md text-status-approved' => (float) $item->qty_delivered > 0, 'font-body text-body-sm text-muted' => (float) $item->qty_delivered <= 0])>{{ qty($item->qty_delivered) }}</td>
                                    <td @class(['px-4 py-3 text-right tabular-nums', 'font-label text-label-md text-status-pending' => $remaining > 0, 'font-body text-body-sm text-muted' => $remaining <= 0])>{{ qty($remaining) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="delivery" class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 border-b border-outline-variant flex items-center justify-between gap-3">
                    <h2 class="font-headline text-headline-sm text-on-surface">Pengiriman</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container">
                        <span class="font-label text-label-sm tabular-nums">{{ $so->deliveries->count() }} surat jalan</span>
                    </span>
                </div>
                <div class="overflow-x-auto border-b border-outline-variant">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-surface-container-low">
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">No. Surat Jalan</th>
                                <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Tanggal</th>
                                <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Batch</th>
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @forelse ($so->deliveries as $delivery)
                                <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="{{ $delivery->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $delivery->number }}</a>
                                    </td>
                                    <td class="px-3 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $delivery->delivered_at->translatedFormat('d M Y') }}</td>
                                    <td class="px-3 py-3 font-mono text-mono-sm text-on-surface">{{ $delivery->items->pluck('batch.batch_no')->filter()->unique()->join(', ') ?: '—' }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <x-status-badge variant="approved">Terkirim</x-status-badge>
                                    </td>
                                </tr>
                            @empty
                                <x-empty-row :colspan="4">Belum ada surat jalan.</x-empty-row>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($reserved && $open->isNotEmpty() && $user->can('stok.create'))
                    <form method="POST" action="{{ route('deliveries.store', $so) }}" class="p-5 bg-surface-container-low flex flex-col gap-4">
                        @csrf
                        <input type="hidden" name="delivered_at" value="{{ today()->toDateString() }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined icon-18 text-primary" aria-hidden="true">delivery_truck_speed</span>
                                <h3 class="font-headline text-headline-sm text-on-surface">Buat Pengiriman</h3>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container">
                                <span class="material-symbols-outlined icon-14" aria-hidden="true">auto_awesome</span>
                                <span class="font-label text-label-sm">Batch FEFO Disarankan</span>
                            </span>
                        </div>
                        <div class="flex flex-col gap-3">
                            @foreach ($open->values() as $n => $item)
                                @php $options = $batches[$item->id] ?? collect(); @endphp
                                <div class="bg-surface rounded border border-outline-variant p-3 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                    <input type="hidden" name="lines[{{ $n }}][sales_order_item_id]" value="{{ $item->id }}">
                                    <div class="sm:col-span-4">
                                        <span class="font-label text-label-md text-on-surface block">{{ $item->product->name }}</span>
                                        <span class="font-body text-body-sm text-muted tabular-nums block">Sisa belum kirim: {{ qty($item->remaining()) }} {{ $item->unit->code }}</span>
                                    </div>
                                    <div class="sm:col-span-5">
                                        <label for="ship-batch-{{ $n }}" class="font-label text-label-sm text-muted block mb-1">Batch (FEFO)</label>
                                        <select id="ship-batch-{{ $n }}" name="lines[{{ $n }}][batch_id]" class="w-full px-2.5 py-1.5 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                                            @if ($item->product->tracksBatch())
                                                @forelse ($options as $option)
                                                    <option value="{{ $option->batch->id }}" @selected($loop->first)>{{ $option->batch->batch_no }}{{ $option->batch->expired_at ? ' · Exp '.$option->batch->expired_at->translatedFormat('d M y') : '' }} · {{ qty(bcdiv($option->qty_on_hand, $item->conversion, 4)) }} {{ $item->unit->code }}{{ $loop->first ? ' (Disarankan)' : '' }}</option>
                                                @empty
                                                    <option value="">Tidak ada batch tersedia</option>
                                                @endforelse
                                            @else
                                                <option value="">Tanpa batch (otomatis)</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label for="ship-qty-{{ $n }}" class="font-label text-label-sm text-muted block mb-1">Qty Kirim</label>
                                        <input id="ship-qty-{{ $n }}" name="lines[{{ $n }}][qty]" type="number" min="0" step="any" max="{{ (float) $item->remaining() }}" value="{{ (float) $item->remaining() }}" class="w-full px-2.5 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                                <span class="material-symbols-outlined icon-16" aria-hidden="true">local_shipping</span>
                                <span class="font-label text-label-md">Buat Surat Jalan &amp; Kirim</span>
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        <aside class="lg:col-span-4 flex flex-col gap-5">
            @include('orders._approval', ['doc' => $so, 'note' => 'Persetujuan langsung · Stok Direservasi'])
            @include('orders._activities')
        </aside>
    </div>
@endsection
