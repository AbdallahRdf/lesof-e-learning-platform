<?php

namespace App\Http\Requests\Contest;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateContestRequest extends FormRequest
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
            collect($this->only(['is_premium', 'has_trial', 'is_published']))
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
            'requirements' => ['sometimes', 'array'],
            'covered_topics' => ['sometimes', 'array'],
            'tags' => ['sometimes', 'array'],
            'cover_image' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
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
            'duration' => ['sometimes', 'integer', 'min:1'],
            'passing_score' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'max_retries' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }
}
