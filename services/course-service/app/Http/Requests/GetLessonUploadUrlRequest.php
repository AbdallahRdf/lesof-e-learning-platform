<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GetLessonUploadUrlRequest extends FormRequest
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
            'extension' => ['required', 'string', 'in:pdf,mp4,webm']
        ];
    }

    public function messages(): array
    {
        return [
            'extension.required' => 'The extension is required.',
            'extension.in' => 'The extension must be one of pdf, mp4, webm.',
        ];
    }
}
