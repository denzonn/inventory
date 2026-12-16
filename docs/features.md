# Spesifikasi Fitur

Aturan bisnis per fitur. Platform: **W** = web, **M** = mobile.

## 1. Multi Cabang (W)
- Hierarki: **Perusahaan → Cabang → Gudang → Lokasi (rak/bin, opsional)**.
- User di-assign ke satu/lebih cabang. User hanya melihat data cabang yang diizinkan; role `super-admin` melihat semua.
- Laporan bisa per cabang atau konsolidasi.
- Kode cabang dipakai di nomor dokumen (`PO/JKT/2026/12/0001`).

## 2. Multi Gudang (W, M)
- Setiap gudang milik satu cabang.
- Setting gudang: izinkan stok minus (default: tidak), pakai lokasi rak (ya/tidak).
- Mobile: user memilih **gudang aktif** setelah login; semua transaksi mobile memakai gudang tersebut.

## 3. Stock Masuk / Keluar (W, M)
- Sumber stok masuk: penerimaan PO, transfer masuk, adjustment plus, stok awal, retur.
- Sumber stok keluar: pengiriman SO, transfer keluar, adjustment minus, barang rusak/expired.
- Stok masuk/keluar manual wajib memilih **alasan** dan bisa butuh approval (setting).
- Setiap movement mencatat: produk, gudang, batch, expired, qty (+/-), harga pokok, dokumen referensi, user, waktu.

## 4. Transfer Antar Gudang (W, M)
- Bisa antar gudang dalam satu cabang maupun antar cabang.
- Status: `draft → pending_approval → approved → in_transit → received` (atau `cancelled`).
- Saat **kirim**: stok gudang asal berkurang, masuk ke status in-transit.
- Saat **terima**: stok gudang tujuan bertambah sesuai qty diterima. Jika qty terima ≠ qty kirim → catat selisih, butuh penjelasan.
- Batch & expired ikut terbawa.

## 5. Barcode (W, M)
- Produk punya satu/lebih barcode (EAN-13, Code128). Barcode bisa per satuan (pcs vs dus).
- Jika produk belum punya barcode, sistem generate barcode internal.
- Cetak label barcode (pilih ukuran label & jumlah).
- Mobile: scan barcode → tampil produk & stok di gudang aktif; dipakai di semua form transaksi.

## 6. QR Code (W, M)
- QR untuk: **batch** (isi: produk + batch + expired), **lokasi rak**, **dokumen** (PO/transfer/surat jalan → buka dokumen di mobile).
- Format isi QR: `INV:{type}:{id}` (mis. `INV:BATCH:123`) agar bisa dibedakan dari barcode produk.

## 7. Stock Opname (W, M)
- Buat sesi opname per gudang (semua produk atau per kategori/lokasi).
- Saat sesi dimulai: **snapshot** qty sistem. Opsi freeze transaksi gudang selama opname.
- Input qty fisik (web atau scan di mobile, bisa beberapa penghitung).
- Sistem hitung selisih per produk/batch. Selisih diposting sebagai **adjustment** setelah approval.
- Mobile mendukung offline: data hitung disimpan lokal, sinkron ke server.

## 8. Expired Date (W, M)
- Aktif per produk (`track_expiry`). Jika aktif, expired wajib diisi saat stok masuk.
- Pengeluaran stok memakai **FEFO** (expired terdekat dulu) sebagai saran default; user boleh pilih batch lain.
- Batch yang sudah expired tidak bisa dikeluarkan untuk penjualan (hanya pemusnahan/retur).
- Alert: barang expired dalam N hari (setting, default 30) di dashboard & notifikasi.

## 9. Batch Number (W, M)
- Aktif per produk (`track_batch`). Jika aktif, batch wajib saat stok masuk & keluar.
- Stok dihitung per kombinasi **produk + gudang + batch**.
- Traceability: dari batch bisa dilacak asal supplier/PO dan ke customer/SO mana keluar.

## 10. Supplier (W)
- Data: kode, nama, kontak, alamat, NPWP, termin pembayaran, status aktif.
- Daftar produk yang disuplai + harga beli terakhir.
- Riwayat PO per supplier.

## 11. Purchase Order (W, M-terima)
- Status: `draft → pending_approval → approved → sent → partially_received → received → closed` (atau `cancelled`).
- PO dibuat per cabang, gudang tujuan dipilih.
- Penerimaan (Goods Receipt) bisa bertahap; tiap penerimaan input batch/expired dan menambah stok.
- PO yang sudah `approved` tidak bisa diedit; harus dibatalkan & dibuat ulang (atau revisi bernomor).

