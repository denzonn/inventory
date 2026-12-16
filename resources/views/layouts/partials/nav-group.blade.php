{{-- Grup menu sidebar yang bisa dibuka/tutup. $group, $items ([label, icon, route]), $class (opsional).
     Default tertutup, kecuali berisi halaman yang sedang aktif. Animasi: .group-panel di app.css. --}}
@php
    $open = collect($items)->contains(fn ($item) => Route::has($item[2])
        && request()->routeIs($item[2], \Illuminate\Support\Str::beforeLast($item[2], '.').'.*'));
@endphp
<div class="flex flex-col {{ $class ?? '' }}" data-menu-group>
    <button type="button" class="group-toggle flex items-center justify-between px-3 py-1.5 rounded text-muted hover:text-on-surface transition-colors duration-state-change" aria-expanded="{{ $open ? 'true' : 'false' }}">
        <span class="sidebar-label font-label text-label-sm uppercase tracking-wider">{{ $group }}</span>
        <span @class(['sidebar-label material-symbols-outlined ms-16 transition-transform duration-surface-enter ease-surface-enter', '-rotate-90' => ! $open]) aria-hidden="true">expand_more</span>
    </button>
    <div @class(['group-panel', 'is-open' => $open]) @if (! $open) inert @endif>
        <div>
            <div class="group-items flex flex-col gap-0.5 border-l border-outline-variant ml-4 pl-2 mt-1">
                @foreach ($items as [$label, $icon, $route])
                    @include('layouts.partials.nav-item', ['sub' => true])
                @endforeach
            </div>
        </div>
    </div>
</div>
