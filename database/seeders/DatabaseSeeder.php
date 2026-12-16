<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Role default (lihat docs/features.md). Permission default per role: RolePermissionSeeder. */
    public const ROLES = [
        'super-admin' => 'Super Admin',
        'manager-cabang' => 'Manager Cabang',
        'admin-gudang' => 'Admin Gudang',
        'purchasing' => 'Purchasing',
        'sales' => 'Sales',
        'staff-gudang' => 'Staff Gudang',
    ];

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        foreach (self::ROLES as $role => $label) {
            // Satu user demo per role: {role}@inventra.test / password
            User::firstOrCreate(
                ['email' => "{$role}@inventra.test"],
                ['name' => $label, 'password' => 'password'],
            )->syncRoles([$role]);
        }

        $this->call(DemoSeeder::class);
    }
}
