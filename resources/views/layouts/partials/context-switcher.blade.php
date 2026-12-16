{{-- Branch switcher & filter gudang (header inventra_dashboard.html). Pilihan disimpan di session lewat POST /context. --}}
@php
    $context = app(\App\Services\BranchContext::class);
    $ctxBranches = \App\Models\Branch::accessible()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    $ctxBranchId = $context->branchId();
    $ctxWarehouses = \App\Models\Warehouse::whereIn('id', $context->warehouseIds(ignoreSelected: true))->orderBy('name')->get(['id', 'name']);
    $ctxWarehouseId = $context->warehouseId();
    $ctxBranchLabel = $ctxBranchId ? 'Cabang: '.$ctxBranches->firstWhere('id', $ctxBranchId)?->name : 'Semua Cabang';
    $ctxWarehouseLabel = $ctxWarehouseId ? $ctxWarehouses->firstWhere('id', $ctxWarehouseId)?->name : 'Gudang: Semua Gudang';
    $optOn = 'dropdown-option w-full text-left px-3 py-2 text-body-sm text-primary font-semibold bg-primary-container flex items-center justify-between';
    $optOff = 'dropdown-option w-full text-left px-3 py-2 text-body-sm text-on-surface hover:bg-surface-container-low';
@endphp
<div class="relative min-w-0" data-dropdown>
    <button type="button" id="branch-btn" aria-haspopup="listbox" aria-expanded="false" class="dropdown-trigger inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded bg-secondary-container text-on-secondary-container border border-outline-variant hover:bg-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined ms-18 text-on-secondary-container shrink-0" aria-hidden="true">apartment</span>
        <span id="branch-label" class="font-label text-label-md whitespace-nowrap">{{ $ctxBranchLabel }}</span>
        <span class="material-symbols-outlined ms-16 text-on-surface-variant shrink-0" aria-hidden="true">expand_more</span>
    </button>
    <form method="POST" action="{{ route('context.update') }}" class="dropdown-menu hidden absolute left-0 mt-1.5 w-60 rounded bg-surface border border-outline-variant shadow-dropdown py-1 z-30" role="listbox" aria-label="Pilih Cabang">
        @csrf
        @foreach ($ctxBranches as $branch)
            <button type="submit" name="branch_id" value="{{ $branch->id }}" class="{{ $branch->id === $ctxBranchId ? $optOn : $optOff }}">
                <span>Cabang: {{ $branch->name }}</span>
                @if ($branch->id === $ctxBranchId)
                    <span class="material-symbols-outlined ms-16" aria-hidden="true">check</span>
                @endif
            </button>
        @endforeach
        @if ($ctxBranches->count() > 1)
            <button type="submit" name="branch_id" value="" class="dropdown-option w-full text-left px-3 py-2 text-body-sm {{ $ctxBranchId ? 'text-on-surface-variant' : 'text-primary font-semibold bg-primary-container' }} border-t border-outline-variant mt-1 pt-2 hover:bg-surface-container-low">
                <span>Semua Cabang</span>
            </button>
        @endif
    </form>
</div>

<div class="relative min-w-0" data-dropdown>
    <button type="button" id="warehouse-btn" aria-haspopup="listbox" aria-expanded="false" class="dropdown-trigger inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded bg-surface text-on-surface border border-outline hover:bg-surface-container-low transition-colors duration-state-change">
        <span class="material-symbols-outlined ms-18 text-on-surface-variant shrink-0" aria-hidden="true">warehouse</span>
        <span id="warehouse-label" class="font-label text-label-md whitespace-nowrap">{{ $ctxWarehouseLabel }}</span>
        <span class="material-symbols-outlined ms-16 text-on-surface-variant shrink-0" aria-hidden="true">expand_more</span>
    </button>
    <form method="POST" action="{{ route('context.update') }}" class="dropdown-menu hidden absolute left-0 mt-1.5 w-64 rounded bg-surface border border-outline-variant shadow-dropdown py-1 z-30" role="listbox" aria-label="Filter Gudang">
        @csrf
        <input type="hidden" name="branch_id" value="{{ $ctxBranchId }}">
        <button type="submit" name="warehouse_id" value="" class="{{ $ctxWarehouseId ? $optOff : $optOn }}">
            <span>Gudang: Semua Gudang</span>
            @unless ($ctxWarehouseId)
                <span class="material-symbols-outlined ms-16" aria-hidden="true">check</span>
            @endunless
        </button>
        @foreach ($ctxWarehouses as $warehouse)
            <button type="submit" name="warehouse_id" value="{{ $warehouse->id }}" class="{{ $warehouse->id === $ctxWarehouseId ? $optOn : $optOff }}">
                <span>{{ $warehouse->name }}</span>
                @if ($warehouse->id === $ctxWarehouseId)
                    <span class="material-symbols-outlined ms-16" aria-hidden="true">check</span>
                @endif
            </button>
        @endforeach
    </form>
</div>
