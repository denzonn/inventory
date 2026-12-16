<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Approval;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data Dashboard (inventra_dashboard.html) untuk sekumpulan gudang yang sudah divalidasi aksesnya.
 * Semua angka dari query agregat (tanpa N+1). Nilai stok = qty × products.cost_price (sama dengan Posisi Stok).
 */
class DashboardService
{
    public const OUTSTANDING_PO = [PurchaseOrderStatus::Approved, PurchaseOrderStatus::Sent, PurchaseOrderStatus::PartiallyReceived];

    public const OUTSTANDING_SO = [SalesOrderStatus::PendingApproval, SalesOrderStatus::Approved, SalesOrderStatus::Picking, SalesOrderStatus::PartiallyDelivered];

    /** @param list<int> $warehouseIds */
    public function build(array $warehouseIds, CarbonInterface $from, CarbonInterface $to, User $user): array
    {
        $alertDays = max(1, (int) setting('expiry_alert_days'));
        $value = (float) $this->balances($warehouseIds)->sum(DB::raw('stock_balances.qty_on_hand * products.cost_price'));
        // Nilai akhir bulan lalu = nilai sekarang − nilai mutasi sejak awal bulan ini (harga pokok saat ini).
        $monthChange = (float) StockMovement::join('products', 'products.id', '=', 'stock_movements.product_id')
            ->whereIn('stock_movements.warehouse_id', $warehouseIds)->where('moved_at', '>=', now()->startOfMonth())
            ->sum(DB::raw('stock_movements.qty * products.cost_price'));
        $lastMonth = $value - $monthChange;
        $stocked = $this->balances($warehouseIds)->where('stock_balances.qty_on_hand', '>', 0)
            ->selectRaw('count(distinct stock_balances.product_id) as skus, count(distinct stock_balances.warehouse_id) as warehouses')->first();
        $low = $this->lowStock($warehouseIds);
        $expiring = $this->expiring($warehouseIds, $alertDays);

        return [
            'alertDays' => $alertDays,
            'value' => $value,
            'valueChange' => $lastMonth > 0 ? ($value - $lastMonth) / $lastMonth * 100 : null,
            'skuCount' => (int) $stocked->skus,
            'stockedWarehouses' => (int) $stocked->warehouses,
            'lowCount' => DB::query()->fromSub($low, 'l')->count(),
            'lowStock' => $low->orderByRaw('sum(stock_balances.qty_on_hand) / products.min_stock')->limit(5)->get(),
            'expiringCount' => DB::query()->fromSub($expiring->clone()->select('stock_balances.batch_id')->groupBy('stock_balances.batch_id'), 'e')->count(),
            'expiring' => $expiring->with(['product', 'batch'])->select('stock_balances.batch_id', 'stock_balances.product_id')
                ->selectRaw('sum(stock_balances.qty_on_hand) as qty')
                ->groupBy('stock_balances.batch_id', 'stock_balances.product_id', 'batches.expired_at')
                ->orderBy('batches.expired_at')->limit(5)->get(),
            'chart' => $this->chart($warehouseIds, $from, $to),
            'donut' => $this->donut($warehouseIds),
            'approvalCount' => Approval::awaiting($user)->count(),
            'approvals' => Approval::awaiting($user)->with('approvable')->latest('id')->limit(5)->get(),
            'purchaseOrders' => PurchaseOrder::whereIn('warehouse_id', $warehouseIds)->whereIn('status', self::OUTSTANDING_PO)
                ->with('supplier')->orderBy('expected_date')->limit(5)->get(),
            'salesOrders' => SalesOrder::whereIn('warehouse_id', $warehouseIds)->whereIn('status', self::OUTSTANDING_SO)
                ->with('customer')->orderBy('ship_date')->limit(5)->get(),
        ];
    }

    private function balances(array $warehouseIds): Builder
    {
        return StockBalance::join('products', 'products.id', '=', 'stock_balances.product_id')
            ->whereIn('stock_balances.warehouse_id', $warehouseIds);
    }

    /** Baris gudang + produk dengan total on hand < stok minimum produk (sama dengan filter "Stok menipis" Posisi Stok). */
    public function lowStock(array $warehouseIds): Builder
    {
        return $this->balances($warehouseIds)->where('products.min_stock', '>', 0)
            ->select('stock_balances.warehouse_id', 'stock_balances.product_id')
            ->selectRaw('sum(stock_balances.qty_on_hand) as on_hand')
            ->groupBy('stock_balances.warehouse_id', 'stock_balances.product_id', 'products.min_stock')
            ->havingRaw('sum(stock_balances.qty_on_hand) < products.min_stock')
            ->with(['product.baseUnit', 'warehouse']);
    }

