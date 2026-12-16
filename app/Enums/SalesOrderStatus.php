<?php

namespace App\Enums;

/**
 * Status SO: draft -> pending_approval -> approved (stok direservasi) -> picking -> partially_delivered -> delivered -> closed | cancelled.
 * Fase 4: draft langsung disetujui (SalesOrderService::approve); Fase 5 menyisipkan pending_approval.
 */
enum SalesOrderStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Picking = 'picking';
    case PartiallyDelivered = 'partially_delivered';
    case Delivered = 'delivered';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Menunggu Approval',
            self::Approved => 'Disetujui',
            self::Picking => 'Picking',
            self::PartiallyDelivered => 'Dikirim Sebagian',
            self::Delivered => 'Terkirim',
            self::Closed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function variant(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::PendingApproval, self::PartiallyDelivered => 'pending',
            self::Approved => 'secondary',
            self::Picking => 'progress',
            self::Delivered, self::Closed => 'approved',
            self::Cancelled => 'rejected',
        };
    }

    /** Stok masih direservasi untuk sisa qty & boleh dikirim. */
    public function deliverable(): bool
    {
        return in_array($this, [self::Approved, self::Picking, self::PartiallyDelivered], true);
    }

    public static function tabs(): array
    {
        return [
            ['draft', 'Draft', 'draft'],
            ['pending_approval', 'Menunggu Approval', 'pending'],
            ['approved', 'Disetujui', 'secondary'],
            ['picking', 'Picking', 'progress'],
            ['partially_delivered', 'Dikirim Sebagian', 'pending'],
            ['delivered,closed', 'Terkirim', 'approved'],
            ['cancelled', 'Dibatalkan', 'draft'],
        ];
    }
}
