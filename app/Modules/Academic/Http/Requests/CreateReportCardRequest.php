<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateReportCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['required', 'string'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'grades_json' => ['required', 'array'],
            'grades_json.*' => ['numeric', 'min:0', 'max:10'],
        ];
    }
}
