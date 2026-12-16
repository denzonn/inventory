<?php

use App\Enums\MovementType;
use App\Enums\SalesOrderStatus;
use App\Exceptions\StockException;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\DeliveryService;
use App\Services\SalesOrderService;
use App\Services\StockService;

beforeEach(function () {
    $this->jkt = Branch::factory()->create(['code' => 'JKT']);
    $this->bdg = Branch::factory()->create(['code' => 'BDG']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->jkt->id]);
    $this->customer = Customer::factory()->create(['name' => 'Apotek Sehat']);
    $this->product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true, 'sell_price' => 20000]);
    $this->plain = Product::factory()->create(['sell_price' => 10000]);

    $stock = app(StockService::class);
    $in = fn (Product $p, $qty, ?string $batch = null, ?string $exp = null) => $stock->receive($this->warehouse->id, $p, $qty, MovementType::Opening, batchNo: $batch, expiredAt: $exp);
    $in($this->product, 10, 'B-NEW', today()->addDays(200)->toDateString());
    $in($this->product, 10, 'B-OLD', today()->addDays(30)->toDateString());
    $in($this->product, 5, 'B-EXP', today()->subDay()->toDateString());
    $in($this->plain, 5);
});

function soPayload(array $overrides = []): array
{
    return array_merge([
        'action' => 'draft',
        'warehouse_id' => test()->warehouse->id,
        'customer_id' => test()->customer->id,
        'order_date' => today()->toDateString(),
        'ship_date' => today()->addDays(2)->toDateString(),
        'ship_address' => 'Jl. Sudirman 1',
        'tax_enabled' => 1,
        'items' => [
            ['product_id' => test()->product->id, 'unit_id' => test()->product->base_unit_id, 'qty' => 12, 'price' => 20000, 'discount_percent' => 10],
            ['product_id' => test()->plain->id, 'unit_id' => test()->plain->base_unit_id, 'qty' => 3, 'price' => 10000, 'discount_percent' => 0],
        ],
    ], $overrides);
}

function soReserved(Product $product): string
{
    return bcadd((string) StockBalance::where('warehouse_id', test()->warehouse->id)->where('product_id', $product->id)->sum('qty_reserved'), '0', 4);
}

function soOnHand(Product $product): string
{
    return bcadd((string) StockBalance::where('warehouse_id', test()->warehouse->id)->where('product_id', $product->id)->sum('qty_on_hand'), '0', 4);
}

/** Draft lalu diajukan; tanpa aturan approval = disetujui otomatis (stok direservasi). */
function approvedSo(array $overrides = []): SalesOrder
{
    return app(ApprovalService::class)->submit(app(SalesOrderService::class)->save(soPayload($overrides)));
}

function batchId(string $no): int
{
    return Batch::where('batch_no', $no)->value('id');
}

it('saves a draft SO with server-side totals and reserves stock once approved', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));

    $this->post('/sales-orders', soPayload(['total' => 1]))->assertRedirect()->assertSessionHasNoErrors();
    $so = SalesOrder::first();
    // 12 x 20.000 - 10% = 216.000; 3 x 10.000 = 30.000; PPN 11% dari 246.000 = 27.060.
    expect($so->number)->toBe('SO/JKT/'.now()->format('Y/m').'/0001')
        ->and($so->status)->toBe(SalesOrderStatus::Draft)
        ->and($so->gross)->toBe('270000.00')
        ->and($so->discount)->toBe('24000.00')
        ->and($so->tax)->toBe('27060.00')
        ->and($so->total)->toBe('273060.00')
        ->and(soReserved($this->product))->toBe('0.0000');

    $this->post("/sales-orders/{$so->id}/submit")->assertSessionHasNoErrors();
    expect($so->fresh()->status)->toBe(SalesOrderStatus::Approved)
        ->and(soReserved($this->product))->toBe('12.0000')
        ->and(soReserved($this->plain))->toBe('3.0000');

    // Dokumen approved terkunci.
    $this->get("/sales-orders/{$so->id}/edit")->assertNotFound();
    expect(fn () => app(SalesOrderService::class)->save(soPayload(), $so->fresh()))->toThrow(StockException::class);
});

it('refuses the final approval when available stock is insufficient and keeps the draft', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    approvedSo(); // plain: 3 dari 5 direservasi

    $items = [['product_id' => $this->plain->id, 'unit_id' => $this->plain->base_unit_id, 'qty' => 3, 'price' => 10000]];
    $this->post('/sales-orders', soPayload(['action' => 'submit', 'items' => $items]))->assertSessionHasErrors('items');
    $draft = SalesOrder::latest('id')->first();
    expect($draft->status)->toBe(SalesOrderStatus::Draft)->and(soReserved($this->plain))->toBe('3.0000');
});

