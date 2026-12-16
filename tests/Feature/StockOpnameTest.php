<?php

use App\Enums\MovementType;
use App\Enums\OpnameStatus;
use App\Exceptions\StockException;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\StockOpnameService;
use App\Services\StockService;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['code' => 'JKT']);
    $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
    $this->rack = Location::create(['warehouse_id' => $this->warehouse->id, 'code' => 'A-01', 'name' => 'Rak A']);
    $this->parent = Category::factory()->create();
    $this->child = Category::factory()->create(['parent_id' => $this->parent->id]);
    $this->stock = app(StockService::class);
    $this->opnames = app(StockOpnameService::class);
    $this->a = Product::factory()->create(['category_id' => $this->child->id, 'cost_price' => 1000]);
    $this->b = Product::factory()->create(['cost_price' => 500]);
    $this->stock->receive($this->warehouse->id, $this->a, 10, MovementType::Opening, locationId: $this->rack->id);
    $this->stock->receive($this->warehouse->id, $this->b, 20, MovementType::Opening);
});

function opnameOnHand(Product $product): float
{
    return (float) StockBalance::where('product_id', $product->id)->sum('qty_on_hand');
}

function startOpname(array $data = []): StockOpname
{
    $service = app(StockOpnameService::class);

    return $service->start($service->create($data + ['warehouse_id' => test()->warehouse->id, 'scope' => 'all', 'freeze' => false]))->load('items');
}

it('snapshots system qty per scope (all, category incl. sub-categories, location)', function () {
    $this->actingAs(userWithRole('super-admin'));

    $all = startOpname();
    expect($all->number)->toBe('OPN/JKT/'.now()->format('Y/m').'/0001')
        ->and($all->status)->toBe(OpnameStatus::InProgress)
        ->and($all->items->pluck('qty_system', 'product_id')->map(fn ($q) => (float) $q)->all())->toEqual([$this->a->id => 10.0, $this->b->id => 20.0])
        ->and((float) $all->items->firstWhere('product_id', $this->a->id)->unit_cost)->toBe(1000.0);
    expect(fn () => startOpname())->toThrow(StockException::class, 'opname aktif');
    $this->opnames->cancel($all);

    $byCategory = startOpname(['scope' => 'category', 'scope_ids' => [$this->parent->id]]);
    expect($byCategory->items->pluck('product_id')->all())->toBe([$this->a->id]);
    $this->opnames->cancel($byCategory);

    $byLocation = startOpname(['scope' => 'location', 'scope_ids' => [$this->rack->id]]);
    expect($byLocation->items->pluck('location_id')->all())->toBe([$this->rack->id]);
});

it('freezes the warehouse while a frozen opname runs, except the opname posting itself', function () {
    $this->actingAs(userWithRole('super-admin'));
    $other = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
    $opname = startOpname(['freeze' => true]);

    expect(fn () => $this->stock->receive($this->warehouse->id, $this->b, 1, MovementType::AdjustmentIn))->toThrow(StockException::class, 'dibekukan')
        ->and(fn () => $this->stock->issue($this->warehouse->id, $this->b, 1, MovementType::AdjustmentOut))->toThrow(StockException::class, 'dibekukan');
    $this->stock->receive($other->id, $this->b, 1, MovementType::AdjustmentIn); // gudang lain tidak terpengaruh

    $this->opnames->count($opname, $opname->items->mapWithKeys(fn ($i) => [$i->id => ['qty' => $i->product_id === $this->a->id ? 7 : 22]])->all());
    expect(fn () => $this->opnames->post($opname))->toThrow(StockException::class, 'setelah disetujui');
    app(ApprovalService::class)->submit($opname); // tanpa aturan: disetujui otomatis, gudang tetap beku sampai posting
    expect(fn () => $this->stock->receive($this->warehouse->id, $this->b, 1, MovementType::AdjustmentIn))->toThrow(StockException::class, 'dibekukan');
    $this->opnames->post($opname);

    expect(opnameOnHand($this->a))->toBe(7.0)
        ->and(StockMovement::where('type', MovementType::Opname)->where('reference_id', $opname->id)->pluck('qty')->map(fn ($q) => (float) $q)->sort()->values()->all())->toBe([-3.0, 2.0]);
    $this->stock->receive($this->warehouse->id, $this->b, 1, MovementType::AdjustmentIn); // freeze lepas setelah posting
    expect((float) StockBalance::where('warehouse_id', $this->warehouse->id)->where('product_id', $this->b->id)->sum('qty_on_hand'))->toBe(23.0);
});

