<?php

namespace App\Models;

use App\Enums\PurchaseOrderStatus;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Purchase Order. Akses berdasarkan gudang tujuan. */
class PurchaseOrder extends Model
{
    use LogsChanges, ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $fillable = ['number', 'branch_id', 'warehouse_id', 'supplier_id', 'order_date', 'expected_date', 'status', 'tax_enabled', 'gross', 'discount', 'tax', 'total', 'notes',
        'approved_at', 'approved_by', 'sent_at', 'closed_at', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'status' => PurchaseOrderStatus::class,
            'order_date' => 'date',
            'expected_date' => 'date',
            'tax_enabled' => 'boolean',
            'gross' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === PurchaseOrderStatus::Draft;
    }

    /** Persentase qty diterima (satuan dasar) terhadap qty dipesan. */
    public function receivedPercent(): int
    {
        return self::percent($this->items->sum(fn ($i) => (float) $i->qty_received * (float) $i->conversion), $this->items->sum(fn ($i) => (float) $i->qty * (float) $i->conversion));
    }

    public static function percent(float|string|null $done, float|string|null $total): int
    {
        return (float) $total > 0 ? (int) min(100, floor((float) $done / (float) $total * 100)) : 0;
    }

    public function url(): string
    {
        return route('purchase-orders.show', $this);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
