<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustmentItem extends Model
{
    protected $fillable = ['product_id', 'unit_id', 'conversion', 'qty', 'unit_cost', 'batch_id', 'batch_no', 'expired_at', 'location_id'];

    protected function casts(): array
    {
        return ['conversion' => 'decimal:4', 'qty' => 'decimal:4', 'unit_cost' => 'decimal:2', 'expired_at' => 'date'];
    }

    /** Qty dalam satuan dasar produk. */
    public function baseQty(): string
    {
        return bcmul($this->qty, $this->conversion, 4);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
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
