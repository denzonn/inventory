<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Export produk. Kolom sama dengan format import (ProductsImport) agar file bisa diimpor ulang. */
class ProductsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public const HEADINGS = ['sku', 'nama', 'kategori', 'satuan', 'barcode', 'merek', 'stok_min', 'stok_max', 'harga_pokok', 'harga_jual', 'lacak_batch', 'lacak_expired', 'aktif'];

    public function __construct(private ?Builder $query = null) {}

    public function query(): Builder
    {
        return ($this->query ?? Product::query())->with(['category', 'baseUnit', 'barcodes'])->orderBy('sku');
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    /** @param  Product  $product */
    public function map($product): array
    {
        return [
            $product->sku,
            $product->name,
            $product->category->name,
            $product->baseUnit->code,
            $product->barcodes->first()?->barcode,
            $product->brand,
            (float) $product->min_stock,
            $product->max_stock !== null ? (float) $product->max_stock : null,
            (float) $product->cost_price,
            (float) $product->sell_price,
            $product->track_batch ? 'ya' : 'tidak',
            $product->track_expiry ? 'ya' : 'tidak',
            $product->is_active ? 'ya' : 'tidak',
        ];
    }
}
