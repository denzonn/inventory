<?php

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;

it('renders every master and stock page with the demo data', function (string $email) {
    $this->seed(DatabaseSeeder::class);
    $user = User::firstWhere('email', $email);
    $this->actingAs($user);

    $pages = ['/dashboard' => 'Mutasi Stok Masuk vs Keluar'];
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
    if ($user->can('stok.view')) {
        $in = StockAdjustment::accessible($user)->where('direction', 'in')->first();
        $pages += [
            '/stocks' => 'Total Nilai',
            '/stock-cards' => 'Saldo Awal',
            '/stock-ins' => $in->number,
            '/stock-ins/'.$in->id => 'Stok Awal',
            '/stock-outs' => 'Stok Keluar',
            '/stock-outs/'.StockAdjustment::accessible($user)->where('direction', 'out')->value('id') => 'Stok Keluar',
        ];
    }
    if ($user->can('stok.view')) {
        $pages['/expiry'] = 'Sudah Expired';
    }
    if ($user->can('produk.view')) {
        $pages['/labels?products[]='.Product::value('id')] = 'Pratinjau Lembar Cetak';
        $pages['/labels?type=qr-batch&batches[]='.Batch::value('id')] = 'QR Batch';
    }
    if ($user->can('transfer.view')) {
        $transfer = Transfer::accessible($user)->latest('id')->first();
        $pages['/transfers'] = 'Transfer Gudang';
        $pages['/transfers/'.$transfer->id] = $transfer->number;
    }
    if ($user->can('opname.view')) {
        $pages['/stock-opnames'] = 'Stock Opname';
        if ($opname = StockOpname::accessible($user)->first()) {
            $pages['/stock-opnames/'.$opname->id] = $opname->number;
        }
    }
    if ($user->can('pengaturan.view')) {
        $pages['/users'] = 'Pengguna';
        $pages['/users?tab=role'] = 'Master Data';
        $pages['/audit-logs'] = 'Rekam jejak aktivitas';
        $pages['/settings'] = 'Metode Pengeluaran Default';
    }
    if ($user->can('laporan.view')) {
        $pages['/reports'] = 'Laporan Favorit';
        foreach (array_keys(array_filter(ReportService::CATALOG, fn ($r) => ! isset($r['route']))) as $slug) {
            $pages['/reports/'.$slug] = ReportService::CATALOG[$slug]['title'];
        }
    }

    foreach ($pages as $url => $text) {
        $this->get($url)->assertOk()->assertSee($text);
    }
})->with(['super-admin@inventra.test', 'manager-cabang@inventra.test', 'staff-gudang@inventra.test']);

it('seeds demo stock through the ledger with expiring, expired and low-stock data', function () {
    $this->seed(DatabaseSeeder::class);

    expect(StockMovement::count())->toBeGreaterThan(50)
        ->and(Batch::whereDate('expired_at', '<', today())->exists())->toBeTrue()
        ->and(Batch::whereBetween('expired_at', [today(), today()->addDays(30)])->exists())->toBeTrue()
        ->and(StockAdjustment::where('status', 'draft')->exists())->toBeTrue();

    // Saldo = jumlah ledger untuk setiap baris saldo.
    $ledger = StockMovement::selectRaw('warehouse_id, product_id, sum(qty) as total')->groupBy('warehouse_id', 'product_id')->get();
    foreach ($ledger as $row) {
        expect((float) StockBalance::where('warehouse_id', $row->warehouse_id)->where('product_id', $row->product_id)->sum('qty_on_hand'))->toBe((float) $row->total);
    }
    $low = StockBalance::join('products', 'products.id', '=', 'product_id')->groupBy('warehouse_id', 'product_id', 'products.min_stock')
        ->havingRaw('sum(qty_on_hand) < products.min_stock')->select('warehouse_id', 'product_id')->get();
    expect($low)->not->toBeEmpty();
});
