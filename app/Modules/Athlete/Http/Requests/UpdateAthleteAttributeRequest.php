<?php

namespace App\Modules\Athlete\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAthleteAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['coach', 'admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'speed' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'technique' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'tactical' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'discipline' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'academic_score' => ['sometimes', 'numeric', 'min:0', 'max:10'],
        ];
    }
}
