{{-- Baris satuan turunan: $i, $row {unit_id, conversion}; $units, $baseCode dari form --}}
<div class="unit-row grid grid-cols-1 md:grid-cols-12 gap-3 items-center p-3 rounded border border-outline-variant bg-surface">
    <div class="md:col-span-5">
        <select name="units[{{ $i }}][unit_id]" required aria-label="Satuan turunan" class="w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            <option value="">Pilih satuan...</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(($row['unit_id'] ?? null) == $unit->id)>{{ $unit->code }}</option>
            @endforeach
        </select>
        <x-error :name="'units.'.$i.'.unit_id'" />
    </div>
    <div class="md:col-span-6 flex items-center gap-2">
        <span class="font-label text-label-md text-on-surface-variant px-2.5 py-2 rounded bg-surface-container border border-outline-variant">=</span>
        <input type="number" name="units[{{ $i }}][conversion]" value="{{ $row['conversion'] ?? '' }}" step="any" min="0" required aria-label="Nilai konversi" class="w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
        <span class="base-unit-badge font-label text-label-md text-on-surface-variant px-3 py-2 rounded bg-surface-container border border-outline-variant shrink-0">{{ $baseCode }}</span>
    </div>
    <div class="md:col-span-1 flex justify-end">
        <button type="button" aria-label="Hapus satuan" class="remove-unit-btn inline-flex items-center justify-center w-9 h-9 rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">delete</span>
        </button>
    </div>
    <div class="md:col-span-12"><x-error :name="'units.'.$i.'.conversion'" /></div>
</div>
