@extends('layouts.app', ['title' => $transfer->exists ? $transfer->number : 'Transfer Baru'])

{{-- Desain: public/html/inventra_detail_transfer_trf_jkt_2026_12_0012.html. Draft = form (baris item = baris Stok Keluar). --}}
@use('App\Enums\TransferStatus')

@section('content')
    @php
        $status = $transfer->status;
        $field = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $stamp = fn ($date) => $date?->translatedFormat('d M Y, H:i') ?? '—';
        $steps = [
            ['Draft', $stamp($transfer->created_at), 'edit_note', (bool) $transfer->exists],
            ['Approval', $transfer->sent_at ? 'Tanpa approval' : '—', 'rule', (bool) $transfer->sent_at],
            ['Dikirim (Dalam Perjalanan)', $stamp($transfer->sent_at), 'local_shipping', (bool) $transfer->sent_at],
            ['Diterima', $stamp($transfer->received_at), 'inventory', (bool) $transfer->received_at],
        ];
        $current = $transfer->received_at ? 3 : ($transfer->sent_at ? 2 : 0);
        $hasDiff = $transfer->hasDifference();
        $totalDiff = $transfer->items->sum(fn ($i) => (float) ($i->difference() ?? 0) * (float) $i->conversion);
        $tones = ['muted' => 'bg-muted', 'progress' => 'bg-status-progress', 'approved' => 'bg-status-approved', 'pending' => 'bg-status-pending', 'rejected' => 'bg-status-rejected'];
        $outlineBtn = 'inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change';
    @endphp

    @if ($editable)
        <form id="doc-form" method="POST" action="{{ $transfer->exists ? route('transfers.update', $transfer) : route('transfers.store') }}" class="contents"
            data-stock-form="out" data-row-url="{{ route('transfers.row') }}" data-products-url="{{ route('stocks.products') }}">
            @csrf
            @if ($transfer->exists)
                @method('PUT')
            @endif
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Persediaan' => null, 'Transfer Gudang' => route('transfers.index'), ($transfer->number ?? 'Transfer Baru') => null]" />
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">{{ $transfer->exists ? 'Detail Transfer '.$transfer->number : 'Transfer Baru' }}</h1>
                <x-status-badge :variant="$status->variant()">{{ $transfer->exists ? $status->label() : 'Draf Baru' }}</x-status-badge>
                @if ($hasDiff)
                    @include('transfers._diff-badge')
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($canSend)
                <button type="submit" @if ($editable) form="doc-form" name="action" value="send" @else form="send-form" @endif class="{{ $outlineBtn }}">
                    <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">local_shipping</span>
                    <span class="font-label text-label-md">Kirim Barang</span>
                </button>
            @endif
            @if ($canReceive)
                <button type="submit" form="receive-form" class="inline-flex items-center gap-1.5 px-3 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">inventory</span>
                    <span class="font-label text-label-md">Terima Barang</span>
                </button>
            @endif
            @if ($transfer->exists && $status !== TransferStatus::Cancelled)
                <a href="{{ route('transfers.print', $transfer) }}" target="_blank" class="{{ $outlineBtn }}">
                    <span class="material-symbols-outlined icon-16 text-primary" aria-hidden="true">print</span>
                    <span class="font-label text-label-md">Cetak Surat Jalan</span>
                </a>
            @endif
            @if ($canCancel)
                <button type="submit" form="cancel-form" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-status-rejected bg-surface text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">cancel</span>
                    <span class="font-label text-label-md">Batalkan</span>
                </button>
            @endif
        </div>
    </div>

    @include('stock-adjustments._alert')

    <section aria-label="Progres transfer" class="bg-surface rounded border border-outline-variant shadow-subtle p-4">
        <ol class="grid grid-cols-4 gap-3 items-start">
            @foreach ($steps as $n => [$label, $time, $icon, $done])
                <li class="flex items-center gap-3">
                    @if ($n === $current)
                        <div class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-subtle">
                            <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $icon }}</span>
                        </div>
                    @else
                        <div @class(['w-8 h-8 rounded-full flex items-center justify-center shrink-0', 'bg-status-approved-bg text-status-approved' => $done, 'bg-surface-container text-muted' => ! $done])>
                            <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $done ? 'check' : $icon }}</span>
                        </div>
                    @endif
                    <div class="flex flex-col min-w-0 flex-1">
                        <span @class(['font-label text-label-md', 'text-primary' => $n === $current, 'text-on-surface' => $n !== $current])>{{ $label }}</span>
                        <span class="font-body text-body-sm text-muted tabular-nums">{{ $time }}</span>
                    </div>
                    @if (! $loop->last)
                        <div @class(['hidden sm:block h-0.5 flex-1', 'bg-status-approved' => $steps[$n + 1][3], 'bg-outline-variant' => ! $steps[$n + 1][3]]) aria-hidden="true"></div>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 flex flex-col gap-5">
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col gap-4">
                <div class="p-3.5 rounded border border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-col gap-0.5">
                        <label for="trf-from" class="font-label text-label-sm text-muted uppercase tracking-wider">Dari Gudang</label>
                        @if ($editable)
                            <select id="trf-from" name="from_warehouse_id" data-warehouse required class="{{ $field }} w-64">
                                @foreach ($fromWarehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected(old('from_warehouse_id', $transfer->from_warehouse_id) == $warehouse->id)>{{ $warehouse->name }} - {{ $warehouse->branch->name }}</option>
                                @endforeach
                            </select>
                            <x-error name="from_warehouse_id" />
                        @else
                            <span class="font-headline text-headline-sm text-on-surface">{{ $transfer->fromWarehouse->name }} - {{ $transfer->fromWarehouse->branch->name }}</span>
                        @endif
                    </div>
                    <div class="w-8 h-8 rounded-full bg-primary-container text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">arrow_forward</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <label for="trf-to" class="font-label text-label-sm text-muted uppercase tracking-wider">Ke Gudang</label>
                        @if ($editable)
                            <select id="trf-to" name="to_warehouse_id" required class="{{ $field }} w-64">
                                <option value="">Pilih gudang tujuan...</option>
                                @foreach ($toWarehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected(old('to_warehouse_id', $transfer->to_warehouse_id) == $warehouse->id)>{{ $warehouse->name }} - {{ $warehouse->branch->name }}</option>
                                @endforeach
                            </select>
                            <x-error name="to_warehouse_id" />
                        @else
                            <span class="font-headline text-headline-sm text-on-surface">{{ $transfer->toWarehouse->name }} - {{ $transfer->toWarehouse->branch->name }}</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-1">
                    @if ($editable)
                        <div class="flex flex-col gap-1">
                            <label for="trf-date" class="font-label text-label-sm text-muted uppercase tracking-wider">Tanggal</label>
                            <input id="trf-date" type="date" name="date" required max="{{ today()->toDateString() }}" value="{{ old('date', $transfer->date?->toDateString()) }}" class="{{ $field }} tabular-nums">
                            <x-error name="date" />
                        </div>
                    @endif
                    @foreach (['Tanggal Kirim' => $stamp($transfer->sent_at), 'Tanggal Terima' => $stamp($transfer->received_at), 'Pengirim' => $transfer->sender?->name ?? '—', $editable ? 'Dibuat Oleh' : 'Penerima' => $editable ? ($transfer->creator?->name ?? auth()->user()->name) : ($transfer->receiver?->name ?? '—')] as $label => $value)
                        @continue($editable && $loop->index === 2)
                        <div class="flex flex-col gap-1">
                            <span class="font-label text-label-sm text-muted uppercase tracking-wider">{{ $label }}</span>
                            <span class="font-label text-label-md text-on-surface tabular-nums">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-outline-variant flex flex-col gap-1">
                    <label for="trf-notes" class="font-label text-label-sm text-muted uppercase tracking-wider">Catatan</label>
                    @if ($editable)
                        <textarea id="trf-notes" name="notes" rows="2" placeholder="Mis. armada, nomor polisi, atau instruksi pengiriman..." class="{{ $field }}">{{ old('notes', $transfer->notes) }}</textarea>
                        <x-error name="notes" />
                    @else
                        <p class="font-body text-body-sm text-on-surface-variant">{{ $transfer->notes ?: '—' }}</p>
                    @endif
                </div>
            </section>

            <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
                @if ($editable)
                    @include('stock-adjustments._toolbar', ['title' => 'Daftar Barang Transfer', 'prefix' => 'trf'])
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-outline-variant bg-surface-container-low">
                                    @foreach (['Produk', 'Satuan', 'Batch', 'Expired', 'Stok Tersedia', 'Qty Kirim'] as $th)
                                        <th @class(['px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap', 'text-right' => in_array($th, ['Stok Tersedia', 'Qty Kirim'])])>{{ $th }}</th>
                                    @endforeach
                                    <th class="px-2.5 py-2.5 w-10"><span class="sr-only">Hapus</span></th>
                                </tr>
                            </thead>
                            <tbody id="item-rows" class="divide-y divide-outline-variant">
                                <tr data-empty-row @class(['hidden' => $rows])>
                                    <td colspan="7" class="px-4 py-8 text-center font-body text-body-sm text-muted">Scan barcode atau cari produk untuk menambah barang.</td>
                                </tr>
                                @foreach ($rows as $row)
                                    @include('stock-adjustments._row-out', $row + ['editable' => true])
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    @if ($canReceive)
                        <form id="receive-form" method="POST" action="{{ route('transfers.receive', $transfer) }}" class="contents" data-confirm="Terima transfer {{ $transfer->number }}? Stok gudang tujuan akan bertambah sesuai qty diterima.">
                            @csrf
                    @endif
                    <div id="receive" class="px-5 py-3.5 border-b border-outline-variant flex items-center justify-between gap-2">
                        <h2 class="font-headline text-headline-sm text-on-surface">Daftar Barang Transfer</h2>
                        @if ($status === TransferStatus::Received)
                            <span @class(['font-label text-label-sm tabular-nums', 'text-status-rejected' => $totalDiff < 0, 'text-status-approved' => $totalDiff > 0, 'text-muted' => $totalDiff == 0])>Total Selisih: {{ $totalDiff > 0 ? '+' : '' }}{{ qty($totalDiff) }} unit</span>
                        @elseif ($canReceive)
                            <span class="font-label text-label-sm text-muted">Isi qty diterima; selisih wajib diberi keterangan</span>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-outline-variant bg-surface-container-low">
                                    <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Produk</th>
                                    @foreach (['Batch', 'Expired', 'Qty Kirim', 'Qty Diterima', 'Selisih'] as $th)
                                        <th @class(['px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap', 'text-right' => str_starts_with($th, 'Qty') || $th === 'Selisih'])>{{ $th }}</th>
                                    @endforeach
                                    <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Keterangan Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant">
                                @forelse ($transfer->items as $item)
                                    @php
                                        $diff = $item->difference();
                                        $isDiff = $diff !== null && bccomp($diff, '0', 4) !== 0;
                                        $unit = $item->unit->code;
                                    @endphp
                                    <tr data-receive-row @class(['transition-colors duration-state-change', 'bg-status-rejected-bg/15 hover:bg-status-rejected-bg/25' => $isDiff, 'hover:bg-surface-container-low' => ! $isDiff])>
                                        <td class="px-2.5 py-2.5">
                                            <div class="flex flex-col">
                                                <span class="font-label text-label-md text-on-surface">{{ $item->product->name }}</span>
                                                <span class="font-mono text-mono-sm text-primary">{{ $item->product->sku }}</span>
                                            </div>
                                        </td>
                                        <td class="px-2 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $item->batch?->batch_no ?? '—' }}</td>
                                        <td class="px-2 py-2.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $item->batch?->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                                        <td class="px-2 py-2.5 font-body text-body-sm text-on-surface text-right tabular-nums whitespace-nowrap" data-sent="{{ (float) $item->qty_sent }}">{{ qty($item->qty_sent) }} {{ $unit }}</td>
                                        @if ($canReceive)
                                            <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                                <input type="number" name="items[{{ $item->id }}][qty_received]" data-received min="0" step="any" required aria-label="Qty Diterima {{ $item->product->name }}" value="{{ old("items.{$item->id}.qty_received", (float) $item->qty_sent) }}" class="w-20 px-2 py-1 rounded border border-outline bg-surface font-body text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                                                <span class="font-body text-body-sm text-muted">{{ $unit }}</span>
                                            </td>
                                            <td class="px-2 py-2.5 text-right whitespace-nowrap" data-diff-cell>
                                                <span class="font-body text-body-sm text-muted tabular-nums">0</span>
                                            </td>
                                            <td class="px-2.5 py-2.5">
                                                <input type="text" name="items[{{ $item->id }}][notes]" data-diff-note maxlength="255" aria-label="Keterangan selisih {{ $item->product->name }}" placeholder="Wajib jika ada selisih" value="{{ old("items.{$item->id}.notes") }}" class="w-full min-w-40 px-2 py-1 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                                                <x-error :name="'items.'.$item->id.'.qty_received'" />
                                            </td>
                                        @else
                                            <td class="px-2 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ $item->qty_received !== null ? qty($item->qty_received).' '.$unit : '—' }}</td>
                                            <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                                @if ($isDiff)
                                                    <span @class(['inline-flex items-center px-2 py-0.5 rounded-full', 'bg-status-rejected-bg text-status-rejected' => $diff < 0, 'bg-status-pending-bg text-status-pending' => $diff > 0])>
                                                        <span class="font-label text-label-sm tabular-nums">{{ $diff > 0 ? '+' : '' }}{{ qty($diff) }}</span>
                                                    </span>
                                                @else
                                                    <span class="font-body text-body-sm text-muted tabular-nums">{{ $diff === null ? '—' : '0' }}</span>
                                                @endif
                                            </td>
                                            <td @class(['px-2.5 py-2.5 font-body text-body-sm', 'text-status-rejected' => $isDiff, 'text-muted' => ! $isDiff])>{{ $item->notes ?: '—' }}</td>
                                        @endif
                                    </tr>
                                @empty
                                    <x-empty-row :colspan="7">Belum ada barang.</x-empty-row>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($canReceive)
                        </form>
                    @endif
                @endif
            </section>
        </div>

        <aside class="lg:col-span-4 flex flex-col gap-5">
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-outline-variant">
                    <h2 class="font-headline text-headline-sm text-on-surface">Riwayat Approval</h2>
                </div>
                {{-- Fase 5: isi dari tabel approvals. --}}
                <p class="font-body text-body-sm text-muted">Belum ada riwayat approval. Transfer dikirim langsung tanpa approval.</p>
            </section>

            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col gap-4">
                <div class="pb-3 border-b border-outline-variant">
                    <h2 class="font-headline text-headline-sm text-on-surface">Aktivitas</h2>
                </div>
                <ul class="flex flex-col gap-3.5">
                    @forelse ($activities as $activity)
                        <li class="flex items-start gap-2.5">
                            <span class="w-2 h-2 rounded-full {{ $tones[$activity->properties['tone'] ?? 'muted'] ?? 'bg-muted' }} mt-1.5 shrink-0" aria-hidden="true"></span>
                            <div class="flex flex-col gap-0.5 min-w-0">
                                <p class="font-body text-body-sm text-on-surface">{{ $activity->causer?->name ?? 'Sistem' }} {{ $activity->description }}</p>
                                <span class="font-body text-body-sm text-muted tabular-nums">{{ $stamp($activity->created_at) }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="font-body text-body-sm text-muted">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>

    @if ($editable)
        <footer class="sticky bottom-0 z-10 bg-surface rounded border border-outline-variant shadow-subtle px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-5">
                <div class="flex flex-col">
                    <span class="font-label text-label-sm text-muted uppercase tracking-wider">Total Item</span>
                    <span class="font-headline text-headline-md text-on-surface tabular-nums"><span data-item-count>{{ count($rows) }}</span> produk</span>
                </div>
                <div data-over-wrap class="hidden h-8 w-px bg-outline-variant" aria-hidden="true"></div>
                <div data-over-chip class="hidden items-center gap-2 px-3 py-1.5 rounded bg-status-rejected-bg text-status-rejected">
                    <span class="material-symbols-outlined icon-16 shrink-0" aria-hidden="true">error</span>
                    <span class="font-label text-label-md"><span data-over-count>0</span> baris melebihi stok tersedia</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" name="action" value="draft" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">save</span>
                    <span class="font-label text-label-md">Simpan Draft</span>
                </button>
                @if ($canSend)
                    <button type="submit" name="action" value="send" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">local_shipping</span>
                        <span class="font-label text-label-md">Simpan &amp; Kirim</span>
                    </button>
                @endif
            </div>
        </footer>
        </form>
    @endif

    @if ($canSend && ! $editable)
        <form id="send-form" method="POST" action="{{ route('transfers.send', $transfer) }}" class="hidden">@csrf</form>
    @endif
    @if ($canCancel)
        <form id="cancel-form" method="POST" action="{{ route('transfers.cancel', $transfer) }}" data-confirm="Batalkan transfer {{ $transfer->number }}?" class="hidden">@csrf</form>
    @endif
@endsection

@push('scripts')
    @if ($editable)
        @include('stock-adjustments._script')
    @endif
    @if ($canReceive)
        <script>
            // Selisih live saat input qty diterima (baris berselisih diberi warna seperti desain).
            document.querySelectorAll('[data-receive-row]').forEach((tr) => {
                const input = tr.querySelector('[data-received]');
                const sent = parseFloat(tr.querySelector('[data-sent]').dataset.sent);
                const cell = tr.querySelector('[data-diff-cell]');
                const note = tr.querySelector('[data-diff-note]');
                const update = () => {
                    const diff = Math.round(((parseFloat(input.value) || 0) - sent) * 10000) / 10000;
                    const text = (diff > 0 ? '+' : '') + diff.toLocaleString('id-ID');
                    cell.innerHTML = diff === 0
                        ? '<span class="font-body text-body-sm text-muted tabular-nums">0</span>'
                        : `<span class="inline-flex items-center px-2 py-0.5 rounded-full ${diff < 0 ? 'bg-status-rejected-bg text-status-rejected' : 'bg-status-pending-bg text-status-pending'}"><span class="font-label text-label-sm tabular-nums">${text}</span></span>`;
                    ['bg-status-rejected-bg/15', 'hover:bg-status-rejected-bg/25'].forEach((c) => tr.classList.toggle(c, diff !== 0));
                    tr.classList.toggle('hover:bg-surface-container-low', diff === 0);
                    note.required = diff !== 0;
                };
                input.addEventListener('input', update);
                update();
            });
        </script>
    @endif
@endpush
