{{-- Baris barcode: $i, $row {unit_id, type, barcode}; $units, $baseUnitId, $service dari form --}}
@php
    $type = \App\Enums\BarcodeType::tryFrom($row['type'] ?? '') ?? \App\Enums\BarcodeType::Ean13;
    $code = $row['barcode'] ?? '';
    $svg = $code !== '' ? $service->svg($code, $type) : null;
@endphp
<div class="barcode-row grid grid-cols-1 lg:grid-cols-12 gap-3 items-center p-3.5 rounded border border-outline-variant bg-surface-container-low">
    <div class="lg:col-span-2 flex flex-col gap-1">
        <span class="font-label text-label-sm text-muted">Satuan</span>
        <select name="barcodes[{{ $i }}][unit_id]" class="barcode-unit w-full px-2.5 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(($row['unit_id'] ?? $baseUnitId) == $unit->id)>{{ $unit->code }}</option>
            @endforeach
        </select>
        <x-error :name="'barcodes.'.$i.'.unit_id'" />
    </div>
    <div class="lg:col-span-2 flex flex-col gap-1">
        <span class="font-label text-label-sm text-muted">Tipe</span>
        <select name="barcodes[{{ $i }}][type]" class="barcode-type w-full px-2.5 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            @foreach (\App\Enums\BarcodeType::cases() as $case)
                <option value="{{ $case->value }}" @selected($type === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="lg:col-span-4 flex flex-col gap-1">
        <span class="font-label text-label-sm text-muted">Kode Barcode</span>
        <div class="flex items-stretch gap-2">
            <input type="text" name="barcodes[{{ $i }}][barcode]" value="{{ $code }}" required class="barcode-code-input flex-1 min-w-0 px-3 py-2 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
            <button type="button" class="generate-barcode-btn inline-flex items-center gap-1 px-2.5 py-2 rounded bg-surface border border-outline text-on-surface hover:bg-surface-container transition-colors duration-state-change shrink-0">
                <span class="material-symbols-outlined ms-16 text-primary" aria-hidden="true">refresh</span>
                <span class="font-label text-label-md">Generate</span>
            </button>
        </div>
        <x-error :name="'barcodes.'.$i.'.barcode'" />
    </div>
    <div class="lg:col-span-3 flex flex-col items-center justify-center bg-surface border border-outline-variant rounded px-3 py-2">
        <div class="barcode-svg w-40 h-9 flex items-center justify-center overflow-hidden text-on-surface [&>svg]:max-w-full [&>svg]:h-9" role="img" aria-label="Pratinjau barcode {{ $code }}">{!! $svg !!}</div>
        <span class="barcode-preview-text font-mono text-mono-sm text-on-surface-variant tabular-nums">{{ $code ?: '—' }}</span>
    </div>
    <div class="lg:col-span-1 flex justify-end">
        <button type="button" aria-label="Hapus barcode" class="remove-barcode-btn inline-flex items-center justify-center w-9 h-9 rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">delete</span>
        </button>
    </div>
</div>
