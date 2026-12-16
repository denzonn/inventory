<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Http\Requests\SupplierRequest;
use App\Models\Batch;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SupplierController extends Controller
{
    /** PO yang belum/tidak mengikat (tidak dihitung ke nilai pembelian). */
    private const UNCOMMITTED = ['draft', 'pending_approval', 'cancelled'];

    public function index(Request $request)
    {
        $suppliers = Supplier::query()
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%$s%")
                ->orWhere('name', 'like', "%$s%")->orWhere('contact_person', 'like', "%$s%")))
            ->withSum(['purchaseOrders as year_total' => fn ($q) => $q->accessible()->whereYear('order_date', now()->year)
                ->whereNotIn('status', self::UNCOMMITTED)], 'total')
            ->orderBy('code')
            ->paginate(15)->withQueryString();

        $editing = $request->filled('edit') ? Supplier::findOrFail($request->integer('edit')) : null;

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'editing' => $editing,
            'showDrawer' => $editing || $request->boolean('create'),
            'nextCode' => 'SUP-'.str_pad((string) (Supplier::max('id') + 1), 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['products' => fn ($q) => $q->with('baseUnit')->orderBy('name')]);

        $warehouseIds = auth()->user()->accessibleWarehouseIds();
        $batches = Batch::where('supplier_id', $supplier->id)->with('product.baseUnit')
            ->withSum(['movements as received_qty' => fn ($q) => $q->where('qty', '>', 0)->whereIn('warehouse_id', $warehouseIds)], 'qty')
            ->withMin(['movements as received_at' => fn ($q) => $q->where('qty', '>', 0)->whereIn('warehouse_id', $warehouseIds)], 'moved_at')
            ->latest('id')->limit(50)->get();

        $orders = PurchaseOrder::accessible()->where('supplier_id', $supplier->id)->with('warehouse.branch')
            ->withMin('receipts as first_received_at', 'received_at')->latest('order_date')->latest('id')->get();
        $committed = $orders->whereNotIn('status.value', self::UNCOMMITTED);
        // Lead time = hari dari tanggal PO ke penerimaan pertama.
        $leadTimes = $orders->filter(fn ($po) => $po->first_received_at)->map(fn ($po) => $po->order_date->diffInDays(Carbon::parse($po->first_received_at)));

        return view('suppliers.show', [
            'supplier' => $supplier,
            'batches' => $batches,
            'orders' => $orders->take(50),
            'kpi' => [
                'count' => $committed->count(),
                'done' => $committed->whereIn('status', [PurchaseOrderStatus::Received, PurchaseOrderStatus::Closed])->count(),
                'year_total' => $committed->filter(fn ($po) => $po->order_date->year === now()->year)->reduce(fn ($c, $po) => bcadd($c, $po->total, 2), '0'),
                'lead_time' => $leadTimes->isEmpty() ? null : round($leadTimes->avg(), 1),
                'lead_count' => $leadTimes->count(),
            ],
        ]);
    }

    public function store(SupplierRequest $request)
    {
        $supplier = Supplier::create($request->validated());

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} berhasil ditambahkan.");
    }

    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $supplier->update($request->validated());

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} berhasil diperbarui.");
    }
}
