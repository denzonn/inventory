<?php

use App\Enums\MovementType;
use App\Enums\OpnameStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\TransferStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Setting;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Models\Warehouse;
use App\Services\ReportService;
use App\Services\StockService;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['code' => 'JKT']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Gudang Utama']);
    $this->other = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Gudang Dua']);
    $this->masker = Product::factory()->create(['name' => 'Masker Medis', 'track_batch' => true, 'min_stock' => 100, 'max_stock' => 150, 'cost_price' => 1000]);
    $this->sabun = Product::factory()->create(['name' => 'Sabun Cair', 'cost_price' => 500]);

    $stock = app(StockService::class);
    $w = $this->warehouse->id;
    // Sebelum periode (bulan lalu): saldo awal.
    $stock->receive($w, $this->sabun, 200, MovementType::Opening, movedAt: now()->subMonthNoOverflow()->startOfMonth());
    $stock->receive($w, $this->masker, 30, MovementType::Opening, batchNo: 'M-OLD', expiredAt: today()->addDays(5)->toDateString(), movedAt: now()->subMonthNoOverflow()->startOfMonth());
    // Dalam periode (bulan ini).
    $stock->receive($w, $this->masker, 10, MovementType::PurchaseReceipt, batchNo: 'M-NEW', expiredAt: today()->addDays(200)->toDateString(), movedAt: today()->startOfMonth());
    $stock->receive($w, $this->masker, 20, MovementType::AdjustmentIn, batchNo: 'M-NEW', expiredAt: today()->addDays(200)->toDateString(), movedAt: today()->startOfMonth());
    $stock->receive($w, $this->masker, 6, MovementType::TransferIn, batchNo: 'M-NEW', expiredAt: today()->addDays(200)->toDateString(), movedAt: today()->startOfMonth());
    $stock->issue($w, $this->masker, 3, MovementType::SalesDelivery, movedAt: today()->startOfMonth());
    $stock->issue($w, $this->masker, 4, MovementType::TransferOut, movedAt: today()->startOfMonth());
    $stock->issue($w, $this->masker, 5, MovementType::AdjustmentOut, movedAt: today()->startOfMonth());
    $stock->issue($w, $this->masker, 2, MovementType::WriteOff, movedAt: today()->startOfMonth());

    // Cabang lain: tidak boleh terlihat.
    $this->hidden = Warehouse::factory()->create(['name' => 'Gudang Rahasia']);
    $this->secret = Product::factory()->create(['name' => 'Produk Rahasia', 'cost_price' => 10000, 'min_stock' => 50]);
    $stock->receive($this->hidden->id, $this->secret, 10, MovementType::Opening);
});

it('computes dashboard KPIs from scoped data', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $response = $this->get('/dashboard?from='.today()->startOfMonth()->toDateString().'&to='.today()->toDateString())->assertOk()
        ->assertSee('Masker Medis')->assertSee('M-OLD')->assertSee('+17% vs bulan lalu')
        ->assertDontSee('Produk Rahasia')->assertDontSee('Gudang Rahasia');
    // masker: 30 + 10 + 20 + 6 - 3 - 4 - 5 - 2 = 52 x 1.000; sabun 200 x 500.
    expect($response->viewData('value'))->toBe(152000.0)
        ->and($response->viewData('valueChange'))->toEqualWithDelta(152000 / 130000 * 100 - 100, 0.01)
        ->and($response->viewData('skuCount'))->toBe(2)
        ->and($response->viewData('lowCount'))->toBe(1)
        ->and($response->viewData('expiringCount'))->toBe(1)
        ->and(collect($response->viewData('chart')['bars'])->sum('in'))->toBe(36.0)
        ->and(collect($response->viewData('chart')['bars'])->sum('out'))->toBe(14.0)
        ->and($response->viewData('donut')->pluck('name')->all())->toBe(['Gudang Utama']);

    // Filter gudang lain di cabang sama = kosong; expiry days dari pengaturan.
    expect($this->get('/dashboard?warehouse_id='.$this->other->id)->viewData('value'))->toBe(0.0);
    Setting::put(['expiry_alert_days' => 3]);
    $this->get('/dashboard')->assertSee('Akan Expired ≤3 hari')->assertViewHas('expiringCount', 0);
});