## 12. Sales Order (W, M-picking)
- Status: `draft → pending_approval → approved → picking → partially_delivered → delivered → closed` (atau `cancelled`).
- Saat approved: stok **direservasi** (stok tersedia = on hand − reserved).
- Pengiriman (Delivery) mengurangi stok dan menghasilkan surat jalan.
- Cek stok tersedia sebelum approval.

## 13. Approval (W, M)
- Generik untuk dokumen: PO, SO, Transfer, Adjustment/Opname, Stok keluar manual.
- Aturan approval dikonfigurasi per tipe dokumen + cabang + range nominal; bisa multi-level berurutan.
- Nilai pembanding per tipe: total PO/SO; nilai pokok barang untuk transfer & stok masuk/keluar; nilai absolut selisih untuk opname. Range: lebih dari min s/d max (min 0 = mulai 0). Tanpa aturan yang cocok → disetujui otomatis (tercatat).
- Approver: role atau user tertentu per level, harus punya akses cabang/gudang dokumen dan bukan pengaju (kecuali super-admin).
- Approve / reject (wajib alasan). Reject → dokumen kembali ke `draft` (opname: kembali ke penghitungan) dan bisa diajukan ulang.
- Efek level terakhir: SO mereservasi stok, stok masuk/keluar langsung terposting; transfer dikirim & opname diposting sebagai aksi terpisah setelah disetujui.
- Notifikasi ke approver berikutnya (in-app, email, push mobile).
- Semua keputusan tercatat (siapa, kapan, catatan).

## 14. Dashboard (W, M-ringkas)
- KPI: nilai persediaan (qty × harga pokok, % vs akhir bulan lalu), jumlah SKU ber-stok, stok di bawah minimum (per gudang + produk), batch akan expired ≤ N hari (Pengaturan Umum), PO outstanding (disetujui/terkirim/diterima sebagian), SO outstanding (menunggu approval s/d dikirim sebagian), approval menunggu saya (tombol Tinjau → inbox).
- Grafik: mutasi masuk vs keluar (rentang tanggal, default 30 hari, 10 interval), nilai stok per gudang (donat).
- Tabel stok menipis (tombol "Buat PO" mengisi PO dengan qty s/d stok maksimum) & segera expired.
- Filter cabang/gudang sesuai akses user (default konteks header).

## 15. Laporan (W)
| Laporan | Isi |
|---|---|
| Posisi stok | Qty on hand / reserved / available per produk per gudang |
| Kartu stok | Riwayat movement produk + saldo berjalan |
| Mutasi stok | Rekap masuk/keluar per periode |
| Stok per batch & expired | Termasuk yang akan/sudah expired |
| Nilai persediaan | Qty × harga pokok |
| Pembelian | PO, penerimaan, outstanding per supplier |
| Penjualan | SO, pengiriman, outstanding per customer |
| Transfer | Transfer per periode, in-transit, selisih |
| Hasil opname | Selisih & nilai selisih per sesi |
| Stok minimum | Produk yang perlu di-reorder |

Semua laporan bisa difilter (cabang, gudang, periode, kategori; produk/supplier/customer bila relevan), punya baris total, di-export Excel/PDF (`laporan.export`) dan dicetak. Nilai pembelian/penjualan sebelum PPN; outstanding hanya dokumen yang masih berjalan. Laporan favorit disimpan per user (default: Posisi Stok, Nilai Persediaan, Penjualan).

## 16. Pengaturan Umum & Audit Log (W)
- Pengaturan Umum (`pengaturan.view` / `pengaturan.update`): perusahaan (nama, alamat, NPWP, logo → kop PDF), penomoran dokumen (format per tipe, reset bulanan/tahunan), persediaan (metode keluar default FEFO/FIFO, hari peringatan expired, default izinkan stok minus untuk gudang baru, tarif PPN), notifikasi (email approval on/off; in-app selalu aktif), perangkat mobile (info, Fase 7).
- Audit Log (`pengaturan.view`): semua activity log, filter user/modul/aksi/rentang tanggal, detail sebelum → sesudah, IP & perangkat (web/mobile).

## Role Default
| Role | Akses |
|---|---|
| Super Admin | Semua cabang, semua fitur, setting |
| Manager Cabang | Semua fitur di cabangnya, approver |
| Admin Gudang | Transaksi stok, transfer, opname di gudangnya |
| Purchasing | Supplier, PO |
| Sales | Customer, SO |
| Staff Gudang (mobile) | Scan, terima barang, picking, opname |
