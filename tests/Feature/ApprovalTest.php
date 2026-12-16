<?php

use App\Enums\ApprovalDocumentType as Type;
use App\Enums\ApprovalStatus;
use App\Enums\DocumentStatus;
use App\Enums\MovementType;
use App\Enums\OpnameStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\StockDirection;
use App\Enums\TransferStatus;
use App\Exceptions\StockException;
use App\Models\Approval;
use App\Models\ApprovalRule;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockBalance;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\ApprovalNotification;
use App\Services\ApprovalService;
use App\Services\PurchaseOrderService;
use App\Services\SalesOrderService;
use App\Services\StockAdjustmentService;
use App\Services\StockOpnameService;
use App\Services\StockService;
use App\Services\TransferService;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->jkt = Branch::factory()->create(['code' => 'JKT']);
    $this->bdg = Branch::factory()->create(['code' => 'BDG']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->jkt->id]);
    $this->bdgWarehouse = Warehouse::factory()->create(['branch_id' => $this->bdg->id]);
    $this->supplier = Supplier::factory()->create();
    $this->product = Product::factory()->create(['cost_price' => 1000, 'sell_price' => 2000]);
    app(StockService::class)->receive($this->warehouse->id, $this->product, 50, MovementType::Opening);

    $this->service = app(ApprovalService::class);
    $this->manager = 'role:'.Role::findByName('manager-cabang')->id;
    $this->super = 'role:'.Role::findByName('super-admin')->id;
    $this->requester = userWithRole('purchasing', $this->jkt);
    $this->approver = userWithRole('manager-cabang', $this->jkt);
    $this->boss = userWithRole('super-admin');
    $this->actingAs($this->requester);
});

function apvRule(Type $type, array $steps, float $min = 0, ?float $max = null, ?int $branchId = null, bool $active = true): ApprovalRule
{
    return app(ApprovalService::class)->saveRule(['document_type' => $type->value, 'branch_id' => $branchId, 'min_amount' => $min, 'max_amount' => $max, 'is_active' => $active, 'steps' => $steps]);
}

/** PO draft dengan total = $amount (tanpa PPN). */
function apvPo(float $amount, ?int $warehouseId = null): PurchaseOrder
{
    return app(PurchaseOrderService::class)->save([
        'warehouse_id' => $warehouseId ?? test()->warehouse->id, 'supplier_id' => test()->supplier->id, 'order_date' => today()->toDateString(), 'tax_enabled' => false,
        'items' => [['product_id' => test()->product->id, 'unit_id' => test()->product->base_unit_id, 'qty' => 1, 'price' => $amount]],
    ]);
}

function apvPending(object $doc): Approval
{
    return Approval::for($doc)->where('status', 'pending')->sole();
}

it('matches rules by type, branch (specific first) and amount (> min, <= max), ignoring inactive ones', function () {
    $low = apvRule(Type::PurchaseOrder, [$this->manager], 0, 10_000_000);
    $high = apvRule(Type::PurchaseOrder, [$this->manager, $this->super], 10_000_000);
    $bdg = apvRule(Type::PurchaseOrder, [$this->super], 0, null, $this->bdg->id);
    apvRule(Type::PurchaseOrder, [$this->super], 0, null, $this->jkt->id, active: false);
    apvRule(Type::SalesOrder, [$this->manager]);

    expect($this->service->matchRule(Type::PurchaseOrder, $this->jkt->id, '0.00')->id)->toBe($low->id)
        ->and($this->service->matchRule(Type::PurchaseOrder, $this->jkt->id, '10000000.00')->id)->toBe($low->id)
        ->and($this->service->matchRule(Type::PurchaseOrder, $this->jkt->id, '10000000.01')->id)->toBe($high->id)
        ->and($this->service->matchRule(Type::PurchaseOrder, $this->bdg->id, '50000000.00')->id)->toBe($bdg->id)
        ->and($this->service->matchRule(Type::Transfer, $this->jkt->id, '1.00'))->toBeNull()
        ->and($this->service->policyText(Type::PurchaseOrder))->toBe('PO di atas Rp 10.000.000 memerlukan 2 level approval')
        ->and($this->service->policyText(Type::SalesOrder))->toBe('Dokumen ini memerlukan approval Manager Cabang')
        ->and($high->rangeLabel())->toBe('> Rp 10.000.000')
        ->and($low->rangeLabel())->toBe('Rp 0 – 10.000.000');
});

