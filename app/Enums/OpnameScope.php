<?php

namespace App\Enums;

/** Cakupan stock opname: semua produk, per kategori (termasuk sub-kategori), atau per lokasi rak. */
enum OpnameScope: string
{
    case All = 'all';
    case Category = 'category';
    case Location = 'location';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Semua Produk',
            self::Category => 'Per Kategori',
            self::Location => 'Per Lokasi Rak',
        };
    }
}
