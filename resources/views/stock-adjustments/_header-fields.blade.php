{{-- No. Dokumen, Tanggal, Gudang, Alasan. Var: $prefix (sm|sk) --}}
@php $field = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary'; @endphp
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="flex flex-col gap-1.5">
        <label for="{{ $prefix }}-doc-no" class="font-label text-label-md text-on-surface">No. Dokumen</label>
        <input id="{{ $prefix }}-doc-no" type="text" value="{{ $doc->number }}" placeholder="Otomatis saat disimpan" readonly class="w-full px-3 py-2 rounded border border-outline-variant bg-surface-container-low font-mono text-mono-sm text-on-surface-variant placeholder:text-muted cursor-default focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
    </div>

    <div class="flex flex-col gap-1.5">
        <label for="{{ $prefix }}-date" class="font-label text-label-md text-on-surface">Tanggal</label>
        <input id="{{ $prefix }}-date" name="date" type="date" required max="{{ today()->toDateString() }}" value="{{ old('date', $doc->date?->toDateString()) }}" class="{{ $field }} tabular-nums">
        <x-error name="date" />
    </div>

    <div class="flex flex-col gap-1.5">
        <label for="{{ $prefix }}-warehouse" class="font-label text-label-md text-on-surface">Gudang</label>
        <select id="{{ $prefix }}-warehouse" name="warehouse_id" required data-warehouse class="{{ $field }}">
            @foreach ($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}" @selected((int) old('warehouse_id', $doc->warehouse_id) === $warehouse->id)>{{ $warehouse->name }}</option>
            @endforeach
        </select>
        <x-error name="warehouse_id" />
    </div>

    <div class="flex flex-col gap-1.5">
        <label for="{{ $prefix }}-reason" class="font-label text-label-md text-on-surface">Alasan</label>
        <select id="{{ $prefix }}-reason" name="reason" required class="{{ $field }}">
            @foreach ($direction->reasons() as $reason)
                <option value="{{ $reason->value }}" @selected(old('reason', $doc->reason?->value) === $reason->value)>{{ $reason->label() }}</option>
            @endforeach
        </select>
        <x-error name="reason" />
    </div>
</div>
