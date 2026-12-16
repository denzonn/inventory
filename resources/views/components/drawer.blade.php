{{--
    Slide-over drawer kanan berisi form (inventra_master_cabang.html). Ditampilkan server-side
    (render hanya saat dibuka); tombol tutup/batal = link ke $closeUrl.
    Slot default = isi form. Slot "footer" opsional untuk mengganti tombol Simpan.
--}}
@props(['title', 'subtitle' => null, 'action', 'method' => 'POST', 'closeUrl', 'formId' => 'drawer-form', 'enctype' => null])
<div id="drawer-backdrop" class="fixed inset-0 z-30 bg-on-surface/30 flex justify-end">
    <aside role="dialog" aria-modal="true" aria-labelledby="drawer-title" class="w-full max-w-md bg-surface border-l border-outline-variant shadow-drawer flex flex-col justify-between min-h-screen max-h-screen">
        <div class="px-6 py-4 border-b border-outline-variant flex items-center justify-between gap-3 shrink-0">
            <div>
                <h2 id="drawer-title" class="font-headline text-headline-md text-on-surface">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="font-body text-body-sm text-on-surface-variant">{{ $subtitle }}</p>
                @endif
            </div>
            <a href="{{ $closeUrl }}" aria-label="Tutup formulir" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                <span class="material-symbols-outlined ms-20" aria-hidden="true">close</span>
            </a>
        </div>

        <form id="{{ $formId }}" action="{{ $action }}" method="post" @if ($enctype) enctype="{{ $enctype }}" @endif class="flex-1 overflow-y-auto px-6 py-5 flex flex-col gap-4">
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif
            {{ $slot }}
        </form>

        <div class="px-6 py-4 border-t border-outline-variant bg-surface-container-low flex items-center justify-end gap-3 shrink-0">
            <a href="{{ $closeUrl }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-surface text-on-surface border border-outline hover:bg-surface-container transition-colors duration-state-change">
                <span class="font-label text-label-lg">Batal</span>
            </a>
            @isset($footer)
                {{ $footer }}
            @else
                <button type="submit" form="{{ $formId }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors duration-state-change">
                    <span class="font-label text-label-lg">Simpan</span>
                </button>
            @endisset
        </div>
    </aside>
</div>
