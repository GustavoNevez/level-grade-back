<?php

namespace App\Modules\Training\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTrainingSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['coach', 'admin', 'super_admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
            'location' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
