<?php

use App\Enums\MovementType;
use App\Enums\PurchaseOrderStatus;
use App\Mail\PurchaseOrderMail;
use App\Models\Approval;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\PurchaseOrder;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\GoodsReceiptService;
use App\Services\PurchaseOrderService;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->jkt = Branch::factory()->create(['code' => 'JKT']);
    $this->bdg = Branch::factory()->create(['code' => 'BDG']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->jkt->id, 'use_locations' => true]);
    $this->location = Location::create(['warehouse_id' => $this->warehouse->id, 'code' => 'A-01-01', 'name' => 'Rak A']);
    $this->supplier = Supplier::factory()->create(['email' => 'po@supplier.test']);
    $this->product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true, 'cost_price' => 12000]);
    $this->box = Unit::factory()->create(['code' => 'BOX10']);
    ProductUnit::create(['product_id' => $this->product->id, 'unit_id' => $this->box->id, 'conversion' => 10]);
    $this->plain = Product::factory()->create(['cost_price' => 5000]);
});

function poPayload(array $overrides = []): array
{
    return array_merge([
        'action' => 'draft',
        'warehouse_id' => test()->warehouse->id,
        'supplier_id' => test()->supplier->id,
        'order_date' => today()->toDateString(),
        'expected_date' => today()->addDays(5)->toDateString(),
        'tax_enabled' => 1,
        'items' => [
            ['product_id' => test()->product->id, 'unit_id' => test()->box->id, 'qty' => 3, 'price' => 125000, 'discount_percent' => 5],
            ['product_id' => test()->plain->id, 'unit_id' => test()->plain->base_unit_id, 'qty' => 7, 'price' => 3333.33, 'discount_percent' => 0],
        ],
    ], $overrides);
}

/** Draft lalu diajukan; tanpa aturan approval = disetujui otomatis. */
function approvedPo(): PurchaseOrder
{
    return app(ApprovalService::class)->submit(app(PurchaseOrderService::class)->save(poPayload()));
}

function poStock(Product $product): float
{
    return (float) StockBalance::where('warehouse_id', test()->warehouse->id)->where('product_id', $product->id)->sum('qty_on_hand');
}

it('creates a draft PO with server-side totals, edits it, then submits (auto-approved without rule) and locks it', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));

    // Total dari browser diabaikan; dihitung ulang: 3 x 125.000 - 5% = 356.250; 7 x 3.333,33 = 23.333,31; PPN 11%.
    $this->post('/purchase-orders', poPayload(['total' => 1]))->assertRedirect()->assertSessionHasNoErrors();
    $po = PurchaseOrder::first();
    expect($po->number)->toBe('PO/JKT/'.now()->format('Y/m').'/0001')
        ->and($po->status)->toBe(PurchaseOrderStatus::Draft)
        ->and($po->gross)->toBe('398333.31')
        ->and($po->discount)->toBe('18750.00')
        ->and($po->tax)->toBe('41754.16') // 379.583,31 x 11% = 41.754,1641
        ->and($po->total)->toBe(bcadd('379583.31', $po->tax, 2))
        ->and($po->items()->first()->conversion)->toBe('10.0000');

    $this->put("/purchase-orders/{$po->id}", poPayload(['tax_enabled' => 0, 'items' => [poPayload()['items'][1]]]))->assertSessionHasNoErrors();
    expect($po->fresh()->total)->toBe('23333.31')->and($po->fresh()->tax)->toBe('0.00');

    $this->post("/purchase-orders/{$po->id}/submit")->assertSessionHasNoErrors();
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Approved)
        ->and($po->fresh()->approved_at)->not->toBeNull()
        ->and(Approval::for($po)->sole()->notes)->toContain('otomatis');

    $this->put("/purchase-orders/{$po->id}", poPayload())->assertSessionHasErrors('items');
    $this->get("/purchase-orders/{$po->id}/edit")->assertNotFound();
});

it('rounds line discount and 11% tax half-up without floats', function () {
    // 3 x 0,5 = 1,50; diskon 15% = 0,225 -> 0,23; neto 1,27; PPN 0,1397 -> 0,14.
    $totals = PurchaseOrderService::totals([['qty' => '3', 'price' => '0.5', 'discount_percent' => '15'], ['qty' => '0.5', 'price' => '1.5']], true);
    expect($totals['lines'])->toBe(['1.27', '0.75'])->and($totals['tax'])->toBe('0.22')->and($totals['total'])->toBe('2.24');
});

