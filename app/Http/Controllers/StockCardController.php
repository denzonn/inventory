<?php

namespace App\Http\Controllers;

use App\Exports\ViewExport;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

/** Kartu Stok: riwayat ledger per produk (gudang/batch/periode), saldo awal, masuk/keluar, saldo berjalan. */
class StockCardController extends Controller
{
    public function index(Request $request)
    {
        $card = $this->card($request);
        if ($card['product']) {
            $movements = $card['range']->clone()->with(['batch', 'user', 'reference'])
                ->orderByDesc('moved_at')->orderByDesc('id')->paginate(25)->withQueryString();
            // Saldo berjalan (urut terbaru dulu): saldo baris pertama halaman = saldo akhir - mutasi yang lebih baru.
            if ($first = $movements->first()) {
                $newer = $card['range']->clone()->where(fn ($q) => $q->where('moved_at', '>', $first->moved_at)
                    ->orWhere(fn ($q) => $q->where('moved_at', $first->moved_at)->where('id', '>', $first->id)))->sum('qty');
                $balance = (float) $card['closing'] - (float) $newer;
                foreach ($movements as $movement) {
                    $movement->running = $balance;
                    $balance -= (float) $movement->qty;
                }
            }
        }

        return view('stock-cards.index', $card + [
            'movements' => $movements ?? null,
            'products' => Product::where('is_active', true)->orWhere('id', $card['product']?->id)->orderBy('name')->get(['id', 'sku', 'name']),
        ]);
    }

    public function export(Request $request)
    {
        $card = $this->card($request);
        abort_unless($card['product'], 404);
        $balance = (float) $card['opening'];
        $movements = $card['range']->clone()->with(['batch', 'user', 'reference'])->orderBy('moved_at')->orderBy('id')->get()
            ->each(function ($m) use (&$balance) {
                $m->running = $balance += (float) $m->qty;
            });

        return Excel::download(new ViewExport('stock-cards.export', $card + ['movements' => $movements]), 'kartu-stok-'.$card['product']->sku.'.xlsx');
    }

    private function card(Request $request): array
    {
        $warehouses = Warehouse::inContext()->orderBy('name')->get();
        $warehouseId = in_array($request->integer('warehouse_id'), $warehouses->pluck('id')->all(), true) ? $request->integer('warehouse_id') : null;
        $warehouseIds = $warehouseId ? [$warehouseId] : $warehouses->pluck('id')->all();

        $product = $this->product($request, $warehouseIds);
        $batches = $product?->batches()->orderBy('batch_no')->get() ?? collect();
        $batchId = $batches->contains('id', $request->integer('batch_id')) ? $request->integer('batch_id') : null;

        $from = Carbon::parse($request->date_from ?: today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->date_to ?: today())->endOfDay();

        $base = StockMovement::accessible()->whereIn('warehouse_id', $warehouseIds)->where('product_id', $product?->id)
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId));
        $range = $base->clone()->whereBetween('moved_at', [$from, $to]);
        $opening = (float) $base->clone()->where('moved_at', '<', $from)->sum('qty');
        $in = (float) $range->clone()->where('qty', '>', 0)->sum('qty');
        $out = (float) $range->clone()->where('qty', '<', 0)->sum('qty');

        return [
            'product' => $product?->load('baseUnit'),
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'batches' => $batches,
            'batchId' => $batchId,
            'from' => $from,
            'to' => $to,
            'range' => $range,
            'opening' => $opening,
            'in' => $in,
            'out' => $out,
            'closing' => $opening + $in + $out,
        ];
    }

    /** Produk dari ?product_id= atau ?product= (SKU/barcode); default produk pertama yang punya mutasi. */
    private function product(Request $request, array $warehouseIds): ?Product
    {
        if ($request->filled('product')) {
            $id = Product::where('sku', $request->product)->value('id') ?? ProductBarcode::where('barcode', $request->product)->value('product_id');

            return $id ? Product::find($id) : null;
        }
        if ($request->filled('product_id')) {
            return Product::find($request->integer('product_id'));
        }
        $id = StockMovement::whereIn('warehouse_id', $warehouseIds)->latest('moved_at')->value('product_id');

        return $id ? Product::find($id) : null;
    }
}
