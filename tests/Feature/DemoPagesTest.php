<?php

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;

it('renders every master page with the demo data', function (string $email) {
    $this->seed(DatabaseSeeder::class);
    $user = User::firstWhere('email', $email);
    $this->actingAs($user);

    $pages = ['/dashboard' => 'Dashboard'];
    if ($user->can('master.view')) {
        $pages += [
            '/branches' => 'Jakarta Pusat',
            '/warehouses' => 'Gudang',
            '/warehouses?tab=lokasi&warehouse='.Warehouse::accessible($user)->value('id') => 'Lokasi',
            '/categories' => 'Kategori',
            '/categories?tab=satuan' => 'PCS',
            '/suppliers' => 'Supplier',
            '/suppliers/'.Supplier::value('id') => 'Riwayat PO',
            '/customers' => 'Customer',
        ];
    }
    if ($user->can('produk.view')) {
        $pages['/products'] = Product::orderBy('sku')->value('sku');
    }
    if ($user->can('produk.update')) {
        $pages['/products/'.Product::value('id').'/edit'] = 'Simpan';
    }
    if ($user->can('pengaturan.view')) {
        $pages['/users'] = 'Pengguna';
        $pages['/users?tab=role'] = 'Master Data';
    }

    foreach ($pages as $url => $text) {
        $this->get($url)->assertOk()->assertSee($text);
    }
})->with(['super-admin@inventra.test', 'manager-cabang@inventra.test', 'staff-gudang@inventra.test']);
