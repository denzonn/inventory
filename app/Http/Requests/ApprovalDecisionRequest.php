<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Setujui (catatan opsional) / Tolak (alasan wajib). Hak memutuskan dicek ApprovalService::canDecide di controller. */
class ApprovalDecisionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['notes' => [$this->routeIs('approvals.reject') ? 'required' : 'nullable', 'string', 'max:1000']];
    }

    public function messages(): array
    {
        return ['notes.required' => 'Alasan penolakan wajib diisi pada kolom catatan sebelum menolak dokumen.'];
    }

    public function attributes(): array
    {
        return ['notes' => 'catatan approval'];
    }
}
