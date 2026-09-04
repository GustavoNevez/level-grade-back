<?php

namespace App\Modules\Athlete\Models;

use App\Models\User;
use Database\Factories\AthleteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Athlete extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'dob',
        'position',
        'xp_total',
        'level',
        'invite_token',
    ];

    protected static function newFactory(): AthleteFactory
    {
        return AthleteFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attributes(): HasOne
    {
        return $this->hasOne(AthleteAttribute::class, 'athlete_id');
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(\App\Modules\Academic\Models\ReportCard::class, 'athlete_id');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(\App\Modules\Goal\Models\Goal::class, 'athlete_id');
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(
            \App\Modules\Gamification\Models\Badge::class,
            'athlete_badges',
            'athlete_id',
            'badge_id'
        )->withPivot('earned_at')->withTimestamps();
    }

    public function xpTransactions(): HasMany
    {
        return $this->hasMany(\App\Modules\Gamification\Models\XpTransaction::class, 'athlete_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(\App\Modules\Training\Models\Attendance::class, 'athlete_id');
    }

    public function parents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'athlete_parents', 'athlete_id', 'parent_id');
    }
}
