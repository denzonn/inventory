<?php

namespace App\Http\Controllers;

use App\Exports\ViewExport;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/** Posisi Stok: saldo per gudang + produk (rincian per batch/lokasi), filter & export. */
class StockController extends Controller
{
    public function index(Request $request, BranchContext $context)
    {
        $filters = $this->filters($request, $context);
        $query = $this->groups($request, $filters['warehouseIds']);
        $summary = DB::query()->fromSub($query->clone()->toBase(), 'g')
            ->selectRaw('count(*) as items, coalesce(sum(on_hand), 0) as qty, coalesce(sum(value), 0) as value')->first();
        $groups = $query->paginate(20)->withQueryString();

        return view('stocks.index', $filters + [
            'groups' => $groups,
            'children' => $request->boolean('per_batch', true) ? $this->children($groups->getCollection()) : collect(),
            'summary' => $summary,
            'categories' => Category::whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request, BranchContext $context, string $format)
    {
        $filters = $this->filters($request, $context);
        $groups = $this->groups($request, $filters['warehouseIds'])->get();
        $data = ['groups' => $groups, 'children' => $request->boolean('per_batch', true) ? $this->children($groups) : collect()];
        $file = 'posisi-stok-'.now()->format('Ymd-His');

        return $format === 'pdf'
            ? Pdf::loadView('stocks.export', $data + ['pdf' => true])->setPaper('a4', 'landscape')->download("$file.pdf")
            : Excel::download(new ViewExport('stocks.export', $data), "$file.xlsx");
    }

    /** JSON [{sku, name}] untuk saran input scan/cari produk (datalist). */
    public function products(Request $request)
    {
        $q = trim((string) $request->q);

        return Product::where('is_active', true)
            ->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('sku', 'like', "%$q%")
                ->orWhereHas('barcodes', fn ($b) => $b->where('barcode', $q)))
            ->orderBy('name')->limit(10)->get(['sku', 'name']);
    }

    /** Cabang & gudang terpilih (default dari konteks header), selalu dibatasi akses user. */
    private function filters(Request $request, BranchContext $context): array
    {
        $branchId = $request->has('branch_id') ? ($request->integer('branch_id') ?: null) : $context->branchId();
        $warehouses = Warehouse::accessible()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->orderBy('name')->get();
        $requested = $request->has('warehouse_ids')
            ? array_map('intval', (array) $request->input('warehouse_ids'))
            : array_filter([$context->warehouseId()]);
        $selected = array_values(array_intersect($requested, $warehouses->pluck('id')->all()));

        return [
            'branches' => Branch::accessible()->orderBy('name')->get(),
            'branchId' => $branchId,
            'warehouses' => $warehouses,
            'selectedWarehouseIds' => $selected,
            'warehouseIds' => $selected ?: $warehouses->pluck('id')->all(),
        ];
    }

    /** Satu baris per gudang + produk: on_hand, reserved, nilai (qty x harga pokok produk). */
    private function groups(Request $request, array $warehouseIds): Builder
    {
        // ponytail: nilai = qty x products.cost_price; ganti ke rata-rata tertimbang (unit_cost ledger) bila costing dibutuhkan.
        return StockBalance::query()
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->whereIn('stock_balances.warehouse_id', $warehouseIds)
            ->when($request->integer('category_id'), fn ($q, $id) => $q->whereIn('products.category_id', Category::findOrFail($id)->descendantIds()))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('products.name', 'like', "%$s%")->orWhere('products.sku', 'like', "%$s%")))
            ->select('stock_balances.warehouse_id', 'stock_balances.product_id')
            ->selectRaw('sum(stock_balances.qty_on_hand) as on_hand, sum(stock_balances.qty_reserved) as reserved, sum(stock_balances.qty_on_hand * products.cost_price) as value')
            ->groupBy('stock_balances.warehouse_id', 'stock_balances.product_id', 'products.name', 'products.min_stock')
            ->havingRaw('sum(stock_balances.qty_on_hand) <> 0 or sum(stock_balances.qty_reserved) <> 0')
            ->when($request->boolean('low_stock'), fn ($q) => $q->havingRaw('sum(stock_balances.qty_on_hand) < products.min_stock'))
            ->with(['product.baseUnit', 'warehouse'])
            ->orderBy('products.name')->orderBy('stock_balances.warehouse_id');
    }

    /** Rincian baris saldo (batch + lokasi) per "gudang:produk", urut FEFO. */
    private function children(Collection $groups): Collection
    {
        if ($groups->isEmpty()) {
            return collect();
        }

        return StockBalance::with(['batch', 'location'])
            ->whereIn('warehouse_id', $groups->pluck('warehouse_id')->unique())
            ->whereIn('product_id', $groups->pluck('product_id')->unique())
            ->where(fn ($q) => $q->where('qty_on_hand', '<>', 0)->orWhere('qty_reserved', '<>', 0))
            ->get()
            ->sortBy([fn ($a, $b) => ($a->batch?->expired_at?->timestamp ?? PHP_INT_MAX) <=> ($b->batch?->expired_at?->timestamp ?? PHP_INT_MAX), ['id', 'asc']])
            ->groupBy(fn ($b) => $b->warehouse_id.':'.$b->product_id);
    }
}
