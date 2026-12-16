<?php

namespace App\Http\Controllers;

use App\Enums\PermissionModule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /** Simpan matriks hak akses role. */
    public function update(Request $request, Role $role)
    {
        abort_if($role->name === 'super-admin', 403, 'Super Admin selalu punya semua hak akses.');

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(PermissionModule::all())],
        ]);
        $role->syncPermissions($data['permissions'] ?? []);
        activity('role')->causedBy($request->user())->performedOn($role)
            ->withProperties(['permissions' => $data['permissions'] ?? []])->log('permissions updated');

        return redirect()->route('users.index', ['tab' => 'role', 'role' => $role->id])->with('status', 'Hak akses role berhasil disimpan.');
    }
}
