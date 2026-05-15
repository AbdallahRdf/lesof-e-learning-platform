<?php

namespace App\Http\Requests\Question;

use App\Enums\QuestionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_trial_available')) {
            $this->merge([
                'is_trial_available' => filter_var($this->is_trial_available, FILTER_VALIDATE_BOOLEAN)
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'question_text' => ['required', 'string'],
            'question_type' => ['required', 'in:' . QuestionType::SINGLE_CHOICE->value . ',' . QuestionType::MULTIPLE_CHOICE->value],
            'weight' => ['sometimes', 'integer', 'min:1'],
            'is_trial_available' => ['sometimes', 'boolean']
        ];
    }
}
