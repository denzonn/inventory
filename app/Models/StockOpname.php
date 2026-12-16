<?php

namespace App\Models;

use App\Enums\OpnameScope;
use App\Enums\OpnameStatus;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    use LogsChanges, ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $fillable = ['number', 'warehouse_id', 'scope', 'scope_ids', 'freeze', 'counter_ids', 'status', 'notes', 'snapshot_at', 'posted_at', 'posted_by', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'status' => OpnameStatus::class,
            'scope' => OpnameScope::class,
            'scope_ids' => 'array',
            'counter_ids' => 'array',
            'freeze' => 'boolean',
            'snapshot_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    /** Opname yang sedang membekukan transaksi gudang. */
    public function scopeFreezing(Builder $query, int $warehouseId): Builder
    {
        return $query->where('warehouse_id', $warehouseId)->where('freeze', true)->whereIn('status', OpnameStatus::freezing());
    }

    public function isCounting(): bool
    {
        return $this->status === OpnameStatus::InProgress;
    }

    /** Label kolom "Cakupan": Semua / Kategori (A, B) / Lokasi (A-01-01). */
    public function scopeLabel(): string
    {
        $ids = $this->scope_ids ?? [];

        return match ($this->scope) {
            OpnameScope::All => 'Semua',
            OpnameScope::Category => 'Kategori ('.Category::whereIn('id', $ids)->orderBy('name')->pluck('name')->join(', ').')',
            OpnameScope::Location => 'Lokasi ('.Location::whereIn('id', $ids)->orderBy('code')->pluck('code')->join(', ').')',
        };
    }

    public function url(): string
    {
        return route('stock-opnames.show', $this);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
