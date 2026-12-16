<?php

use App\Enums\BarcodeType;
use App\Enums\MovementType;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\LabelService;
use App\Services\ProductService;
use App\Services\StockService;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['code' => 'JKT']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
    $this->rack = Location::create(['warehouse_id' => $this->warehouse->id, 'code' => 'A-01-02', 'name' => 'Rak A']);
    $this->product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true, 'cost_price' => 1000, 'sell_price' => 115000]);
    $this->product->barcodes()->create(['unit_id' => $this->product->base_unit_id, 'barcode' => app(ProductService::class)->withEanCheckDigit('899100210401'), 'type' => BarcodeType::Ean13]);
    $stock = app(StockService::class);
    foreach (['B-EXP' => -5, 'B-SOON' => 10, 'B-WATCH' => 60, 'B-SAFE' => 200] as $batch => $days) {
        $stock->receive($this->warehouse->id, $this->product, 10, MovementType::Opening, batchNo: $batch, expiredAt: today()->addDays($days)->toDateString(), locationId: $this->rack->id);
    }
});

it('builds and parses QR payloads', function () {
    expect(LabelService::payload('BATCH', 123))->toBe('INV:BATCH:123')
        ->and(LabelService::payload('loc', 5))->toBe('INV:LOC:5')
        ->and(LabelService::parse('INV:DOC:TRF/JKT/2026/12/0001'))->toBe(['type' => 'DOC', 'id' => 'TRF/JKT/2026/12/0001'])
        ->and(LabelService::parse('8991002104012'))->toBeNull()
        ->and(app(LabelService::class)->qrSvg('INV:LOC:5'))->toContain('<svg');
});

it('renders label page, preview, print and PDF for every label type', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $batch = Batch::firstWhere('batch_no', 'B-SOON');

    $this->get(route('labels.index', ['products' => [$this->product->id]]))->assertOk()
        ->assertSee($this->product->sku)->assertSee('899100210401')->assertSee('Rp 115rb')->assertSee('1 lembar', false);
    $this->get(route('labels.index', ['type' => 'qr-batch', 'batches' => [$batch->id]]))->assertOk()->assertSee('B-SOON')->assertSee('Exp:');
    $this->get(route('labels.index', ['type' => 'qr-rack', 'locations' => [$this->rack->id]]))->assertOk()->assertSee('A-01-02')->assertSee('Lokasi Rak');
    $this->get(route('labels.preview', ['type' => 'barcode', 'items' => [$this->product->id => 3], 'show_price' => 0]))->assertOk()->assertDontSee('Rp 115rb');
    $this->get(route('labels.print', ['type' => 'qr-rack', 'items' => [$this->rack->id => 2], 'size' => '50x25']))->assertOk()->assertSee('size: 50mm 25mm', false)->assertSee('window.print', false);
    $this->get(route('labels.pdf', ['type' => 'qr-batch', 'items' => [$batch->id => 2]]))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('labels.search', ['type' => 'qr-batch', 'q' => 'B-SA']))->assertOk()->assertJsonPath('0.code', 'B-SAFE');
});

it('never prints locations of inaccessible warehouses', function () {
    $this->actingAs(userWithRole('admin-gudang', Branch::factory()->create()));

    $this->get(route('labels.index', ['type' => 'qr-rack', 'locations' => [$this->rack->id]]))->assertOk()->assertDontSee('A-01-02');
    $this->get(route('labels.search', ['type' => 'qr-rack', 'q' => 'A-01']))->assertOk()->assertExactJson([]);
});

it('groups expiring batches into buckets using the configured alert days', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $response = $this->get('/expiry')->assertOk()->assertSee('Expired ≤ 30 hari')->assertSee('31–90 hari');
    expect($response->viewData('summary')->map->total->all())->toEqual(['expired' => 1, 'soon' => 1, 'watch' => 1, 'safe' => 1]);
    $this->get('/expiry?range=expired')->assertOk()->assertSee('B-EXP')->assertDontSee('B-SAFE')->assertSee('Expired 5 hr');

    config(['inventory.expiry_alert_days' => 7]);
    expect($this->get('/expiry')->viewData('summary')->map->total->all())->toEqual(['expired' => 1, 'watch' => 2, 'safe' => 1]);

    $this->get('/expiry/export')->assertOk()->assertDownload();
    $this->actingAs(userWithRole('admin-gudang', Branch::factory()->create()));
    $this->get('/expiry')->assertOk()->assertDontSee('B-EXP');
});

it('prefills disposal stock-out and transfer from selected expiry rows', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->branch));
    $expired = StockBalance::whereHas('batch', fn ($q) => $q->where('batch_no', 'B-EXP'))->first();

    $this->get(route('stock-outs.create', ['reason' => 'expired', 'balances' => [$expired->id]]))->assertOk()
        ->assertSee($this->product->sku)->assertSee('value="expired" selected', false)->assertSee('B-EXP');
    $this->get(route('transfers.create', ['balances' => [$expired->id]]))->assertOk()->assertSee($this->product->sku);
});