it('requires every item counted before submitting and only re-stamps changed rows', function () {
    $staff = userWithRole('staff-gudang', $this->branch);
    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $opname = startOpname();
    [$itemA, $itemB] = [$opname->items->firstWhere('product_id', $this->a->id), $opname->items->firstWhere('product_id', $this->b->id)];

    $this->post("/stock-opnames/{$opname->id}/counts", ['counts' => [$itemA->id => ['qty' => 10, 'notes' => 'cocok']]])->assertSessionHasNoErrors();
    $this->post("/stock-opnames/{$opname->id}/counts", ['action' => 'submit'])->assertSessionHasErrors('items'); // B belum dihitung
    $this->post("/stock-opnames/{$opname->id}/post")->assertSessionHasErrors('items'); // belum disetujui

    // Penghitung kedua menyimpan baris lain; baris A (tidak berubah) tetap milik penghitung pertama.
    $this->actingAs($staff);
    $this->post("/stock-opnames/{$opname->id}/counts", ['counts' => [$itemA->id => ['qty' => 10, 'notes' => 'cocok'], $itemB->id => ['qty' => 19]]])->assertSessionHasNoErrors();
    expect($itemA->fresh()->counted_by)->not->toBe($staff->id)
        ->and($itemB->fresh()->counted_by)->toBe($staff->id)
        ->and((float) $itemB->fresh()->qty_diff)->toBe(-1.0);
    $this->post("/stock-opnames/{$opname->id}/counts", ['action' => 'submit'])->assertForbidden(); // staff tanpa opname.update
    $this->post("/stock-opnames/{$opname->id}/post")->assertForbidden();

    $this->actingAs(userWithRole('admin-gudang', $this->branch));
    $this->post("/stock-opnames/{$opname->id}/counts", ['action' => 'submit'])->assertSessionHasNoErrors();
    expect($opname->fresh()->status)->toBe(OpnameStatus::Approved);
    $this->get("/stock-opnames/{$opname->id}")->assertOk()->assertSee('Posting Penyesuaian')->assertSee('Riwayat Approval');
    $this->post("/stock-opnames/{$opname->id}/post")->assertSessionHasNoErrors();
    expect($opname->fresh()->status)->toBe(OpnameStatus::Posted)
        ->and(opnameOnHand($this->b))->toBe(19.0);
    $this->post("/stock-opnames/{$opname->id}/counts", ['counts' => [$itemB->id => ['qty' => 1]]])->assertSessionHasErrors('items');
});

it('accounts for movements between snapshot and count in a non-frozen opname', function () {
    $this->actingAs(userWithRole('super-admin'));
    $opname = startOpname();
    $item = $opname->items->firstWhere('product_id', $this->b->id);

    $this->travel(5)->seconds();
    $this->stock->issue($this->warehouse->id, $this->b, 4, MovementType::AdjustmentOut); // 20 -> 16 selama opname
    $this->opnames->count($opname, [$item->id => ['qty' => 15]]); // fisik 15 => selisih -1 (bukan -5)
    $this->stock->receive($this->warehouse->id, $this->b, 10, MovementType::AdjustmentIn); // setelah dihitung: tidak memengaruhi selisih
    expect((float) $item->fresh()->qty_diff)->toBe(-1.0);

    $this->opnames->count($opname, [$opname->items->firstWhere('product_id', $this->a->id)->id => ['qty' => 10]]);
    $this->opnames->post(app(ApprovalService::class)->submit($opname));
    expect(opnameOnHand($this->b))->toBe(25.0);
});

it('creates & starts a session from the modal, renders pages and scopes by warehouse', function () {
    $this->actingAs(userWithRole('admin-gudang', $this->branch));

    $this->get('/stock-opnames')->assertOk()->assertSee('Buat Sesi Opname');
    $this->post('/stock-opnames', ['action' => 'start', 'warehouse_id' => $this->warehouse->id, 'scope' => 'category', 'scope_ids' => [], 'freeze' => 1])
        ->assertSessionHasErrors('scope_ids');
    $this->post('/stock-opnames', ['action' => 'start', 'warehouse_id' => $this->warehouse->id, 'scope' => 'location', 'scope_ids' => [$this->rack->id], 'freeze' => 1, 'counter_ids' => [auth()->id()], 'notes' => 'Audit'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $opname = StockOpname::first();
    expect($opname->status)->toBe(OpnameStatus::InProgress)->and($opname->freeze)->toBeTrue();

    $this->get('/stock-opnames')->assertOk()->assertSee($opname->number)->assertSee('Lokasi (A-01)')->assertSee('0 / 1');
    $this->get("/stock-opnames/{$opname->id}")->assertOk()->assertSee('Transaksi gudang dibekukan')->assertSee('Selesai &amp; Ajukan Approval', false)->assertSee($this->a->sku);

    $this->actingAs(userWithRole('admin-gudang', Branch::factory()->create()));
    $this->get("/stock-opnames/{$opname->id}")->assertNotFound();
    $this->get('/stock-opnames')->assertOk()->assertDontSee($opname->number);
    $this->post('/stock-opnames', ['warehouse_id' => $this->warehouse->id, 'scope' => 'all'])->assertSessionHasErrors('warehouse_id');
});
