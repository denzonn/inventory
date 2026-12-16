# Arsitektur

## Gambaran

```
┌──────────────┐      ┌──────────────────────────────┐      ┌─────────┐
│ Web (Blade + │─────▶│ Laravel 12                   │─────▶│ MySQL 8 │
│ Tailwind)    │      │  Controllers (Web & API)     │      └─────────┘
└──────────────┘      │        │                     │      ┌─────────┐
┌──────────────┐ REST │        ▼                     │─────▶│ Redis   │ (queue/cache, opsional)
│ Flutter/Dart │─────▶│  Services / Actions (logika) │      └─────────┘
│ (mobile/)    │ JSON │        │                     │
└──────────────┘      │        ▼                     │
                      │  Models (Eloquent)           │
                      └──────────────────────────────┘
```

Web dan API **memanggil Service yang sama**. Controller hanya validasi input, otorisasi, dan memformat output.

## Keputusan Teknis
| Topik | Pilihan | Alasan |
|---|---|---|
| Backend | Laravel 12, PHP 8.3 | Sudah ada di Laragon, ekosistem lengkap |
| Web UI | Laravel Blade + Tailwind CSS (Vite) | Server-rendered, tanpa SPA terpisah; API tetap tersedia untuk mobile |
| Auth API | Sanctum (personal access token) | Sederhana untuk mobile |
| Mobile | Flutter + Dart | Satu codebase Android/iOS |
| Mobile packages | `dio` (HTTP), `mobile_scanner` (barcode/QR), `sqflite` (offline opname), `flutter_secure_storage` (token), `firebase_messaging` (push) | Paket standar & matang |
| Role/permission | spatie/laravel-permission | Standar |
| Audit | spatie/laravel-activitylog | Standar |
| Export | maatwebsite/excel, barryvdh/laravel-dompdf | Standar |
| Barcode/QR | picqer/php-barcode-generator, chillerlan/php-qrcode (SVG) | Generate label di server |

## Struktur Folder

```
app/
  Enums/            # status dokumen, tipe movement
  Models/
  Services/         # StockService, DocumentNumberService, ApprovalService, ...
  Actions/          # satu aksi bisnis per class (mis. PostGoodsReceipt)
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/      # API Resource (format JSON)
  Policies/
resources/views/    # Blade + Tailwind
docs/
mobile/             # aplikasi Flutter (Dart)
  lib/
    core/           # api client, auth, storage
    features/       # per fitur: scan, receiving, picking, transfer, opname, approval
tests/Feature/
```

## Scoping Cabang/Gudang

Satu mekanisme untuk semua modul (tanpa global scope, eksplisit di query):

- `User::accessibleBranchIds()` / `accessibleWarehouseIds()` / `canAccessBranch($id)` / `canAccessWarehouse($id)` — super-admin semua; selain itu dari pivot `branch_user`, dan jika user punya baris `warehouse_user` gudang dibatasi ke situ.
- Trait `App\Models\Concerns\ScopedToAccess` → `Model::accessible(?User)` (semua yang boleh diakses) dan `Model::inContext()` (dipersempit ke pilihan header). Kolom default `branch_id`; override `const ACCESS_COLUMN` (mis. `'id'` di Branch) dan `const ACCESS_BY_WAREHOUSE = true` untuk memfilter berdasarkan gudang (mis. `warehouse_id`).
- `App\Services\BranchContext` — pilihan cabang/gudang aktif di session (`POST /context`, partial `layouts/partials/context-switcher`). User dengan 1 cabang otomatis terkunci ke cabang itu.
- Dokumen/stok fase berikut: `use ScopedToAccess;` + `const ACCESS_COLUMN = 'warehouse_id'; const ACCESS_BY_WAREHOUSE = true;`, lalu `StockBalance::inContext()` di list, `abort_unless($user->canAccessWarehouse($id), 404)` di aksi, dan `Rule::in($user->accessibleWarehouseIds())` di Form Request.

## Hak Akses

Permission spatie `{modul}.{aksi}` — modul di `App\Enums\PermissionModule` (master, produk, stok, transfer, opname, purchase-order, sales-order, approval, laporan, pengaturan), aksi view/create/update/delete/approve/export. Default per role di `RolePermissionSeeder`; super-admin lolos via `Gate::before`. Route dilindungi middleware `can:modul.aksi`.

## Alur Perubahan Stok

