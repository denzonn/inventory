<?php

namespace App\Services;

use App\Enums\BarcodeType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Throwable;

class ProductService
{
    /**
     * Simpan produk beserta satuan turunan, barcode, dan supplier (dipakai web, import Excel, dan API).
     *
     * $data: kolom products + units[] {unit_id, conversion}, barcodes[] {unit_id, type, barcode},
     * suppliers[] {supplier_id, last_price}. Key relasi yang tidak dikirim = tidak diubah.
     */
    public function save(array $data, ?Product $product = null, ?UploadedFile $image = null): Product
    {
        return DB::transaction(function () use ($data, $product, $image) {
            $product ??= new Product;
            $attributes = collect($data)->only($product->getFillable())->all();
            if (blank($attributes['sku'] ?? $product->sku)) {
                $attributes['sku'] = $this->generateSku(Category::find($attributes['category_id'] ?? $product->category_id));
            }
            if ($image) {
                $oldImage = $product->image_path;
                $attributes['image_path'] = $image->store('products', 'public');
            }
            $product->fill($attributes)->save();

            if (array_key_exists('units', $data)) {
                $product->units()->delete();
                $product->units()->createMany(collect($data['units'] ?? [])
                    ->map(fn ($row) => ['unit_id' => $row['unit_id'], 'conversion' => $row['conversion']])->all());
            }

            if (array_key_exists('barcodes', $data)) {
                $product->barcodes()->delete();
                $product->barcodes()->createMany(collect($data['barcodes'] ?? [])
                    ->map(fn ($row) => [
                        'unit_id' => $row['unit_id'] ?? $product->base_unit_id,
                        'type' => $row['type'],
                        'barcode' => $row['barcode'],
                    ])->all());
            }

            if (array_key_exists('suppliers', $data)) {
                $product->suppliers()->sync(collect($data['suppliers'] ?? [])
                    ->mapWithKeys(fn ($row) => [$row['supplier_id'] => ['last_price' => $row['last_price'] ?? null]])->all());
            }

            if (isset($oldImage)) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($oldImage));
            }

            return $product;
        });
    }

    /** SKU berikutnya: SKU-{3 huruf kategori}-{4 digit}, mis. SKU-ATK-0001. */
    public function generateSku(?Category $category = null): string
    {
        $code = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $category?->name ?? 'PRD') ?: 'PRD', 0, 3));
        $prefix = "SKU-{$code}-";
        $number = Product::where('sku', 'like', $prefix.'%')->count() + 1;

        do {
            $sku = $prefix.str_pad((string) $number++, 4, '0', STR_PAD_LEFT);
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }

    /** Barcode internal unik. EAN-13 memakai prefix 20–29 (in-store, tidak bentrok dengan barcode pabrik). */
    public function generateBarcode(BarcodeType $type): string
    {
        do {
            $code = match ($type) {
                BarcodeType::Ean13 => $this->withEanCheckDigit('20'.str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT)),
                BarcodeType::Code128 => 'INV'.str_pad((string) random_int(0, 999_999_999), 9, '0', STR_PAD_LEFT),
            };
        } while (ProductBarcode::where('barcode', $code)->exists());

        return $code;
    }

    public function isValidEan13(string $code): bool
    {
        return preg_match('/^\d{13}$/', $code) === 1 && $this->withEanCheckDigit(substr($code, 0, 12)) === $code;
    }

    /** SVG barcode untuk pratinjau; null kalau kode tidak valid untuk tipenya. */
    public function svg(string $code, BarcodeType $type): ?string
    {
        try {
            return (new BarcodeGeneratorSVG)->getBarcode($code, $type->generatorType(), 1.2, 32);
        } catch (Throwable) {
            return null;
        }
    }

    public function withEanCheckDigit(string $twelve): string
    {
        $sum = 0;
        foreach (str_split($twelve) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 ? 3 : 1);
        }

        return $twelve.((10 - $sum % 10) % 10);
    }
}
