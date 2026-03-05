<?php

namespace App\Modules\Goal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'athlete_id' => ['required', 'integer', 'exists:athletes,id'],
            'type' => ['required', 'in:grade,attendance,custom'],
            'target_value' => ['required', 'numeric'],
            'reward_type' => ['required', 'in:money,gift,other'],
            'reward_value' => ['required', 'string'],
            'deadline' => ['nullable', 'date'],
        ];
    }
}
