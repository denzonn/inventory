{{-- Satu node pohon kategori (rekursif). $category, $level, $byParent, $totals, $selected --}}
@php
    $children = $byParent[$category->id] ?? collect();
    $isSel = $selected?->id === $category->id;
    $strong = $level === 0 || $children->isNotEmpty();
@endphp
<div class="flex flex-col gap-0.5" data-cat-item>
    <div data-href="{{ route('categories.index', ['category' => $category->id]) }}" @class([
        'cat-node group flex items-center justify-between gap-2 px-2 py-2 rounded cursor-pointer transition-colors duration-state-change',
        'is-selected bg-primary-container text-primary' => $isSel,
        'hover:bg-surface-container-low' => ! $isSel,
    ])>
        <div class="flex items-center gap-1.5 flex-1 min-w-0">
            <span class="material-symbols-outlined icon-16 {{ $isSel ? 'text-primary' : 'text-muted' }} cursor-grab shrink-0" aria-hidden="true">drag_indicator</span>
            @if ($children->isNotEmpty())
                <button type="button" class="cat-toggle material-symbols-outlined icon-16 text-on-surface-variant shrink-0" aria-label="Buka/tutup {{ $category->name }}" aria-expanded="true">expand_more</button>
                <span class="material-symbols-outlined icon-18 {{ $isSel || $level === 0 ? 'text-primary' : 'text-on-surface-variant' }} shrink-0" aria-hidden="true">folder_open</span>
            @else
                <span class="material-symbols-outlined icon-18 {{ $isSel ? 'text-primary' : 'text-on-surface-variant' }} shrink-0" aria-hidden="true">label</span>
            @endif
            <span class="{{ $strong ? 'font-label text-label-md' : 'font-body text-body-sm' }} {{ $isSel ? 'text-primary' : 'text-on-surface' }} truncate">{{ $category->name }}</span>
            <span class="font-label text-label-sm {{ $isSel ? 'text-on-primary-container' : 'text-muted' }} tabular-nums">({{ $totals[$category->id] }})</span>
        </div>
        @can('master.create')
            <div class="flex items-center gap-0.5 shrink-0">
                <a href="{{ route('categories.index', ['new' => 1, 'parent' => $category->id]) }}" aria-label="Tambah subkategori {{ $category->name }}" class="inline-flex items-center justify-center w-7 h-7 rounded {{ $isSel ? 'text-primary hover:bg-surface' : 'text-on-surface-variant hover:bg-surface-container hover:text-primary' }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                </a>
                <a href="{{ route('categories.index', ['category' => $category->id]) }}" aria-label="Edit {{ $category->name }}" class="inline-flex items-center justify-center w-7 h-7 rounded {{ $isSel ? 'text-primary hover:bg-surface' : 'text-on-surface-variant hover:bg-surface-container hover:text-primary' }}">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                </a>
            </div>
        @endcan
    </div>

    @if ($children->isNotEmpty())
        <div class="cat-children flex flex-col gap-0.5 ml-6 pl-2 border-l border-outline-variant">
            @foreach ($children as $child)
                @include('categories._node', ['category' => $child, 'level' => $level + 1])
            @endforeach
        </div>
    @endif
</div>
