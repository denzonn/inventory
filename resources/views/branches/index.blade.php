@extends('layouts.app', ['title' => 'Cabang'])

{{-- Desain: public/html/inventra_master_cabang.html --}}
@section('content')
    <x-page-header title="Cabang" :breadcrumbs="['Master Data' => null, 'Cabang' => null]">
        <form method="GET" action="{{ route('branches.index') }}">
            <label class="relative flex items-center w-64">
                <span class="font-label text-label-md sr-only">Cari cabang</span>
                <span aria-hidden="true" class="material-symbols-outlined ms-18 text-muted absolute left-3 pointer-events-none">search</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama cabang..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
            </label>
        </form>

        @can('master.create')
            <a href="{{ route('branches.index', ['create' => 1]) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors duration-state-change whitespace-nowrap">
                <span class="material-symbols-outlined ms-18" aria-hidden="true">add</span>
                <span class="font-label text-label-lg">Tambah Cabang</span>
            </a>
        @endcan
    </x-page-header>

    <section aria-label="Daftar cabang" class="bg-surface rounded border border-outline-variant shadow-subtle flex flex-col overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Kode</th>
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Nama Cabang</th>
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Kota</th>
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Jumlah Gudang</th>
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Jumlah Pengguna</th>
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase">Status</th>
                        <th class="px-4 py-2.5 font-label text-label-sm text-on-surface-variant uppercase text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($branches as $branch)
                        @php $dim = ! $branch->is_active; @endphp
                        <tr class="hover:bg-surface-container-low">
                            <td class="px-4 py-2.5 font-mono text-mono-sm {{ $dim ? 'text-muted' : 'text-primary' }}">{{ $branch->code }}</td>
                            <td class="px-4 py-2.5 font-label text-label-md {{ $dim ? 'text-on-surface-variant' : 'text-on-surface' }}">{{ $branch->name }}</td>
                            <td class="px-4 py-2.5 font-body text-body-sm text-on-surface-variant">{{ $branch->city ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-body text-body-sm {{ $dim ? 'text-on-surface-variant' : 'text-on-surface' }} text-right tabular-nums">{{ $branch->warehouses_count }}</td>
                            <td class="px-4 py-2.5 font-body text-body-sm {{ $dim ? 'text-on-surface-variant' : 'text-on-surface' }} text-right tabular-nums">{{ $branch->users_count }}</td>
                            <td class="px-4 py-2.5"><x-status-badge :active="$branch->is_active" /></td>
                            <td class="px-4 py-2.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    @can('master.update')
                                        <a href="{{ route('branches.index', ['edit' => $branch->id] + request()->only('search', 'page')) }}" aria-label="Edit cabang {{ $branch->name }}" class="p-1.5 rounded text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors duration-state-change">
                                            <span class="material-symbols-outlined ms-16" aria-hidden="true">edit</span>
                                        </a>
                                    @endcan
                                    <a href="{{ route('warehouses.index', ['branch_id' => $branch->id]) }}" aria-label="Lihat detail cabang {{ $branch->name }}" class="p-1.5 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                                        <span class="material-symbols-outlined ms-16" aria-hidden="true">visibility</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="7">Belum ada cabang.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$branches" label="cabang" />
    </section>

    @if ($showDrawer)
        <x-drawer :title="$editing ? 'Edit Cabang' : 'Tambah Cabang'" subtitle="Lengkapi data lokasi cabang dan penanggung jawab."
                  :action="$editing ? route('branches.update', $editing) : route('branches.store')" :method="$editing ? 'PUT' : 'POST'"
                  :close-url="route('branches.index', request()->only('search', 'page'))" form-id="branch-form">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="sm:col-span-1 flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Kode Cabang</span>
                    <input type="text" name="code" value="{{ old('code', $editing?->code) }}" required maxlength="10" placeholder="JKT" class="w-full px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary uppercase">
                    <x-error name="code" />
                </label>
                <label class="sm:col-span-2 flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Nama Cabang</span>
                    <input type="text" name="name" value="{{ old('name', $editing?->name) }}" required placeholder="Contoh: Jakarta Selatan" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="name" />
                </label>
            </div>

            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Alamat</span>
                <textarea name="address" rows="3" placeholder="Masukkan alamat lengkap kantor cabang..." class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">{{ old('address', $editing?->address) }}</textarea>
                <x-error name="address" />
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Kota</span>
                    <input type="text" name="city" value="{{ old('city', $editing?->city) }}" placeholder="Contoh: Jakarta" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="city" />
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Telepon</span>
                    <input type="tel" name="phone" value="{{ old('phone', $editing?->phone) }}" placeholder="021-5550192" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                    <x-error name="phone" />
                </label>
            </div>

            <label class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Penanggung Jawab</span>
                <select name="manager_id" class="w-full px-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="">Pilih pengguna...</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('manager_id', $editing?->manager_id) == $user->id)>{{ $user->name }} — {{ \Database\Seeders\DatabaseSeeder::ROLES[$user->roles->first()?->name] ?? 'Pengguna' }}</option>
                    @endforeach
                </select>
                <x-error name="manager_id" />
            </label>

            <div class="pt-2 border-t border-outline-variant flex items-center justify-between gap-4">
                <div class="flex flex-col">
                    <span class="font-label text-label-md text-on-surface">Status Aktif</span>
                    <span class="font-body text-body-sm text-on-surface-variant">Cabang aktif dapat digunakan untuk transaksi dan stok.</span>
                </div>
                <x-switch name="is_active" :checked="$editing?->is_active ?? true" label="Status aktif cabang" />
            </div>
        </x-drawer>
    @endif
@endsection
