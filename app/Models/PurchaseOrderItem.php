<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = ['product_id', 'unit_id', 'conversion', 'qty', 'qty_received', 'price', 'discount_percent', 'subtotal'];

    protected function casts(): array
    {
        return ['conversion' => 'decimal:4', 'qty' => 'decimal:4', 'qty_received' => 'decimal:4', 'price' => 'decimal:2', 'discount_percent' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    /** Sisa belum diterima (unit item). */
    public function remaining(): string
    {
        return bcsub($this->qty, $this->qty_received, 4);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
