<?php

namespace App\Enums;

/**
 * Status stock opname. Fase 3: draft -> in_progress -> posted | cancelled.
 * pending_approval -> approved lewat ApprovalService; posting tetap aksi terpisah (StockOpnameService::post).
 */
enum OpnameStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InProgress => 'Berlangsung',
            self::PendingApproval => 'Menunggu Approval',
            self::Approved => 'Disetujui',
            self::Posted => 'Diposting',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function variant(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::InProgress, self::Approved => 'progress',
            self::PendingApproval => 'pending',
            self::Posted => 'approved',
            self::Cancelled => 'rejected',
        };
    }

    /** Status yang membekukan transaksi gudang bila opname dibuat dengan freeze. */
    public static function freezing(): array
    {
        return [self::InProgress, self::PendingApproval, self::Approved];
    }
}
