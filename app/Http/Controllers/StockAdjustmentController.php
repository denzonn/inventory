<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\StockDirection;
use App\Enums\StockReason;
use App\Exceptions\StockException;
use App\Http\Controllers\Concerns\BuildsItemRows;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\BranchContext;
use App\Services\StockAdjustmentService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Stok Masuk (stock-ins.*) & Stok Keluar (stock-outs.*) manual — satu controller, arah dari nama route. */
class StockAdjustmentController extends Controller
{
    use BuildsItemRows;

    public function __construct(private StockAdjustmentService $documents, private StockService $stock, private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $direction = $this->direction($request);
        $base = StockAdjustment::inContext()->where('direction', $direction)
            ->when($request->integer('warehouse_id'), fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->reason, fn ($q, $r) => $q->where('reason', $r))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when($request->search, fn ($q, $s) => $q->where('number', 'like', "%$s%"));

        $documents = (clone $base)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->with(['warehouse.branch', 'creator'])
            ->withCount('items')
            ->withSum('items as total_qty', DB::raw('qty * conversion'))
            ->withSum('items as total_value', DB::raw('qty * coalesce(unit_cost, 0)'))
            ->latest('date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('stock-adjustments.index', [
            'direction' => $direction,
            'documents' => $documents,
            'statusCounts' => (clone $base)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'warehouses' => $this->warehouses(),
        ]);
    }

    public function create(Request $request, BranchContext $context)
    {
        $direction = $this->direction($request);
        // Monitoring Expired -> "Buat Pemusnahan": ?balances[]=id&reason=expired
        [$warehouseId, $items] = $direction === StockDirection::Out ? $this->itemsFromBalances($request) : [null, []];
        $doc = new StockAdjustment([
            'direction' => $direction,
            'status' => DocumentStatus::Draft,
            'date' => today(),
            'warehouse_id' => $warehouseId ?? $context->warehouseId() ?? $this->warehouses()->first()?->id,
            'reason' => StockReason::tryFrom((string) $request->reason)?->direction() === $direction
                ? StockReason::from($request->reason)
                : ($direction === StockDirection::In ? StockReason::CustomerReturn : StockReason::Damaged),
        ]);

        return $this->form($request, $doc, $items);
    }

    public function store(StockAdjustmentRequest $request)
    {
        $doc = $this->documents->save($request->direction(), $request->validated(), null, $request->file('photo'));

        return $this->afterSave($request, $doc, 'disimpan sebagai draft');
    }

    public function show(Request $request, StockAdjustment $stockAdjustment)
    {
        return $this->form($request, $this->authorizeDocument($request, $stockAdjustment));
    }

    public function update(StockAdjustmentRequest $request, StockAdjustment $stockAdjustment)
    {
        $doc = $this->authorizeDocument($request, $stockAdjustment);
        try {
            $this->documents->save($request->direction(), $request->validated(), $doc, $request->file('photo'));
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return $this->afterSave($request, $doc, 'diperbarui');
    }

    public function submit(Request $request, StockAdjustment $stockAdjustment)
    {
        $doc = $this->authorizeDocument($request, $stockAdjustment);
        try {
            $this->approvals->submit($doc);
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()]);
        }

        return back()->with('status', $this->submittedMessage($doc));
    }

    public function cancel(Request $request, StockAdjustment $stockAdjustment)
    {
        $doc = $this->authorizeDocument($request, $stockAdjustment);
        try {
            $this->documents->cancel($doc);
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()]);
        }

        return back()->with('status', "Dokumen {$doc->number} dibatalkan.");
    }

    /** HTML satu baris item untuk produk hasil scan/cari (?q=SKU|barcode|nama&warehouse_id=&i=). */
    public function row(Request $request)
    {
        $direction = $this->direction($request);
        $data = $request->validate([
            'q' => ['required', 'string', 'max:100'],
            'warehouse_id' => ['required', 'integer', 'in:'.implode(',', $request->user()->accessibleWarehouseIds())],
            'i' => ['required', 'alpha_num', 'max:20'],
        ]);
        $product = $this->findProduct($data['q']);
        if (! $product) {
            return response()->json(['message' => "Produk \"{$data['q']}\" tidak ditemukan atau tidak unik. Ketik SKU/barcode lengkap."], 404);
        }

        $row = $this->rows($direction, (int) $data['warehouse_id'], [[
            'product_id' => $product->id, 'unit_id' => $product->base_unit_id, 'qty' => 1, 'unit_cost' => (float) $product->cost_price,
        ]], suggest: true)[0];

        return view('stock-adjustments._row-'.$direction->value, ['i' => $data['i'], 'editable' => true] + $row);
    }

    private function form(Request $request, StockAdjustment $doc, array $prefill = [])
    {
        $direction = $doc->direction;
        $items = $request->old('items') ?? ($prefill ?: null) ?? $doc->items->map(fn ($item) => $item->only(['product_id', 'unit_id', 'qty', 'unit_cost', 'batch_id', 'batch_no', 'location_id'])
            + ['expired_at' => $item->expired_at?->toDateString()])->all();
        $warehouseId = (int) $request->old('warehouse_id', $doc->warehouse_id);
        $editable = $doc->isDraft() && $request->user()->can('stok.create');

        return view('stock-adjustments.form-'.$direction->value, [
            'doc' => $doc,
            'direction' => $direction,
            'warehouses' => $this->warehouses($doc->warehouse_id),
            'rows' => $warehouseId ? $this->rows($direction, $warehouseId, $items) : [],
            'editable' => $editable,
            'canCancel' => $doc->isDraft() && $request->user()->can('stok.update'),
        ]);
    }

    private function afterSave(StockAdjustmentRequest $request, StockAdjustment $doc, string $verb)
    {
        $route = $request->direction()->route('show');
        if ($request->input('action') !== 'submit') {
            return redirect()->route($route, $doc)->with('status', "Dokumen {$doc->number} berhasil {$verb}.");
        }
        try {
            $this->approvals->submit($doc);
        } catch (StockException $e) {
            return redirect()->route($route, $doc)->withErrors(['items' => "Draft {$doc->number} tersimpan, tetapi gagal diajukan: ".$e->getMessage()]);
        }

        return redirect()->route($route, $doc)->with('status', $this->submittedMessage($doc));
    }

    /** Tanpa aturan approval dokumen langsung diposting (disetujui otomatis). */
    private function submittedMessage(StockAdjustment $doc): string
    {
        return $doc->status === DocumentStatus::Posted
            ? "Dokumen {$doc->number} disetujui otomatis dan diposting. Stok sudah diperbarui."
            : "Dokumen {$doc->number} diajukan untuk approval.";
    }

    private function authorizeDocument(Request $request, StockAdjustment $doc): StockAdjustment
    {
        abort_unless($doc->direction === $this->direction($request) && $request->user()->canAccessWarehouse($doc->warehouse_id), 404);

        return $doc;
    }

    private function direction(Request $request): StockDirection
    {
        return StockDirection::fromRoute($request->route()->getName());
    }

    /** Gudang aktif dalam konteks cabang/gudang header (+ gudang dokumen yang sedang dibuka). */
    private function warehouses(?int $include = null)
    {
        return Warehouse::inContext()->where('is_active', true)->orWhere('id', $include)->with('branch')->orderBy('name')->get();
    }
}