it('receives partially with split batches & location, then fully; updates stock, PO status, last price', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $po = approvedPo();
    [$boxItem, $plainItem] = $po->items->values();

    $this->post('/goods-receipts', [
        'purchase_order_id' => $po->id,
        'received_at' => today()->toDateString(),
        'supplier_delivery_no' => 'SJ-001',
        'lines' => [
            ['purchase_order_item_id' => $boxItem->id, 'qty' => 1, 'batch_no' => 'b-001', 'expired_at' => today()->addYear()->toDateString(), 'location_code' => 'a-01-01'],
            ['purchase_order_item_id' => $boxItem->id, 'qty' => 1, 'batch_no' => 'B-002', 'expired_at' => today()->addYears(2)->toDateString()],
            ['purchase_order_item_id' => $plainItem->id, 'qty' => 0],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect($po->url());

    $receipt = GoodsReceipt::first();
    expect($receipt->number)->toBe('GR/JKT/'.now()->format('Y/m').'/0001')
        ->and($receipt->items)->toHaveCount(2)
        ->and(poStock($this->product))->toBe(20.0) // 2 BOX x 10
        ->and(StockBalance::where('product_id', $this->product->id)->whereHas('batch', fn ($q) => $q->where('batch_no', 'B-001'))->value('location_id'))->toBe($this->location->id)
        ->and(StockMovement::where('type', MovementType::PurchaseReceipt)->first()->unit_cost)->toBe('11875.00') // 125.000 - 5% / 10
        ->and($po->fresh()->status)->toBe(PurchaseOrderStatus::PartiallyReceived)
        ->and((float) $boxItem->fresh()->qty_received)->toBe(2.0)
        ->and((float) $this->product->suppliers()->first()->pivot->last_price)->toBe(12500.0)
        ->and(Batch::firstWhere('batch_no', 'B-001')->supplier_id)->toBe($this->supplier->id);

    $this->post('/goods-receipts', [
        'purchase_order_id' => $po->id, 'received_at' => today()->toDateString(),
        'lines' => [
            ['purchase_order_item_id' => $boxItem->id, 'qty' => 1, 'batch_no' => 'B-003', 'expired_at' => today()->addYear()->toDateString()],
            ['purchase_order_item_id' => $plainItem->id, 'qty' => 7],
        ],
    ])->assertSessionHasNoErrors();
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Received)
        ->and(poStock($this->plain))->toBe(7.0);

    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $this->post("/purchase-orders/{$po->id}/close")->assertSessionHasNoErrors();
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Closed);
});

it('rejects over-receipt, missing batch/expiry and receipts on unapproved POs', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $po = approvedPo();
    $boxItem = $po->items->first();
    $line = ['purchase_order_item_id' => $boxItem->id, 'batch_no' => 'B-1', 'expired_at' => today()->addYear()->toDateString()];

    $this->post('/goods-receipts', ['purchase_order_id' => $po->id, 'received_at' => today()->toDateString(), 'lines' => [$line + ['qty' => 2], $line + ['qty' => 2]]])
        ->assertSessionHasErrors('items');
    $this->post('/goods-receipts', ['purchase_order_id' => $po->id, 'received_at' => today()->toDateString(), 'lines' => [['purchase_order_item_id' => $boxItem->id, 'qty' => 1]]])
        ->assertSessionHasErrors('items');
    expect(GoodsReceipt::count())->toBe(0)->and(poStock($this->product))->toBe(0.0)->and($po->fresh()->status)->toBe(PurchaseOrderStatus::Approved);

    $draft = app(PurchaseOrderService::class)->save(poPayload());
    $this->post('/goods-receipts', ['purchase_order_id' => $draft->id, 'received_at' => today()->toDateString(), 'lines' => [$line + ['qty' => 1]]])
        ->assertSessionHasErrors('items');
});

it('emails the PDF to the supplier, marks the PO sent, and cancels only before receipt', function () {
    Mail::fake();
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $po = approvedPo();

    $this->post("/purchase-orders/{$po->id}/send")->assertSessionHasNoErrors();
    Mail::assertSent(PurchaseOrderMail::class, fn ($mail) => $mail->hasTo('po@supplier.test') && count($mail->attachments()) === 1);
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Sent)->and($po->fresh()->sent_at)->not->toBeNull();

    $this->post("/purchase-orders/{$po->id}/cancel")->assertSessionHasNoErrors();
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Cancelled);
    $this->post("/purchase-orders/{$po->id}/cancel")->assertSessionHasErrors('items');
});

it('scopes POs to accessible warehouses and enforces permissions', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $po = approvedPo();
    $other = Warehouse::factory()->create(['branch_id' => $this->bdg->id]);
    $foreign = app(PurchaseOrderService::class)->save(poPayload(['warehouse_id' => $other->id]));

    $this->get('/purchase-orders')->assertOk()->assertSee($po->number)->assertDontSee($foreign->number);
    $this->get("/purchase-orders/{$foreign->id}")->assertNotFound();
    $this->post('/purchase-orders', poPayload(['warehouse_id' => $other->id]))->assertSessionHasErrors('warehouse_id');

    $this->actingAs(userWithRole('purchasing', $this->jkt));
    $this->get('/goods-receipts/create?purchase_order='.$po->id)->assertForbidden(); // stok.create

    $this->actingAs(userWithRole('sales', $this->jkt));
    $this->get('/purchase-orders')->assertForbidden();
    $this->post("/purchase-orders/{$foreign->id}/submit")->assertForbidden();
});

it('renders PO pages and the PDF', function () {
    $this->actingAs(userWithRole('manager-cabang', $this->jkt));
    $po = approvedPo();
    app(GoodsReceiptService::class)->receive($po, ['received_at' => today()->toDateString(), 'lines' => [
        ['purchase_order_item_id' => $po->items->last()->id, 'qty' => 2],
    ]]);

    $this->get('/purchase-orders')->assertOk()->assertSee($po->number)->assertSee('Diterima Sebagian');
    $this->get('/purchase-orders/create')->assertOk()->assertSee('Buat Purchase Order');
    $this->get("/purchase-orders/{$po->id}")->assertOk()->assertSee('Penerimaan Barang')->assertSee('GR/JKT/');
    $this->get('/goods-receipts/create?purchase_order='.$po->id)->assertOk()->assertSee('Simpan &amp; Posting Stok', false);
    $this->get('/goods-receipts')->assertOk()->assertSee('GR/JKT/');
    $this->get('/goods-receipts/'.GoodsReceipt::first()->id)->assertOk();
    $this->get("/purchase-orders/{$po->id}/print")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get("/suppliers/{$this->supplier->id}")->assertOk()->assertSee($po->number);
});
