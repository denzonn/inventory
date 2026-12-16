<?php

namespace App\Http\Requests;

use App\Models\Batch;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Draft transfer gudang. Gudang asal wajib bisa diakses user; tujuan = gudang aktif mana pun (boleh beda cabang). */
class TransferRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'from_warehouse_id' => ['required', 'integer', Rule::in($this->user()->accessibleWarehouseIds())],
            'to_warehouse_id' => ['required', 'integer', 'different:from_warehouse_id', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.unit_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'items.*.batch_id' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $items = $this->input('items', []);
            $products = Product::with('units')->findMany(array_column($items, 'product_id'))->keyBy('id');
            foreach ($items as $i => $item) {
                if (! $product = $products[$item['product_id'] ?? 0] ?? null) {
                    continue;
                }
                if (! in_array((int) ($item['unit_id'] ?? 0), [$product->base_unit_id, ...$product->units->pluck('unit_id')], true)) {
                    $validator->errors()->add("items.$i.unit_id", "Satuan tidak terdaftar untuk {$product->name}.");
                }
                if (filled($item['batch_id'] ?? null) && ! Batch::whereKey($item['batch_id'])->where('product_id', $product->id)->exists()) {
                    $validator->errors()->add("items.$i.batch_id", "Batch tidak valid untuk {$product->name}.");
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'from_warehouse_id' => 'gudang asal', 'to_warehouse_id' => 'gudang tujuan', 'date' => 'tanggal', 'notes' => 'catatan',
            'items' => 'daftar barang', 'items.*.product_id' => 'produk', 'items.*.unit_id' => 'satuan', 'items.*.qty' => 'qty kirim', 'items.*.batch_id' => 'batch',
        ];
    }
}
