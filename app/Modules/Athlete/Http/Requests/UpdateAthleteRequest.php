<?php

namespace App\Modules\Athlete\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAthleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string'],
            'position' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
