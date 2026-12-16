<?php

namespace App\Enums;

/**
 * Status PO: draft -> pending_approval -> approved -> sent -> partially_received -> received -> closed | cancelled.
 * Fase 4: draft langsung disetujui (PurchaseOrderService::approve); Fase 5 menyisipkan pending_approval.
 */
enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Sent = 'sent';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Menunggu Approval',
            self::Approved => 'Disetujui',
            self::Sent => 'Terkirim ke Supplier',
            self::PartiallyReceived => 'Diterima Sebagian',
            self::Received => 'Diterima Penuh',
            self::Closed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Variant <x-status-badge> (inventra_purchase_order.html). */
    public function variant(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::PendingApproval, self::PartiallyReceived => 'pending',
            self::Approved => 'secondary',
            self::Sent => 'progress',
            self::Received, self::Closed => 'approved',
            self::Cancelled => 'rejected',
        };
    }

    /** Barang boleh diterima (GR). */
    public function receivable(): bool
    {
        return in_array($this, [self::Approved, self::Sent, self::PartiallyReceived], true);
    }

    /** Tab list: [filter status (koma), label, variant chip]. */
    public static function tabs(): array
    {
        return [
            ['draft', 'Draft', 'draft'],
            ['pending_approval', 'Menunggu Approval', 'pending'],
            ['approved', 'Disetujui', 'secondary'],
            ['sent', 'Terkirim ke Supplier', 'progress'],
            ['partially_received', 'Diterima Sebagian', 'pending'],
            ['received,closed', 'Selesai', 'approved'],
            ['cancelled', 'Dibatalkan', 'draft'],
        ];
    }
}
