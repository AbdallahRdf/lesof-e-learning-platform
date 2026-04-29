<?php

namespace App\Http\Requests\CourseFinalTest;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseFinalTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'duration' => ['required', 'integer', 'min:1'],
            'passing_score' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'max_retries' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
