<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /** Role default (lihat docs/features.md). Permission per modul ditambahkan seiring fitur dibuat. */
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
        foreach (self::ROLES as $role => $label) {
            Role::findOrCreate($role, 'web');

            // Satu user demo per role: {role}@inventra.test / password
            User::firstOrCreate(
                ['email' => "{$role}@inventra.test"],
                ['name' => $label, 'password' => 'password'],
            )->syncRoles([$role]);
        }
    }
}
