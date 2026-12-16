@extends('layouts.app', ['title' => 'Approval'])

{{-- Desain: public/html/inventra_approval.html. Tab, filter tipe & pilihan dokumen = link (server-side); keputusan = form POST. --}}
@use('App\Enums\ApprovalDocumentType')
@use('App\Enums\ApprovalStatus')

@section('content')
    @php
        $url = fn (array $params) => route('approvals.index', array_filter($params + ['tab' => $tab, 'type' => $type?->value]));
        $tabLabels = ['pending' => 'Menunggu Saya', 'processed' => 'Sudah Saya Proses', 'all' => 'Semua'];
        $avatars = ['bg-secondary-container text-on-secondary-container', 'bg-primary-container text-on-primary-container', 'bg-status-progress-bg text-status-progress', 'bg-surface-container text-on-surface-variant'];
        $chipOn = 'type-chip inline-flex items-center px-3 py-1 rounded-full bg-primary text-on-primary border border-primary transition-colors duration-state-change';
        $chipOff = 'type-chip inline-flex items-center px-3 py-1 rounded-full bg-surface-container-low text-on-surface-variant border border-outline hover:bg-surface-container transition-colors duration-state-change';
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Approval' => null]" />
            <h1 class="font-headline text-headline-lg text-on-surface">Approval</h1>
            <p class="font-body text-body-sm text-on-surface-variant text-pretty">
                Tinjau dan proses pengajuan dokumen operasional lintas cabang yang memerlukan persetujuan Anda.
            </p>
        </div>
    </div>

    <section class="bg-surface border border-outline-variant rounded-lg shadow-subtle px-4 pt-3 pb-3.5 flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant pb-2.5">
            <div class="flex items-center gap-1.5" role="tablist" aria-label="Status approval">
                @foreach ($tabLabels as $key => $label)
                    <a href="{{ $url(['tab' => $key, 'approval' => null]) }}" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" @class([
                        'approval-tab inline-flex items-center gap-2 px-3 py-1.5 rounded transition-colors duration-state-change',
                        'bg-primary-container text-primary' => $tab === $key,
                        'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' => $tab !== $key,
                    ])>
                        <span class="font-label text-label-lg">{{ $label }}</span>
                        <span @class(['inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full tabular-nums', 'bg-badge-danger text-on-badge-danger' => $key === 'pending', 'bg-surface-container text-on-surface-variant' => $key !== 'pending'])>
                            <span class="font-label text-label-sm">{{ $counts[$key] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>

            <span class="font-body text-body-sm text-muted tabular-nums" id="list-summary-text">Menampilkan {{ $list->count() }} dokumen</span>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenis dokumen">
            <span class="font-label text-label-md text-on-surface-variant mr-1">Jenis Dokumen:</span>
            <a href="{{ $url(['type' => null, 'approval' => null]) }}" class="{{ $type ? $chipOff : $chipOn }}">
                <span class="font-label text-label-md">Semua</span>
            </a>
            @foreach (ApprovalDocumentType::cases() as $case)
                <a href="{{ $url(['type' => $case->value, 'approval' => null]) }}" class="{{ $type === $case ? $chipOn : $chipOff }}">
                    <span class="font-label text-label-md">{{ $case->short() }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <section aria-label="Daftar dokumen menunggu persetujuan" class="lg:col-span-5 flex flex-col gap-3" id="doc-list">
            @forelse ($list as $item)
                @php $isSelected = $selected?->id === $item->id; @endphp
                <a href="{{ $url(['approval' => $item->id]) }}" @class([
                    'doc-item text-left w-full bg-surface rounded-lg p-4 shadow-subtle flex flex-col gap-3 transition-colors duration-state-change',
                    'border-2 border-primary' => $isSelected,
                    'border border-outline-variant hover:border-outline' => ! $isSelected,
                ])>
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $item->document_type->badgeClass() }} shrink-0">
                                <span class="font-label text-label-sm">{{ $item->document_type->short() }}</span>
                            </span>
                            <span class="font-mono text-mono-sm text-on-surface truncate">{{ $item->approvable?->number }}</span>
                        </div>
                        <span class="font-body text-body-sm text-muted whitespace-nowrap tabular-nums">{{ $item->created_at->diffForHumans() }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="inline-flex items-center justify-center w-7 h-7 rounded-full {{ $avatars[($item->requested_by ?? 0) % 4] }} shrink-0">
                                <span class="font-label text-label-sm">{{ initials($item->requester?->name ?? 'Sistem') }}</span>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <span class="font-label text-label-md text-on-surface truncate">{{ $item->requester?->name ?? 'Sistem' }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant truncate">Cabang {{ $item->warehouse->branch->name }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col items-end shrink-0">
                            <span class="font-label text-label-lg text-on-surface tabular-nums">{{ rupiah($item->amount) }}</span>
                            @if ($item->status === ApprovalStatus::Pending)
                                <span class="font-label text-label-sm text-status-pending tabular-nums">Level {{ $item->level }} dari {{ $item->levels }}</span>
                            @else
                                <span @class(['font-label text-label-sm', 'text-status-approved' => $item->status === ApprovalStatus::Approved, 'text-status-rejected' => $item->status === ApprovalStatus::Rejected, 'text-muted' => $item->status === ApprovalStatus::Waiting])>{{ $item->status->label() }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="bg-surface border border-outline-variant rounded-lg p-8 shadow-subtle text-center font-body text-body-sm text-muted">
                    {{ $tab === 'pending' ? 'Tidak ada dokumen yang menunggu persetujuan Anda.' : 'Belum ada dokumen.' }}
                </div>
            @endforelse
        </section>

        <section aria-label="Pratinjau dokumen dan persetujuan" class="lg:col-span-7 bg-surface border border-outline-variant rounded-lg shadow-subtle flex flex-col">
            @if ($preview)
                @php $doc = $preview['doc']; @endphp
                <div class="px-5 py-4 border-b border-outline-variant flex flex-wrap items-start justify-between gap-3">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="preview-type-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full {{ $selected->document_type->badgeClass() }}">
                                <span class="font-label text-label-sm">{{ $selected->document_type->short() }}</span>
                            </span>
                            <h2 id="preview-doc-number" class="font-headline text-headline-md text-on-surface font-mono tabular-nums">{{ $doc->number }}</h2>
                            <x-status-badge id="preview-level-badge" :variant="$selected->status->variant()">
                                {{ $selected->status === ApprovalStatus::Pending ? "Menunggu Level {$selected->level} dari {$selected->levels}" : $selected->status->label() }}
                            </x-status-badge>
                        </div>
                        <p id="preview-subtitle" class="font-body text-body-sm text-on-surface-variant">{{ $preview['subtitle'] }}</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $avatars[($selected->requested_by ?? 0) % 4] }} shrink-0">
                            <span id="preview-avatar" class="font-label text-label-md">{{ initials($selected->requester?->name ?? 'Sistem') }}</span>
                        </div>
                        <div class="flex flex-col text-left">
                            <span id="preview-requester" class="font-label text-label-md text-on-surface leading-tight">{{ $selected->requester?->name ?? 'Sistem' }}</span>
                            <span id="preview-branch" class="font-label text-label-sm text-muted leading-tight">Cabang {{ $selected->warehouse->branch->name }}</span>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-4 border-b border-outline-variant flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-headline text-headline-sm text-on-surface">Ringkasan Item</h3>
                        <span id="preview-item-count" class="font-label text-label-md text-on-surface-variant tabular-nums">{{ $preview['count'] }}</span>
                    </div>

                    <div class="overflow-x-auto border border-outline-variant rounded">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface-container-low border-b border-outline-variant">
                                <tr>
                                    <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Produk</th>
                                    <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Qty</th>
                                    <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Harga</th>
                                    <th class="px-3 py-2 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="preview-items-body" class="divide-y divide-outline-variant">
                                @forelse ($preview['items'] as $row)
                                    <tr>
                                        <td class="px-3 py-2.5">
                                            <div class="flex flex-col">
                                                <span class="font-label text-label-md text-on-surface">{{ $row['name'] }}</span>
                                                <span class="font-mono text-mono-sm text-muted">{{ $row['sku'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-body text-body-sm text-on-surface tabular-nums">{{ $row['qty'] }}</td>
                                        <td class="px-3 py-2.5 text-right font-body text-body-sm text-on-surface tabular-nums">{{ $row['price'] }}</td>
                                        <td class="px-3 py-2.5 text-right font-label text-label-md text-on-surface tabular-nums">{{ $row['subtotal'] }}</td>
                                    </tr>
                                @empty
                                    <x-empty-row :colspan="4">Tidak ada item.</x-empty-row>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 bg-surface-container-low border border-outline-variant rounded px-3.5 py-2.5">
                        <span class="font-body text-body-sm text-on-surface-variant">Total Nilai Dokumen{{ in_array($selected->document_type, [ApprovalDocumentType::PurchaseOrder, ApprovalDocumentType::SalesOrder], true) ? ' (termasuk PPN)' : '' }}</span>
                        <span id="preview-total" class="font-headline text-headline-md text-on-surface tabular-nums">{{ rupiah($preview['total']) }}</span>
                    </div>
                </div>

                <div class="px-5 py-4 border-b border-outline-variant grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="flex flex-col gap-2.5">
                        <h3 class="font-headline text-headline-sm text-on-surface">Lampiran</h3>
                        <div class="flex flex-col gap-2" id="preview-attachments">
                            @foreach ($preview['attachments'] as $file)
                                <a href="{{ $file['url'] }}" target="_blank" class="flex items-center justify-between gap-2 px-3 py-2 rounded border border-outline-variant bg-surface-container-low hover:bg-surface-container transition-colors duration-state-change">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="material-symbols-outlined icon-18 text-primary shrink-0" aria-hidden="true">{{ $file['icon'] }}</span>
                                        <div class="flex flex-col min-w-0">
                                            <span class="font-label text-label-md text-on-surface truncate">{{ $file['name'] }}</span>
                                            <span class="font-body text-body-sm text-muted tabular-nums">{{ $file['hint'] }}</span>
                                        </div>
                                    </div>
                                    <span class="material-symbols-outlined icon-16 text-on-surface-variant shrink-0" aria-hidden="true">open_in_new</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <h3 class="font-headline text-headline-sm text-on-surface">Riwayat Approval</h3>
                        <ol class="flex flex-col gap-2.5" id="preview-timeline">
                            @foreach ($preview['history'] as $step)
                                @php
                                    [$icon, $tone] = match ($step->status) {
                                        ApprovalStatus::Approved => ['check', 'bg-status-approved-bg text-status-approved'],
                                        ApprovalStatus::Rejected => ['close', 'bg-status-rejected-bg text-status-rejected'],
                                        ApprovalStatus::Pending => ['schedule', 'bg-status-pending-bg text-status-pending'],
                                        ApprovalStatus::Waiting => ['hourglass_empty', 'bg-surface-container text-muted'],
                                    };
                                    $text = ['approved' => 'text-status-approved', 'rejected' => 'text-status-rejected', 'pending' => 'text-status-pending', 'waiting' => 'text-muted'][$step->status->value];
                                @endphp
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full {{ $tone }} inline-flex items-center justify-center shrink-0 mt-0.5">
                                        <span class="material-symbols-outlined icon-14" aria-hidden="true">{{ $icon }}</span>
                                    </span>
                                    <div class="flex flex-col gap-0.5 min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-label text-label-md text-on-surface">Level {{ $step->level }} · {{ $step->approver?->name ?? ($step->role_id || $step->user_id ? $step->stepName() : 'Sistem') }}</span>
                                            <span class="font-label text-label-sm {{ $text }}">{{ $step->status === ApprovalStatus::Pending && $preview['canDecide'] && $step->id === $selected->id ? 'Menunggu Anda' : $step->status->label() }}</span>
                                        </div>
                                        @if ($step->notes)
                                            <span class="font-body text-body-sm text-on-surface-variant">"{{ $step->notes }}"</span>
                                        @endif
                                        @if ($step->decided_at)
                                            <span class="font-body text-body-sm text-muted tabular-nums">{{ $step->decided_at->translatedFormat('d M Y, H:i') }}</span>
                                        @elseif ($step->role_id || $step->user_id)
                                            <span class="font-body text-body-sm text-muted">Approver: {{ $step->stepName() }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>

                @if ($preview['canDecide'])
                    <form method="POST" action="{{ route('approvals.approve', $selected) }}" id="decision-form" class="px-5 py-4 flex flex-col gap-3 bg-surface-container-low rounded-b-lg">
                        @csrf
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <div class="flex flex-col gap-1.5">
                            <label for="approval-notes" class="font-label text-label-md text-on-surface">
                                Catatan Approval <span class="font-body text-body-sm text-muted">(wajib diisi jika menolak)</span>
                            </label>
                            <textarea id="approval-notes" name="notes" rows="2" placeholder="Tambahkan catatan persetujuan atau alasan penolakan..." class="w-full rounded border border-outline bg-surface px-3 py-2 font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">{{ old('notes') }}</textarea>
                            <p id="reject-error" @if (! $errors->has('notes')) hidden @endif class="font-label text-label-sm text-status-rejected">
                                {{ $errors->first('notes') ?: 'Alasan penolakan wajib diisi pada kolom catatan sebelum menolak dokumen.' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                            <button type="submit" id="btn-reject" formaction="{{ route('approvals.reject', $selected) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-badge-danger text-on-badge-danger hover:opacity-90 transition-opacity duration-state-change shadow-subtle">
                                <span class="material-symbols-outlined icon-18" aria-hidden="true">close</span>
                                <span class="font-label text-label-lg">Tolak</span>
                            </button>
                            <button type="submit" id="btn-approve" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-status-approved text-on-primary hover:opacity-95 transition-opacity duration-state-change shadow-subtle">
                                <span class="material-symbols-outlined icon-18" aria-hidden="true">check</span>
                                <span class="font-label text-label-lg">Setujui</span>
                            </button>
                        </div>
                    </form>
                @endif
            @else
                <p class="px-5 py-10 text-center font-body text-body-sm text-muted">Pilih dokumen di daftar untuk melihat detail.</p>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        // Tolak wajib alasan (sama seperti <script> desain); validasi server tetap berlaku.
        document.getElementById('btn-reject')?.addEventListener('click', (e) => {
            const notes = document.getElementById('approval-notes');
            if (!notes.value.trim()) {
                e.preventDefault();
                document.getElementById('reject-error').hidden = false;
                notes.focus();
            }
        });
    </script>
@endpush
