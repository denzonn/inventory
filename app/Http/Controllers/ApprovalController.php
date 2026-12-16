<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDocumentType as Type;
use App\Exceptions\StockException;
use App\Http\Requests\ApprovalDecisionRequest;
use App\Models\Approval;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Inbox approval (inventra_approval.html): tab Menunggu Saya / Sudah Saya Proses / Semua, filter tipe, pratinjau + Setujui / Tolak. */
class ApprovalController extends Controller
{
    public function __construct(private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $tabs = [
            'pending' => fn () => Approval::awaiting($user),
            'processed' => fn () => Approval::where('approver_id', $user->id),
            'all' => fn () => Approval::where(fn ($q) => $q->awaiting($user)->orWhere('approver_id', $user->id)),
        ];
        $tab = array_key_exists((string) $request->tab, $tabs) ? $request->tab : 'pending';
        $type = Type::tryFrom((string) $request->type);
        // ponytail: 50 terbaru tanpa pagination (desain tanpa pagination); tambah paginate bila antrian membesar.
        $list = $tabs[$tab]()->withLevels()->with(['approvable', 'requester', 'warehouse.branch'])
            ->when($type, fn ($q) => $q->where('document_type', $type))
            ->latest('id')->limit(50)->get();
        $selected = $request->integer('approval')
            ? Approval::withLevels()->whereIn('warehouse_id', $user->accessibleWarehouseIds())->findOrFail($request->integer('approval'))
            : $list->first();

        return view('approvals.index', [
            'tab' => $tab,
            'type' => $type,
            'counts' => array_map(fn ($query) => $query()->count(), $tabs),
            'list' => $list,
            'selected' => $selected,
            'preview' => $selected ? $this->preview($selected, $user) : null,
        ]);
    }

    public function approve(ApprovalDecisionRequest $request, Approval $approval)
    {
        return $this->decide($request, $approval, fn () => $this->approvals->approve($approval, $request->validated('notes')),
            "{$approval->approvable->number}: approval level {$approval->level} disetujui.");
    }

    public function reject(ApprovalDecisionRequest $request, Approval $approval)
    {
        return $this->decide($request, $approval, fn () => $this->approvals->reject($approval, $request->validated('notes')),
            "{$approval->approvable->number} ditolak dan dikembalikan ke draft.");
    }

    private function decide(Request $request, Approval $approval, callable $action, string $message)
    {
        abort_unless($this->approvals->canDecide($approval, $request->user()), 403);
        try {
            $action();
        } catch (StockException $e) {
            return back()->withErrors(['notes' => $e->getMessage()])->withInput();
        }

        return redirect()->route('approvals.index', ['tab' => $request->input('tab')])->with('status', $message);
    }

    /** Data panel kanan: ringkasan item, total, lampiran, riwayat level. */
    private function preview(Approval $approval, User $user): array
    {
        $type = $approval->document_type;
        $doc = $approval->approvable->load(match ($type) {
            Type::PurchaseOrder => ['supplier', 'warehouse', 'items.product', 'items.unit'],
            Type::SalesOrder => ['customer', 'warehouse', 'items.product', 'items.unit'],
            Type::Transfer => ['fromWarehouse', 'toWarehouse', 'items.product', 'items.unit'],
            Type::StockOpname => ['warehouse', 'items.product.baseUnit'],
            Type::StockIn, Type::StockOut => ['warehouse', 'items.product', 'items.unit'],
        });
        $line = fn ($product, $qty, $unit, $conversion, $price, $subtotal) => [
            'name' => $product->name, 'sku' => $product->sku, 'qty' => qty($qty).' '.$unit, 'base' => (float) $qty * (float) $conversion,
            'price' => rupiah($price), 'subtotal' => ((float) $subtotal < 0 ? '-' : '').rupiah(abs((float) $subtotal)),
        ];
        $cost = fn ($i) => (float) $i->product->cost_price * (float) $i->conversion;
        [$subtitle, $items] = match ($type) {
            Type::PurchaseOrder => ['Supplier: '.$doc->supplier->name.' · '.$doc->warehouse->name,
                $doc->items->map(fn ($i) => $line($i->product, $i->qty, $i->unit->code, $i->conversion, $i->price, $i->subtotal))],
            Type::SalesOrder => ['Customer: '.$doc->customer->name.' · '.$doc->warehouse->name,
                $doc->items->map(fn ($i) => $line($i->product, $i->qty, $i->unit->code, $i->conversion, $i->price, $i->subtotal))],
            Type::Transfer => [$doc->fromWarehouse->name.' → '.$doc->toWarehouse->name,
                $doc->items->map(fn ($i) => $line($i->product, $i->qty_sent, $i->unit->code, $i->conversion, $cost($i), (float) $i->qty_sent * $cost($i)))],
            Type::StockOpname => [$doc->warehouse->name.' · Penyesuaian Selisih Opname',
                $doc->items->filter(fn ($i) => (float) $i->qty_diff != 0)->map(fn ($i) => $line($i->product, $i->qty_diff, $i->product->baseUnit->code, 1, $i->unit_cost, $i->diffValue()))],
            Type::StockIn, Type::StockOut => [$doc->reason->label().' · '.$doc->warehouse->name,
                $doc->items->map(fn ($i) => $line($i->product, $i->qty, $i->unit->code, $i->conversion, $price = $i->unit_cost ?? $cost($i), (float) $i->qty * (float) $price))],
        };
        $attachments = [['icon' => 'description', 'name' => $doc->number, 'hint' => 'Lihat detail dokumen', 'url' => $doc->url()]];
        if (in_array($type, [Type::StockIn, Type::StockOut], true) && $doc->photo_path) {
            $attachments[] = ['icon' => 'image', 'name' => basename($doc->photo_path), 'hint' => 'Foto bukti', 'url' => Storage::url($doc->photo_path)];
        }

        return [
            'doc' => $doc,
            'subtitle' => $subtitle.' · Diajukan '.$approval->created_at->translatedFormat('d M Y, H:i'),
            'items' => $items->values(),
            'count' => $items->count().' item'.($type === Type::StockOpname ? ' selisih' : ' · '.qty($items->sum('base')).' unit'),
            'total' => in_array($type, [Type::PurchaseOrder, Type::SalesOrder], true) ? $doc->total : $approval->amount,
            'attachments' => $attachments,
            'history' => Approval::for($doc)->where('round', $approval->round)->with(['approver', 'role', 'user'])->orderBy('level')->get(),
            'canDecide' => $this->approvals->canDecide($approval, $user),
        ];
    }
}