    /** Saldo batch yang expired dalam 0..N hari ke depan. */
    private function expiring(array $warehouseIds, int $days): Builder
    {
        return StockBalance::join('batches', 'batches.id', '=', 'stock_balances.batch_id')
            ->whereIn('stock_balances.warehouse_id', $warehouseIds)
            ->where('stock_balances.qty_on_hand', '>', 0)
            ->whereBetween('batches.expired_at', [today()->toDateString(), today()->addDays($days)->toDateString().' 23:59:59']);
    }

    /**
     * 10 interval (masing-masing ceil(hari/10) hari) unit masuk vs keluar, siap digambar di SVG 640×210 desain.
     *
     * @return array{bars: list<array>, ticks: list<array{y: int, label: string}>}
     */
    private function chart(array $warehouseIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $daily = StockMovement::whereIn('warehouse_id', $warehouseIds)->whereBetween('moved_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('date(moved_at) as day, sum(case when qty > 0 then qty else 0 end) as qty_in, sum(case when qty < 0 then -qty else 0 end) as qty_out')
            ->groupBy(DB::raw('date(moved_at)'))->toBase()->get()->keyBy(fn ($r) => substr($r->day, 0, 10));

        $size = max(1, (int) ceil(($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1) / 10));
        $buckets = [];
        for ($i = 0, $day = $from->copy()->startOfDay(); $i < 10 && $day->lte($to); $i++) {
            $bucket = ['label' => $day->translatedFormat('j M'), 'in' => 0.0, 'out' => 0.0];
            for ($d = 0; $d < $size; $d++, $day->addDay()) {
                $row = $daily[$day->toDateString()] ?? null;
                $bucket['in'] += (float) ($row->qty_in ?? 0);
                $bucket['out'] += (float) ($row->qty_out ?? 0);
            }
            $buckets[] = $bucket;
        }

        $max = max(1, ...array_map(fn ($b) => max($b['in'], $b['out']), $buckets));
        $magnitude = 10 ** max(0, floor(log10($max / 4)));
        $step = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($s) => $s * 4 >= $max);
        $height = 164; // y 20 (atas) .. 184 (garis dasar)

        return [
            'ticks' => collect(range(4, 0))->map(fn ($i) => ['y' => 184 - $i * 41, 'label' => qty($step * $i)])->all(),
            'bars' => collect($buckets)->values()->map(fn ($b, $i) => $b + [
                'x' => 56 + $i * 58,
                'hIn' => round($b['in'] / ($step * 4) * $height),
                'hOut' => round($b['out'] / ($step * 4) * $height),
            ])->all(),
        ];
    }

    /** Nilai stok per gudang: 3 teratas (gudang ke-3 dst. digabung "Gudang Lainnya" bila lebih dari 3). */
    private function donut(array $warehouseIds): Collection
    {
        $values = $this->balances($warehouseIds)->groupBy('stock_balances.warehouse_id')
            ->selectRaw('stock_balances.warehouse_id, sum(stock_balances.qty_on_hand * products.cost_price) as value')
            ->toBase()->get()->where('value', '>', 0)->sortByDesc('value')->values();
        $names = Warehouse::whereIn('id', $values->pluck('warehouse_id'))->pluck('name', 'id');
        $slices = $values->map(fn ($r) => ['name' => $names[$r->warehouse_id], 'value' => (float) $r->value]);
        if ($slices->count() > 3) {
            $slices = $slices->take(2)->push(['name' => 'Gudang Lainnya', 'value' => $slices->slice(2)->sum('value')]);
        }

        $total = $slices->sum('value') ?: 1;
        $circumference = 2 * M_PI * 44;
        $offset = 0;

        return $slices->values()->map(function ($slice, $i) use ($total, $circumference, &$offset) {
            $length = $slice['value'] / $total * $circumference;
            $slice += [
                'percent' => round($slice['value'] / $total * 100),
                'dash' => round($length, 2).' '.round($circumference, 2),
                'offset' => -round($offset, 2),
                'stroke' => ['#1E40AF', '#0D9488', '#64748B'][$i],
                'dot' => ['bg-primary', 'bg-secondary', 'bg-muted'][$i],
            ];
            $offset += $length;

            return $slice;
        });
    }
}
