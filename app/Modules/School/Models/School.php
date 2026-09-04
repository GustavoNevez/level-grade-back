<?php

namespace App\Modules\School\Models;

use App\Models\User;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'plan_type',
        'settings_json',
        'active',
    ];

    protected static function newFactory(): SchoolFactory
    {
        return SchoolFactory::new();
    }

    protected function casts(): array
    {
        return [
            'settings_json' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
