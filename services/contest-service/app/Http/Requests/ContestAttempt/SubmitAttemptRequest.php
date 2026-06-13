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
        ];
    }
}
