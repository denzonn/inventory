@extends('layouts.app', ['title' => 'Supplier'])

{{-- Desain: public/html/inventra_master_supplier.html (form drawer mengikuti pola inventra_master_customer.html) --}}
@section('content')
    @php $input = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary'; @endphp

    <x-page-header title="Supplier" :breadcrumbs="['Master Data' => null, 'Supplier' => null]">
        @can('master.create')
            <a href="{{ route('suppliers.index', ['create' => 1]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-18" aria-hidden="true">add</span>
                <span class="font-label text-label-lg">Tambah Supplier</span>
            </a>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
        <form method="GET" action="{{ route('suppliers.index') }}" class="px-5 py-3.5 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
            <label class="relative flex items-center w-80 max-w-full">
                <span class="sr-only font-label text-label-md">Cari supplier</span>
                <span class="material-symbols-outlined icon-18 text-muted absolute left-3 pointer-events-none" aria-hidden="true">search</span>
                <input type="search" name="search" id="supplier-search" value="{{ request('search') }}" placeholder="Cari kode, nama supplier, atau kontak..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface-container-low text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
            </label>
            <span class="font-body text-body-sm text-muted tabular-nums">Menampilkan {{ $suppliers->count() }} dari {{ $suppliers->total() }} supplier</span>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Kode</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Nama Supplier</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Kontak</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Telepon</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Email</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Termin</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Total PO Tahun Ini (Rp)</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Status</th>
                        <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant" id="supplier-table-body">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2.5 py-2.5 font-mono text-mono-sm text-primary whitespace-nowrap">{{ $supplier->code }}</td>
                            <td class="px-2.5 py-2.5">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="font-label text-label-md text-on-surface hover:text-primary transition-colors duration-state-change">{{ $supplier->name }}</a>
                            </td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface whitespace-nowrap">{{ $supplier->contact_person ?? '—' }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $supplier->phone ?? '—' }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $supplier->email ?? '—' }}</td>
                            <td class="px-2.5 py-2.5 font-body text-body-sm text-on-surface whitespace-nowrap tabular-nums">{{ $supplier->payment_term_days ? $supplier->payment_term_days.' hari' : 'Tunai' }}</td>
                            {{-- Fase 4: total PO tahun ini dari purchase_orders --}}
                            <td class="px-2.5 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ rupiah(0) }}</td>
                            <td class="px-2.5 py-2.5 whitespace-nowrap"><x-status-badge :active="$supplier->is_active" /></td>
                            <td class="px-2.5 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('suppliers.show', $supplier) }}" aria-label="Lihat detail {{ $supplier->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                        <span class="material-symbols-outlined icon-18" aria-hidden="true">visibility</span>
                                    </a>
                                    @can('master.update')
                                        <a href="{{ route('suppliers.index', ['edit' => $supplier->id] + request()->only('search', 'page')) }}" aria-label="Edit {{ $supplier->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                            <span class="material-symbols-outlined icon-18" aria-hidden="true">edit</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="9">Belum ada supplier.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$suppliers" variant="compact" />
    </section>

    @if ($showDrawer)
        <x-drawer :title="$editing ? 'Edit Supplier' : 'Tambah Supplier'" subtitle="Lengkapi data pemasok untuk transaksi pembelian"
                  :action="$editing ? route('suppliers.update', $editing) : route('suppliers.store')" :method="$editing ? 'PUT' : 'POST'"
                  :close-url="route('suppliers.index', request()->only('search', 'page'))" form-id="supplier-form">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="sup-kode" class="font-label text-label-md text-on-surface">Kode <span class="text-badge-danger">*</span></label>
                    <input id="sup-kode" name="code" type="text" required maxlength="20" value="{{ old('code', $editing?->code ?? $nextCode) }}" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface uppercase focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="code" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="sup-termin" class="font-label text-label-md text-on-surface">Termin (hari) <span class="text-badge-danger">*</span></label>
                    <input id="sup-termin" name="payment_term_days" type="number" min="0" max="365" required value="{{ old('payment_term_days', $editing?->payment_term_days ?? 30) }}" class="{{ $input }} tabular-nums">
                    <x-error name="payment_term_days" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="sup-nama" class="font-label text-label-md text-on-surface">Nama Supplier <span class="text-badge-danger">*</span></label>
                <input id="sup-nama" name="name" type="text" required value="{{ old('name', $editing?->name) }}" placeholder="Contoh: PT Sumber Makmur Jaya" class="{{ $input }}">
                <x-error name="name" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="sup-kontak" class="font-label text-label-md text-on-surface">Kontak Person</label>
                    <input id="sup-kontak" name="contact_person" type="text" value="{{ old('contact_person', $editing?->contact_person) }}" placeholder="Nama PIC" class="{{ $input }}">
                    <x-error name="contact_person" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="sup-telepon" class="font-label text-label-md text-on-surface">Telepon</label>
                    <input id="sup-telepon" name="phone" type="tel" value="{{ old('phone', $editing?->phone) }}" placeholder="021-xxxx-xxxx" class="{{ $input }} tabular-nums">
                    <x-error name="phone" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="sup-email" class="font-label text-label-md text-on-surface">Email</label>
                <input id="sup-email" name="email" type="email" value="{{ old('email', $editing?->email) }}" placeholder="sales@perusahaan.co.id" class="{{ $input }}">
                <x-error name="email" />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="sup-alamat" class="font-label text-label-md text-on-surface">Alamat</label>
                <textarea id="sup-alamat" name="address" rows="3" placeholder="Jalan, nomor, kelurahan, kecamatan, kode pos..." class="{{ $input }}">{{ old('address', $editing?->address) }}</textarea>
                <x-error name="address" />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="sup-npwp" class="font-label text-label-md text-on-surface">NPWP</label>
                <input id="sup-npwp" name="tax_number" type="text" value="{{ old('tax_number', $editing?->tax_number) }}" placeholder="00.000.000.0-000.000" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface placeholder:text-muted tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                <x-error name="tax_number" />
            </div>

            <div class="flex items-center justify-between gap-4 p-3.5 rounded border border-outline-variant bg-surface-container-low">
                <div class="flex flex-col">
                    <span class="font-label text-label-md text-on-surface">Status Supplier</span>
                    <span class="font-body text-body-sm text-muted">Aktifkan agar dapat dipilih di Purchase Order</span>
                </div>
                <x-switch name="is_active" :checked="$editing?->is_active ?? true" label="Status supplier" />
            </div>

            <x-slot:footer>
                <button type="submit" form="supplier-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">save</span>
                    <span class="font-label text-label-md">Simpan</span>
                </button>
            </x-slot:footer>
        </x-drawer>
    @endif
@endsection
