@extends('layouts.app', ['title' => 'Kategori & Satuan'])

{{-- Desain: public/html/inventra_kategori_satuan.html --}}
@section('content')
    @php
        $tab = $errors->unit->any() ? 'satuan' : $tab;
        $tabOn = 'border-primary text-primary';
        $tabOff = 'border-transparent text-on-surface-variant hover:text-on-surface';
        $badgeOn = 'bg-primary-container text-on-primary-container';
        $badgeOff = 'bg-surface-container text-on-surface-variant';
        $formParent = old('parent_id', $isNew ? $newParentId : $selected?->parent_id);
        $input = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary';
    @endphp

    <div class="flex flex-col gap-4">
        <x-page-header title="Kategori & Satuan" :breadcrumbs="['Master Data' => null, 'Kategori & Satuan' => null]" />

        <div class="border-b border-outline-variant flex items-center gap-6" role="tablist" aria-label="Pengaturan Kategori dan Satuan" data-tabs>
            @foreach (['kategori' => ['account_tree', 'Kategori', $categoryCount], 'satuan' => ['straighten', 'Satuan', $units->count()]] as $key => [$icon, $label, $count])
                <button type="button" role="tab" id="tab-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-{{ $key }}" data-tab-target="panel-{{ $key }}" data-on="{{ $tabOn }}" data-off="{{ $tabOff }}" class="tab-btn inline-flex items-center gap-2 pb-3 border-b-2 transition-colors duration-state-change {{ $tab === $key ? $tabOn : $tabOff }}">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $icon }}</span>
                    <span class="font-label text-label-lg">{{ $label }}</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $tab === $key ? $badgeOn : $badgeOff }} font-label text-label-sm tabular-nums">{{ $count }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- TAB KATEGORI --}}
    <section id="panel-kategori" role="tabpanel" aria-labelledby="tab-kategori" @if ($tab !== 'kategori') hidden @endif class="tab-panel grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-5 bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
            <div class="px-4 py-3.5 border-b border-outline-variant flex items-center justify-between gap-2">
                <div class="flex flex-col">
                    <h2 class="font-headline text-headline-sm text-on-surface">Struktur Kategori</h2>
                    <span class="font-body text-body-sm text-muted">Klik kategori untuk melihat dan mengedit</span>
                </div>
                @can('master.create')
                    <a href="{{ route('categories.index', ['new' => 1]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change shrink-0">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                        <span class="font-label text-label-md">Kategori</span>
                    </a>
                @endcan
            </div>

            <div class="p-3 border-b border-outline-variant bg-surface-container-low">
                <label class="relative flex items-center w-full">
                    <span class="sr-only font-label text-label-md">Cari kategori</span>
                    <span class="material-symbols-outlined icon-16 text-muted absolute left-3 pointer-events-none" aria-hidden="true">search</span>
                    <input type="search" id="category-search" placeholder="Cari nama kategori..." class="w-full pl-8 pr-3 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                </label>
            </div>

            <div class="p-3 flex flex-col gap-1" id="category-tree">
                @forelse ($byParent[0] ?? [] as $root)
                    @include('categories._node', ['category' => $root, 'level' => 0])
                @empty
                    <p class="px-2 py-4 font-body text-body-sm text-muted">Belum ada kategori.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-7 bg-surface rounded border border-outline-variant shadow-subtle p-6 flex flex-col gap-5">
            @if ($selected || $isNew)
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-outline-variant pb-4">
                    <div class="flex flex-col gap-1">
                        <span id="cat-form-path" class="font-label text-label-sm text-on-secondary-container">
                            {{ $isNew ? ($newParentId ? $paths[$newParentId].' > ' : '').'Kategori Baru' : $paths[$selected->id] }}
                        </span>
                        <h2 id="cat-form-heading" class="font-headline text-headline-md text-on-surface">{{ $isNew ? 'Tambah Kategori' : 'Detail Kategori: '.$selected->name }}</h2>
                    </div>

                    <div class="flex items-center gap-2.5 px-3.5 py-2 rounded bg-surface-container-low border border-outline-variant">
                        <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined icon-18" aria-hidden="true">package_2</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-label text-label-sm text-muted">Jumlah Produk</span>
                            <span id="cat-product-count" class="font-headline text-headline-sm text-on-surface tabular-nums">{{ $isNew ? 0 : $totals[$selected->id] }} Produk</span>
                        </div>
                    </div>
                </div>

                <form id="category-form" method="POST" action="{{ $isNew ? route('categories.store') : route('categories.update', $selected) }}" class="flex flex-col gap-4">
                    @csrf
                    @unless ($isNew) @method('PUT') @endunless
                    <div class="flex flex-col gap-1.5">
                        <label for="cat-name-input" class="font-label text-label-md text-on-surface">
                            Nama Kategori <span class="text-badge-danger">*</span>
                        </label>
                        <input id="cat-name-input" name="name" type="text" required value="{{ old('name', $selected?->name) }}" placeholder="Masukkan nama kategori" class="{{ $input }}">
                        <x-error name="name" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="cat-parent-select" class="font-label text-label-md text-on-surface">Induk Kategori</label>
                        <select id="cat-parent-select" name="parent_id" class="{{ $input }}">
                            <option value="">Tidak Ada (Kategori Induk)</option>
                            @foreach ($paths as $id => $catPath)
                                @continue(in_array($id, $excludedParents, true))
                                <option value="{{ $id }}" @selected($formParent == $id)>{{ $catPath }}</option>
                            @endforeach
                        </select>
                        <x-error name="parent_id" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="cat-desc-input" class="font-label text-label-md text-on-surface">Deskripsi</label>
                        <textarea id="cat-desc-input" name="description" rows="4" placeholder="Tambahkan keterangan atau cakupan produk dalam kategori ini..." class="{{ $input }}">{{ old('description', $selected?->description) }}</textarea>
                        <x-error name="description" />
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-outline-variant">
                    @if (! $isNew && auth()->user()->can('master.delete'))
                        <form method="POST" action="{{ route('categories.destroy', $selected) }}" data-confirm="Hapus kategori {{ $selected->name }}?">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-outline bg-surface text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change">
                                <span class="material-symbols-outlined icon-16" aria-hidden="true">delete</span>
                                <span class="font-label text-label-md">Hapus Kategori</span>
                            </button>
                        </form>
                    @else
                        <span></span>
                    @endif
                    @can($isNew ? 'master.create' : 'master.update')
                        <div class="flex items-center gap-2">
                            <a href="{{ route('categories.index', $isNew ? [] : ['category' => $selected->id]) }}" class="inline-flex items-center justify-center px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                                <span class="font-label text-label-md">Batal</span>
                            </a>
                            <button type="submit" form="category-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                                <span class="material-symbols-outlined icon-16" aria-hidden="true">save</span>
                                <span class="font-label text-label-md">{{ $isNew ? 'Simpan Kategori' : 'Simpan Perubahan' }}</span>
                            </button>
                        </div>
                    @endcan
                </div>
            @else
                <p class="font-body text-body-sm text-muted">Belum ada kategori. Klik tombol "Kategori" untuk menambahkan.</p>
            @endif
        </div>
    </section>

    {{-- TAB SATUAN --}}
    <section id="panel-satuan" role="tabpanel" aria-labelledby="tab-satuan" @if ($tab !== 'satuan') hidden @endif class="tab-panel bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
        <div class="px-6 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col">
                <h2 class="font-headline text-headline-sm text-on-surface">Daftar Satuan Produk</h2>
                <span class="font-body text-body-sm text-muted">Kelola kode satuan standar yang digunakan pada master produk dan transaksi stok</span>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container text-on-surface-variant font-label text-label-sm tabular-nums">
                Total: <span id="unit-total-count">{{ $units->count() }}</span> Satuan
            </span>
        </div>

        @if ($errors->unit->any())
            <div role="alert" class="px-6 py-2.5 border-b border-outline-variant bg-status-rejected-bg font-body text-body-sm text-status-rejected">
                {{ $errors->unit->first() }}
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-6 py-3 font-label text-label-sm text-muted uppercase tracking-wider w-40">Kode</th>
                        <th class="px-6 py-3 font-label text-label-sm text-muted uppercase tracking-wider">Nama</th>
                        <th class="px-6 py-3 font-label text-label-sm text-muted uppercase tracking-wider w-56">Jumlah Produk Terkait</th>
                        <th class="px-6 py-3 font-label text-label-sm text-muted uppercase tracking-wider text-right w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody id="satuan-tbody" class="divide-y divide-outline-variant">
                    @can('master.create')
                        <tr class="bg-primary-container">
                            <td class="px-6 py-3">
                                <input id="new-satuan-kode" form="unit-create-form" name="code" type="text" required maxlength="10" value="{{ $editingUnit ? '' : old('code') }}" placeholder="Kode (mis. DUS)" class="w-full px-3 py-1.5 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface uppercase placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                            </td>
                            <td class="px-6 py-3">
                                <input id="new-satuan-nama" form="unit-create-form" name="name" type="text" required value="{{ $editingUnit ? '' : old('name') }}" placeholder="Nama satuan (mis. Kardus)" class="w-full px-3 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                            </td>
                            <td class="px-6 py-3 font-body text-body-sm text-muted">0 produk (baru)</td>
                            <td class="px-6 py-3 text-right">
                                <form id="unit-create-form" method="POST" action="{{ route('units.store') }}">
                                    @csrf
                                    <button type="submit" id="inline-add-satuan-btn" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                                        <span class="font-label text-label-md">Tambah</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endcan
                    @foreach ($units as $unit)
                        @if ($editingUnit?->id === $unit->id)
                            <tr class="bg-surface-container-low">
                                <td class="px-6 py-3">
                                    <input form="unit-edit-form" name="code" type="text" required maxlength="10" value="{{ old('code', $unit->code) }}" class="w-full px-3 py-1.5 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface uppercase focus:border-primary focus:ring-1 focus:ring-primary">
                                </td>
                                <td class="px-6 py-3">
                                    <input form="unit-edit-form" name="name" type="text" required value="{{ old('name', $unit->name) }}" class="w-full px-3 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                                </td>
                                <td class="px-6 py-3 font-body text-body-sm text-on-surface-variant tabular-nums">{{ $unit->base_products_count + $unit->product_units_count }} produk</td>
                                <td class="px-6 py-3 text-right">
                                    <form id="unit-edit-form" method="POST" action="{{ route('units.update', $unit) }}" class="inline-flex items-center gap-1">
                                        @csrf @method('PUT')
                                        <a href="{{ route('categories.index', ['tab' => 'satuan']) }}" aria-label="Batal edit" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container">
                                            <span class="material-symbols-outlined icon-18" aria-hidden="true">close</span>
                                        </a>
                                        <button type="submit" aria-label="Simpan satuan {{ $unit->code }}" class="inline-flex items-center justify-center w-8 h-8 rounded bg-primary text-on-primary hover:bg-on-primary-container">
                                            <span class="material-symbols-outlined icon-18" aria-hidden="true">save</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @else
                            <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                                <td class="px-6 py-3 font-mono text-mono-sm text-primary">{{ $unit->code }}</td>
                                <td class="px-6 py-3 font-body text-body-sm text-on-surface">{{ $unit->name }}</td>
                                <td class="px-6 py-3 font-body text-body-sm text-on-surface-variant tabular-nums">{{ $unit->base_products_count + $unit->product_units_count }} produk</td>
                                <td class="px-6 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        @can('master.update')
                                            <a href="{{ route('categories.index', ['tab' => 'satuan', 'unit' => $unit->id]) }}" aria-label="Edit satuan {{ $unit->code }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                                <span class="material-symbols-outlined icon-18" aria-hidden="true">edit</span>
                                            </a>
                                        @endcan
                                        @can('master.delete')
                                            <form method="POST" action="{{ route('units.destroy', $unit) }}" data-confirm="Hapus satuan {{ $unit->code }}?">
                                                @csrf @method('DELETE')
                                                <button type="submit" aria-label="Hapus satuan {{ $unit->code }}" class="delete-satuan-btn inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
                                                    <span class="material-symbols-outlined icon-18" aria-hidden="true">delete</span>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        // Klik node = buka detail kategori; chevron = buka/tutup anak
        document.querySelectorAll('.cat-node').forEach(function (node) {
            node.addEventListener('click', function (e) {
                if (e.target.closest('a, button')) return;
                window.location = node.dataset.href;
            });
        });
        document.querySelectorAll('.cat-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var children = btn.closest('[data-cat-item]').querySelector('.cat-children');
                var open = btn.getAttribute('aria-expanded') === 'true';
                children.hidden = open;
                btn.setAttribute('aria-expanded', String(!open));
                btn.textContent = open ? 'chevron_right' : 'expand_more';
            });
        });
        // Cari kategori (filter pohon di sisi klien)
        var search = document.getElementById('category-search');
        search && search.addEventListener('input', function () {
            var q = search.value.toLowerCase().trim();
            document.querySelectorAll('[data-cat-item]').forEach(function (item) {
                item.hidden = q !== '' && !item.textContent.toLowerCase().includes(q);
            });
        });
    })();
</script>
@endpush