it('prefills a PO from the low-stock "Buat PO" link', function () {
    $this->actingAs(userWithRole('purchasing', $this->branch));

    $items = $this->get(route('purchase-orders.create', ['warehouse_id' => $this->warehouse->id, 'product_id' => $this->masker->id]))->assertOk()->viewData('items');
    expect($items[0]['product_id'])->toBe($this->masker->id)->and($items[0]['qty'])->toEqual(150 - 52);
});

it('reconciles the stock mutation report: opening + in - out = closing', function () {
    app(StockService::class)->receive($this->warehouse->id, $this->sabun, 99, MovementType::AdjustmentIn, movedAt: today()->addDay()); // setelah periode
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $response = $this->get('/reports/mutasi-stok')->assertOk()->assertSee('Laporan Mutasi Stok')->assertDontSee('Produk Rahasia');
    $masker = $response->viewData('rows')->firstWhere('product.name', 'Masker Medis');
    expect($masker)->toMatchArray([
        'opening' => 30.0, 'purchase' => 10.0, 'transfer_in' => 6.0, 'adjust_in' => 20.0,
        'sales' => 3.0, 'transfer_out' => 4.0, 'adjust_out' => 7.0, 'closing' => 52.0, 'value' => 52000.0,
    ]);
    $t = $response->viewData('totals');
    expect($t['opening'] + $t['purchase'] + $t['transfer_in'] + $t['adjust_in'] - $t['sales'] - $t['transfer_out'] - $t['adjust_out'])->toBe($t['closing'])
        ->and($t['closing'])->toBe(252.0)
        ->and(array_sum(array_column($response->viewData('chart'), 'in')))->toBe(36.0);

    // Periode lalu: hanya saldo awal yang masuk.
    $last = now()->subMonthNoOverflow();
    $rows = $this->get('/reports/mutasi-stok?period='.$last->copy()->startOfMonth()->toDateString().','.$last->copy()->endOfMonth()->toDateString())->viewData('rows');
    expect($rows->firstWhere('product.name', 'Masker Medis')['adjust_in'])->toBe(30.0)
        ->and($this->get('/reports/mutasi-stok?product=sabun')->viewData('rows'))->toHaveCount(1);
});

it('reports batches, valuation and reorder list with totals', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->branch));

    $batch = $this->get('/reports/stok-batch')->assertOk()->assertSee('M-OLD');
    expect($batch->viewData('totals'))->toBe(['qty' => 52.0, 'value' => 52000.0])
        ->and($batch->viewData('rows')->firstWhere('batch', 'M-OLD')['status']['text'])->toBe('≤ 30 hari');

    expect($this->get('/reports/nilai-persediaan')->assertOk()->viewData('totals')['value'])->toBe(152000.0);

    $min = $this->get('/reports/stok-minimum')->assertOk()->viewData('rows');
    expect($min)->toHaveCount(1)
        ->and($min->first())->toMatchArray(['on_hand' => 52.0, 'reorder' => 98.0, 'value' => 98000.0]);
});

