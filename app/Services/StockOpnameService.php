<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\OpnameScope;
use App\Enums\OpnameStatus;
use App\Exceptions\StockException;
use App\Models\Category;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

/**
 * Stock opname: draft -> start (snapshot) -> in_progress (hitung, web & mobile) -> pending_approval -> approved (ApprovalService)
 * -> post | cancelled. Ditolak = kembali in_progress (bisa hitung ulang & ajukan lagi).
 *
 * - Snapshot: satu item per baris saldo (produk + batch + lokasi) dengan qty_on_hand != 0 sesuai cakupan.
 * - freeze = true: selama status in_progress/pending_approval/approved, StockService menolak semua movement
 *   gudang itu kecuali MovementType::Opname. Satu opname aktif per gudang.
 * - Aturan selisih (opname tanpa freeze): qty fisik dianggap kondisi saat DIHITUNG. Saat input hitung,
 *   qty_diff = qty_counted - (qty_system + total movement baris itu sejak snapshot sampai saat hitung).
 *   Movement setelah dihitung tidak memengaruhi selisih. Posting menambahkan qty_diff ke saldo berjalan
 *   (StockService::move, tipe Opname), jadi transaksi selama opname tidak tertimpa.
 * - Posting mewajibkan semua item sudah dihitung.
 */
class StockOpnameService
{
    public function __construct(private StockService $stock, private DocumentNumberService $numbers) {}

