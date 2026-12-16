{{-- Fase 5: ganti dengan info aturan approval ("Dokumen ini memerlukan approval Manager Cabang"). --}}
<div role="status" class="flex items-center gap-3 px-4 py-3 rounded border border-outline-variant bg-primary-container text-on-primary-container">
    <span class="material-symbols-outlined icon-18 text-primary shrink-0" aria-hidden="true">info</span>
    <span class="font-label text-label-md">
        @if ($doc->status === \App\Enums\DocumentStatus::Posted)
            Diposting {{ $doc->posted_at?->translatedFormat('d M Y, H:i') }} oleh {{ $doc->poster?->name ?? '—' }}. Dokumen yang sudah diposting tidak bisa diubah.
        @elseif ($doc->status === \App\Enums\DocumentStatus::Cancelled)
            Dokumen ini dibatalkan dan tidak memengaruhi stok.
        @else
            Posting langsung memperbarui stok gudang. Dokumen yang sudah diposting tidak bisa diubah.
        @endif
    </span>
</div>
