<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesOrders;
use App\Http\Requests\DeliveryRequest;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\SalesOrder;
use App\Services\DeliveryService;
use App\Services\LabelService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** Pengiriman / surat jalan: list (pola list SO), buat dari panel detail SO, detail, cetak surat jalan PDF. */
class DeliveryController extends Controller
{
    use HandlesOrders;

    public function index(Request $request)
    {
        $query = $this->filterList(Delivery::inContext(), $request, 'delivered_at');
        if ($id = $request->integer('party_id')) {
            $query->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $id));
        }

        return view('deliveries.index', [
            'deliveries' => $query->with(['salesOrder.customer', 'warehouse.branch', 'creator', 'items.batch'])->withSum('items as total_qty', 'qty')
                ->latest('delivered_at')->latest('id')->paginate(15)->withQueryString(),
            'branches' => $this->branches(),
            'parties' => Customer::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(DeliveryRequest $request, SalesOrder $salesOrder, DeliveryService $deliveries)
    {
        abort_unless($request->user()->canAccessWarehouse($salesOrder->warehouse_id), 404);

        return $this->attempt(fn () => $deliveries->deliver($salesOrder, $request->validated()), 'Surat jalan dibuat. Stok gudang sudah berkurang.');
    }

    public function show(Request $request, Delivery $delivery)
    {
        abort_unless($request->user()->canAccessWarehouse($delivery->warehouse_id), 404);

        return view('deliveries.show', ['delivery' => $delivery->load(['salesOrder.customer', 'warehouse.branch', 'items.product', 'items.orderItem.unit', 'items.batch', 'creator'])]);
    }

    public function print(Request $request, Delivery $delivery, LabelService $labels)
    {
        abort_unless($request->user()->canAccessWarehouse($delivery->warehouse_id), 404);
        $delivery->load(['salesOrder.customer', 'warehouse.branch', 'items.product', 'items.orderItem.unit', 'items.batch', 'creator']);
        $qr = LabelService::dataUri($labels->qrSvg(LabelService::payload('DOC', $delivery->number)));

        return Pdf::loadView('deliveries.surat-jalan', compact('delivery', 'qr'))->setPaper('a4')
            ->stream('surat-jalan-'.str_replace('/', '-', $delivery->number).'.pdf');
    }
}
