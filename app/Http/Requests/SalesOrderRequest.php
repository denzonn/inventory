<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class SalesOrderRequest extends OrderRequest
{
    public function rules(): array
    {
        return $this->itemRules() + [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('is_active', true)],
            'ship_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'ship_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['customer_id' => 'customer', 'ship_date' => 'tanggal kirim', 'ship_address' => 'alamat kirim'];
    }
}
