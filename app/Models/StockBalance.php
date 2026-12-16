<?php

namespace App\Models;

use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Saldo per gudang + produk + batch + lokasi. Hanya diubah oleh App\Services\StockService. */
class StockBalance extends Model
{
    use ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty_on_hand' => 'decimal:4', 'qty_reserved' => 'decimal:4'];
    }

    public static function key(int $warehouseId, int $productId, ?int $batchId, ?int $locationId): string
    {
        return $warehouseId.':'.$productId.':'.($batchId ?? 0).':'.($locationId ?? 0);
    }

    public function available(): string
    {
        return bcsub($this->qty_on_hand, $this->qty_reserved, 4);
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
}
