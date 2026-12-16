<?php

namespace App\Models;

use App\Enums\TransferStatus;
use App\Models\Concerns\LogsChanges;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Transfer antar gudang. Terlihat oleh user yang boleh mengakses gudang asal ATAU tujuan. */
class Transfer extends Model
{
    use LogsChanges;

    protected $fillable = ['number', 'from_warehouse_id', 'to_warehouse_id', 'date', 'status', 'notes', 'sent_at', 'sent_by', 'received_at', 'received_by', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'status' => TransferStatus::class,
            'date' => 'date',
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /** Pengganti ScopedToAccess: dua kolom gudang. */
    public function scopeAccessible(Builder $query, ?User $user = null): Builder
    {
        return $this->scopeWarehouses($query, ($user ?? auth()->user())?->accessibleWarehouseIds() ?? []);
    }

    public function scopeInContext(Builder $query): Builder
    {
        return $this->scopeWarehouses($query, app(BranchContext::class)->warehouseIds());
    }

    public function scopeWarehouses(Builder $query, array $ids): Builder
    {
        return $query->where(fn ($q) => $q->whereIn('from_warehouse_id', $ids)->orWhereIn('to_warehouse_id', $ids));
    }

    public function isDraft(): bool
    {
        return $this->status === TransferStatus::Draft;
    }

    /** Ada baris dengan qty terima != qty kirim. */
    public function hasDifference(): bool
    {
        return $this->status === TransferStatus::Received
            && $this->items->contains(fn (TransferItem $i) => bccomp($i->qty_received ?? '0', $i->qty_sent, 4) !== 0);
    }

    public function url(): string
    {
        return route('transfers.show', $this);
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransferItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
