<?php

namespace App\Services;

use App\Models\Warehouse;

/**
 * Cabang/gudang aktif yang dipilih user di header (disimpan di session).
 * Nilai selalu divalidasi terhadap akses user, jadi aman dipakai untuk filter query.
 */
class BranchContext
{
    private const BRANCH_KEY = 'context.branch_id';

    private const WAREHOUSE_KEY = 'context.warehouse_id';

    /** Cabang terpilih; null = semua cabang yang boleh diakses. */
    public function branchId(): ?int
    {
        $user = auth()->user();
        $ids = $user?->accessibleBranchIds() ?? [];
        $id = session(self::BRANCH_KEY);

        if ($id && in_array((int) $id, $ids, true)) {
            return (int) $id;
        }

        // User dengan satu cabang otomatis terkunci ke cabang itu.
        return count($ids) === 1 ? $ids[0] : null;
    }

    /** Gudang terpilih; null = semua gudang (di cabang terpilih). */
    public function warehouseId(): ?int
    {
        $id = (int) session(self::WAREHOUSE_KEY);

        return $id && in_array($id, $this->warehouseIds(ignoreSelected: true), true) ? $id : null;
    }

    /** @return list<int> cabang yang dipakai untuk filter. */
    public function branchIds(): array
    {
        $branchId = $this->branchId();

        return $branchId ? [$branchId] : (auth()->user()?->accessibleBranchIds() ?? []);
    }

    /** @return list<int> gudang yang dipakai untuk filter. */
    public function warehouseIds(bool $ignoreSelected = false): array
    {
        if (! $ignoreSelected && ($selected = $this->warehouseId())) {
            return [$selected];
        }

        $accessible = auth()->user()?->accessibleWarehouseIds() ?? [];

        return Warehouse::whereIn('id', $accessible)
            ->whereIn('branch_id', $this->branchIds())
            ->pluck('id')->all();
    }

    public function set(?int $branchId, ?int $warehouseId): void
    {
        session([self::BRANCH_KEY => $branchId, self::WAREHOUSE_KEY => $warehouseId]);
    }
}
