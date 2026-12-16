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
