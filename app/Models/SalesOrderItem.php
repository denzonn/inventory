<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    protected $fillable = ['product_id', 'unit_id', 'conversion', 'qty', 'qty_delivered', 'price', 'discount_percent', 'subtotal'];

    protected function casts(): array
    {
        return ['conversion' => 'decimal:4', 'qty' => 'decimal:4', 'qty_delivered' => 'decimal:4', 'price' => 'decimal:2', 'discount_percent' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    /** Sisa belum dikirim (unit item) = qty yang masih direservasi selama SO aktif. */
    public function remaining(): string
    {
        return bcsub($this->qty, $this->qty_delivered, 4);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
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
