@php
    /*
     * App shell = salinan public/html/inventra_dashboard.html (aside + header).
     * Menu: [label, icon, route name]. Link aktif otomatis kalau route sudah terdaftar (Route::has),
     * kalau belum tampil abu-abu. Item aktif = request()->routeIs('{prefix}.*').
     */
    $menu = [
        'Master Data' => [
            ['Cabang', 'store', 'branches.index'],
            ['Gudang', 'warehouse', 'warehouses.index'],
            ['Produk', 'package_2', 'products.index'],
            ['Kategori & Satuan', 'category', 'categories.index'],
            ['Supplier', 'local_shipping', 'suppliers.index'],
            ['Customer', 'groups', 'customers.index'],
        ],
        'Persediaan' => [
            ['Posisi Stok', 'inventory', 'stocks.index'],
            ['Kartu Stok', 'list_alt', 'stock-cards.index'],
            ['Stok Masuk', 'move_to_inbox', 'stock-ins.index'],
            ['Stok Keluar', 'outbox', 'stock-outs.index'],
            ['Transfer Gudang', 'swap_horiz', 'transfers.index'],
            ['Stock Opname', 'fact_check', 'stock-opnames.index'],
            ['Monitoring Expired', 'event_busy', 'expiry.index'],
            ['Cetak Label', 'qr_code_2', 'labels.index'],
        ],
        'Pembelian' => [
            ['Purchase Order', 'shopping_cart', 'purchase-orders.index'],
            ['Penerimaan Barang', 'assignment_returned', 'goods-receipts.index'],
        ],
        'Penjualan' => [
            ['Sales Order', 'receipt_long', 'sales-orders.index'],
            ['Pengiriman', 'delivery_truck_speed', 'deliveries.index'],
        ],
    ];
    $settingsMenu = [
        ['Pengguna & Role', 'manage_accounts', 'users.index'],
        ['Aturan Approval', 'rule', 'approval-rules.index'],
        ['Audit Log', 'history', 'audit-logs.index'],
        ['Pengaturan Umum', 'settings', 'settings.index'],
    ];
    $isActive = fn (string $route) => request()->routeIs($route, \Illuminate\Support\Str::beforeLast($route, '.').'.*');
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
    $pendingApprovals = $pendingApprovals ?? 0; // view composer di AppServiceProvider
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-background text-on-background font-body antialiased">
<div id="app-shell" class="min-h-screen flex bg-background text-on-background">

    <aside id="sidebar" class="print:hidden min-h-screen w-64 shrink-0 bg-surface border-r border-outline-variant flex flex-col transition-all duration-surface-enter ease-surface-enter">
        <div class="h-16 px-4 border-b border-outline-variant flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-subtle">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">inventory_2</span>
                </div>
                <div class="sidebar-label flex flex-col min-w-0">
                    <span class="font-headline text-headline-sm text-on-surface leading-tight">{{ config('app.name') }}</span>
                    <span class="font-label text-label-sm text-on-secondary-container leading-tight">Sistem Inventori</span>
                </div>
            </a>
            <button id="sidebar-toggle" type="button" aria-label="Perkecil atau perluas sidebar" aria-expanded="true" class="inline-flex items-center justify-center w-9 h-9 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change shrink-0">
                <span id="sidebar-toggle-icon" class="material-symbols-outlined ms-18" aria-hidden="true">dock_to_left</span>
            </button>
        </div>

        <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-4 flex flex-col gap-3">
            <div class="flex flex-col gap-0.5">
                <a href="{{ route('dashboard') }}" @class([
                    'nav-link flex items-center gap-2.5 px-3 py-2 rounded transition-colors duration-state-change',
                    'is-active bg-primary-container text-primary shadow-subtle' => request()->routeIs('dashboard'),
                    'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' => ! request()->routeIs('dashboard'),
                ])>
                    <span class="material-symbols-outlined ms-18 shrink-0" aria-hidden="true">dashboard</span>
                    <span class="sidebar-label font-label text-label-lg truncate">Dashboard</span>
                </a>
            </div>

            @foreach ($menu as $group => $items)
                <div class="flex flex-col gap-1" data-menu-group>
                    <button type="button" class="group-toggle flex items-center justify-between px-3 py-1.5 rounded text-muted hover:text-on-surface transition-colors duration-state-change" aria-expanded="true">
                        <span class="sidebar-label font-label text-label-sm uppercase tracking-wider">{{ $group }}</span>
                        <span class="sidebar-label material-symbols-outlined ms-16 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="group-items flex flex-col gap-0.5 border-l border-outline-variant ml-4 pl-2">
                        @foreach ($items as [$label, $icon, $route])
                            @include('layouts.partials.nav-item', ['sub' => true])
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex flex-col gap-0.5 border-t border-outline-variant pt-3">
                @if (Route::has('approvals.index'))
                    <a href="{{ route('approvals.index') }}" @class([
                        'nav-link flex items-center justify-between gap-2 px-3 py-2 rounded transition-colors duration-state-change',
                        'is-active bg-primary-container text-primary shadow-subtle' => $isActive('approvals.index'),
                        'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' => ! $isActive('approvals.index'),
                    ])>
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <span class="material-symbols-outlined ms-18 shrink-0" aria-hidden="true">verified_user</span>
                            <span class="sidebar-label font-label text-label-lg truncate">Approval</span>
                        </div>
                        @if ($pendingApprovals > 0)
                            <span role="status" aria-label="{{ $pendingApprovals }} menunggu persetujuan" class="sidebar-label inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-badge-danger text-on-badge-danger tabular-nums shrink-0">
                                <span class="font-label text-label-sm">{{ $pendingApprovals }}</span>
                            </span>
                        @endif
                    </a>
                @else
                    @include('layouts.partials.nav-item', ['label' => 'Approval', 'icon' => 'verified_user', 'route' => 'approvals.index', 'sub' => false])
                @endif
                @include('layouts.partials.nav-item', ['label' => 'Laporan', 'icon' => 'bar_chart', 'route' => 'reports.index', 'sub' => false])
            </div>

            <div class="flex flex-col gap-1 border-t border-outline-variant pt-3" data-menu-group>
                <button type="button" class="group-toggle flex items-center justify-between px-3 py-1.5 rounded text-muted hover:text-on-surface transition-colors duration-state-change" aria-expanded="true">
                    <span class="sidebar-label font-label text-label-sm uppercase tracking-wider">Pengaturan</span>
                    <span class="sidebar-label material-symbols-outlined ms-16 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
                </button>
                <div class="group-items flex flex-col gap-0.5 border-l border-outline-variant ml-4 pl-2">
                    @foreach ($settingsMenu as [$label, $icon, $route])
                        @include('layouts.partials.nav-item', ['sub' => true])
                    @endforeach
                </div>
            </div>
        </nav>

        <div class="px-4 py-3 border-t border-outline-variant bg-surface-container-low flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full bg-status-approved shrink-0" aria-hidden="true"></span>
                <span class="sidebar-label font-label text-label-sm text-on-surface-variant truncate">Sinkronisasi Aktif</span>
            </div>
            <span class="sidebar-label font-mono text-mono-sm text-muted shrink-0">v1.0</span>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col min-h-screen">
        <header class="print:hidden sticky top-0 z-20 h-16 bg-surface border-b border-outline-variant px-4 flex items-center justify-between gap-3 shrink-0 min-w-0">
            <div class="flex items-center gap-2 min-w-0">
                {{-- Branch switcher & warehouse filter: diisi di Fase 1 (partial layouts.partials.context-switcher) --}}
                @includeIf('layouts.partials.context-switcher')
            </div>

            <div class="flex items-center gap-2.5 min-w-0 shrink-0">
                <form method="GET" action="{{ Route::has('products.index') ? route('products.index') : '#' }}" class="relative flex items-center w-64">
                    <label for="global-search" class="font-label text-label-md sr-only">Pencarian global atau scan barcode</label>
                    <span aria-hidden="true" class="material-symbols-outlined ms-18 text-muted absolute left-3 pointer-events-none">search</span>
                    <input id="global-search" name="search" type="search" value="{{ request()->routeIs('products.index') ? request('search') : '' }}" placeholder="Cari SKU, produk, atau barcode..." class="w-full pl-9 pr-9 py-1.5 rounded border border-outline bg-surface-container-low text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
                    <span aria-hidden="true" class="material-symbols-outlined ms-18 text-on-surface-variant absolute right-3 pointer-events-none">barcode_scanner</span>
                </form>

                @includeIf('layouts.partials.notifications')

                <div class="relative pl-2 border-l border-outline-variant shrink-0" data-dropdown>
                    <button type="button" aria-haspopup="menu" aria-expanded="false" class="dropdown-trigger inline-flex items-center gap-2 px-1.5 py-1 rounded hover:bg-surface-container-low transition-colors duration-state-change">
                        <div role="img" aria-label="{{ $user->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-container text-on-primary-container font-label border border-outline-variant shrink-0">
                            <span class="font-label text-label-md">{{ $initials }}</span>
                        </div>
                        <div class="hidden xl:flex flex-col text-left">
                            <span class="font-label text-label-md text-on-surface leading-tight">{{ $user->name }}</span>
                            <span class="font-label text-label-sm text-muted leading-tight">{{ \Database\Seeders\DatabaseSeeder::ROLES[$user->getRoleNames()->first()] ?? '-' }}</span>
                        </div>
                        <span class="material-symbols-outlined ms-16 text-on-surface-variant shrink-0" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="dropdown-menu hidden right-0 absolute mt-1.5 w-48 rounded bg-surface border border-outline-variant shadow-dropdown py-1 z-30" role="menu">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem" class="w-full flex items-center gap-2 px-3 py-2 text-body-sm text-status-rejected hover:bg-status-rejected-bg">
                                <span class="material-symbols-outlined ms-16" aria-hidden="true">logout</span>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="{{ $mainClass ?? 'flex-1 p-6 flex flex-col gap-5' }}">
            @if (session('status'))
                <div role="status" class="flex items-center gap-2 px-4 py-3 rounded border border-status-approved/30 bg-status-approved-bg text-status-approved text-body-sm">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">check_circle</span>{{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="flex items-center gap-2 px-4 py-3 rounded border border-status-rejected/30 bg-status-rejected-bg text-status-rejected text-body-sm">
                    <span class="material-symbols-outlined ms-18" aria-hidden="true">error</span>{{ session('error') }}
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
