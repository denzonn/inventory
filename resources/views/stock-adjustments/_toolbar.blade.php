{{-- Toolbar tabel item: judul + jumlah item + scan/cari produk. Vars: $title, $prefix --}}
<div class="px-5 py-3.5 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2">
        <h2 class="font-headline text-headline-sm text-on-surface">{{ $title }}</h2>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant">
            <span class="font-label text-label-sm tabular-nums"><span data-item-count>{{ count($rows) }}</span> item</span>
        </span>
    </div>

    @if ($editable)
        <div class="flex items-center gap-2.5 flex-1 justify-end min-w-0">
            <label class="relative flex items-center w-80 max-w-full">
                <span class="sr-only font-label text-label-md">Scan atau cari produk</span>
                <span aria-hidden="true" class="material-symbols-outlined icon-18 text-primary absolute left-3 pointer-events-none">barcode_scanner</span>
                <input id="{{ $prefix }}-scan-input" type="search" data-scan list="product-options" autocomplete="off" placeholder="Scan / cari produk (SKU, nama, barcode)..." class="w-full pl-9 pr-3 py-1.5 rounded border border-outline bg-surface-container-low font-body text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
                <datalist id="product-options"></datalist>
            </label>
            <button type="button" data-add-row class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change shrink-0">
                <span class="material-symbols-outlined icon-16 text-primary" aria-hidden="true">add</span>
                <span class="font-label text-label-md">Tambah Baris</span>
            </button>
        </div>
    @endif
</div>
<p data-scan-error role="alert" class="hidden px-5 py-2 border-b border-outline-variant bg-status-rejected-bg font-body text-body-sm text-status-rejected"></p>
