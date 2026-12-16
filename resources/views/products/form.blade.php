@extends('layouts.app', ['title' => $product->exists ? 'Edit Produk' : 'Tambah Produk', 'mainClass' => 'flex-1 flex flex-col justify-between'])

{{-- Desain: public/html/inventra_tambah_produk.html --}}
@section('content')
    @php
        $isEdit = $product->exists;
        $baseUnitId = (int) old('base_unit_id', $product->base_unit_id ?? $units->firstWhere('code', 'PCS')?->id);
        $baseCode = $units->firstWhere('id', $baseUnitId)?->code ?? 'PCS';
        $unitRows = old('units', $product->units->map(fn ($u) => ['unit_id' => $u->unit_id, 'conversion' => (float) $u->conversion])->all());
        $barcodeRows = old('barcodes', $product->barcodes->map(fn ($b) => ['unit_id' => $b->unit_id, 'type' => $b->type->value, 'barcode' => $b->barcode])->all());
        $supplierRows = old('suppliers', $product->suppliers->map(fn ($s) => ['supplier_id' => $s->id, 'last_price' => $s->pivot->last_price !== null ? rupiah($s->pivot->last_price, false) : null])->all());
        $input = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary';
        $money = fn ($v) => $v === null || $v === '' ? '' : (is_numeric($v) ? rupiah($v, false) : $v);
    @endphp

    <div class="p-6 flex flex-col gap-5 max-w-5xl w-full mx-auto">
        <x-page-header class="items-center" :title="$isEdit ? 'Edit Produk' : 'Tambah Produk'"
                       :breadcrumbs="['Master Data' => null, 'Produk' => route('products.index'), ($isEdit ? 'Edit Produk' : 'Tambah Produk') => null]"
                       description="Lengkapi informasi produk, konversi satuan, barcode, pelacakan batch/expired, harga, dan pemasok." />

        @if ($errors->any())
            <div role="alert" class="flex items-center gap-2 px-4 py-3 rounded border border-status-rejected/30 bg-status-rejected-bg text-status-rejected text-body-sm">
                <span class="material-symbols-outlined ms-18" aria-hidden="true">error</span>Periksa kembali isian yang ditandai.
            </div>
        @endif

        <form id="tambah-produk-form" method="POST" action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            {{-- Card 1: Informasi Umum --}}
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-5" aria-labelledby="sec-umum">
                <div class="flex items-center justify-between gap-3 border-b border-outline-variant pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined ms-18" aria-hidden="true">info</span>
                        </div>
                        <div class="flex flex-col">
                            <h2 id="sec-umum" class="font-headline text-headline-sm text-on-surface">Informasi Umum</h2>
                            <span class="font-body text-body-sm text-muted">Identitas dasar produk dan klasifikasi kategori</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <div class="lg:col-span-4 flex flex-col gap-2">
                        <span class="font-label text-label-md text-on-surface">Foto Produk</span>
                        <label class="group cursor-pointer border-2 border-dashed border-outline rounded bg-surface-container-low hover:bg-surface-container hover:border-primary transition-colors duration-state-change p-6 flex flex-col items-center justify-center gap-3 text-center min-h-48">
                            <input type="file" name="image" accept="image/png,image/jpeg" class="sr-only" id="product-image-input">
                            <img id="product-image-preview" src="{{ $product->image_path ? Storage::disk('public')->url($product->image_path) : '' }}" alt="Foto produk" @class(['max-h-32 rounded object-contain', 'hidden' => ! $product->image_path])>
                            <div id="product-image-placeholder" @class(['w-14 h-14 rounded-full bg-primary-container text-primary flex items-center justify-center', 'hidden' => $product->image_path])>
                                <span class="material-symbols-outlined ms-24" aria-hidden="true">add_photo_alternate</span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="font-label text-label-lg text-primary">{{ $product->image_path ? 'Ganti Foto Produk' : 'Unggah Foto Produk' }}</span>
                                <span class="font-body text-body-sm text-muted">Seret gambar ke sini atau klik untuk memilih</span>
                            </div>
                            <span class="font-label text-label-sm text-muted px-2.5 py-1 rounded-full bg-surface border border-outline-variant">PNG, JPG • Maks. 2 MB</span>
                        </label>
                        <x-error name="image" />
                    </div>

                    <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="sku-input" class="font-label text-label-md text-on-surface">SKU <span class="text-badge-danger">*</span></label>
                            <div class="flex items-stretch gap-2">
                                <input id="sku-input" name="sku" type="text" value="{{ old('sku', $product->sku) }}" placeholder="Kosongkan untuk generate otomatis" class="flex-1 min-w-0 px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                                <button type="button" id="generate-sku-btn" data-url="{{ route('products.sku') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded bg-secondary-container text-on-secondary-container border border-outline-variant hover:bg-surface-container transition-colors duration-state-change shrink-0">
                                    <span class="material-symbols-outlined ms-16" aria-hidden="true">auto_awesome</span>
                                    <span class="font-label text-label-md">Generate</span>
                                </button>
                            </div>
                            <x-error name="sku" />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="kategori-select" class="font-label text-label-md text-on-surface">Kategori <span class="text-badge-danger">*</span></label>
                            <select id="kategori-select" name="category_id" required class="{{ $input }}">
                                <option value="">Pilih kategori...</option>
                                @foreach ($categoryPaths as $id => $path)
                                    <option value="{{ $id }}" @selected(old('category_id', $product->category_id) == $id)>{{ $path }}</option>
                                @endforeach
                            </select>
                            <x-error name="category_id" />
                        </div>

                        <div class="md:col-span-2 flex flex-col gap-1.5">
                            <label for="nama-produk-input" class="font-label text-label-md text-on-surface">Nama Produk <span class="text-badge-danger">*</span></label>
                            <input id="nama-produk-input" name="name" type="text" required value="{{ old('name', $product->name) }}" placeholder="Masukkan nama lengkap produk" class="{{ $input }}">
                            <x-error name="name" />
                        </div>

                        <div class="md:col-span-2 flex flex-col gap-1.5">
                            <label for="merek-input" class="font-label text-label-md text-on-surface">Merek</label>
                            <input id="merek-input" name="brand" type="text" value="{{ old('brand', $product->brand) }}" placeholder="Contoh: PaperOne, Epson, Samsung" class="{{ $input }}">
                            <x-error name="brand" />
                        </div>

                        <div class="md:col-span-2 flex flex-col gap-1.5">
                            <label for="deskripsi-input" class="font-label text-label-md text-on-surface">Deskripsi</label>
                            <textarea id="deskripsi-input" name="description" rows="3" placeholder="Tambahkan spesifikasi teknis, dimensi, atau catatan penyimpanan..." class="{{ $input }}">{{ old('description', $product->description) }}</textarea>
                            <x-error name="description" />
                        </div>
                    </div>
                </div>
            </section>

            {{-- Card 2: Satuan & Konversi --}}
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-4" aria-labelledby="sec-satuan">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined ms-18" aria-hidden="true">straighten</span>
                        </div>
                        <div class="flex flex-col">
                            <h2 id="sec-satuan" class="font-headline text-headline-sm text-on-surface">Satuan &amp; Konversi</h2>
                            <span class="font-body text-body-sm text-muted">Tentukan satuan terkecil (dasar) dan satuan bertingkat untuk pembelian atau penjualan</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end bg-surface-container-low p-4 rounded border border-outline-variant">
                    <div class="flex flex-col gap-1.5">
                        <label for="satuan-dasar-select" class="font-label text-label-md text-on-surface">Satuan Dasar <span class="text-badge-danger">*</span></label>
                        <select id="satuan-dasar-select" name="base_unit_id" required class="w-full px-3 py-2 rounded border border-outline bg-surface font-label text-label-md text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" data-code="{{ $unit->code }}" @selected($baseUnitId === $unit->id)>{{ $unit->code }} ({{ $unit->name }})</option>
                            @endforeach
                        </select>
                        <x-error name="base_unit_id" />
                    </div>
                    <div class="md:col-span-2 flex items-center gap-2.5 py-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-primary-container text-on-primary-container shrink-0 whitespace-nowrap">
                            <span class="material-symbols-outlined ms-14" aria-hidden="true">verified</span>
                            <span class="font-label text-label-sm">Satuan Acuan Stok</span>
                        </span>
                        <span class="font-body text-body-sm text-on-surface-variant">Semua perhitungan stok gudang dan nilai persediaan mengacu pada satuan dasar ini.</span>
                    </div>
                </div>

                <div class="flex flex-col gap-2.5" id="unit-rows">
                    <div class="hidden md:grid md:grid-cols-12 gap-3 px-1">
                        <span class="md:col-span-5 font-label text-label-sm text-muted uppercase tracking-wider">Satuan Turunan</span>
                        <span class="md:col-span-6 font-label text-label-sm text-muted uppercase tracking-wider">Nilai Konversi</span>
                        <span class="md:col-span-1 font-label text-label-sm text-muted uppercase tracking-wider text-right">Aksi</span>
                    </div>
                    @foreach ($unitRows as $i => $row)
                        @include('products._unit-row', ['i' => $i, 'row' => $row])
                    @endforeach
                </div>

                <div>
                    <button type="button" id="add-unit-btn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                        <span class="material-symbols-outlined ms-16" aria-hidden="true">add</span>
                        <span class="font-label text-label-md">Tambah Satuan</span>
                    </button>
                </div>
            </section>

            {{-- Card 3: Barcode --}}
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-4" aria-labelledby="sec-barcode">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined ms-18" aria-hidden="true">barcode</span>
                        </div>
                        <div class="flex flex-col">
                            <h2 id="sec-barcode" class="font-headline text-headline-sm text-on-surface">Barcode</h2>
                            <span class="font-body text-body-sm text-muted">Tetapkan kode barcode untuk setiap satuan produk guna mempercepat pemindaian</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-3" id="barcode-rows" data-url="{{ route('products.barcode') }}">
                    @foreach ($barcodeRows as $i => $row)
                        @include('products._barcode-row', ['i' => $i, 'row' => $row])
                    @endforeach
                </div>

                <div>
                    <button type="button" id="add-barcode-btn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                        <span class="material-symbols-outlined ms-16" aria-hidden="true">add</span>
                        <span class="font-label text-label-md">Tambah Barcode</span>
                    </button>
                </div>
            </section>

            {{-- Card 4: Pelacakan --}}
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-4" aria-labelledby="sec-pelacakan">
                <div class="flex items-center gap-2.5 border-b border-outline-variant pb-3">
                    <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined ms-18" aria-hidden="true">qr_code_scanner</span>
                    </div>
                    <div class="flex flex-col">
                        <h2 id="sec-pelacakan" class="font-headline text-headline-sm text-on-surface">Pelacakan</h2>
                        <span class="font-body text-body-sm text-muted">Pengaturan pelacakan nomor lot/batch dan tanggal kedaluwarsa</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex items-center justify-between gap-4 p-4 rounded border border-outline-variant bg-surface-container-low">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-label text-label-lg text-on-surface">Lacak Nomor Batch</span>
                            <span class="font-body text-body-sm text-on-surface-variant">Wajibkan input nomor batch/lot saat penerimaan &amp; mutasi stok</span>
                        </div>
                        <x-switch name="track_batch" :checked="$product->track_batch" label="Lacak nomor batch" />
                    </div>
                    <div class="flex items-center justify-between gap-4 p-4 rounded border border-outline-variant bg-surface-container-low">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-label text-label-lg text-on-surface">Lacak Tanggal Expired</span>
                            <span class="font-body text-body-sm text-on-surface-variant">Aktifkan pemantauan kedaluwarsa dan peringatan stok</span>
                        </div>
                        <x-switch name="track_expiry" :checked="$product->track_expiry" label="Lacak tanggal expired" />
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3.5 rounded bg-secondary-container border border-outline-variant">
                    <span class="material-symbols-outlined ms-18 text-on-secondary-container shrink-0 mt-0.5" aria-hidden="true">info</span>
                    <div class="flex flex-col gap-0.5">
                        <span class="font-label text-label-md text-on-secondary-container">Metode Pengeluaran FEFO (First Expired, First Out)</span>
                        <p class="font-body text-body-sm text-on-secondary-container text-pretty">
                            Ketika pelacakan tanggal expired aktif, sistem otomatis memprioritaskan stok dengan tanggal kedaluwarsa terdekat untuk dikeluarkan terlebih dahulu pada transaksi Stok Keluar, Transfer Gudang, dan Pengiriman.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-4 p-4 rounded border border-outline-variant bg-surface-container-low">
                    <div class="flex flex-col gap-0.5">
                        <span class="font-label text-label-lg text-on-surface">Status Aktif</span>
                        <span class="font-body text-body-sm text-on-surface-variant">Produk nonaktif tidak bisa dipilih di transaksi baru</span>
                    </div>
                    <x-switch name="is_active" :checked="$product->is_active" label="Status aktif produk" />
                </div>
            </section>

            {{-- Card 5: Stok & Harga --}}
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-4" aria-labelledby="sec-stok-harga">
                <div class="flex items-center gap-2.5 border-b border-outline-variant pb-3">
                    <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined ms-18" aria-hidden="true">payments</span>
                    </div>
                    <div class="flex flex-col">
                        <h2 id="sec-stok-harga" class="font-headline text-headline-sm text-on-surface">Stok &amp; Harga</h2>
                        <span class="font-body text-body-sm text-muted">Batas aman persediaan dan standar harga per satuan dasar</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ([['min_stock', 'stok-min-input', 'Stok Minimum', $product->min_stock ?? 0], ['max_stock', 'stok-max-input', 'Stok Maksimum', $product->max_stock]] as [$field, $id, $label, $value])
                        <div class="flex flex-col gap-1.5">
                            <label for="{{ $id }}" class="font-label text-label-md text-on-surface">{{ $label }}</label>
                            <div class="flex items-stretch">
                                <input id="{{ $id }}" name="{{ $field }}" type="number" step="any" min="0" value="{{ old($field, $value !== null ? (float) $value : null) }}" class="flex-1 min-w-0 px-3 py-2 rounded-l border border-r-0 border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                                <span class="base-unit-badge inline-flex items-center px-3 py-2 rounded-r border border-outline bg-surface-container font-label text-label-md text-on-surface-variant">{{ $baseCode }}</span>
                            </div>
                            <x-error :name="$field" />
                        </div>
                    @endforeach
                    @foreach ([['cost_price', 'harga-pokok-input', 'Harga Pokok (Rp)', $product->cost_price], ['sell_price', 'harga-jual-input', 'Harga Jual (Rp)', $product->sell_price]] as [$field, $id, $label, $value])
                        <div class="flex flex-col gap-1.5">
                            <label for="{{ $id }}" class="font-label text-label-md text-on-surface">{{ $label }}</label>
                            <div class="flex items-stretch">
                                <span class="inline-flex items-center px-3 py-2 rounded-l border border-r-0 border-outline bg-surface-container font-label text-label-md text-on-surface-variant">Rp</span>
                                <input id="{{ $id }}" name="{{ $field }}" type="text" inputmode="decimal" required value="{{ $money(old($field, $value ?? 0)) }}" class="flex-1 min-w-0 px-3 py-2 rounded-r border border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                            </div>
                            <x-error :name="$field" />
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Card 6: Supplier --}}
            <section class="bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-4" aria-labelledby="sec-supplier">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined ms-18" aria-hidden="true">local_shipping</span>
                        </div>
                        <div class="flex flex-col">
                            <h2 id="sec-supplier" class="font-headline text-headline-sm text-on-surface">Supplier</h2>
                            <span class="font-body text-body-sm text-muted">Pilih satu atau lebih supplier pemasok beserta harga beli terakhir</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-64">
                        <label for="supplier-picker" class="sr-only font-label text-label-md">Pilih Supplier</label>
                        <select id="supplier-picker" class="{{ $input }}">
                            <option value="">Pilih supplier untuk ditambahkan...</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" data-code="{{ $supplier->code }}" data-name="{{ $supplier->name }}" data-note="{{ $supplier->contact_person ?? 'Pemasok Terdaftar' }}">{{ $supplier->name }} ({{ $supplier->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="button" id="add-supplier-btn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change shrink-0">
                        <span class="material-symbols-outlined ms-16" aria-hidden="true">add</span>
                        <span class="font-label text-label-md">Tambah Supplier</span>
                    </button>
                </div>

                <div class="overflow-x-auto border border-outline-variant rounded">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low border-b border-outline-variant">
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Kode</th>
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Nama Supplier</th>
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Harga Beli Terakhir (Rp)</th>
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Status</th>
                                <th class="px-4 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="supplier-tbody" class="divide-y divide-outline-variant">
                            @foreach ($supplierRows as $i => $row)
                                @php $sup = $suppliers->firstWhere('id', (int) ($row['supplier_id'] ?? 0)); @endphp
                                @continue(! $sup)
                                @include('products._supplier-row', ['i' => $i, 'row' => $row, 'sup' => $sup])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </form>
    </div>

    <footer class="sticky bottom-0 z-10 bg-surface border-t border-outline-variant px-6 py-3.5 shadow-subtle">
        <div class="max-w-5xl w-full mx-auto flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-on-surface-variant">
                <span class="material-symbols-outlined ms-16 text-muted" aria-hidden="true">check_circle</span>
                <span class="font-body text-body-sm">Kolom bertanda <span class="text-badge-danger">*</span> wajib diisi sebelum menyimpan produk</span>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="font-label text-label-lg">Batal</span>
                </a>
                <button type="submit" form="tambah-produk-form" class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">save</span>
                    <span class="font-label text-label-lg">Simpan Produk</span>
                </button>
            </div>
        </div>
    </footer>

    {{-- Template baris baru (index __i__ diganti JS) --}}
    <template id="unit-row-template">@include('products._unit-row', ['i' => '__i__', 'row' => []])</template>
    <template id="barcode-row-template">@include('products._barcode-row', ['i' => '__i__', 'row' => []])</template>
    <template id="supplier-row-template"><table><tbody>@include('products._supplier-row', ['i' => '__i__', 'row' => [], 'sup' => null])</tbody></table></template>
