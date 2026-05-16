<?php

namespace App\Http\Requests\ContestMaterial;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContestMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'file' => ['sometimes', 'file', 'mimetypes:application/pdf', 'max:51200'], // 50MB max
        ];
    }
}
