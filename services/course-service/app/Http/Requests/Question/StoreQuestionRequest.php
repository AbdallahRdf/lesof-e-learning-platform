<?php

namespace App\Http\Requests\Question;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_text' => ['required', 'string'],
            'question_type' => ['required', 'in:' . QuestionType::SINGLE_CHOICE->value . ',' . QuestionType::MULTIPLE_CHOICE->value],
            'weight' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
