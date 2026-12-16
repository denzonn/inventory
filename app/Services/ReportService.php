<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\OpnameStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\TransferStatus;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Transfer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan (inventra_laporan*.html). Setiap laporan = method yang mengembalikan
 * ['columns' => spesifikasi kolom, 'rows' => Collection<array>, 'totals' => array|null, ...] untuk tabel generik
 * (layar, Excel, PDF). Semua query agregat & dibatasi $f['warehouseIds'] (sudah divalidasi akses user).
 *
 * Kolom: key, label, type (product|text|mono|qty|int|money|percent|badge), tone (approved|rejected), border, strong, group.
 * Filter $f: warehouseIds, from, to (Carbon), categoryIds (?list), product (?string), supplierId, customerId.
 */
class ReportService
{
    /** slug => kartu hub. route = laporan yang sudah punya halaman sendiri. filters = filter yang dipakai. */
    public const CATALOG = [
        'posisi-stok' => ['group' => 'persediaan', 'title' => 'Posisi Stok', 'description' => 'Saldo stok tersedia, direservasi, dan dipesan per gudang.', 'short' => 'Saldo stok terkini per gudang', 'icon' => 'inventory', 'iconClass' => 'bg-primary-container text-primary', 'tag' => 'Real-time', 'search' => 'posisi stok saldo terkini gudang cabang', 'route' => 'stocks.index'],
        'kartu-stok' => ['group' => 'persediaan', 'title' => 'Kartu Stok', 'description' => 'Riwayat keluar masuk barang secara kronologis per SKU.', 'short' => 'Riwayat pergerakan per SKU', 'icon' => 'list_alt', 'iconClass' => 'bg-primary-container text-primary', 'tag' => 'Audit Stok', 'search' => 'kartu stok riwayat pergerakan masuk keluar sku', 'route' => 'stock-cards.index'],
        'mutasi-stok' => ['group' => 'persediaan', 'title' => 'Mutasi Stok', 'description' => 'Rekap stok awal, total masuk, keluar, dan saldo akhir.', 'short' => 'Rekap awal, masuk, keluar, akhir', 'icon' => 'sync_alt', 'iconClass' => 'bg-secondary-container text-on-secondary-container', 'tag' => 'Periodik', 'search' => 'mutasi stok rekapitulasi awal masuk keluar akhir', 'filters' => ['period', 'category', 'product'], 'unit' => 'produk'],
        'stok-batch' => ['group' => 'persediaan', 'title' => 'Stok per Batch & Expired', 'description' => 'Rincian stok berdasarkan nomor batch dan tanggal kedaluwarsa.', 'short' => 'Stok per batch & tanggal expired', 'icon' => 'event_busy', 'iconClass' => 'bg-status-pending-bg text-status-pending', 'tag' => 'FEFO', 'search' => 'stok per batch expired kedaluwarsa fefo', 'filters' => ['category', 'product'], 'unit' => 'batch'],
        'nilai-persediaan' => ['group' => 'persediaan', 'title' => 'Nilai Persediaan', 'description' => 'Valuasi total aset persediaan per kategori dan gudang.', 'short' => 'Valuasi aset stok per cabang', 'icon' => 'payments', 'iconClass' => 'bg-secondary-container text-on-secondary-container', 'tag' => 'Keuangan', 'search' => 'nilai persediaan valuasi aset hpp rupiah', 'filters' => ['category'], 'unit' => 'baris kategori & gudang'],
        'stok-minimum' => ['group' => 'persediaan', 'title' => 'Stok Minimum', 'description' => 'Produk di bawah batas stok aman yang perlu segera dipesan.', 'short' => 'Produk yang perlu di-reorder', 'icon' => 'warning', 'iconClass' => 'bg-status-rejected-bg text-status-rejected', 'tag' => 'Peringatan', 'search' => 'stok minimum menipis reorder point aman', 'filters' => ['category', 'product'], 'unit' => 'produk'],
        'pembelian' => ['group' => 'transaksi', 'title' => 'Pembelian', 'description' => 'Rekap Purchase Order, penerimaan barang, dan performa supplier.', 'short' => 'Rekap PO & penerimaan', 'icon' => 'shopping_cart', 'iconClass' => 'bg-primary-container text-primary', 'tag' => 'Pembelian', 'search' => 'pembelian purchase order supplier penerimaan', 'filters' => ['period', 'supplier'], 'unit' => 'supplier'],
        'penjualan' => ['group' => 'transaksi', 'title' => 'Penjualan', 'description' => 'Ringkasan Sales Order, pengiriman, dan kontribusi per customer.', 'short' => 'Rekap Sales Order & pengiriman', 'icon' => 'receipt_long', 'iconClass' => 'bg-status-approved-bg text-status-approved', 'tag' => 'Penjualan', 'search' => 'penjualan sales order customer pengiriman', 'filters' => ['period', 'customer'], 'unit' => 'customer'],
        'transfer' => ['group' => 'transaksi', 'title' => 'Transfer Gudang', 'description' => 'Catatan pengiriman antar gudang serta selisih penerimaan.', 'short' => 'Transfer, in-transit & selisih', 'icon' => 'swap_horiz', 'iconClass' => 'bg-status-progress-bg text-status-progress', 'tag' => 'Distribusi', 'search' => 'transfer gudang mutasi antar cabang', 'filters' => ['period'], 'unit' => 'transfer'],
        'opname' => ['group' => 'transaksi', 'title' => 'Hasil Stock Opname', 'description' => 'Laporan selisih qty fisik vs sistem beserta nilai penyesuaian.', 'short' => 'Selisih & nilai per sesi opname', 'icon' => 'fact_check', 'iconClass' => 'bg-status-pending-bg text-status-pending', 'tag' => 'Penyesuaian', 'search' => 'hasil stock opname selisih fisik sistem penyesuaian', 'filters' => ['period'], 'unit' => 'sesi opname'],
    ];

