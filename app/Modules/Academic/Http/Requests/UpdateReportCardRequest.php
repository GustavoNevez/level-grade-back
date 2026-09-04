<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReportCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['sometimes', 'string'],
            'year' => ['sometimes', 'integer', 'min:2000', 'max:2100'],
            'grades_json' => ['sometimes', 'array'],
            'grades_json.*' => ['numeric', 'min:0', 'max:10'],
        ];
    }
}
