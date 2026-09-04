<?php

namespace App\Modules\Announcement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleAnnouncementPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['coach', 'admin', 'super_admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'pinned' => ['required', 'boolean'],
        ];
    }
}
