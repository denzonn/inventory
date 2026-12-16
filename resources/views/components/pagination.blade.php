{{--
    Footer pagination tabel.
    variant "full"    : "Menampilkan 1–6 dari 12 {label}" + Sebelumnya/angka/Berikutnya (inventra_master_cabang / _produk)
    variant "compact" : "Halaman 1 dari 1" + panah (inventra_master_supplier / _customer)
    variant "arrows"  : "Menampilkan 1–7 dari 32 {label}" + panah & angka (inventra_purchase_order / _posisi_stok)
--}}
@props(['paginator', 'label' => 'data', 'variant' => 'full'])
@php
    $btn = 'px-2.5 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low font-label text-label-md';
    $start = max(1, $paginator->currentPage() - 2);
    $end = min($paginator->lastPage(), $start + 4);
@endphp
@if ($variant === 'compact' || $variant === 'arrows')
    <div class="px-5 py-3 border-t border-outline-variant flex items-center justify-between gap-4">
        <span class="font-body text-body-sm text-muted tabular-nums">
            @if ($variant === 'arrows')
                Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ number_format($paginator->total(), 0, ',', '.') }} {{ $label }}
            @else
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            @endif
        </span>
        <div class="inline-flex items-center gap-1">
            @foreach ([['chevron_left', $paginator->previousPageUrl(), 'Halaman sebelumnya'], null, ['chevron_right', $paginator->nextPageUrl(), 'Halaman berikutnya']] as $item)
                @if ($item === null)
                    @for ($page = $start; $page <= $end; $page++)
                        @if ($page === $paginator->currentPage())
                            <span aria-current="page" class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded bg-primary text-on-primary"><span class="font-label text-label-md tabular-nums">{{ $page }}</span></span>
                        @else
                            <a href="{{ $paginator->url($page) }}" class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded border border-outline-variant bg-surface text-on-surface hover:bg-surface-container-low"><span class="font-label text-label-md tabular-nums">{{ $page }}</span></a>
                        @endif
                    @endfor
                @elseif ($item[1])
                    <a href="{{ $item[1] }}" aria-label="{{ $item[2] }}" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface text-on-surface hover:bg-surface-container-low">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">{{ $item[0] }}</span>
                    </a>
                @else
                    <button type="button" disabled aria-label="{{ $item[2] }}" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low text-muted cursor-not-allowed">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">{{ $item[0] }}</span>
                    </button>
                @endif
            @endforeach
        </div>
    </div>
@else
    <div class="px-4 py-3 border-t border-outline-variant bg-surface flex flex-wrap items-center justify-between gap-3">
        <span class="font-body text-body-sm text-on-surface-variant tabular-nums">
            Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ number_format($paginator->total(), 0, ',', '.') }} {{ $label }}
        </span>
        <div class="inline-flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="px-2.5 py-1 rounded border border-outline bg-surface text-on-surface-variant font-label text-label-md opacity-60">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="px-2.5 py-1 rounded border border-outline bg-surface text-on-surface-variant hover:bg-surface-container-low font-label text-label-md">Sebelumnya</a>
            @endif
            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $paginator->currentPage())
                    <span aria-current="page" class="px-2.5 py-1 rounded bg-primary text-on-primary font-label text-label-md tabular-nums">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="{{ $btn }} tabular-nums">{{ $page }}</a>
                @endif
            @endfor
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $btn }}">Berikutnya</a>
            @else
                <span aria-disabled="true" class="{{ $btn }} opacity-60">Berikutnya</span>
            @endif
        </div>
    </div>
@endif
