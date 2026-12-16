<?php

namespace App\Enums;

/** Alasan Stok Masuk / Keluar manual (docs/features.md §3). */
enum StockReason: string
{
    // Masuk
    case Opening = 'opening';
    case CustomerReturn = 'customer_return';
    case AdjustmentIn = 'adjustment_in';
    case OtherIn = 'other_in';
    // Keluar
    case Damaged = 'damaged';
    case Expired = 'expired';
    case InternalUse = 'internal_use';
    case AdjustmentOut = 'adjustment_out';
    case OtherOut = 'other_out';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Stok Awal',
            self::CustomerReturn => 'Retur Customer',
            self::AdjustmentIn, self::AdjustmentOut => 'Penyesuaian',
            self::OtherIn, self::OtherOut => 'Lainnya',
            self::Damaged => 'Rusak',
            self::Expired => 'Expired / Pemusnahan',
            self::InternalUse => 'Pemakaian Internal',
        };
    }

    public function direction(): StockDirection
    {
        return match ($this) {
            self::Opening, self::CustomerReturn, self::AdjustmentIn, self::OtherIn => StockDirection::In,
            default => StockDirection::Out,
        };
    }

    public function movementType(): MovementType
    {
        return match ($this) {
            self::Opening => MovementType::Opening,
            self::Damaged, self::Expired => MovementType::WriteOff,
            default => $this->direction() === StockDirection::In ? MovementType::AdjustmentIn : MovementType::AdjustmentOut,
        };
    }
}
