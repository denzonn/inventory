<?php

use App\Enums\DocumentStatus;
use App\Enums\MovementType;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['code' => 'JKT']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
    $this->product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true, 'cost_price' => 1000]);
    $this->box = Unit::factory()->create(['code' => 'BOX']);
    $this->product->units()->create(['unit_id' => $this->box->id, 'conversion' => 10]);
});

function stockInPayload(array $overrides = [], array $item = []): array
{
    return array_merge([
        'action' => 'draft',
        'warehouse_id' => test()->warehouse->id,
        'date' => today()->toDateString(),
        'reason' => 'opening',
        'notes' => 'Saldo awal',
        'items' => [array_merge([
            'product_id' => test()->product->id,
            'unit_id' => test()->box->id,
            'qty' => '2',
            'unit_cost' => '85.000',
            'batch_no' => 'B-01',
            'expired_at' => today()->addYear()->toDateString(),
        ], $item)],
    ], $overrides);
}

it('saves a stock-in draft without touching stock, then submits it (auto-approved) and posts through StockService', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $this->post('/stock-ins', stockInPayload())->assertRedirect();
    $doc = StockAdjustment::with('items')->first();

    expect($doc->number)->toBe('SM/JKT/'.now()->format('Y/m').'/0001')
        ->and($doc->status)->toBe(DocumentStatus::Draft)
        ->and((float) $doc->items->first()->unit_cost)->toBe(85000.0)
        ->and(StockMovement::count())->toBe(0);

    $this->post("/stock-ins/{$doc->id}/submit")->assertRedirect()->assertSessionHasNoErrors();

    $movement = StockMovement::first();
    expect($doc->fresh()->status)->toBe(DocumentStatus::Posted)
        ->and($movement->type)->toBe(MovementType::Opening)
        ->and((float) $movement->qty)->toBe(20.0) // 2 BOX x 10
        ->and((float) $movement->unit_cost)->toBe(8500.0)
        ->and($movement->reference->is($doc))->toBeTrue()
        ->and($doc->items()->first()->batch_id)->toBe(Batch::firstWhere('batch_no', 'B-01')->id);

    // Dokumen posted tidak bisa diubah / diajukan ulang.
    $this->put("/stock-ins/{$doc->id}", stockInPayload())->assertSessionHasErrors('items');
    $this->post("/stock-ins/{$doc->id}/submit")->assertSessionHasErrors('items');
    expect(StockMovement::count())->toBe(1);
});

it('validates batch and expiry for tracked products on stock in', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $this->post('/stock-ins', stockInPayload([], ['batch_no' => '', 'expired_at' => '']))
        ->assertSessionHasErrors(['items.0.batch_no', 'items.0.expired_at']);
    $this->post('/stock-ins', stockInPayload([], ['unit_id' => Unit::factory()->create()->id]))
        ->assertSessionHasErrors('items.0.unit_id');
    expect(StockAdjustment::count())->toBe(0);
});

