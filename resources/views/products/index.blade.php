@extends('layouts.app', ['title' => 'Produk', 'mainClass' => 'flex-1 p-6 flex flex-col gap-4'])

{{-- Desain: public/html/inventra_master_produk.html --}}
@section('content')
    <x-page-header title="Produk" :breadcrumbs="['Master Data' => null, 'Produk' => null]">
        <div class="flex flex-wrap items-center gap-2">
            @can('produk.create')
                <form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data">
                    @csrf
                    <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded bg-surface text-on-surface border border-outline hover:bg-surface-container-low transition-colors duration-state-change cursor-pointer" title="Kolom: sku, nama, kategori, satuan, barcode, stok_min, stok_max, harga_pokok, harga_jual, lacak_batch, lacak_expired">
                        <input type="file" name="file" accept=".xlsx,.xls,.csv" class="sr-only" data-autosubmit>
                        <span class="material-symbols-outlined ms-16 text-on-surface-variant" aria-hidden="true">upload_file</span>
                        <span class="font-label text-label-md">Import Excel</span>
                    </label>
                </form>
            @endcan
            @can('produk.export')
                <a href="{{ route('products.export', request()->query()) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded bg-surface text-on-surface border border-outline hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined ms-16 text-on-surface-variant" aria-hidden="true">download</span>
                    <span class="font-label text-label-md">Export</span>
                </a>
            @endcan
            @can('produk.create')
                <a href="{{ route('products.create') }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 transition-colors duration-state-change">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">add</span>
                    <span class="font-label text-label-lg">Tambah Produk</span>
                </a>
            @endcan
        </div>
    </x-page-header>

    @if ($errors->has('file'))
        <div role="alert" class="flex items-center gap-2 px-4 py-3 rounded border border-status-rejected/30 bg-status-rejected-bg text-status-rejected text-body-sm">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">error</span>{{ $errors->first('file') }}
        </div>
    @endif

    <form method="GET" action="{{ route('products.index') }}" aria-label="Filter dan pencarian produk" class="bg-surface rounded border border-outline-variant shadow-subtle p-3 flex flex-wrap items-center gap-2.5">
        <label class="relative flex items-center flex-1 min-w-56">
            <span class="font-label text-label-md sr-only">Cari nama, SKU, atau barcode</span>
            <span aria-hidden="true" class="material-symbols-outlined ms-18 text-muted absolute left-3 pointer-events-none">search</span>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama produk, SKU, atau scan barcode..." class="w-full pl-9 pr-9 py-1.5 rounded border border-outline bg-surface-container-low text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
            <span aria-hidden="true" class="material-symbols-outlined ms-18 text-on-surface-variant absolute right-3 pointer-events-none">barcode_scanner</span>
        </label>

        <select name="category_id" data-autosubmit aria-label="Filter Kategori" class="px-3 py-1.5 pr-8 rounded border border-outline bg-surface font-label text-label-md text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>

        <select name="status" data-autosubmit aria-label="Filter Status" class="px-3 py-1.5 pr-8 rounded border border-outline bg-surface font-label text-label-md text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>

        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low cursor-pointer select-none">
            <input type="checkbox" name="track_batch" value="1" data-autosubmit @checked(request()->boolean('track_batch')) class="w-4 h-4 rounded-sm border-outline text-primary focus:ring-primary">
            <span class="font-label text-label-md text-on-surface">Lacak Batch</span>
        </label>

        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low cursor-pointer select-none">
            <input type="checkbox" name="track_expiry" value="1" data-autosubmit @checked(request()->boolean('track_expiry')) class="w-4 h-4 rounded-sm border-outline text-primary focus:ring-primary">
            <span class="font-label text-label-md text-on-surface">Lacak Expired</span>
        </label>
    </form>

    <div id="bulk-bar" class="hidden bg-primary-container border border-primary/20 rounded px-4 py-2.5 flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined ms-18 text-primary" aria-hidden="true">check_box</span>
            <span id="bulk-count" class="font-label text-label-md text-on-primary-container tabular-nums">0 produk dipilih</span>
        </div>
        <form id="print-labels-form" method="GET" action="{{ route('labels.index') }}">
            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-primary text-on-primary shadow-subtle">
                <span class="material-symbols-outlined ms-16" aria-hidden="true">qr_code_2</span>
                <span class="font-label text-label-md">Cetak Label Terpilih</span>
            </button>
        </form>
    </div>

    <section aria-label="Daftar produk" class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-3 py-2.5 w-10">
                            <input id="select-all" type="checkbox" aria-label="Pilih semua produk" class="w-4 h-4 rounded-sm border-outline text-primary focus:ring-primary">
                        </th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Produk</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">SKU</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Kategori</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Satuan</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Barcode</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Stok</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Min</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Pelacakan</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Status</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($products as $product)
                        @php
                            // Total on hand di gudang konteks header (ProductController::index withSum).
                            $stock = (float) ($product->stock_balances_sum_qty_on_hand ?? 0);
                            $low = $product->is_active && (float) $product->min_stock > 0 && $stock < (float) $product->min_stock;
                            $dim = ! $product->is_active;
                        @endphp
                        <tr class="hover:bg-surface-container-low">
                            <td class="px-3 py-2">
                                <input type="checkbox" name="products[]" form="print-labels-form" value="{{ $product->id }}" aria-label="Pilih {{ $product->name }}" class="row-check w-4 h-4 rounded-sm border-outline text-primary focus:ring-primary">
                            </td>
                            <td class="px-2.5 py-2">
                                <div class="flex items-center gap-2.5">
                                    @if ($product->image_path)
                                        <img src="{{ Storage::disk('public')->url($product->image_path) }}" alt="" class="w-8 h-8 rounded border border-outline-variant object-cover shrink-0">
                                    @else
                                        <div class="w-8 h-8 rounded bg-surface-container border border-outline-variant flex items-center justify-center {{ $dim ? 'text-muted' : 'text-on-surface-variant' }} shrink-0">
                                            <span class="material-symbols-outlined ms-16" aria-hidden="true">package_2</span>
                                        </div>
                                    @endif
                                    <span class="font-label text-label-md {{ $dim ? 'text-on-surface-variant' : 'text-on-surface' }}">{{ $product->name }}</span>
                                </div>
                            </td>
                            <td class="px-2.5 py-2 font-mono text-mono-sm {{ $dim ? 'text-muted' : 'text-primary' }} whitespace-nowrap">{{ $product->sku }}</td>
                            <td class="px-2.5 py-2 font-body text-body-sm text-on-surface-variant">{{ $product->category->name }}</td>
                            <td class="px-2.5 py-2 font-body text-body-sm text-on-surface-variant">{{ $product->baseUnit->code }}</td>
                            <td class="px-2.5 py-2 font-mono text-mono-sm {{ $dim ? 'text-muted' : 'text-on-surface-variant' }} tabular-nums">{{ $product->barcodes->first()?->barcode ?? '—' }}</td>
                            <td class="px-2.5 py-2 font-label text-label-md {{ $low ? 'text-status-rejected' : ($dim ? 'text-on-surface-variant' : 'text-on-surface') }} text-right tabular-nums">{{ qty($stock) }}</td>
                            <td class="px-2.5 py-2 font-body text-body-sm {{ $low ? 'text-status-rejected' : 'text-on-surface-variant' }} text-right tabular-nums">{{ qty($product->min_stock) }}</td>
                            <td class="px-2.5 py-2">
                                @if ($product->track_batch || $product->track_expiry)
                                    <div class="inline-flex items-center gap-1">
                                        @if ($product->track_batch)
                                            <span title="Lacak Batch" class="inline-flex items-center justify-center w-6 h-6 rounded bg-primary-container text-primary">
                                                <span class="material-symbols-outlined ms-14" aria-hidden="true">layers</span>
                                            </span>
                                        @endif
                                        @if ($product->track_expiry)
                                            <span title="Lacak Expired" class="inline-flex items-center justify-center w-6 h-6 rounded bg-status-pending-bg text-status-pending">
                                                <span class="material-symbols-outlined ms-14" aria-hidden="true">event_busy</span>
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="font-body text-body-sm text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-2.5 py-2"><x-status-badge :active="$product->is_active" /></td>
                            <td class="px-3 py-2 text-right relative" data-dropdown>
                                <button type="button" aria-label="Menu aksi {{ $product->name }}" class="dropdown-trigger p-1 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface">
                                    <span class="material-symbols-outlined ms-18" aria-hidden="true">more_vert</span>
                                </button>
                                <div class="dropdown-menu hidden right-3 absolute mt-1 w-44 rounded bg-surface border border-outline-variant shadow-dropdown py-1 z-30 text-left">
                                    @can('produk.update')
                                        <a href="{{ route('products.edit', $product) }}" class="flex items-center gap-2 px-3 py-1.5 text-body-sm text-on-surface hover:bg-surface-container-low"><span class="material-symbols-outlined ms-16 text-on-surface-variant" aria-hidden="true">edit</span><span>Edit</span></a>
                                    @endcan
                                    @if (Route::has('stock-cards.index'))
                                        <a href="{{ route('stock-cards.index', ['product_id' => $product->id]) }}" class="flex items-center gap-2 px-3 py-1.5 text-body-sm text-on-surface hover:bg-surface-container-low"><span class="material-symbols-outlined ms-16 text-on-surface-variant" aria-hidden="true">list_alt</span><span>Lihat Kartu Stok</span></a>
                                    @else
                                        <span title="Segera hadir" class="flex items-center gap-2 px-3 py-1.5 text-body-sm text-outline cursor-not-allowed"><span class="material-symbols-outlined ms-16" aria-hidden="true">list_alt</span><span>Lihat Kartu Stok</span></span>
                                    @endif
                                    @if (Route::has('labels.index'))
                                        <a href="{{ route('labels.index', ['products' => [$product->id]]) }}" class="flex items-center gap-2 px-3 py-1.5 text-body-sm text-on-surface hover:bg-surface-container-low"><span class="material-symbols-outlined ms-16 text-on-surface-variant" aria-hidden="true">qr_code_2</span><span>Cetak Barcode</span></a>
                                    @else
                                        <span title="Segera hadir" class="flex items-center gap-2 px-3 py-1.5 text-body-sm text-outline cursor-not-allowed"><span class="material-symbols-outlined ms-16" aria-hidden="true">qr_code_2</span><span>Cetak Barcode</span></span>
                                    @endif
                                    @can('produk.update')
                                        <form method="POST" action="{{ route('products.toggle', $product) }}" data-confirm="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }} produk {{ $product->name }}?">
                                            @csrf @method('PATCH')
                                            @if ($product->is_active)
                                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-body-sm text-status-rejected hover:bg-status-rejected-bg"><span class="material-symbols-outlined ms-16" aria-hidden="true">block</span><span>Nonaktifkan</span></button>
                                            @else
                                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-body-sm text-status-approved hover:bg-status-approved-bg"><span class="material-symbols-outlined ms-16" aria-hidden="true">check_circle</span><span>Aktifkan</span></button>
                                            @endif
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="11">Belum ada produk.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$products" label="produk" />
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var selectAll = document.getElementById('select-all');
        var checks = document.querySelectorAll('.row-check');
        var bulkBar = document.getElementById('bulk-bar');
        var bulkCount = document.getElementById('bulk-count');

        function updateBulk() {
            var count = 0;
            checks.forEach(function (c) {
                if (c.checked) count++;
                c.closest('tr').classList.toggle('bg-primary-container/30', c.checked);
            });
            bulkCount.textContent = count + ' produk dipilih';
            bulkBar.classList.toggle('hidden', count === 0);
            bulkBar.classList.toggle('flex', count > 0);
        }

        selectAll.addEventListener('change', function () {
            checks.forEach(function (c) { c.checked = selectAll.checked; });
            updateBulk();
        });
        checks.forEach(function (c) { c.addEventListener('change', updateBulk); });
    })();
</script>
@endpush