it('auto-approves with a system note when no rule matches', function () {
    $po = $this->service->submit(apvPo(500));

    $row = Approval::for($po)->sole();
    expect($po->status)->toBe(PurchaseOrderStatus::Approved)
        ->and($row->status)->toBe(ApprovalStatus::Approved)
        ->and($row->approver_id)->toBeNull()
        ->and($row->notes)->toContain('otomatis');
});

it('runs levels sequentially and notifies the next approver, then the requester', function () {
    Notification::fake();
    apvRule(Type::PurchaseOrder, [$this->manager, $this->super], 10_000_000);
    $po = $this->service->submit(apvPo(12_000_000));

    $rows = Approval::for($po)->orderBy('level')->get();
    expect($po->status)->toBe(PurchaseOrderStatus::PendingApproval)
        ->and($rows->pluck('status')->all())->toBe([ApprovalStatus::Pending, ApprovalStatus::Waiting])
        ->and((float) $rows[0]->amount)->toBe(12_000_000.0);
    Notification::assertSentTo($this->approver, ApprovalNotification::class, fn ($n) => $n->event === 'requested');
    Notification::assertNotSentTo($this->boss, ApprovalNotification::class);

    $this->actingAs($this->approver);
    $this->service->approve($rows[0], 'Lanjut');
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::PendingApproval)
        ->and($rows[1]->fresh()->status)->toBe(ApprovalStatus::Pending);
    Notification::assertSentTo($this->boss, ApprovalNotification::class, fn ($n) => $n->event === 'requested');

    $this->actingAs($this->boss);
    $this->service->approve($rows[1]->fresh());
    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Approved)
        ->and($po->fresh()->approved_by)->toBe($this->boss->id);
    Notification::assertSentTo($this->requester, ApprovalNotification::class, fn ($n) => $n->event === 'approved');
    expect($this->requester->notifications()->count())->toBe(0); // fake: tidak tersimpan
});

