<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\StockException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/** Bersama untuk PO, SO, Penerimaan, Pengiriman: filter list, data form item, aksi service + pesan error. */
trait HandlesOrders
{
    /** Filter bar list (cabang, mitra, bulan, cari). $partyColumn = supplier_id / customer_id pada tabel dokumen. */
    protected function filterList(Builder $query, Request $request, string $dateColumn, ?string $partyColumn = null): Builder
    {
        $table = $query->getModel()->getTable();

        return $query
            ->when($request->integer('branch_id'), fn ($q, $id) => $q->whereIn("$table.warehouse_id", Warehouse::where('branch_id', $id)->pluck('id')))
            ->when($partyColumn && $request->integer('party_id'), fn ($q) => $q->where($partyColumn, $request->integer('party_id')))
            ->when($request->month, fn ($q, $m) => $q->whereYear("$table.$dateColumn", substr($m, 0, 4))->whereMonth("$table.$dateColumn", substr($m, 5, 2)))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where("$table.number", 'like', "%$s%")
                ->when($partyColumn, fn ($w) => $w->orWhereHas(str_replace('_id', '', $partyColumn), fn ($p) => $p->where('name', 'like', "%$s%")))));
    }

    protected function branches()
    {
        return Branch::accessible()->orderBy('name')->get();
    }

    /** Gudang aktif dalam konteks header (+ gudang dokumen) dengan cabangnya. */
    protected function formWarehouses(?int $include = null)
    {
        return Warehouse::inContext()->where('is_active', true)->orWhere('id', $include)->with('branch')->orderBy('name')->get();
    }

    /** Produk aktif + satuan untuk select baris item (JSON di form). $price = kolom harga default (cost_price/sell_price). */
    protected function productOptions(string $price): array
    {
        return Product::with(['baseUnit', 'units.unit'])->where('is_active', true)->orderBy('name')->get()->map(fn (Product $p) => [
            'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => (float) $p->{$price},
            'units' => collect([['id' => $p->base_unit_id, 'code' => $p->baseUnit->code, 'conversion' => 1]])
                ->concat($p->units->map(fn ($u) => ['id' => $u->unit_id, 'code' => $u->unit->code, 'conversion' => (float) $u->conversion]))->values(),
        ])->all();
    }

    /** Saldo per gudang => [product_id => qty] (satuan dasar); $available = on hand - reserved. */
    protected function stockByWarehouse(array $warehouseIds, bool $available = true): array
    {
        return StockBalance::whereIn('warehouse_id', $warehouseIds)
            ->select('warehouse_id', 'product_id')
            ->selectRaw($available ? 'sum(qty_on_hand - qty_reserved) as qty' : 'sum(qty_on_hand) as qty')
            ->groupBy('warehouse_id', 'product_id')->get()
            ->groupBy('warehouse_id')->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->product_id => (float) $r->qty]))->all();
    }

    protected function activities(Model $doc, string $log)
    {
        return Activity::forSubject($doc)->where('log_name', $log)->with('causer')->latest('id')->get();
    }

    /** Jalankan aksi service; StockException => kembali dengan pesan error. $to(result) = URL tujuan (default: kembali). */
    protected function attempt(callable $action, string $message, ?callable $to = null)
    {
        try {
            $result = $action();
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return ($to ? redirect($to($result)) : back())->with('status', $message);
    }

    protected function contextWarehouseId(): ?int
    {
        return app(BranchContext::class)->warehouseId();
    }

    /** Count per status untuk tab list. */
    protected function statusCounts(Builder $query)
    {
        return (clone $query)->toBase()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
    }
}
