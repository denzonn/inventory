{{-- Baris terima (utama / split batch) — inventra_penerimaan_barang.html. $k = index lines[], $item = PurchaseOrderItem, $line = nilai, $split. --}}
@php
    $product = $item->product;
    $remaining = (float) $item->remaining();
    $input = 'px-2 py-1.5 rounded border border-outline bg-surface text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
    $hasErr = fn ($f) => $errors->has("lines.$k.$f");
@endphp
<tr data-line data-item="{{ $item->id }}" class="align-top {{ $split ? 'bg-surface-container-low/50 ' : '' }}hover:bg-surface-container-low transition-colors duration-state-change">
    @if ($split)
        <td class="px-2 py-3 pl-5">
            <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined icon-14 text-muted shrink-0" aria-hidden="true">subdirectory_arrow_right</span>
                <span class="font-body text-body-sm text-on-surface-variant">Batch tambahan (Split)</span>
            </div>
        </td>
        @foreach (range(1, 3) as $_)
            <td class="px-1.5 py-3 text-right font-body text-body-sm text-muted pt-4">—</td>
        @endforeach
    @else
        <td class="px-2 py-3">
            <span class="font-label text-label-md text-on-surface block">{{ $product->name }}</span>
            <span class="font-mono text-mono-sm text-muted block">{{ $product->sku }} · {{ $item->unit->code }}</span>
        </td>
        <td class="px-1.5 py-3 text-right font-body text-body-sm text-on-surface tabular-nums pt-4">{{ qty($item->qty) }}</td>
        <td @class(['px-1.5 py-3 text-right font-body text-body-sm tabular-nums pt-4', 'text-status-approved' => (float) $item->qty_received > 0, 'text-muted' => (float) $item->qty_received <= 0])>{{ qty($item->qty_received) }}</td>
        <td class="px-1.5 py-3 text-right font-label text-label-md text-status-pending tabular-nums pt-4" data-remaining="{{ $remaining }}">{{ qty($remaining) }}</td>
    @endif
    <td class="px-1.5 py-3 text-right">
        <input type="hidden" name="lines[{{ $k }}][purchase_order_item_id]" value="{{ $item->id }}">
        <input type="number" name="lines[{{ $k }}][qty]" data-qty min="0" max="{{ $remaining }}" step="any" value="{{ $line['qty'] ?? '' }}" aria-label="Qty diterima sekarang {{ $product->name }}" class="w-16 {{ $input }} text-body-sm text-right tabular-nums">
    </td>
    <td class="px-1.5 py-3">
        @if ($product->track_batch)
            <div class="flex flex-col gap-0.5">
                <input type="text" name="lines[{{ $k }}][batch_no]" data-required="Batch wajib diisi" value="{{ $line['batch_no'] ?? '' }}" maxlength="60" placeholder="Wajib diisi" aria-label="Batch No {{ $product->name }}" class="w-28 {{ $input }} font-mono text-mono-sm placeholder:text-muted">
                <span data-required-hint hidden class="font-body text-body-sm text-status-rejected">Batch wajib diisi</span>
            </div>
        @else
            <span class="font-body text-body-sm text-muted">—</span>
        @endif
    </td>
    <td class="px-1.5 py-3">
        @if ($product->track_expiry)
            <div class="flex flex-col gap-0.5">
                <input type="date" name="lines[{{ $k }}][expired_at]" data-required="Expired wajib diisi" value="{{ $line['expired_at'] ?? '' }}" aria-label="Tanggal Expired {{ $product->name }}" class="w-32 {{ $input }} text-body-sm tabular-nums">
                <span data-required-hint hidden class="font-body text-body-sm text-status-rejected">Expired wajib diisi</span>
            </div>
        @else
            <span class="font-body text-body-sm text-muted">—</span>
        @endif
    </td>
    <td class="px-1.5 py-3">
        @if ($locations->isNotEmpty())
            <input type="text" name="lines[{{ $k }}][location_code]" list="location-options" value="{{ $line['location_code'] ?? '' }}" maxlength="30" aria-label="Lokasi Rak {{ $product->name }}" class="w-20 {{ $input }} font-mono text-mono-sm">
        @else
            <span class="font-body text-body-sm text-muted">—</span>
        @endif
    </td>
    <td class="px-1.5 py-3 text-right whitespace-nowrap">
        @if ($split)
            <button type="button" data-remove-split aria-label="Hapus split batch" class="inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">close</span>
            </button>
        @else
            <button type="button" data-add-split class="px-2 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                <span class="font-label text-label-sm">+ Batch</span>
            </button>
        @endif
    </td>
</tr>
