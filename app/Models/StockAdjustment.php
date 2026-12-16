<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\StockDirection;
use App\Enums\StockReason;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Dokumen Stok Masuk (direction=in) / Stok Keluar (direction=out) manual. */
class StockAdjustment extends Model
{
    use LogsChanges, ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $fillable = ['number', 'direction', 'warehouse_id', 'date', 'reason', 'status', 'notes', 'photo_path', 'posted_at', 'posted_by', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'direction' => StockDirection::class,
            'reason' => StockReason::class,
            'status' => DocumentStatus::class,
            'date' => 'date',
            'posted_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === DocumentStatus::Draft;
    }

    /** URL detail dokumen (dipakai link No. Dokumen di Kartu Stok). */
    public function url(): string
    {
        return route($this->direction->route('show'), $this);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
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
