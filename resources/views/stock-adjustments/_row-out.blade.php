{{-- Baris item Stok Keluar (inventra_stok_keluar_baru.html). Vars: $i, $product, $item, $batches (StockService::batchesFor, FEFO), $editable --}}
@php
    $name = fn ($field) => "items[$i][$field]";
    $tracked = $product->tracksBatch();
    $unitCode = $product->baseUnit->code;
    $units = collect([[$product->base_unit_id, $unitCode, 1]])
        ->merge($product->units->map(fn ($u) => [$u->unit_id, $u->unit->code, (float) $u->conversion]));
    $suggestedId = $batches->first(fn ($b) => $b->batch && ! $b->batch->isExpired())?->batch->id;
    $selectedId = (int) ($item['batch_id'] ?? 0);
    $selected = $tracked ? $batches->first(fn ($b) => $b->batch?->id === $selectedId) : null;
    if ($tracked && $selectedId && ! $selected && ($missing = \App\Models\Batch::find($selectedId))) {
        // Batch dokumen lama yang stoknya sudah habis tetap ditampilkan.
        $batches = $batches->push($selected = (object) ['batch' => $missing, 'qty_on_hand' => '0', 'available' => '0']);
    }
    $available = $tracked
        ? ($selected ? $selected->available : $batches->filter(fn ($b) => $b->batch && ! $b->batch->isExpired())->sum(fn ($b) => (float) $b->available))
        : $batches->sum(fn ($b) => (float) $b->available);
@endphp
<tr data-item-row class="hover:bg-surface-container-low transition-colors duration-state-change align-top">
    <td class="px-3 py-3">
        <input type="hidden" name="{{ $name('product_id') }}" value="{{ $product->id }}">
        <div class="flex flex-col min-w-0">
            <span class="font-label text-label-md text-on-surface">{{ $product->name }}</span>
            <span class="font-mono text-mono-sm text-primary">{{ $product->sku }}</span>
            <x-error :name="'items.'.$i.'.product_id'" />
        </div>
    </td>
    <td class="px-2.5 py-3">
        <select name="{{ $name('unit_id') }}" data-unit aria-label="Satuan {{ $product->name }}" class="w-20 px-2 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            @foreach ($units as [$unitId, $code, $conversion])
                <option value="{{ $unitId }}" data-conversion="{{ $conversion }}" @selected((int) ($item['unit_id'] ?? 0) === $unitId)>{{ $code }}</option>
            @endforeach
        </select>
        <x-error :name="'items.'.$i.'.unit_id'" />
    </td>
    @if ($tracked)
        <td class="px-2.5 py-3">
            <div class="flex flex-col gap-1">
                <select name="{{ $name('batch_id') }}" data-batch aria-label="Batch {{ $product->name }}" class="w-64 px-2.5 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
                    <option value="" data-available="{{ $batches->filter(fn ($b) => $b->batch && ! $b->batch->isExpired())->sum(fn ($b) => (float) $b->available) }}" data-expiry="" data-days="">Otomatis (FEFO)</option>
                    @foreach ($batches->filter(fn ($b) => $b->batch) as $b)
                        <option value="{{ $b->batch->id }}" data-available="{{ (float) $b->available }}" data-expiry="{{ $b->batch->expired_at?->translatedFormat('d M Y') }}" data-days="{{ $b->batch->daysToExpiry() }}" @selected($selectedId === $b->batch->id) @if ($b->batch->id === $suggestedId) data-suggested @endif>
                            {{ $b->batch->batch_no }}{{ $b->batch->expired_at ? ' · Exp '.$b->batch->expired_at->translatedFormat('d M Y') : '' }} ({{ qty($b->available) }}){{ $b->batch->isExpired() ? ' — Expired' : ($b->batch->id === $suggestedId ? ' — Disarankan' : '') }}
                        </option>
                    @endforeach
                </select>
                <span data-fefo-badge @if (! $selectedId || $selectedId !== $suggestedId) hidden @endif class="inline-flex items-center gap-1 self-start px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container">
                    <span class="material-symbols-outlined icon-14" aria-hidden="true">auto_awesome</span>
                    <span class="font-label text-label-sm">FEFO: Disarankan</span>
                </span>
                <x-error :name="'items.'.$i.'.batch_id'" />
            </div>
        </td>
        <td class="px-2.5 py-3 whitespace-nowrap">
            <div data-expiry-cell class="flex flex-col gap-1">
                @if ($selected?->batch->expired_at)
                    @php $days = $selected->batch->daysToExpiry(); @endphp
                    <span class="font-body text-body-sm text-on-surface tabular-nums">{{ $selected->batch->expired_at->translatedFormat('d M Y') }}</span>
                    @if ($days <= 90)
                        <span @class(['inline-flex items-center self-start px-2 py-0.5 rounded-full', 'bg-status-rejected-bg text-status-rejected' => $days <= 14, 'bg-status-pending-bg text-status-pending' => $days > 14])>
                            <span class="font-label text-label-sm tabular-nums">{{ $days < 0 ? 'Expired' : $days.' hr lagi' }}</span>
                        </span>
                    @endif
                @else
                    <span class="font-body text-body-sm text-muted">—</span>
                @endif
            </div>
        </td>
    @else
        <td class="px-2.5 py-3">
            <span class="inline-flex items-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low font-body text-body-sm text-muted w-28">Tidak dilacak</span>
        </td>
        <td class="px-2.5 py-3">
            <span class="inline-flex items-center px-2.5 py-1.5 rounded border border-outline-variant bg-surface-container-low font-body text-body-sm text-muted w-28">Tidak dilacak</span>
        </td>
    @endif
    <td class="px-2.5 py-3 text-right whitespace-nowrap">
        <span class="font-label text-label-md text-on-surface tabular-nums"><span data-available="{{ (float) $available }}">{{ qty($available) }}</span> {{ $unitCode }}</span>
    </td>
    <td class="px-2.5 py-3 text-right">
        <div class="flex flex-col items-end gap-1">
            <input type="number" name="{{ $name('qty') }}" data-qty min="0.0001" step="any" required aria-label="Qty Keluar {{ $product->name }}" value="{{ isset($item['qty']) ? (float) $item['qty'] : 1 }}" class="w-20 px-2.5 py-1.5 rounded border border-outline bg-surface font-body text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
            <span data-qty-error class="hidden font-label text-label-sm text-status-rejected whitespace-nowrap"></span>
            <x-error :name="'items.'.$i.'.qty'" />
        </div>
    </td>
    <td class="px-2.5 py-3 text-center">
        @if ($editable)
            <button type="button" data-remove-row aria-label="Hapus {{ $product->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-muted hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">delete</span>
            </button>
        @endif
    </td>
</tr>
