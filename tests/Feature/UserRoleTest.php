<?php

use App\Models\Branch;
use App\Models\User;
use App\Models\Warehouse;
use Spatie\Permission\Models\Role;

it('renders users and role matrix tabs', function () {
    User::factory()->create(['name' => 'Budi Santoso'])->assignRole('sales');
    $this->actingAs(userWithRole('super-admin'));

    $this->get('/users')->assertOk()->assertSee('Budi Santoso');
    $role = Role::findByName('sales');
    $this->get("/users?tab=role&role={$role->id}")->assertOk()->assertSee('Purchase Order')->assertSee('Sales Order');
});

it('creates and updates a user with roles and branch access', function () {
    $branch = Branch::factory()->create();
    $warehouse = Warehouse::factory()->for($branch)->create();
    $this->actingAs(userWithRole('super-admin'));

    $this->post('/users', [
        'name' => 'Sari', 'email' => 'sari@inventra.test', 'password' => 'rahasia123',
        'roles' => ['admin-gudang'], 'branch_ids' => [$branch->id], 'warehouse_ids' => [$warehouse->id], 'is_active' => 1,
    ])->assertRedirect('/users');

    $user = User::firstWhere('email', 'sari@inventra.test');
    expect($user->hasRole('admin-gudang'))->toBeTrue()
        ->and($user->accessibleBranchIds())->toBe([$branch->id])
        ->and($user->accessibleWarehouseIds())->toBe([$warehouse->id]);

    $this->put("/users/{$user->id}", [
        'name' => 'Sari W', 'email' => 'sari@inventra.test', 'roles' => ['sales'], 'branch_ids' => [], 'is_active' => 0,
    ])->assertRedirect('/users');
    $user->refresh();
    expect($user->name)->toBe('Sari W')->and($user->is_active)->toBeFalse()->and($user->hasRole('sales'))->toBeTrue();
});

it('validates users and protects super admin', function () {
    $branch = Branch::factory()->create();
    $other = Warehouse::factory()->create();
    $manager = userWithRole('manager-cabang', $branch);
    $manager->givePermissionTo('pengaturan.view', 'pengaturan.create', 'pengaturan.update');

    $this->actingAs($manager)->post('/users', [
        'name' => '', 'email' => 'x', 'password' => '1', 'roles' => ['super-admin'],
        'branch_ids' => [$branch->id], 'warehouse_ids' => [$other->id], 'is_active' => 1,
    ])->assertSessionHasErrors(['name', 'email', 'password', 'roles.0', 'warehouse_ids']);

    $super = userWithRole('super-admin');
    $this->put("/users/{$super->id}", ['name' => 'X', 'email' => $super->email, 'roles' => ['sales'], 'is_active' => 1])->assertForbidden();
});

it('updates the role permission matrix', function () {
    $role = Role::findByName('sales');
    $this->actingAs(userWithRole('super-admin'));

    $this->put("/users/roles/{$role->id}", ['permissions' => ['produk.view', 'laporan.export']])->assertRedirect();
    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['laporan.export', 'produk.view']);

    $super = Role::findByName('super-admin');
    $this->put("/users/roles/{$super->id}", ['permissions' => []])->assertForbidden();
    $this->put("/users/roles/{$role->id}", ['permissions' => ['bogus.do']])->assertSessionHasErrors('permissions.0');
});

it('restricts user management to pengaturan permission', function () {
    $this->actingAs(userWithRole('sales'))->get('/users')->assertForbidden();
});
