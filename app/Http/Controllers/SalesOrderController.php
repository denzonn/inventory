<?php

namespace App\Http\Controllers;

use App\Enums\SalesOrderStatus;
use App\Exceptions\StockException;
use App\Http\Controllers\Concerns\HandlesOrders;
use App\Http\Requests\SalesOrderRequest;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Services\LabelService;
use App\Services\SalesOrderService;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Sales Order: list, form draft, detail (+panel pengiriman FEFO), setujui = reservasi (Fase 4), picking, tutup, batal, picking list PDF. */
class SalesOrderController extends Controller
{
    use HandlesOrders;

    public function __construct(private SalesOrderService $orders) {}

    public function index(Request $request)
    {
        $base = $this->filterList(SalesOrder::inContext(), $request, 'order_date', 'customer_id');
        $orders = (clone $base)
            ->when($request->status, fn ($q, $s) => $q->whereIn('status', explode(',', $s)))
            ->with(['customer', 'warehouse.branch'])
            ->withSum('items as qty_base', DB::raw('qty * conversion'))
            ->withSum('items as delivered_base', DB::raw('qty_delivered * conversion'))
            ->latest('order_date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('sales-orders.index', [
            'orders' => $orders,
            'statusCounts' => $this->statusCounts($base),
            'branches' => $this->branches(),
            'parties' => Customer::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form($request, new SalesOrder([
            'status' => SalesOrderStatus::Draft,
            'order_date' => today(),
            'ship_date' => today()->addDays(2),
            'tax_enabled' => true,
            'warehouse_id' => $this->contextWarehouseId() ?? $this->formWarehouses()->first()?->id,
        ]));
    }

    public function store(SalesOrderRequest $request)
    {
        return $this->persist($request);
    }

    public function show(Request $request, SalesOrder $salesOrder, StockService $stock)
    {
        $so = $this->authorizeOrder($request, $salesOrder)->load(['customer', 'warehouse.branch', 'items.product', 'items.unit', 'creator', 'approver',
            'deliveries' => fn ($q) => $q->with('items.batch')->latest('id')]);
        // Panel "Buat Pengiriman": batch per produk urut FEFO (tanpa yang expired / kosong).
        $batches = $so->status->deliverable() ? $so->items->mapWithKeys(fn ($item) => [$item->id => $stock->batchesFor($so->warehouse_id, $item->product_id)
            ->filter(fn ($b) => $b->batch && ! $b->batch->isExpired() && (float) $b->qty_on_hand > 0)->values()]) : collect();

        return view('sales-orders.show', ['so' => $so, 'batches' => $batches, 'activities' => $this->activities($so, SalesOrderService::LOG_NAME)]);
    }

    public function edit(Request $request, SalesOrder $salesOrder)
    {
        abort_unless($this->authorizeOrder($request, $salesOrder)->isDraft(), 404);

        return $this->form($request, $salesOrder->load('items'));
    }

    public function update(SalesOrderRequest $request, SalesOrder $salesOrder)
    {
        return $this->persist($request, $this->authorizeOrder($request, $salesOrder));
    }

    public function approve(Request $request, SalesOrder $salesOrder)
    {
        $so = $this->authorizeOrder($request, $salesOrder);

        return $this->attempt(fn () => $this->orders->approve($so), "SO {$so->number} disetujui. Stok sudah direservasi.");
    }

    public function picking(Request $request, SalesOrder $salesOrder)
    {
        $so = $this->authorizeOrder($request, $salesOrder);

        return $this->attempt(fn () => $this->orders->startPicking($so), "Picking {$so->number} dimulai.");
    }

    public function close(Request $request, SalesOrder $salesOrder)
    {
        $so = $this->authorizeOrder($request, $salesOrder);

        return $this->attempt(fn () => $this->orders->close($so), "SO {$so->number} ditutup.");
    }

    public function cancel(Request $request, SalesOrder $salesOrder)
    {
        $so = $this->authorizeOrder($request, $salesOrder);

        return $this->attempt(fn () => $this->orders->cancel($so), "SO {$so->number} dibatalkan.");
    }

    /** Picking list PDF: sisa per item + batch FEFO yang disarankan. */
    public function pickingList(Request $request, SalesOrder $salesOrder, StockService $stock, LabelService $labels)
    {
        $so = $this->authorizeOrder($request, $salesOrder)->load(['customer', 'warehouse.branch', 'items.product', 'items.unit']);
        $batches = $so->items->mapWithKeys(fn ($i) => [$i->id => $stock->batchesFor($so->warehouse_id, $i->product_id)->filter(fn ($b) => ! $b->batch?->isExpired())->take(3)]);
        $qr = LabelService::dataUri($labels->qrSvg(LabelService::payload('DOC', $so->number)));

        return Pdf::loadView('sales-orders.picking-list', compact('so', 'batches', 'qr'))->setPaper('a4')
            ->stream('picking-'.str_replace('/', '-', $so->number).'.pdf');
    }

    private function persist(SalesOrderRequest $request, ?SalesOrder $so = null)
    {
        $approve = $request->input('action') === 'approve';
        abort_if($approve && ! $request->user()->can('sales-order.approve'), 403);
        try {
            $so = $this->orders->save($request->validated(), $so);
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }
        if ($approve) {
            try {
                $this->orders->approve($so);
            } catch (StockException $e) {
                return redirect($so->url())->withErrors(['items' => "Draft {$so->number} tersimpan, tetapi gagal disetujui: ".$e->getMessage()]);
            }
        }

        return redirect($so->url())->with('status', "SO {$so->number} ".($approve ? 'disimpan & disetujui. Stok sudah direservasi.' : 'disimpan sebagai draft.'));
    }

    private function form(Request $request, SalesOrder $so)
    {
        $warehouses = $this->formWarehouses($so->warehouse_id);

        return view('sales-orders.form', [
            'so' => $so,
            'items' => $request->old('items') ?? $so->items->map(fn ($i) => $i->only(['product_id', 'unit_id', 'qty', 'price', 'discount_percent']))->all(),
            'branches' => $this->branches(),
            'warehouses' => $warehouses,
            'customers' => Customer::where('is_active', true)->orWhere('id', $so->customer_id)->orderBy('name')->get(),
            'products' => $this->productOptions('sell_price'),
            'stock' => $this->stockByWarehouse($warehouses->pluck('id')->all()),
            'canApprove' => $request->user()->can('sales-order.approve'),
        ]);
    }

    private function authorizeOrder(Request $request, SalesOrder $so): SalesOrder
    {
        abort_unless($request->user()->canAccessWarehouse($so->warehouse_id), 404);

        return $so;
    }
}
