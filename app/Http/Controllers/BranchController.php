<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::accessible()
            ->withCount(['warehouses', 'users'])
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->orderBy('code')
            ->paginate(15)->withQueryString();

        $editing = $request->filled('edit') ? Branch::accessible()->findOrFail($request->integer('edit')) : null;

        return view('branches.index', [
            'branches' => $branches,
            'editing' => $editing,
            'showDrawer' => $editing || $request->boolean('create'),
            'users' => User::where('is_active', true)->with('roles')->orderBy('name')->get(),
        ]);
    }

    public function store(BranchRequest $request)
    {
        $branch = Branch::create($request->validated());
        // Pembuat cabang (non super-admin) otomatis dapat akses ke cabang barunya.
        $request->user()->isSuperAdmin() || $request->user()->branches()->attach($branch);

        return redirect()->route('branches.index')->with('status', "Cabang {$branch->name} berhasil ditambahkan.");
    }

    public function update(BranchRequest $request, Branch $branch)
    {
        abort_unless($request->user()->canAccessBranch($branch->id), 404);
        $branch->update($request->validated());

        return redirect()->route('branches.index')->with('status', "Cabang {$branch->name} berhasil diperbarui.");
    }
}
