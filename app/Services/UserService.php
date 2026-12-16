<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserService
{
    /** Simpan user + role + akses cabang/gudang. Password kosong saat edit = tidak diubah. */
    public function save(array $data, ?User $user = null): User
    {
        return DB::transaction(function () use ($data, $user) {
            $user ??= new User;
            $attributes = collect($data)->only(['name', 'email', 'is_active'])->all();
            if (filled($data['password'] ?? null)) {
                $attributes['password'] = $data['password'];
            }
            $user->fill($attributes)->save();

            $user->syncRoles($data['roles']);
            $user->branches()->sync($data['branch_ids'] ?? []);
            $user->warehouses()->sync($data['warehouse_ids'] ?? []);

            return $user;
        });
    }
}
