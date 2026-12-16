<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDocumentType;
use App\Enums\PurchaseOrderStatus;
use App\Exceptions\StockException;
use App\Http\Controllers\Concerns\HandlesOrders;
use App\Http\Requests\PurchaseOrderRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockBalance;
use App\Models\Supplier;
use App\Services\ApprovalService;
use App\Services\PurchaseOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Purchase Order: list, form draft, detail, ajukan approval, kirim email, tutup, batal, PDF. */
class PurchaseOrderController extends Controller
{
    use HandlesOrders;

    public function __construct(private PurchaseOrderService $orders, private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $base = $this->filterList(PurchaseOrder::inContext(), $request, 'order_date', 'supplier_id');
        $orders = (clone $base)
            ->when($request->status, fn ($q, $s) => $q->whereIn('status', explode(',', $s)))
            ->with(['supplier', 'warehouse.branch'])
            ->withSum('items as qty_base', DB::raw('qty * conversion'))
            ->withSum('items as received_base', DB::raw('qty_received * conversion'))
            ->latest('order_date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('purchase-orders.index', [
            'orders' => $orders,
            'statusCounts' => $this->statusCounts($base),
            'branches' => $this->branches(),
            'parties' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form($request, new PurchaseOrder([
            'status' => PurchaseOrderStatus::Draft,
            'order_date' => today(),
            'expected_date' => today()->addDays(7),
            'tax_enabled' => true,
            'supplier_id' => $request->integer('supplier_id') ?: null,
            'warehouse_id' => $this->formWarehouses()->firstWhere('id', $request->integer('warehouse_id'))?->id ?? $this->contextWarehouseId() ?? $this->formWarehouses()->first()?->id,
        ]));
    }

    public function store(PurchaseOrderRequest $request)
    {
        return $this->persist($request);
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder)
    {
        $po = $this->authorizeOrder($request, $purchaseOrder)->load(['supplier', 'warehouse.branch', 'items.product', 'items.unit', 'creator', 'approver',
            'receipts' => fn ($q) => $q->with('creator')->withSum('items as total_qty', 'qty')->withCount('items')->latest('id')]);

        return view('purchase-orders.show', ['po' => $po, 'activities' => $this->activities($po, PurchaseOrderService::LOG_NAME)]);
    }

    public function edit(Request $request, PurchaseOrder $purchaseOrder)
    {
        abort_unless($this->authorizeOrder($request, $purchaseOrder)->isDraft(), 404);

        return $this->form($request, $purchaseOrder->load('items'));
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder)
    {
        return $this->persist($request, $this->authorizeOrder($request, $purchaseOrder));
    }

    public function submit(Request $request, PurchaseOrder $purchaseOrder)
    {
        $po = $this->authorizeOrder($request, $purchaseOrder);

        return $this->attempt(fn () => $this->approvals->submit($po), "PO {$po->number} diajukan untuk approval.");
    }

    public function send(Request $request, PurchaseOrder $purchaseOrder)
    {
        $po = $this->authorizeOrder($request, $purchaseOrder);

        return $this->attempt(fn () => $this->orders->send($po), "PO {$po->number} dikirim ke email supplier.");
    }

    public function close(Request $request, PurchaseOrder $purchaseOrder)
    {
        $po = $this->authorizeOrder($request, $purchaseOrder);

        return $this->attempt(fn () => $this->orders->close($po), "PO {$po->number} ditutup.");
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder)
    {
        $po = $this->authorizeOrder($request, $purchaseOrder);

        return $this->attempt(fn () => $this->orders->cancel($po), "PO {$po->number} dibatalkan.");
    }

    public function print(Request $request, PurchaseOrder $purchaseOrder)
    {
        $po = $this->authorizeOrder($request, $purchaseOrder);

        return $this->orders->pdf($po)->stream(str_replace('/', '-', $po->number).'.pdf');
    }

    private function persist(PurchaseOrderRequest $request, ?PurchaseOrder $po = null)
    {
        $submit = $request->input('action') === 'submit';
        try {
            $po = $this->orders->save($request->validated(), $po);
            if ($submit) {
                $this->approvals->submit($po);
            }
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return redirect($po->url())->with('status', "PO {$po->number} ".($submit ? 'diajukan untuk approval.' : 'disimpan sebagai draft.'));
    }

    private function form(Request $request, PurchaseOrder $po)
    {
        $warehouses = $this->formWarehouses($po->warehouse_id);
        $products = $this->productOptions('cost_price');
        $items = $request->old('items') ?? $po->items->map(fn ($i) => $i->only(['product_id', 'unit_id', 'qty', 'price', 'discount_percent']))->all();
        if (! $po->exists && ! $items && ($product = Product::where('is_active', true)->find($request->integer('product_id')))) {
            // "Buat PO" dari Dashboard / laporan Stok Minimum: isi baris produk dengan qty kekurangan s/d stok maksimum (atau minimum).
            $onHand = StockBalance::where('warehouse_id', $po->warehouse_id)->where('product_id', $product->id)->sum('qty_on_hand');
            $target = max((float) $product->max_stock, (float) $product->min_stock);
            $items = [['product_id' => $product->id, 'unit_id' => $product->base_unit_id, 'qty' => max(1, $target - (float) $onHand), 'price' => $product->cost_price, 'discount_percent' => 0]];
        }

        // Stok menipis per gudang tujuan: total on hand < stok minimum.
        $low = StockBalance::join('products', 'products.id', '=', 'stock_balances.product_id')
            ->whereIn('warehouse_id', $warehouses->pluck('id'))->where('products.is_active', true)
            ->groupBy('warehouse_id', 'product_id', 'products.min_stock')
            ->havingRaw('sum(qty_on_hand) < products.min_stock')
            ->get(['warehouse_id', 'product_id'])->groupBy('warehouse_id')->map->pluck('product_id');

        return view('purchase-orders.form', [
            'po' => $po,
            'items' => $items,
            'branches' => $this->branches(),
            'warehouses' => $warehouses,
            'suppliers' => Supplier::where('is_active', true)->orWhere('id', $po->supplier_id)->orderBy('name')->get(),
            'products' => $products,
            // Harga beli terakhir per supplier (satuan dasar): {supplier_id: {product_id: harga}}
            'lastPrices' => DB::table('product_supplier')->whereNotNull('last_price')->get(['supplier_id', 'product_id', 'last_price'])
                ->groupBy('supplier_id')->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->product_id => (float) $r->last_price])),
            'lowStock' => $low,
            'minStock' => Product::where('is_active', true)->pluck('min_stock', 'id'),
            'policy' => $this->approvals->policyText(ApprovalDocumentType::PurchaseOrder),
        ]);
    }

    private function authorizeOrder(Request $request, PurchaseOrder $po): PurchaseOrder
    {
        abort_unless($request->user()->canAccessWarehouse($po->warehouse_id), 404);

        return $po;
    }
}
