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
            'original_filename' => ['required', 'string'],
            'file_path' => ['required', 'string'],
            'file_size' => ['required', 'integer']
        ];
    }
}
