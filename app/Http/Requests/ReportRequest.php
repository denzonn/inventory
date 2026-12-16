<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Filter laporan (query string). Cabang/gudang tetap divalidasi akses di FiltersLocation. */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', 'regex:/^\d{4}-\d{2}-\d{2},\d{4}-\d{2}-\d{2}$/'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'branch_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'product' => ['nullable', 'string', 'max:100'],
        ];
    }
}
