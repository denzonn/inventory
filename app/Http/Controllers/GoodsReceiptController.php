<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesOrders;
use App\Http\Requests\GoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\GoodsReceiptService;
use Illuminate\Http\Request;

/** Penerimaan Barang dari PO: list (tanpa desain, pola list PO), form terima (+split batch), detail. */
class GoodsReceiptController extends Controller
{
    use HandlesOrders;

    public function index(Request $request)
    {
        $query = $this->filterList(GoodsReceipt::inContext(), $request, 'received_at');
        if ($id = $request->integer('party_id')) {
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('supplier_id', $id));
        }

        return view('goods-receipts.index', [
            'receipts' => $query->with(['purchaseOrder.supplier', 'warehouse.branch', 'creator'])->withSum('items as total_qty', 'qty')->withCount('items')
                ->latest('received_at')->latest('id')->paginate(15)->withQueryString(),
            'branches' => $this->branches(),
            'parties' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request)
    {
        $po = PurchaseOrder::with(['supplier', 'warehouse', 'items.product', 'items.unit', 'receipts.items'])->findOrFail($request->integer('purchase_order'));
        abort_unless($request->user()->canAccessWarehouse($po->warehouse_id), 404);
        if (! $po->status->receivable()) {
            return redirect($po->url())->withErrors(['items' => "PO {$po->number} berstatus {$po->status->label()} dan tidak bisa menerima barang."]);
        }

        return view('goods-receipts.create', [
            'po' => $po,
            'locations' => $po->warehouse->use_locations ? Location::where('warehouse_id', $po->warehouse_id)->orderBy('code')->pluck('code') : collect(),
        ]);
    }

    public function store(GoodsReceiptRequest $request, GoodsReceiptService $receipts)
    {
        $po = PurchaseOrder::findOrFail($request->integer('purchase_order_id'));
        abort_unless($request->user()->canAccessWarehouse($po->warehouse_id), 404);

        return $this->attempt(fn () => $receipts->receive($po, $request->validated(), $request->file('photo')),
            'Penerimaan barang diposting. Stok gudang sudah bertambah.', fn ($receipt) => $po->url());
    }

    public function show(Request $request, GoodsReceipt $goodsReceipt)
    {
        abort_unless($request->user()->canAccessWarehouse($goodsReceipt->warehouse_id), 404);

        return view('goods-receipts.show', ['receipt' => $goodsReceipt->load(['purchaseOrder.supplier', 'warehouse.branch', 'items.product', 'items.orderItem.unit', 'items.location', 'creator'])]);
    }
}
