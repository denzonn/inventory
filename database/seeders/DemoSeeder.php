<?php

namespace Database\Seeders;

use App\Enums\ApprovalDocumentType;
use App\Enums\BarcodeType;
use App\Enums\StockDirection;
use App\Models\Approval;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use App\Services\DeliveryService;
use App\Services\GoodsReceiptService;
use App\Services\ProductService;
use App\Services\PurchaseOrderService;
use App\Services\SalesOrderService;
use App\Services\StockAdjustmentService;
use App\Services\StockOpnameService;
use App\Services\TransferService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Data demo: cabang, gudang + rak, kategori, satuan, ~30 produk, supplier, customer, akses user demo, stok awal & mutasi. */
class DemoSeeder extends Seeder
{
    /** Dokumen yang dibuat di satu tahap dan diajukan/ditolak di tahap approval demo. */
    private ?Model $quarantine = null;

    private ?Model $rejectedPo = null;

    public function run(ProductService $products): void
    {
        $branches = [];
        foreach ([
            ['JKT', 'Jakarta Pusat', 'Jakarta', '021-5550192', 'Jl. KH. Mas Mansyur No. 45, Tanah Abang, Jakarta Pusat', [
                ['GDG-JKT-01', 'Gudang Utama Tanah Abang', 'Jl. KH. Mas Mansyur No. 45, Tanah Abang', false, true],
                ['GDG-JKT-02', 'Gudang Transit Kemayoran', 'Jl. Benyamin Sueb Blok B-12, Kemayoran', true, true],
                ['GDG-JKT-03', 'Gudang Retur & Karantina', 'Jl. Industri Raya Kav. 8, Gunung Sahari', false, false],
            ]],
            ['BDG', 'Bandung', 'Bandung', '022-4231100', 'Jl. Soekarno-Hatta No. 590, Bandung', [
                ['GDG-BDG-01', 'Gudang Utama Bandung', 'Jl. Soekarno-Hatta No. 590', false, true],
                ['GDG-BDG-02', 'Gudang Cimahi', 'Jl. Raya Cibabat No. 12, Cimahi', false, false],
            ]],
            ['SBY', 'Surabaya', 'Surabaya', '031-7489200', 'Jl. Rungkut Industri III No. 7, Surabaya', [
                ['GDG-SBY-01', 'Gudang Utama Rungkut', 'Jl. Rungkut Industri III No. 7', false, true],
                ['GDG-SBY-02', 'Gudang Margomulyo', 'Jl. Margomulyo Permai Blok F-3', false, true],
            ]],
        ] as [$code, $name, $city, $phone, $address, $warehouses]) {
            $branch = Branch::updateOrCreate(['code' => $code], compact('name', 'city', 'phone', 'address'));
            $branches[$code] = $branch;

            foreach ($warehouses as [$whCode, $whName, $whAddress, $negative, $useLocations]) {
                $warehouse = Warehouse::updateOrCreate(['code' => $whCode], [
                    'branch_id' => $branch->id, 'name' => $whName, 'address' => $whAddress,
                    'allow_negative_stock' => $negative, 'use_locations' => $useLocations,
                ]);
                if ($useLocations) {
                    foreach ([['A-01-01', 'Rak Utama — Zona A1 (Fast Moving)'], ['A-01-02', 'Rak Sekunder — Zona A1'], ['B-01-01', 'Rak Pallet Berat — Zona B1'], ['C-01-01', 'Rak Cold Storage — Zona C1']] as [$locCode, $locName]) {
                        $warehouse->locations()->updateOrCreate(['code' => $locCode], ['name' => $locName]);
                    }
                }
            }
        }

        // Akses user demo: super-admin = semua (tanpa pivot); lainnya cabang JKT, manager juga BDG.
        $jkt = $branches['JKT'];
        foreach (User::whereIn('email', array_map(fn ($r) => "$r@inventra.test", array_keys(DatabaseSeeder::ROLES)))->get() as $user) {
            if ($user->hasRole('super-admin')) {
                continue;
            }
            $user->branches()->sync($user->hasRole('manager-cabang') ? [$jkt->id, $branches['BDG']->id] : [$jkt->id]);
            if ($user->hasRole('staff-gudang')) {
                $user->warehouses()->sync([Warehouse::firstWhere('code', 'GDG-JKT-01')->id]);
            }
        }
        $jkt->update(['manager_id' => User::firstWhere('email', 'manager-cabang@inventra.test')?->id]);
        Warehouse::where('code', 'GDG-JKT-01')->update(['manager_id' => User::firstWhere('email', 'admin-gudang@inventra.test')?->id]);

        $units = collect([
            'PCS' => 'Pieces (Satuan Eceran)', 'BOX' => 'Box / Kotak', 'KARTON' => 'Karton', 'PACK' => 'Pack',
            'ROLL' => 'Roll', 'BOTOL' => 'Botol', 'KG' => 'Kilogram', 'UNIT' => 'Unit', 'RIM' => 'Rim',
        ])->map(fn ($name, $code) => Unit::updateOrCreate(['code' => $code], ['name' => $name]));

        $cat = fn (string $name, ?Category $parent = null, ?string $desc = null) => Category::firstOrCreate(['name' => $name, 'parent_id' => $parent?->id], ['description' => $desc]);
        $makanan = $cat('Makanan', null, 'Kategori induk untuk seluruh produk makanan kemasan, bahan pangan, dan camilan.');
        $snack = $cat('Snack', $makanan, 'Aneka makanan ringan siap santap untuk distribusi ritel dan grosir.');
        $categories = [
            'keripik' => $cat('Keripik', $snack, 'Produk keripik singkong, kentang, dan tempe kemasan.'),
            'biskuit' => $cat('Biskuit & Wafer', $snack, 'Biskuit kaleng, wafer stik, dan kue kering kemasan ritel.'),
            'minuman' => $cat('Minuman', $makanan, 'Minuman botol, teh celup, kopi kemasan, dan air mineral.'),
            'atk' => $cat('ATK & Kertas', null, 'Perlengkapan alat tulis kantor, kertas struk thermal, dan label barcode.'),
            'elektronik' => $cat('Elektronik & Perangkat', null, 'Perangkat keras POS, pemindai barcode, dan printer label termal.'),
            'kemasan' => $cat('Kemasan & Logistik', null, 'Kardus packing, lakban, bubble wrap, dan palet penyimpanan.'),
            'farmasi' => $cat('Farmasi & Medis', null, 'Alat kesehatan habis pakai dan bahan farmasi.'),
        ];

        $suppliers = collect([
            ['SUP-001', 'PT Sumber Makmur Jaya', 'Hendra Wijaya', '021-5432-8810', 'hendra@sumbermakmur.co.id', 'Jl. Daan Mogot Km. 11 No. 48, Cengkareng, Jakarta Barat', '01.345.678.9-042.000', 30],
            ['SUP-002', 'CV Karya Sentosa', 'Lina Marlina', '021-5591-2201', 'lina@karyasentosa.co.id', 'Jl. Gatot Subroto No. 21, Tangerang', null, 14],
            ['SUP-003', 'PT Mitra Logistik Nusantara', 'Agus Salim', '031-8471-0092', 'agus@mitralogistik.co.id', 'Jl. Kenjeran No. 101, Surabaya', '02.111.222.3-611.000', 30],
            ['SUP-004', 'PT Anugerah Kertas Mandiri', 'Dewi Kartika', '022-7301-5544', 'dewi@anugerahkertas.co.id', 'Jl. Moh. Toha No. 77, Bandung', '03.987.654.3-421.000', 45],
            ['SUP-005', 'UD Sentosa Abadi', 'Bambang Sutrisno', '024-3550-1180', null, 'Jl. Kaligawe No. 5, Semarang', null, 0],
            ['SUP-006', 'PT Medika Farma Utama', 'dr. Rani Puspita', '021-2960-3300', 'rani@medikafarma.co.id', 'Jl. Pulo Gadung No. 9, Jakarta Timur', '01.222.333.4-005.000', 30],
        ])->map(fn ($s) => Supplier::updateOrCreate(['code' => $s[0]], [
            'name' => $s[1], 'contact_person' => $s[2], 'phone' => $s[3], 'email' => $s[4], 'address' => $s[5], 'tax_number' => $s[6], 'payment_term_days' => $s[7],
        ]))->values();

        foreach ([
            ['CUST-001', 'PT Retail Nusantara Tbk', 'Rina Hartono', '021-5790-1122', 'Jakarta'],
            ['CUST-002', 'Toko Sinar Jaya', 'Budi Hartanto', '022-4210-8890', 'Bandung'],
            ['CUST-003', 'CV Maju Bersama', 'Sri Wahyuni', '031-5320-7781', 'Surabaya'],
            ['CUST-004', 'Apotek Sehat Selalu', 'apt. Yudi Pratama', '021-8890-1234', 'Jakarta'],
            ['CUST-005', 'Minimarket Berkah', 'Siti Aminah', '024-7601-2233', 'Semarang'],
            ['CUST-006', 'PT Distribusi Medan Raya', 'Togar Simanjuntak', '061-4556-7788', 'Medan'],
        ] as [$code, $name, $contact, $phone, $city]) {
            Customer::updateOrCreate(['code' => $code], ['name' => $name, 'contact_person' => $contact, 'phone' => $phone, 'city' => $city]);
        }

        // [nama, kategori, satuan dasar, batch, expired, min, harga pokok, harga jual, [satuan turunan => konversi]]
        $items = [
            ['Keripik Singkong Balado 200g', 'keripik', 'PCS', true, true, 50, 9500, 13000, ['KARTON' => 24]],
            ['Keripik Kentang Original 68g', 'keripik', 'PCS', true, true, 100, 7800, 10500, ['KARTON' => 48]],
            ['Keripik Tempe Pedas 150g', 'keripik', 'PCS', true, true, 40, 8200, 12000, ['KARTON' => 24]],
            ['Biskuit Kelapa Kaleng 650g', 'biskuit', 'PCS', true, true, 30, 32000, 41500, ['KARTON' => 12]],
            ['Wafer Stik Coklat 300g', 'biskuit', 'PCS', true, true, 60, 14500, 19000, ['KARTON' => 24]],
            ['Kue Kering Nastar 250g', 'biskuit', 'PCS', true, true, 20, 38000, 52000, ['KARTON' => 12]],
            ['Air Mineral 600ml', 'minuman', 'BOTOL', true, true, 240, 2100, 3500, ['KARTON' => 24]],
            ['Teh Celup Melati isi 25', 'minuman', 'BOX', true, true, 50, 6800, 9500, ['KARTON' => 48]],
            ['Kopi Bubuk Robusta 200g', 'minuman', 'PACK', true, true, 40, 18500, 26000, ['KARTON' => 20]],
            ['Minuman Isotonik 500ml', 'minuman', 'BOTOL', true, true, 120, 4800, 7000, ['KARTON' => 24]],
            ['Kertas Thermal Struk 80x80mm', 'atk', 'ROLL', false, false, 50, 14500, 19000, ['BOX' => 12, 'KARTON' => 48]],
            ['Kertas HVS A4 70gsm', 'atk', 'RIM', false, false, 30, 42000, 52000, ['KARTON' => 5]],
            ['Label Barcode 33x15mm', 'atk', 'ROLL', false, false, 40, 21000, 29000, ['BOX' => 10]],
            ['Pulpen Gel Hitam 0.5mm', 'atk', 'PCS', false, false, 100, 2500, 4000, ['BOX' => 12]],
            ['Spidol Permanen Hitam', 'atk', 'PCS', false, false, 50, 6500, 9000, ['BOX' => 12]],
            ['Scanner Barcode 2D Wireless', 'elektronik', 'UNIT', true, false, 5, 850000, 1150000, []],
            ['Printer Label Thermal 4 inch', 'elektronik', 'UNIT', true, false, 3, 2150000, 2750000, []],
            ['Printer Struk 58mm Bluetooth', 'elektronik', 'UNIT', true, false, 5, 480000, 650000, []],
            ['Baterai Alkaline AA', 'elektronik', 'PCS', false, true, 100, 4200, 6500, ['PACK' => 4, 'BOX' => 48]],
            ['Kabel USB Type-C 1m', 'elektronik', 'PCS', false, false, 30, 18000, 32000, ['BOX' => 20]],
            ['Karton Box 40x30x30 cm', 'kemasan', 'PCS', false, false, 100, 5200, 7500, ['PACK' => 25]],
            ['Lakban Bening 48mm', 'kemasan', 'ROLL', false, false, 60, 8500, 12000, ['KARTON' => 72]],
            ['Bubble Wrap 125cm x 50m', 'kemasan', 'ROLL', false, false, 10, 165000, 210000, []],
            ['Stretch Film 50cm', 'kemasan', 'ROLL', false, false, 20, 62000, 85000, ['KARTON' => 6]],
            ['Palet Plastik 120x100', 'kemasan', 'UNIT', false, false, 10, 450000, 600000, []],
            ['Sarung Tangan Nitril M', 'farmasi', 'BOX', true, true, 40, 68000, 89000, ['KARTON' => 10]],
            ['Masker Medis 3-Ply', 'farmasi', 'BOX', true, true, 50, 22000, 35000, ['KARTON' => 40]],
            ['Disinfektan Cair 5L', 'farmasi', 'BOTOL', true, true, 30, 95000, 135000, ['KARTON' => 4]],
            ['Alkohol 70% 1L', 'farmasi', 'BOTOL', true, true, 40, 28000, 39000, ['KARTON' => 12]],
            ['Kasa Steril 16x16', 'farmasi', 'BOX', true, true, 30, 15500, 23000, ['KARTON' => 50]],
        ];

        foreach ($items as $n => [$name, $catKey, $baseCode, $batch, $expiry, $min, $cost, $sell, $derived]) {
            if (Product::where('name', $name)->exists()) {
                continue;
            }
            $baseUnit = $units[$baseCode];
            $barcodes = [[
                'unit_id' => $baseUnit->id,
                'type' => BarcodeType::Ean13->value,
                'barcode' => $products->withEanCheckDigit('899'.str_pad((string) (1000000 + $n * 7919), 9, '0', STR_PAD_LEFT)),
            ]];
            if (isset($derived['KARTON'])) {
                $barcodes[] = ['unit_id' => $units['KARTON']->id, 'type' => BarcodeType::Code128->value, 'barcode' => 'INV-KRT-'.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT)];
            }
            $supplier = $suppliers[$n % $suppliers->count()];

            $products->save([
                'name' => $name,
                'category_id' => $categories[$catKey]->id,
                'base_unit_id' => $baseUnit->id,
                'track_batch' => $batch,
                'track_expiry' => $expiry,
                'min_stock' => $min,
                'max_stock' => $min * 10,
                'cost_price' => $cost,
                'sell_price' => $sell,
                'is_active' => $n !== 29,
                'units' => collect($derived)->map(fn ($conv, $code) => ['unit_id' => $units[$code]->id, 'conversion' => $conv])->values()->all(),
                'barcodes' => $barcodes,
                'suppliers' => [['supplier_id' => $supplier->id, 'last_price' => $cost]],
            ]);
        }

