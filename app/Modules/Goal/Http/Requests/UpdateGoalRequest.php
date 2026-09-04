<?php

namespace App\Modules\Goal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'in:grade,attendance,custom'],
            'target_value' => ['sometimes', 'numeric'],
            'reward_type' => ['sometimes', 'in:money,gift,other'],
            'reward_value' => ['sometimes', 'string'],
            'deadline' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'in:active,achieved,expired,released'],
        ];
    }
}
