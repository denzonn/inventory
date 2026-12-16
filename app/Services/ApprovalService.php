<?php

namespace App\Services;

use App\Enums\ApprovalDocumentType as Type;
use App\Enums\ApprovalStatus;
use App\Exceptions\StockException;
use App\Models\Approval;
use App\Models\ApprovalRule;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\ApprovalNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Approval generik untuk PO, SO, Transfer, Stock Opname, Stok Masuk/Keluar.
 *
 * - submit(): dokumen draft (opname: in_progress) -> pending_approval. Aturan dipilih per tipe + cabang gudang dokumen + nominal
 *   (cabang spesifik menang atas "semua cabang", lalu min_amount terbesar). Semua level dibuat sekaligus: level 1 pending, sisanya waiting.
 *   Tanpa aturan yang cocok = disetujui otomatis (satu baris approved, catatan sistem) dan callback akhir langsung jalan.
 * - approve(): level berurutan; level terakhir menjalankan callback per tipe (lihat finalize()).
 * - reject(): wajib alasan; level waiting dihapus; dokumen kembali draft (opname: in_progress) dan bisa diedit/diajukan ulang (round baru).
 * - Yang boleh memutuskan: pemegang role step / user step, punya akses gudang dokumen, bukan pengaju (kecuali super-admin).
 * - Nominal: PO/SO = total; Transfer = Σ qty × harga pokok; Opname = Σ |selisih| × harga pokok; Stok Masuk = Σ qty × harga pokok input;
 *   Stok Keluar = Σ qty × harga pokok produk.
 */
class ApprovalService
{
    public function __construct(private StockAdjustmentService $adjustments, private SalesOrderService $sales) {}

    public function submit(Model $doc): Model
    {
        $type = Type::of($doc);
        $first = DB::transaction(function () use ($doc, $type) {
            $doc->newQuery()->whereKey($doc->getKey())->lockForUpdate()->first(); // kunci dokumen, lalu muat ulang instance pemanggil
            $doc->refresh();
            if ($doc->status->value !== $type->draftStatus()) {
                throw new StockException("{$doc->number} berstatus {$doc->status->label()} dan tidak bisa diajukan.");
            }
            if ($type === Type::StockOpname && $uncounted = $doc->items()->whereNull('qty_counted')->count()) {
                throw new StockException("Masih ada {$uncounted} item yang belum dihitung.");
            }
            $warehouseId = $type->warehouseId($doc);
            $amount = $this->amount($doc, $type);
            $rule = $this->matchRule($type, Warehouse::whereKey($warehouseId)->value('branch_id'), $amount);
            $base = [
                'approvable_type' => $doc->getMorphClass(), 'approvable_id' => $doc->getKey(), 'document_type' => $type,
                'warehouse_id' => $warehouseId, 'amount' => $amount, 'approval_rule_id' => $rule?->id,
                'round' => (int) Approval::for($doc)->max('round') + 1, 'requested_by' => auth()->id(),
            ];
            $doc->update(['status' => 'pending_approval', 'updated_by' => auth()->id()]);
            $this->log($doc, $type, 'mengajukan approval ('.rupiah($amount).').', 'pending');

            if (! $rule) {
                $auto = Approval::create($base + ['level' => 1, 'status' => ApprovalStatus::Approved, 'decided_at' => now(),
                    'notes' => 'Disetujui otomatis: tidak ada aturan approval yang berlaku.']);
                $this->finalize($doc, $type, $auto);

                return null;
            }
            $first = null;
            foreach ($rule->steps->values() as $i => $step) {
                $row = Approval::create($base + ['level' => $i + 1, 'role_id' => $step->role_id, 'user_id' => $step->user_id,
                    'status' => $i === 0 ? ApprovalStatus::Pending : ApprovalStatus::Waiting]);
                $first ??= $row;
            }

            return $first;
        });
        if ($first) {
            $this->notifyApprovers($first);
        }

        return $doc;
    }

