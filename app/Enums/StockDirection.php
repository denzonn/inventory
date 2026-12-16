<?php

namespace App\Enums;

/** Arah dokumen stok manual (stock_adjustments.direction): Stok Masuk / Stok Keluar. */
enum StockDirection: string
{
    case In = 'in';
    case Out = 'out';

    /** Arah dari nama route (stock-ins.* = masuk, stock-outs.* = keluar). */
    public static function fromRoute(?string $routeName): self
    {
        return str_starts_with((string) $routeName, 'stock-ins.') ? self::In : self::Out;
    }

    public function label(): string
    {
        return $this === self::In ? 'Stok Masuk' : 'Stok Keluar';
    }

    /** Prefix nomor dokumen, mis. SM/JKT/2026/12/0001. */
    public function prefix(): string
    {
        return $this === self::In ? 'SM' : 'SK';
    }

    /** Prefix nama route: stock-ins.* / stock-outs.* */
    public function route(string $action): string
    {
        return ($this === self::In ? 'stock-ins.' : 'stock-outs.').$action;
    }

    /** @return list<StockReason> */
    public function reasons(): array
    {
        return array_values(array_filter(StockReason::cases(), fn (StockReason $r) => $r->direction() === $this));
    }
}
