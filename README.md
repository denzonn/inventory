# Inventra — Inventory Multi Cabang & Gudang

Backend + web: Laravel 12, Blade, Tailwind CSS. Mobile: Flutter (Dart) di `mobile/` (Fase 7).

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # DB MySQL: inventory (root, tanpa password)
php artisan migrate --seed
php artisan storage:link                            # foto produk, bukti dokumen, logo perusahaan
composer run dev
```

Login demo (seeder untuk development saja), password `password`:
`super-admin@inventra.test`, `manager-cabang@inventra.test`, `admin-gudang@inventra.test`, `purchasing@inventra.test`, `sales@inventra.test`, `staff-gudang@inventra.test`.

Fitur web: master data (cabang, gudang & lokasi rak, produk multi satuan & barcode, kategori, supplier, customer), stok masuk/keluar, posisi & kartu stok, transfer antar gudang, stock opname, batch & expired (FEFO), cetak label barcode/QR, purchase order & penerimaan, sales order & pengiriman, approval bertingkat, dashboard, laporan (Excel/PDF), audit log, pengaturan umum.

Dokumentasi: [CLAUDE.md](CLAUDE.md) dan folder [docs/](docs/).