    public function approve(Approval $approval, ?string $notes = null): Approval
    {
        [$approval, $next] = DB::transaction(function () use ($approval, $notes) {
            $approval = $this->lockForDecision($approval);
            $approval->update(['status' => ApprovalStatus::Approved, 'approver_id' => auth()->id(), 'notes' => $notes ?: null, 'decided_at' => now()]);
            $doc = $approval->approvable;
            $doc->newQuery()->whereKey($doc->getKey())->lockForUpdate()->first();
            $doc->refresh();
            $next = Approval::for($doc)->where('round', $approval->round)->where('status', ApprovalStatus::Waiting)->orderBy('level')->first();
            $this->log($doc, $approval->document_type, "menyetujui approval level {$approval->level}".($notes ? ": \"{$notes}\"" : '.'), 'approved');
            if ($next) {
                $next->update(['status' => ApprovalStatus::Pending]);
            } else {
                $this->finalize($doc, $approval->document_type, $approval);
            }

            return [$approval, $next];
        });
        $next ? $this->notifyApprovers($next) : $this->notifyRequester($approval, 'approved');

        return $approval;
    }

    public function reject(Approval $approval, ?string $notes): Approval
    {
        $notes = trim((string) $notes);
        if ($notes === '') {
            throw new StockException('Alasan penolakan wajib diisi.');
        }
        $approval = DB::transaction(function () use ($approval, $notes) {
            $approval = $this->lockForDecision($approval);
            $approval->update(['status' => ApprovalStatus::Rejected, 'approver_id' => auth()->id(), 'notes' => $notes, 'decided_at' => now()]);
            Approval::for($approval->approvable)->where('round', $approval->round)->where('status', ApprovalStatus::Waiting)->delete();
            $doc = $approval->approvable;
            $doc->update(['status' => $approval->document_type->draftStatus(), 'updated_by' => auth()->id()]);
            $this->log($doc, $approval->document_type, "menolak approval level {$approval->level}: \"{$notes}\". Dokumen kembali ke draft.", 'rejected');

            return $approval;
        });
        $this->notifyRequester($approval, 'rejected');

        return $approval;
    }

    /** User boleh memutuskan approval ini (lihat Approval::scopeAwaiting). */
    public function canDecide(Approval $approval, User $user): bool
    {
        return $approval->status === ApprovalStatus::Pending
            && ($approval->user_id ? $approval->user_id === $user->id : $user->roles->contains('id', $approval->role_id))
            && $user->canAccessWarehouse($approval->warehouse_id)
            && ($approval->requested_by !== $user->id || $user->isSuperAdmin());
    }

