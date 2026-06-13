<?php

namespace App\Http\Requests\Cmi;

use App\Enums\PurchasableType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiateCmiPaymentRequest extends FormRequest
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
        ];
    }
}
