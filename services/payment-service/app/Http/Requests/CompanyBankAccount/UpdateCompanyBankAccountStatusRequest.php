<?php

namespace App\Http\Requests\CompanyBankAccount;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyBankAccountStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
