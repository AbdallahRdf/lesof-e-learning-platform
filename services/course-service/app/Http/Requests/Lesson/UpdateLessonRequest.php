<?php

namespace App\Http\Requests\Lesson;

use App\Enums\ResourceType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateLessonRequest extends FormRequest
{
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
            'title' => ['sometimes', 'string', 'max:255'],
            'duration' => ['sometimes', 'integer', 'min:0'],
            'is_trial_available' => ['sometimes', 'boolean'],
            'resource_type' => ['sometimes', new Enum(ResourceType::class)],
            'resource_path' => ['sometimes', 'string'],
        ];
    }
}
