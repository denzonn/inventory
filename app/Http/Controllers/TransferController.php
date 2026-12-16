<?php

namespace App\Http\Controllers;

use App\Enums\StockDirection;
use App\Enums\TransferStatus;
use App\Exceptions\StockException;
use App\Http\Controllers\Concerns\BuildsItemRows;
use App\Http\Requests\TransferRequest;
use App\Models\Transfer;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\BranchContext;
use App\Services\LabelService;
use App\Services\TransferService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/** Transfer Gudang: list, draft (form = halaman detail), ajukan approval, kirim (setelah disetujui), terima (+selisih), batal, surat jalan PDF. */
class TransferController extends Controller
{
    use BuildsItemRows;

    public function __construct(private TransferService $transfers, private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $base = Transfer::inContext();
        $transfers = (clone $base)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->with(['fromWarehouse.branch', 'toWarehouse.branch', 'creator'])
            ->withCount('items')
            ->withSum('items as total_sent', DB::raw('qty_sent * conversion'))
            ->withSum('items as total_received', DB::raw('coalesce(qty_received, 0) * conversion'))
            ->withCount(['items as diff_count' => fn ($q) => $q->whereColumn('qty_received', '!=', 'qty_sent')])
            ->latest('date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('transfers.index', [
            'transfers' => $transfers,
            'statusCounts' => (clone $base)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request, BranchContext $context)
    {
        // Monitoring Expired -> "Transfer": ?balances[]=id
        [$warehouseId, $items] = $this->itemsFromBalances($request);
        $transfer = new Transfer([
            'status' => TransferStatus::Draft,
            'date' => today(),
            'from_warehouse_id' => $warehouseId ?? $context->warehouseId() ?? $this->fromWarehouses()->first()?->id,
        ]);

        return $this->page($request, $transfer, $items);
    }

    public function store(TransferRequest $request)
    {
        try {
            $transfer = $this->transfers->save($request->validated());
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return $this->afterSave($request, $transfer, 'disimpan sebagai draft');
    }

    public function show(Request $request, Transfer $transfer)
    {
        return $this->page($request, $this->authorizeTransfer($request, $transfer));
    }

    public function update(TransferRequest $request, Transfer $transfer)
    {
        $this->authorizeTransfer($request, $transfer, 'from');
        try {
            $this->transfers->save($request->validated(), $transfer);
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return $this->afterSave($request, $transfer, 'diperbarui');
    }

    public function submit(Request $request, Transfer $transfer)
    {
        $this->authorizeTransfer($request, $transfer, 'from');

        return $this->attempt(fn () => $this->approvals->submit($transfer), "Transfer {$transfer->number} diajukan untuk approval.");
    }

    public function send(Request $request, Transfer $transfer)
    {
        $this->authorizeTransfer($request, $transfer, 'from');

        return $this->attempt(fn () => $this->transfers->send($transfer), "Transfer {$transfer->number} dikirim. Stok gudang asal sudah berkurang.");
    }

    public function receive(Request $request, Transfer $transfer)
    {
        $this->authorizeTransfer($request, $transfer, 'to');
        $data = $request->validate([
            'items' => ['array'],
            'items.*.qty_received' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ], [], ['items.*.qty_received' => 'qty diterima', 'items.*.notes' => 'keterangan selisih']);

        return $this->attempt(fn () => $this->transfers->receive($transfer, $data['items'] ?? []), "Transfer {$transfer->number} diterima. Stok gudang tujuan sudah bertambah.");
    }

    public function cancel(Request $request, Transfer $transfer)
    {
        $this->authorizeTransfer($request, $transfer, 'from');

        return $this->attempt(fn () => $this->transfers->cancel($transfer), "Transfer {$transfer->number} dibatalkan.");
    }

    /** Surat Jalan (PDF) dengan QR dokumen INV:DOC:{nomor}. */
    public function print(Request $request, Transfer $transfer, LabelService $labels)
    {
        $transfer = $this->authorizeTransfer($request, $transfer)->load(['fromWarehouse.branch', 'toWarehouse.branch', 'items.product', 'items.unit', 'items.batch', 'sender', 'creator']);
        $qr = LabelService::dataUri($labels->qrSvg(LabelService::payload('DOC', $transfer->number)));

        return Pdf::loadView('transfers.surat-jalan', compact('transfer', 'qr'))->setPaper('a4')
            ->stream('surat-jalan-'.str_replace('/', '-', $transfer->number).'.pdf');
    }

    private function page(Request $request, Transfer $transfer, array $prefill = [])
    {
        $user = $request->user();
        $transfer->loadMissing(['fromWarehouse.branch', 'toWarehouse.branch', 'items.product.baseUnit', 'items.unit', 'items.batch', 'creator', 'sender', 'receiver']);
        $editable = $transfer->isDraft() && $user->can('transfer.create') && (! $transfer->exists || $user->canAccessWarehouse($transfer->from_warehouse_id));
        $fromId = (int) $request->old('from_warehouse_id', $transfer->from_warehouse_id);
        $items = $request->old('items') ?? ($prefill ?: $transfer->items->map(fn ($i) => ['product_id' => $i->product_id, 'unit_id' => $i->unit_id, 'qty' => (float) $i->qty_sent, 'batch_id' => $i->batch_id])->all());

        return view('transfers.show', [
            'transfer' => $transfer,
            'editable' => $editable,
            'canSend' => $transfer->status === TransferStatus::Approved && $user->can('transfer.update') && $user->canAccessWarehouse($transfer->from_warehouse_id),
            'canReceive' => $transfer->status === TransferStatus::InTransit && $user->can('transfer.update') && $user->canAccessWarehouse($transfer->to_warehouse_id),
            'canCancel' => $transfer->exists && in_array($transfer->status, [TransferStatus::Draft, TransferStatus::PendingApproval, TransferStatus::Approved], true)
                && $user->can('transfer.update') && $user->canAccessWarehouse($transfer->from_warehouse_id),
            'fromWarehouses' => $editable ? $this->fromWarehouses($transfer->from_warehouse_id) : collect(),
            'toWarehouses' => $editable ? Warehouse::where('is_active', true)->orWhere('id', $transfer->to_warehouse_id)->with('branch')->orderBy('name')->get() : collect(),
            'rows' => $editable && $fromId ? $this->rows(StockDirection::Out, $fromId, $items) : [],
            'activities' => $transfer->exists ? Activity::forSubject($transfer)->where('log_name', 'transfer')->with('causer')->latest('id')->get() : collect(),
        ]);
    }

    private function afterSave(TransferRequest $request, Transfer $transfer, string $verb)
    {
        if ($request->input('action') !== 'submit') {
            return redirect()->route('transfers.show', $transfer)->with('status', "Transfer {$transfer->number} berhasil {$verb}.");
        }
        try {
            $this->approvals->submit($transfer);
        } catch (StockException $e) {
            return redirect()->route('transfers.show', $transfer)->withErrors(['items' => "Draft {$transfer->number} tersimpan, tetapi gagal diajukan: ".$e->getMessage()]);
        }

        return redirect()->route('transfers.show', $transfer)->with('status', "Transfer {$transfer->number} diajukan untuk approval.");
    }

    private function attempt(callable $action, string $message)
    {
        try {
            $action();
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return back()->with('status', $message);
    }

    /** 404 kalau gudang asal & tujuan tak bisa diakses; 403 kalau aksi butuh sisi ($side = from/to) yang tidak bisa diakses. */
    private function authorizeTransfer(Request $request, Transfer $transfer, ?string $side = null): Transfer
    {
        $from = $request->user()->canAccessWarehouse($transfer->from_warehouse_id);
        $to = $request->user()->canAccessWarehouse($transfer->to_warehouse_id);
        abort_unless($from || $to, 404);
        abort_if(($side === 'from' && ! $from) || ($side === 'to' && ! $to), 403);

        return $transfer;
    }

    /** Gudang asal: gudang aktif dalam konteks header (+ gudang dokumen). */
    private function fromWarehouses(?int $include = null)
    {
        return Warehouse::inContext()->where('is_active', true)->orWhere('id', $include)->with('branch')->orderBy('name')->get();
    }
}
