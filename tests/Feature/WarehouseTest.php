<?php

use App\Models\Branch;
use App\Models\Location;
use App\Models\Warehouse;

it('shows warehouse cards and the selected warehouse detail', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Gudang Utama Tanah Abang', 'use_locations' => true]);
    $warehouse->locations()->create(['code' => 'A-01-01', 'name' => 'Rak Utama']);

    $this->actingAs(userWithRole('super-admin'))
        ->get('/warehouses')
        ->assertOk()
        ->assertSee('Gudang Utama Tanah Abang')
        ->assertSee('Gunakan lokasi rak: Ya')
        ->assertSee('A-01-01')
        ->assertSee('1 Rak');
});

it('creates and updates a warehouse with stock settings', function () {
    $branch = Branch::factory()->create();
    $this->actingAs(userWithRole('super-admin'));

    $this->post('/warehouses', [
        'branch_id' => $branch->id, 'code' => 'gdg-x-01', 'name' => 'Gudang X',
        'allow_negative_stock' => 1, 'use_locations' => 0, 'is_active' => 1,
    ])->assertRedirect();

    $warehouse = Warehouse::firstWhere('code', 'GDG-X-01');
    expect($warehouse->allow_negative_stock)->toBeTrue()->and($warehouse->use_locations)->toBeFalse();

    $this->put("/warehouses/{$warehouse->id}", [
        'branch_id' => $branch->id, 'code' => 'GDG-X-01', 'name' => 'Gudang X Baru',
        'allow_negative_stock' => 0, 'use_locations' => 1, 'is_active' => 1,
    ])->assertRedirect();
    expect($warehouse->fresh())->name->toBe('Gudang X Baru')->use_locations->toBeTrue();
});

it('manages rack locations per warehouse', function () {
    $warehouse = Warehouse::factory()->create(['use_locations' => true]);
    $this->actingAs(userWithRole('super-admin'));

    $this->post("/warehouses/{$warehouse->id}/locations", ['code' => 'a-01', 'name' => 'Rak A'])->assertRedirect();
    $location = Location::firstWhere('code', 'A-01');
    expect($location->warehouse_id)->toBe($warehouse->id);

    $this->post("/warehouses/{$warehouse->id}/locations", ['code' => 'A-01', 'name' => 'Duplikat'])->assertSessionHasErrors('code');

    $this->put("/warehouses/{$warehouse->id}/locations/{$location->id}", ['code' => 'A-01', 'name' => 'Rak A1'])->assertRedirect();
    expect($location->fresh()->name)->toBe('Rak A1');

    $this->delete("/warehouses/{$warehouse->id}/locations/{$location->id}")->assertRedirect();
    expect(Location::count())->toBe(0);
});

it('scopes warehouses to the user branches', function () {
    $jkt = Branch::factory()->create();
    $sby = Branch::factory()->create();
    Warehouse::factory()->for($jkt)->create(['name' => 'Gudang Jakarta']);
    $other = Warehouse::factory()->for($sby)->create(['name' => 'Gudang Surabaya']);

    $this->actingAs(userWithRole('manager-cabang', $jkt))
        ->get('/warehouses')
        ->assertSee('Gudang Jakarta')
        ->assertDontSee('Gudang Surabaya');

    $this->get("/warehouses?warehouse={$other->id}")->assertNotFound();
    $this->post('/warehouses', ['branch_id' => $sby->id, 'code' => 'GDG-Z', 'name' => 'Z'])->assertSessionHasErrors('branch_id');
    $this->post("/warehouses/{$other->id}/locations", ['code' => 'A', 'name' => 'A'])->assertNotFound();
});
