<?php

namespace App\Modules\Training\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTrainingSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['coach', 'admin', 'super_admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'date'],
            'time' => ['sometimes', 'string'],
            'location' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