**Hanya `App\Services\StockService` yang mengubah stok.** Qty dalam satuan dasar (string desimal, bcmath). Setiap perubahan `qty_on_hand`:
`DB::transaction` → `lockForUpdate` semua baris `stock_balances` (gudang, produk) → validasi → update saldo → insert `stock_movements`.
Pelanggaran aturan melempar `App\Exceptions\StockException` (pesan Indonesia siap tampil); tangkap di controller → error validasi. Ledger immutable (model menolak update/delete).

| Method | Kegunaan |
|---|---|
| `receive(warehouseId, Product, qty, MovementType, ?reference, batchNo:, expiredAt:, locationId:, unitCost:, supplierId:, movedAt:, notes:)` | Stok masuk (qty > 0). Batch dicari/dibuat lewat `resolveBatch` (track_batch → batchNo wajib, track_expiry → expiredAt wajib). |
| `issue(warehouseId, Product, qty, MovementType, ?reference, batchId:, locationId:, movedAt:, notes:)` → `Collection<StockMovement>` | Stok keluar (qty > 0). Tanpa batchId = alokasi **FEFO** (expired terdekat, lalu FIFO; atau murni FIFO bila Pengaturan Umum `issue_method = fifo`) lintas batch/lokasi; satu movement per baris saldo. Batch expired ditolak kecuali `MovementType::allowsExpiredOut()` (write_off, opname, transfer_out). Qty yang direservasi tidak ikut tersedia. |
| `move(warehouseId, product, ±qty, MovementType, ?reference, batchId, locationId, unitCost, movedAt, notes)` | Level rendah: satu baris saldo, tanpa pemilihan batch (dipakai receive/issue; opname boleh langsung untuk selisih per batch/lokasi). |
| `reserve(warehouseId, Product, qty, ?batchId)` / `release(...)` | Ubah `qty_reserved` (tanpa ledger), dicek terhadap stok tersedia. |
| `batchesFor(warehouseId, productId)` | Saldo per batch urut FEFO untuk dropdown/saran (tanpa lock). |
| `resolveBatch(Product, batchNo, expiredAt, supplierId)` | Cari/buat batch; tolak nomor batch sama dengan expired berbeda. |

Stok minus ditolak kecuali `warehouses.allow_negative_stock`. Pemakaian di fase berikut (bungkus satu dokumen dalam satu `DB::transaction` agar gagal satu = batal semua):
- **Transfer (Fase 3)**: kirim → `issue(from, …, TransferOut, $transfer, batchId:)`; terima → `receive(to, …, TransferIn, $transfer, batchNo: $batch->batch_no, expiredAt: $batch->expired_at)`.
- **Opname (Fase 3)**: selisih per baris → `move(…, ±selisih, Opname, $opname, batchId, locationId)`.
- **Penerimaan PO (Fase 4)**: `receive(…, PurchaseReceipt, $gr, batchNo:, expiredAt:, unitCost: harga PO / konversi, supplierId:)`.
- **SO (Fase 4)**: approved → `reserve()`; batal → `release()`; pengiriman → `release()` lalu `issue(…, SalesDelivery, $delivery, batchId:)`.
- Dokumen manual Stok Masuk/Keluar: `App\Services\StockAdjustmentService` (`save` draft, `post`, `cancel`); `post` hanya dari status Approved (dipanggil callback approval).

### Transfer, Opname, Label (Fase 3)
- `TransferService`: `save(data, ?transfer)` (draft), `send(transfer)` → `issue(from, …, TransferOut)` per item; FEFO multi-batch memecah item per batch; status in_transit. `receive(transfer, [item_id => [qty_received, notes]])` → `receive(to, …, TransferIn, batchNo/expiredAt sama)`; qty_received ≤ qty_sent, selisih wajib catatan, kekurangan **tidak** dikembalikan ke gudang asal. `cancel(transfer)` hanya draft. Akses: buat/kirim butuh gudang asal, terima butuh gudang tujuan (`canAccessWarehouse`).
- `StockOpnameService`: `create(data)` (draft / langsung mulai), `start(opname)` → snapshot `stock_balances` sesuai scope ke items + `snapshot_at`, `count(opname, counts, ?User, via)` (dipakai juga API mobile Fase 7), `post(opname)` → `move(…, qty_diff, Opname, $opname, batchId, locationId)`, `cancel(opname)`. Satu opname aktif per gudang.
  - Selisih: `qty_diff = counted − (qty_system + Σ movement baris itu setelah snapshot_at)` dihitung saat input hitung.
  - Freeze: bila `freeze` dan status in_progress, `StockService::move/issue` menolak semua movement di gudang itu kecuali `MovementType::Opname`.
