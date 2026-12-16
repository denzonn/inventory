<?php

namespace App\Http\Controllers;

use App\Exports\ViewExport;
use App\Models\Branch;
use App\Models\Category;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Monitoring Expired: saldo per batch (+lokasi) yang punya tanggal expired, dikelompokkan
 * expired / <= N hari / N+1–90 hari / aman. N = config('inventory.expiry_alert_days').
 */
class ExpiryController extends Controller
{
    public function index(Request $request, BranchContext $context)
    {
        $filters = $this->filters($request, $context);
        $query = $this->query($request, $filters['warehouseIds']);
        $summary = (clone $query)->reorder()->toBase()
            ->select(DB::raw($this->bucketSql().' as bucket, count(*) as total, coalesce(sum(stock_balances.qty_on_hand * products.cost_price), 0) as value'))
            ->groupBy('bucket')->get()->keyBy('bucket');
        $rows = $this->filterRange($query, $request->range)->paginate(20)->withQueryString();
        $rows->load(['product.baseUnit', 'warehouse', 'location', 'batch.supplier']);

        return view('expiry.index', $filters + [
            'rows' => $rows,
            'summary' => $summary,
            'alertDays' => self::alertDays(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function export(Request $request, BranchContext $context)
    {
        $filters = $this->filters($request, $context);
        $rows = $this->filterRange($this->query($request, $filters['warehouseIds']), $request->range)->get()
            ->load(['product.baseUnit', 'warehouse', 'location', 'batch.supplier']);

        return Excel::download(new ViewExport('expiry.export', ['rows' => $rows]), 'monitoring-expired-'.now()->format('Ymd-His').'.xlsx');
    }

    public static function alertDays(): int
    {
        return max(1, (int) config('inventory.expiry_alert_days', 30));
    }

    private function filters(Request $request, BranchContext $context): array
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

    private function query(Request $request, array $warehouseIds): Builder
    {
        return StockBalance::query()->select('stock_balances.*')
            ->join('batches', 'batches.id', '=', 'stock_balances.batch_id')
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->whereIn('stock_balances.warehouse_id', $warehouseIds)
            ->whereNotNull('batches.expired_at')
            ->where('stock_balances.qty_on_hand', '>', 0)
            ->when($request->integer('category_id'), fn ($q, $id) => $q->where(fn ($c) => $c->where('products.category_id', $id)
                ->orWhereIn('products.category_id', Category::where('parent_id', $id)->pluck('id'))))
            ->orderBy('batches.expired_at')->orderBy('products.name');
    }

    private function filterRange(Builder $query, ?string $range): Builder
    {
        $soon = today()->addDays(self::alertDays())->toDateString();

        return match ($range) {
            'expired' => $query->where('batches.expired_at', '<', today()->toDateString()),
            'soon' => $query->whereBetween('batches.expired_at', [today()->toDateString(), $soon]),
            'watch' => $query->where('batches.expired_at', '>', $soon)->where('batches.expired_at', '<=', today()->addDays(90)->toDateString()),
            'safe' => $query->where('batches.expired_at', '>', today()->addDays(max(90, self::alertDays()))->toDateString()),
            default => $query,
        };
    }

    private function bucketSql(): string
    {
        $today = DB::getPdo()->quote(today()->toDateString());
        $soon = DB::getPdo()->quote(today()->addDays(self::alertDays())->toDateString());
        $watch = DB::getPdo()->quote(today()->addDays(90)->toDateString());

        return "case when batches.expired_at < $today then 'expired' when batches.expired_at <= $soon then 'soon' when batches.expired_at <= $watch then 'watch' else 'safe' end";
    }
}
