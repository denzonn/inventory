<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferItem extends Model
{
    protected $fillable = ['product_id', 'unit_id', 'conversion', 'batch_id', 'qty_sent', 'qty_received', 'notes'];

    protected function casts(): array
    {
        return ['conversion' => 'decimal:4', 'qty_sent' => 'decimal:4', 'qty_received' => 'decimal:4'];
    }

    /** Selisih (terima - kirim) dalam unit item; null sebelum diterima. */
    public function difference(): ?string
    {
        return $this->qty_received === null ? null : bcsub($this->qty_received, $this->qty_sent, 4);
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
}
