<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['tax_rate' => input_number($this->tax_rate)]);
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'string'],
            'company_name' => ['required', 'string', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_npwp' => ['nullable', 'string', 'max:30'],
            'company_logo' => ['nullable', 'image', 'max:1024'],
            'remove_logo' => ['boolean'],
            'document_reset' => ['required', 'in:monthly,yearly'],
            'issue_method' => ['required', 'in:fefo,fifo'],
            'expiry_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_allow_negative_stock' => ['boolean'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'notify_approval_email' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => 'nama perusahaan',
            'company_logo' => 'logo',
            'expiry_alert_days' => 'peringatan expired',
            'tax_rate' => 'tarif PPN',
        ];
    }
}
