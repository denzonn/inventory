<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class PurchaseOrderRequest extends OrderRequest
{
    public function rules(): array
    {
        return $this->itemRules() + [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['supplier_id' => 'supplier', 'expected_date' => 'tanggal diharapkan'];
    }
}
