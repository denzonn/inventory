{{-- Modal "Buat Sesi Opname" (inventra_stock_opname.html). Chip kategori/lokasi/petugas = hidden input, dikelola script di bawah. --}}
@php
    $scope = old('scope', 'all');
    $scopeIds = array_map('intval', (array) old('scope_ids', []));
    $counterIds = array_map('intval', (array) old('counter_ids', [auth()->id()]));
    $field = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
    $picker = 'px-2.5 py-1 rounded border border-dashed border-outline bg-surface font-label text-label-sm text-on-surface-variant hover:text-primary focus:border-primary focus:ring-1 focus:ring-primary';
    $scopeChip = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-surface border border-primary text-primary';
    $counterChip = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-primary-container text-on-primary-container';
@endphp
<div id="opname-modal" role="dialog" aria-modal="true" aria-labelledby="opname-modal-title" @if (! $errors->any()) hidden @endif class="fixed inset-0 z-30 flex items-center justify-center p-4 bg-on-background/40">
    <form method="POST" action="{{ route('stock-opnames.store') }}" class="w-full max-w-xl bg-surface rounded-lg border border-outline-variant shadow-dropdown overflow-hidden flex flex-col">
        @csrf
        <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">fact_check</span>
                </div>
                <h2 id="opname-modal-title" class="font-headline text-headline-md text-on-surface">Buat Sesi Opname</h2>
            </div>
            <button type="button" data-close-modal aria-label="Tutup modal Buat Sesi Opname" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-18" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="p-5 flex flex-col gap-4 max-h-[75vh] overflow-y-auto">
            <div class="flex flex-col gap-1.5">
                <label for="opn-gudang" class="font-label text-label-md text-on-surface">Gudang</label>
                <select id="opn-gudang" name="warehouse_id" required class="{{ $field }}">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }} (Cabang {{ $warehouse->branch->name }})</option>
                    @endforeach
                </select>
                <x-error name="warehouse_id" />
            </div>

            <div class="flex flex-col gap-2">
                <span class="font-label text-label-md text-on-surface">Cakupan</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Enums\OpnameScope::cases() as $case)
                        @php $on = $scope === $case->value; @endphp
                        <label data-scope-option @class(['flex items-center gap-2 p-2.5 rounded border cursor-pointer', 'border-primary bg-primary-container/50' => $on, 'border-outline bg-surface hover:bg-surface-container-low' => ! $on])>
                            <input type="radio" name="scope" value="{{ $case->value }}" @checked($on) class="text-primary focus:ring-primary">
                            <span @class(['font-label text-label-md', 'text-primary' => $on, 'text-on-surface' => ! $on])>{{ $case->label() }}</span>
                        </label>
                    @endforeach
                </div>

                <div data-chips="scope_ids[]" data-chip-class="{{ $scopeChip }}" @if ($scope === 'all') hidden @endif class="p-3 rounded border border-outline-variant bg-surface-container-low flex flex-wrap gap-2">
                    @foreach ($categories->whereIn('id', $scope === 'category' ? $scopeIds : []) as $category)
                        @include('stock-opnames._chip', ['name' => 'scope_ids[]', 'value' => $category->id, 'label' => $category->name, 'class' => $scopeChip])
                    @endforeach
                    @foreach ($locations->whereIn('id', $scope === 'location' ? $scopeIds : []) as $location)
                        @include('stock-opnames._chip', ['name' => 'scope_ids[]', 'value' => $location->id, 'label' => $location->code, 'class' => $scopeChip])
                    @endforeach
                    <select data-chip-select data-for="category" aria-label="Pilih kategori" @if ($scope !== 'category') hidden @endif class="{{ $picker }}">
                        <option value="">+ Pilih Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select data-chip-select data-for="location" aria-label="Pilih lokasi rak" @if ($scope !== 'location') hidden @endif class="{{ $picker }}">
                        <option value="">+ Pilih Lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" data-warehouse="{{ $location->warehouse_id }}">{{ $location->code }} — {{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-error name="scope_ids" />
            </div>

            <label class="flex items-start gap-2.5 p-3 rounded border border-outline-variant bg-status-pending-bg/40 cursor-pointer">
                <input type="hidden" name="freeze" value="0">
                <input type="checkbox" name="freeze" value="1" @checked(old('freeze', true)) class="mt-0.5 rounded border-outline text-primary focus:ring-primary">
                <div class="flex flex-col">
                    <span class="font-label text-label-md text-on-surface">Bekukan transaksi gudang selama opname</span>
                    <span class="font-body text-body-sm text-on-surface-variant">Mutasi masuk, keluar, dan transfer dari gudang ini ditangguhkan sementara hingga opname selesai.</span>
                </div>
            </label>

            <div class="flex flex-col gap-1.5">
                <span class="font-label text-label-md text-on-surface">Petugas Penghitung</span>
                <div data-chips="counter_ids[]" data-chip-class="{{ $counterChip }}" class="p-2.5 rounded border border-outline bg-surface flex flex-wrap items-center gap-2">
                    @foreach ($counters->whereIn('id', $counterIds) as $counter)
                        @include('stock-opnames._chip', ['name' => 'counter_ids[]', 'value' => $counter->id, 'label' => $counter->name, 'class' => $counterChip])
                    @endforeach
                    <select data-chip-select aria-label="Tambah petugas" class="px-2 py-1 rounded border-0 bg-surface font-label text-label-sm text-primary hover:bg-surface-container focus:ring-1 focus:ring-primary">
                        <option value="">+ Tambah Petugas</option>
                        @foreach ($counters as $counter)
                            <option value="{{ $counter->id }}">{{ $counter->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-error name="counter_ids" />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="opn-notes" class="font-label text-label-md text-on-surface">Catatan</label>
                <textarea id="opn-notes" name="notes" rows="2" placeholder="Catatan tambahan untuk tim penghitung..." class="{{ $field }} placeholder:text-muted">{{ old('notes') }}</textarea>
                <x-error name="notes" />
            </div>
        </div>

        <div class="px-5 py-3.5 border-t border-outline-variant bg-surface-container-low flex items-center justify-end gap-2.5">
            <button type="button" data-close-modal class="px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change">
                <span class="font-label text-label-md">Batal</span>
            </button>
            @can('opname.update')
                <button type="submit" name="action" value="start" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">play_arrow</span>
                    <span class="font-label text-label-md">Mulai Opname</span>
                </button>
            @else
                <button type="submit" name="action" value="draft" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">save</span>
                    <span class="font-label text-label-md">Simpan Draft</span>
                </button>
            @endcan
        </div>
    </form>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('opname-modal');
            document.getElementById('open-opname-modal')?.addEventListener('click', () => { modal.hidden = false; });
            modal.querySelectorAll('[data-close-modal]').forEach((b) => b.addEventListener('click', () => { modal.hidden = true; }));

            const chip = (box, value, label) => {
                if (box.querySelector(`input[value="${value}"]`)) return;
                const el = document.createElement('span');
                el.className = box.dataset.chipClass;
                el.innerHTML = `<input type="hidden" name="${box.dataset.chips}" value="${value}"><span class="font-label text-label-sm"></span><button type="button" data-remove-chip aria-label="Hapus ${label}" class="inline-flex"><span class="material-symbols-outlined icon-14" aria-hidden="true">close</span></button>`;
                el.querySelector('.font-label').textContent = label;
                box.insertBefore(el, box.querySelector('[data-chip-select]'));
            };
            modal.querySelectorAll('[data-chips]').forEach((box) => {
                box.addEventListener('click', (e) => e.target.closest('[data-remove-chip]')?.parentElement.remove());
                box.querySelectorAll('[data-chip-select]').forEach((sel) => sel.addEventListener('change', () => {
                    if (sel.value) chip(box, sel.value, sel.selectedOptions[0].textContent.split(' — ')[0].trim());
                    sel.value = '';
                }));
            });

            // Cakupan: gaya kartu radio aktif + picker kategori/lokasi; ganti cakupan/gudang mengosongkan chip.
            const scopeBox = modal.querySelector('[data-chips="scope_ids[]"]');
            const warehouse = document.getElementById('opn-gudang');
            const clearScope = () => scopeBox.querySelectorAll('span:has(> input)').forEach((c) => c.remove());
            const filterLocations = () => scopeBox.querySelectorAll('[data-for="location"] option[data-warehouse]')
                .forEach((o) => { o.hidden = o.dataset.warehouse !== warehouse.value; });
            modal.querySelectorAll('input[name="scope"]').forEach((radio) => radio.addEventListener('change', () => {
                modal.querySelectorAll('[data-scope-option]').forEach((label) => {
                    const on = label.querySelector('input').checked;
                    ['border-primary', 'bg-primary-container/50'].forEach((c) => label.classList.toggle(c, on));
                    ['border-outline', 'bg-surface', 'hover:bg-surface-container-low'].forEach((c) => label.classList.toggle(c, !on));
                    ['text-primary'].forEach((c) => label.querySelector('.font-label').classList.toggle(c, on));
                    label.querySelector('.font-label').classList.toggle('text-on-surface', !on);
                });
                clearScope();
                scopeBox.hidden = radio.value === 'all';
                scopeBox.querySelectorAll('[data-for]').forEach((s) => { s.hidden = s.dataset.for !== radio.value; });
            }));
            warehouse.addEventListener('change', () => {
                if (modal.querySelector('input[name="scope"]:checked').value === 'location') clearScope();
                filterLocations();
            });
            filterLocations();
        });
    </script>
@endpush
