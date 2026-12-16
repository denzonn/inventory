<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Pengiriman dari SO; batas qty per sisa SO & batch dicek di DeliveryService/StockService. */
class DeliveryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'delivered_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sales_order_item_id' => ['required', 'integer'],
            'lines.*.qty' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.batch_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['delivered_at' => 'tanggal kirim', 'lines.*.qty' => 'qty kirim', 'lines.*.batch_id' => 'batch'];
    }
}
