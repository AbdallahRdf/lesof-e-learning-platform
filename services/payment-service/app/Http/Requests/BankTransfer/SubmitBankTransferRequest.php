<?php

namespace App\Http\Requests\BankTransfer;

use App\Enums\PurchasableType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitBankTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'purchasable_type' => ['required', 'string', Rule::enum(PurchasableType::class)],
            'purchasable_id' => ['required', 'uuid'],
            'reference_number' => ['required', 'string', 'max:100'],
            'justification_path' => ['required', 'string', 'max:500'],
            'company_bank_account_id' => [
                'required',
                'uuid',
                Rule::exists('company_bank_accounts', 'id')->where(function ($query) {
                    $query->where('is_active', true);
                }),
            ],
        ];
    }

    /**
     * Customize the validation messages to explain exactly what failed.
     */
    public function messages(): array
    {
        return [
            'company_bank_account_id.exists' => 'The selected bank account is invalid or currently inactive for receiving transfers.',
        ];
    }
}
