<?php

namespace App\Modules\Gamification\Models;

use App\Modules\Athlete\Models\Athlete;
use Database\Factories\BadgeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Badge extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon_url',
        'category',
        'condition_json',
        'xp_reward',
    ];

    protected static function newFactory(): BadgeFactory
    {
        return BadgeFactory::new();
    }

    protected function casts(): array
    {
        return [
            'condition_json' => 'array',
        ];
    }

    public function athletes(): BelongsToMany
    {
        return $this->belongsToMany(
            Athlete::class,
            'athlete_badges',
            'badge_id',
            'athlete_id'
        )->withPivot('earned_at')->withTimestamps();
    }
}
