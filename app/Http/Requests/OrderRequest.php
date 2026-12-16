<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Dasar form PO & SO: gudang yang bisa diakses + baris item (produk aktif, satuan terdaftar, qty, harga, diskon). */
abstract class OrderRequest extends FormRequest
{
    protected function itemRules(): array
    {
        return [
            'action' => ['required', Rule::in(['draft', 'approve'])],
            'warehouse_id' => ['required', 'integer', Rule::in($this->user()->accessibleWarehouseIds())],
            'order_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'tax_enabled' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.unit_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $items = $this->input('items', []);
            $products = Product::with('units')->findMany(array_column($items, 'product_id'))->keyBy('id');
            foreach ($items as $i => $item) {
                $product = $products[$item['product_id'] ?? 0] ?? null;
                if ($product && ! in_array((int) ($item['unit_id'] ?? 0), [$product->base_unit_id, ...$product->units->pluck('unit_id')], true)) {
                    $validator->errors()->add("items.$i.unit_id", "Satuan tidak terdaftar untuk {$product->name}.");
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'warehouse_id' => 'gudang', 'order_date' => 'tanggal', 'notes' => 'catatan', 'items' => 'daftar item',
            'items.*.product_id' => 'produk', 'items.*.unit_id' => 'satuan', 'items.*.qty' => 'qty', 'items.*.price' => 'harga', 'items.*.discount_percent' => 'diskon',
        ];
    }
}
