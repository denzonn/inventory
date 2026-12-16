<?php

use App\Enums\MovementType;
use App\Enums\TransferStatus;
use App\Exceptions\StockException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Transfer;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\StockService;
use App\Services\TransferService;

beforeEach(function () {
    $this->jkt = Branch::factory()->create(['code' => 'JKT']);
    $this->bdg = Branch::factory()->create(['code' => 'BDG']);
    $this->from = Warehouse::factory()->create(['branch_id' => $this->jkt->id]);
    $this->to = Warehouse::factory()->create(['branch_id' => $this->bdg->id]);
    $this->product = Product::factory()->create(['track_batch' => true, 'track_expiry' => true, 'cost_price' => 5000]);
    $stock = app(StockService::class);
    $stock->receive($this->from->id, $this->product, 6, MovementType::Opening, batchNo: 'B-NEAR', expiredAt: today()->addDays(20)->toDateString());
    $stock->receive($this->from->id, $this->product, 10, MovementType::Opening, batchNo: 'B-FAR', expiredAt: today()->addYear()->toDateString());
});

function trfStock(Warehouse $warehouse, Product $product, ?string $batchNo = null): float
{
    return (float) StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)
        ->when($batchNo, fn ($q) => $q->whereHas('batch', fn ($b) => $b->where('batch_no', $batchNo)))->sum('qty_on_hand');
}

/** Draft lalu diajukan; tanpa aturan approval = disetujui otomatis (boleh dikirim). */
function approvedTransfer(array $payload): Transfer
{
    return app(ApprovalService::class)->submit(app(TransferService::class)->save($payload));
}

function transferPayload(array $overrides = [], array $item = []): array
{
    return array_merge([
        'action' => 'draft',
        'from_warehouse_id' => test()->from->id,
        'to_warehouse_id' => test()->to->id,
        'date' => today()->toDateString(),
        'notes' => 'Kirim stok',
        'items' => [array_merge(['product_id' => test()->product->id, 'unit_id' => test()->product->base_unit_id, 'qty' => 8], $item)],
    ], $overrides);
}

it('saves a draft without touching stock, sends with FEFO split per batch and receives keeping batch & expiry', function () {
    $this->actingAs(userWithRole('manager-cabang', [$this->jkt, $this->bdg]));

    $this->post('/transfers', transferPayload())->assertRedirect()->assertSessionHasNoErrors();
    $transfer = Transfer::first();
    expect($transfer->number)->toBe('TRF/JKT/'.now()->format('Y/m').'/0001')
        ->and($transfer->status)->toBe(TransferStatus::Draft)
        ->and(StockMovement::where('type', 'transfer_out')->count())->toBe(0);

    $this->post("/transfers/{$transfer->id}/send")->assertSessionHasErrors('items'); // belum disetujui
    $this->post("/transfers/{$transfer->id}/submit")->assertSessionHasNoErrors();
    expect($transfer->fresh()->status)->toBe(TransferStatus::Approved);
    $this->post("/transfers/{$transfer->id}/send")->assertSessionHasNoErrors();
    $transfer->refresh()->load('items.batch');
    expect($transfer->status)->toBe(TransferStatus::InTransit)
        ->and(trfStock($this->from, $this->product))->toBe(8.0)
        ->and(trfStock($this->from, $this->product, 'B-NEAR'))->toBe(0.0) // FEFO: batch terdekat habis dulu
        ->and($transfer->items->pluck('qty_sent', 'batch.batch_no')->map(fn ($q) => (float) $q)->all())->toBe(['B-NEAR' => 6.0, 'B-FAR' => 2.0])
        ->and(StockMovement::where('type', MovementType::TransferOut)->where('reference_id', $transfer->id)->count())->toBe(2);

    $this->post("/transfers/{$transfer->id}/receive")->assertSessionHasNoErrors();
    expect($transfer->fresh()->status)->toBe(TransferStatus::Received)
        ->and(trfStock($this->to, $this->product, 'B-NEAR'))->toBe(6.0)
        ->and(trfStock($this->to, $this->product, 'B-FAR'))->toBe(2.0)
        ->and(StockBalance::where('warehouse_id', $this->to->id)->whereHas('batch', fn ($q) => $q->where('batch_no', 'B-NEAR'))->first()->batch->expired_at->isSameDay(today()->addDays(20)))->toBeTrue()
        ->and($transfer->fresh()->hasDifference())->toBeFalse();
});

it('requires a note for a receive difference and does not return the shortfall to the source', function () {
    $this->actingAs(userWithRole('manager-cabang', [$this->jkt, $this->bdg]));
    $service = app(TransferService::class);
    $transfer = $service->send(approvedTransfer(transferPayload([], ['qty' => 5, 'batch_id' => null])));
    $item = $transfer->items()->first();

    $this->post("/transfers/{$transfer->id}/receive", ['items' => [$item->id => ['qty_received' => 3]]])->assertSessionHasErrors('items');
    expect($transfer->fresh()->status)->toBe(TransferStatus::InTransit);

    $this->post("/transfers/{$transfer->id}/receive", ['items' => [$item->id => ['qty_received' => 3, 'notes' => '2 rusak di jalan']]])->assertSessionHasNoErrors();
    expect(trfStock($this->to, $this->product))->toBe(3.0)
        ->and(trfStock($this->from, $this->product))->toBe(11.0)
        ->and((float) $item->fresh()->difference())->toBe(-2.0)
        ->and($item->fresh()->notes)->toBe('2 rusak di jalan')
        ->and($transfer->fresh()->load('items')->hasDifference())->toBeTrue();

    $this->get('/transfers')->assertOk()->assertSee('Selisih')->assertSee('3 / 5 unit');
    $this->get("/transfers/{$transfer->id}")->assertOk()->assertSee('2 rusak di jalan')->assertSee('mencatat penerimaan dengan selisih');
});

