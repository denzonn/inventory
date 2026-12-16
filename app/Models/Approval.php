<?php

namespace App\Models;

use App\Enums\ApprovalDocumentType;
use App\Enums\ApprovalStatus;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Permission\Models\Role;

/** Satu level approval dari satu pengajuan (round) dokumen. Logika di App\Services\ApprovalService. */
class Approval extends Model
{
    protected $fillable = ['approvable_type', 'approvable_id', 'document_type', 'warehouse_id', 'amount', 'approval_rule_id', 'round', 'level',
        'role_id', 'user_id', 'requested_by', 'approver_id', 'status', 'notes', 'decided_at'];

    protected function casts(): array
    {
        return [
            'document_type' => ApprovalDocumentType::class,
            'status' => ApprovalStatus::class,
            'amount' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    public static function roleLabel(?string $role): string
    {
        return DatabaseSeeder::ROLES[$role] ?? (string) $role;
    }

    /** Semua baris approval sebuah dokumen. */
    public function scopeFor(Builder $query, Model $doc): Builder
    {
        return $query->where('approvable_type', $doc->getMorphClass())->where('approvable_id', $doc->getKey());
    }

    /** Pending & boleh diputuskan user: step role/user cocok, gudang dokumen bisa diakses, bukan pengaju (kecuali super-admin). */
    public function scopeAwaiting(Builder $query, User $user): Builder
    {
        return $query->where('status', ApprovalStatus::Pending)
            ->whereIn('warehouse_id', $user->accessibleWarehouseIds())
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere(fn ($r) => $r->whereNull('user_id')->whereIn('role_id', $user->roles->pluck('id'))))
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where(fn ($r) => $r->whereNull('requested_by')->orWhere('requested_by', '!=', $user->id)));
    }

    /** + kolom levels = jumlah level pada pengajuan (round) yang sama. */
    public function scopeWithLevels(Builder $query): Builder
    {
        return $query->addSelect(['levels' => static::from('approvals as a2')->selectRaw('count(*)')
            ->whereColumn('a2.approvable_type', 'approvals.approvable_type')->whereColumn('a2.approvable_id', 'approvals.approvable_id')
            ->whereColumn('a2.round', 'approvals.round')]);
    }

    /** Tarik pengajuan yang belum selesai (dokumen dibatalkan). */
    public static function withdraw(Model $doc): void
    {
        static::for($doc)->whereIn('status', [ApprovalStatus::Pending, ApprovalStatus::Waiting])->delete();
    }

    /** Nama approver step: "Manager Cabang" / nama user. */
    public function stepName(): string
    {
        return $this->user_id ? ($this->user?->name ?? '—') : static::roleLabel($this->role?->name);
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ApprovalRule::class, 'approval_rule_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
