<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApprovalRuleRequest;
use App\Models\ApprovalRule;
use App\Models\Branch;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/** Aturan Approval (inventra_aturan_approval.html): tabel matriks + drawer editor (?create=1 / ?edit={id}). Permission pengaturan.*. */
class ApprovalRuleController extends Controller
{
    public function __construct(private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $rules = ApprovalRule::with(['branch', 'steps.role', 'steps.user'])->orderBy('document_type')->orderBy('branch_id')->orderBy('min_amount')->get();
        $editing = match (true) {
            $request->filled('edit') => $rules->firstWhere('id', $request->integer('edit')) ?? abort(404),
            $request->boolean('create') => new ApprovalRule(['is_active' => true, 'min_amount' => 0]),
            default => null,
        };

        return view('approval-rules.index', [
            'rules' => $rules,
            'editing' => $editing,
            'branches' => Branch::orderBy('name')->get(['id', 'name']),
            'roles' => Role::orderBy('id')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ApprovalRuleRequest $request)
    {
        $this->approvals->saveRule($request->validated());

        return redirect()->route('approval-rules.index')->with('status', 'Aturan approval ditambahkan.');
    }

    public function update(ApprovalRuleRequest $request, ApprovalRule $approvalRule)
    {
        $this->approvals->saveRule($request->validated(), $approvalRule);

        return redirect()->route('approval-rules.index')->with('status', 'Aturan approval diperbarui.');
    }

    public function destroy(ApprovalRule $approvalRule)
    {
        $approvalRule->delete();

        return redirect()->route('approval-rules.index')->with('status', 'Aturan approval dihapus. Pengajuan yang sedang berjalan tetap memakai level yang sudah dibuat.');
    }
}
