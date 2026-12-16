@extends('layouts.app', ['title' => 'Laporan', 'mainClass' => 'flex-1 p-6 flex flex-col gap-6'])

{{-- Desain: public/html/inventra_laporan.html --}}
@section('content')
    <!-- Page Header & Search Reports -->
    <x-page-header title="Laporan" :breadcrumbs="['Laporan' => null]" description="Pilih laporan persediaan atau transaksi operasional untuk dianalisis dan diekspor.">
        <label class="relative flex items-center w-full sm:w-72">
            <span class="sr-only font-label text-label-md">Cari laporan</span>
            <span aria-hidden="true" class="material-symbols-outlined icon-18 text-muted absolute left-3 pointer-events-none">search</span>
            <input id="report-search" type="search" placeholder="Cari laporan..." class="w-full pl-9 pr-3 py-2 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary shadow-subtle">
        </label>
    </x-page-header>

    <!-- Laporan Favorit Row -->
    <section aria-label="Laporan Favorit" class="flex flex-col gap-3">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined icon-18 text-status-pending" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">star</span>
            <h2 class="font-headline text-headline-sm text-on-surface">Laporan Favorit</h2>
        </div>

        @if ($favorites)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
                @foreach ($favorites as $slug)
                    @php $report = $catalog[$slug]; @endphp
                    <article class="bg-surface border border-outline-variant rounded-lg p-4 shadow-subtle flex items-center justify-between gap-3 h-full">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded {{ $report['iconClass'] }} flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined icon-20" aria-hidden="true">{{ $report['icon'] }}</span>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <h3 class="font-headline text-headline-sm text-on-surface truncate">{{ $report['title'] }}</h3>
                                <p class="font-body text-body-sm text-on-surface-variant truncate">{{ $report['short'] }}</p>
                            </div>
                        </div>
                        <a href="{{ $report['url'] }}" class="inline-flex items-center gap-1 text-primary hover:underline shrink-0">
                            <span class="font-label text-label-md">Buka</span>
                            <span class="material-symbols-outlined icon-16" aria-hidden="true">arrow_forward</span>
                        </a>
                    </article>
                @endforeach
            </div>
        @else
            <p class="font-body text-body-sm text-muted">Belum ada laporan favorit. Klik ikon bintang pada kartu laporan untuk menambahkannya.</p>
        @endif
    </section>

    @foreach (['persediaan' => ['Persediaan', 'md:grid-cols-2 lg:grid-cols-3'], 'transaksi' => ['Transaksi', 'md:grid-cols-2']] as $group => [$label, $grid])
        @php $reports = $catalog->where('group', $group); @endphp
        <!-- Group: {{ $label }} -->
        <section aria-label="Laporan {{ $label }}" class="flex flex-col gap-3 report-group">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-headline text-headline-md text-on-surface">{{ $label }}</h2>
                <span class="font-label text-label-md text-muted tabular-nums">{{ $reports->count() }} laporan</span>
            </div>

            <div class="grid grid-cols-1 {{ $grid }} gap-4 items-stretch">
                @foreach ($reports as $slug => $report)
                    @php $favorite = in_array($slug, $favorites, true); @endphp
                    <article class="report-card bg-surface border border-outline-variant rounded-lg p-4 shadow-subtle flex flex-col justify-between gap-4 h-full" data-search="{{ $report['search'] }}">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded {{ $report['iconClass'] }} flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined icon-20" aria-hidden="true">{{ $report['icon'] }}</span>
                            </div>
                            <div class="flex flex-col gap-1 min-w-0">
                                <h3 class="font-headline text-headline-sm text-on-surface">{{ $report['title'] }}</h3>
                                <p class="font-body text-body-sm text-on-surface-variant">{{ $report['description'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-3 border-t border-outline-variant">
                            <div class="flex items-center gap-1.5">
                                <form method="POST" action="{{ route('reports.favorite', $slug) }}">
                                    @csrf
                                    <button type="submit" aria-pressed="{{ $favorite ? 'true' : 'false' }}" aria-label="{{ $favorite ? 'Hapus dari' : 'Tambah ke' }} Laporan Favorit" title="{{ $favorite ? 'Hapus dari' : 'Tambah ke' }} favorit" class="inline-flex items-center justify-center w-6 h-6 rounded {{ $favorite ? 'text-status-pending' : 'text-muted' }} hover:bg-surface-container">
                                        <span class="material-symbols-outlined icon-16" @if ($favorite) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">star</span>
                                    </button>
                                </form>
                                <span class="font-label text-label-sm text-muted">{{ $report['tag'] }}</span>
                            </div>
                            <a href="{{ $report['url'] }}" class="inline-flex items-center gap-1 text-primary hover:underline">
                                <span class="font-label text-label-md">Buka</span>
                                <span class="material-symbols-outlined icon-16" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
@endsection

@push('scripts')
    <script>
        (function () {
            const searchInput = document.getElementById('report-search');
            searchInput?.addEventListener('input', function () {
                const q = searchInput.value.trim().toLowerCase();
                document.querySelectorAll('.report-card').forEach(function (card) {
                    const hay = (card.getAttribute('data-search') || '') + ' ' + card.textContent.toLowerCase();
                    card.hidden = q !== '' && !hay.includes(q);
                });
            });
        })();
    </script>
@endpush
