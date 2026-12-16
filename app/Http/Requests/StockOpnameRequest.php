<?php

namespace App\Http\Requests;

use App\Enums\OpnameScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Modal "Buat Sesi Opname". */
class StockOpnameRequest extends FormRequest
{
    public function rules(): array
    {
        $scope = $this->input('scope');

        return [
            'action' => ['nullable', Rule::in(['draft', 'start'])],
            'warehouse_id' => ['required', 'integer', Rule::in($this->user()->accessibleWarehouseIds())],
            'scope' => ['required', Rule::enum(OpnameScope::class)],
            'scope_ids' => [Rule::requiredIf($scope !== OpnameScope::All->value), 'array'],
            'scope_ids.*' => ['integer', match ($scope) {
                OpnameScope::Location->value => Rule::exists('locations', 'id')->where('warehouse_id', (int) $this->input('warehouse_id')),
                default => Rule::exists('categories', 'id'),
            }],
            'freeze' => ['boolean'],
            'counter_ids' => ['array'],
            'counter_ids.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['warehouse_id' => 'gudang', 'scope' => 'cakupan', 'scope_ids' => 'kategori / lokasi', 'counter_ids' => 'petugas penghitung', 'notes' => 'catatan'];
    }
}
