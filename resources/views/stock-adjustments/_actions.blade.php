@if ($editable)
    <div class="flex items-center gap-3">
        @if ($doc->exists && $canPost)
            <button type="submit" form="cancel-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">block</span>
                <span class="font-label text-label-md">Batalkan</span>
            </button>
        @endif
        <button type="submit" name="action" value="draft" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
            <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">save</span>
            <span class="font-label text-label-md">Simpan Draft</span>
        </button>
        @if ($canPost)
            <button type="submit" name="action" value="post" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">send</span>
                <span class="font-label text-label-md">Simpan &amp; Posting</span>
            </button>
        @endif
    </div>
@else
    <a href="{{ route($direction->route('index')) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
        <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">arrow_back</span>
        <span class="font-label text-label-md">Kembali ke Daftar</span>
    </a>
@endif