    /** Favorit default (sama dengan desain) bila user belum pernah memilih. */
    public const DEFAULT_FAVORITES = ['posisi-stok', 'nilai-persediaan', 'penjualan'];

    public function run(string $report, array $f): array
    {
        return match ($report) {
            'mutasi-stok' => $this->stockMutation($f),
            'stok-batch' => $this->batches($f),
            'nilai-persediaan' => $this->valuation($f),
            'stok-minimum' => $this->minimum($f),
            'pembelian' => $this->purchases($f),
            'penjualan' => $this->sales($f),
            'transfer' => $this->transfers($f),
            'opname' => $this->opnames($f),
        };
    }

    /** Saldo awal + masuk (pembelian, transfer masuk, penyesuaian +) − keluar (penjualan, transfer keluar, penyesuaian −) = saldo akhir. */
    public function stockMutation(array $f): array
    {
        $from = $this->quote($f['from']->copy()->startOfDay());
        $period = "stock_movements.moved_at >= $from";
        $type = fn (MovementType ...$types) => 'stock_movements.type in ('.collect($types)->map(fn ($t) => "'{$t->value}'")->join(',').')';
        $sum = fn (string $cond, int $sign = 1) => 'coalesce(sum(case when '.$cond.' then '.($sign < 0 ? '-' : '').'stock_movements.qty else 0 end), 0)';
        $opname = $type(MovementType::Opname);

        $query = $this->movements($f)
            ->join('units', 'units.id', '=', 'products.base_unit_id')
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.cost_price', 'units.name')
            ->select('products.name', 'products.sku', 'products.cost_price', 'units.name as unit')
            ->selectRaw($sum("stock_movements.moved_at < $from").' as opening')
            ->selectRaw($sum("$period and ".$type(MovementType::PurchaseReceipt)).' as purchase')
            ->selectRaw($sum("$period and ".$type(MovementType::TransferIn)).' as transfer_in')
            ->selectRaw($sum("$period and (".$type(MovementType::AdjustmentIn, MovementType::Opening)." or ($opname and stock_movements.qty > 0))").' as adjust_in')
            ->selectRaw($sum("$period and ".$type(MovementType::SalesDelivery), -1).' as sales')
            ->selectRaw($sum("$period and ".$type(MovementType::TransferOut), -1).' as transfer_out')
            ->selectRaw($sum("$period and (".$type(MovementType::AdjustmentOut, MovementType::WriteOff)." or ($opname and stock_movements.qty < 0))", -1).' as adjust_out')
            ->selectRaw('coalesce(sum(stock_movements.qty), 0) as closing')
            ->havingRaw("sum(case when $period then 1 else 0 end) > 0 or sum(stock_movements.qty) <> 0")
            ->orderBy('products.name');

        $rows = $query->toBase()->get()->map(fn ($r) => [
            'product' => ['name' => $r->name, 'sku' => $r->sku],
            'unit' => $r->unit,
            'opening' => (float) $r->opening,
            'purchase' => (float) $r->purchase,
            'transfer_in' => (float) $r->transfer_in,
            'adjust_in' => (float) $r->adjust_in,
            'sales' => (float) $r->sales,
            'transfer_out' => (float) $r->transfer_out,
            'adjust_out' => (float) $r->adjust_out,
            'closing' => (float) $r->closing,
            'value' => (float) $r->closing * (float) $r->cost_price,
        ]);

        return [
            'columns' => [
                ['key' => 'product', 'label' => 'Produk', 'type' => 'product', 'border' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'border' => true],
                ['key' => 'opening', 'label' => 'Saldo Awal', 'type' => 'qty', 'border' => true],
                ['key' => 'purchase', 'label' => 'Pembelian', 'type' => 'qty', 'tone' => 'approved', 'group' => 'in'],
                ['key' => 'transfer_in', 'label' => 'Transfer Masuk', 'type' => 'qty', 'tone' => 'approved', 'group' => 'in'],
                ['key' => 'adjust_in', 'label' => 'Penyesuaian +', 'type' => 'qty', 'tone' => 'approved', 'group' => 'in', 'border' => true],
                ['key' => 'sales', 'label' => 'Penjualan', 'type' => 'qty', 'tone' => 'rejected', 'group' => 'out'],
                ['key' => 'transfer_out', 'label' => 'Transfer Keluar', 'type' => 'qty', 'tone' => 'rejected', 'group' => 'out'],
                ['key' => 'adjust_out', 'label' => 'Penyesuaian -', 'type' => 'qty', 'tone' => 'rejected', 'group' => 'out', 'border' => true],
                ['key' => 'closing', 'label' => 'Saldo Akhir', 'type' => 'qty', 'strong' => true, 'border' => true],
                ['key' => 'value', 'label' => 'Nilai Akhir', 'type' => 'money', 'strong' => true],
            ],
            'groups' => ['in' => ['Masuk', 'approved'], 'out' => ['Keluar', 'rejected']],
            'rows' => $rows,
            'totals' => $this->totals($rows, ['opening', 'purchase', 'transfer_in', 'adjust_in', 'sales', 'transfer_out', 'adjust_out', 'closing', 'value']),
            'chart' => $this->weekly($f),
        ];
    }

