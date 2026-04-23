<?php

namespace App\Http\Requests\Lesson;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderLessonRequest extends FormRequest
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
            'ids.*' => ['required', 'uuid', 'exists:lessons,id'],
            // Allow the frontend to explicitly declare an "alien" lesson entering this section
            'moved_lesson_id' => ['nullable', 'uuid', 'exists:lessons,id'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any())
                return;

            $section = $this->route('section');
            $expectedIds = $section->lessons()->pluck('id')->toArray();

            $movedLessonId = $this->input('moved_lesson_id');
            $inputIds = $this->input('ids');

            // If a lesson is migrating here, add it to our "expected" set for this target section
            if ($movedLessonId && !in_array($movedLessonId, $expectedIds)) {
                $expectedIds[] = $movedLessonId;
            }

            if (count($inputIds) !== count(array_unique($inputIds))) {
                $validator->errors()->add('ids', 'The IDs array contains duplicate entries.');
            }

            // The strict array difference check now works flawlessly
            if (count($inputIds) !== count($expectedIds) || count(array_diff($expectedIds, $inputIds)) > 0) {
                $validator->errors()->add('ids', 'The IDs array must contain the exact lessons for this section.');
            }
        });
    }
}
