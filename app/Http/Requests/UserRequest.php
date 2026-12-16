<?php

namespace App\Http\Requests;

use App\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

class UserRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        // Hanya super admin yang boleh memberi role super-admin.
        $roles = Role::when(! $this->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'super-admin'))->pluck('name')->all();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in($roles)],
            'branch_ids' => ['array'],
            'branch_ids.*' => ['integer', Rule::in($this->user()->accessibleBranchIds())],
            'warehouse_ids' => ['array'],
            'warehouse_ids.*' => ['integer', 'exists:warehouses,id'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $outside = Warehouse::whereIn('id', $this->input('warehouse_ids', []))
                ->whereNotIn('branch_id', $this->input('branch_ids', []))->exists();
            if ($outside) {
                $validator->errors()->add('warehouse_ids', 'Akses gudang harus berada di cabang yang dipilih.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'roles' => 'role', 'branch_ids' => 'akses cabang', 'warehouse_ids' => 'akses gudang', 'is_active' => 'status'];
    }
}
