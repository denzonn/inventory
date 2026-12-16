@extends('layouts.app', ['title' => 'Gudang'])

{{-- Desain: public/html/inventra_master_gudang.html --}}
@section('content')
    @php
        $query = fn (array $extra = []) => route('warehouses.index', array_filter($extra + request()->only('branch_id', 'search'), fn ($v) => $v !== null));
        $tabOn = 'border-primary text-primary';
        $tabOff = 'border-transparent text-on-surface-variant hover:text-on-surface';
        $activeTab = request('tab', 'lokasi');
    @endphp

    <x-page-header title="Gudang" :breadcrumbs="['Master Data' => null, 'Gudang' => null]">
        <form method="GET" action="{{ route('warehouses.index') }}" class="flex flex-wrap items-center gap-2.5">
            <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded bg-surface border border-outline shadow-subtle">
                <span class="material-symbols-outlined ms-16 text-secondary shrink-0" aria-hidden="true">apartment</span>
                <span class="font-label text-label-md sr-only">Filter Cabang</span>
                <select name="branch_id" data-autosubmit aria-label="Filter berdasarkan cabang" class="border-0 bg-transparent p-0 pr-5 font-label text-label-md text-on-surface focus:ring-0">
                    <option value="">Semua Cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>Cabang: {{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="relative flex items-center w-60">
                <span class="font-label text-label-md sr-only">Cari gudang</span>
                <span aria-hidden="true" class="material-symbols-outlined ms-18 text-muted absolute left-3 pointer-events-none">search</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama gudang..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
            </label>
        </form>

        @can('master.create')
            <a href="{{ $query(['create' => 1]) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors duration-state-change whitespace-nowrap">
                <span class="material-symbols-outlined ms-18" aria-hidden="true">add</span>
                <span class="font-label text-label-lg">Tambah Gudang</span>
            </a>
        @endcan
    </x-page-header>

    <section aria-label="Daftar gudang" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-stretch">
        @forelse ($warehouses as $warehouse)
            @php $isSelected = $selected?->id === $warehouse->id; @endphp
            <a href="{{ $query(['warehouse' => $warehouse->id]) }}" @class([
                'bg-surface rounded border shadow-subtle p-4 flex flex-col justify-between gap-4 h-full',
                'border-primary ring-1 ring-primary' => $isSelected,
                'border-outline-variant hover:border-outline transition-colors duration-state-change' => ! $isSelected,
            ])>
                <div class="flex flex-col gap-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-col gap-0.5 min-w-0">
                            <h2 class="font-headline text-headline-sm text-on-surface">{{ $warehouse->name }}</h2>
                            <span class="font-mono text-mono-sm {{ $isSelected ? 'text-primary' : 'text-on-surface-variant' }}">{{ $warehouse->code }}</span>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label text-label-sm shrink-0">{{ $warehouse->branch->name }}</span>
                    </div>
                    <p class="font-body text-body-sm text-on-surface-variant">{{ $warehouse->address ?? '—' }}</p>
                </div>

                <div class="grid grid-cols-3 gap-2 py-2.5 border-y border-outline-variant">
                    {{-- Fase 2: Total SKU & Nilai Stok dari stock_balances --}}
                    <div class="flex flex-col">
                        <span class="font-label text-label-sm text-muted">Total SKU</span>
                        <span class="font-label text-label-lg text-on-surface tabular-nums">0</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-label text-label-sm text-muted">Nilai Stok</span>
                        <span class="font-label text-label-lg text-on-surface tabular-nums">Rp 0</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-label text-label-sm text-muted">Lokasi Rak</span>
                        <span class="font-label text-label-lg text-on-surface tabular-nums">{{ $warehouse->locations_count }} Rak</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($warehouse->allow_negative_stock)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-pending-bg text-status-pending font-label text-label-sm">
                            <span class="material-symbols-outlined ms-14" aria-hidden="true">check_circle</span>
                            <span>Izinkan stok minus: Ya</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-draft-bg text-status-draft font-label text-label-sm">
                            <span class="material-symbols-outlined ms-14" aria-hidden="true">block</span>
                            <span>Izinkan stok minus: Tidak</span>
                        </span>
                    @endif
                    @if ($warehouse->use_locations)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-approved-bg text-status-approved font-label text-label-sm">
                            <span class="material-symbols-outlined ms-14" aria-hidden="true">check_circle</span>
                            <span>Gunakan lokasi rak: Ya</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-draft-bg text-status-draft font-label text-label-sm">
                            <span class="material-symbols-outlined ms-14" aria-hidden="true">block</span>
                            <span>Gunakan lokasi rak: Tidak</span>
                        </span>
                    @endif
                </div>
            </a>
        @empty
            <p class="font-body text-body-sm text-muted">Belum ada gudang.</p>
        @endforelse
    </section>

    @if ($selected)
        <section aria-label="Detail gudang terpilih" class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col overflow-hidden">
            <div class="px-5 pt-4 border-b border-outline-variant flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="font-headline text-headline-md text-on-surface">{{ $selected->name }}</h2>
                        <span class="font-mono text-mono-sm px-2 py-0.5 rounded bg-surface-container text-on-surface-variant">{{ $selected->code }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-status-badge :active="$selected->is_active" />
                        @can('master.update')
                            <a href="{{ $query(['warehouse' => $selected->id, 'edit' => $selected->id]) }}" aria-label="Edit gudang {{ $selected->name }}" class="p-1.5 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                <span class="material-symbols-outlined ms-16" aria-hidden="true">edit</span>
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="flex items-center gap-6" role="tablist" aria-label="Tab detail gudang" data-tabs>
                    @foreach (['info' => 'Info', 'lokasi' => 'Lokasi Rak', 'pengguna' => 'Pengguna'] as $key => $label)
                        <button type="button" role="tab" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}" data-tab-target="tab-{{ $key }}" data-on="{{ $tabOn }}" data-off="{{ $tabOff }}" class="tab-btn pb-2.5 border-b-2 font-label text-label-md transition-colors duration-state-change {{ $activeTab === $key ? $tabOn : $tabOff }}">
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="tab-lokasi" role="tabpanel" class="flex flex-col" @if ($activeTab !== 'lokasi') hidden @endif>
                <div class="px-5 py-3 bg-surface-container-low border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <span class="font-body text-body-sm text-on-surface-variant tabular-nums">
                        Menampilkan {{ $selected->locations->count() }} dari {{ $selected->locations->count() }} lokasi rak terdaftar
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        {{-- Fase 3: cetak QR lokasi (INV:LOC:{id}) --}}
                        <button type="button" disabled title="Segera hadir (Fase 3)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-surface text-on-surface border border-outline opacity-60 cursor-not-allowed">
                            <span class="material-symbols-outlined ms-16 text-on-surface-variant" aria-hidden="true">qr_code_2</span>
                            <span class="font-label text-label-md">Cetak Semua QR Lokasi</span>
                        </button>
                        @can('master.create')
                            <a href="{{ $query(['warehouse' => $selected->id, 'location' => 'new']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 transition-colors duration-state-change">
                                <span class="material-symbols-outlined ms-16" aria-hidden="true">add</span>
                                <span class="font-label text-label-md">Tambah Lokasi</span>
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low border-b border-outline-variant">
                                <th class="px-5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Kode Lokasi</th>
                                <th class="px-5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Nama</th>
                                <th class="px-5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Jumlah Item</th>
                                <th class="px-5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-center">QR</th>
                                <th class="px-5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @forelse ($selected->locations as $loc)
                                <tr class="hover:bg-surface-container-low">
                                    <td class="px-5 py-2.5 font-mono text-mono-sm text-primary">{{ $loc->code }}</td>
                                    <td class="px-5 py-2.5 font-body text-body-sm text-on-surface">{{ $loc->name }}</td>
                                    {{-- Fase 2: jumlah item dari stock_balances per location_id --}}
                                    <td class="px-5 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums">0</td>
                                    <td class="px-5 py-2.5 text-center">
                                        <button type="button" disabled title="Segera hadir (Fase 3)" aria-label="Cetak QR lokasi {{ $loc->code }}" class="inline-flex items-center justify-center p-1.5 rounded bg-surface-container-low border border-outline-variant text-on-surface opacity-60 cursor-not-allowed">
                                            <span class="material-symbols-outlined ms-16" aria-hidden="true">qr_code_2</span>
                                        </button>
                                    </td>
                                    <td class="px-5 py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            @can('master.update')
                                                <a href="{{ $query(['warehouse' => $selected->id, 'location' => $loc->id]) }}" aria-label="Edit lokasi {{ $loc->code }}" class="p-1.5 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                                    <span class="material-symbols-outlined ms-16" aria-hidden="true">edit</span>
                                                </a>
                                            @endcan
                                            @can('master.delete')
                                                <form method="POST" action="{{ route('warehouses.locations.destroy', [$selected, $loc]) }}" data-confirm="Hapus lokasi {{ $loc->code }}?">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" aria-label="Hapus lokasi {{ $loc->code }}" class="p-1.5 rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
                                                        <span class="material-symbols-outlined ms-16" aria-hidden="true">delete</span>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-empty-row colspan="5">{{ $selected->use_locations ? 'Belum ada lokasi rak.' : 'Gudang ini tidak memakai lokasi rak.' }}</x-empty-row>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tab-info" role="tabpanel" @if ($activeTab !== 'info') hidden @endif class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1">
                    <span class="font-label text-label-sm text-muted">Cabang Induk</span>
                    <span class="font-body text-body-md text-on-surface">{{ $selected->branch->name }} ({{ $selected->branch->code }})</span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="font-label text-label-sm text-muted">Kepala Gudang</span>
                    <span class="font-body text-body-md text-on-surface">{{ $selected->manager?->name ?? '—' }}</span>
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <span class="font-label text-label-sm text-muted">Alamat</span>
                    <span class="font-body text-body-md text-on-surface">{{ $selected->address ?? '—' }}</span>
                </div>
            </div>

            <div id="tab-pengguna" role="tabpanel" @if ($activeTab !== 'pengguna') hidden @endif class="p-5">
                <p class="font-body text-body-sm text-on-surface-variant">
                    {{ $userCount }} pengguna aktif memiliki akses operasional pada {{ $selected->name }}.
                </p>
            </div>
        </section>
    @endif

    @if ($showDrawer)
        <x-drawer :title="$editing ? 'Edit Gudang' : 'Tambah Gudang'" subtitle="Lengkapi data gudang dan pengaturan stok."
                  :action="$editing ? route('warehouses.update', $editing) : route('warehouses.store')" :method="$editing ? 'PUT' : 'POST'"
                  :close-url="$query(['warehouse' => $selected?->id])" form-id="warehouse-form">
            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Cabang</span>
                <select name="branch_id" required class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="">Pilih cabang...</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $editing?->branch_id ?? $branchId) == $branch->id)>{{ $branch->name }} ({{ $branch->code }})</option>
                    @endforeach
                </select>
                <x-error name="branch_id" />
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="sm:col-span-1 flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Kode Gudang</span>
                    <input type="text" name="code" value="{{ old('code', $editing?->code) }}" required maxlength="20" placeholder="GDG-JKT-01" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary uppercase">
                    <x-error name="code" />
                </label>
                <label class="sm:col-span-2 flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Nama Gudang</span>
                    <input type="text" name="name" value="{{ old('name', $editing?->name) }}" required placeholder="Contoh: Gudang Utama Tanah Abang" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="name" />
                </label>
            </div>

            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Alamat</span>
                <textarea name="address" rows="3" placeholder="Masukkan alamat lengkap gudang..." class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">{{ old('address', $editing?->address) }}</textarea>
                <x-error name="address" />
            </label>

            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Kepala Gudang</span>
                <select name="manager_id" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="">Pilih pengguna...</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('manager_id', $editing?->manager_id) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
                <x-error name="manager_id" />
            </label>

            @foreach ([
                ['allow_negative_stock', 'Izinkan Stok Minus', 'Transaksi keluar tetap bisa diposting walau stok tidak cukup.', $editing?->allow_negative_stock ?? false],
                ['use_locations', 'Gunakan Lokasi Rak', 'Stok dicatat per lokasi rak/bin di gudang ini.', $editing?->use_locations ?? false],
                ['is_active', 'Status Aktif', 'Gudang aktif dapat digunakan untuk transaksi dan stok.', $editing?->is_active ?? true],
            ] as [$field, $label, $hint, $value])
                <div class="pt-2 border-t border-outline-variant flex items-center justify-between gap-4">
                    <div class="flex flex-col">
                        <span class="font-label text-label-md text-on-surface">{{ $label }}</span>
                        <span class="font-body text-body-sm text-on-surface-variant">{{ $hint }}</span>
                    </div>
                    <x-switch :name="$field" :checked="$value" :label="$label" />
                </div>
            @endforeach
        </x-drawer>
    @endif

    @if ($showLocationDrawer)
        <x-drawer :title="$location ? 'Edit Lokasi Rak' : 'Tambah Lokasi Rak'" :subtitle="$selected->name"
                  :action="$location ? route('warehouses.locations.update', [$selected, $location]) : route('warehouses.locations.store', $selected)" :method="$location ? 'PUT' : 'POST'"
                  :close-url="$query(['warehouse' => $selected->id])" form-id="location-form">
            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Kode Lokasi</span>
                <input type="text" name="code" value="{{ old('code', $location?->code) }}" required maxlength="30" placeholder="A-01-01" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary uppercase">
                <x-error name="code" />
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Nama</span>
                <input type="text" name="name" value="{{ old('name', $location?->name) }}" required placeholder="Contoh: Rak Utama — Zona A1" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                <x-error name="name" />
            </label>
        </x-drawer>
    @endif
@endsection
