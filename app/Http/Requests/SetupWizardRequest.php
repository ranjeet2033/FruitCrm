<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetupWizardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'company_name_hi' => ['nullable', 'string', 'max:255'],
            'company_code' => ['nullable', 'string', 'max:20'],
            'owner_name' => ['required', 'string', 'max:255'],
            'company_mobile' => ['nullable', 'string', 'max:20'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pan' => ['nullable', 'string', 'max:20'],
            'mandi_licence_no' => ['nullable', 'string', 'max:50'],
            'mandi_licence_expiry' => ['nullable', 'string', 'max:20'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_no' => ['nullable', 'string', 'max:50'],
            'bank_ifsc' => ['nullable', 'string', 'max:20'],
            'bank_branch' => ['nullable', 'string', 'max:150'],
            'currency' => ['required', 'string', 'max:10'],
            'default_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_mandi_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'branch_name' => ['required', 'string', 'max:255'],
            'branch_name_hi' => ['nullable', 'string', 'max:255'],
            'branch_code' => ['required', 'string', 'max:20'],
            'branch_address' => ['nullable', 'string', 'max:500'],
            'fy_name' => ['required', 'string', 'max:30'],
            'fy_start_date' => ['required', 'string', 'max:20'],
            'fy_end_date' => ['required', 'string', 'max:20'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_mobile' => ['nullable', 'string', 'max:20'],
            'owner_language' => ['required', 'in:en,hi,ur'],
            'owner_password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }
}
