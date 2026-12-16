{{-- Riwayat Approval dokumen (inventra_detail_po_jkt_2026_12_0021.html): semua level semua pengajuan. $doc = PO/SO/Transfer/Opname/Stok Masuk/Keluar. --}}
@php
    $approvalRows = \App\Models\Approval::for($doc)->with(['approver', 'role', 'user'])->orderBy('round')->orderBy('level')->get();
    $lastRound = $approvalRows->max('round');
@endphp
<section class="bg-surface rounded border border-outline-variant p-5 shadow-subtle flex flex-col gap-4">
    <h2 class="font-headline text-headline-sm text-on-surface">Riwayat Approval</h2>

    <div class="flex flex-col gap-4">
        @forelse ($approvalRows as $row)
            @php $name = $row->approver?->name ?? ($row->role_id || $row->user_id ? $row->stepName() : 'Sistem'); @endphp
            <div @class(['flex items-start gap-3', 'border-t border-outline-variant pt-4' => ! $loop->first])>
                <div @class(['inline-flex items-center justify-center w-8 h-8 rounded-full shrink-0 border border-outline-variant', 'bg-primary-container text-on-primary-container' => $row->approver_id, 'bg-secondary-container text-on-secondary-container' => ! $row->approver_id])>
                    <span class="font-label text-label-sm">{{ initials($name) }}</span>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface">{{ $name }}</span>
                        <x-status-badge :variant="$row->status->variant()" class="shrink-0">{{ $row->status->label() }}</x-status-badge>
                    </div>
                    <span class="font-body text-body-sm text-muted">Level {{ $row->level }} · {{ $row->role_id || $row->user_id ? $row->stepName() : 'Tanpa aturan' }}{{ $lastRound > 1 ? ' · Pengajuan ke-'.$row->round : '' }}</span>
                    @if ($row->notes)
                        <p class="font-body text-body-sm text-on-surface-variant bg-surface-container-low rounded px-2.5 py-1.5 border border-outline-variant text-pretty">"{{ $row->notes }}"</p>
                    @endif
                    <span class="font-body text-body-sm text-muted tabular-nums">{{ $row->decided_at ? $row->decided_at->translatedFormat('d M Y, H:i') : 'Diajukan '.$row->created_at->translatedFormat('d M Y, H:i') }}</span>
                </div>
            </div>
        @empty
            <p class="font-body text-body-sm text-muted">Belum ada riwayat approval.</p>
        @endforelse
    </div>
</section>
