<?php

namespace Database\Seeders;

use App\Enums\PermissionModule;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Semua permission ("{modul}.{aksi}") + hak akses default per role. Super admin lolos semua via Gate::before. */
class RolePermissionSeeder extends Seeder
{
    private const CRU = ['view', 'create', 'update'];

    /** role => [modul => aksi] */
    public const DEFAULTS = [
        'super-admin' => [],
        'manager-cabang' => [
            'master' => ['view', 'create', 'update', 'export'],
            'produk' => ['view', 'create', 'update', 'export'],
            'stok' => ['view', 'create', 'update', 'approve', 'export'],
            'transfer' => ['view', 'create', 'update', 'delete', 'approve', 'export'],
            'opname' => ['view', 'create', 'update', 'delete', 'approve', 'export'],
            'purchase-order' => ['view', 'create', 'update', 'delete', 'approve', 'export'],
            'sales-order' => ['view', 'create', 'update', 'delete', 'approve', 'export'],
            'approval' => ['view', 'approve'],
            'laporan' => ['view', 'export'],
        ],
        'admin-gudang' => [
            'master' => ['view'],
            'produk' => ['view'],
            'stok' => [...self::CRU, 'export'],
            'transfer' => self::CRU,
            'opname' => self::CRU,
            // Terima barang PO & kirim SO = stok.create; dokumennya cukup dilihat.
            'purchase-order' => ['view'],
            'sales-order' => ['view'],
            'laporan' => ['view'],
        ],
        'purchasing' => [
            'master' => self::CRU,
            'produk' => self::CRU,
            'purchase-order' => [...self::CRU, 'export'],
            'laporan' => ['view'],
        ],
        'sales' => [
            'master' => self::CRU,
            'produk' => ['view'],
            'sales-order' => [...self::CRU, 'export'],
            'laporan' => ['view'],
        ],
        'staff-gudang' => [
            'produk' => ['view'],
            'stok' => ['view', 'create'],
            'transfer' => ['view', 'create'],
            'opname' => ['view', 'create'],
            'purchase-order' => ['view'],
            'sales-order' => ['view'],
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionModule::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::DEFAULTS as $role => $modules) {
            $permissions = [];
            foreach ($modules as $module => $actions) {
                foreach ($actions as $action) {
                    $permissions[] = "{$module}.{$action}";
                }
            }
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }
    }
}
