{{-- Baris supplier produk: $i, $row {supplier_id, last_price}, $sup (Supplier|null untuk template) --}}
<tr class="supplier-row hover:bg-surface-container-low transition-colors duration-state-change" data-supplier="{{ $sup?->id }}">
    <td class="px-4 py-3 font-mono text-mono-sm text-on-surface-variant tabular-nums">
        <input type="hidden" name="suppliers[{{ $i }}][supplier_id]" value="{{ $sup?->id }}" class="supplier-id">
        <span class="supplier-code">{{ $sup?->code }}</span>
    </td>
    <td class="px-4 py-3">
        <div class="flex flex-col">
            <span class="supplier-name font-label text-label-md text-on-surface">{{ $sup?->name }}</span>
            <span class="supplier-note font-body text-body-sm text-muted">{{ $sup?->contact_person ?? 'Pemasok Terdaftar' }}</span>
        </div>
    </td>
    <td class="px-4 py-3">
        <div class="flex items-stretch max-w-44">
            <span class="inline-flex items-center px-2.5 py-1.5 rounded-l border border-r-0 border-outline bg-surface-container font-label text-label-sm text-on-surface-variant">Rp</span>
            <input type="text" inputmode="decimal" name="suppliers[{{ $i }}][last_price]" value="{{ $row['last_price'] ?? '' }}" aria-label="Harga beli terakhir" class="w-full px-2.5 py-1.5 rounded-r border border-outline bg-surface font-body text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
        </div>
    </td>
    <td class="px-4 py-3">
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-approved-bg text-status-approved">
            <span class="font-label text-label-sm">Aktif</span>
        </span>
    </td>
    <td class="px-4 py-3 text-right">
        <button type="button" aria-label="Hapus supplier" class="remove-supplier-btn inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-status-rejected-bg hover:text-status-rejected transition-colors duration-state-change">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">delete</span>
        </button>
    </td>
</tr>
