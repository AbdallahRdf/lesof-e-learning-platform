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
        $rules = [
            'title' => ['sometimes', 'string', 'max:255'],
            'duration' => ['sometimes', 'integer', 'min:0'],
            'is_trial_available' => ['sometimes', 'boolean'],
            'resource_type' => ['sometimes', new Enum(ResourceType::class)],
            'resource_url' => [
                'required_if:resource_type,' . ResourceType::EXTERNAL_LINK->value,
                'exclude_unless:resource_type,' . ResourceType::EXTERNAL_LINK->value,
                'url'
            ],
        ];

        // Handle the File field
        $resourceType = ResourceType::tryFrom($this->resource_type);

        $fileRules = [
            'exclude_if:resource_type,' . ResourceType::EXTERNAL_LINK->value,
            'required_if:resource_type,' . ResourceType::VIDEO->value . ',' . ResourceType::PDF->value,
            'file',
        ];

        // Inject dynamic type-specific rules (mimetypes, max size)
        if ($resourceType) {
            $fileRules = array_merge($fileRules, $resourceType->fileValidationRules());
        }

        $rules['resource_file'] = $fileRules;

        return $rules;
    }
}
