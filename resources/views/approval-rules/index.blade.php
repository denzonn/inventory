@extends('layouts.app', ['title' => 'Aturan Approval'])

{{-- Desain: public/html/inventra_aturan_approval.html. Drawer editor tampil saat ?create=1 / ?edit={id}; level = select role/user, bisa ditambah, dihapus, diseret. --}}
@use('App\Enums\ApprovalDocumentType')

@section('content')
    @php
        $field = 'w-full rounded border border-outline bg-surface px-3 py-1.5 font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $steps = old('steps', $editing?->steps->map->key()->all() ?: ['role:'.$roles->firstWhere('name', 'manager-cabang')?->id]);
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Pengaturan' => null, 'Aturan Approval' => null]" />
            <h1 class="font-headline text-headline-lg text-on-surface">Aturan Approval</h1>
            <p class="font-body text-body-sm text-on-surface-variant text-pretty">
                Kelola alur persetujuan berjenjang berdasarkan tipe dokumen, cabang, dan batas nominal transaksi.
            </p>
        </div>

        @can('pengaturan.update')
            <a href="{{ route('approval-rules.index', ['create' => 1]) }}" id="btn-new-rule" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:opacity-95 transition-opacity duration-state-change shadow-subtle shrink-0">
                <span class="material-symbols-outlined icon-18" aria-hidden="true">add</span>
                <span class="font-label text-label-lg">Tambah Aturan</span>
            </a>
        @endcan
    </div>

    @if ($errors->any())
        <div role="alert" class="flex items-start gap-2 px-4 py-3 rounded border border-status-rejected/30 bg-status-rejected-bg text-status-rejected text-body-sm">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">error</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-4 items-start">
        <section aria-label="Daftar aturan approval" class="flex-1 min-w-0 w-full bg-surface border border-outline-variant rounded-lg shadow-subtle overflow-hidden">
            <div class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h2 class="font-headline text-headline-sm text-on-surface">Matriks Aturan Approval</h2>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant tabular-nums">
                        <span class="font-label text-label-sm">{{ $rules->count() }} aturan</span>
                    </span>
                </div>
                <span class="font-body text-body-sm text-muted">Klik Edit untuk membuka editor</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container-low border-b border-outline-variant">
                        <tr>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Tipe Dokumen</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Cabang</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Range Nominal</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-center">Jumlah Level</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Approver per Level</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Status</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse ($rules as $rule)
                            @php $isEditing = $editing?->id === $rule->id; @endphp
                            <tr @class(['bg-primary-container/30' => $isEditing, 'hover:bg-surface-container-low transition-colors duration-state-change' => ! $isEditing])>
                                <td class="px-2 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $rule->document_type->badgeClass() }}">
                                        <span class="font-label text-label-sm">{{ $rule->document_type->label() }}</span>
                                    </span>
                                </td>
                                <td class="px-2 py-3 font-body text-body-sm text-on-surface">{{ $rule->branch?->name ?? 'Semua Cabang' }}</td>
                                <td class="px-2 py-3 font-body text-body-sm text-on-surface tabular-nums">{{ $rule->rangeLabel() }}</td>
                                <td class="px-2 py-3 text-center font-label text-label-md text-on-surface tabular-nums">{{ $rule->steps->count() }}</td>
                                <td class="px-2 py-3">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach ($rule->steps as $step)
                                            @if ($step->user_id)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container">
                                                    <span class="w-4 h-4 rounded-full bg-primary text-on-primary inline-flex items-center justify-center font-label text-label-sm shrink-0">{{ mb_substr(initials($step->approverName()), 0, 1) }}</span>
                                                    <span class="font-label text-label-sm">L{{ $step->level }}: {{ $step->approverName() }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface">
                                                    <span class="font-label text-label-sm">L{{ $step->level }}: {{ $step->approverName() }}</span>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-2 py-3"><x-status-badge :active="$rule->is_active" /></td>
                                <td class="px-2 py-3 text-right">
                                    @can('pengaturan.update')
                                        <a href="{{ route('approval-rules.index', ['edit' => $rule->id]) }}" @class([
                                            'edit-rule-btn inline-flex items-center gap-1 px-2 py-1 rounded transition-colors duration-state-change',
                                            'text-primary hover:bg-primary-container' => $isEditing,
                                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' => ! $isEditing,
                                        ])>
                                            <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                                            <span class="font-label text-label-md">Edit</span>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <x-empty-row :colspan="7">Belum ada aturan. Tanpa aturan, dokumen disetujui otomatis saat diajukan.</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($editing)
            <aside id="rule-drawer" aria-label="Editor Aturan Approval" class="w-full lg:w-[336px] shrink-0 bg-surface border border-outline-variant rounded-lg shadow-dropdown flex flex-col">
                <div class="px-4 py-3.5 border-b border-outline-variant flex items-center justify-between gap-2">
                    <div class="flex flex-col">
                        <h2 id="drawer-title" class="font-headline text-headline-sm text-on-surface">{{ $editing->exists ? 'Editor Aturan Approval' : 'Aturan Approval Baru' }}</h2>
                        <span class="font-body text-body-sm text-muted">Atur syarat nominal &amp; urutan level</span>
                    </div>
                    <a href="{{ route('approval-rules.index') }}" id="btn-close-drawer" aria-label="Tutup editor aturan" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">close</span>
                    </a>
                </div>

                <form id="rule-form" method="POST" action="{{ $editing->exists ? route('approval-rules.update', $editing) : route('approval-rules.store') }}" class="p-4 flex flex-col gap-4">
                    @csrf
                    @if ($editing->exists)
                        @method('PUT')
                    @endif

                    <div class="grid grid-cols-1 gap-3">
                        <label class="flex flex-col gap-1">
                            <span class="font-label text-label-md text-on-surface">Tipe Dokumen</span>
                            <select id="rule-doc-type" name="document_type" class="{{ $field }}">
                                @foreach (ApprovalDocumentType::cases() as $case)
                                    <option value="{{ $case->value }}" @selected(old('document_type', $editing->document_type?->value) === $case->value)>{{ $case->label() }}</option>
                                @endforeach
                            </select>
                            <x-error name="document_type" />
                        </label>

                        <label class="flex flex-col gap-1">
                            <span class="font-label text-label-md text-on-surface">Cabang</span>
                            <select id="rule-branch" name="branch_id" class="{{ $field }}">
                                <option value="">Semua Cabang</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((int) old('branch_id', $editing->branch_id) === $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <x-error name="branch_id" />
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1">
                            <span class="font-label text-label-md text-on-surface">Nominal Minimum</span>
                            <input id="rule-min" name="min_amount" type="number" min="0" step="0.01" value="{{ old('min_amount', (float) $editing->min_amount) }}" title="Berlaku untuk nominal di atas angka ini (0 = mulai dari 0)" class="w-full rounded border border-outline bg-surface px-2.5 py-1.5 font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="font-label text-label-md text-on-surface">Nominal Maksimum</span>
                            <input id="rule-max" name="max_amount" type="number" min="0" step="0.01" value="{{ old('max_amount', $editing->max_amount === null ? '' : (float) $editing->max_amount) }}" placeholder="Tanpa batas" class="w-full rounded border border-outline bg-surface px-2.5 py-1.5 font-body text-body-sm text-on-surface tabular-nums placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                        </label>
                        <div class="col-span-2 flex flex-col gap-1">
                            <x-error name="min_amount" />
                            <x-error name="max_amount" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface">Aktif</span>
                        <x-switch name="is_active" :checked="$editing->is_active" label="Aturan aktif" />
                    </div>

                    <div class="flex flex-col gap-2.5 pt-1 border-t border-outline-variant">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-label text-label-md text-on-surface">Urutan Level Approval</span>
                            <span class="font-body text-body-sm text-muted">Seret untuk ubah urutan</span>
                        </div>

                        <ol id="step-builder-list" class="flex flex-col gap-2">
                            @foreach ($steps as $value)
                                @include('approval-rules._step', ['n' => $loop->iteration, 'value' => $value])
                            @endforeach
                        </ol>
                        <x-error name="steps" />
                        @foreach ($errors->get('steps.*') as $messages)
                            <span class="font-body text-body-sm text-status-rejected">{{ $messages[0] }}</span>
                        @endforeach

                        <button type="button" id="btn-add-level" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded border border-dashed border-outline text-primary hover:bg-primary-container transition-colors duration-state-change">
                            <span class="material-symbols-outlined icon-18" aria-hidden="true">add</span>
                            <span class="font-label text-label-md">+ Tambah Level</span>
                        </button>
                    </div>
                </form>

                <div class="px-4 py-3 border-t border-outline-variant bg-surface-container-low rounded-b-lg flex items-center justify-end gap-2">
                    @if ($editing->exists)
                        <form method="POST" action="{{ route('approval-rules.destroy', $editing) }}" data-confirm="Hapus aturan approval ini?" class="mr-auto">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change">
                                <span class="font-label text-label-md">Hapus</span>
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('approval-rules.index') }}" id="btn-cancel-drawer" class="px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change">
                        <span class="font-label text-label-md">Batal</span>
                    </a>
                    <button type="submit" form="rule-form" id="btn-save-rule" class="px-4 py-1.5 rounded bg-primary text-on-primary hover:opacity-95 transition-opacity duration-state-change shadow-subtle">
                        <span class="font-label text-label-md">Simpan Aturan</span>
                    </button>
                </div>
            </aside>

            <template id="step-template">
                @include('approval-rules._step', ['n' => 0, 'value' => null])
            </template>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        // Step builder (mengikuti <script> desain): tambah, hapus (min. 1), seret untuk ubah urutan, nomor level ulang.
        document.addEventListener('DOMContentLoaded', () => {
            const stepList = document.getElementById('step-builder-list');
            if (!stepList) return;
            const renumber = () => stepList.querySelectorAll('.step-item').forEach((item, idx) => {
                item.querySelector('.step-label').textContent = 'Level ' + (idx + 1);
            });
            let dragged = null;
            const bind = (item) => {
                item.querySelector('.remove-level-btn').addEventListener('click', () => {
                    if (stepList.querySelectorAll('.step-item').length > 1) {
                        item.remove();
                        renumber();
                    }
                });
                item.addEventListener('dragstart', () => { dragged = item; });
                item.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    if (dragged && dragged !== item) {
                        const rect = item.getBoundingClientRect();
                        stepList.insertBefore(dragged, (e.clientY - rect.top) > rect.height / 2 ? item.nextSibling : item);
                    }
                });
                item.addEventListener('dragend', () => { dragged = null; renumber(); });
            };
            stepList.querySelectorAll('.step-item').forEach(bind);
            document.getElementById('btn-add-level').addEventListener('click', () => {
                const item = document.getElementById('step-template').content.firstElementChild.cloneNode(true);
                stepList.appendChild(item);
                bind(item);
                renumber();
            });
        });
    </script>
@endpush
