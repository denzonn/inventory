<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    })
    ->in('Feature');

/** User aktif dengan role tertentu, opsional di-assign ke cabang. */
function userWithRole(string $role, Branch|array|null $branches = null): User
{
    $user = User::factory()->create();
    $user->assignRole($role);
    if ($branches) {
        $user->branches()->sync(collect(is_array($branches) ? $branches : [$branches])->pluck('id'));
    }

    return $user;
}
