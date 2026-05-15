<?php

namespace App\Http\Requests\Choice;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'choice_text' => ['sometimes', 'string'],
            'is_correct' => ['sometimes', 'boolean'],
        ];
    }
}
