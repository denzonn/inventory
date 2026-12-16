<?php

namespace App\Models;

use App\Enums\SalesOrderStatus;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sales Order. Akses berdasarkan gudang asal. */
class SalesOrder extends Model
{
    use LogsChanges, ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $fillable = ['number', 'branch_id', 'warehouse_id', 'customer_id', 'order_date', 'ship_date', 'ship_address', 'status', 'tax_enabled', 'gross', 'discount', 'tax', 'total', 'notes',
        'approved_at', 'approved_by', 'picking_at', 'closed_at', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'status' => SalesOrderStatus::class,
            'order_date' => 'date',
            'ship_date' => 'date',
            'tax_enabled' => 'boolean',
            'gross' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'approved_at' => 'datetime',
            'picking_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === SalesOrderStatus::Draft;
    }

    public function deliveredPercent(): int
    {
        return PurchaseOrder::percent($this->items->sum(fn ($i) => (float) $i->qty_delivered * (float) $i->conversion), $this->items->sum(fn ($i) => (float) $i->qty * (float) $i->conversion));
    }

    public function url(): string
    {
        return route('sales-orders.show', $this);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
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
