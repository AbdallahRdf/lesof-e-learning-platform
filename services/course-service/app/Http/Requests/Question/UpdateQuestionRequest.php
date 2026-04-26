<?php

namespace App\Http\Requests\Question;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_text' => ['sometimes', 'string'],
            'question_type' => ['sometimes', 'in:' . QuestionType::SINGLE_CHOICE->value . ',' . QuestionType::MULTIPLE_CHOICE->value],
            'weight' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
