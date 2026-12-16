<?php

namespace App\Enums;

/** Tipe baris ledger stock_movements. */
enum MovementType: string
{
    case Opening = 'opening';
    case PurchaseReceipt = 'purchase_receipt';
    case SalesDelivery = 'sales_delivery';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case Opname = 'opname';
    case WriteOff = 'write_off';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Stok Awal',
            self::PurchaseReceipt => 'Penerimaan PO',
            self::SalesDelivery => 'Pengiriman SO',
            self::TransferOut => 'Transfer Keluar',
            self::TransferIn => 'Transfer Masuk',
            self::AdjustmentIn => 'Penyesuaian Masuk',
            self::AdjustmentOut => 'Penyesuaian Keluar',
            self::Opname => 'Opname',
            self::WriteOff => 'Pemusnahan',
        };
    }

    /** Kelas badge di Kartu Stok (inventra_kartu_stok.html). */
    public function badgeClass(): string
    {
        return match ($this) {
            self::PurchaseReceipt, self::Opening => 'bg-status-approved-bg text-status-approved',
            self::SalesDelivery => 'bg-status-progress-bg text-status-progress',
            self::TransferOut => 'bg-status-pending-bg text-status-pending',
            self::TransferIn => 'bg-secondary-container text-on-secondary-container',
            self::Opname => 'bg-status-draft-bg text-status-draft',
            self::WriteOff => 'bg-status-rejected-bg text-status-rejected',
            self::AdjustmentIn, self::AdjustmentOut => 'bg-primary-container text-on-primary-container',
        };
    }

    /** Batch yang sudah expired hanya boleh keluar untuk pemusnahan, opname, atau dipindah (mis. ke gudang karantina). */
    public function allowsExpiredOut(): bool
    {
        return in_array($this, [self::WriteOff, self::Opname, self::TransferOut], true);
    }
}
