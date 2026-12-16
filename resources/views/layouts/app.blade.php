@php
    // Menu sesuai docs/features.md. 'route' => null = fitur belum dibuat (tampil abu-abu).
    $menu = [
        '' => [['Dashboard', 'dashboard']],
        'Master Data' => [['Cabang', null], ['Gudang', null], ['Produk', null], ['Kategori & Satuan', null], ['Supplier', null], ['Customer', null]],
        'Persediaan' => [['Posisi Stok', null], ['Kartu Stok', null], ['Stok Masuk', null], ['Stok Keluar', null], ['Transfer Gudang', null], ['Stock Opname', null], ['Monitoring Expired', null], ['Cetak Label', null]],
        'Pembelian' => [['Purchase Order', null], ['Penerimaan Barang', null]],
        'Penjualan' => [['Sales Order', null], ['Pengiriman', null]],
        'Lainnya' => [['Approval', null], ['Laporan', null]],
        'Pengaturan' => [['Pengguna & Role', null], ['Aturan Approval', null], ['Audit Log', null], ['Pengaturan Umum', null]],
    ];
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
<div class="flex min-h-screen">
    <aside class="w-64 shrink-0 border-r border-slate-200 bg-white">
        <div class="flex h-16 items-center px-6 text-xl font-bold text-primary">{{ config('app.name') }}</div>
        <nav class="space-y-4 px-3 pb-6 text-sm" aria-label="Menu utama">
            @foreach ($menu as $group => $items)
                <div>
                    @if ($group)
                        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $group }}</p>
                    @endif
                    @foreach ($items as [$label, $route])
                        @if ($route)
                            <a href="{{ route($route) }}" @class([
                                'block rounded-md px-3 py-2',
                                'bg-primary/10 font-medium text-primary' => request()->routeIs($route),
                                'text-slate-700 hover:bg-slate-100' => ! request()->routeIs($route),
                            ])>{{ $label }}</a>
                        @else
                            <span class="block cursor-not-allowed px-3 py-2 text-slate-400" title="Segera hadir">{{ $label }}</span>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center justify-end border-b border-slate-200 bg-white px-6">
            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-sm font-semibold text-white">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                    <span class="text-left text-sm">
                        <span class="block font-medium">{{ $user->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $user->getRoleNames()->first() ?? '-' }}</span>
                    </span>
                </summary>
                <div class="absolute right-0 z-10 mt-2 w-40 rounded-md bg-white py-1 shadow-lg ring-1 ring-slate-200">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-slate-50">Keluar</button>
                    </form>
                </div>
            </details>
        </header>

        <main class="p-6">
            <h1 class="mb-6 text-2xl font-semibold">{{ $title ?? 'Dashboard' }}</h1>
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
