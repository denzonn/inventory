<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Branch;
use App\Models\Warehouse;
use App\Services\BranchContext;
use Illuminate\Http\Request;

/** Filter cabang + satu gudang (default = konteks header), selalu dibatasi akses user. */
trait FiltersLocation
{
    /** @return array{branches: mixed, branchId: ?int, warehouses: mixed, warehouseId: ?int, warehouseIds: list<int>} */
    protected function locationFilters(Request $request, BranchContext $context): array
    {
        $branchId = $request->has('branch_id') ? ($request->integer('branch_id') ?: null) : $context->branchId();
        $warehouses = Warehouse::accessible()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->orderBy('name')->get();
        $warehouseId = $request->has('warehouse_id') ? $request->integer('warehouse_id') : $context->warehouseId();
        $warehouseId = $warehouses->contains('id', $warehouseId) ? $warehouseId : null;

        return [
            'branches' => Branch::accessible()->orderBy('name')->get(),
            'branchId' => $branchId,
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'warehouseIds' => $warehouseId ? [$warehouseId] : $warehouses->pluck('id')->all(),
        ];
    }
}
