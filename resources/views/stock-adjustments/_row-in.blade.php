{{-- Baris item Stok Masuk (inventra_stok_masuk_baru.html). Vars: $i, $product, $item, $locations, $editable --}}
@php
    $name = fn ($field) => "items[$i][$field]";
    $tracked = $product->tracksBatch();
    $units = collect([[$product->base_unit_id, $product->baseUnit->code, 1]])
        ->merge($product->units->map(fn ($u) => [$u->unit_id, $u->unit->code, (float) $u->conversion]));
    $cost = $item['unit_cost'] ?? null;
    $subtotal = (float) ($item['qty'] ?? 0) * (float) $cost;
@endphp
<tr data-item-row class="hover:bg-surface-container-low transition-colors duration-state-change">
    <td class="px-2.5 py-2.5">
        <input type="hidden" name="{{ $name('product_id') }}" value="{{ $product->id }}">
        <div class="flex flex-col min-w-0">
            <span class="font-label text-label-md text-on-surface">{{ $product->name }}</span>
            <div class="flex items-center gap-1.5">
                <span class="font-mono text-mono-sm text-primary">{{ $product->sku }}</span>
                @if ($tracked)
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-secondary-container text-on-secondary-container">
                        <span class="font-label text-label-sm">{{ $product->track_batch && $product->track_expiry ? 'Batch & Exp' : ($product->track_batch ? 'Batch' : 'Exp') }}</span>
                    </span>
                @else
                    <span class="font-body text-body-sm text-muted">Non-batch</span>
                @endif
            </div>
            <x-error :name="'items.'.$i.'.product_id'" />
        </div>
    </td>
    <td class="px-2 py-2.5">
        <select name="{{ $name('unit_id') }}" data-unit aria-label="Satuan {{ $product->name }}" class="w-20 px-2 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            @foreach ($units as [$unitId, $code, $conversion])
                <option value="{{ $unitId }}" data-conversion="{{ $conversion }}" @selected((int) ($item['unit_id'] ?? 0) === $unitId)>{{ $code }}</option>
            @endforeach
        </select>
        <x-error :name="'items.'.$i.'.unit_id'" />
    </td>
    @if ($tracked)
        <td class="px-2 py-2.5">
            <input type="text" name="{{ $name('batch_no') }}" @required($product->track_batch) aria-label="Batch No. {{ $product->name }}" value="{{ $item['batch_no'] ?? '' }}" placeholder="{{ $product->track_batch ? 'Wajib diisi*' : 'Otomatis' }}" class="w-28 px-2 py-1.5 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            <x-error :name="'items.'.$i.'.batch_no'" />
        </td>
        <td class="px-2 py-2.5">
            <input type="date" name="{{ $name('expired_at') }}" @required($product->track_expiry) aria-label="Tanggal Expired {{ $product->name }}" value="{{ $item['expired_at'] ?? '' }}" class="w-32 px-2 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
            <x-error :name="'items.'.$i.'.expired_at'" />
        </td>
    @else
        <td class="px-2 py-2.5">
            <span class="inline-flex items-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low font-body text-body-sm text-muted w-28">Tidak dilacak</span>
        </td>
        <td class="px-2 py-2.5">
            <span class="inline-flex items-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low font-body text-body-sm text-muted w-32">Tidak dilacak</span>
        </td>
    @endif
    <td class="px-2 py-2.5">
        @if ($locations->isNotEmpty())
            <select name="{{ $name('location_id') }}" aria-label="Lokasi Rak {{ $product->name }}" class="w-24 px-2 py-1.5 rounded border border-outline bg-surface font-mono text-mono-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                <option value="">—</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected((int) ($item['location_id'] ?? 0) === $location->id)>{{ $location->code }}</option>
                @endforeach
            </select>
            <x-error :name="'items.'.$i.'.location_id'" />
        @else
            <span class="inline-flex items-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low font-body text-body-sm text-muted w-24">Tanpa rak</span>
        @endif
    </td>
    <td class="px-2 py-2.5 text-right">
        <input type="number" name="{{ $name('qty') }}" data-qty min="0.0001" step="any" required aria-label="Qty {{ $product->name }}" value="{{ isset($item['qty']) ? (float) $item['qty'] : 1 }}" class="w-16 px-2 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
        <x-error :name="'items.'.$i.'.qty'" />
    </td>
    <td class="px-2 py-2.5 text-right">
        <input type="text" name="{{ $name('unit_cost') }}" data-cost inputmode="decimal" aria-label="Harga Pokok {{ $product->name }}" value="{{ $cost !== null && $cost !== '' ? rupiah($cost, false) : '' }}" class="w-24 px-2 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
        <x-error :name="'items.'.$i.'.unit_cost'" />
    </td>
    <td class="px-2 py-2.5 text-right whitespace-nowrap">
        <span data-subtotal class="font-label text-label-md text-on-surface tabular-nums">{{ rupiah($subtotal) }}</span>
    </td>
    <td class="px-2 py-2.5 text-center">
        @if ($editable)
            <button type="button" data-remove-row aria-label="Hapus {{ $product->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-muted hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">delete</span>
            </button>
        @endif
    </td>
</tr>
