{{-- items: [label => url|null]; item terakhir = halaman aktif. "Beranda" otomatis di depan. --}}
@props(['items' => []])
@php $last = array_key_last($items); @endphp
<nav {{ $attributes->merge(['aria-label' => 'Breadcrumb']) }}>
    <ol class="flex items-center gap-1.5 text-body-sm">
        <li class="flex items-center gap-1.5">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-on-surface-variant hover:text-primary transition-colors duration-state-change">
                <span class="material-symbols-outlined ms-16" aria-hidden="true">home</span>
                <span class="font-body text-body-sm">Beranda</span>
            </a>
            <span class="material-symbols-outlined ms-16 text-muted" aria-hidden="true">chevron_right</span>
        </li>
        @foreach ($items as $label => $url)
            @if ($label === $last)
                <li aria-current="page" class="text-on-surface font-medium">
                    <span class="font-label text-label-md">{{ $label }}</span>
                </li>
            @else
                <li class="flex items-center gap-1.5">
                    @if ($url)
                        <a href="{{ $url }}" class="font-body text-body-sm text-on-surface-variant hover:text-primary transition-colors duration-state-change">{{ $label }}</a>
                    @else
                        <span class="font-body text-body-sm text-on-surface-variant">{{ $label }}</span>
                    @endif
                    <span class="material-symbols-outlined ms-16 text-muted" aria-hidden="true">chevron_right</span>
                </li>
            @endif
        @endforeach
    </ol>
</nav>
