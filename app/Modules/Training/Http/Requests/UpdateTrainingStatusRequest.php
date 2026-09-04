<?php

namespace App\Modules\Training\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTrainingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['coach', 'admin', 'super_admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:scheduled,completed,cancelled'],
        ];
    }
}
