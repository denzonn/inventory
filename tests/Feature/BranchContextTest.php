<?php

use App\Models\Branch;
use App\Models\Warehouse;
use App\Services\BranchContext;

it('stores the active branch and warehouse in session', function () {
    $jkt = Branch::factory()->create(['name' => 'Jakarta Pusat']);
    $bdg = Branch::factory()->create(['name' => 'Bandung']);
    $warehouse = Warehouse::factory()->for($jkt)->create();
    $user = userWithRole('manager-cabang', [$jkt, $bdg]);

    $this->actingAs($user)->from('/dashboard')
        ->post('/context', ['branch_id' => $jkt->id, 'warehouse_id' => $warehouse->id])
        ->assertRedirect('/dashboard')
        ->assertSessionHas('context.branch_id', $jkt->id)
        ->assertSessionHas('context.warehouse_id', $warehouse->id);

    $this->get('/dashboard')->assertOk()->assertSee('Jakarta Pusat');
    expect(app(BranchContext::class)->branchIds())->toBe([$jkt->id]);
    expect(Warehouse::inContext()->pluck('id')->all())->toBe([$warehouse->id]);
});

it('rejects switching to an inaccessible branch', function () {
    $jkt = Branch::factory()->create();
    $sby = Branch::factory()->create();
    $this->actingAs(userWithRole('manager-cabang', $jkt))
        ->post('/context', ['branch_id' => $sby->id])
        ->assertSessionHasErrors('branch_id');
});

it('limits accessible scopes by branch and warehouse assignment', function () {
    $jkt = Branch::factory()->create();
    $sby = Branch::factory()->create();
    $w1 = Warehouse::factory()->for($jkt)->create();
    $w2 = Warehouse::factory()->for($jkt)->create();
    Warehouse::factory()->for($sby)->create();

    $staff = userWithRole('staff-gudang', $jkt);
    expect(Warehouse::accessible($staff)->pluck('id')->sort()->values()->all())->toBe([$w1->id, $w2->id]);

    $staff->warehouses()->sync([$w1->id]);
    expect($staff->accessibleWarehouseIds())->toBe([$w1->id])
        ->and($staff->canAccessWarehouse($w2->id))->toBeFalse()
        ->and(Branch::accessible($staff)->pluck('id')->all())->toBe([$jkt->id]);

    expect(userWithRole('super-admin')->accessibleBranchIds())->toHaveCount(2);
});
