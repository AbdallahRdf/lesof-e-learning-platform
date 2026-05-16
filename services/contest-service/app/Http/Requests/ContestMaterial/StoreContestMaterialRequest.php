<?php

namespace App\Http\Requests\ContestMaterial;

use Illuminate\Foundation\Http\FormRequest;

class StoreContestMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimetypes:application/pdf', 'max:51200'], // 50MB max
        ];
    }
}
