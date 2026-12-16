<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $fillable = ['product_id', 'batch_no', 'expired_at', 'supplier_id'];

    protected function casts(): array
    {
        return ['expired_at' => 'date'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isExpired(): bool
    {
        return $this->expired_at !== null && $this->expired_at->lt(today());
    }

    /** Sisa hari sampai expired (negatif = sudah lewat); null = tanpa expired. */
    public function daysToExpiry(): ?int
    {
        return $this->expired_at ? (int) today()->diffInDays($this->expired_at, false) : null;
    }
}