@endsection

@push('scripts')
<script>
    (function () {
        var nextIndex = Date.now();
        function fromTemplate(id, selector) {
            var tpl = document.getElementById(id);
            var html = tpl.innerHTML.replace(/__i__/g, String(nextIndex++));
            var wrap = document.createElement('div');
            wrap.innerHTML = html;
            return wrap.querySelector(selector);
        }
        function debounce(fn, ms) { var t; return function () { var a = arguments; clearTimeout(t); t = setTimeout(function () { fn.apply(null, a); }, ms); }; }

        // Generate SKU
        var skuInput = document.getElementById('sku-input');
        var genSkuBtn = document.getElementById('generate-sku-btn');
        genSkuBtn.addEventListener('click', function () {
            var url = genSkuBtn.dataset.url + '?category_id=' + encodeURIComponent(document.getElementById('kategori-select').value);
            fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) { skuInput.value = d.sku; });
        });

        // Foto produk: pratinjau
        var imageInput = document.getElementById('product-image-input');
        imageInput.addEventListener('change', function () {
            if (!imageInput.files[0]) return;
            var img = document.getElementById('product-image-preview');
            img.src = URL.createObjectURL(imageInput.files[0]);
            img.classList.remove('hidden');
            document.getElementById('product-image-placeholder').classList.add('hidden');
        });

        // Sinkron badge satuan dasar
        var baseUnitSelect = document.getElementById('satuan-dasar-select');
        function baseCode() { return baseUnitSelect.selectedOptions[0].dataset.code; }
        baseUnitSelect.addEventListener('change', function () {
            document.querySelectorAll('.base-unit-badge').forEach(function (el) { el.textContent = baseCode(); });
        });

        // Satuan turunan
        var unitRows = document.getElementById('unit-rows');
        document.getElementById('add-unit-btn').addEventListener('click', function () {
            var row = fromTemplate('unit-row-template', '.unit-row');
            row.querySelector('.base-unit-badge').textContent = baseCode();
            unitRows.appendChild(row);
        });
        unitRows.addEventListener('click', function (e) {
            var btn = e.target.closest('.remove-unit-btn');
            if (btn) btn.closest('.unit-row').remove();
        });

        // Barcode: generate, pratinjau, tambah, hapus
        var barcodeRows = document.getElementById('barcode-rows');
        function renderPreview(row, data) {
            row.querySelector('.barcode-svg').innerHTML = data.svg || (data.code ? '<span class="font-body text-body-sm text-status-rejected">Kode tidak valid</span>' : '');
            row.querySelector('.barcode-preview-text').textContent = data.code || '—';
        }
        function requestBarcode(row, withCode) {
            var params = new URLSearchParams({ type: row.querySelector('.barcode-type').value });
            var code = row.querySelector('.barcode-code-input').value.trim();
            if (withCode) {
                if (!code) return renderPreview(row, { code: '', svg: '' });
                params.set('code', code);
            }
            fetch(barcodeRows.dataset.url + '?' + params, { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) { row.querySelector('.barcode-code-input').value = d.code; renderPreview(row, d); });
        }
        var previewLater = debounce(function (row) { requestBarcode(row, true); }, 400);
        barcodeRows.addEventListener('click', function (e) {
            var gen = e.target.closest('.generate-barcode-btn');
            if (gen) requestBarcode(gen.closest('.barcode-row'), false);
            var rem = e.target.closest('.remove-barcode-btn');
            if (rem) rem.closest('.barcode-row').remove();
        });
        barcodeRows.addEventListener('input', function (e) {
            if (e.target.classList.contains('barcode-code-input')) previewLater(e.target.closest('.barcode-row'));
        });
        barcodeRows.addEventListener('change', function (e) {
            if (e.target.classList.contains('barcode-type')) requestBarcode(e.target.closest('.barcode-row'), true);
        });
        document.getElementById('add-barcode-btn').addEventListener('click', function () {
            var row = fromTemplate('barcode-row-template', '.barcode-row');
            row.querySelector('.barcode-unit').value = baseUnitSelect.value;
            barcodeRows.appendChild(row);
            requestBarcode(row, false);
        });

        // Supplier
        var picker = document.getElementById('supplier-picker');
        var supplierTbody = document.getElementById('supplier-tbody');
        document.getElementById('add-supplier-btn').addEventListener('click', function () {
            var opt = picker.selectedOptions[0];
            if (!picker.value || supplierTbody.querySelector('[data-supplier="' + picker.value + '"]')) return;
            var row = fromTemplate('supplier-row-template', '.supplier-row');
            row.dataset.supplier = picker.value;
            row.querySelector('.supplier-id').value = picker.value;
            row.querySelector('.supplier-code').textContent = opt.dataset.code;
            row.querySelector('.supplier-name').textContent = opt.dataset.name;
            row.querySelector('.supplier-note').textContent = opt.dataset.note;
            supplierTbody.appendChild(row);
            picker.value = '';
        });
        supplierTbody.addEventListener('click', function (e) {
            var btn = e.target.closest('.remove-supplier-btn');
            if (btn) btn.closest('.supplier-row').remove();
        });
    })();
</script>
@endpush
