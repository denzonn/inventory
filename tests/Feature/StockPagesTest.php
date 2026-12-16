<?php

use App\Enums\MovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Gudang Satu']);
    $this->product = Product::factory()->create(['name' => 'Masker Medis', 'track_batch' => true, 'min_stock' => 100, 'cost_price' => 2000]);
    $this->hidden = Warehouse::factory()->create(['name' => 'Gudang Rahasia']);
    $stock = app(StockService::class);
    $stock->receive($this->warehouse->id, $this->product, 30, MovementType::Opening, batchNo: 'A1', expiredAt: today()->addDays(10)->toDateString(), movedAt: today()->subMonths(2));
    $stock->receive($this->warehouse->id, $this->product, 20, MovementType::AdjustmentIn, batchNo: 'A2', notes: 'Retur toko');
    $stock->issue($this->warehouse->id, $this->product, 5, MovementType::AdjustmentOut);
    $stock->receive($this->hidden->id, Product::factory()->create(['name' => 'Produk Cabang Lain']), 9, MovementType::Opening);
});

it('shows stock positions with batch rows, summary and low-stock filter, scoped to the user', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $this->get('/stocks')->assertOk()
        ->assertSee('Masker Medis')->assertSee('2 Batch')->assertSee('Batch Prioritas FEFO')->assertSee('A2')
        ->assertSee('Rp 90.000') // 45 x 2.000
        ->assertDontSee('Produk Cabang Lain');
    $this->get('/stocks?low_stock=1')->assertOk()->assertSee('Masker Medis');
    $this->get('/stocks?search=tidak-ada')->assertOk()->assertSee('Tidak ada stok');
    $this->get('/stocks?per_batch=0')->assertOk()->assertDontSee('Batch Prioritas FEFO');
    $this->get('/stocks?warehouse_ids[]='.$this->hidden->id)->assertOk()->assertDontSee('Produk Cabang Lain');
});

it('exports stock positions to excel and pdf', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $this->get('/stocks/export/xlsx')->assertOk()->assertDownload();
    $this->get('/stocks/export/pdf')->assertOk()->assertDownload();
    $this->actingAs(userWithRole('staff-gudang', $this->branch))->get('/stocks/export/xlsx')->assertForbidden();
});

it('shows the stock card with opening balance, totals and running balance', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $response = $this->get("/stock-cards?product_id={$this->product->id}&warehouse_id={$this->warehouse->id}");
    $response->assertOk()->assertSee('Masker Medis')->assertSee('Retur toko')->assertSee('Penyesuaian Keluar');
    expect($response->viewData('opening'))->toBe(30.0)
        ->and($response->viewData('in'))->toBe(20.0)
        ->and($response->viewData('out'))->toBe(-5.0)
        ->and($response->viewData('closing'))->toBe(45.0)
        ->and($response->viewData('movements')->pluck('running')->all())->toBe([45.0, 50.0]);

    $this->get("/stock-cards/export?product_id={$this->product->id}")->assertOk()->assertDownload();
    $this->get('/stock-cards?product='.$this->product->sku)->assertOk()->assertSee('Masker Medis');
});

it('wires stock totals into product, warehouse and location pages', function () {
    $this->actingAs(userWithRole('super-admin'));

    $this->get('/products?search=Masker')->assertOk()->assertSee('45');
    $this->get('/warehouses?warehouse='.$this->warehouse->id)->assertOk()->assertSee('Rp 90.000');
});
