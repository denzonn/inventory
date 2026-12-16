# Skema Database (Inti)

Semua tabel punya `id`, `created_at`, `updated_at`. Tabel dokumen juga punya `created_by`, `updated_by`. Kolom qty `decimal(18,4)`, uang `decimal(18,2)`.

## Organisasi & Akses
| Tabel | Kolom penting |
|---|---|
| branches | code (unik), name, city, phone, address, manager_id (users, nullable), is_active |
| warehouses | branch_id, code (unik), name, address, manager_id (users, nullable), allow_negative_stock, use_locations, is_active |
| locations | warehouse_id, code (rak/bin, unik per gudang), name |
| users | name, email, password, is_active, last_login_at, favorite_reports (json slug laporan favorit; null = default) |
| branch_user | user_id, branch_id |
| warehouse_user | user_id, warehouse_id |
| roles / permissions | dari spatie/laravel-permission |

## Master
| Tabel | Kolom penting |
|---|---|
| categories | parent_id, name, description |
| units | code (PCS, BOX), name |
| products | sku (unik), name, brand, description, image_path (disk public), category_id, base_unit_id, track_batch, track_expiry, min_stock, max_stock, cost_price, sell_price, is_active |
| product_units | product_id, unit_id, conversion (ke base unit) |
| product_barcodes | product_id, unit_id, barcode (unik), type |
| suppliers | code (unik), name, contact_person, phone, email, address, tax_number, payment_term_days, is_active |
| product_supplier | product_id, supplier_id, last_price, last_purchased_at — unik (product_id, supplier_id) |
| customers | code (unik), name, contact_person, phone, email, address, city, tax_number, is_active |

## Stok
| Tabel | Kolom penting |
|---|---|
| batches | product_id, batch_no, expired_at, supplier_id (nullable) — unik (product_id, batch_no) |
| stock_balances | warehouse_id, product_id, batch_id (nullable), location_id (nullable), dimension_key (unik, `{gudang}:{produk}:{batch atau 0}:{lokasi atau 0}`), qty_on_hand, qty_reserved |
| stock_movements | warehouse_id, product_id, batch_id, location_id, qty (+/-), unit_cost (per satuan dasar), type (enum), reference_type, reference_id, balance_after, notes, user_id, moved_at — **immutable** |

`type` movement (`App\Enums\MovementType`): `opening`, `purchase_receipt`, `sales_delivery`, `transfer_out`, `transfer_in`, `adjustment_in`, `adjustment_out`, `opname`, `write_off`.

- Semua qty stok dalam **satuan dasar** produk. Dokumen boleh pakai satuan turunan (item menyimpan `unit_id` + `conversion`).
- `dimension_key` ada karena index unik MySQL menganggap NULL selalu berbeda; kunci ini menjamin satu baris saldo per kombinasi (dibuat via `insertOrIgnore`).
- `balance_after` = total on hand produk di gudang itu (semua batch/lokasi) setelah movement.
- Produk `track_expiry` tanpa `track_batch` tetap disimpan per batch; nomor batch otomatis `EXP-YYYYMMDD`.
- Nilai stok di Posisi Stok = qty × `products.cost_price` (belum rata-rata tertimbang).

## Dokumen
Pola sama untuk semua dokumen: header + items.

| Tabel | Kolom penting |
|---|---|
| purchase_orders | number (PO/…), branch_id, warehouse_id (gudang tujuan), supplier_id, order_date, expected_date, status (`App\Enums\PurchaseOrderStatus`: draft → pending_approval (Fase 5) → approved → sent → partially_received → received → closed / cancelled), tax_enabled, gross, discount, tax, total, notes, approved_at, approved_by, sent_at, closed_at, created_by, updated_by |
| purchase_order_items | purchase_order_id, product_id, unit_id, conversion, qty, qty_received (dalam unit_id), price (per unit_id), discount_percent, subtotal (setelah diskon) |
| goods_receipts | number (GR/…), purchase_order_id, warehouse_id, received_at, supplier_delivery_no, photo_path, status (selalu `posted`), notes, created_by |
| goods_receipt_items | goods_receipt_id, purchase_order_item_id, product_id, batch_id, batch_no, expired_at, location_id, qty (unit PO; satu baris per split batch) |
| sales_orders | number (SO/…), branch_id, warehouse_id (gudang asal), customer_id, order_date, ship_date, ship_address, status (`App\Enums\SalesOrderStatus`: draft → pending_approval (Fase 5) → approved → picking → partially_delivered → delivered → closed / cancelled), tax_enabled, gross, discount, tax, total, notes, approved_at, approved_by, picking_at, closed_at, created_by, updated_by |
| sales_order_items | sales_order_id, product_id, unit_id, conversion, qty, qty_delivered (dalam unit_id), price, discount_percent, subtotal |
| deliveries | number (SJ/…), sales_order_id, warehouse_id, delivered_at, status (selalu `posted`), notes, created_by |
| delivery_items | delivery_id, sales_order_item_id, product_id, batch_id, qty (unit SO; satu baris per batch aktual) |
| transfers | number (TRF/…), from_warehouse_id, to_warehouse_id, date, status (`App\Enums\TransferStatus`: draft → in_transit → received / cancelled), notes, sent_at, sent_by, received_at, received_by, created_by, updated_by |
| transfer_items | transfer_id, product_id, unit_id, conversion, batch_id (draft: pilihan / null = FEFO; setelah kirim: batch aktual, baris dipecah per batch), qty_sent, qty_received (null sampai diterima), notes (wajib bila ada selisih) |
| stock_adjustments | number (SM/… atau SK/…), direction (`in` = Stok Masuk, `out` = Stok Keluar), warehouse_id, date, reason (`App\Enums\StockReason`), status (`App\Enums\DocumentStatus`), notes, photo_path (bukti stok keluar), posted_at, posted_by |
| stock_adjustment_items | stock_adjustment_id, product_id, unit_id, conversion, qty (positif, dalam unit_id), unit_cost (masuk), batch_id (keluar: dipilih / null = FEFO; masuk: terisi saat posting), batch_no + expired_at (masuk), location_id |
| stock_opnames | number (OPN/…), warehouse_id, scope (`App\Enums\OpnameScope`: all/category/location), scope_ids (json), freeze, counter_ids (json user id), status (`App\Enums\OpnameStatus`: draft → in_progress → posted / cancelled), notes, snapshot_at, posted_at, posted_by, created_by, updated_by |
| stock_opname_items | stock_opname_id, product_id, batch_id, location_id, qty_system (snapshot), unit_cost, qty_counted, qty_diff, counted_by, counted_at, counted_via (web/mobile), notes |
| document_sequences | prefix, branch_code, year, month, last_number — unik (prefix, branch_code, year, month). Reset bulanan (default) atau tahunan (`settings.document_reset = yearly`, baris dengan month = 0). Nomor tetap memuat bulan; nomor berikutnya = max(urutan bulan ini, urutan tahunan) + 1 sehingga mengganti mode tidak pernah menghasilkan nomor dobel |