it('cancels only before sending and validates warehouses and stock', function () {
    $this->actingAs(userWithRole('manager-cabang', [$this->jkt, $this->bdg]));

    $this->post('/transfers', transferPayload(['to_warehouse_id' => $this->from->id]))->assertSessionHasErrors('to_warehouse_id');
    $this->post('/transfers', transferPayload(['action' => 'submit'], ['qty' => 100]))->assertSessionHasNoErrors();
    $draft = Transfer::first();
    expect($draft->status)->toBe(TransferStatus::Approved);
    $this->post("/transfers/{$draft->id}/send")->assertSessionHasErrors('items'); // stok tidak cukup
    expect($draft->fresh()->status)->toBe(TransferStatus::Approved);

    $this->post("/transfers/{$draft->id}/cancel")->assertSessionHasNoErrors();
    expect($draft->fresh()->status)->toBe(TransferStatus::Cancelled);
    $this->post("/transfers/{$draft->id}/send")->assertSessionHasErrors('items');

    $sent = app(TransferService::class)->send(approvedTransfer(transferPayload()));
    $this->post("/transfers/{$sent->id}/cancel")->assertSessionHasErrors('items');
    $this->put("/transfers/{$sent->id}", transferPayload())->assertSessionHasErrors('items');
});

it('scopes transfers to source/destination access', function () {
    $service = app(TransferService::class);
    $this->actingAs(userWithRole('manager-cabang', [$this->jkt, $this->bdg]));
    $transfer = $service->send(approvedTransfer(transferPayload()));

    // User cabang BDG (tujuan): lihat & terima, tidak boleh membuat dari gudang JKT.
    $this->actingAs(userWithRole('admin-gudang', $this->bdg));
    $this->get('/transfers')->assertOk()->assertSee($transfer->number);
    $this->post('/transfers', transferPayload())->assertSessionHasErrors('from_warehouse_id');
    $this->post("/transfers/{$transfer->id}/receive")->assertSessionHasNoErrors();
    expect($transfer->fresh()->status)->toBe(TransferStatus::Received);

    // User cabang JKT (asal) tidak boleh menerima.
    $other = $service->send(approvedTransfer(transferPayload()));
    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $this->post("/transfers/{$other->id}/receive")->assertForbidden();

    // Cabang lain sama sekali: 404 & tidak terlihat.
    $this->actingAs(userWithRole('admin-gudang', Branch::factory()->create()));
    $this->get("/transfers/{$other->id}")->assertNotFound();
    $this->get('/transfers')->assertOk()->assertDontSee($other->number);

    // Staff tanpa transfer.update tidak bisa mengirim.
    $this->actingAs(userWithRole('staff-gudang', $this->jkt));
    $this->post("/transfers/{$other->id}/send")->assertForbidden();
});

it('renders the list, form, detail and surat jalan PDF', function () {
    $this->actingAs(userWithRole('manager-cabang', [$this->jkt, $this->bdg]));
    $service = app(TransferService::class);
    $draft = $service->save(transferPayload());
    $sent = $service->send(approvedTransfer(transferPayload([], ['qty' => 2])));

    $this->get('/transfers')->assertOk()->assertSee($draft->number)->assertSee('Dalam Perjalanan');
    $this->get('/transfers/create')->assertOk()->assertSee('Transfer Baru')->assertSee('Daftar Barang Transfer');
    $this->get("/transfers/{$draft->id}")->assertOk()->assertSee('Ajukan Approval')->assertSee($this->product->sku);
    $this->get("/transfers/{$sent->id}")->assertOk()->assertSee('Terima Barang')->assertSee('qty_received', false)->assertSee('mengirim barang');
    $this->get("/transfers/{$sent->id}/print")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('transfers.row', ['q' => $this->product->sku, 'warehouse_id' => $this->from->id, 'i' => 'n1']))->assertOk()->assertSee('B-NEAR');
});

it('cannot send from or receive into a warehouse frozen by an opname', function () {
    $service = app(TransferService::class);
    $this->actingAs(userWithRole('super-admin'));
    $transfer = approvedTransfer(transferPayload());
    StockOpname::create(['number' => 'OPN-T', 'warehouse_id' => $this->from->id, 'freeze' => true, 'status' => 'in_progress', 'scope' => 'all']);

    expect(fn () => $service->send($transfer))->toThrow(StockException::class, 'dibekukan');
    expect($transfer->fresh()->status)->toBe(TransferStatus::Approved);
});
