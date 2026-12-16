<?php

use App\Enums\MovementType;
use App\Exceptions\StockException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->stock = app(StockService::class);
    $this->warehouse = Warehouse::factory()->create();
});

function onHand(Warehouse $warehouse, Product $product, ?int $batchId = null): float
{
    return (float) StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)
        ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))->sum('qty_on_hand');
}

it('receives and issues stock, writing ledger rows with balance_after', function () {
    $product = Product::factory()->create(['cost_price' => 1000]);

    $this->stock->receive($this->warehouse->id, $product, '10.5', MovementType::Opening, unitCost: 900);
    $out = $this->stock->issue($this->warehouse->id, $product, 4, MovementType::AdjustmentOut);

    expect(onHand($this->warehouse, $product))->toBe(6.5)
        ->and($out)->toHaveCount(1)
        ->and((float) $out->first()->qty)->toBe(-4.0)
        ->and((float) $out->first()->balance_after)->toBe(6.5)
        ->and(StockMovement::count())->toBe(2)
        ->and((float) StockMovement::first()->unit_cost)->toBe(900.0);
});

it('keeps the ledger immutable', function () {
    $product = Product::factory()->create();
    $movement = $this->stock->receive($this->warehouse->id, $product, 5, MovementType::Opening);

    expect(fn () => $movement->update(['qty' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $movement->delete())->toThrow(LogicException::class);
});

it('blocks negative stock unless the warehouse allows it', function () {
    $product = Product::factory()->create();
    $this->stock->receive($this->warehouse->id, $product, 3, MovementType::Opening);

    expect(fn () => $this->stock->issue($this->warehouse->id, $product, 5, MovementType::AdjustmentOut))
        ->toThrow(StockException::class, 'tidak cukup');
    expect(onHand($this->warehouse, $product))->toBe(3.0)
        ->and(StockMovement::count())->toBe(1);

    $this->warehouse->update(['allow_negative_stock' => true]);
    $this->stock->issue($this->warehouse->id, $product, 5, MovementType::AdjustmentOut);
    expect(onHand($this->warehouse, $product))->toBe(-2.0);
});

it('requires batch and expiry on incoming tracked products', function () {
    $product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true]);

    expect(fn () => $this->stock->receive($this->warehouse->id, $product, 1, MovementType::Opening, expiredAt: '2030-01-01'))
        ->toThrow(StockException::class, 'Nomor batch wajib');
    expect(fn () => $this->stock->receive($this->warehouse->id, $product, 1, MovementType::Opening, batchNo: 'B1'))
        ->toThrow(StockException::class, 'expired wajib');
    expect(fn () => $this->stock->move($this->warehouse->id, $product, 1, MovementType::Opening))
        ->toThrow(StockException::class, 'wajib memakai batch');

    $this->stock->receive($this->warehouse->id, $product, 1, MovementType::Opening, batchNo: 'b1', expiredAt: '2030-01-01');
    expect(Batch::firstWhere('batch_no', 'B1')->expired_at->toDateString())->toBe('2030-01-01');

    // Nomor batch sama dengan expired berbeda = tolak.
    expect(fn () => $this->stock->receive($this->warehouse->id, $product, 1, MovementType::Opening, batchNo: 'B1', expiredAt: '2031-01-01'))
        ->toThrow(StockException::class, 'sudah terdaftar');
});

it('auto-creates an EXP batch for expiry-only products', function () {
    $product = Product::factory()->create(['track_batch' => false, 'track_expiry' => true]);
    $movement = $this->stock->receive($this->warehouse->id, $product, 2, MovementType::Opening, expiredAt: '2029-05-31');

    expect($movement->batch->batch_no)->toBe('EXP-20290531');
});

it('allocates outgoing stock FEFO, then FIFO for batches without expiry', function () {
    $product = Product::factory()->create(['track_batch' => true]);
    $w = $this->warehouse->id;
    $this->stock->receive($w, $product, 5, MovementType::Opening, batchNo: 'NOEXP');
    $this->stock->receive($w, $product, 5, MovementType::Opening, batchNo: 'LATE', expiredAt: today()->addYear()->toDateString());
    $this->stock->receive($w, $product, 5, MovementType::Opening, batchNo: 'SOON', expiredAt: today()->addDays(10)->toDateString());

    expect($this->stock->batchesFor($w, $product->id)->map(fn ($b) => $b->batch->batch_no)->all())->toBe(['SOON', 'LATE', 'NOEXP']);

    $movements = $this->stock->issue($w, $product, 12, MovementType::AdjustmentOut);
    expect($movements->map(fn ($m) => [$m->batch->batch_no, (float) $m->qty])->all())
        ->toBe([['SOON', -5.0], ['LATE', -5.0], ['NOEXP', -2.0]]);
});

