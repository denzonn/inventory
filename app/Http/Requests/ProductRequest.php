<?php

namespace App\Http\Requests;

use App\Enums\BarcodeType;
use App\Services\ProductService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    /** "14.500" / "14.500,50" (format Indonesia) -> "14500" / "14500.50" */
    private static function number(mixed $value): mixed
    {
        return is_string($value) && $value !== '' ? str_replace(['.', ','], ['', '.'], $value) : $value;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => $this->sku ? strtoupper(trim($this->sku)) : null,
            'cost_price' => self::number($this->cost_price),
            'sell_price' => self::number($this->sell_price),
            'units' => array_values($this->input('units', [])),
            'barcodes' => array_values(array_map(fn ($b) => ['barcode' => trim((string) ($b['barcode'] ?? ''))] + $b, $this->input('barcodes', []))),
            'suppliers' => array_values(array_map(fn ($s) => ['last_price' => self::number($s['last_price'] ?? null)] + $s, $this->input('suppliers', []))),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('products')->ignore($product)],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', 'exists:categories,id'],
            'base_unit_id' => ['required', 'exists:units,id'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'track_batch' => ['boolean'],
            'track_expiry' => ['boolean'],
            'is_active' => ['boolean'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'gte:min_stock'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],

            'units' => ['array'],
            'units.*.unit_id' => ['required', 'distinct', 'exists:units,id', 'different:base_unit_id'],
            'units.*.conversion' => ['required', 'numeric', 'gt:0'],

            'barcodes' => ['array'],
            'barcodes.*.unit_id' => ['required', 'exists:units,id'],
            'barcodes.*.type' => ['required', Rule::enum(BarcodeType::class)],
            'barcodes.*.barcode' => ['required', 'string', 'max:64', 'distinct',
                Rule::unique('product_barcodes', 'barcode')->where(fn ($q) => $product ? $q->where('product_id', '!=', $product->id) : $q)],

            'suppliers' => ['array'],
            'suppliers.*.supplier_id' => ['required', 'distinct', 'exists:suppliers,id'],
            'suppliers.*.last_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $unitIds = [(int) $this->base_unit_id, ...array_map('intval', array_column($this->units ?? [], 'unit_id'))];
            foreach ($this->barcodes ?? [] as $i => $row) {
                if (! in_array((int) ($row['unit_id'] ?? 0), $unitIds, true)) {
                    $validator->errors()->add("barcodes.$i.unit_id", 'Satuan barcode harus satuan dasar atau satuan turunan produk ini.');
                }
                if (($row['type'] ?? null) === BarcodeType::Ean13->value && ! app(ProductService::class)->isValidEan13($row['barcode'] ?? '')) {
                    $validator->errors()->add("barcodes.$i.barcode", 'Barcode EAN-13 harus 13 digit dengan check digit yang benar.');
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama produk', 'category_id' => 'kategori', 'base_unit_id' => 'satuan dasar', 'image' => 'foto produk',
            'min_stock' => 'stok minimum', 'max_stock' => 'stok maksimum', 'cost_price' => 'harga pokok', 'sell_price' => 'harga jual',
            'units.*.unit_id' => 'satuan turunan', 'units.*.conversion' => 'nilai konversi',
            'barcodes.*.unit_id' => 'satuan barcode', 'barcodes.*.type' => 'tipe barcode', 'barcodes.*.barcode' => 'kode barcode',
            'suppliers.*.supplier_id' => 'supplier', 'suppliers.*.last_price' => 'harga beli terakhir',
        ];
    }
}
