<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolvePaymentRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::enum(PaymentStatus::class)->only([
                    PaymentStatus::SUCCESS,
                    PaymentStatus::FAILED
                ])
            ],
            'rejection_reason' => ['required_if:status,' . PaymentStatus::FAILED->value, 'string', 'max:1000'],
        ];
    }
}
