<?php

namespace App\Enums;

/**
 * Status transfer antar gudang. Fase 3: draft -> in_transit -> received | cancelled (draft langsung dikirim).
 * Fase 5 menyisipkan pending_approval -> approved sebelum in_transit (lihat TransferService::send).
 */
enum TransferStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case InTransit = 'in_transit';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Menunggu Approval',
            self::Approved => 'Disetujui',
            self::InTransit => 'Dalam Perjalanan',
            self::Received => 'Diterima',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Variant <x-status-badge> (inventra_transfer_gudang.html). */
    public function variant(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::PendingApproval => 'pending',
            self::Approved, self::InTransit => 'progress',
            self::Received => 'approved',
            self::Cancelled => 'rejected',
        };
    }

    /** Kelas chip jumlah di tab status. */
    public function chipClass(): string
    {
        return match ($this) {
            self::Draft, self::Cancelled => 'bg-surface-container text-on-surface-variant',
            self::PendingApproval => 'bg-status-pending-bg text-status-pending',
            self::Approved, self::InTransit => 'bg-status-progress-bg text-status-progress',
            self::Received => 'bg-status-approved-bg text-status-approved',
        };
    }
}
