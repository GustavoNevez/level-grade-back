<?php

namespace App\Modules\Announcement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['coach', 'admin', 'super_admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string'],
            'body' => ['sometimes', 'string'],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