- Approval (Fase 5): `TransferService::send` hanya dari Approved, `cancel` dari draft/pending/approved; `StockOpnameService::post` hanya dari Approved; tombol "Selesai & Ajukan Approval" di `stock-opnames/show`.
- `LabelService`: payload QR `INV:{TYPE}:{id}` — `INV:BATCH:{batch_id}`, `INV:LOC:{location_id}`, `INV:DOC:{nomor dokumen}`; `payload()`/`parse()` dipakai endpoint scan Fase 7. Barcode produk = EAN-13/Code128 dari `ProductService`. Ukuran label 33×15, 50×25, 100×50 mm, A4 (70×29,7).

### Pembelian & Penjualan (Fase 4)
Total & pajak dihitung di `App\Services\Concerns\HandlesOrderDocuments::totals()` (dipakai PO & SO). Semua aksi dokumen mengunci header (`lockForUpdate`) lalu `refresh()` instance pemanggil; aturan bisnis melempar `StockException` → error `items` di form. Activity log: `purchase-order` / `sales-order`.
- `PurchaseOrderService`: `save(data, ?po)` (hanya draft), `send(po)` (email `App\Mail\PurchaseOrderMail` + lampiran PDF ke email supplier; Approved → Sent, kirim ulang boleh), `pdf(po)`, `close(po)` (diterima sebagian/penuh → Closed), `cancel(po)` (sebelum ada penerimaan).
- `GoodsReceiptService::receive(po, data, ?photo)`: dokumen GR langsung posted; Σ qty per item ≤ sisa PO; per baris `StockService::receive(…, PurchaseReceipt, $gr, batchNo:, expiredAt:, locationId:, unitCost: harga neto / konversi, supplierId:)`; update `qty_received`, status PO, `product_supplier.last_price`.
- `SalesOrderService`: `save(data, ?so)`, `approve(so, approverId)` (PendingApproval → Approved + `reserve()` qty dasar per item, gagal satu = batal; hanya dipanggil callback approval), `startPicking(so)`, `close(so)` (lepas reservasi sisa), `cancel(so)` (sebelum ada pengiriman; lepas reservasi).
- `DeliveryService::deliver(so, data)`: dokumen surat jalan (nomor `SJ/…`) langsung posted; per baris `release()` lalu `issue(…, SalesDelivery, $delivery, batchId:)` (kosong = FEFO; batch expired ditolak); item DO dipecah per batch aktual; status SO dikirim sebagian/terkirim.
- Hak akses: PO/SO pakai `purchase-order.*` / `sales-order.*`; posting GR & DO butuh `stok.create` + `*.view` (admin/staff gudang). Akses dokumen via gudang (`ScopedToAccess`, gudang tujuan PO / asal SO).

### Approval (Fase 5)
`App\Services\ApprovalService` — satu-satunya jalan dokumen ke status Approved:
- `submit(doc)`: status harus draft (opname: in_progress & semua item dihitung) → `pending_approval`; nilai dihitung per tipe (PO/SO: total; Transfer: Σ qty × konversi × harga pokok; Opname: Σ |selisih| × unit_cost; Stok Masuk: Σ qty × unit_cost/harga pokok; Stok Keluar: Σ qty × harga pokok); `matchRule(type, branchId, amount)` → aturan aktif ber-step, cabang spesifik diutamakan lalu min terbesar, `min < nilai ≤ max` (min 0 = inklusif). Tanpa aturan → disetujui otomatis (baris approval dengan catatan sistem).
- `approve(approval, ?notes)` / `reject(approval, notes)` (alasan wajib): level berurutan; level terakhir → callback per tipe: PO approved (approved_by = approver), SO `SalesOrderService::approve` (reservasi stok), Transfer/Opname approved (kirim / posting tetap aksi terpisah), Stok Masuk/Keluar approved lalu `StockAdjustmentService::post`. Reject → status kembali draft (opname: in_progress), bisa diedit & diajukan lagi (ronde baru).
- `canDecide(approval, user)`: baris pending, user = step user atau punya role step, punya akses gudang dokumen, bukan pengaju (kecuali super-admin). Inbox (`/approvals`) hanya butuh login — hak memutuskan ditentukan step, bukan permission `approval.*`. Halaman Aturan Approval memakai `pengaturan.view` / `pengaturan.update`.
- Notifikasi `ApprovalNotification` (database + mail): ke approver level berikut saat submit/naik level, ke pengaju saat disetujui final / ditolak. Lonceng header: `layouts/partials/notifications`, badge sidebar `$pendingApprovals` dari view composer di `AppServiceProvider`.
- Riwayat: partial `approvals/_timeline` di semua halaman detail dokumen. Activity log memakai log dokumen masing-masing.
- Route: `{purchase-orders|sales-orders|transfers|stock-ins|stock-outs}/{id}/submit`, opname via `stock-opnames/{id}/counts` `action=submit`; `approvals.index|approve|reject`, `approval-rules.*`, `notifications.show|read-all`.

