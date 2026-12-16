<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ApprovalRuleController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\ExpiryController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductTransferController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockCardController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1');
    Route::get('forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::redirect('/', '/dashboard');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('context', ContextController::class)->name('context.update');

    // Master data: cabang, gudang, lokasi, kategori, satuan, supplier, customer (permission master.*)
    Route::middleware('can:master.view')->group(function () {
        Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
        Route::get('warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
    });
    Route::middleware('can:master.create')->group(function () {
        Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
        Route::post('warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
        Route::post('warehouses/{warehouse}/locations', [LocationController::class, 'store'])->name('warehouses.locations.store');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::post('units', [UnitController::class, 'store'])->name('units.store');
        Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
    });
    Route::middleware('can:master.update')->group(function () {
        Route::put('branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::put('warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('warehouses.update');
        Route::put('warehouses/{warehouse}/locations/{location}', [LocationController::class, 'update'])->scopeBindings()->name('warehouses.locations.update');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::put('units/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    });
    Route::middleware('can:master.delete')->group(function () {
        Route::delete('warehouses/{warehouse}/locations/{location}', [LocationController::class, 'destroy'])->scopeBindings()->name('warehouses.locations.destroy');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::delete('units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');
    });

    // Produk (permission produk.*)
    Route::get('products/export', [ProductTransferController::class, 'export'])->middleware('can:produk.export')->name('products.export');
    Route::post('products/import', [ProductTransferController::class, 'import'])->middleware('can:produk.create')->name('products.import');
    Route::get('products/barcode', [ProductController::class, 'barcode'])->middleware('can:produk.view')->name('products.barcode');
    Route::get('products/sku', [ProductController::class, 'sku'])->middleware('can:produk.create')->name('products.sku');
    Route::get('products', [ProductController::class, 'index'])->middleware('can:produk.view')->name('products.index');
    Route::get('products/create', [ProductController::class, 'create'])->middleware('can:produk.create')->name('products.create');
    Route::post('products', [ProductController::class, 'store'])->middleware('can:produk.create')->name('products.store');
    Route::middleware('can:produk.update')->group(function () {
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
    });

    // Stok (permission stok.*): posisi, kartu stok, Stok Masuk (stock-ins) & Stok Keluar (stock-outs) manual
    Route::middleware('can:stok.view')->group(function () {
        Route::get('stocks', [StockController::class, 'index'])->name('stocks.index');
        Route::get('stocks/products', [StockController::class, 'products'])->name('stocks.products');
        Route::get('stock-cards', [StockCardController::class, 'index'])->name('stock-cards.index');
    });
    Route::middleware('can:stok.export')->group(function () {
        Route::get('stocks/export/{format}', [StockController::class, 'export'])->whereIn('format', ['xlsx', 'pdf'])->name('stocks.export');
        Route::get('stock-cards/export', [StockCardController::class, 'export'])->name('stock-cards.export');
    });
    foreach (['stock-ins', 'stock-outs'] as $prefix) {
        Route::controller(StockAdjustmentController::class)->prefix($prefix)->name("$prefix.")->group(function () {
            Route::get('/', 'index')->middleware('can:stok.view')->name('index');
            Route::middleware('can:stok.create')->group(function () {
                Route::get('create', 'create')->name('create');
                Route::get('row', 'row')->name('row');
                Route::post('/', 'store')->name('store');
                Route::put('{stockAdjustment}', 'update')->name('update');
                Route::post('{stockAdjustment}/submit', 'submit')->name('submit');
            });
            Route::get('{stockAdjustment}', 'show')->middleware('can:stok.view')->name('show');
            Route::middleware('can:stok.update')->group(function () {
                Route::post('{stockAdjustment}/cancel', 'cancel')->name('cancel');
            });
        });
    }

    // Monitoring Expired (stok.*) & Cetak Label (produk.view)
    Route::get('expiry', [ExpiryController::class, 'index'])->middleware('can:stok.view')->name('expiry.index');
    Route::get('expiry/export', [ExpiryController::class, 'export'])->middleware('can:stok.export')->name('expiry.export');
    Route::controller(LabelController::class)->prefix('labels')->name('labels.')->middleware('can:produk.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('preview', 'preview')->name('preview');
        Route::get('print', 'print')->name('print');
        Route::get('pdf', 'pdf')->name('pdf');
        Route::get('search', 'search')->name('search');
    });

    // Transfer Gudang (transfer.*): create = draft & ajukan approval, update = kirim (setelah disetujui)/terima/batal
    Route::controller(TransferController::class)->prefix('transfers')->name('transfers.')->group(function () {
        Route::get('/', 'index')->middleware('can:transfer.view')->name('index');
        Route::middleware('can:transfer.create')->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::put('{transfer}', 'update')->name('update');
            Route::post('{transfer}/submit', 'submit')->name('submit');
        });
        Route::get('{transfer}', 'show')->middleware('can:transfer.view')->name('show');
        Route::get('{transfer}/print', 'print')->middleware('can:transfer.view')->name('print');
        Route::middleware('can:transfer.update')->group(function () {
            Route::post('{transfer}/send', 'send')->name('send');
            Route::post('{transfer}/receive', 'receive')->name('receive');
            Route::post('{transfer}/cancel', 'cancel')->name('cancel');
        });
    });
    // Baris item transfer = baris Stok Keluar (batch FEFO dari gudang asal).
    Route::get('transfer-row', [StockAdjustmentController::class, 'row'])->middleware('can:transfer.create')->name('transfers.row');

    // Stock Opname (opname.*): create = buat sesi & input hitung, update = mulai/posting/batal
    Route::controller(StockOpnameController::class)->prefix('stock-opnames')->name('stock-opnames.')->group(function () {
        Route::get('/', 'index')->middleware('can:opname.view')->name('index');
        Route::post('/', 'store')->middleware('can:opname.create')->name('store');
        Route::get('{stockOpname}', 'show')->middleware('can:opname.view')->name('show');
        Route::post('{stockOpname}/counts', 'count')->middleware('can:opname.create')->name('count');
        Route::middleware('can:opname.update')->group(function () {
            Route::post('{stockOpname}/start', 'start')->name('start');
            Route::post('{stockOpname}/post', 'post')->name('post');
            Route::post('{stockOpname}/cancel', 'cancel')->name('cancel');
        });
    });

    // Purchase Order (purchase-order.*): create = draft & ajukan approval, update = kirim email/tutup/batal (keputusan approval: approvals.*)
    Route::controller(PurchaseOrderController::class)->prefix('purchase-orders')->name('purchase-orders.')->group(function () {
        Route::get('/', 'index')->middleware('can:purchase-order.view')->name('index');
        Route::middleware('can:purchase-order.create')->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{purchaseOrder}/edit', 'edit')->name('edit');
            Route::put('{purchaseOrder}', 'update')->name('update');
            Route::post('{purchaseOrder}/submit', 'submit')->name('submit');
        });
        Route::middleware('can:purchase-order.view')->group(function () {
            Route::get('{purchaseOrder}', 'show')->name('show');
            Route::get('{purchaseOrder}/print', 'print')->name('print');
        });
        Route::middleware('can:purchase-order.update')->group(function () {
            Route::post('{purchaseOrder}/send', 'send')->name('send');
            Route::post('{purchaseOrder}/close', 'close')->name('close');
            Route::post('{purchaseOrder}/cancel', 'cancel')->name('cancel');
        });
    });
    // Penerimaan Barang: lihat = purchase-order.view, posting = stok.create (operasional gudang)
    Route::controller(GoodsReceiptController::class)->prefix('goods-receipts')->name('goods-receipts.')->middleware('can:purchase-order.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->middleware('can:stok.create')->name('create');
        Route::post('/', 'store')->middleware('can:stok.create')->name('store');
        Route::get('{goodsReceipt}', 'show')->name('show');
    });

    // Sales Order (sales-order.*): create = draft & ajukan approval (reservasi saat disetujui), update = picking/tutup/batal
    Route::controller(SalesOrderController::class)->prefix('sales-orders')->name('sales-orders.')->group(function () {
        Route::get('/', 'index')->middleware('can:sales-order.view')->name('index');
        Route::middleware('can:sales-order.create')->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{salesOrder}/edit', 'edit')->name('edit');
            Route::put('{salesOrder}', 'update')->name('update');
            Route::post('{salesOrder}/submit', 'submit')->name('submit');
        });
        Route::middleware('can:sales-order.view')->group(function () {
            Route::get('{salesOrder}', 'show')->name('show');
            Route::get('{salesOrder}/picking-list', 'pickingList')->name('picking-list');
        });
        Route::middleware('can:sales-order.update')->group(function () {
            Route::post('{salesOrder}/picking', 'picking')->name('picking');
            Route::post('{salesOrder}/close', 'close')->name('close');
            Route::post('{salesOrder}/cancel', 'cancel')->name('cancel');
        });
    });
    // Pengiriman / surat jalan: lihat = sales-order.view, posting = stok.create
    Route::middleware('can:sales-order.view')->group(function () {
        Route::get('deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::post('sales-orders/{salesOrder}/deliveries', [DeliveryController::class, 'store'])->middleware('can:stok.create')->name('deliveries.store');
        Route::get('deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');
        Route::get('deliveries/{delivery}/print', [DeliveryController::class, 'print'])->name('deliveries.print');
    });

    // Approval: inbox untuk semua user login (hak memutuskan = step aturan, dicek ApprovalService::canDecide)
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
    // Aturan Approval (pengaturan.*)
    Route::get('approval-rules', [ApprovalRuleController::class, 'index'])->middleware('can:pengaturan.view')->name('approval-rules.index');
    Route::middleware('can:pengaturan.update')->group(function () {
        Route::post('approval-rules', [ApprovalRuleController::class, 'store'])->name('approval-rules.store');
        Route::put('approval-rules/{approvalRule}', [ApprovalRuleController::class, 'update'])->name('approval-rules.update');
        Route::delete('approval-rules/{approvalRule}', [ApprovalRuleController::class, 'destroy'])->name('approval-rules.destroy');
    });

    // Laporan (laporan.*): hub, laporan generik, favorit; export Excel/PDF butuh laporan.export
    Route::controller(ReportController::class)->prefix('reports')->name('reports.')->group(function () {
        Route::middleware('can:laporan.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{report}', 'show')->name('show');
            Route::post('{report}/favorite', 'favorite')->name('favorite');
        });
        Route::get('{report}/export/{format}', 'export')->whereIn('format', ['xlsx', 'pdf'])->middleware('can:laporan.export')->name('export');
    });

    // Audit Log & Pengaturan Umum (pengaturan.*)
    Route::get('audit-logs', AuditLogController::class)->middleware('can:pengaturan.view')->name('audit-logs.index');
    Route::get('settings', [SettingController::class, 'index'])->middleware('can:pengaturan.view')->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->middleware('can:pengaturan.update')->name('settings.update');

    // Notifikasi (dropdown lonceng header)
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');

    // Pengguna & role (permission pengaturan.*)
    Route::get('users', [UserController::class, 'index'])->middleware('can:pengaturan.view')->name('users.index');
    Route::post('users', [UserController::class, 'store'])->middleware('can:pengaturan.create')->name('users.store');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware('can:pengaturan.update')->name('users.update');
    Route::put('users/roles/{role}', [RoleController::class, 'update'])->middleware('can:pengaturan.update')->name('users.roles.update');
});