it('reports purchases, sales, transfers and opname results', function () {
    $user = userWithRole('manager-cabang', $this->branch);
    $this->actingAs($user);
    $supplier = Supplier::factory()->create(['name' => 'PT Pemasok']);
    $customer = Customer::factory()->create(['name' => 'Toko Pelanggan']);
    $doc = ['branch_id' => $this->branch->id, 'warehouse_id' => $this->warehouse->id, 'order_date' => today(), 'gross' => 0, 'discount' => 0, 'tax' => 0, 'total' => 0];
    $line = ['product_id' => $this->sabun->id, 'unit_id' => $this->sabun->base_unit_id, 'conversion' => 1, 'qty' => 10, 'price' => 1000, 'discount_percent' => 10, 'subtotal' => 9000];

    $po = PurchaseOrder::create($doc + ['number' => 'PO/1', 'supplier_id' => $supplier->id, 'status' => PurchaseOrderStatus::PartiallyReceived]);
    $po->items()->create($line + ['qty_received' => 4]);
    $po->receipts()->create(['number' => 'GR/1', 'warehouse_id' => $this->warehouse->id, 'received_at' => today(), 'status' => 'posted']);
    PurchaseOrder::create($doc + ['number' => 'PO/2', 'supplier_id' => $supplier->id, 'status' => PurchaseOrderStatus::Draft])->items()->create($line);
    $so = SalesOrder::create($doc + ['number' => 'SO/1', 'customer_id' => $customer->id, 'status' => SalesOrderStatus::Delivered]);
    $so->items()->create($line + ['qty_delivered' => 10]);

    $purchases = $this->get('/reports/pembelian')->assertOk()->assertSee('PT Pemasok')->viewData('rows')->first();
    expect($purchases)->toMatchArray(['docs' => 1, 'children' => 1, 'ordered' => 9000.0, 'done' => 3600.0, 'outstanding' => 5400.0]);
    $sales = $this->get('/reports/penjualan?customer_id='.$customer->id)->assertOk()->viewData('rows')->first();
    expect($sales)->toMatchArray(['docs' => 1, 'ordered' => 9000.0, 'done' => 9000.0, 'outstanding' => 0.0]);

    $transfer = Transfer::create(['number' => 'TRF/1', 'from_warehouse_id' => $this->warehouse->id, 'to_warehouse_id' => $this->other->id, 'date' => today(), 'status' => TransferStatus::Received]);
    $transfer->items()->create(['product_id' => $this->sabun->id, 'unit_id' => $this->sabun->base_unit_id, 'conversion' => 1, 'qty_sent' => 10, 'qty_received' => 8, 'notes' => 'Rusak']);
    expect($this->get('/reports/transfer')->assertOk()->assertSee('TRF/1')->viewData('totals'))->toBe(['sent' => 10.0, 'received' => 8.0, 'diff' => -2.0]);

    $opname = StockOpname::create(['number' => 'OPN/1', 'warehouse_id' => $this->warehouse->id, 'status' => OpnameStatus::Posted, 'posted_at' => now()]);
    $opname->items()->createMany([
        ['product_id' => $this->sabun->id, 'qty_system' => 200, 'qty_counted' => 197, 'qty_diff' => -3, 'unit_cost' => 500],
        ['product_id' => $this->masker->id, 'qty_system' => 52, 'qty_counted' => 53, 'qty_diff' => 1, 'unit_cost' => 1000],
    ]);
    expect($this->get('/reports/opname')->assertOk()->viewData('totals'))->toBe(['items' => 2.0, 'diff_items' => 2.0, 'plus' => 1.0, 'minus' => 3.0, 'value' => -500.0]);
});

it('exports every report to excel and pdf and enforces permissions', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->branch));
    foreach (array_keys(array_filter(ReportService::CATALOG, fn ($r) => ! isset($r['route']))) as $slug) {
        $this->get("/reports/$slug/export/xlsx")->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
    $this->get('/reports/mutasi-stok/export/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get('/reports/posisi-stok')->assertNotFound();
    $this->get('/reports/tidak-ada')->assertNotFound();

    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $this->get('/reports/mutasi-stok')->assertOk()->assertDontSee('Export Excel');
    $this->get('/reports/mutasi-stok/export/xlsx')->assertForbidden();
    $this->actingAs(userWithRole('staff-gudang', $this->branch))->get('/reports')->assertForbidden();
});

it('scopes reports to the branch of the user', function () {
    $this->actingAs(userWithRole('manager-cabang', Branch::find($this->hidden->branch_id)));

    $this->get('/reports/mutasi-stok')->assertOk()->assertSee('Produk Rahasia')->assertDontSee('Masker Medis');
    $this->get('/reports/mutasi-stok?warehouse_id='.$this->warehouse->id)->assertDontSee('Masker Medis');
    $this->get('/reports/stok-minimum')->assertSee('Produk Rahasia')->assertDontSee('Masker Medis');
});

it('stores favorite reports per user', function () {
    $user = userWithRole('admin-gudang', $this->branch);
    $this->actingAs($user);

    $this->get('/reports')->assertOk()->assertViewHas('favorites', ReportService::DEFAULT_FAVORITES)
        ->assertSee(route('stocks.index'))->assertSee(route('stock-cards.index'));
    $this->post('/reports/mutasi-stok/favorite')->assertRedirect();
    $this->post('/reports/posisi-stok/favorite');
    expect($user->fresh()->favorite_reports)->toBe(['nilai-persediaan', 'penjualan', 'mutasi-stok']);
    $this->get('/reports')->assertViewHas('favorites', ['nilai-persediaan', 'penjualan', 'mutasi-stok']);
    $this->post('/reports/tidak-ada/favorite')->assertNotFound();
});
