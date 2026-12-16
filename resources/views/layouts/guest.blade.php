{{-- Salinan public/html/inventra_masuk.html (panel brand kiri + kartu kanan) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Masuk' }} — {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background text-on-background font-body antialiased">
  <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">

    <aside class="lg:col-span-5 bg-gradient-to-br from-primary to-on-primary-container text-on-primary p-10 flex flex-col justify-between relative overflow-hidden">
      <!-- Subtle Geometric Grid Backdrop -->
      <svg class="absolute inset-0 w-full h-full opacity-10 pointer-events-none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <pattern id="grid-pattern" width="40" height="40" patternUnits="userSpaceOnUse">
            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1"></path>
          </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#grid-pattern)"></rect>
      </svg>

      <!-- Brand Logo -->
      <div class="relative z-10 flex items-center gap-3">
        <div class="w-10 h-10 rounded bg-surface text-primary flex items-center justify-center shadow-subtle shrink-0">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
            <path d="m3.3 7 8.7 5 8.7-5"></path>
            <path d="M12 22V12"></path>
          </svg>
        </div>
        <div class="flex flex-col">
          <span class="font-headline text-headline-md text-on-primary leading-tight">{{ config('app.name') }}</span>
          <span class="font-label text-label-sm text-primary-container leading-tight">Sistem Manajemen Inventori</span>
        </div>
      </div>

      <!-- Tagline & Subtle Warehouse / Boxes Illustration -->
      <div class="relative z-10 flex flex-col gap-8 my-auto py-8">
        <div class="flex flex-col gap-3">
          <h1 class="font-headline text-headline-lg text-on-primary text-balance">
            Kelola stok multi cabang &amp; gudang dalam satu sistem
          </h1>
          <p class="font-body text-body-md text-primary-container text-pretty max-w-md">
            Pantau posisi persediaan, proses approval lintas cabang, hingga pelacakan barang masuk dan keluar secara akurat.
          </p>
        </div>

        <!-- Subtle Warehouse & Boxes Illustration -->
        <div class="w-full max-w-sm" aria-hidden="true">
          <svg viewBox="0 0 360 210" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto">
            <!-- Base Floor Line -->
            <line x1="16" y1="190" x2="344" y2="190" stroke="#EFF6FF" stroke-opacity="0.35" stroke-width="2" stroke-linecap="round"></line>

            <!-- Warehouse Building Frame -->
            <path d="M40 190V82L180 28L320 82V190" stroke="#EFF6FF" stroke-opacity="0.3" stroke-width="2" stroke-linejoin="round"></path>
            <path d="M68 92H292" stroke="#EFF6FF" stroke-opacity="0.2" stroke-width="1.5" stroke-dasharray="4 4"></path>

            <!-- Left Storage Rack -->
            <rect x="64" y="102" width="104" height="88" rx="4" stroke="#EFF6FF" stroke-opacity="0.35" stroke-width="1.5" fill="#FFFFFF" fill-opacity="0.04"></rect>
            <line x1="64" y1="146" x2="168" y2="146" stroke="#EFF6FF" stroke-opacity="0.35" stroke-width="1.5"></line>

            <!-- Boxes on Rack -->
            <rect x="76" y="114" width="34" height="26" rx="3" fill="#FFFFFF" fill-opacity="0.18" stroke="#EFF6FF" stroke-opacity="0.5" stroke-width="1.5"></rect>
            <line x1="88" y1="114" x2="88" y2="123" stroke="#EFF6FF" stroke-opacity="0.6" stroke-width="1.5"></line>
            <rect x="118" y="118" width="38" height="22" rx="3" fill="#0D9488" fill-opacity="0.55" stroke="#F0FDFA" stroke-opacity="0.6" stroke-width="1.5"></rect>

            <rect x="76" y="156" width="42" height="28" rx="3" fill="#FFFFFF" fill-opacity="0.14" stroke="#EFF6FF" stroke-opacity="0.45" stroke-width="1.5"></rect>
            <rect x="124" y="160" width="32" height="24" rx="3" fill="#FFFFFF" fill-opacity="0.22" stroke="#EFF6FF" stroke-opacity="0.55" stroke-width="1.5"></rect>

            <!-- Foreground Stacked Pallets & Boxes (Right) -->
            <rect x="196" y="178" width="112" height="8" rx="2" fill="#FFFFFF" fill-opacity="0.25"></rect>
            <rect x="202" y="138" width="48" height="36" rx="4" fill="#FFFFFF" fill-opacity="0.2" stroke="#EFF6FF" stroke-opacity="0.65" stroke-width="1.5"></rect>
            <line x1="220" y1="138" x2="220" y2="150" stroke="#EFF6FF" stroke-opacity="0.7" stroke-width="1.5"></line>
            <rect x="256" y="144" width="44" height="30" rx="4" fill="#0D9488" fill-opacity="0.65" stroke="#F0FDFA" stroke-opacity="0.75" stroke-width="1.5"></rect>

            <!-- Top Stacked Box -->
            <rect x="224" y="98" width="46" height="34" rx="4" fill="#FFFFFF" fill-opacity="0.26" stroke="#EFF6FF" stroke-opacity="0.75" stroke-width="1.5"></rect>
            <line x1="242" y1="98" x2="242" y2="110" stroke="#EFF6FF" stroke-opacity="0.8" stroke-width="1.5"></line>

            <!-- Subtle Verification Check Badge -->
            <circle cx="294" cy="96" r="14" fill="#0D9488" stroke="#F0FDFA" stroke-width="1.5"></circle>
            <path d="M288 96L292 100L300 92" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
          </svg>
        </div>
      </div>

      <!-- Brand Panel Footer Note -->
      <div class="relative z-10 flex items-center gap-4 text-primary-container">
        <span class="font-label text-label-md">Multi-Cabang</span>
        <span aria-hidden="true">•</span>
        <span class="font-label text-label-md">Multi-Gudang</span>
        <span aria-hidden="true">•</span>
        <span class="font-label text-label-md">Real-Time</span>
      </div>
    </aside>

    <main class="lg:col-span-7 bg-background p-8 flex flex-col items-center justify-between min-h-screen">
      <div class="w-full" aria-hidden="true"></div>

      <section aria-label="{{ $title ?? 'Masuk' }}" class="w-full max-w-md bg-surface rounded-lg border border-outline-variant shadow-card p-8 flex flex-col gap-6">
        @if (session('status'))
          <div role="status" class="flex items-center gap-2 px-3 py-2 rounded border border-status-approved/30 bg-status-approved-bg text-status-approved text-body-sm">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">check_circle</span>{{ session('status') }}
          </div>
        @endif
        @yield('content')
      </section>

      <footer class="w-full text-center pt-6">
        <p class="font-label text-label-sm text-muted">
          © {{ date('Y') }} {{ config('app.name') }}. Seluruh hak cipta dilindungi. • Versi 1.0
        </p>
      </footer>
    </main>

  </div>
  @stack('scripts')
</body>
</html>