it('limits decisions to the step role/user with branch access, never the requester unless super-admin', function () {
    apvRule(Type::PurchaseOrder, [$this->manager]);
    $po = $this->service->submit(apvPo(100));
    $approval = apvPending($po);

    $otherBranchManager = userWithRole('manager-cabang', $this->bdg);
    expect($this->service->canDecide($approval, $this->approver))->toBeTrue()
        ->and($this->service->canDecide($approval, $otherBranchManager))->toBeFalse()
        ->and($this->service->canDecide($approval, userWithRole('admin-gudang', $this->jkt)))->toBeFalse()
        ->and($this->service->canDecide($approval, $this->boss))->toBeFalse(); // super-admin bukan role step

    // Pengaju yang juga manager tidak boleh menyetujui dokumennya sendiri.
    $this->actingAs($this->approver);
    $own = $this->service->submit(apvPo(200));
    expect($this->service->canDecide(apvPending($own), $this->approver))->toBeFalse();
    expect(fn () => $this->service->approve(apvPending($own)))->toThrow(StockException::class, 'tidak berhak');

    // Step user tertentu; super-admin boleh memutuskan dokumennya sendiri.
    apvRule(Type::SalesOrder, ['user:'.$this->boss->id]);
    $this->actingAs($this->boss);
    $so = $this->service->submit(app(SalesOrderService::class)->save([
        'warehouse_id' => $this->warehouse->id, 'customer_id' => Customer::factory()->create()->id, 'order_date' => today()->toDateString(), 'tax_enabled' => false,
        'items' => [['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => 5, 'price' => 2000]],
    ]));
    expect($this->service->canDecide(apvPending($so), $this->boss))->toBeTrue()
        ->and($this->service->canDecide(apvPending($so), $this->approver))->toBeFalse();
});

it('rejects with a required reason, returns the document to draft and allows editing and resubmitting', function () {
    Notification::fake();
    apvRule(Type::PurchaseOrder, [$this->manager, $this->super]);
    $po = $this->service->submit(apvPo(100));

    $this->actingAs($this->approver);
    expect(fn () => $this->service->reject(apvPending($po), '  '))->toThrow(StockException::class, 'wajib');
    $this->service->reject(apvPending($po), 'Harga terlalu tinggi');

    expect($po->fresh()->status)->toBe(PurchaseOrderStatus::Draft)
        ->and(Approval::for($po)->pluck('status')->all())->toBe([ApprovalStatus::Rejected]); // level waiting dihapus
    Notification::assertSentTo($this->requester, ApprovalNotification::class, fn ($n) => $n->event === 'rejected');

    $this->actingAs($this->requester);
    app(PurchaseOrderService::class)->save(['warehouse_id' => $this->warehouse->id, 'supplier_id' => $this->supplier->id, 'order_date' => today()->toDateString(), 'tax_enabled' => false,
        'items' => [['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => 1, 'price' => 90]]], $po->fresh());
    $this->service->submit($po->fresh());
    expect(apvPending($po)->round)->toBe(2)->and((float) apvPending($po)->amount)->toBe(90.0);
    $this->get("/purchase-orders/{$po->id}")->assertOk()->assertSee('Harga terlalu tinggi')->assertSee('Pengajuan ke-2');
});

it('posts stock in/out only on the final approval', function () {
    apvRule(Type::StockIn, [$this->manager]);
    apvRule(Type::StockOut, [$this->manager]);
    $staff = userWithRole('admin-gudang', $this->jkt);
    $this->actingAs($staff);
    $documents = app(StockAdjustmentService::class);
    $line = ['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => 5, 'unit_cost' => 1000];
    $in = $this->service->submit($documents->save(StockDirection::In, ['warehouse_id' => $this->warehouse->id, 'date' => today()->toDateString(), 'reason' => 'customer_return', 'items' => [$line]]));
    $out = $this->service->submit($documents->save(StockDirection::Out, ['warehouse_id' => $this->warehouse->id, 'date' => today()->toDateString(), 'reason' => 'damaged', 'items' => [$line]]));
    $onHand = fn () => (float) StockBalance::where('product_id', $this->product->id)->sum('qty_on_hand');

    expect($in->status)->toBe(DocumentStatus::PendingApproval)->and((float) apvPending($in)->amount)->toBe(5000.0)->and($onHand())->toBe(50.0);
    $this->get(route('stock-ins.show', $in))->assertOk()->assertSee('Menunggu approval Level 1 dari 1 (Manager Cabang)');

    $this->actingAs($this->approver);
    $this->service->approve(apvPending($in));
    $this->service->approve(apvPending($out));
    expect($in->fresh()->status)->toBe(DocumentStatus::Posted)
        ->and($in->fresh()->posted_by)->toBe($this->approver->id)
        ->and($out->fresh()->status)->toBe(DocumentStatus::Posted)
        ->and($onHand())->toBe(50.0); // +5 -5
});

it('reserves SO stock only when the final level approves', function () {
    apvRule(Type::SalesOrder, [$this->manager]);
    $this->actingAs(userWithRole('sales', $this->jkt));
    $so = $this->service->submit(app(SalesOrderService::class)->save([
        'warehouse_id' => $this->warehouse->id, 'customer_id' => Customer::factory()->create()->id, 'order_date' => today()->toDateString(), 'tax_enabled' => false,
        'items' => [['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => 8, 'price' => 2000]],
    ]));
    $reserved = fn () => (float) StockBalance::where('product_id', $this->product->id)->sum('qty_reserved');
    expect($reserved())->toBe(0.0);

    $this->actingAs($this->approver);
    $this->service->approve(apvPending($so));
    expect($so->fresh()->status)->toBe(SalesOrderStatus::Approved)->and($reserved())->toBe(8.0);
});

it('allows sending a transfer only after approval and lets pending transfers be cancelled', function () {
    apvRule(Type::Transfer, [$this->manager]);
    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $transfers = app(TransferService::class);
    $payload = ['from_warehouse_id' => $this->warehouse->id, 'to_warehouse_id' => Warehouse::factory()->create(['branch_id' => $this->jkt->id])->id, 'date' => today()->toDateString(),
        'items' => [['product_id' => $this->product->id, 'unit_id' => $this->product->base_unit_id, 'qty' => 4]]];
    $transfer = $this->service->submit($transfers->save($payload));

    expect((float) apvPending($transfer)->amount)->toBe(4000.0); // 4 x harga pokok 1.000
    expect(fn () => $transfers->send($transfer))->toThrow(StockException::class, 'disetujui');

    $this->actingAs($this->approver);
    $this->service->approve(apvPending($transfer));
    expect($transfers->send($transfer)->status)->toBe(TransferStatus::InTransit);

    $pending = $this->service->submit($transfers->save($payload));
    $transfers->cancel($pending);
    expect($pending->fresh()->status)->toBe(TransferStatus::Cancelled)->and(Approval::for($pending)->count())->toBe(0);
});

it('approves an opname (amount = absolute difference value) and keeps posting a separate step; reject returns to counting', function () {
    apvRule(Type::StockOpname, [$this->manager]);
    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $opnames = app(StockOpnameService::class);
    $opname = $opnames->start($opnames->create(['warehouse_id' => $this->warehouse->id, 'scope' => 'all', 'freeze' => true]));
    $opnames->count($opname, [$opname->items()->first()->id => ['qty' => 47]]);
    $this->service->submit($opname);
    expect((float) apvPending($opname)->amount)->toBe(3000.0);

    $this->actingAs($this->approver);
    $this->service->reject(apvPending($opname), 'Hitung ulang rak A');
    expect($opname->fresh()->status)->toBe(OpnameStatus::InProgress);

    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $this->service->submit($opname->fresh());
    $this->actingAs($this->approver);
    $this->service->approve(apvPending($opname));
    expect($opname->fresh()->status)->toBe(OpnameStatus::Approved)
        ->and((float) StockBalance::where('product_id', $this->product->id)->sum('qty_on_hand'))->toBe(50.0);
    $opnames->post($opname);
    expect($opname->fresh()->status)->toBe(OpnameStatus::Posted)
        ->and((float) StockBalance::where('product_id', $this->product->id)->sum('qty_on_hand'))->toBe(47.0);
});

it('shows the inbox tabs, filters by type and decides through HTTP', function () {
    apvRule(Type::PurchaseOrder, [$this->manager]);
    $first = $this->service->submit(apvPo(100));
    $second = $this->service->submit(apvPo(300));
    $foreign = $this->service->submit(apvPo(700, $this->bdgWarehouse->id)); // cabang lain

    $this->actingAs($this->approver);
    $this->get('/approvals')->assertOk()->assertSee($first->number)->assertSee($second->number)->assertDontSee($foreign->number)
        ->assertSee('Menunggu Level 1 dari 1')->assertSee('Setujui')->assertSee('Tolak');
    $this->get('/approvals?type=sales_order')->assertOk()->assertSee('Menampilkan 0 dokumen'); // nomor tetap muncul di lonceng notifikasi
    $this->get('/dashboard')->assertOk()->assertSee('2 menunggu persetujuan');

    $this->post(route('approvals.reject', apvPending($first)))->assertSessionHasErrors('notes');
    $this->post(route('approvals.approve', apvPending($first)), ['notes' => 'OK'])->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('approvals.reject', apvPending($second)), ['notes' => 'Tidak perlu'])->assertSessionHasNoErrors();
    expect($first->fresh()->status)->toBe(PurchaseOrderStatus::Approved)->and($second->fresh()->status)->toBe(PurchaseOrderStatus::Draft);

    $this->approver->notifications()->delete(); // nomor dokumen juga tampil di lonceng notifikasi
    $this->get('/approvals')->assertOk()->assertSee('Menampilkan 0 dokumen')->assertDontSee($first->number);
    $this->get('/approvals?tab=processed')->assertOk()->assertSee($first->number)->assertSee($second->number)->assertSee('Ditolak');
    $this->get('/approvals?tab=all')->assertOk()->assertSee($first->number);

    // Bukan approver step / tanpa akses cabang: 403 / 404.
    $third = $this->service->submit(apvPo(400));
    $this->actingAs(userWithRole('admin-gudang', $this->jkt));
    $this->post(route('approvals.approve', apvPending($third)))->assertForbidden();
    $this->actingAs(userWithRole('manager-cabang', $this->bdg));
    $this->get('/approvals?approval='.apvPending($third)->id)->assertNotFound();
});

it('stores notifications in the database and shows them in the header bell', function () {
    apvRule(Type::PurchaseOrder, [$this->manager]);
    $po = $this->service->submit(apvPo(100));

    $this->actingAs($this->approver);
    $notification = $this->approver->notifications()->sole();
    expect($notification->data['title'])->toBe("Permintaan Approval {$po->number}");
    $this->get('/dashboard')->assertOk()->assertSee("Permintaan Approval {$po->number}")->assertSee('1 baru');
    $this->get(route('notifications.show', $notification->id))->assertRedirect(route('approvals.index', ['approval' => apvPending($po)->id]));
    expect($notification->fresh()->read_at)->not->toBeNull();

    $this->service->approve(apvPending($po));
    $this->actingAs($this->requester);
    expect($this->requester->unreadNotifications()->count())->toBe(1);
    $this->post(route('notifications.read-all'))->assertRedirect();
    expect($this->requester->unreadNotifications()->count())->toBe(0);
});

it('manages approval rules (CRUD, validation, authorization) and renders the editor', function () {
    $this->actingAs($this->boss);
    $this->get('/approval-rules')->assertOk()->assertSee('Matriks Aturan Approval');
    $this->get('/approval-rules?create=1')->assertOk()->assertSee('Aturan Approval Baru')->assertSee('Role Manager Cabang');

    $this->post('/approval-rules', ['document_type' => 'purchase_order', 'min_amount' => 0, 'steps' => []])->assertSessionHasErrors('steps');
    $this->post('/approval-rules', ['document_type' => 'purchase_order', 'min_amount' => 100, 'max_amount' => 50, 'steps' => [$this->manager]])->assertSessionHasErrors('max_amount');
    $this->post('/approval-rules', ['document_type' => 'purchase_order', 'min_amount' => 0, 'steps' => ['user:99999']])->assertSessionHasErrors('steps.0');

    $this->post('/approval-rules', ['document_type' => 'purchase_order', 'branch_id' => $this->jkt->id, 'min_amount' => 10000000, 'is_active' => 1,
        'steps' => [$this->super, 'user:'.$this->approver->id]])->assertRedirect('/approval-rules')->assertSessionHasNoErrors();
    $rule = ApprovalRule::with('steps')->sole();
    expect($rule->steps->map->key()->all())->toBe([$this->super, 'user:'.$this->approver->id])
        ->and($rule->branch_id)->toBe($this->jkt->id);
    $this->get('/approval-rules')->assertOk()->assertSee('L2: '.$this->approver->name)->assertSee('> Rp 10.000.000');
    $this->get("/approval-rules?edit={$rule->id}")->assertOk()->assertSee('Editor Aturan Approval')->assertSee('Hapus');

    // Urutan level ditukar.
    $this->put("/approval-rules/{$rule->id}", ['document_type' => 'purchase_order', 'min_amount' => 0, 'is_active' => 0, 'steps' => ['user:'.$this->approver->id, $this->super]])
        ->assertSessionHasNoErrors();
    expect($rule->fresh()->steps->map->key()->all())->toBe(['user:'.$this->approver->id, $this->super])->and($rule->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->approver); // manager cabang: tanpa pengaturan.*
    $this->get('/approval-rules')->assertForbidden();
    $this->delete("/approval-rules/{$rule->id}")->assertForbidden();

    $this->actingAs($this->boss);
    $this->delete("/approval-rules/{$rule->id}")->assertRedirect();
    expect(ApprovalRule::count())->toBe(0);
});

it('renders the approval timeline and submit buttons on document pages', function () {
    apvRule(Type::PurchaseOrder, [$this->manager]);
    $draft = apvPo(100);
    $this->get("/purchase-orders/{$draft->id}")->assertOk()->assertSee('Ajukan Approval')->assertSee('Belum ada riwayat approval.');
    $this->get("/purchase-orders/{$draft->id}/edit")->assertOk()->assertSee('Ajukan Approval')->assertSee('Dokumen ini memerlukan approval Manager Cabang');
    $this->post("/purchase-orders/{$draft->id}/submit")->assertSessionHasNoErrors();
    $this->get("/purchase-orders/{$draft->id}")->assertOk()->assertSee('Riwayat Approval')->assertSee('Level 1 · Manager Cabang')->assertDontSee('Ajukan Approval');
});
