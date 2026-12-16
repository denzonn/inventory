@extends('layouts.app', ['title' => 'Pengguna & Role'])

{{-- Desain: public/html/inventra_pengguna_role.html --}}
@section('content')
    @php
        $roleLabels = \Database\Seeders\DatabaseSeeder::ROLES;
        $tab = $errors->any() && $showForm ? 'pengguna' : $tab;
        $tabOn = 'bg-primary-container text-primary';
        $tabOff = 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface';
        $formRoles = old('roles', $editing?->roles->pluck('name')->all() ?? []);
        $formBranches = array_map('intval', old('branch_ids', $editing?->branches->pluck('id')->all() ?? []));
        $formWarehouses = array_map('intval', old('warehouse_ids', $editing?->warehouses->pluck('id')->all() ?? []));
        $fieldInput = 'w-full rounded border border-outline bg-surface px-2.5 py-1.5 font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
    @endphp

    <x-page-header class="items-start" title="Pengguna & Role" :breadcrumbs="['Pengaturan' => null, 'Pengguna & Role' => null]"
                   description="Kelola akun pengguna, hak akses cabang serta gudang, dan matriks izin per role.">
        @can('pengaturan.create')
            <a href="{{ route('users.index', ['create' => 1]) }}" id="btn-add-user" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:opacity-95 transition-opacity duration-state-change shadow-subtle shrink-0">
                <span class="material-symbols-outlined icon-18" aria-hidden="true">person_add</span>
                <span class="font-label text-label-lg">Tambah Pengguna</span>
            </a>
        @endcan
    </x-page-header>

    <div class="flex items-center gap-2 border-b border-outline-variant pb-2" role="tablist" aria-label="Tab Pengguna dan Role" data-tabs>
        @foreach (['pengguna' => ['group', 'Pengguna', $users->total()], 'role' => ['admin_panel_settings', 'Role', $roles->count()]] as $key => [$icon, $label, $count])
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" data-tab-target="panel-{{ $key }}" data-on="{{ $tabOn }}" data-off="{{ $tabOff }}" class="main-tab inline-flex items-center gap-2 px-3.5 py-1.5 rounded transition-colors duration-state-change {{ $tab === $key ? $tabOn : $tabOff }}">
                <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $icon }}</span>
                <span class="font-label text-label-lg">{{ $label }}</span>
                <span class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-full {{ $tab === $key ? 'bg-surface text-primary' : 'bg-surface-container text-on-surface-variant' }} tabular-nums">
                    <span class="font-label text-label-sm">{{ $count }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- TAB PENGGUNA --}}
    <div id="panel-pengguna" @if ($tab !== 'pengguna') hidden @endif class="flex flex-col lg:flex-row gap-4 items-start">
        <section aria-label="Daftar Pengguna" class="flex-1 min-w-0 w-full bg-surface border border-outline-variant rounded-lg shadow-subtle overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container-low border-b border-outline-variant">
                        <tr>
                            @foreach (['Nama', 'Email', 'Role', 'Akses Cabang', 'Akses Gudang', 'Login Terakhir', 'Status'] as $heading)
                                <th class="px-1.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">{{ $heading }}</th>
                            @endforeach
                            <th class="px-1.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @foreach ($users as $user)
                            @php
                                $isAdmin = $user->hasRole('super-admin');
                                $color = $isAdmin ? 'bg-primary-container text-on-primary-container' : 'bg-secondary-container text-on-secondary-container';
                                $initials = collect(explode(' ', $user->name))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
                                $isEditing = $editing?->id === $user->id;
                            @endphp
                            <tr class="{{ $isEditing ? 'bg-primary-container/30' : 'hover:bg-surface-container-low transition-colors duration-state-change' }}">
                                <td class="px-1.5 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-7 h-7 rounded-full {{ $color }} inline-flex items-center justify-center shrink-0">
                                            <span class="font-label text-label-sm">{{ $initials }}</span>
                                        </span>
                                        <span class="font-label text-label-md text-on-surface">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-on-surface-variant">{{ $user->email }}</td>
                                <td class="px-1.5 py-2.5">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($user->roles as $role)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $color }}">
                                                <span class="font-label text-label-sm">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-on-surface">
                                    {{ $isAdmin || ($branchCount > 0 && $user->branches->count() === $branchCount) ? 'Semua' : ($user->branches->count() > 2 ? $user->branches->count().' Cabang' : ($user->branches->pluck('name')->join(', ') ?: '—')) }}
                                </td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-on-surface">
                                    {{ $isAdmin ? 'Semua' : ($user->warehouses->isNotEmpty() ? $user->warehouses->count().' Gudang' : ($user->branches->isNotEmpty() ? 'Semua di cabang' : '—')) }}
                                </td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-muted tabular-nums">{{ $user->last_login_at?->translatedFormat('d M, H:i') ?? '—' }}</td>
                                <td class="px-1.5 py-2.5"><x-status-badge :active="$user->is_active" /></td>
                                <td class="px-1.5 py-2.5 text-right">
                                    @can('pengaturan.update')
                                        <a href="{{ route('users.index', ['edit' => $user->id] + request()->only('page')) }}" class="edit-user-btn inline-flex items-center justify-center w-7 h-7 rounded {{ $isEditing ? 'text-primary hover:bg-primary-container' : 'text-on-surface-variant hover:bg-surface-container' }}" aria-label="Edit {{ $user->name }}">
                                            <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <x-pagination :paginator="$users" label="pengguna" />
            @endif
        </section>

        @if ($showForm)
            <aside id="user-drawer" aria-label="Form Pengguna" class="w-full lg:w-[320px] shrink-0 bg-surface border border-outline-variant rounded-lg shadow-dropdown flex flex-col">
                <div class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-2">
                    <h2 class="font-headline text-headline-sm text-on-surface">{{ $editing ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h2>
                    <a href="{{ route('users.index') }}" id="btn-close-user-drawer" aria-label="Tutup form pengguna" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">close</span>
                    </a>
                </div>

                <form id="user-form" method="POST" action="{{ $editing ? route('users.update', $editing) : route('users.store') }}" class="p-4 flex flex-col gap-3">
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <label class="flex flex-col gap-1">
                        <span class="font-label text-label-md text-on-surface">Nama</span>
                        <input type="text" name="name" required value="{{ old('name', $editing?->name) }}" class="{{ $fieldInput }}">
                        <x-error name="name" />
                    </label>

                    <label class="flex flex-col gap-1">
                        <span class="font-label text-label-md text-on-surface">Email</span>
                        <input type="email" name="email" required value="{{ old('email', $editing?->email) }}" class="{{ $fieldInput }}">
                        <x-error name="email" />
                    </label>

                    <label class="flex flex-col gap-1">
                        <span class="font-label text-label-md text-on-surface">Password</span>
                        <input type="password" name="password" autocomplete="new-password" @required(! $editing) placeholder="{{ $editing ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" class="{{ $fieldInput }}">
                        <x-error name="password" />
                    </label>

                    <div class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-on-surface">Role (Multi)</span>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach ($roles as $role)
                                @continue($role->name === 'super-admin' && ! auth()->user()->isSuperAdmin())
                                <label class="inline-flex items-center gap-1.5 font-body text-body-sm text-on-surface">
                                    <input type="checkbox" name="roles[]" value="{{ $role->name }}" @checked(in_array($role->name, $formRoles, true)) class="rounded border-outline text-primary focus:ring-primary">
                                    <span>{{ $roleLabels[$role->name] ?? $role->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-error name="roles" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-on-surface">Akses Cabang (Multi)</span>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($branches as $branch)
                                <label class="inline-flex items-center gap-1.5 font-body text-body-sm text-on-surface">
                                    <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array($branch->id, $formBranches, true)) class="branch-check rounded border-outline text-primary focus:ring-primary">
                                    <span>{{ $branch->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-error name="branch_ids" />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <span class="font-label text-label-md text-on-surface">Akses Gudang (sesuai cabang)</span>
                        <div class="flex flex-col gap-1.5 bg-surface-container-low border border-outline-variant rounded p-2.5" id="warehouse-access-list">
                            @foreach ($branches as $branch)
                                @foreach ($branch->warehouses as $warehouse)
                                    <label class="wh-option inline-flex items-center gap-1.5 font-body text-body-sm text-on-surface" data-branch="{{ $branch->id }}" @if (! in_array($branch->id, $formBranches, true)) hidden @endif>
                                        <input type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}" @checked(in_array($warehouse->id, $formWarehouses, true)) class="rounded border-outline text-primary focus:ring-primary">
                                        <span>{{ $warehouse->name }} ({{ $branch->name }})</span>
                                    </label>
                                @endforeach
                            @endforeach
                            <span class="font-body text-body-sm text-muted">Kosongkan = semua gudang di cabang terpilih.</span>
                        </div>
                        <x-error name="warehouse_ids" />
                    </div>

                    <label class="flex flex-col gap-1">
                        <span class="font-label text-label-md text-on-surface">Status</span>
                        <select name="is_active" class="{{ $fieldInput }}">
                            <option value="1" @selected((string) old('is_active', (int) ($editing?->is_active ?? true)) === '1')>Aktif</option>
                            <option value="0" @selected((string) old('is_active', (int) ($editing?->is_active ?? true)) === '0')>Nonaktif</option>
                        </select>
                    </label>
                </form>

                <div class="px-4 py-3 border-t border-outline-variant bg-surface-container-low rounded-b-lg flex items-center justify-end gap-2">
                    <a href="{{ route('users.index') }}" id="btn-cancel-user-drawer" class="px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container">
                        <span class="font-label text-label-md">Batal</span>
                    </a>
                    <button type="submit" form="user-form" class="px-4 py-1.5 rounded bg-primary text-on-primary hover:opacity-95 shadow-subtle">
                        <span class="font-label text-label-md">Simpan</span>
                    </button>
                </div>
            </aside>
        @endif
    </div>

    {{-- TAB ROLE --}}
    <div id="panel-role" @if ($tab !== 'role') hidden @endif class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <section aria-label="Daftar Role" class="lg:col-span-4 bg-surface border border-outline-variant rounded-lg shadow-subtle p-3 flex flex-col gap-1.5">
            <h2 class="font-headline text-headline-sm text-on-surface px-2 py-1">Daftar Role</h2>
            @foreach ($roles as $role)
                @php $isSel = $selectedRole?->id === $role->id; @endphp
                <a href="{{ route('users.index', ['tab' => 'role', 'role' => $role->id]) }}" class="role-item text-left px-3 py-2.5 rounded flex items-center justify-between gap-2 {{ $isSel ? 'bg-primary-container text-primary' : 'text-on-surface hover:bg-surface-container' }}">
                    <span class="font-label text-label-md">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                    <span class="font-label text-label-sm {{ $isSel ? '' : 'text-muted' }} tabular-nums">{{ $role->users_count }} user</span>
                </a>
            @endforeach
        </section>

        @if ($selectedRole)
            @php
                $isSuper = $selectedRole->name === 'super-admin';
                $granted = $selectedRole->permissions->pluck('name')->all();
                $canEdit = ! $isSuper && auth()->user()->can('pengaturan.update');
            @endphp
            <section aria-label="Matriks Hak Akses" class="lg:col-span-8 bg-surface border border-outline-variant rounded-lg shadow-subtle overflow-hidden">
                <form method="POST" action="{{ route('users.roles.update', $selectedRole) }}">
                    @csrf @method('PUT')
                    <div class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-2">
                        <h2 id="matrix-role-title" class="font-headline text-headline-sm text-on-surface">Hak Akses: {{ $roleLabels[$selectedRole->name] ?? $selectedRole->name }}</h2>
                        @if ($canEdit)
                            <button type="submit" class="px-3 py-1.5 rounded bg-primary text-on-primary shadow-subtle">
                                <span class="font-label text-label-md">Simpan Hak Akses</span>
                            </button>
                        @elseif ($isSuper)
                            <span class="font-body text-body-sm text-muted">Super Admin selalu punya semua hak akses</span>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface-container-low border-b border-outline-variant">
                                <tr>
                                    <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Modul</th>
                                    @foreach (\App\Enums\PermissionModule::ACTIONS as $label)
                                        <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-center">{{ $label }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant" id="permission-matrix-body">
                                @foreach ($modules as $module)
                                    <tr>
                                        <td class="px-3 py-2.5 font-label text-label-md text-on-surface">{{ $module->label() }}</td>
                                        @foreach (array_keys(\App\Enums\PermissionModule::ACTIONS) as $action)
                                            @php $perm = $module->permission($action); @endphp
                                            <td class="px-3 py-2.5 text-center">
                                                <input type="checkbox" name="permissions[]" value="{{ $perm }}" aria-label="{{ $module->label() }} {{ $action }}" @checked($isSuper || in_array($perm, $granted, true)) @disabled(! $canEdit) class="rounded border-outline text-primary">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        // Akses gudang mengikuti cabang yang dicentang
        function filterWarehouses() {
            var active = Array.from(document.querySelectorAll('.branch-check:checked')).map(function (c) { return c.value; });
            document.querySelectorAll('.wh-option').forEach(function (opt) {
                var show = active.indexOf(opt.getAttribute('data-branch')) !== -1;
                opt.hidden = !show;
                if (!show) opt.querySelector('input').checked = false;
            });
        }
        document.querySelectorAll('.branch-check').forEach(function (chk) { chk.addEventListener('change', filterWarehouses); });
    })();
</script>
@endpush