    /** Aturan yang berlaku: aktif, tipe sama, cabang dokumen / semua cabang, nominal > min (min 0 = dari 0) dan <= max. */
    public function matchRule(Type $type, ?int $branchId, string $amount): ?ApprovalRule
    {
        return ApprovalRule::with('steps')->has('steps')->where('is_active', true)->where('document_type', $type)
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId))
            ->where(fn ($q) => $q->where('min_amount', '<', $amount)->orWhere('min_amount', 0))
            ->where(fn ($q) => $q->whereNull('max_amount')->orWhere('max_amount', '>=', $amount))
            ->orderByRaw('branch_id is null')->orderByDesc('min_amount')
            ->first();
    }

    /** Teks banner aturan di form dokumen (mis. "PO di atas Rp 10.000.000 memerlukan 2 level approval"). */
    public function policyText(Type $type): string
    {
        $rule = ApprovalRule::with('steps.role', 'steps.user')->has('steps')->where('is_active', true)->where('document_type', $type)->get()
            ->sortByDesc(fn ($r) => $r->steps->count())->first();
        if (! $rule) {
            return "{$type->label()} disetujui otomatis saat diajukan (belum ada aturan approval).";
        }
        if ($rule->steps->count() > 1 && (float) $rule->min_amount > 0) {
            return "{$type->short()} di atas ".rupiah($rule->min_amount)." memerlukan {$rule->steps->count()} level approval";
        }

        return 'Dokumen ini memerlukan approval '.$rule->steps->map->approverName()->join(' → ');
    }

    /** Simpan aturan + level (urutan array = urutan level). $data: document_type, branch_id, min_amount, max_amount, is_active, steps["role:1"|"user:5"]. */
    public function saveRule(array $data, ?ApprovalRule $rule = null): ApprovalRule
    {
        return DB::transaction(function () use ($data, $rule) {
            $rule ??= new ApprovalRule;
            $rule->fill([
                'document_type' => $data['document_type'],
                'branch_id' => $data['branch_id'] ?? null,
                'min_amount' => $data['min_amount'] ?? 0,
                'max_amount' => $data['max_amount'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ])->save();
            $rule->steps()->delete();
            foreach (array_values($data['steps']) as $i => $value) {
                [$kind, $id] = explode(':', $value);
                $rule->steps()->create(['level' => $i + 1, 'role_id' => $kind === 'role' ? $id : null, 'user_id' => $kind === 'user' ? $id : null]);
            }

            return $rule;
        });
    }

    /** @return Collection<int, User> user yang boleh memutuskan approval pending ini */
    public function approversFor(Approval $approval): Collection
    {
        $users = $approval->user_id
            ? User::whereKey($approval->user_id)->get()
            : User::whereHas('roles', fn ($q) => $q->whereKey($approval->role_id))->get();

        return $users->filter(fn (User $u) => $u->is_active && $this->canDecide($approval, $u))->values();
    }

    private function lockForDecision(Approval $approval): Approval
    {
        $locked = Approval::lockForUpdate()->findOrFail($approval->id);
        if ($locked->status !== ApprovalStatus::Pending) {
            throw new StockException("Approval ini sudah {$locked->status->label()}.");
        }
        if (! $this->canDecide($locked, auth()->user())) {
            throw new StockException('Anda tidak berhak memutuskan approval ini.');
        }

        return $locked;
    }

    /** Callback level terakhir disetujui. Opname: hanya Approved — posting selisih tetap aksi terpisah ("Posting Penyesuaian"). */
    private function finalize(Model $doc, Type $type, Approval $approval): void
    {
        match ($type) {
            Type::PurchaseOrder => $doc->update(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $approval->approver_id, 'updated_by' => auth()->id()]),
            Type::SalesOrder => $this->sales->approve($doc, $approval->approver_id),
            Type::Transfer, Type::StockOpname => $doc->update(['status' => 'approved', 'updated_by' => auth()->id()]),
            Type::StockIn, Type::StockOut => $this->adjustments->post(tap($doc)->update(['status' => 'approved'])),
        };
        $this->log($doc, $type, $approval->approver_id ? 'disetujui (approval selesai).' : 'disetujui otomatis (tidak ada aturan approval).', 'approved');
    }

    private function amount(Model $doc, Type $type): string
    {
        if (in_array($type, [Type::PurchaseOrder, Type::SalesOrder], true)) {
            return bcadd((string) $doc->total, '0', 2);
        }
        $cost = fn ($item) => bcmul((string) $item->conversion, (string) ($item->product->cost_price ?? 0), 4);
        $line = match ($type) {
            Type::Transfer => fn ($i) => bcmul($i->qty_sent, $cost($i), 4),
            Type::StockOpname => fn ($i) => bcmul(ltrim((string) ($i->qty_diff ?? '0'), '-'), (string) $i->unit_cost, 4),
            Type::StockIn => fn ($i) => bcmul($i->qty, $i->unit_cost !== null ? (string) $i->unit_cost : $cost($i), 4),
            Type::StockOut => fn ($i) => bcmul($i->qty, $cost($i), 4),
        };

        return bcadd($doc->items()->with('product')->get()->reduce(fn ($sum, $i) => bcadd($sum, $line($i), 4), '0'), '0', 2);
    }

    private function notifyApprovers(Approval $approval): void
    {
        Notification::send($this->approversFor($approval), new ApprovalNotification($approval, 'requested'));
    }

    private function notifyRequester(Approval $approval, string $event): void
    {
        if ($approval->requested_by && $approval->requested_by !== auth()->id()) {
            Notification::send(User::whereKey($approval->requested_by)->get(), new ApprovalNotification($approval, $event));
        }
    }

    private function log(Model $doc, Type $type, string $description, string $tone): void
    {
        activity($type->logName())->performedOn($doc)->causedBy(auth()->user())->withProperties(['tone' => $tone])->log($description);
    }
}
