<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Masuk' }} · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="hidden flex-col justify-between bg-gradient-to-br from-primary to-primary-dark p-12 text-white lg:flex">
        <div class="text-2xl font-bold">{{ config('app.name') }}</div>
        <div>
            <h1 class="text-3xl font-semibold leading-tight">Kelola stok multi cabang &amp; gudang dalam satu sistem</h1>
            <p class="mt-3 text-blue-100">Stok masuk/keluar, transfer, stock opname, PO, SO, dan approval.</p>
        </div>
        <div class="text-sm text-blue-200">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
    </div>

    <main class="flex items-center justify-center p-6">
        <div class="w-full max-w-sm rounded-lg bg-white p-8 shadow-sm ring-1 ring-slate-200">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
