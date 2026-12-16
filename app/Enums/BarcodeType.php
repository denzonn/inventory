<?php

namespace App\Enums;

use Picqer\Barcode\BarcodeGenerator;

enum BarcodeType: string
{
    case Ean13 = 'ean13';
    case Code128 = 'code128';

    public function label(): string
    {
        return match ($this) {
            self::Ean13 => 'EAN-13',
            self::Code128 => 'Code128',
        };
    }

    /** Tipe untuk picqer/php-barcode-generator. */
    public function generatorType(): string
    {
        return match ($this) {
            self::Ean13 => BarcodeGenerator::TYPE_EAN_13,
            self::Code128 => BarcodeGenerator::TYPE_CODE_128,
        };
    }
}
