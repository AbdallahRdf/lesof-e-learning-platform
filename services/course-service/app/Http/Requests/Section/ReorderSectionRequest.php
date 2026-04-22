<?php

namespace App\Http\Requests\Section;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'uuid', 'exists:sections,id'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any())
                return;

            $course = $this->route('course');
            $expectedIds = $course->sections()
                ->pluck('id')
                ->toArray();

            $inputIds = $this->input('ids');

            if (count($inputIds) !== count(array_unique($inputIds))) {
                $validator->errors()->add('ids', 'The IDs array contains duplicate entries.');
            }

            if (count($inputIds) !== count($expectedIds) || count(array_diff($expectedIds, $inputIds)) > 0) {
                $validator->errors()->add('ids', 'The IDs array must contain every section ID for this course exactly once.');
            }
        });
    }
}
