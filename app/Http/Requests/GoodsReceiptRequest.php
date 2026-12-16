<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Penerimaan barang; batas qty per sisa PO & batch/expired wajib dicek di GoodsReceiptService/StockService. */
class GoodsReceiptRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'supplier_delivery_no' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.purchase_order_item_id' => ['required', 'integer'],
            'lines.*.qty' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:60'],
            'lines.*.expired_at' => ['nullable', 'date'],
            'lines.*.location_code' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function attributes(): array
    {
        return [
            'received_at' => 'tanggal terima', 'supplier_delivery_no' => 'no. surat jalan supplier', 'photo' => 'foto dokumen',
            'lines.*.qty' => 'qty diterima', 'lines.*.batch_no' => 'batch', 'lines.*.expired_at' => 'tanggal expired', 'lines.*.location_code' => 'lokasi rak',
        ];
    }
}
