<?php

namespace App\Models;

use App\Enums\MovementType;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/** Ledger stok — immutable (CLAUDE.md aturan 2). Dibuat hanya oleh App\Services\StockService. */
class StockMovement extends Model
{
    use ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'qty' => 'decimal:4',
            'unit_cost' => 'decimal:2',
            'balance_after' => 'decimal:4',
            'moved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $deny = fn () => throw new LogicException('stock_movements immutable: koreksi dengan movement baru.');
        static::updating($deny);
        static::deleting($deny);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
