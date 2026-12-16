<?php

namespace App\Http\Requests;

use App\Enums\StockDirection;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Stok Masuk / Keluar manual. Arah dokumen dari nama route (stock-ins.* / stock-outs.*). */
class StockAdjustmentRequest extends FormRequest
{
    public function direction(): StockDirection
    {
        return StockDirection::fromRoute($this->route()?->getName());
    }

    protected function prepareForValidation(): void
    {
        $in = $this->direction() === StockDirection::In;
        $this->merge([
            'items' => array_values(array_map(fn ($item) => $in ? ['unit_cost' => input_number($item['unit_cost'] ?? null)] + (array) $item : (array) $item, $this->input('items', []))),
        ]);
    }

    public function rules(): array
    {
        $in = $this->direction() === StockDirection::In;
        $warehouseId = (int) $this->input('warehouse_id');

        return [
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'warehouse_id' => ['required', 'integer', Rule::in($this->user()->accessibleWarehouseIds())],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', Rule::in(array_map(fn ($r) => $r->value, $this->direction()->reasons()))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => [$in ? 'prohibited' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.unit_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'items.*.unit_cost' => [$in ? 'nullable' : 'prohibited', 'numeric', 'min:0'],
            'items.*.batch_no' => [$in ? 'nullable' : 'prohibited', 'string', 'max:50'],
            'items.*.expired_at' => [$in ? 'nullable' : 'prohibited', 'date'],
            'items.*.location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('warehouse_id', $warehouseId)],
            'items.*.batch_id' => [$in ? 'prohibited' : 'nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $items = $this->input('items', []);
            $products = Product::with('units')->findMany(array_column($items, 'product_id'))->keyBy('id');
            foreach ($items as $i => $item) {
                $product = $products[$item['product_id'] ?? 0] ?? null;
                if (! $product) {
                    continue;
                }
                $unitIds = [$product->base_unit_id, ...$product->units->pluck('unit_id')];
                if (! in_array((int) ($item['unit_id'] ?? 0), $unitIds, true)) {
                    $validator->errors()->add("items.$i.unit_id", "Satuan tidak terdaftar untuk {$product->name}.");
                }
                if ($this->direction() === StockDirection::In) {
                    if ($product->track_batch && blank($item['batch_no'] ?? null)) {
                        $validator->errors()->add("items.$i.batch_no", "Batch wajib diisi untuk {$product->name}.");
                    }
                    if ($product->track_expiry && blank($item['expired_at'] ?? null)) {
                        $validator->errors()->add("items.$i.expired_at", "Tanggal expired wajib diisi untuk {$product->name}.");
                    }
                } elseif (filled($item['batch_id'] ?? null) && ! Batch::whereKey($item['batch_id'])->where('product_id', $product->id)->exists()) {
                    $validator->errors()->add("items.$i.batch_id", "Batch tidak valid untuk {$product->name}.");
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'warehouse_id' => 'gudang', 'date' => 'tanggal', 'reason' => 'alasan', 'notes' => 'catatan', 'photo' => 'foto bukti',
            'items' => 'daftar barang', 'items.*.product_id' => 'produk', 'items.*.unit_id' => 'satuan', 'items.*.qty' => 'qty',
            'items.*.unit_cost' => 'harga pokok', 'items.*.batch_no' => 'batch', 'items.*.expired_at' => 'tanggal expired',
            'items.*.location_id' => 'lokasi rak', 'items.*.batch_id' => 'batch',
        ];
    }
}
