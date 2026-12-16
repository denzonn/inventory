{{-- Info banner (inventra_stok_masuk_baru.html): aturan approval yang berlaku / status approval / status posting. --}}
@use('App\Enums\DocumentStatus')
@php
    $pendingApproval = $doc->status === DocumentStatus::PendingApproval
        ? \App\Models\Approval::for($doc)->withLevels()->with('role', 'user')->where('status', 'pending')->first()
        : null;
@endphp
<div role="status" class="flex items-center gap-3 px-4 py-3 rounded border border-outline-variant bg-primary-container text-on-primary-container">
    <span class="material-symbols-outlined icon-18 text-primary shrink-0" aria-hidden="true">info</span>
    <span class="font-label text-label-md">
        @if ($doc->status === DocumentStatus::Posted)
            Diposting {{ $doc->posted_at?->translatedFormat('d M Y, H:i') }} oleh {{ $doc->poster?->name ?? '—' }}. Dokumen yang sudah diposting tidak bisa diubah.
        @elseif ($doc->status === DocumentStatus::Cancelled)
            Dokumen ini dibatalkan dan tidak memengaruhi stok.
        @elseif ($pendingApproval)
            Menunggu approval Level {{ $pendingApproval->level }} dari {{ $pendingApproval->levels }} ({{ $pendingApproval->stepName() }}). Stok diperbarui setelah disetujui.
        @else
            {{ app(\App\Services\ApprovalService::class)->policyText(\App\Enums\ApprovalDocumentType::of($doc)) }}
        @endif
    </span>
</div>
