@extends('layouts.app', ['title' => 'Penerimaan Barang '.$po->number])

{{-- Desain: public/html/inventra_penerimaan_barang.html. Simpan = langsung posting stok. --}}

@section('content')
    @php
        $readonly = 'w-full px-3 py-2 rounded border border-outline-variant bg-surface-container-low cursor-default focus-visible:ring-2 focus-visible:ring-primary';
        $open = $po->items->filter(fn ($i) => (float) $i->remaining() > 0);
        $done = $po->items->diff($open);
        // Baris: dari old() (termasuk split) atau satu baris per item tersisa dengan qty = sisa.
        $lines = collect(old('lines') ?? $open->values()->map(fn ($i) => ['purchase_order_item_id' => $i->id, 'qty' => (float) $i->remaining()])->all());
        $byItem = $lines->groupBy('purchase_order_item_id', preserveKeys: true);
        $lastReceipt = fn ($item) => $po->receipts->last(fn ($r) => $r->items->contains('purchase_order_item_id', $item->id))?->number;
    @endphp

    <form id="gr-form" method="POST" action="{{ route('goods-receipts.store') }}" enctype="multipart/form-data" class="contents">
        @csrf
        <input type="hidden" name="purchase_order_id" value="{{ $po->id }}">

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-1">
                <x-breadcrumb :items="['Pembelian' => null, 'Penerimaan Barang' => route('goods-receipts.index'), $po->number => null]" />
                <div class="flex flex-wrap items-center gap-3">
                    <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Penerimaan Barang</h1>
                    <a href="{{ $po->url() }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary-container hover:underline">
                        <span class="font-mono text-mono-sm">{{ $po->number }}</span>
                    </a>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-status-progress-bg text-status-progress">
                <span class="font-label text-label-sm">{{ $po->receipts->isEmpty() ? 'Penerimaan Pertama' : 'Penerimaan Parsial' }}</span>
            </span>
        </div>

        @include('orders._alert')

        <section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="gr-number" class="font-label text-label-md text-on-surface-variant">No. GR</label>
                    <input id="gr-number" type="text" value="Otomatis saat diposting" readonly class="{{ $readonly }} font-mono text-mono-sm text-on-surface">
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="gr-po-ref" class="font-label text-label-md text-on-surface-variant">Referensi PO</label>
                    <input id="gr-po-ref" type="text" value="{{ $po->number }}" readonly class="{{ $readonly }} font-mono text-mono-sm text-primary">
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="gr-supplier" class="font-label text-label-md text-on-surface-variant">Supplier</label>
                    <input id="gr-supplier" type="text" value="{{ $po->supplier->name }}" readonly class="{{ $readonly }} text-body-sm text-on-surface">
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="gr-gudang" class="font-label text-label-md text-on-surface-variant">Gudang Penerima</label>
                    <input id="gr-gudang" type="text" value="{{ $po->warehouse->name }}" readonly class="{{ $readonly }} text-body-sm text-on-surface">
                </div>
                <div class="md:col-span-3 flex flex-col gap-1">
                    <label for="gr-date" class="font-label text-label-md text-on-surface-variant">Tanggal Terima</label>
                    <input id="gr-date" name="received_at" type="date" required max="{{ today()->toDateString() }}" value="{{ old('received_at', today()->toDateString()) }}" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="received_at" />
                </div>
                <div class="md:col-span-4 flex flex-col gap-1">
                    <label for="gr-sj" class="font-label text-label-md text-on-surface-variant">No. Surat Jalan Supplier</label>
                    <input id="gr-sj" name="supplier_delivery_no" type="text" maxlength="60" value="{{ old('supplier_delivery_no') }}" placeholder="Masukkan nomor surat jalan..." class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
                <div class="md:col-span-5 flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface-variant">Foto Surat Jalan / Dokumen</span>
                    <div class="flex items-center justify-between gap-2 px-3 py-1.5 rounded border border-dashed border-outline bg-surface-container-low">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="material-symbols-outlined icon-18 text-primary shrink-0" aria-hidden="true">description</span>
                            <span id="photo-name" class="font-body text-body-sm text-on-surface truncate">Belum ada foto</span>
                        </div>
                        <label class="px-2.5 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change shrink-0 cursor-pointer">
                            <span class="font-label text-label-sm">Pilih Foto</span>
                            <input type="file" name="photo" accept="image/*" class="sr-only" onchange="document.getElementById('photo-name').textContent = this.files[0]?.name ?? 'Belum ada foto'">
                        </label>
                    </div>
                    <x-error name="photo" />
                </div>
            </div>
        </section>

        <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
            <div class="px-5 py-3.5 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <h2 class="font-headline text-headline-sm text-on-surface">Item Diterima</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant">
                        <span class="font-label text-label-sm tabular-nums">{{ $open->count() }} SKU tersisa</span>
                    </span>
                </div>
                <span id="required-warning" hidden class="font-body text-body-sm text-status-rejected flex items-center gap-1">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">error_outline</span>
                    Lengkapi Batch No. dan Tanggal Expired pada item bertanda merah sebelum posting.
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant bg-surface-container-low">
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Produk</th>
                            @foreach (['Dipesan' => 'text-right leading-tight', 'Sudah Terima' => 'text-right leading-tight', 'Sisa' => 'text-right', 'Terima Skrg' => 'text-right leading-tight', 'Batch No.' => '', 'Tgl Expired' => '', 'Lokasi Rak' => '', 'Batch' => 'text-right'] as $th => $class)
                                <th class="px-1.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider {{ $class }}">{{ $th }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="gr-lines" class="divide-y divide-outline-variant">
                        @foreach ($open as $item)
                            @foreach ($byItem[$item->id] ?? collect([-$item->id => ['qty' => '']]) as $k => $line)
                                @include('goods-receipts._line', ['split' => ! $loop->first])
                            @endforeach
                        @endforeach
                        @foreach ($done as $item)
                            <tr class="align-top bg-surface-container-low/40">
                                <td class="px-2 py-3">
                                    <span class="font-label text-label-md text-on-surface-variant block">{{ $item->product->name }}</span>
                                    <span class="font-mono text-mono-sm text-muted block">{{ $item->product->sku }} · {{ $item->unit->code }}</span>
                                </td>
                                <td class="px-1.5 py-3 text-right font-body text-body-sm text-muted tabular-nums pt-3.5">{{ qty($item->qty) }}</td>
                                <td class="px-1.5 py-3 text-right font-label text-label-md text-status-approved tabular-nums pt-3.5">{{ qty($item->qty_received) }}</td>
                                <td class="px-1.5 py-3 text-right font-body text-body-sm text-muted tabular-nums pt-3.5">0</td>
                                <td class="px-1.5 py-3 text-right font-body text-body-sm text-muted tabular-nums pt-3.5">0</td>
                                <td class="px-1.5 py-3 font-body text-body-sm text-muted pt-3.5" colspan="4">Sudah diterima lengkap{{ ($n = $lastReceipt($item)) ? ' pada '.$n : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($locations->isNotEmpty())
                <datalist id="location-options">
                    @foreach ($locations as $code)
                        <option value="{{ $code }}"></option>
                    @endforeach
                </datalist>
            @endif
        </section>

        <footer class="bg-surface rounded border border-outline-variant px-5 py-3.5 shadow-subtle flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <span class="font-body text-body-sm text-on-surface-variant tabular-nums">Total diterima sekarang: <strong id="gr-total" class="font-label text-label-md text-on-surface">0 unit</strong> (<span id="gr-sku">0</span> SKU)</span>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ $po->url() }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="font-label text-label-md">Batal</span>
                </a>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">check_circle</span>
                    <span class="font-label text-label-md">Simpan &amp; Posting Stok</span>
                </button>
            </div>
        </footer>
    </form>

    {{-- Template baris split per item (index __k__). --}}
    @foreach ($open as $item)
        <template id="split-{{ $item->id }}">
            @include('goods-receipts._line', ['k' => '__k__', 'line' => [], 'split' => true])
        </template>
    @endforeach
@endsection

@push('scripts')
    <script>
        (function () {
            const body = document.getElementById('gr-lines');
            const form = document.getElementById('gr-form');
            let counter = 1000;

            // Batch/expired wajib bila qty > 0; total per item tidak boleh melebihi sisa.
            function validate() {
                let total = 0;
                let invalid = false;
                const items = new Set();
                body.querySelectorAll('[data-line]').forEach((row) => {
                    const qty = parseFloat(row.querySelector('[data-qty]').value) || 0;
                    total += qty;
                    if (qty > 0) items.add(row.dataset.item);
                    row.querySelectorAll('[data-required]').forEach((input) => {
                        const bad = qty > 0 && !input.value.trim();
                        invalid ||= bad;
                        input.required = qty > 0;
                        input.toggleAttribute('aria-invalid', bad);
                        ['border-status-rejected', 'focus:border-status-rejected', 'focus:ring-status-rejected'].forEach((c) => input.classList.toggle(c, bad));
                        ['border-outline', 'focus:border-primary', 'focus:ring-primary'].forEach((c) => input.classList.toggle(c, !bad));
                        input.parentElement.querySelector('[data-required-hint]').hidden = !bad;
                    });
                });
                document.querySelectorAll('[data-remaining]').forEach((cell) => {
                    const rows = body.querySelectorAll(`[data-line][data-item="${cell.closest('[data-line]').dataset.item}"] [data-qty]`);
                    const sum = [...rows].reduce((s, i) => s + (parseFloat(i.value) || 0), 0);
                    rows.forEach((i) => i.setCustomValidity(sum > parseFloat(cell.dataset.remaining) + 1e-9 ? 'Total qty melebihi sisa PO.' : ''));
                });
                document.getElementById('required-warning').hidden = !invalid;
                document.getElementById('gr-total').textContent = total.toLocaleString('id-ID') + ' unit';
                document.getElementById('gr-sku').textContent = items.size;
            }

            body.addEventListener('input', validate);
            body.addEventListener('click', function (e) {
                const add = e.target.closest('[data-add-split]');
                if (add) {
                    const row = add.closest('[data-line]');
                    let last = row;
                    while (last.nextElementSibling?.dataset.item === row.dataset.item) last = last.nextElementSibling;
                    last.insertAdjacentHTML('afterend', document.getElementById('split-' + row.dataset.item).innerHTML.replaceAll('__k__', counter++));
                }
                e.target.closest('[data-remove-split]')?.closest('[data-line]').remove();
                validate();
            });
            validate();
        })();
    </script>
@endpush
