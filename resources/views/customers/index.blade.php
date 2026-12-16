@extends('layouts.app', ['title' => 'Customer'])

{{-- Desain: public/html/inventra_master_customer.html --}}
@section('content')
    @php $input = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary'; @endphp

    <x-page-header title="Customer" :breadcrumbs="['Master Data' => null, 'Customer' => null]">
        @can('master.create')
            <a href="{{ route('customers.index', ['create' => 1]) }}" id="open-customer-drawer-btn" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-18" aria-hidden="true">add</span>
                <span class="font-label text-label-lg">Tambah Customer</span>
            </a>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col">
        <form method="GET" action="{{ route('customers.index') }}" class="px-5 py-3.5 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <label class="relative flex items-center w-72 max-w-full">
                    <span class="sr-only font-label text-label-md">Cari customer</span>
                    <span class="material-symbols-outlined icon-18 text-muted absolute left-3 pointer-events-none" aria-hidden="true">search</span>
                    <input type="search" name="search" id="customer-search" value="{{ request('search') }}" placeholder="Cari kode, nama customer, atau kontak..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface-container-low text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
                </label>

                <div class="flex items-center gap-2">
                    <label for="kota-filter" class="font-label text-label-md text-on-surface-variant whitespace-nowrap">Kota:</label>
                    <select id="kota-filter" name="city" data-autosubmit class="px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="">Semua Kota</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <span class="font-body text-body-sm text-muted tabular-nums">Menampilkan {{ $customers->count() }} dari {{ $customers->total() }} customer</span>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Kode</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Nama Customer</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Kontak</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Telepon</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Kota</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Total SO Tahun Ini</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap">Status</th>
                        <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant" id="customer-table-body">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-3 py-2.5 font-mono text-mono-sm text-primary whitespace-nowrap">{{ $customer->code }}</td>
                            <td class="px-3 py-2.5 font-label text-label-md text-on-surface">{{ $customer->name }}</td>
                            <td class="px-3 py-2.5 font-body text-body-sm text-on-surface whitespace-nowrap">{{ $customer->contact_person ?? '—' }}</td>
                            <td class="px-3 py-2.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $customer->phone ?? '—' }}</td>
                            <td class="px-3 py-2.5 font-body text-body-sm text-on-surface whitespace-nowrap">{{ $customer->city }}</td>
                            {{-- Fase 4: total SO tahun ini dari sales_orders --}}
                            <td class="px-3 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ rupiah(0) }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap"><x-status-badge :active="$customer->is_active" /></td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                @can('master.update')
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('customers.index', ['edit' => $customer->id] + request()->only('search', 'city', 'page')) }}" aria-label="Edit {{ $customer->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                            <span class="material-symbols-outlined icon-18" aria-hidden="true">edit</span>
                                        </a>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="8">Belum ada customer.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$customers" variant="compact" />
    </section>

    @if ($showDrawer)
        <x-drawer :title="$editing ? 'Edit Customer' : 'Tambah Customer'" subtitle="Lengkapi data pelanggan untuk transaksi penjualan"
                  :action="$editing ? route('customers.update', $editing) : route('customers.store')" :method="$editing ? 'PUT' : 'POST'"
                  :close-url="route('customers.index', request()->only('search', 'city', 'page'))" form-id="customer-form">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="cust-kode" class="font-label text-label-md text-on-surface">Kode <span class="text-badge-danger">*</span></label>
                    <input id="cust-kode" name="code" type="text" required maxlength="20" value="{{ old('code', $editing?->code ?? $nextCode) }}" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface uppercase focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="code" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="cust-kota" class="font-label text-label-md text-on-surface">Kota <span class="text-badge-danger">*</span></label>
                    <input id="cust-kota" name="city" type="text" list="city-options" required value="{{ old('city', $editing?->city) }}" placeholder="Pilih atau ketik kota" class="{{ $input }}">
                    <datalist id="city-options">
                        @foreach ($citySuggestions as $city)
                            <option value="{{ $city }}"></option>
                        @endforeach
                    </datalist>
                    <x-error name="city" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="cust-nama" class="font-label text-label-md text-on-surface">Nama Customer <span class="text-badge-danger">*</span></label>
                <input id="cust-nama" name="name" type="text" required value="{{ old('name', $editing?->name) }}" placeholder="Contoh: PT Sejahtera Abadi" class="{{ $input }}">
                <x-error name="name" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="cust-kontak" class="font-label text-label-md text-on-surface">Kontak Person</label>
                    <input id="cust-kontak" name="contact_person" type="text" value="{{ old('contact_person', $editing?->contact_person) }}" placeholder="Nama PIC" class="{{ $input }}">
                    <x-error name="contact_person" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="cust-telepon" class="font-label text-label-md text-on-surface">Telepon</label>
                    <input id="cust-telepon" name="phone" type="tel" value="{{ old('phone', $editing?->phone) }}" placeholder="021-xxxx-xxxx" class="{{ $input }} tabular-nums">
                    <x-error name="phone" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="cust-email" class="font-label text-label-md text-on-surface">Email</label>
                <input id="cust-email" name="email" type="email" value="{{ old('email', $editing?->email) }}" placeholder="purchasing@perusahaan.co.id" class="{{ $input }}">
                <x-error name="email" />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="cust-alamat" class="font-label text-label-md text-on-surface">Alamat</label>
                <textarea id="cust-alamat" name="address" rows="3" placeholder="Jalan, nomor, kelurahan, kecamatan, kode pos..." class="{{ $input }}">{{ old('address', $editing?->address) }}</textarea>
                <x-error name="address" />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="cust-npwp" class="font-label text-label-md text-on-surface">NPWP</label>
                <input id="cust-npwp" name="tax_number" type="text" value="{{ old('tax_number', $editing?->tax_number) }}" placeholder="00.000.000.0-000.000" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface placeholder:text-muted tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                <x-error name="tax_number" />
            </div>

            <div class="flex items-center justify-between gap-4 p-3.5 rounded border border-outline-variant bg-surface-container-low">
                <div class="flex flex-col">
                    <span class="font-label text-label-md text-on-surface">Status Customer</span>
                    <span class="font-body text-body-sm text-muted">Aktifkan agar dapat dipilih di Sales Order</span>
                </div>
                <x-switch name="is_active" :checked="$editing?->is_active ?? true" label="Status customer" id="cust-status-switch" />
            </div>

            <x-slot:footer>
                <button type="submit" form="customer-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">save</span>
                    <span class="font-label text-label-md">Simpan</span>
                </button>
            </x-slot:footer>
        </x-drawer>
    @endif
@endsection