it('issues from a chosen batch only and spans its locations', function () {
    $product = Product::factory()->create(['track_batch' => true]);
    [$a, $b] = [$this->warehouse->locations()->create(['code' => 'A', 'name' => 'A']), $this->warehouse->locations()->create(['code' => 'B', 'name' => 'B'])];
    $w = $this->warehouse->id;
    $this->stock->receive($w, $product, 3, MovementType::Opening, batchNo: 'X', locationId: $a->id);
    $this->stock->receive($w, $product, 3, MovementType::Opening, batchNo: 'X', locationId: $b->id);
    $this->stock->receive($w, $product, 10, MovementType::Opening, batchNo: 'Y');
    $x = Batch::firstWhere('batch_no', 'X');

    $movements = $this->stock->issue($w, $product, 5, MovementType::AdjustmentOut, batchId: $x->id);

    expect($movements)->toHaveCount(2)
        ->and(onHand($this->warehouse, $product, $x->id))->toBe(1.0)
        ->and(fn () => $this->stock->issue($w, $product, 2, MovementType::AdjustmentOut, batchId: $x->id))
        ->toThrow(StockException::class, 'batch X tidak cukup');
});

it('refuses to issue expired batches except for write-off', function () {
    $product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true]);
    $w = $this->warehouse->id;
    $this->stock->receive($w, $product, 4, MovementType::Opening, batchNo: 'OLD', expiredAt: today()->subDay()->toDateString());
    $this->stock->receive($w, $product, 4, MovementType::Opening, batchNo: 'NEW', expiredAt: today()->addMonth()->toDateString());
    $old = Batch::firstWhere('batch_no', 'OLD');

    expect(fn () => $this->stock->issue($w, $product, 1, MovementType::SalesDelivery, batchId: $old->id))
        ->toThrow(StockException::class, 'sudah expired');

    // FEFO otomatis melewati batch expired untuk penjualan…
    $sale = $this->stock->issue($w, $product, 2, MovementType::SalesDelivery);
    expect($sale->first()->batch->batch_no)->toBe('NEW');
    // …tapi tetap tidak boleh melebihi stok yang layak jual.
    expect(fn () => $this->stock->issue($w, $product, 4, MovementType::SalesDelivery))->toThrow(StockException::class);

    $writeOff = $this->stock->issue($w, $product, 4, MovementType::WriteOff, batchId: $old->id);
    expect((float) $writeOff->first()->qty)->toBe(-4.0);
});

it('reserves and releases stock against available quantity', function () {
    $product = Product::factory()->create();
    $w = $this->warehouse->id;
    $this->stock->receive($w, $product, 10, MovementType::Opening);

    $this->stock->reserve($w, $product, 7);
    expect(fn () => $this->stock->reserve($w, $product, 4))->toThrow(StockException::class, 'direservasi')
        ->and(fn () => $this->stock->issue($w, $product, 4, MovementType::AdjustmentOut))->toThrow(StockException::class, 'tersedia 3');

    // Pengiriman SO: release lalu issue.
    $this->stock->release($w, $product, 7);
    $this->stock->issue($w, $product, 7, MovementType::SalesDelivery);
    expect(onHand($this->warehouse, $product))->toBe(3.0)
        ->and((float) StockBalance::sum('qty_reserved'))->toBe(0.0)
        ->and(fn () => $this->stock->release($w, $product, 1))->toThrow(StockException::class);
});

it('rolls back the whole issue when one slice fails and keeps one balance row per dimension', function () {
    $product = Product::factory()->create();
    $w = $this->warehouse->id;
    $this->stock->receive($w, $product, 5, MovementType::Opening);
    $this->stock->receive($w, $product, 5, MovementType::Opening);

    expect(StockBalance::count())->toBe(1);

    try {
        DB::transaction(function () use ($w, $product) {
            $this->stock->issue($w, $product, 6, MovementType::AdjustmentOut);
            $this->stock->issue($w, $product, 6, MovementType::AdjustmentOut); // gagal -> semua batal
        });
    } catch (StockException) {
    }

    expect(onHand($this->warehouse, $product))->toBe(10.0)
        ->and(StockMovement::count())->toBe(2);
});

it('re-reads balances inside the transaction so a stale caller cannot oversell (lost update)', function () {
    $product = Product::factory()->create();
    $w = $this->warehouse->id;
    $this->stock->receive($w, $product, 10, MovementType::Opening);
    $stale = StockBalance::first(); // "proses A" membaca saldo 10

    $this->stock->issue($w, $product, 8, MovementType::AdjustmentOut); // "proses B" mengambil 8 lebih dulu

    expect((float) $stale->qty_on_hand)->toBe(10.0)
        ->and(fn () => $this->stock->issue($w, $product, 5, MovementType::AdjustmentOut))->toThrow(StockException::class, 'tersedia 2')
        ->and(onHand($this->warehouse, $product))->toBe(2.0);
});

it('never creates duplicate balance rows for the same dimension (null batch/location)', function () {
    $product = Product::factory()->create();
    $key = StockBalance::key($this->warehouse->id, $product->id, null, null);
    StockBalance::insertOrIgnore(['warehouse_id' => $this->warehouse->id, 'product_id' => $product->id, 'dimension_key' => $key, 'qty_on_hand' => 0, 'qty_reserved' => 0]);

    $this->stock->receive($this->warehouse->id, $product, 1, MovementType::Opening);

    expect(StockBalance::count())->toBe(1)
        ->and(fn () => StockBalance::create(['warehouse_id' => $this->warehouse->id, 'product_id' => $product->id, 'dimension_key' => $key]))
        ->toThrow(UniqueConstraintViolationException::class);
});
