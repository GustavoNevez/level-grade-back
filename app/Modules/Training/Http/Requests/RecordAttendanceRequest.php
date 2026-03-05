<?php

namespace App\Modules\Training\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attendances' => ['required', 'array'],
            'attendances.*.athlete_id' => ['required', 'integer', 'exists:athletes,id'],
            'attendances.*.present' => ['sometimes', 'boolean'],
            'attendances.*.justified' => ['sometimes', 'boolean'],
            'attendances.*.note' => ['nullable', 'string'],
            'attendances.*.is_highlight' => ['sometimes', 'boolean'],
        ];
    }
}
