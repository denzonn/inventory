<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    protected $fillable = ['product_id', 'batch_id', 'location_id', 'qty_system', 'unit_cost', 'qty_counted', 'qty_diff', 'counted_by', 'counted_at', 'counted_via', 'notes'];

    protected function casts(): array
    {
        return [
            'qty_system' => 'decimal:4', 'qty_counted' => 'decimal:4', 'qty_diff' => 'decimal:4',
            'unit_cost' => 'decimal:2', 'counted_at' => 'datetime',
        ];
    }

    /** uncounted | match | diff (filter tab di halaman hitung). */
    public function state(): string
    {
        return match (true) {
            $this->qty_counted === null => 'uncounted',
            bccomp($this->qty_diff, '0', 4) === 0 => 'match',
            default => 'diff',
        };
    }

    public function diffValue(): string
    {
        return bcmul($this->qty_diff ?? '0', $this->unit_cost, 2);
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

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }
}