        $this->seedStock(app(StockAdjustmentService::class));
    }

    /**
     * Stok demo lewat dokumen Stok Masuk/Keluar (=> StockService): 2 batch per produk berbatch, sebagian
     * expired / expired <= 30 hari, sebagian produk di bawah stok minimum, plus 1 draft.
     */
    /** Riwayat stok/transfer/opname dibuat sebelum aturan approval ada => disetujui otomatis saat diajukan. */
    private function seedStock(StockAdjustmentService $documents): void
    {
        $approvals = app(ApprovalService::class);
        if (StockMovement::exists()) {
            return;
        }
        auth()->setUser(User::firstWhere('email', 'admin-gudang@inventra.test'));
        $products = Product::with('suppliers')->where('is_active', true)->orderBy('id')->get();
        $date = today()->subDays(40)->toDateString();

        foreach (['GDG-JKT-01', 'GDG-JKT-02', 'GDG-BDG-01', 'GDG-SBY-01'] as $w => $code) {
            $warehouse = Warehouse::with('locations')->firstWhere('code', $code);
            $locations = $warehouse->locations->pluck('id');
            $items = [];
            foreach ($products as $n => $product) {
                $total = ($n + $w) % 5 === 0 ? floor($product->min_stock / 2) : $product->min_stock * (2 + ($n % 3));
                $item = ['product_id' => $product->id, 'unit_id' => $product->base_unit_id, 'unit_cost' => $product->cost_price, 'location_id' => $locations[$n % 2] ?? null];
                if (! $product->tracksBatch()) {
                    $items[] = $item + ['qty' => $total];

                    continue;
                }
                $nearDays = match (true) {
                    $n % 7 === 3 => -10,          // sudah expired
                    $n % 4 === 0 => 5 + $n % 25,  // expired <= 30 hari
                    default => 120 + $n * 3,
                };
                foreach ([['A', $nearDays, ceil($total * 0.4)], ['B', 365 + $n * 5, $total - ceil($total * 0.4)]] as [$suffix, $days, $qty]) {
                    $items[] = $item + [
                        'qty' => $qty,
                        'batch_no' => $product->track_batch ? sprintf('BTH-%s-%02d%s', today()->subDays(40)->format('ym'), $n + 1, $suffix) : null,
                        'expired_at' => $product->track_expiry ? today()->addDays($days)->toDateString() : null,
                        'location_id' => $locations[$suffix === 'A' ? 0 : 1] ?? null,
                    ];
                }
            }
            $approvals->submit($documents->save(StockDirection::In, ['warehouse_id' => $warehouse->id, 'date' => $date, 'reason' => 'opening', 'notes' => 'Saldo awal implementasi sistem', 'items' => $items]));
        }

        $jkt = Warehouse::firstWhere('code', 'GDG-JKT-01')->id;
        $pick = fn (array $names) => $products->whereIn('name', $names)->values();
        $approvals->submit($documents->save(StockDirection::In, [
            'warehouse_id' => $jkt, 'date' => today()->subDays(6)->toDateString(), 'reason' => 'customer_return', 'notes' => 'Retur kondisi baik dari Toko Sinar Jaya',
            'items' => $pick(['Kertas HVS A4 70gsm', 'Lakban Bening 48mm'])->map(fn ($p) => ['product_id' => $p->id, 'unit_id' => $p->base_unit_id, 'qty' => 5, 'unit_cost' => $p->cost_price])->all(),
        ]));
        $approvals->submit($documents->save(StockDirection::Out, [
            'warehouse_id' => $jkt, 'date' => today()->subDays(3)->toDateString(), 'reason' => 'damaged', 'notes' => 'Kemasan rusak terkena rembesan air di Zona B',
            'items' => $pick(['Karton Box 40x30x30 cm', 'Wafer Stik Coklat 300g'])->map(fn ($p) => ['product_id' => $p->id, 'unit_id' => $p->base_unit_id, 'qty' => 4])->all(),
        ]));
        $internalUse = $documents->save(StockDirection::Out, [
            'warehouse_id' => $jkt, 'date' => today()->toDateString(), 'reason' => 'internal_use', 'notes' => 'Pemakaian operasional kantor',
            'items' => $pick(['Pulpen Gel Hitam 0.5mm'])->map(fn ($p) => ['product_id' => $p->id, 'unit_id' => $p->base_unit_id, 'qty' => 12])->all(),
        ]);

        // Asal supplier batch (Fase 4 mengisinya otomatis dari Penerimaan PO).
        Batch::with('product.suppliers')->whereNull('supplier_id')->get()
            ->each(fn (Batch $b) => $b->update(['supplier_id' => $b->product->suppliers->first()?->id]));

        $this->seedTransfersAndOpnames(app(TransferService::class), app(StockOpnameService::class));
        $this->seedApprovalRules();
        $this->seedOrders();
        $this->seedPendingApprovals($internalUse);
        auth()->forgetUser();
    }

    /** Transfer di berbagai status (termasuk selisih terima) + opname diposting & opname berjalan (freeze), semua lewat service. */
    private function seedTransfersAndOpnames(TransferService $transfers, StockOpnameService $opnames): void
    {
        $wh = Warehouse::pluck('id', 'code');
        $admin = User::firstWhere('email', 'admin-gudang@inventra.test');
        $super = User::firstWhere('email', 'super-admin@inventra.test');
        $item = function (string $name, int $qty) {
            $product = Product::firstWhere('name', $name);

            return ['product_id' => $product->id, 'unit_id' => $product->base_unit_id, 'qty' => $qty];
        };
        $approvals = app(ApprovalService::class);
        $make = fn (string $from, string $to, int $daysAgo, string $notes, array $items) => $transfers->save([
            'from_warehouse_id' => $wh[$from], 'to_warehouse_id' => $wh[$to], 'date' => today()->subDays($daysAgo)->toDateString(), 'notes' => $notes, 'items' => $items,
        ]);

        auth()->setUser($admin);
        $t = $make('GDG-JKT-01', 'GDG-JKT-02', 5, 'Pengisian stok gudang transit Kemayoran.', [$item('Air Mineral 600ml', 48), $item('Kertas HVS A4 70gsm', 10)]);
        $transfers->receive($transfers->send($approvals->submit($t)));

        $t = $transfers->send($approvals->submit($make('GDG-JKT-01', 'GDG-SBY-01', 3, 'Kirim via ekspedisi darat, estimasi 2 hari.', [
            $item('Masker Medis 3-Ply', 20), $item('Sarung Tangan Nitril M', 10), $item('Lakban Bening 48mm', 24),
        ])));
        auth()->setUser($super);
        $masker = $t->items()->whereHas('product', fn ($q) => $q->where('name', 'Masker Medis 3-Ply'))->first();
        $transfers->receive($t, [$masker->id => ['qty_received' => $masker->qty_sent - 2, 'notes' => '2 box penyok basah saat bongkar']]);

        auth()->setUser($admin);
        $transfers->send($approvals->submit($make('GDG-JKT-01', 'GDG-BDG-01', 1, 'Stok pengaman minggu ke-3 Desember via armada internal (B 9284 KXT).', [
            $item('Keripik Singkong Balado 200g', 12), $item('Teh Celup Melati isi 25', 20),
        ])));
        $this->quarantine = $make('GDG-JKT-01', 'GDG-JKT-03', 0, 'Pindahkan stok kemasan rusak ke gudang karantina.', [$item('Wafer Stik Coklat 300g', 6)]);
        $transfers->cancel($make('GDG-JKT-02', 'GDG-JKT-01', 2, 'Salah input gudang tujuan.', [$item('Pulpen Gel Hitam 0.5mm', 12)]));

        // Opname diposting: kategori Farmasi di Gudang Transit, dua selisih.
        $counters = [$admin->id, User::firstWhere('email', 'staff-gudang@inventra.test')?->id];
        $farmasi = Category::firstWhere('name', 'Farmasi & Medis')->id;
        $opname = $opnames->start($opnames->create(['warehouse_id' => $wh['GDG-JKT-02'], 'scope' => 'category', 'scope_ids' => [$farmasi], 'freeze' => true, 'counter_ids' => $counters, 'notes' => 'Audit berkala kategori Farmasi & Medis.']));
        $counts = $opname->items->mapWithKeys(fn ($i, $n) => [$i->id => ['qty' => $i->qty_system + match ($n) {
            0 => -3, 2 => 2, default => 0
        }, 'notes' => match ($n) {
            0 => '3 box rusak segel', 2 => 'Ditemukan di rak sebelah', default => null
        }]]);
        $opnames->count($opname, $counts->all(), $admin);
        $opnames->post($approvals->submit($opname));

        // Opname berjalan (freeze) di Gudang Rungkut: ~70% sudah dihitung, sebagian via mobile.
        $opname = $opnames->start($opnames->create(['warehouse_id' => $wh['GDG-SBY-01'], 'scope' => 'all', 'freeze' => true, 'counter_ids' => $counters, 'notes' => 'Audit akhir tahun seluruh produk.']));
        $items = $opname->items()->get();
        $counted = $items->take((int) ceil($items->count() * 0.7));
        $opnames->count($opname, $counted->mapWithKeys(fn ($i, $n) => [$i->id => ['qty' => $i->qty_system - ($n % 9 === 4 ? 1 : 0), 'notes' => $n % 9 === 4 ? 'Kemasan hilang' : null]])->all(), $admin, 'mobile');
    }

    /**
     * PO & SO di semua status lewat service (penerimaan bertahap, pengiriman sebagian, reservasi aktif).
     * Gudang JKT-01 & BDG-01 (SBY-01 sedang dibekukan opname). Diajukan pembuat, disetujui lewat ApprovalService.
     */
    private function seedOrders(): void
    {
        $orders = app(PurchaseOrderService::class);
        $approvals = app(ApprovalService::class);
        $receipts = app(GoodsReceiptService::class);
        $sales = app(SalesOrderService::class);
        $deliveries = app(DeliveryService::class);
        $wh = Warehouse::pluck('id', 'code');
        $user = fn (string $role) => auth()->setUser(User::firstWhere('email', "$role@inventra.test"));
        $line = function (string $name, float $qty, string $price, ?string $unit = null, float $discount = 0) {
            $product = Product::with('units.unit')->firstWhere('name', $name);
            $derived = $unit ? $product->units->first(fn ($u) => $u->unit->code === $unit) : null;

            return ['product_id' => $product->id, 'unit_id' => $derived?->unit_id ?? $product->base_unit_id, 'qty' => $qty,
                'price' => bcmul($product->{$price}, (string) ($derived?->conversion ?? 1), 2), 'discount_percent' => $discount];
        };
        $po = fn (string $supplier, string $warehouse, int $daysAgo, array $items, ?string $notes = null) => $orders->save([
            'warehouse_id' => $wh[$warehouse], 'supplier_id' => Supplier::firstWhere('code', $supplier)->id, 'order_date' => today()->subDays($daysAgo)->toDateString(),
            'expected_date' => today()->subDays($daysAgo - 5)->toDateString(), 'notes' => $notes, 'tax_enabled' => true, 'items' => $items,
        ]);
        // Terima qty per baris (indeks item PO) dengan batch/expired sesuai pelacakan produk.
        $receive = function (PurchaseOrder $order, array $qtys, int $daysAgo, string $sj) use ($receipts) {
            $lines = [];
            foreach ($order->items()->with('product')->get()->values() as $n => $item) {
                if (! ($qtys[$n] ?? 0)) {
                    continue;
                }
                $lines[] = ['purchase_order_item_id' => $item->id, 'qty' => $qtys[$n], 'location_code' => 'A-01-02',
                    'batch_no' => $item->product->track_batch ? sprintf('PO%d-%02d-%s', $order->id, $n + 1, today()->subDays($daysAgo)->format('ymd')) : null,
                    'expired_at' => $item->product->track_expiry ? today()->addDays(300 + $n * 30)->toDateString() : null];
            }

            return $receipts->receive($order, ['received_at' => today()->subDays($daysAgo)->toDateString(), 'supplier_delivery_no' => $sj, 'lines' => $lines]);
        };

        $user('purchasing');
        $closed = $po('SUP-001', 'GDG-JKT-01', 14, [$line('Keripik Singkong Balado 200g', 10, 'cost_price', 'KARTON'), $line('Biskuit Kelapa Kaleng 650g', 5, 'cost_price', 'KARTON', 2)], 'Restock snack akhir tahun');
        $received = $po('SUP-002', 'GDG-JKT-01', 12, [$line('Kertas HVS A4 70gsm', 20, 'cost_price', 'KARTON'), $line('Lakban Bening 48mm', 1, 'cost_price', 'KARTON')]);
        $partial = $po('SUP-006', 'GDG-JKT-01', 9, [$line('Masker Medis 3-Ply', 400, 'cost_price', null, 5), $line('Alkohol 70% 1L', 150, 'cost_price'), $line('Sarung Tangan Nitril M', 60, 'cost_price', null, 2)], 'Sertakan COA batch terbaru');
        $sent = $po('SUP-003', 'GDG-JKT-01', 4, [$line('Air Mineral 600ml', 20, 'cost_price', 'KARTON'), $line('Minuman Isotonik 500ml', 10, 'cost_price', 'KARTON')]);
        $approved = $po('SUP-004', 'GDG-BDG-01', 3, [$line('Label Barcode 33x15mm', 10, 'cost_price', 'BOX'), $line('Kertas Thermal Struk 80x80mm', 4, 'cost_price', 'KARTON')]);
        $pending = $po('SUP-005', 'GDG-JKT-01', 2, [$line('Palet Plastik 120x100', 20, 'cost_price'), $line('Stretch Film 50cm', 6, 'cost_price', 'KARTON')]);
        $this->rejectedPo = $po('SUP-002', 'GDG-JKT-01', 0, [$line('Pulpen Gel Hitam 0.5mm', 10, 'cost_price', 'BOX'), $line('Spidol Permanen Hitam', 5, 'cost_price', 'BOX')], 'Kebutuhan ATK Januari');
        $cancelled = $po('SUP-003', 'GDG-BDG-01', 8, [$line('Bubble Wrap 125cm x 50m', 5, 'cost_price')], 'Salah supplier');

        foreach ([$closed, $received, $partial, $sent, $approved, $cancelled, $pending] as $order) {
            $approvals->submit($order);
        }
        foreach ([$closed, $received, $partial, $sent, $approved, $cancelled] as $order) {
            $this->approveLevels($order);
        }
        $this->approveLevels($pending, 1); // > 10 jt: level 1 (Manager Cabang) selesai, menunggu Super Admin
        $user('manager-cabang');
        $orders->cancel($cancelled);
        $user('purchasing');
        foreach ([$closed, $received, $partial, $sent] as $order) {
            $orders->send($order); // MAIL_MAILER=log
        }

        $user('admin-gudang');
        $receive($closed, [6, 5], 11, 'SJ-SMJ/2026/1101');
        $receive($closed, [4], 10, 'SJ-SMJ/2026/1107');
        $receive($received, [20, 1], 9, 'SJ-KS/2026/0442');
        $receive($partial, [260, 150], 6, 'SJ-MFU/2026/8841');
        $user('manager-cabang');
        $orders->close($closed->refresh());

        // SO: sales membuat, manager menyetujui (reservasi), gudang picking & kirim.
        $user('sales');
        $so = fn (string $customer, int $daysAgo, array $items, ?string $notes = null) => $sales->save([
            'warehouse_id' => $wh['GDG-JKT-01'], 'customer_id' => Customer::firstWhere('code', $customer)->id, 'order_date' => today()->subDays($daysAgo)->toDateString(),
            'ship_date' => today()->subDays($daysAgo - 2)->toDateString(), 'ship_address' => Customer::firstWhere('code', $customer)->city, 'notes' => $notes, 'tax_enabled' => true, 'items' => $items,
        ]);
        $soClosed = $so('CUST-001', 13, [$line('Air Mineral 600ml', 4, 'sell_price', 'KARTON'), $line('Teh Celup Melati isi 25', 20, 'sell_price')]);
        $soDelivered = $so('CUST-004', 10, [$line('Alkohol 70% 1L', 12, 'sell_price'), $line('Kertas HVS A4 70gsm', 10, 'sell_price')]);
        $soPartial = $so('CUST-002', 7, [$line('Minuman Isotonik 500ml', 48, 'sell_price', null, 5), $line('Kopi Bubuk Robusta 200g', 30, 'sell_price'), $line('Lakban Bening 48mm', 24, 'sell_price')], 'Prioritaskan pengiriman sebelum akhir pekan');
        $soPicking = $so('CUST-003', 4, [$line('Pulpen Gel Hitam 0.5mm', 5, 'sell_price', 'BOX'), $line('Air Mineral 600ml', 2, 'sell_price', 'KARTON')]);
        $soApproved = $so('CUST-005', 2, [$line('Teh Celup Melati isi 25', 15, 'sell_price'), $line('Minuman Isotonik 500ml', 24, 'sell_price')]);
        $soPending = $so('CUST-001', 1, [$line('Kertas HVS A4 70gsm', 15, 'sell_price')]);
        $so('CUST-006', 0, [$line('Lakban Bening 48mm', 12, 'sell_price', null, 3)], 'Menunggu konfirmasi harga');
        $soCancelled = $so('CUST-002', 6, [$line('Kopi Bubuk Robusta 200g', 10, 'sell_price')]);

        foreach ([$soClosed, $soDelivered, $soPartial, $soPicking, $soApproved, $soCancelled, $soPending] as $order) {
            $approvals->submit($order);
        }
        foreach ([$soClosed, $soDelivered, $soPartial, $soPicking, $soApproved, $soCancelled] as $order) {
            $this->approveLevels($order);
        }
        $user('manager-cabang');
        $sales->cancel($soCancelled);

        $user('admin-gudang');
        foreach ([$soClosed, $soDelivered, $soPartial, $soPicking] as $order) {
            $sales->startPicking($order);
        }
        $ship = fn (SalesOrder $order, array $qtys, int $daysAgo) => $deliveries->deliver($order, ['delivered_at' => today()->subDays($daysAgo)->toDateString(),
            'lines' => $order->items()->get()->values()->map(fn ($item, $n) => ['sales_order_item_id' => $item->id, 'qty' => $qtys[$n] ?? 0])->all()]);
        $ship($soClosed, [4, 20], 11);
        $ship($soDelivered, [6, 10], 8);
        $ship($soDelivered, [6], 7);
        $ship($soPartial, [24, 30], 5);
        $user('manager-cabang');
        $sales->close($soClosed);
    }

    /**
     * Aturan default: PO <= 10 jt -> Manager Cabang; PO > 10 jt -> Manager Cabang lalu Super Admin;
     * SO, Transfer, Opname, Stok Masuk/Keluar -> Manager Cabang. Plus satu contoh aturan nonaktif dengan approver user.
     */
    private function seedApprovalRules(): void
    {
        $approvals = app(ApprovalService::class);
        $manager = 'role:'.Role::findByName('manager-cabang')->id;
        $super = 'role:'.Role::findByName('super-admin')->id;
        auth()->setUser(User::firstWhere('email', 'super-admin@inventra.test'));
        foreach ([
            [ApprovalDocumentType::PurchaseOrder, 0, 10000000, [$manager]],
            [ApprovalDocumentType::PurchaseOrder, 10000000, null, [$manager, $super]],
            [ApprovalDocumentType::SalesOrder, 0, null, [$manager]],
            [ApprovalDocumentType::Transfer, 0, null, [$manager]],
            [ApprovalDocumentType::StockOpname, 0, null, [$manager]],
            [ApprovalDocumentType::StockIn, 0, null, [$manager]],
            [ApprovalDocumentType::StockOut, 0, null, [$manager]],
        ] as [$type, $min, $max, $steps]) {
            $approvals->saveRule(['document_type' => $type->value, 'min_amount' => $min, 'max_amount' => $max, 'steps' => $steps]);
        }
        $approvals->saveRule(['document_type' => 'stock_out', 'branch_id' => Branch::firstWhere('code', 'BDG')->id, 'min_amount' => 0, 'max_amount' => 5000000,
            'is_active' => false, 'steps' => ['user:'.User::firstWhere('email', 'admin-gudang@inventra.test')->id]]);
    }

    /** Dokumen menunggu approval & yang ditolak (kembali draft) untuk inbox Approval. */
    private function seedPendingApprovals(Model $internalUse): void
    {
        $approvals = app(ApprovalService::class);
        $admin = User::firstWhere('email', 'admin-gudang@inventra.test');

        auth()->setUser($admin);
        $approvals->submit($internalUse);
        $approvals->submit($this->quarantine);
        $return = app(StockAdjustmentService::class)->save(StockDirection::In, [
            'warehouse_id' => Warehouse::firstWhere('code', 'GDG-JKT-01')->id, 'date' => today()->toDateString(), 'reason' => 'customer_return', 'notes' => 'Retur Toko Makmur tanpa nota',
            'items' => Product::where('name', 'Teh Celup Melati isi 25')->get()->map(fn ($p) => ['product_id' => $p->id, 'unit_id' => $p->base_unit_id, 'qty' => 10, 'unit_cost' => $p->cost_price])->all(),
        ]);
        $approvals->submit($return);
        $this->decide($return, 'Lampirkan nota retur dari customer sebelum diajukan ulang.');

        auth()->setUser(User::firstWhere('email', 'purchasing@inventra.test'));
        $approvals->submit($this->rejectedPo);
        $this->decide($this->rejectedPo, 'Harga spidol di atas harga kontrak, minta penawaran ulang.');
    }

    /** Setujui level pending berurutan sebagai user demo pemegang role step (maks. $levels level). */
    private function approveLevels(Model $doc, int $levels = 99): void
    {
        $current = auth()->user();
        while ($levels-- > 0 && $approval = Approval::for($doc)->where('status', 'pending')->with('role')->first()) {
            auth()->setUser($approval->user_id ? User::find($approval->user_id) : User::firstWhere('email', "{$approval->role->name}@inventra.test"));
            app(ApprovalService::class)->approve($approval, $approval->level > 1 ? 'Disetujui sesuai anggaran.' : null);
        }
        auth()->setUser($current);
        $doc->refresh();
    }

    /** Tolak level pending sebagai user demo pemegang role step. */
    private function decide(Model $doc, string $reason): void
    {
        $current = auth()->user();
        $approval = Approval::for($doc)->where('status', 'pending')->with('role')->firstOrFail();
        auth()->setUser(User::firstWhere('email', "{$approval->role->name}@inventra.test"));
        app(ApprovalService::class)->reject($approval, $reason);
        auth()->setUser($current);
    }
}
