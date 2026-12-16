<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContextController extends Controller
{
    /** Simpan pilihan cabang/gudang aktif dari header. */
    public function __invoke(Request $request, BranchContext $context)
    {
        $user = $request->user();
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::in($user->accessibleBranchIds())],
            'warehouse_id' => ['nullable', 'integer', Rule::in($user->accessibleWarehouseIds())],
        ]);

        $context->set($data['branch_id'] ?? null, $data['warehouse_id'] ?? null);

        return back();
    }
}