    /** Unit masuk vs keluar per minggu (Minggu 1 = 7 hari pertama periode). */
    private function weekly(array $f): array
    {
        $from = $f['from']->copy()->startOfDay();
        $daily = $this->movements($f)->where('stock_movements.moved_at', '>=', $from)
            ->selectRaw('date(stock_movements.moved_at) as day, sum(case when stock_movements.qty > 0 then stock_movements.qty else 0 end) as qty_in, sum(case when stock_movements.qty < 0 then -stock_movements.qty else 0 end) as qty_out')
            ->groupBy(DB::raw('date(stock_movements.moved_at)'))->toBase()->get();

        $weeks = array_fill(0, max(1, (int) ceil(($from->diffInDays($f['to']->copy()->startOfDay()) + 1) / 7)), ['in' => 0.0, 'out' => 0.0]);
        foreach ($daily as $day) {
            $i = min(count($weeks) - 1, intdiv((int) $from->diffInDays(Carbon::parse($day->day)), 7));
            $weeks[$i]['in'] += (float) $day->qty_in;
            $weeks[$i]['out'] += (float) $day->qty_out;
        }
        $max = max(1, ...array_map(fn ($w) => $w['in'] + $w['out'], $weeks));

        return array_map(fn ($w) => $w + ['hIn' => round($w['in'] / $max * 100), 'hOut' => round($w['out'] / $max * 100)], $weeks);
    }

