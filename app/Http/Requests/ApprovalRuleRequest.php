<?php

namespace App\Http\Requests;

use App\Enums\ApprovalDocumentType;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** Aturan approval + level berurutan. steps[] = "role:{id}" | "user:{id}" (urutan = level). */
class ApprovalRuleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'document_type' => ['required', Rule::enum(ApprovalDocumentType::class)],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'min_amount' => ['required', 'numeric', 'min:0', 'max:9999999999999999'],
            'max_amount' => ['nullable', 'numeric', 'gt:min_amount', 'max:9999999999999999'],
            'is_active' => ['boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*' => ['required', 'string', 'regex:/^(role|user):\d+$/', function (string $attribute, mixed $value, Closure $fail) {
                [$kind, $id] = explode(':', (string) $value) + [1 => 0];
                $exists = $kind === 'role' ? Role::whereKey($id)->exists() : User::whereKey($id)->where('is_active', true)->exists();
                if (! $exists) {
                    $fail('Approver level tidak valid.');
                }
            }],
        ];
    }

    public function attributes(): array
    {
        return [
            'document_type' => 'tipe dokumen', 'branch_id' => 'cabang', 'min_amount' => 'nominal minimum',
            'max_amount' => 'nominal maksimum', 'steps' => 'level approval', 'steps.*' => 'approver level',
        ];
    }
}
