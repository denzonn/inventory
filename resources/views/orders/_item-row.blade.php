{{--
    Baris item form PO/SO (inventra_buat_purchase_order.html / inventra_buat_sales_order.html).
    $type = po|so, $i = index (atau "__i__" untuk <template>), $item = [product_id, unit_id, qty, price, discount_percent], $products = productOptions().
    Harga terakhir (PO) / stok tersedia (SO), subtotal & total diisi orders._form-script.
--}}
@php
    $po = $type === 'po';
    $td = $po ? 'px-2 py-3' : 'px-1.5 py-3';
    $selected = collect($products)->firstWhere('id', (int) ($item['product_id'] ?? 0));
    $input = 'px-2 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface text-right tabular-nums focus:border-primary focus:ring-1 focus:ring-primary';
    $n = is_int($i) ? $i + 1 : '';
@endphp
<tr data-item-row class="{{ $type }}-item-row align-top hover:bg-surface-container-low transition-colors duration-state-change">
    <td class="{{ $td }}">
        <select name="items[{{ $i }}][product_id]" data-product required aria-label="Pilih produk baris {{ $n }}" class="w-full {{ $po ? 'px-2.5' : 'px-2' }} py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            <option value="">Pilih produk...</option>
            @foreach ($products as $p)
                <option value="{{ $p['id'] }}" @selected($selected && $selected['id'] === $p['id'])>{{ $p['name'] }} ({{ $p['sku'] }})</option>
            @endforeach
        </select>
        <x-error :name="'items.'.$i.'.product_id'" />
    </td>
    <td class="{{ $td }}">
        <select name="items[{{ $i }}][unit_id]" data-unit required aria-label="Pilih satuan baris {{ $n }}" class="w-20 px-2 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary">
            @foreach ($selected['units'] ?? [] as $u)
                <option value="{{ $u['id'] }}" data-conversion="{{ $u['conversion'] }}" @selected((int) ($item['unit_id'] ?? 0) === $u['id'])>{{ $u['code'] }}</option>
            @endforeach
        </select>
    </td>
    @unless ($po)
        <td class="{{ $td }} pt-4 whitespace-nowrap" data-stock-cell></td>
    @endunless
    <td class="{{ $td }}">
        <div class="flex flex-col items-end gap-0.5">
            <input type="number" name="items[{{ $i }}][qty]" min="0.0001" step="any" required value="{{ isset($item['qty']) ? (float) $item['qty'] : 1 }}" aria-label="Qty baris {{ $n }}" class="item-qty {{ $po ? 'w-20' : 'w-16' }} {{ $input }}">
            @unless ($po)
                <span data-over-hint hidden class="font-body text-body-sm text-status-rejected whitespace-nowrap">Melebihi stok</span>
            @endunless
        </div>
    </td>
    <td class="{{ $td }}">
        <div class="flex flex-col items-end gap-0.5">
            <input type="number" name="items[{{ $i }}][price]" min="0" step="any" required value="{{ isset($item['price']) ? (float) $item['price'] : '' }}" aria-label="Harga satuan baris {{ $n }}" class="item-price {{ $po ? 'w-28' : 'w-24' }} {{ $input }}">
            @if ($po)
                <span data-price-hint class="font-body text-body-sm text-muted tabular-nums whitespace-nowrap"></span>
            @endif
        </div>
    </td>
    <td class="{{ $td }}">
        <input type="number" name="items[{{ $i }}][discount_percent]" min="0" max="100" step="any" value="{{ (float) ($item['discount_percent'] ?? 0) }}" aria-label="Diskon persen baris {{ $n }}" class="item-disc {{ $po ? 'w-16' : 'w-14' }} {{ $input }}">
    </td>
    <td class="{{ $td }} text-right pt-4 whitespace-nowrap">
        <span class="item-subtotal font-label text-label-md text-on-surface tabular-nums">Rp 0</span>
    </td>
    <td class="{{ $td }} text-right pt-3">
        <button type="button" data-delete-row aria-label="Hapus item {{ $n }}" class="inline-flex items-center justify-center {{ $po ? 'w-8 h-8' : 'w-7 h-7' }} rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
            <span class="material-symbols-outlined icon-16" aria-hidden="true">delete</span>
        </button>
    </td>
</tr>
