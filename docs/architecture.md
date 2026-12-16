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
| Barcode/QR | picqer/php-barcode-generator, simplesoftwareio/simple-qrcode | Generate label di server |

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

```php
// Semua dokumen (GR, delivery, transfer, opname) memanggil ini
StockService::move(
    warehouseId, productId, batchId, qty /* +/- */,
    type /* enum MovementType */, reference /* model dokumen */
);
```

Di dalamnya: `DB::transaction` → `lockForUpdate` baris `stock_balances` → validasi stok minus → insert `stock_movements` → update `stock_balances`.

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