it('delivers with FEFO, refuses expired batches and over-delivery, and completes the SO', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $so = approvedSo();
    [$batchItem, $plainItem] = $so->items->all();
    $this->post("/sales-orders/{$so->id}/picking")->assertSessionHasNoErrors();
    expect($so->fresh()->status)->toBe(SalesOrderStatus::Picking);

    // FEFO: 8 unit dari B-OLD (expired terdekat yang belum lewat; B-EXP dilewati).
    $this->post("/sales-orders/{$so->id}/deliveries", ['delivered_at' => today()->toDateString(), 'lines' => [
        ['sales_order_item_id' => $batchItem->id, 'qty' => 8],
    ]])->assertSessionHasNoErrors();
    $delivery = Delivery::first();
    expect($delivery->number)->toBe('SJ/JKT/'.now()->format('Y/m').'/0001')
        ->and($delivery->items->pluck('batch_id')->all())->toBe([batchId('B-OLD')])
        ->and($so->fresh()->status)->toBe(SalesOrderStatus::PartiallyDelivered)
        ->and(soOnHand($this->product))->toBe('17.0000')
        ->and(soReserved($this->product))->toBe('4.0000')
        ->and(StockMovement::where('type', MovementType::SalesDelivery)->sum('qty'))->toEqual(-8);

    // Batch expired ditolak; melebihi sisa ditolak; tidak ada perubahan stok.
    $this->post("/sales-orders/{$so->id}/deliveries", ['delivered_at' => today()->toDateString(), 'lines' => [
        ['sales_order_item_id' => $batchItem->id, 'qty' => 4, 'batch_id' => batchId('B-EXP')],
    ]])->assertSessionHasErrors('items');
    $this->post("/sales-orders/{$so->id}/deliveries", ['delivered_at' => today()->toDateString(), 'lines' => [
        ['sales_order_item_id' => $batchItem->id, 'qty' => 5],
    ]])->assertSessionHasErrors('items');
    expect(Delivery::count())->toBe(1)->and(soReserved($this->product))->toBe('4.0000');

    // Sisa: 4 FEFO = 2 dari B-OLD + 2 dari B-NEW, plus produk tanpa batch.
    $this->post("/sales-orders/{$so->id}/deliveries", ['delivered_at' => today()->toDateString(), 'lines' => [
        ['sales_order_item_id' => $batchItem->id, 'qty' => 4],
        ['sales_order_item_id' => $plainItem->id, 'qty' => 3],
    ]])->assertSessionHasNoErrors();
    $last = Delivery::latest('id')->first();
    expect($last->items->where('product_id', $this->product->id)->pluck('qty', 'batch_id')->all())
        ->toEqual([batchId('B-OLD') => '2.0000', batchId('B-NEW') => '2.0000'])
        ->and($so->fresh()->status)->toBe(SalesOrderStatus::Delivered)
        ->and(soReserved($this->product))->toBe('0.0000')
        ->and(soReserved($this->plain))->toBe('0.0000')
        ->and(soOnHand($this->plain))->toBe('2.0000');

    $this->post("/sales-orders/{$so->id}/close")->assertSessionHasNoErrors();
    expect($so->fresh()->status)->toBe(SalesOrderStatus::Closed);
});

it('releases reservations on cancel and the undelivered remainder on close', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $so = approvedSo();
    $this->post("/sales-orders/{$so->id}/cancel")->assertSessionHasNoErrors();
    expect($so->fresh()->status)->toBe(SalesOrderStatus::Cancelled)
        ->and(soReserved($this->product))->toBe('0.0000')
        ->and(soReserved($this->plain))->toBe('0.0000');

    $so = approvedSo();
    app(DeliveryService::class)->deliver($so, ['delivered_at' => today()->toDateString(), 'lines' => [
        ['sales_order_item_id' => $so->items->first()->id, 'qty' => 5],
    ]]);
    $this->post("/sales-orders/{$so->id}/cancel")->assertSessionHasErrors('items'); // sudah ada pengiriman
    $this->post("/sales-orders/{$so->id}/close")->assertSessionHasNoErrors();
    expect($so->fresh()->status)->toBe(SalesOrderStatus::Closed)
        ->and(soReserved($this->product))->toBe('0.0000')
        ->and(soOnHand($this->product))->toBe('20.0000');
});

it('scopes SOs to accessible warehouses and enforces permissions', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $so = approvedSo();
    $other = Warehouse::factory()->create(['branch_id' => $this->bdg->id]);
    $foreign = app(SalesOrderService::class)->save(soPayload(['warehouse_id' => $other->id]));

    $this->get('/sales-orders')->assertOk()->assertSee($so->number)->assertDontSee($foreign->number);
    $this->get("/sales-orders/{$foreign->id}")->assertNotFound();
    $this->post("/sales-orders/{$foreign->id}/deliveries", ['delivered_at' => today()->toDateString(), 'lines' => [['sales_order_item_id' => 1, 'qty' => 1]]])->assertNotFound();
    $this->post('/sales-orders', soPayload(['warehouse_id' => $other->id]))->assertSessionHasErrors('warehouse_id');

    $this->actingAs(userWithRole('sales', $this->jkt));
    $this->post("/sales-orders/{$so->id}/deliveries", ['delivered_at' => today()->toDateString(), 'lines' => []])->assertForbidden(); // stok.create

    $this->actingAs(userWithRole('purchasing', $this->jkt));
    $this->get('/sales-orders')->assertForbidden();
    $this->post("/sales-orders/{$so->id}/submit")->assertForbidden();
    $this->get('/deliveries')->assertForbidden();
});

it('renders SO and delivery pages, picking list and surat jalan PDFs, and customer totals', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $so = approvedSo();
    $delivery = app(DeliveryService::class)->deliver($so, ['delivered_at' => today()->toDateString(), 'lines' => [
        ['sales_order_item_id' => $so->items->first()->id, 'qty' => 2],
    ]]);
    $draft = app(SalesOrderService::class)->save(soPayload());

    $this->get('/sales-orders')->assertOk()->assertSee($so->number)->assertSee('Dikirim Sebagian');
    $this->get('/sales-orders/create')->assertOk()->assertSee('Buat Sales Order');
    $this->get("/sales-orders/{$draft->id}/edit")->assertOk();
    $this->get("/sales-orders/{$so->id}")->assertOk()->assertSee($delivery->number)->assertSee('B-OLD');
    $this->get('/deliveries')->assertOk()->assertSee($delivery->number);
    $this->get("/deliveries/{$delivery->id}")->assertOk()->assertSee($so->number);
    $this->get("/sales-orders/{$so->id}/picking-list")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get("/deliveries/{$delivery->id}/print")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get('/customers')->assertOk()->assertSee(rupiah($so->total));
});
