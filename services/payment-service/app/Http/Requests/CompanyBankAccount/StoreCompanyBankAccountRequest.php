<?php

namespace App\Http\Requests\CompanyBankAccount;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'max:255'],
            'account_holder' => ['required', 'string', 'max:255'],
            'iban' => ['required', 'string', 'min:15', 'max:34', 'unique:company_bank_accounts,iban'],
            'swift_bic' => ['sometimes', 'string', 'min:8', 'max:11'],
        ];
    }
}