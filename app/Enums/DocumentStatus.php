<?php

namespace App\Enums;

/**
 * Status dokumen stok. Fase 2: draft -> posted | cancelled.
 * pending_approval -> approved lewat ApprovalService; posting otomatis saat level terakhir disetujui.
 */
enum DocumentStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Menunggu Approval',
            self::Approved => 'Disetujui',
            self::Posted => 'Diposting',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Variant komponen <x-status-badge>. */
    public function variant(): string
    {
        return match ($this) {
            self::Draft, self::Cancelled => 'draft',
            self::PendingApproval => 'pending',
            self::Approved => 'progress',
            self::Posted => 'approved',
        };
    }
}
