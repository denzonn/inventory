<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\StockDirection;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\StockBalance;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Baris item dokumen stok (partial stock-adjustments._row-in / _row-out): dipakai Stok Masuk/Keluar & Transfer. */
trait BuildsItemRows
{
    /**
     * Data per baris: produk (+satuan), nilai item, lokasi gudang, batch tersedia (FEFO).
     *
     * @return list<array{product: Product, item: array, locations: Collection, batches: Collection}>
     */
    protected function rows(StockDirection $direction, int $warehouseId, array $items, bool $suggest = false): array
    {
        $products = Product::with(['baseUnit', 'units.unit'])->findMany(array_column($items, 'product_id'))->keyBy('id');
        $locations = Location::where('warehouse_id', $warehouseId)->orderBy('code')->get();
        $stock = app(StockService::class);

        return collect($items)->filter(fn ($item) => isset($products[$item['product_id'] ?? 0]))->map(function ($item, $i) use ($direction, $warehouseId, $products, $locations, $suggest, $stock) {
            $product = $products[$item['product_id']];
            $batches = $direction === StockDirection::Out ? $stock->batchesFor($warehouseId, $product->id) : collect();
            if ($suggest && $product->tracksBatch()) {
                $item['batch_id'] = $batches->first(fn ($b) => $b->batch && ! $b->batch->isExpired())?->batch->id;
            }

            return ['i' => $i, 'product' => $product, 'item' => $item, 'locations' => $locations, 'batches' => $batches];
        })->values()->all();
    }

    protected function findProduct(string $q): ?Product
    {
        $q = trim($q);
        $id = ProductBarcode::where('barcode', $q)->value('product_id')
            ?? Product::where('sku', $q)->value('id');
        if (! $id) {
            $matches = Product::where('name', 'like', "%$q%")->limit(2)->pluck('id');
            $id = $matches->count() === 1 ? $matches->first() : null;
        }

        return $id ? Product::where('is_active', true)->find($id) : null;
    }

    /**
     * Prefill dari Monitoring Expired (?balances[]=id): baris saldo di gudang pertama yang dipilih.
     *
     * @return array{0: ?int, 1: list<array>} [warehouse_id, items]
     */
    protected function itemsFromBalances(Request $request): array
    {
        $balances = StockBalance::accessible()->with('product')->whereIn('id', array_map('intval', (array) $request->input('balances', [])))
            ->where('qty_on_hand', '>', 0)->get();
        $warehouseId = $balances->first()?->warehouse_id;

        return [$warehouseId, $balances->where('warehouse_id', $warehouseId)->map(fn (StockBalance $b) => [
            'product_id' => $b->product_id, 'unit_id' => $b->product->base_unit_id, 'qty' => (float) $b->available(),
            'batch_id' => $b->batch_id, 'location_id' => $b->location_id,
        ])->values()->all()];
    }
}
