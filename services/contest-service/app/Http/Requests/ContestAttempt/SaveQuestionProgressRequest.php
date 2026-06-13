<?php

namespace App\Http\Requests\ContestAttempt;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveQuestionProgressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'uuid', 'exists:questions,id'],
            'choice_ids' => ['required', 'array'],
            'choice_ids.*' => ['required', 'uuid', 'distinct', 'exists:choices,id'],
        ];
    }
}
