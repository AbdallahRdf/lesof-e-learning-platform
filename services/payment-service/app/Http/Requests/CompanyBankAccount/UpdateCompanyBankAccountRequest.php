<?php

namespace App\Http\Requests\CompanyBankAccount;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bank_name' => ['sometimes', 'string', 'max:255'],
            'account_holder' => ['sometimes', 'string', 'max:255'],
            'iban' => ['sometimes', 'string', 'min:15', 'max:34', "unique:company_bank_accounts,iban"],
            'swift_bic' => ['sometimes', 'string', 'min:8', 'max:11'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}