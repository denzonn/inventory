{{-- $label, $icon, $route, $sub (true = item di dalam grup) --}}
@php
    $base = $sub ? 'px-2.5 py-1.5' : 'px-3 py-2';
    $text = $sub ? 'font-body text-body-sm' : 'font-label text-label-lg';
@endphp
@if (Route::has($route))
    @php $active = request()->routeIs($route, \Illuminate\Support\Str::beforeLast($route, '.').'.*'); @endphp
    <a href="{{ route($route) }}" @class([
        "nav-link flex items-center gap-2.5 $base rounded transition-colors duration-state-change",
        'is-active bg-primary-container text-primary shadow-subtle' => $active,
        'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' => ! $active,
    ])>
        <span class="material-symbols-outlined ms-18 shrink-0" aria-hidden="true">{{ $icon }}</span>
        <span class="sidebar-label {{ $text }} truncate">{{ $label }}</span>
    </a>
@else
    <span class="flex items-center gap-2.5 {{ $base }} rounded text-outline cursor-not-allowed" title="Segera hadir">
        <span class="material-symbols-outlined ms-18 shrink-0" aria-hidden="true">{{ $icon }}</span>
        <span class="sidebar-label {{ $text }} truncate">{{ $label }}</span>
    </span>
@endif
