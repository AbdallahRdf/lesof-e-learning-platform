<?php

namespace App\Http\Requests\ContestAttempt;

use App\Enums\AttemptStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(AttemptStatus::class)->only([
                    AttemptStatus::COMPLETED,
                    AttemptStatus::AUTO_SUBMITTED,
                    AttemptStatus::ABANDONED,
                ])
            ],
            'answers' => [
                'present_if:status,' . AttemptStatus::COMPLETED->value . ',' . AttemptStatus::AUTO_SUBMITTED->value,
                'array'
            ],
            'answers.*.question_id' => [
                'required',
                'uuid',
                'distinct'
            ],
            'answers.*.choice_ids' => [
                'required',
                'array'
            ],
            'answers.*.choice_ids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('choices', 'id')
            ],
        ];
    }
}
