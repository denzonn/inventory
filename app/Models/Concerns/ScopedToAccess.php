<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scope data per cabang/gudang. WAJIB dipakai semua query data transaksi (CLAUDE.md aturan 4).
 *
 * Model mendefinisikan kolom acuan lewat konstanta ACCESS_COLUMN:
 *   - 'branch_id' (default) atau 'id' (untuk model Branch)  -> dibatasi accessibleBranchIds()
 *   - 'warehouse_id' atau 'id' pada Warehouse               -> dibatasi accessibleWarehouseIds()
 *
 *   Model::accessible()->get();      // semua yang boleh dilihat user login
 *   Model::inContext()->get();       // + filter cabang/gudang yang dipilih di header (session)
 */
trait ScopedToAccess
{
    protected function accessColumn(): string
    {
        return defined(static::class.'::ACCESS_COLUMN') ? static::ACCESS_COLUMN : 'branch_id';
    }

    protected function accessByWarehouse(): bool
    {
        return defined(static::class.'::ACCESS_BY_WAREHOUSE') ? static::ACCESS_BY_WAREHOUSE : $this->accessColumn() === 'warehouse_id';
    }

    public function scopeAccessible(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $ids = $this->accessByWarehouse() ? $user->accessibleWarehouseIds() : $user->accessibleBranchIds();

        return $query->whereIn($this->qualifyColumn($this->accessColumn()), $ids);
    }

    public function scopeInContext(Builder $query): Builder
    {
        $context = app(BranchContext::class);
        $ids = $this->accessByWarehouse() ? $context->warehouseIds() : $context->branchIds();

        return $query->whereIn($this->qualifyColumn($this->accessColumn()), $ids);
    }
}
