@if ($errors->any())
    <div role="alert" class="flex items-start gap-2 px-4 py-3 rounded border border-status-rejected/30 bg-status-rejected-bg text-status-rejected text-body-sm">
        <span class="material-symbols-outlined ms-18" aria-hidden="true">error</span>
        <span>{{ $errors->first('items') ?: 'Periksa kembali isian yang ditandai.' }}</span>
    </div>
@endif
