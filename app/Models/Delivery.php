<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pengiriman / surat jalan dari SO (selalu diposting saat dibuat). */
class Delivery extends Model
{
    use ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $fillable = ['number', 'sales_order_id', 'warehouse_id', 'delivered_at', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['delivered_at' => 'date', 'status' => DocumentStatus::class];
    }

    public function url(): string
    {
        return route('deliveries.show', $this);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
