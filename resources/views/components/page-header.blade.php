{{-- Breadcrumb + judul halaman (+ deskripsi), slot = tombol aksi di kanan. --}}
@props(['title', 'breadcrumbs' => [], 'description' => null])
<div {{ $attributes->class('flex flex-wrap items-end justify-between gap-4') }}>
    <div class="flex flex-col gap-1">
        <x-breadcrumb :items="$breadcrumbs" />
        <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">{{ $title }}</h1>
        @if ($description)
            <p class="font-body text-body-sm text-on-surface-variant text-pretty">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>
    @endif
</div>
