@extends('layouts.app', ['title' => $po->number])

{{-- Desain: public/html/inventra_detail_po_jkt_2026_12_0021.html --}}
@use('App\Enums\PurchaseOrderStatus', 'Status')

@section('content')
    @php
        $user = auth()->user();
        $status = $po->status;
        $percent = $po->receivedPercent();
        $stamp = fn ($d) => $d?->translatedFormat('d M H:i') ?? '—';
        $received = in_array($status, [Status::Received, Status::Closed], true);
        $steps = [
            ['Draft', $stamp($po->created_at), null, true],
            ['Approval', $po->approved_at ? 'Langsung' : ($status === Status::PendingApproval ? 'Menunggu' : '—'), null, (bool) $po->approved_at],
            ['Disetujui', $stamp($po->approved_at), null, (bool) $po->approved_at],
            ['Dikirim ke Supplier', $po->sent_at ? $stamp($po->sent_at) : '—', null, $po->sent_at || $percent > 0],
            ['Diterima', $received ? 'Penuh (100%)' : ($percent > 0 ? "Sebagian ({$percent}%)" : '—'), $percent > 0 && ! $received ? 'text-status-pending' : null, $received],
            ['Selesai', $po->closed_at ? $stamp($po->closed_at) : ($status === Status::Cancelled ? 'Dibatalkan' : ($percent > 0 ? 'Menunggu sisa' : '—')), null, (bool) $po->closed_at],
        ];
        $btn = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change';
        $primary = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change';
        $canUpdate = $user->can('purchase-order.update');
        $info = 'font-label text-label-sm text-muted uppercase tracking-wider';
        $orderedBase = $po->items->sum(fn ($i) => (float) $i->qty * (float) $i->conversion);
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Pembelian' => null, 'Purchase Order' => route('purchase-orders.index'), $po->number => null]" />
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('purchase-orders.index') }}" aria-label="Kembali ke Purchase Order" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">arrow_back</span>
                </a>
                <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Detail {{ $po->number }}</h1>
                <x-status-badge :variant="$status->variant()">{{ $status->label() }}</x-status-badge>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('purchase-orders.print', $po) }}" target="_blank" class="{{ $btn }}">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">picture_as_pdf</span>
                <span class="font-label text-label-sm">Cetak PDF</span>
            </a>
            @if ($po->isDraft() && $user->can('purchase-order.create'))
                <a href="{{ route('purchase-orders.edit', $po) }}" class="{{ $btn }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                    <span class="font-label text-label-sm">Edit</span>
                </a>
            @endif
            @if ($canUpdate && in_array($status, [Status::Approved, Status::Sent, Status::PartiallyReceived], true))
                @include('orders._action-form', ['route' => route('purchase-orders.send', $po), 'icon' => 'mail', 'label' => 'Kirim ke Supplier (Email)', 'class' => $btn])
            @endif
            @if ($canUpdate && in_array($status, [Status::PartiallyReceived, Status::Received], true))
                @include('orders._action-form', ['route' => route('purchase-orders.close', $po), 'icon' => 'lock', 'label' => 'Tutup PO', 'class' => $btn, 'confirm' => "Tutup {$po->number}? Sisa barang tidak akan diterima lagi."])
            @endif
            @if ($canUpdate && in_array($status, [Status::Draft, Status::PendingApproval, Status::Approved, Status::Sent], true))
                @include('orders._action-form', ['route' => route('purchase-orders.cancel', $po), 'icon' => 'cancel', 'label' => 'Batalkan', 'class' => 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change', 'confirm' => "Batalkan {$po->number}?"])
            @endif
            {{-- Fase 5: ganti dengan "Ajukan Approval" (draft -> pending_approval) + keputusan di halaman Approval. --}}
            @if ($po->isDraft() && $user->can('purchase-order.approve'))
                @include('orders._action-form', ['route' => route('purchase-orders.approve', $po), 'icon' => 'verified', 'label' => 'Setujui', 'class' => $primary])
            @endif
            @if ($status->receivable() && $user->can('stok.create'))
                <a href="{{ route('goods-receipts.create', ['purchase_order' => $po->id]) }}" class="{{ $primary }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">assignment_returned</span>
                    <span class="font-label text-label-sm">Terima Barang</span>
                </a>
            @endif
        </div>
    </div>

    @include('orders._alert')

    @include('orders._stepper', ['label' => 'Progres status purchase order', 'stopped' => $status === Status::Cancelled])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 flex flex-col gap-5">
            <section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle">
                <h2 class="font-headline text-headline-sm text-on-surface mb-4">Informasi Purchase Order</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="flex flex-col gap-0.5">
                        <span class="{{ $info }}">Supplier</span>
                        <a href="{{ route('suppliers.show', $po->supplier) }}" class="font-label text-label-md text-on-surface hover:text-primary">{{ $po->supplier->name }}</a>
                        <span class="font-body text-body-sm text-muted">{{ $po->supplier->code }}{{ $po->supplier->email ? ' · '.$po->supplier->email : '' }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="{{ $info }}">Gudang Tujuan</span>
                        <span class="font-label text-label-md text-on-surface">{{ $po->warehouse->name }}</span>
                        <span class="font-body text-body-sm text-on-secondary-container">Cabang {{ $po->warehouse->branch->name }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="{{ $info }}">Termin Pembayaran</span>
                        <span class="font-label text-label-md text-on-surface">{{ $po->supplier->payment_term_days ? "NET {$po->supplier->payment_term_days} Hari" : 'Tunai' }}</span>
                        <span class="font-body text-body-sm text-muted">Dibuat oleh {{ $po->creator?->name ?? '—' }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="{{ $info }}">Tanggal PO</span>
                        <span class="font-body text-body-sm text-on-surface tabular-nums">{{ $po->order_date->translatedFormat('d M Y') }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="{{ $info }}">Tanggal Diharapkan</span>
                        <span class="font-body text-body-sm text-on-surface tabular-nums">{{ $po->expected_date?->translatedFormat('d M Y') ?? '—' }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="{{ $info }}">Catatan</span>
                        <span class="font-body text-body-sm text-on-surface-variant">{{ $po->notes ?: '—' }}</span>
                    </div>
                </div>
            </section>

            <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
                <div class="px-5 py-3.5 border-b border-outline-variant flex items-center justify-between gap-3">
                    <h2 class="font-headline text-headline-sm text-on-surface">Item Purchase Order</h2>
                    <span class="font-body text-body-sm text-muted tabular-nums">{{ $po->items->count() }} SKU · {{ qty($orderedBase) }} unit dipesan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-surface-container-low">
                                <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Produk</th>
                                @foreach (['Dipesan', 'Diterima', 'Sisa', 'Harga', 'Subtotal'] as $th)
                                    <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right whitespace-nowrap">{{ $th }}</th>
                                @endforeach
                                <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Progres</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($po->items as $item)
                                @php
                                    $remaining = $item->remaining();
                                    $linePercent = \App\Models\PurchaseOrder::percent($item->qty_received, $item->qty);
                                @endphp
                                <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                    <td class="px-2 py-3">
                                        <span class="font-label text-label-md text-on-surface block">{{ $item->product->name }}</span>
                                        <span class="font-mono text-mono-sm text-muted block">{{ $item->product->sku }} · {{ $item->unit->code }}</span>
                                    </td>
                                    <td class="px-2 py-3 text-right font-body text-body-sm text-on-surface tabular-nums whitespace-nowrap">{{ qty($item->qty) }}</td>
                                    <td @class(['px-2 py-3 text-right tabular-nums whitespace-nowrap', 'font-label text-label-md text-status-approved' => (float) $item->qty_received > 0, 'font-body text-body-sm text-muted' => (float) $item->qty_received <= 0])>{{ qty($item->qty_received) }}</td>
                                    <td @class(['px-2 py-3 text-right tabular-nums whitespace-nowrap', 'font-label text-label-md text-status-pending' => (float) $remaining > 0, 'font-body text-body-sm text-muted' => (float) $remaining <= 0])>{{ qty(max(0, (float) $remaining)) }}</td>
                                    <td class="px-2 py-3 text-right font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">
                                        {{ rupiah($item->price) }}
                                        @if ((float) $item->discount_percent > 0)
                                            <span class="block text-muted">Diskon {{ qty($item->discount_percent) }}%</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ rupiah($item->subtotal) }}</td>
                                    <td class="px-2 py-3 whitespace-nowrap">
                                        @include('orders._progress', ['percent' => $linePercent, 'variant' => $linePercent >= 100 ? 'approved' : ($linePercent > 0 ? 'pending' : 'draft'), 'width' => 'w-10'])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-3.5 border-t border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-end gap-6">
                    <div class="flex items-center gap-2">
                        <span class="font-body text-body-sm text-muted">Subtotal:</span>
                        <span class="font-label text-label-md text-on-surface tabular-nums">{{ rupiah(bcsub($po->gross, $po->discount, 2)) }}</span>
                    </div>
                    @if ($po->tax_enabled)
                        <div class="flex items-center gap-2">
                            <span class="font-body text-body-sm text-muted">PPN {{ config('inventory.tax_rate') }}%:</span>
                            <span class="font-label text-label-md text-on-surface tabular-nums">{{ rupiah($po->tax) }}</span>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <span class="font-label text-label-md text-on-surface">Total PO:</span>
                        <span class="font-headline text-headline-sm text-primary tabular-nums">{{ rupiah($po->total) }}</span>
                    </div>
                </div>
            </section>

            <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
                <div class="px-5 py-3.5 border-b border-outline-variant flex items-center justify-between gap-3">
                    <h2 class="font-headline text-headline-sm text-on-surface">Penerimaan Barang</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container">
                        <span class="font-label text-label-sm tabular-nums">{{ $po->receipts->count() }} dokumen</span>
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-surface-container-low">
                                @foreach (['No. GR' => '', 'Tanggal' => '', 'Penerima' => '', 'Jumlah Item' => 'text-right', 'Status' => 'text-right'] as $th => $align)
                                    <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider {{ $align }}">{{ $th }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @forelse ($po->receipts as $receipt)
                                <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="{{ $receipt->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $receipt->number }}</a>
                                    </td>
                                    <td class="px-4 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $receipt->received_at->translatedFormat('d M Y') }}, {{ $receipt->created_at->format('H:i') }}</td>
                                    <td class="px-4 py-3 font-body text-body-sm text-on-surface">{{ $receipt->creator?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ qty($receipt->total_qty) }} unit ({{ $receipt->items_count }} baris)</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <x-status-badge :variant="$receipt->status->variant()">{{ $receipt->status->label() }}</x-status-badge>
                                    </td>
                                </tr>
                            @empty
                                <x-empty-row :colspan="5">Belum ada penerimaan barang.</x-empty-row>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <aside class="lg:col-span-4 flex flex-col gap-5">
            @include('orders._approval', ['doc' => $po, 'note' => 'Persetujuan langsung · Hak approve PO'])
            @include('orders._activities')
        </aside>
    </div>
@endsection
