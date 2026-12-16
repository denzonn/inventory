# Roadmap

Urutan disusun berdasarkan dependensi: fondasi data & ledger stok dulu, dokumen transaksi setelahnya, mobile mulai saat API inti stabil. Centang `[x]` saat selesai.

## Fase 0 — Setup
- [x] Install Laravel 12, Sanctum, Tailwind CSS, Pest
- [x] Auth web (login/logout, reset password)
- [x] Role & permission (spatie/laravel-permission)
- [x] Audit log (spatie/laravel-activitylog)
- [x] Layout admin dasar + seeder data demo
- [x] Penomoran dokumen otomatis (`DocumentNumberService`)

## Fase 1 — Master Data
- [x] Perusahaan & **Multi Cabang** (branch)
- [x] **Multi Gudang** per cabang + lokasi/rak (opsional per gudang)
- [x] User ↔ akses cabang/gudang
- [x] Kategori, satuan (UoM) + konversi satuan
- [x] Produk: SKU, **barcode**, flag `track_batch`, `track_expiry`, min/max stok
- [x] **Supplier**
- [x] Customer
- [x] Import master via Excel

## Fase 2 — Inti Stok (Ledger)
- [x] `StockService` + tabel `stock_movements` & `stock_balances`
- [x] **Stock masuk** (manual / penerimaan)
- [x] **Stock keluar** (manual / pengeluaran)
- [x] **Batch number** & **expired date** di setiap movement
- [x] Strategi pengeluaran FEFO (expired terdekat dulu), fallback FIFO
- [x] Kartu stok (riwayat per produk per gudang)
- [x] Feature test: concurrency, stok minus, batch

## Fase 3 — Pergerakan Antar Gudang & Opname
- [x] **Transfer antar gudang** (termasuk antar cabang): draft → kirim (in-transit) → terima
- [x] Selisih terima transfer
- [x] **Stock opname**: buat sesi, freeze/snapshot, input hitung, selisih, posting adjustment
- [x] Generate & cetak label **barcode** produk
- [x] Generate & cetak label **QR code** (batch, lokasi rak, dokumen)
- [x] **Monitoring Expired** (bucket expired / ≤ N hari / pantau / aman, filter, export, aksi Transfer / Buat Pemusnahan); N dari Pengaturan Umum `expiry_alert_days` (Fase 6; default `config/inventory.php`, env `INVENTORY_EXPIRY_ALERT_DAYS`, 30)

## Fase 4 — Pembelian & Penjualan
- [x] **Purchase Order**: draft → approval → dikirim ke supplier → diterima sebagian/penuh → selesai (approval bertingkat via Fase 5)
- [x] Goods Receipt (penerimaan barang dari PO, input batch/expired, lokasi rak, split batch, foto surat jalan supplier)
- [x] **Sales Order**: draft → approval → picking → dikirim → selesai (approval via Fase 5)
- [x] Delivery / surat jalan (stok keluar dari SO, FEFO default, batch expired ditolak)
- [x] Reservasi stok saat SO di-approve (dilepas saat batal/tutup)
- [x] Cetak PDF dokumen (PO + kirim email ke supplier, picking list, surat jalan, transfer)

## Fase 5 — Approval
- [x] **Approval** workflow generik (PO, SO, transfer, opname, stok masuk/keluar) + inbox Approval (Menunggu Saya / Sudah Saya Proses / Semua)
- [x] Aturan approval per cabang & per nominal (mis. PO > 10 jt butuh 2 level) — halaman Aturan Approval
- [x] Notifikasi (in-app + email) untuk approver & pengaju
- [x] Riwayat approval di setiap dokumen

## Fase 6 — Dashboard & Laporan
- [x] **Dashboard**: nilai persediaan (+% vs bulan lalu), total SKU, stok di bawah minimum, akan expired ≤ N hari, grafik masuk vs keluar, nilai per gudang, approval menunggu saya, PO/SO outstanding, stok menipis ("Buat PO" prefill), segera expired
- [x] **Laporan**: hub + favorit per user; posisi stok & kartu stok (halaman Fase 2), mutasi stok, stok per batch/expired, nilai persediaan, stok minimum, pembelian, penjualan, transfer, hasil opname
- [x] Filter per cabang/gudang/periode/kategori/produk/supplier/customer, baris total
- [x] Export Excel & PDF + tampilan cetak
- [x] **Audit Log** (filter user/modul/aksi/tanggal, diff sebelum → sesudah, IP & perangkat)
- [x] **Pengaturan Umum** (tabel `settings`): perusahaan (kop PDF), penomoran (reset bulanan/tahunan), persediaan (FEFO/FIFO, hari peringatan expired, default stok minus gudang baru, PPN), notifikasi email approval, info perangkat mobile

## Fase 7 — API & Aplikasi Mobile
- [ ] API `/api/v1` (Sanctum token): auth, master lookup, stok, dokumen
- [ ] Dokumentasi API (OpenAPI / Postman collection)
- [ ] Setup project Flutter (Dart) di `mobile/`
- [ ] Flutter app: login, pilih gudang aktif
- [ ] Scan **barcode/QR** via kamera → info produk & stok
- [ ] Penerimaan barang (GR dari PO)
- [ ] Picking & pengiriman SO
- [ ] Kirim/terima transfer
- [ ] Stock opname via scan
- [ ] Approval dari mobile + push notification (FCM)
- [ ] Mode offline untuk opname (sinkron saat online)

## Fase 8 — Hardening & Rilis
- [ ] Backup otomatis database
- [ ] Optimasi query laporan (index, cache)
- [ ] Rate limit API, review keamanan
- [ ] Deploy server production + build APK rilis

## Backlog (nanti, jika dibutuhkan)
- Retur pembelian & retur penjualan
- Integrasi akuntansi
- Multi currency
- Harga beli rata-rata (moving average) vs FIFO costing
- Aplikasi iOS
