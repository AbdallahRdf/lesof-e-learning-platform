<?php

namespace App\Http\Requests\Course;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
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
        $this->merge(
            collect($this->only(['is_premium', 'has_trial']))
                ->map(fn($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN))
                ->toArray()
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'summary' => ['sometimes', 'string'],
            'description' => ['sometimes', 'string'],
            'subject' => ['sometimes', 'string'],
            'requirements' => ['sometimes', 'array'],
            'skills' => ['sometimes', 'array'],
            'tags' => ['sometimes', 'array'],
            'cover_image' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'duration' => ['sometimes', 'numeric', 'min:0'],
            'is_premium' => ['sometimes', 'boolean'],
            'price' => [
                'required_if:is_premium,true',
                'exclude_if:is_premium,false',
                'numeric',
                'min:0.01',
            ],
            'has_trial' => [
                'required_if:is_premium,true',
                'exclude_if:is_premium,false',
                'boolean'
            ],
        ];
    }
}
