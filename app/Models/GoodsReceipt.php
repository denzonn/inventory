<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Models\Concerns\ScopedToAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Penerimaan Barang dari PO (selalu diposting saat disimpan). */
class GoodsReceipt extends Model
{
    use ScopedToAccess;

    public const ACCESS_COLUMN = 'warehouse_id';

    public const ACCESS_BY_WAREHOUSE = true;

    protected $fillable = ['number', 'purchase_order_id', 'warehouse_id', 'received_at', 'supplier_delivery_no', 'photo_path', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['received_at' => 'date', 'status' => DocumentStatus::class];
    }

    public function url(): string
    {
        return route('goods-receipts.show', $this);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
