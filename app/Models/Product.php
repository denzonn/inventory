<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, LogsChanges;

    protected $fillable = [
        'sku', 'name', 'brand', 'description', 'image_path', 'category_id', 'base_unit_id',
        'track_batch', 'track_expiry', 'min_stock', 'max_stock', 'cost_price', 'sell_price', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'track_batch' => 'boolean',
            'track_expiry' => 'boolean',
            'is_active' => 'boolean',
            'min_stock' => 'decimal:4',
            'max_stock' => 'decimal:4',
            'cost_price' => 'decimal:2',
            'sell_price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    /** Satuan turunan + konversi ke satuan dasar. */
    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class);
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class)->withPivot('last_price', 'last_purchased_at')->withTimestamps();
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** Stok produk ini wajib per batch (track_batch, atau track_expiry: expired dibawa oleh batch). */
    public function tracksBatch(): bool
    {
        return $this->track_batch || $this->track_expiry;
    }
}
