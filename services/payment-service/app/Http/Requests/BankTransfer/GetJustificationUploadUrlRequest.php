<?php

namespace App\Http\Requests\BankTransfer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GetJustificationUploadUrlRequest extends FormRequest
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
            'extension' => ['required', 'string', 'in:jpg,jpeg,png,pdf,webp'],
        ];
    }
}
