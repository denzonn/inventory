<div data-label-row="{{ $id }}" class="p-3 rounded border border-outline-variant bg-surface-container-low flex items-center justify-between gap-2.5">
    <div class="flex flex-col min-w-0 flex-1">
        <span class="font-label text-label-md text-on-surface truncate">{{ $title }}</span>
        <span class="font-mono text-mono-sm text-primary">{{ $code }}</span>
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
        <input type="number" name="items[{{ $id }}]" data-label-qty min="1" max="999" aria-label="Jumlah label {{ $title }}" value="{{ $qty }}" class="w-14 px-2 py-1 rounded border border-outline bg-surface font-body text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
        <button type="button" data-label-remove aria-label="Hapus {{ $title }}" class="inline-flex items-center justify-center w-7 h-7 rounded text-muted hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
            <span class="material-symbols-outlined icon-16" aria-hidden="true">close</span>
        </button>
    </div>
</div>
