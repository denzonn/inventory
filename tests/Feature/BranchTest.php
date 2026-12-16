<?php

use App\Models\Branch;
use App\Models\Warehouse;

it('lists branches with counts for super admin', function () {
    $branch = Branch::factory()->create(['code' => 'JKT', 'name' => 'Jakarta Pusat']);
    Warehouse::factory()->count(2)->for($branch)->create();

    $this->actingAs(userWithRole('super-admin'))
        ->get('/branches')
        ->assertOk()
        ->assertSee('Tambah Cabang')
        ->assertSee('Jakarta Pusat')
        ->assertSee('Menampilkan 1–1 dari 1 cabang');
});

it('creates and updates a branch', function () {
    $this->actingAs($admin = userWithRole('super-admin'));

    $this->get('/branches?create=1')->assertOk()->assertSee('Lengkapi data lokasi cabang');

    $this->post('/branches', ['code' => 'bdg', 'name' => 'Bandung', 'city' => 'Bandung', 'is_active' => 1])
        ->assertRedirect('/branches');
    $branch = Branch::firstWhere('code', 'BDG');
    expect($branch)->not->toBeNull()->and($branch->is_active)->toBeTrue();
    $this->assertDatabaseHas('activity_log', ['subject_type' => Branch::class, 'subject_id' => $branch->id, 'event' => 'created']);

    $this->get("/branches?edit={$branch->id}")->assertOk()->assertSee('Edit Cabang');
    $this->put("/branches/{$branch->id}", ['code' => 'BDG', 'name' => 'Bandung Raya', 'is_active' => 0])
        ->assertRedirect('/branches');
    expect($branch->fresh())->name->toBe('Bandung Raya')->is_active->toBeFalse();
});

it('validates branch input', function () {
    Branch::factory()->create(['code' => 'JKT']);

    $this->actingAs(userWithRole('super-admin'))
        ->post('/branches', ['code' => 'jkt', 'name' => ''])
        ->assertSessionHasErrors(['code', 'name']);
});

it('forbids users without master permission', function () {
    $this->actingAs(userWithRole('staff-gudang'))->get('/branches')->assertForbidden();
    $this->actingAs(userWithRole('admin-gudang'))->post('/branches', ['code' => 'X', 'name' => 'X'])->assertForbidden();
});

it('scopes branches to the user access', function () {
    $jkt = Branch::factory()->create(['name' => 'Jakarta Pusat']);
    $sby = Branch::factory()->create(['name' => 'Surabaya Timur']);
    $manager = userWithRole('manager-cabang', $jkt);

    $this->actingAs($manager)->get('/branches')
        ->assertSee('Jakarta Pusat')
        ->assertDontSee('Surabaya Timur');
    $this->get("/branches?edit={$sby->id}")->assertNotFound();
    $this->put("/branches/{$sby->id}", ['code' => $sby->code, 'name' => 'Hacked'])->assertNotFound();
    expect($sby->fresh()->name)->toBe('Surabaya Timur');
});
