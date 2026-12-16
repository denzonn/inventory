<?php

namespace App\Http\Controllers;

use App\Exceptions\StockException;
use App\Http\Requests\StockOpnameRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\StockOpnameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Stock Opname: list + modal buat sesi, halaman hitung/selisih, mulai, simpan hitungan, posting, batal. */
class StockOpnameController extends Controller
{
    public function __construct(private StockOpnameService $opnames, private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $opnames = StockOpname::inContext()->with('warehouse')
            ->withCount(['items', 'items as counted_count' => fn ($q) => $q->whereNotNull('qty_counted'), 'items as diff_count' => fn ($q) => $q->where('qty_diff', '!=', 0)])
            ->withSum('items as diff_value', DB::raw('coalesce(qty_diff, 0) * unit_cost'))
            ->latest('id')->paginate(15)->withQueryString();
        $warehouses = Warehouse::inContext()->where('is_active', true)->with('branch')->orderBy('name')->get();

        return view('stock-opnames.index', [
            'opnames' => $opnames,
            'warehouses' => $warehouses,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::whereIn('warehouse_id', $warehouses->pluck('id'))->orderBy('code')->get(),
            'counters' => User::where('is_active', true)->orderBy('name')->get()->filter(fn (User $u) => $u->can('opname.create'))->values(),
        ]);
    }

    public function store(StockOpnameRequest $request)
    {
        $start = $request->input('action', 'start') === 'start';
        abort_if($start && ! $request->user()->can('opname.update'), 403);
        $opname = $this->opnames->create($request->validated());
        if ($start) {
            try {
                $this->opnames->start($opname);
            } catch (StockException $e) {
                return redirect()->route('stock-opnames.show', $opname)->withErrors(['items' => "Sesi {$opname->number} tersimpan sebagai draft, tetapi gagal dimulai: ".$e->getMessage()]);
            }
        }

        return redirect()->route('stock-opnames.show', $opname)->with('status', "Sesi opname {$opname->number} ".($start ? 'dimulai. Snapshot stok sudah diambil.' : 'disimpan sebagai draft.'));
    }

    public function show(Request $request, StockOpname $stockOpname)
    {
        $opname = $this->authorizeOpname($request, $stockOpname)->load(['warehouse', 'items.product', 'items.batch', 'items.location', 'items.counter', 'creator', 'poster']);
        $items = $opname->items->sortBy(fn ($i) => [$i->location?->code ?? 'zzz', $i->product->name, $i->batch?->batch_no])->values();

        return view('stock-opnames.show', [
            'opname' => $opname,
            'items' => $items,
            'states' => $items->countBy(fn ($i) => $i->state()),
            'canCount' => $opname->isCounting() && $request->user()->can('opname.create'),
            'canManage' => $request->user()->can('opname.update'),
            'counterNames' => User::whereIn('id', $opname->counter_ids ?? [])->pluck('name'),
        ]);
    }

    public function start(Request $request, StockOpname $stockOpname)
    {
        return $this->attempt(fn () => $this->opnames->start($this->authorizeOpname($request, $stockOpname)), "Opname {$stockOpname->number} dimulai. Snapshot stok sudah diambil.", $stockOpname);
    }

    public function count(Request $request, StockOpname $stockOpname)
    {
        $opname = $this->authorizeOpname($request, $stockOpname);
        $data = $request->validate([
            'counts' => ['array'],
            'counts.*.qty' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'counts.*.notes' => ['nullable', 'string', 'max:255'],
        ], [], ['counts.*.qty' => 'qty fisik', 'counts.*.notes' => 'catatan']);

        // "Selesai & Ajukan Approval": simpan hitungan lalu ajukan (butuh opname.update).
        $submit = $request->input('action') === 'submit';
        abort_if($submit && ! $request->user()->can('opname.update'), 403);
        try {
            $saved = $this->opnames->count($opname, $data['counts'] ?? []);
            if ($submit) {
                $this->approvals->submit($opname);
            }
        } catch (StockException $e) {
            return back()->withErrors(['items' => $e->getMessage()]);
        }

        return back()->with('status', $submit ? "Opname {$opname->number} diajukan untuk approval." : "{$saved} baris hitungan tersimpan.");
    }

    public function post(Request $request, StockOpname $stockOpname)
    {
        return $this->attempt(fn () => $this->opnames->post($this->authorizeOpname($request, $stockOpname)), "Opname {$stockOpname->number} diposting. Selisih sudah disesuaikan ke stok.", $stockOpname);
    }

    public function cancel(Request $request, StockOpname $stockOpname)
    {
        return $this->attempt(fn () => $this->opnames->cancel($this->authorizeOpname($request, $stockOpname)), "Opname {$stockOpname->number} dibatalkan.", $stockOpname);
    }

    private function attempt(callable $action, string $message, StockOpname $opname)
    {
        try {
            $action();
        } catch (StockException $e) {
            return redirect()->route('stock-opnames.show', $opname)->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()->route('stock-opnames.show', $opname)->with('status', $message);
    }

    private function authorizeOpname(Request $request, StockOpname $opname): StockOpname
    {
        abort_unless($request->user()->canAccessWarehouse($opname->warehouse_id), 404);

        return $opname;
    }
}