    /** $data: warehouse_id, scope, scope_ids, freeze, counter_ids, notes. */
    public function create(array $data): StockOpname
    {
        $warehouse = Warehouse::with('branch')->findOrFail($data['warehouse_id']);
        $scope = OpnameScope::from($data['scope'] ?? 'all');

        $opname = StockOpname::create([
            'number' => $this->numbers->next('OPN', $warehouse->branch->code),
            'warehouse_id' => $warehouse->id,
            'scope' => $scope,
            'scope_ids' => $scope === OpnameScope::All ? null : array_map('intval', $data['scope_ids'] ?? []),
            'freeze' => (bool) ($data['freeze'] ?? false),
            'counter_ids' => array_map('intval', $data['counter_ids'] ?? []),
            'notes' => $data['notes'] ?? null,
            'status' => OpnameStatus::Draft,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);
        $this->log($opname, "membuat sesi opname {$opname->number}.");

        return $opname;
    }

    /** Mulai: ambil snapshot qty sistem dan (opsional) bekukan gudang. */
    public function start(StockOpname $opname): StockOpname
    {
        return DB::transaction(function () use ($opname) {
            $opname = StockOpname::lockForUpdate()->findOrFail($opname->id);
            if ($opname->status !== OpnameStatus::Draft) {
                throw new StockException("Opname {$opname->number} sudah {$opname->status->label()}.");
            }
            $active = StockOpname::where('warehouse_id', $opname->warehouse_id)->whereIn('status', OpnameStatus::freezing())->value('number');
            if ($active) {
                throw new StockException("Masih ada opname aktif di gudang ini ({$active}).");
            }
            $opname->update(['status' => OpnameStatus::InProgress, 'snapshot_at' => now(), 'updated_by' => auth()->id()]);

            $ids = $opname->scope_ids ?? [];
            $balances = StockBalance::with('product')->where('warehouse_id', $opname->warehouse_id)->where('qty_on_hand', '!=', 0)
                ->when($opname->scope === OpnameScope::Category, fn ($q) => $q->whereHas('product', fn ($p) => $p->whereIn('category_id', $this->withDescendants($ids))))
                ->when($opname->scope === OpnameScope::Location, fn ($q) => $q->whereIn('location_id', $ids))
                ->orderBy('location_id')->orderBy('product_id')->orderBy('batch_id')
                ->get();

            $opname->items()->createMany($balances->map(fn (StockBalance $b) => [
                'product_id' => $b->product_id,
                'batch_id' => $b->batch_id,
                'location_id' => $b->location_id,
                'qty_system' => $b->qty_on_hand,
                'unit_cost' => $b->product->cost_price ?? 0,
            ])->all());
            $this->log($opname, 'memulai opname dan mengambil snapshot '.$balances->count().' item'.($opname->freeze ? '; transaksi gudang dibekukan.' : '.'));

            return $opname;
        });
    }

    /**
     * Input hasil hitung. $counts = [item_id => ['qty' => ?, 'notes' => ?]]; qty kosong = batal hitung.
     * Hanya baris yang berubah disimpan (beberapa penghitung bisa menyimpan bersamaan). Mengembalikan jumlah baris tersimpan.
     */
    public function count(StockOpname $opname, array $counts, ?User $user = null, string $via = 'web'): int
    {
        $user ??= auth()->user();
        if (! $opname->fresh()->isCounting()) {
            throw new StockException("Opname {$opname->number} tidak sedang berlangsung.");
        }

        return DB::transaction(function () use ($opname, $counts, $user, $via) {
            $saved = 0;
            foreach ($opname->items()->whereIn('id', array_keys($counts))->lockForUpdate()->get() as $item) {
                $line = $counts[$item->id];
                $qty = isset($line['qty']) && $line['qty'] !== '' ? bcadd((string) $line['qty'], '0', 4) : null;
                $notes = array_key_exists('notes', $line) ? (trim((string) $line['notes']) ?: null) : $item->notes;
                if ($qty !== null && bccomp($qty, '0', 4) < 0) {
                    throw new StockException('Qty fisik tidak boleh negatif.');
                }
                $sameQty = $qty === null ? $item->qty_counted === null : ($item->qty_counted !== null && bccomp($qty, $item->qty_counted, 4) === 0);
                if ($sameQty && $notes === $item->notes) {
                    continue;
                }
                $item->update($qty === null
                    ? ['qty_counted' => null, 'qty_diff' => null, 'counted_by' => null, 'counted_at' => null, 'counted_via' => null, 'notes' => $notes]
                    : ['qty_counted' => $qty, 'qty_diff' => bcsub($qty, $this->expected($opname, $item), 4), 'counted_by' => $user?->id, 'counted_at' => now(), 'counted_via' => $via, 'notes' => $notes]);
                $saved++;
            }

            return $saved;
        });
    }

    /** Posting selisih sebagai movement Opname. */
    public function post(StockOpname $opname): StockOpname
    {
        return DB::transaction(function () use ($opname) {
            $opname = StockOpname::lockForUpdate()->findOrFail($opname->id);
            if ($opname->status !== OpnameStatus::Approved) {
                throw new StockException("Opname {$opname->number} berstatus {$opname->status->label()}; posting hanya setelah disetujui.");
            }
            if ($uncounted = $opname->items()->whereNull('qty_counted')->count()) {
                throw new StockException("Masih ada {$uncounted} item yang belum dihitung.");
            }
            foreach ($opname->items()->where('qty_diff', '!=', 0)->get() as $item) {
                $this->stock->move($opname->warehouse_id, $item->product_id, $item->qty_diff, MovementType::Opname, $opname,
                    $item->batch_id, $item->location_id, $item->unit_cost, notes: 'Selisih opname'.($item->notes ? ' — '.$item->notes : ''));
            }
            $opname->update(['status' => OpnameStatus::Posted, 'posted_at' => now(), 'posted_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $this->log($opname, 'memposting penyesuaian hasil opname.');

            return $opname;
        });
    }

    public function cancel(StockOpname $opname): void
    {
        if (! in_array($opname->status, [OpnameStatus::Draft, OpnameStatus::InProgress], true)) {
            throw new StockException("Opname {$opname->number} sudah {$opname->status->label()} dan tidak bisa dibatalkan.");
        }
        $opname->update(['status' => OpnameStatus::Cancelled, 'updated_by' => auth()->id()]);
        $this->log($opname, 'membatalkan opname.');
    }

    /** Qty sistem yang diharapkan saat ini: snapshot + movement baris itu sejak snapshot. */
    private function expected(StockOpname $opname, StockOpnameItem $item): string
    {
        $moved = StockMovement::where('warehouse_id', $opname->warehouse_id)->where('product_id', $item->product_id)
            ->where('batch_id', $item->batch_id)->where('location_id', $item->location_id)
            ->where('created_at', '>', $opname->snapshot_at)->sum('qty');

        return bcadd($item->qty_system, (string) $moved, 4);
    }

    /** @return list<int> kategori + semua sub-kategorinya */
    private function withDescendants(array $ids): array
    {
        $all = $frontier = array_map('intval', $ids);
        while ($frontier = Category::whereIn('parent_id', $frontier)->pluck('id')->all()) {
            $all = [...$all, ...$frontier];
        }

        return $all;
    }

    private function log(StockOpname $opname, string $description): void
    {
        activity('opname')->performedOn($opname)->causedBy(auth()->user())->log($description);
    }
}
