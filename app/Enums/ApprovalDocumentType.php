<?php

namespace App\Enums;

use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockAdjustment;
use App\Models\StockOpname;
use App\Models\Transfer;
use Illuminate\Database\Eloquent\Model;

/** Tipe dokumen yang melewati approval (approval_rules.document_type, approvals.document_type). */
enum ApprovalDocumentType: string
{
    case PurchaseOrder = 'purchase_order';
    case SalesOrder = 'sales_order';
    case Transfer = 'transfer';
    case StockOpname = 'stock_opname';
    case StockIn = 'stock_in';
    case StockOut = 'stock_out';

    public static function of(Model $doc): self
    {
        return match (true) {
            $doc instanceof PurchaseOrder => self::PurchaseOrder,
            $doc instanceof SalesOrder => self::SalesOrder,
            $doc instanceof Transfer => self::Transfer,
            $doc instanceof StockOpname => self::StockOpname,
            $doc instanceof StockAdjustment => $doc->direction === StockDirection::In ? self::StockIn : self::StockOut,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PurchaseOrder => 'Purchase Order',
            self::SalesOrder => 'Sales Order',
            self::Transfer => 'Transfer Gudang',
            self::StockOpname => 'Stock Opname',
            self::StockIn => 'Stok Masuk',
            self::StockOut => 'Stok Keluar',
        };
    }

    /** Label chip filter & badge inbox (inventra_approval.html). */
    public function short(): string
    {
        return match ($this) {
            self::PurchaseOrder => 'PO',
            self::SalesOrder => 'SO',
            self::Transfer => 'Transfer',
            self::StockOpname => 'Opname',
            self::StockIn => 'Stok Masuk',
            self::StockOut => 'Stok Keluar',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PurchaseOrder => 'bg-primary-container text-on-primary-container',
            self::SalesOrder => 'bg-secondary-container text-on-secondary-container',
            self::Transfer => 'bg-status-progress-bg text-status-progress',
            self::StockOpname => 'bg-status-pending-bg text-status-pending',
            self::StockIn => 'bg-status-approved-bg text-status-approved',
            self::StockOut => 'bg-status-rejected-bg text-status-rejected',
        };
    }

    /** log_name activity log dokumen (sidebar "Aktivitas"). */
    public function logName(): string
    {
        return match ($this) {
            self::PurchaseOrder => 'purchase-order',
            self::SalesOrder => 'sales-order',
            self::Transfer => 'transfer',
            self::StockOpname => 'opname',
            self::StockIn, self::StockOut => 'stock-adjustment',
        };
    }

    /** Status dokumen yang boleh diajukan, sekaligus status kembali saat ditolak. */
    public function draftStatus(): string
    {
        return $this === self::StockOpname ? OpnameStatus::InProgress->value : 'draft';
    }

    /** Gudang acuan akses & cabang aturan: gudang dokumen (transfer = gudang asal). */
    public function warehouseId(Model $doc): int
    {
        return $this === self::Transfer ? $doc->from_warehouse_id : $doc->warehouse_id;
    }
}
