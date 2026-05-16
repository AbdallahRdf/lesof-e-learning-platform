<?php

namespace App\Http\Requests\ContestAccess;

use Illuminate\Foundation\Http\FormRequest;

class AdminGrantAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid'],
            'contest_id' => ['required', 'uuid', 'exists:contests,id'],
        ];
    }
}
