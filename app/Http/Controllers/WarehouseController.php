<?php

namespace App\Http\Controllers;

use App\Http\Requests\WarehouseRequest;
use App\Models\Branch;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\BranchContext;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(Request $request, BranchContext $context)
    {
        $branchId = $request->has('branch_id') ? $request->integer('branch_id') ?: null : $context->branchId();

        $warehouses = Warehouse::accessible()
            ->with('branch')->withCount('locations')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->orderBy('code')->get();

        $selected = $request->filled('warehouse')
            ? Warehouse::accessible()->findOrFail($request->integer('warehouse'))
            : $warehouses->first();
        $selected?->load(['branch', 'manager', 'locations' => fn ($q) => $q->withCount(['stockBalances as items_count' => fn ($q) => $q->where('qty_on_hand', '>', 0)])]);

        $editing = $request->filled('edit') ? Warehouse::accessible()->findOrFail($request->integer('edit')) : null;
        $location = $selected && $request->filled('location') && $request->location !== 'new'
            ? $selected->locations()->findOrFail($request->integer('location'))
            : null;

        return view('warehouses.index', [
            'warehouses' => $warehouses,
            'stockStats' => StockBalance::join('products', 'products.id', '=', 'stock_balances.product_id')
                ->whereIn('warehouse_id', $warehouses->pluck('id'))->where('qty_on_hand', '>', 0)->groupBy('warehouse_id')
                ->selectRaw('warehouse_id, count(distinct product_id) as skus, sum(qty_on_hand * products.cost_price) as value')
                ->get()->keyBy('warehouse_id'),
            'branches' => Branch::accessible()->orderBy('name')->get(),
            'branchId' => $branchId,
            'selected' => $selected,
            'editing' => $editing,
            'showDrawer' => $editing || $request->boolean('create'),
            'location' => $location,
            'showLocationDrawer' => $selected && $request->filled('location'),
            'userCount' => $selected ? $this->userCount($selected) : 0,
            'users' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(WarehouseRequest $request)
    {
        $warehouse = Warehouse::create($request->validated());

        return redirect()->route('warehouses.index', ['warehouse' => $warehouse->id])->with('status', "Gudang {$warehouse->name} berhasil ditambahkan.");
    }

    public function update(WarehouseRequest $request, Warehouse $warehouse)
    {
        abort_unless($request->user()->canAccessWarehouse($warehouse->id), 404);
        $warehouse->update($request->validated());

        return redirect()->route('warehouses.index', ['warehouse' => $warehouse->id])->with('status', "Gudang {$warehouse->name} berhasil diperbarui.");
    }

    /** Pengguna aktif yang punya akses ke gudang ini (lihat User::accessibleWarehouseIds). */
    private function userCount(Warehouse $warehouse): int
    {
        return User::where('is_active', true)
            ->where(fn ($q) => $q->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))
                ->orWhere(fn ($q) => $q->whereHas('branches', fn ($q) => $q->whereKey($warehouse->branch_id))
                    ->where(fn ($q) => $q->doesntHave('warehouses')->orWhereHas('warehouses', fn ($q) => $q->whereKey($warehouse->id)))))
            ->count();
    }
}