it('posts a stock out with FEFO-suggested batch and blocks over-issue', function () {
    $stock = app(StockService::class);
    $stock->receive($this->warehouse->id, $this->product, 30, MovementType::Opening, batchNo: 'LATE', expiredAt: today()->addYear()->toDateString());
    $stock->receive($this->warehouse->id, $this->product, 5, MovementType::Opening, batchNo: 'SOON', expiredAt: today()->addDays(20)->toDateString());
    $soon = Batch::firstWhere('batch_no', 'SOON');
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    // Baris dari scan barcode: batch FEFO disarankan.
    ProductBarcode::create(['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'barcode' => '8991234567890', 'type' => 'ean13']);
    $this->get("/stock-outs/row?q=8991234567890&warehouse_id={$this->warehouse->id}&i=n1")
        ->assertOk()->assertSee('SOON')->assertSee('Disarankan')->assertSee('items[n1][batch_id]', false);
    $this->getJson("/stock-outs/row?q=tidak-ada&warehouse_id={$this->warehouse->id}&i=n1")->assertNotFound();

    $payload = fn ($qty, $batch) => [
        'action' => 'submit', 'warehouse_id' => $this->warehouse->id, 'date' => today()->toDateString(), 'reason' => 'damaged',
        'photo' => UploadedFile::fake()->image('bukti.jpg'),
        'items' => [['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => $qty, 'batch_id' => $batch]],
    ];
    Storage::fake('public');

    $this->post('/stock-outs', $payload(6, $soon->id))->assertRedirect()->assertSessionHasErrors('items');
    $draft = StockAdjustment::first();
    expect($draft->status)->toBe(DocumentStatus::Draft)
        ->and($draft->number)->toStartWith('SK/JKT/');
    Storage::disk('public')->assertExists($draft->photo_path);

    $this->post('/stock-outs', $payload(4, $soon->id))->assertSessionHasNoErrors();
    expect((float) StockBalance::where('batch_id', $soon->id)->sum('qty_on_hand'))->toBe(1.0)
        ->and(StockMovement::latest('id')->first()->type)->toBe(MovementType::WriteOff);
});

it('rejects expired batches on stock out for non write-off reasons', function () {
    app(StockService::class)->receive($this->warehouse->id, $this->product, 5, MovementType::Opening, batchNo: 'OLD', expiredAt: today()->subDay()->toDateString());
    $old = Batch::firstWhere('batch_no', 'OLD');
    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $payload = fn ($reason) => [
        'action' => 'submit', 'warehouse_id' => $this->warehouse->id, 'date' => today()->toDateString(), 'reason' => $reason,
        'items' => [['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => 1, 'batch_id' => $old->id]],
    ];

    $this->post('/stock-outs', $payload('internal_use'))->assertSessionHasErrors('items');
    $this->post('/stock-outs', $payload('expired'))->assertSessionHasNoErrors();
    expect((float) StockBalance::sum('qty_on_hand'))->toBe(4.0);
});

it('cancels a draft and never moves stock for it', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $this->post('/stock-ins', stockInPayload());
    $doc = StockAdjustment::first();

    $this->post("/stock-ins/{$doc->id}/cancel")->assertRedirect();
    expect($doc->fresh()->status)->toBe(DocumentStatus::Cancelled);
    $this->post("/stock-ins/{$doc->id}/submit")->assertSessionHasErrors('items');
    expect(StockMovement::count())->toBe(0);
});

it('authorizes by permission: staff may draft and submit but not cancel', function () {
    $staff = userWithRole('staff-gudang', $this->branch);
    $this->actingAs($staff);

    $this->post('/stock-ins', stockInPayload())->assertRedirect();
    $doc = StockAdjustment::first();
    $this->get("/stock-ins/{$doc->id}")->assertOk()->assertSee('Ajukan Approval')->assertDontSee('cancel-form');
    $this->post("/stock-ins/{$doc->id}/cancel")->assertForbidden();
    $this->post("/stock-ins/{$doc->id}/submit")->assertSessionHasNoErrors();
    expect($doc->fresh()->status)->toBe(DocumentStatus::Posted);

    $this->actingAs(userWithRole('sales', $this->branch))->get('/stock-ins')->assertForbidden();
});

it('scopes documents to accessible warehouses and keeps directions apart', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $this->post('/stock-ins', stockInPayload());
    $doc = StockAdjustment::first();

    $other = Warehouse::factory()->create();
    $this->post('/stock-ins', stockInPayload(['warehouse_id' => $other->id]))->assertSessionHasErrors('warehouse_id');
    $this->get("/stock-outs/{$doc->id}")->assertNotFound();

    $outsider = userWithRole('admin-gudang', Branch::factory()->create());
    $this->actingAs($outsider);
    $this->get("/stock-ins/{$doc->id}")->assertNotFound();
    $this->post("/stock-ins/{$doc->id}/submit")->assertNotFound();
    $this->get('/stock-ins')->assertOk()->assertDontSee($doc->number);
});

it('renders list and form pages for both directions', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $this->post('/stock-ins', stockInPayload());
    $doc = StockAdjustment::first();

    $this->get('/stock-ins')->assertOk()->assertSee($doc->number)->assertSee('Stok Awal');
    $this->get('/stock-ins/create')->assertOk()->assertSee('Stok Masuk Baru')->assertSee('Retur Customer');
    $this->get("/stock-ins/{$doc->id}")->assertOk()->assertSee('B-01')->assertSee('Ajukan Approval')->assertSee('disetujui otomatis');
    $this->get('/stock-outs')->assertOk()->assertSee('Stok Keluar');
    $this->get('/stock-outs/create')->assertOk()->assertSee('Stok Keluar Baru')->assertSee('Upload Foto Bukti');
    $this->get("/stock-ins/row?q={$this->product->sku}&warehouse_id={$this->warehouse->id}&i=n9")->assertOk()->assertSee('Batch &amp; Exp', false);
    $this->getJson('/stocks/products?q='.substr($this->product->sku, 0, 6))->assertOk()->assertJsonFragment(['sku' => $this->product->sku]);
});
