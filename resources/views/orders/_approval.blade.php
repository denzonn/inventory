{{-- Riwayat Approval. Fase 4: satu persetujuan langsung (approved_by). Fase 5: isi dari tabel approvals (multi level, catatan). --}}
<section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle flex flex-col gap-4">
    <h2 class="font-headline text-headline-sm text-on-surface">Riwayat Approval</h2>
    @if ($doc->approved_at)
        <div class="flex items-start gap-3">
            <div class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-container text-on-primary-container shrink-0 border border-outline-variant">
                <span class="font-label text-label-sm">{{ collect(explode(' ', $doc->approver?->name ?? '?'))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}</span>
            </div>
            <div class="flex-1 min-w-0 flex flex-col gap-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface">{{ $doc->approver?->name ?? '—' }}</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-approved-bg text-status-approved shrink-0">
                        <span class="font-label text-label-sm">Disetujui</span>
                    </span>
                </div>
                <span class="font-body text-body-sm text-muted">{{ $note }}</span>
                <span class="font-body text-body-sm text-muted tabular-nums">{{ $doc->approved_at->translatedFormat('d M Y, H:i') }}</span>
            </div>
        </div>
    @else
        <p class="font-body text-body-sm text-muted">Belum ada riwayat approval.</p>
    @endif
</section>