### Dashboard, Laporan, Audit Log, Pengaturan (Fase 6)
- Filter cabang/gudang halaman (Dashboard, Laporan, Monitoring Expired): trait `App\Http\Controllers\Concerns\FiltersLocation` — default konteks header, selalu dibatasi `Warehouse::accessible()`.
- `App\Services\DashboardService::build(warehouseIds, from, to, user)`: KPI (nilai = qty × `cost_price`; % vs bulan lalu = nilai sekarang − nilai mutasi sejak awal bulan), grafik masuk vs keluar (10 interval, SVG), donat nilai per gudang (3 teratas + "Gudang Lainnya"), approval menunggu saya (`Approval::awaiting`), PO/SO outstanding, stok menipis (`lowStock()` = Σ on hand < `min_stock` per gudang + produk; produk tanpa baris saldo di gudang tidak ikut), segera expired (0..N hari). Semua query agregat.
- `App\Services\ReportService`: katalog hub (`CATALOG`, favorit default `DEFAULT_FAVORITES`) + satu method per laporan → `columns` (spesifikasi kolom) + `rows` + `totals` dirender generik oleh `reports/show` (layar, desain mutasi stok), `reports/export` (Excel `ViewExport` & PDF dompdf), cetak = `window.print()` (sidebar/header `print:hidden`). Posisi & Kartu Stok di hub menautkan halaman yang sudah ada. Mutasi Stok: masuk = pembelian / transfer masuk / penyesuaian + (adjustment_in, opening, opname +), keluar = penjualan / transfer keluar / penyesuaian − (adjustment_out, write_off, opname −); saldo awal = Σ ledger sebelum periode.
- Audit Log: spatie activitylog; `App\Services\AuditLog::stamp()` (hook `Activity::saving` di `AppServiceProvider`) menyimpan `properties.ip` & `properties.device` (web, atau mobile untuk request `api/*`) dan mengisi kolom `event` log manual dari kata kerja deskripsi (membuat → created, menyetujui → approved, …). Modul = kelas subjek (`AuditLog::MODULES`), log tanpa subjek: `auth`, `settings`. Non super-admin hanya melihat aktivitas user di cabangnya.
- Pengaturan Umum: tabel `settings` (key/value) lewat `App\Models\Setting` + helper `setting('key')` (cache selamanya, di-reset saat simpan; default di `Setting::defaults()`, `expiry_alert_days` & `tax_rate` jatuh ke `config/inventory.php`). Perubahan dicatat di audit log (`settings`).

## Konvensi API (`/api/v1`)

- Auth: `POST /api/v1/login` → token; kirim `Authorization: Bearer {token}`.
- Header `X-Warehouse-Id` = gudang aktif di mobile.
- Format sukses:
  ```json
  { "data": { ... }, "meta": { "page": 1, "per_page": 20, "total": 120 } }
  ```
- Format error (HTTP 4xx/5xx):
  ```json
  { "message": "Stok tidak cukup", "errors": { "items.0.qty": ["..."] } }
  ```
- Pagination: `?page=&per_page=`; filter: `?filter[status]=approved`; sort: `?sort=-created_at`.
- Tanggal ISO 8601, qty & uang dikirim sebagai string desimal.
- Endpoint mutasi stok dari mobile menerima `client_uuid` (idempotency key) agar sinkron offline tidak dobel.

### Endpoint utama (rencana)
| Method | Path | Keterangan |
|---|---|---|
| POST | /login, /logout | Auth |
| GET | /me | Profil + cabang/gudang yang boleh diakses |
| GET | /products?search= | Cari produk |
| GET | /scan/{code} | Resolve barcode/QR → produk/batch/lokasi/dokumen |
| GET | /stocks | Stok di gudang aktif |
| GET/POST | /purchase-orders, /goods-receipts | PO & penerimaan |
| GET/POST | /sales-orders, /deliveries | SO & pengiriman |
| GET/POST | /transfers, /transfers/{id}/send, /transfers/{id}/receive | Transfer |
| GET/POST | /stock-opnames, /stock-opnames/{id}/counts | Opname |
| GET | /approvals/pending | Approval menunggu saya |
| POST | /approvals/{id}/approve, /reject | Keputusan approval |
