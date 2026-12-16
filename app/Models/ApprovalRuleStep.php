<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

/** Satu level aturan: approver = role (siapa pun dengan role itu & akses cabang dokumen) atau user tertentu. */
class ApprovalRuleStep extends Model
{
    protected $fillable = ['approval_rule_id', 'level', 'role_id', 'user_id'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nilai pilihan di editor: "role:{id}" / "user:{id}". */
    public function key(): string
    {
        return $this->user_id ? "user:{$this->user_id}" : "role:{$this->role_id}";
    }

    public function approverName(): string
    {
        return $this->user_id ? ($this->user?->name ?? '—') : Approval::roleLabel($this->role?->name);
    }
}
