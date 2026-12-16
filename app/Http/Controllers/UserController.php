<?php

namespace App\Http\Controllers;

use App\Enums\PermissionModule;
use App\Http\Requests\UserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with(['roles', 'branches', 'warehouses'])->orderBy('name')->paginate(20)->withQueryString();
        $roles = Role::withCount('users')->with('permissions')->orderBy('id')->get();
        $editing = $request->filled('edit') ? User::with(['roles', 'branches', 'warehouses'])->findOrFail($request->integer('edit')) : null;

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'editing' => $editing,
            'showForm' => $editing || $request->boolean('create'),
            'branches' => Branch::accessible()->with(['warehouses' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'branchCount' => Branch::count(),
            'tab' => $request->tab === 'role' ? 'role' : 'pengguna',
            'selectedRole' => $roles->firstWhere('id', $request->integer('role')) ?? $roles->first(),
            'modules' => PermissionModule::cases(),
        ]);
    }

    public function store(UserRequest $request, UserService $service)
    {
        $user = $service->save($request->validated());

        return redirect()->route('users.index')->with('status', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(UserRequest $request, User $user, UserService $service)
    {
        abort_if($user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);
        $service->save($request->validated(), $user);

        return redirect()->route('users.index')->with('status', "Pengguna {$user->name} berhasil diperbarui.");
    }
}