    /** Ledger s/d akhir periode, difilter gudang/kategori/produk. */
    private function movements(array $f): Builder
    {
        return $this->productFilters(StockMovement::query()
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->whereIn('stock_movements.warehouse_id', $f['warehouseIds'])
            ->where('stock_movements.moved_at', '<=', $f['to']->copy()->endOfDay()), $f);
    }

    public function batches(array $f): array
    {
        $alertDays = max(1, (int) setting('expiry_alert_days'));
        $rows = $this->productFilters(StockBalance::query()
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->join('batches', 'batches.id', '=', 'stock_balances.batch_id')
            ->join('warehouses', 'warehouses.id', '=', 'stock_balances.warehouse_id')
            ->whereIn('stock_balances.warehouse_id', $f['warehouseIds']), $f)
            ->groupBy('stock_balances.warehouse_id', 'stock_balances.batch_id', 'products.name', 'products.sku', 'products.cost_price', 'warehouses.name', 'batches.batch_no', 'batches.expired_at')
            ->havingRaw('sum(stock_balances.qty_on_hand) <> 0')
            ->select('products.name', 'products.sku', 'products.cost_price', 'warehouses.name as warehouse', 'batches.batch_no', 'batches.expired_at')
            ->selectRaw('sum(stock_balances.qty_on_hand) as qty')
            ->orderByRaw('batches.expired_at is null, batches.expired_at')->orderBy('products.name')
            ->toBase()->get()
            ->map(function ($r) use ($alertDays) {
                $expiry = $r->expired_at ? Carbon::parse($r->expired_at) : null;
                $left = $expiry ? (int) today()->diffInDays($expiry, false) : null;
                [$status, $variant] = match (true) {
                    $left === null => ['Tanpa Expired', 'draft'],
                    $left < 0 => ['Expired', 'rejected'],
                    $left <= $alertDays => ["≤ {$alertDays} hari", 'pending'],
                    default => ['Aman', 'approved'],
                };

                return [
                    'product' => ['name' => $r->name, 'sku' => $r->sku],
                    'warehouse' => $r->warehouse,
                    'batch' => $r->batch_no,
                    'expired_at' => $expiry?->translatedFormat('d M Y') ?? '—',
                    'left' => $left === null ? '—' : ($left < 0 ? 'Lewat '.abs($left).' hari' : "$left hari"),
                    'status' => ['text' => $status, 'variant' => $variant],
                    'qty' => (float) $r->qty,
                    'value' => (float) $r->qty * (float) $r->cost_price,
                ];
            });

        return [
            'columns' => [
                ['key' => 'product', 'label' => 'Produk', 'type' => 'product'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'batch', 'label' => 'Batch', 'type' => 'mono'],
                ['key' => 'expired_at', 'label' => 'Tgl Expired', 'type' => 'text'],
                ['key' => 'left', 'label' => 'Sisa', 'type' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty', 'strong' => true],
                ['key' => 'value', 'label' => 'Nilai', 'type' => 'money', 'strong' => true],
            ],
            'rows' => $rows,
            'totals' => $this->totals($rows, ['qty', 'value']),
        ];
    }

    public function valuation(array $f): array
    {
        $rows = $this->productFilters(StockBalance::query()
            ->join('products', 'products.id', '=', 'stock_balances.product_id')
            ->join('warehouses', 'warehouses.id', '=', 'stock_balances.warehouse_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('stock_balances.warehouse_id', $f['warehouseIds'])
            ->where('stock_balances.qty_on_hand', '<>', 0), $f)
            ->groupBy('categories.name', 'warehouses.name')
            ->select('categories.name as category', 'warehouses.name as warehouse')
            ->selectRaw('count(distinct stock_balances.product_id) as skus, sum(stock_balances.qty_on_hand) as qty, sum(stock_balances.qty_on_hand * products.cost_price) as value')
            ->orderBy('categories.name')->orderBy('warehouses.name')
            ->toBase()->get();
        $total = (float) $rows->sum('value') ?: 1;
        $rows = $rows->map(fn ($r) => [
            'category' => $r->category ?? 'Tanpa Kategori',
            'warehouse' => $r->warehouse,
            'skus' => (int) $r->skus,
            'qty' => (float) $r->qty,
            'value' => (float) $r->value,
            'share' => (float) $r->value / $total * 100,
        ]);

        return [
            'columns' => [
                ['key' => 'category', 'label' => 'Kategori', 'type' => 'text', 'strong' => true],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'skus', 'label' => 'Jumlah SKU', 'type' => 'int'],
                ['key' => 'qty', 'label' => 'Qty', 'type' => 'qty'],
                ['key' => 'value', 'label' => 'Nilai Persediaan', 'type' => 'money', 'strong' => true],
                ['key' => 'share', 'label' => 'Porsi', 'type' => 'percent'],
            ],
            'rows' => $rows,
            'totals' => $this->totals($rows, ['skus', 'qty', 'value', 'share']),
        ];
    }

    /** Daftar reorder: total on hand < stok minimum (DashboardService::lowStock); saran pesan s/d stok maksimum (atau minimum). */
    public function minimum(array $f): array
    {
        $rows = $this->productFilters(app(DashboardService::class)->lowStock($f['warehouseIds']), $f)
            ->orderByRaw('sum(stock_balances.qty_on_hand) / products.min_stock')->get()
            ->map(function ($r) {
                $reorder = max((float) $r->product->max_stock, (float) $r->product->min_stock) - (float) $r->on_hand;

                return [
                    'product' => ['name' => $r->product->name, 'sku' => $r->product->sku],
                    'warehouse' => $r->warehouse->name,
                    'unit' => $r->product->baseUnit->name,
                    'on_hand' => (float) $r->on_hand,
                    'min' => (float) $r->product->min_stock,
                    'max' => (float) $r->product->max_stock,
                    'reorder' => $reorder,
                    'value' => $reorder * (float) $r->product->cost_price,
                    'po_url' => route('purchase-orders.create', ['warehouse_id' => $r->warehouse_id, 'product_id' => $r->product_id]),
                ];
            });

        return [
            'columns' => [
                ['key' => 'product', 'label' => 'Produk', 'type' => 'product'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text'],
                ['key' => 'on_hand', 'label' => 'Stok', 'type' => 'qty', 'tone' => 'rejected', 'strong' => true],
                ['key' => 'min', 'label' => 'Minimum', 'type' => 'qty'],
                ['key' => 'max', 'label' => 'Maksimum', 'type' => 'qty'],
                ['key' => 'reorder', 'label' => 'Saran Pesan', 'type' => 'qty', 'strong' => true],
                ['key' => 'value', 'label' => 'Estimasi Nilai', 'type' => 'money', 'strong' => true],
            ],
            'rows' => $rows,
            'totals' => $this->totals($rows, ['value']),
        ];
    }

    /** Per supplier: PO (tanpa draft/menunggu approval/batal) pada periode tanggal PO; nilai sebelum PPN. */
    public function purchases(array $f): array
    {
        return $this->orders($f, 'purchase_orders', 'purchase_order_items', 'purchase_order_id', 'qty_received', 'suppliers', 'supplier_id', 'goods_receipts',
            [PurchaseOrderStatus::Draft, PurchaseOrderStatus::PendingApproval, PurchaseOrderStatus::Cancelled],
            [PurchaseOrderStatus::Approved, PurchaseOrderStatus::Sent, PurchaseOrderStatus::PartiallyReceived],
            ['Supplier', 'Jumlah PO', 'Penerimaan (GR)', 'Nilai PO', 'Nilai Diterima'], $f['supplierId'] ?? null);
    }

    /** Per customer: SO (tanpa draft/menunggu approval/batal) pada periode tanggal SO; nilai sebelum PPN. */
    public function sales(array $f): array
    {
        return $this->orders($f, 'sales_orders', 'sales_order_items', 'sales_order_id', 'qty_delivered', 'customers', 'customer_id', 'deliveries',
            [SalesOrderStatus::Draft, SalesOrderStatus::PendingApproval, SalesOrderStatus::Cancelled],
            [SalesOrderStatus::Approved, SalesOrderStatus::Picking, SalesOrderStatus::PartiallyDelivered],
            ['Customer', 'Jumlah SO', 'Pengiriman (SJ)', 'Nilai SO', 'Nilai Dikirim'], $f['customerId'] ?? null);
    }

    /** Rekap PO/SO per pihak: dokumen, dokumen turunan (GR/SJ), nilai pesanan, nilai terpenuhi, outstanding (status masih berjalan). */
    private function orders(array $f, string $table, string $itemsTable, string $fk, string $doneColumn, string $partyTable, string $partyFk, string $childTable, array $excluded, array $open, array $labels, ?int $partyId): array
    {
        $done = "$itemsTable.$doneColumn * $itemsTable.price * (100 - $itemsTable.discount_percent) / 100";
        $openList = collect($open)->map(fn ($s) => "'{$s->value}'")->join(',');
        $base = fn () => DB::table($table)
            ->whereIn("$table.warehouse_id", $f['warehouseIds'])
            ->whereBetween("$table.order_date", [$f['from']->toDateString(), $f['to']->toDateString().' 23:59:59'])
            ->whereNotIn("$table.status", array_map(fn ($s) => $s->value, $excluded))
            ->when($partyId, fn ($q, $id) => $q->where("$table.$partyFk", $id));

        $rows = $base()->join($itemsTable, "$itemsTable.$fk", '=', "$table.id")
            ->join($partyTable, "$partyTable.id", '=', "$table.$partyFk")
            ->groupBy("$table.$partyFk", "$partyTable.name")
            ->select("$table.$partyFk as party_id", "$partyTable.name")
            ->selectRaw("count(distinct $table.id) as docs, sum($itemsTable.subtotal) as ordered, sum($done) as done")
            ->selectRaw("sum(case when $table.status in ($openList) then $itemsTable.subtotal - $done else 0 end) as outstanding")
            ->orderBy("$partyTable.name")->get();
        $children = $base()->join($childTable, "$childTable.$fk", '=', "$table.id")
            ->groupBy("$table.$partyFk")->selectRaw("$table.$partyFk as party_id, count(*) as total")->pluck('total', 'party_id');

        $rows = $rows->map(fn ($r) => [
            'party' => $r->name,
            'docs' => (int) $r->docs,
            'children' => (int) ($children[$r->party_id] ?? 0),
            'ordered' => (float) $r->ordered,
            'done' => (float) $r->done,
            'outstanding' => (float) $r->outstanding,
            'percent' => (float) $r->ordered > 0 ? (float) $r->done / (float) $r->ordered * 100 : 0,
        ]);
        $totals = $this->totals($rows, ['docs', 'children', 'ordered', 'done', 'outstanding']);
        if ($totals) {
            $totals['percent'] = $totals['ordered'] > 0 ? $totals['done'] / $totals['ordered'] * 100 : 0;
        }

        return [
            'columns' => [
                ['key' => 'party', 'label' => $labels[0], 'type' => 'text', 'strong' => true],
                ['key' => 'docs', 'label' => $labels[1], 'type' => 'int'],
                ['key' => 'children', 'label' => $labels[2], 'type' => 'int'],
                ['key' => 'ordered', 'label' => $labels[3], 'type' => 'money'],
                ['key' => 'done', 'label' => $labels[4], 'type' => 'money', 'tone' => 'approved'],
                ['key' => 'outstanding', 'label' => 'Outstanding', 'type' => 'money', 'tone' => 'rejected', 'strong' => true],
                ['key' => 'percent', 'label' => '% Terpenuhi', 'type' => 'percent'],
            ],
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /** Transfer (gudang asal atau tujuan dalam filter) per tanggal transfer; qty dalam satuan dasar. */
    public function transfers(array $f): array
    {
        $rows = Transfer::warehouses($f['warehouseIds'])
            ->whereBetween('date', [$f['from']->toDateString(), $f['to']->toDateString().' 23:59:59'])
            ->where('status', '!=', TransferStatus::Draft)
            ->with(['fromWarehouse', 'toWarehouse'])
            ->withSum('items as sent', DB::raw('qty_sent * conversion'))
            ->withSum('items as received', DB::raw('coalesce(qty_received, 0) * conversion'))
            ->orderBy('date')->orderBy('id')->get()
            ->map(fn (Transfer $t) => [
                'number' => ['text' => $t->number, 'url' => $t->url()],
                'date' => $t->date->translatedFormat('d M Y'),
                'from' => $t->fromWarehouse->name,
                'to' => $t->toWarehouse->name,
                'status' => ['text' => $t->status->label(), 'variant' => $t->status->variant()],
                'sent' => (float) $t->sent,
                'received' => $t->status === TransferStatus::Received ? (float) $t->received : 0.0,
                'diff' => $t->status === TransferStatus::Received ? (float) $t->received - (float) $t->sent : 0.0,
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'No. Transfer', 'type' => 'mono'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'text'],
                ['key' => 'from', 'label' => 'Dari Gudang', 'type' => 'text'],
                ['key' => 'to', 'label' => 'Ke Gudang', 'type' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ['key' => 'sent', 'label' => 'Qty Kirim', 'type' => 'qty'],
                ['key' => 'received', 'label' => 'Qty Terima', 'type' => 'qty', 'tone' => 'approved'],
                ['key' => 'diff', 'label' => 'Selisih', 'type' => 'qty', 'tone' => 'rejected', 'strong' => true],
            ],
            'rows' => $rows,
            'totals' => $this->totals($rows, ['sent', 'received', 'diff']),
        ];
    }

    /** Sesi opname yang diposting pada periode: jumlah item, selisih +/− (satuan dasar) & nilai selisih (qty × harga pokok snapshot). */
    public function opnames(array $f): array
    {
        $rows = StockOpname::whereIn('warehouse_id', $f['warehouseIds'])->where('status', OpnameStatus::Posted)
            ->whereBetween('posted_at', [$f['from']->copy()->startOfDay(), $f['to']->copy()->endOfDay()])
            ->with('warehouse')
            ->withCount(['items', 'items as diff_items' => fn ($q) => $q->where('qty_diff', '<>', 0)])
            ->withSum('items as plus', DB::raw('case when qty_diff > 0 then qty_diff else 0 end'))
            ->withSum('items as minus', DB::raw('case when qty_diff < 0 then -qty_diff else 0 end'))
            ->withSum('items as value', DB::raw('coalesce(qty_diff, 0) * unit_cost'))
            ->orderBy('posted_at')->get()
            ->map(fn (StockOpname $o) => [
                'number' => ['text' => $o->number, 'url' => $o->url()],
                'warehouse' => $o->warehouse->name,
                'posted_at' => $o->posted_at->translatedFormat('d M Y'),
                'items' => (int) $o->items_count,
                'diff_items' => (int) $o->diff_items,
                'plus' => (float) $o->plus,
                'minus' => (float) $o->minus,
                'value' => (float) $o->value,
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'No. Opname', 'type' => 'mono'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'posted_at', 'label' => 'Tgl Posting', 'type' => 'text'],
                ['key' => 'items', 'label' => 'Item Dihitung', 'type' => 'int'],
                ['key' => 'diff_items', 'label' => 'Item Selisih', 'type' => 'int'],
                ['key' => 'plus', 'label' => 'Selisih +', 'type' => 'qty', 'tone' => 'approved'],
                ['key' => 'minus', 'label' => 'Selisih -', 'type' => 'qty', 'tone' => 'rejected'],
                ['key' => 'value', 'label' => 'Nilai Selisih', 'type' => 'money', 'strong' => true],
            ],
            'rows' => $rows,
            'totals' => $this->totals($rows, ['items', 'diff_items', 'plus', 'minus', 'value']),
        ];
    }

    private function productFilters(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['categoryIds'] ?? null, fn ($q, $ids) => $q->whereIn('products.category_id', $ids))
            ->when($f['product'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('products.name', 'like', "%$s%")->orWhere('products.sku', 'like', "%$s%")));
    }

    /** Baris total (null bila tidak ada data). */
    private function totals(Collection $rows, array $keys): ?array
    {
        return $rows->isEmpty() ? null : collect($keys)->mapWithKeys(fn ($k) => [$k => (float) $rows->sum($k)])->all();
    }

    private function quote(Carbon $date): string
    {
        return DB::getPdo()->quote($date->toDateTimeString());
    }
}
