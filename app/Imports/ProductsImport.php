<?php

namespace App\Imports;

use App\Enums\BarcodeType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\Unit;
use App\Services\ProductService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import/update produk dari Excel (kolom = ProductsExport::HEADINGS). Baris dicocokkan lewat SKU;
 * kategori & satuan yang belum ada dibuat otomatis. Semua baris valid atau tidak ada yang disimpan.
 */
class ProductsImport implements ToCollection, WithHeadingRow
{
    public int $count = 0;

    public function __construct(private ProductService $products) {}

    public function collection(Collection $rows): void
    {
        // Angka panjang (barcode/SKU) bisa terbaca float dari Excel -> jadikan string utuh.
        $rows = $rows->filter(fn ($row) => filled($row['nama'] ?? null))->map(function ($row) {
            foreach (['sku', 'barcode'] as $key) {
                if (is_float($row[$key] ?? null) || is_int($row[$key] ?? null)) {
                    $row[$key] = number_format($row[$key], 0, '', '');
                }
            }

            return $row;
        });

        $errors = [];
        foreach ($rows->values() as $i => $row) {
            $validator = Validator::make($row->toArray(), [
                'nama' => ['required', 'string', 'max:255'],
                'kategori' => ['required', 'string', 'max:255'],
                'satuan' => ['required', 'string', 'max:10'],
                'stok_min' => ['nullable', 'numeric', 'min:0'],
                'stok_max' => ['nullable', 'numeric', 'min:0'],
                'harga_pokok' => ['nullable', 'numeric', 'min:0'],
                'harga_jual' => ['nullable', 'numeric', 'min:0'],
            ]);
            $barcode = trim((string) ($row['barcode'] ?? ''));
            $owner = $barcode !== '' ? ProductBarcode::firstWhere('barcode', $barcode)?->product : null;
            if ($owner && $owner->sku !== strtoupper(trim((string) ($row['sku'] ?? '')))) {
                $validator->errors()->add('barcode', "Barcode {$barcode} sudah dipakai produk {$owner->sku}.");
            }
            foreach ($validator->errors()->all() as $message) {
                $errors[] = 'Baris '.($i + 2).": $message";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 5))]);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $product = filled($row['sku'] ?? null) ? Product::firstWhere('sku', strtoupper(trim($row['sku']))) : null;
                $flag = fn ($key, $default) => isset($row[$key]) && $row[$key] !== '' ? in_array(strtolower((string) $row[$key]), ['1', 'ya', 'yes', 'true'], true) : $default;

                $data = [
                    'sku' => filled($row['sku'] ?? null) ? strtoupper(trim($row['sku'])) : null,
                    'name' => trim($row['nama']),
                    'brand' => $row['merek'] ?? $product?->brand,
                    'category_id' => (Category::firstWhere('name', trim($row['kategori'])) ?? Category::create(['name' => trim($row['kategori'])]))->id,
                    'base_unit_id' => Unit::firstOrCreate(['code' => strtoupper(trim($row['satuan']))], ['name' => strtoupper(trim($row['satuan']))])->id,
                    'min_stock' => $row['stok_min'] ?? 0,
                    'max_stock' => $row['stok_max'] ?? null,
                    'cost_price' => $row['harga_pokok'] ?? 0,
                    'sell_price' => $row['harga_jual'] ?? 0,
                    'track_batch' => $flag('lacak_batch', $product?->track_batch ?? false),
                    'track_expiry' => $flag('lacak_expired', $product?->track_expiry ?? false),
                    'is_active' => $flag('aktif', $product?->is_active ?? true),
                ];

                $product = $this->products->save($data, $product);

                // Barcode dari file ditambahkan (barcode lain milik produk tidak dihapus).
                $barcode = trim((string) ($row['barcode'] ?? ''));
                if ($barcode !== '' && ! $product->barcodes()->where('barcode', $barcode)->exists()) {
                    $product->barcodes()->create([
                        'unit_id' => $product->base_unit_id,
                        'type' => $this->products->isValidEan13($barcode) ? BarcodeType::Ean13 : BarcodeType::Code128,
                        'barcode' => $barcode,
                    ]);
                }
                $this->count++;
            }
        });
    }
}
