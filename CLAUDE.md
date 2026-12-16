# CLAUDE.md

Panduan untuk Claude Code saat bekerja di repo ini.

## Proyek

Aplikasi **Inventory multi cabang & multi gudang**. Satu backend Laravel melayani:
- **Web** (admin/back-office) — Laravel + Blade + Tailwind CSS.
- **Mobile** (Flutter + Dart, Android dulu) — operasional gudang: scan barcode/QR, terima barang, picking, transfer, stock opname. Mengakses backend lewat REST API `/api/v1`.

Dokumen detail ada di [docs/](docs/):
- [docs/roadmap.md](docs/roadmap.md) — fase & urutan pengerjaan
- [docs/features.md](docs/features.md) — spesifikasi & aturan bisnis per fitur
- [docs/architecture.md](docs/architecture.md) — stack, struktur folder, konvensi API
- [docs/database.md](docs/database.md) — skema tabel inti

Baca dokumen yang relevan sebelum mengerjakan fitur. Jika keputusan berubah, update dokumennya di commit yang sama.

## Stack

- PHP 8.3, Laravel 12, MySQL 8 (Laragon), Sanctum (token API untuk mobile)
- Web: Laravel Blade + Tailwind CSS (Vite)
- Mobile: Flutter + Dart (folder `mobile/`)
- Test: Pest

## Perintah

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # DB MySQL: inventory (root, tanpa password)
php artisan migrate --seed   # user demo: {role}@inventra.test / password (mis. super-admin@inventra.test)
composer run dev          # server + vite + queue
php artisan test          # semua test
php artisan test --filter=StockMovement
./vendor/bin/pint         # format kode

# Mobile (di folder mobile/)
flutter pub get
flutter run
flutter test
```

## Aturan Inti (WAJIB)

1. **Stok hanya berubah lewat `StockService`.** Jangan pernah `update` kolom qty di `stock_balances` langsung dari controller/model. Setiap perubahan stok = 1 baris di `stock_movements` (ledger) + update `stock_balances` dalam **satu DB transaction** dengan `lockForUpdate()`.
2. **Ledger immutable.** `stock_movements` tidak pernah di-update/delete. Koreksi = movement baru (adjustment/reversal).
3. **Stok tidak boleh minus** kecuali setting gudang mengizinkan.
4. **Scope data per cabang.** Semua query data transaksi wajib difilter berdasarkan cabang/gudang yang boleh diakses user (global scope / policy). Jangan bocorkan data antar cabang.
5. **Dokumen bernomor & berstatus.** PO, SO, Transfer, Opname, dll. punya nomor unik (mis. `PO/JKT/2026/12/0001`) dan status (state machine). Dokumen yang sudah `posted`/`approved` tidak bisa diedit — hanya dibatalkan dengan dokumen pembalik.
6. **Logika bisnis di `app/Services` / `app/Actions`**, bukan di controller. Web dan API memanggil service yang sama.
7. **API response konsisten** (lihat architecture.md). API untuk mobile diberi versi `/api/v1`; jangan buat breaking change tanpa versi baru.
8. Qty pakai `decimal(18,4)`, uang pakai `decimal(18,2)`. Jangan pakai float.
9. Setiap fitur yang menyentuh stok wajib punya Feature test.

## Konvensi

- Nama tabel/kolom/kode: bahasa Inggris. Label UI & dokumen: bahasa Indonesia.
- Enum status pakai PHP backed enum di `app/Enums`.
- Migrasi: satu tabel per file, foreign key eksplisit.
- Semua aksi penting dicatat di audit log (siapa, kapan, apa).

## UI Web (WAJIB)

Desain final ada di [public/html/](public/html/) (hasil Stitch). **Tampilan harus sama persis** dengan file HTML-nya:
- Salin markup & kelas Tailwind dari file desain ke Blade, lalu ganti data dummy dengan data asli (loop, `old()`, error validasi, pagination). Jangan mendesain ulang, jangan ganti kelas/warna/spacing.
- Token desain (warna `primary`, `surface`, `status-*`, font `text-headline-lg`, `text-label-sm`, dll.) sudah ada di [resources/css/app.css](resources/css/app.css). Kelas `ms-14/16/18/20` = ukuran ikon Material Symbols.
- App shell (sidebar + header) sudah ada di [layouts/app.blade.php](resources/views/layouts/app.blade.php). Halaman cukup `@extends('layouts.app', ['title' => ...])` dan isi `@section('content')` dengan isi `<main>` dari desain (mulai dari breadcrumb/page header). Script khusus halaman lewat `@push('scripts')`.
- Menu sidebar aktif otomatis jika route dengan nama yang ditentukan di layout terdaftar (mis. `products.index`). Pakai nama route itu.
- Interaktivitas (tab, modal, drawer, tambah baris item) pakai vanilla JS, mengikuti `<script>` di file desain. Jangan tambah framework JS. Grafik = HTML/CSS/SVG seperti desain.
- Elemen yang dipakai di 2+ halaman (badge status, page header + breadcrumb, KPI card, pagination) dijadikan Blade component di `resources/views/components/`.
- Halaman tanpa desain (mis. list Stok Masuk, list Penerimaan, list Pengiriman): ikuti pola halaman list yang paling mirip (mis. `inventra_purchase_order.html`).

| Halaman | File desain |
|---|---|
| Login | inventra_masuk.html |
| Dashboard | inventra_dashboard.html |
| Cabang / Gudang / Produk / Customer / Supplier | inventra_master_cabang / _gudang / _produk / _customer / _supplier.html |
| Tambah/Edit Produk | inventra_tambah_produk.html |
| Detail Supplier | inventra_detail_supplier.html |
| Kategori & Satuan | inventra_kategori_satuan.html |
| Posisi Stok / Kartu Stok | inventra_posisi_stok / inventra_kartu_stok.html |
| Stok Masuk / Keluar (form) | inventra_stok_masuk_baru / inventra_stok_keluar_baru.html |
| Transfer (list / detail) | inventra_transfer_gudang / inventra_detail_transfer_*.html |
| Stock Opname (list / detail) | inventra_stock_opname / inventra_opname_*.html |
| Monitoring Expired / Cetak Label | inventra_monitoring_expired / inventra_cetak_label.html |
| PO (list / form / detail) | inventra_purchase_order / inventra_buat_purchase_order / inventra_detail_po_*.html |
| Penerimaan Barang | inventra_penerimaan_barang.html |
| SO (list / form / detail) | inventra_sales_order / inventra_buat_sales_order / inventra_detail_so_*.html |
| Approval / Aturan Approval | inventra_approval / inventra_aturan_approval.html |
| Laporan (hub / mutasi stok) | inventra_laporan / inventra_laporan_mutasi_stok.html |
| Pengguna & Role / Audit Log / Pengaturan Umum | inventra_pengguna_role / inventra_audit_log / inventra_pengaturan_umum.html |
