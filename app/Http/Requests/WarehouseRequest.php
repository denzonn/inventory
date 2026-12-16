<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WarehouseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper((string) $this->code)]);
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in($this->user()->accessibleBranchIds())],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('warehouses')->ignore($this->route('warehouse'))],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'allow_negative_stock' => ['boolean'],
            'use_locations' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['branch_id' => 'cabang', 'code' => 'kode gudang', 'name' => 'nama gudang', 'address' => 'alamat', 'manager_id' => 'kepala gudang'];
    }
}