PO & SO: total dihitung ulang di server (bcmath, pembulatan half-up 2 desimal): `subtotal = qty × price − diskon%`, `gross = Σ qty × price`, `discount = Σ diskon`, `tax = (gross − discount) × setting('tax_rate')%` (Pengaturan Umum; default `config('inventory.tax_rate')`, env `INVENTORY_TAX_RATE`, 11) bila `tax_enabled`, `total = gross − discount + tax`. Penerimaan PO meng-update `product_supplier.last_price` (harga per satuan dasar) & `last_purchased_at`. Reservasi SO disimpan di `stock_balances.qty_reserved` baris tanpa batch/lokasi (level produk), sebesar sisa qty belum dikirim × konversi.

Stok Masuk & Stok Keluar manual memakai **satu tabel** `stock_adjustments` dengan kolom `direction` (header & alur sama, beda hanya kolom item yang dipakai). Status: `draft → pending_approval → approved → posted` / `cancelled` (posting otomatis saat approval level terakhir).

## Approval
| Tabel | Kolom penting |
|---|---|
| approval_rules | document_type (`App\Enums\ApprovalDocumentType`: purchase_order, sales_order, transfer, stock_opname, stock_in, stock_out), branch_id (nullable = semua), min_amount (eksklusif; 0 = mulai dari 0), max_amount (inklusif, nullable = tak terbatas), is_active |
| approval_rule_steps | approval_rule_id, level (unik per rule), role_id / user_id (salah satu) |
| approvals | approvable_type, approvable_id, document_type, warehouse_id, amount (nilai saat diajukan), approval_rule_id, round (pengajuan ke-n), level, role_id / user_id (salinan step), requested_by, approver_id, status (`App\Enums\ApprovalStatus`: waiting → pending → approved / rejected), notes, decided_at |

Satu baris per level per pengajuan dibuat saat submit (level 1 `pending`, sisanya `waiting`) sehingga perubahan aturan tidak memengaruhi dokumen yang sedang berjalan. Tanpa aturan yang cocok → satu baris `approved` dengan catatan sistem (disetujui otomatis). Reject menghapus level `waiting` ronde itu; batal dokumen menghapus baris pending/waiting.

## Lain-lain
| Tabel | Kolom penting |
|---|---|
| activity_log | dari spatie/laravel-activitylog; `properties.ip` & `properties.device` (web/mobile) diisi otomatis, `event` diisi juga untuk log manual (lihat architecture.md) |
| notifications | bawaan Laravel (`App\Notifications\ApprovalNotification`, data: event, title, message, url, icon, tone) |
| settings | key (PK), value — Pengaturan Umum: company_name, company_address, company_npwp, company_logo (path disk public), document_reset (monthly/yearly), issue_method (fefo/fifo), expiry_alert_days, default_allow_negative_stock, tax_rate, notify_approval_email. Tanpa baris = default `App\Models\Setting::defaults()` |
| personal_access_tokens | bawaan Sanctum (mobile) |

## Index Penting
- `stock_movements (warehouse_id, product_id, moved_at)` — kartu stok
- `stock_balances.dimension_key` unik + index `(warehouse_id, product_id, batch_id, location_id)`
- `batches (expired_at)` — alert expired
- `{dokumen} (branch_id, status, created_at)` — listing & dashboard
