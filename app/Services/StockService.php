<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Exceptions\StockException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Warehouse;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SATU-SATUNYA jalan untuk mengubah stok (CLAUDE.md aturan 1–3). Lihat docs/architecture.md "Alur Perubahan Stok".
 *
 * Semua qty dalam satuan dasar produk, string desimal (bcmath, skala 4). Setiap perubahan qty_on_hand:
 * DB::transaction -> lockForUpdate semua baris saldo (gudang, produk) -> validasi -> update saldo -> insert ledger.
 * Pelanggaran aturan melempar App\Exceptions\StockException (pesan bahasa Indonesia, siap tampil).
 */
class StockService
{
    /**
     * Gerakkan stok satu baris saldo (gudang + produk + batch + lokasi). qty bertanda: + masuk, - keluar.
     * Level rendah: tidak memilih batch. Untuk masuk pakai receive(), untuk keluar pakai issue().
     */
    public function move(
        int $warehouseId,
        Product|int $product,
        string|int|float $qty,
        MovementType $type,
        ?Model $reference = null,
        ?int $batchId = null,
        ?int $locationId = null,
        string|int|float|null $unitCost = null,
        ?CarbonInterface $movedAt = null,
        ?string $notes = null,
    ): StockMovement {
        $product = $product instanceof Product ? $product : Product::findOrFail($product);
        $qty = self::dec($qty);
        if (bccomp($qty, '0', 4) === 0) {
            throw new StockException('Qty pergerakan stok tidak boleh 0.');
        }
        $this->assertNotFrozen($warehouseId, $type);
        if ($product->tracksBatch() && ! $batchId) {
            throw new StockException("Produk {$product->name} wajib memakai batch.");
        }
        if ($batchId) {
            $batch = Batch::findOrFail($batchId);
            if ($batch->product_id !== $product->id) {
                throw new StockException("Batch {$batch->batch_no} bukan milik produk {$product->name}.");
            }
            if (bccomp($qty, '0', 4) < 0) {
                $this->assertNotExpired($batch, $type);
            }
        }

        return DB::transaction(function () use ($warehouseId, $product, $qty, $type, $reference, $batchId, $locationId, $unitCost, $movedAt, $notes) {
            $rows = $this->lockRows($warehouseId, $product->id);
            $row = $this->row($rows, $warehouseId, $product->id, $batchId, $locationId);
            $onHand = bcadd($row->qty_on_hand, $qty, 4);

            if (bccomp($qty, '0', 4) < 0 && bccomp($onHand, $row->qty_reserved, 4) < 0 && ! $this->allowsNegative($warehouseId)) {
                throw new StockException(sprintf('Stok %s tidak cukup: tersedia %s, diminta %s.', $product->name, qty($row->available()), qty(bcmul($qty, '-1', 4))));
            }

            $total = bcadd(self::sum($rows, 'qty_on_hand'), $qty, 4);
            $row->update(['qty_on_hand' => $onHand]);

            return StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $product->id,
                'batch_id' => $batchId,
                'location_id' => $locationId,
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'type' => $type,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'balance_after' => $total,
                'notes' => $notes ? mb_substr($notes, 0, 255) : null,
                'user_id' => auth()->id(),
                'moved_at' => $movedAt ?? now(),
            ]);
        });
    }

    /**
     * Stok masuk (qty positif). Batch dicari/dibuat dari nomor batch + expired (resolveBatch).
     * Dipakai Stok Masuk manual, Penerimaan PO (Fase 4), Transfer masuk (Fase 3: kirim batchNo & expiredAt batch asal).
     */
    public function receive(
        int $warehouseId,
        Product $product,
        string|int|float $qty,
        MovementType $type,
        ?Model $reference = null,
        ?string $batchNo = null,
        ?string $expiredAt = null,
        ?int $locationId = null,
        string|int|float|null $unitCost = null,
        ?int $supplierId = null,
        ?CarbonInterface $movedAt = null,
        ?string $notes = null,
    ): StockMovement {
        if (bccomp(self::dec($qty), '0', 4) <= 0) {
            throw new StockException('Qty stok masuk harus lebih dari 0.');
        }
        $batch = $this->resolveBatch($product, $batchNo, $expiredAt, $supplierId);

        return $this->move($warehouseId, $product, $qty, $type, $reference, $batch?->id, $locationId, $unitCost, $movedAt, $notes);
    }

    /**
     * Stok keluar (qty positif). Tanpa batchId: alokasi otomatis FEFO/FIFO sesuai setting('issue_method') (lihat fefoSort).
     * Dengan batchId/locationId: hanya dari batch/lokasi itu. Satu movement per baris saldo yang terpakai.
     * Batch expired ditolak kecuali MovementType::allowsExpiredOut(). Qty yang direservasi tidak boleh dipakai;
     * pengiriman SO (Fase 4) memanggil release() lalu issue() dalam satu transaksi.
     *
     * @return Collection<int, StockMovement>
     */
    public function issue(
        int $warehouseId,
        Product $product,
        string|int|float $qty,
        MovementType $type,
        ?Model $reference = null,
        ?int $batchId = null,
        ?int $locationId = null,
        ?CarbonInterface $movedAt = null,
        ?string $notes = null,
    ): Collection {
        $qty = self::dec($qty);
        if (bccomp($qty, '0', 4) <= 0) {
            throw new StockException('Qty stok keluar harus lebih dari 0.');
        }
        $this->assertNotFrozen($warehouseId, $type);
        if ($batchId) {
            $batch = Batch::findOrFail($batchId);
            if ($batch->product_id !== $product->id) {
                throw new StockException("Batch {$batch->batch_no} bukan milik produk {$product->name}.");
            }
            $this->assertNotExpired($batch, $type);
        }

        return DB::transaction(function () use ($warehouseId, $product, $qty, $type, $reference, $batchId, $locationId, $movedAt, $notes) {
            $rows = $this->lockRows($warehouseId, $product->id)->load('batch');
            $allowNegative = $this->allowsNegative($warehouseId);
            $available = bcsub(self::sum($rows, 'qty_on_hand'), self::sum($rows, 'qty_reserved'), 4);
            if (! $allowNegative && bccomp($available, $qty, 4) < 0) {
                throw new StockException(sprintf('Stok %s tidak cukup: tersedia %s, diminta %s.', $product->name, qty($available), qty($qty)));
            }

            $candidates = $this->fefoSort($rows->filter(fn (StockBalance $b) => bccomp($b->available(), '0', 4) > 0
                && (! $batchId || $b->batch_id === $batchId)
                && (! $locationId || $b->location_id === $locationId)
                && (! $product->tracksBatch() || $b->batch_id)
                && ($type->allowsExpiredOut() || ! $b->batch?->isExpired())));

            $slices = [];
            $remaining = $qty;
            foreach ($candidates as $row) {
                if (bccomp($remaining, '0', 4) <= 0) {
                    break;
                }
                $take = bccomp($row->available(), $remaining, 4) < 0 ? $row->available() : $remaining;
                $slices[] = [$row->batch_id, $row->location_id, $take];
                $remaining = bcsub($remaining, $take, 4);
            }

            if (bccomp($remaining, '0', 4) > 0) {
                $last = end($slices) ?: [$batchId, $locationId];
                if (! $allowNegative || ($product->tracksBatch() && ! ($batchId ?? $last[0]))) {
                    $what = $batchId ? 'batch '.Batch::find($batchId)->batch_no : $product->name;
                    throw new StockException(sprintf('Stok %s tidak cukup: kurang %s.', $what, qty($remaining)));
                }
                $slices[] = [$batchId ?? $last[0], $locationId ?? $last[1], $remaining];
            }

            return collect($slices)->map(fn ($s) => $this->move(
                $warehouseId, $product, bcmul($s[2], '-1', 4), $type, $reference, $s[0], $s[1], $product->cost_price, $movedAt, $notes,
            ));
        });
    }

    /** Tambah qty_reserved (mis. SO approved, Fase 4). Dicek terhadap stok tersedia produk/batch di gudang. */
    public function reserve(int $warehouseId, Product $product, string|int|float $qty, ?int $batchId = null): void
    {
        $qty = self::dec($qty);
        DB::transaction(function () use ($warehouseId, $product, $qty, $batchId) {
            $rows = $this->lockRows($warehouseId, $product->id);
            $scope = $batchId ? $rows->where('batch_id', $batchId) : $rows;
            $available = bcsub(self::sum($scope, 'qty_on_hand'), self::sum($scope, 'qty_reserved'), 4);
            if (bccomp($available, $qty, 4) < 0 && ! $this->allowsNegative($warehouseId)) {
                throw new StockException(sprintf('Stok %s tidak cukup untuk direservasi: tersedia %s, diminta %s.', $product->name, qty($available), qty($qty)));
            }
            $row = $this->row($rows, $warehouseId, $product->id, $batchId, null);
            $row->update(['qty_reserved' => bcadd($row->qty_reserved, $qty, 4)]);
        });
    }

    /** Kurangi qty_reserved (SO dibatalkan / sebelum issue() pengiriman). */
    public function release(int $warehouseId, Product $product, string|int|float $qty, ?int $batchId = null): void
    {
        $qty = self::dec($qty);
        DB::transaction(function () use ($warehouseId, $product, $qty, $batchId) {
            $row = $this->row($this->lockRows($warehouseId, $product->id), $warehouseId, $product->id, $batchId, null);
            $reserved = bcsub($row->qty_reserved, $qty, 4);
            if (bccomp($reserved, '0', 4) < 0) {
                throw new StockException("Reservasi {$product->name} lebih kecil dari qty yang dilepas.");
            }
            $row->update(['qty_reserved' => $reserved]);
        });
    }

    /**
     * Saldo per batch (gabungan lokasi) di gudang, urut FEFO, untuk dropdown batch / saran.
     * Tidak mengunci; jangan dipakai untuk keputusan posting (issue() menghitung ulang di dalam lock).
     *
     * @return Collection<int, object{batch: ?Batch, qty_on_hand: string, available: string}>
     */
    public function batchesFor(int $warehouseId, int $productId): Collection
    {
        $rows = StockBalance::with('batch')->where('warehouse_id', $warehouseId)->where('product_id', $productId)
            ->where('qty_on_hand', '>', 0)->get();

        return $this->fefoSort($rows)->groupBy(fn ($b) => (int) $b->batch_id)->map(fn ($group) => (object) [
            'batch' => $group->first()->batch,
            'qty_on_hand' => self::sum($group, 'qty_on_hand'),
            'available' => bcsub(self::sum($group, 'qty_on_hand'), self::sum($group, 'qty_reserved'), 4),
        ])->values();
    }

    /**
     * Cari/buat batch untuk stok masuk. track_batch -> nomor batch wajib; track_expiry -> expired wajib.
     * Produk track_expiry tanpa track_batch: nomor batch otomatis "EXP-YYYYMMDD". Produk tanpa pelacakan -> null.
     */
    public function resolveBatch(Product $product, ?string $batchNo, ?string $expiredAt, ?int $supplierId = null): ?Batch
    {
        if (! $product->tracksBatch()) {
            return null;
        }
        if ($product->track_batch && blank($batchNo)) {
            throw new StockException("Nomor batch wajib diisi untuk {$product->name}.");
        }
        if ($product->track_expiry && blank($expiredAt)) {
            throw new StockException("Tanggal expired wajib diisi untuk {$product->name}.");
        }
        $expiry = filled($expiredAt) ? Carbon::parse($expiredAt)->startOfDay() : null;
        $batchNo = filled($batchNo) ? strtoupper(trim($batchNo)) : 'EXP-'.$expiry->format('Ymd');

        $batch = Batch::firstOrCreate(
            ['product_id' => $product->id, 'batch_no' => $batchNo],
            ['expired_at' => $expiry, 'supplier_id' => $supplierId],
        );
        if ($expiry && $batch->expired_at && ! $batch->expired_at->isSameDay($expiry)) {
            throw new StockException("Batch {$batchNo} ({$product->name}) sudah terdaftar dengan expired {$batch->expired_at->translatedFormat('d M Y')}.");
        }
        if ($expiry && ! $batch->expired_at) {
            $batch->update(['expired_at' => $expiry]);
        }

        return $batch;
    }

    /** Opname dengan freeze yang masih berjalan menolak semua movement gudang itu, kecuali posting opname sendiri. */
    private function assertNotFrozen(int $warehouseId, MovementType $type): void
    {
        if ($type !== MovementType::Opname && ($opname = StockOpname::freezing($warehouseId)->first())) {
            throw new StockException("Transaksi gudang dibekukan selama stock opname {$opname->number} berlangsung.");
        }
    }

    private function assertNotExpired(Batch $batch, MovementType $type): void
    {
        if ($batch->isExpired() && ! $type->allowsExpiredOut()) {
            throw new StockException("Batch {$batch->batch_no} sudah expired ({$batch->expired_at->translatedFormat('d M Y')}); hanya bisa dikeluarkan untuk pemusnahan.");
        }
    }

    /** Kunci semua baris saldo produk di gudang (serialisasi per gudang + produk). */
    private function lockRows(int $warehouseId, int $productId): Collection
    {
        return StockBalance::where('warehouse_id', $warehouseId)->where('product_id', $productId)->lockForUpdate()->get();
    }

    /** Baris saldo untuk kombinasi; dibuat (insertOrIgnore + lock) kalau belum ada. Menambahkannya ke $rows. */
    private function row(Collection $rows, int $warehouseId, int $productId, ?int $batchId, ?int $locationId): StockBalance
    {
        $key = StockBalance::key($warehouseId, $productId, $batchId, $locationId);
        if ($row = $rows->firstWhere('dimension_key', $key)) {
            return $row;
        }
        StockBalance::insertOrIgnore([
            'warehouse_id' => $warehouseId, 'product_id' => $productId, 'batch_id' => $batchId, 'location_id' => $locationId,
            'dimension_key' => $key, 'qty_on_hand' => 0, 'qty_reserved' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $row = StockBalance::where('dimension_key', $key)->lockForUpdate()->firstOrFail();
        $rows->push($row);

        return $row;
    }

    /**
     * Urutan alokasi keluar sesuai Pengaturan Umum issue_method:
     * fefo (default) = expired terdekat dulu (tanpa expired paling akhir), lalu FIFO; fifo = batch/baris saldo tertua dulu.
     */
    private function fefoSort(Collection $rows): Collection
    {
        $fefo = setting('issue_method') !== 'fifo';

        return $rows->sortBy([
            fn ($a, $b) => $fefo ? ($a->batch?->expired_at?->timestamp ?? PHP_INT_MAX) <=> ($b->batch?->expired_at?->timestamp ?? PHP_INT_MAX) : 0,
            fn ($a, $b) => ($a->batch_id ?? 0) <=> ($b->batch_id ?? 0),
            fn ($a, $b) => $a->id <=> $b->id,
        ])->values();
    }

    private function allowsNegative(int $warehouseId): bool
    {
        return (bool) Warehouse::whereKey($warehouseId)->value('allow_negative_stock');
    }

    private static function sum(Collection $rows, string $column): string
    {
        return $rows->reduce(fn ($carry, $row) => bcadd($carry, $row->{$column}, 4), '0');
    }

    private static function dec(string|int|float $value): string
    {
        return is_string($value) ? bcadd($value, '0', 4) : number_format((float) $value, 4, '.', '');
    }
}
