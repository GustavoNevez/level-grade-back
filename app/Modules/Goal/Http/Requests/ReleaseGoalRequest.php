<?php

namespace App\Modules\Goal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReleaseGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
