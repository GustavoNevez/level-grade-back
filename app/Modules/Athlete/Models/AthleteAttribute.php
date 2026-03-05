<?php

namespace App\Modules\Athlete\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AthleteAttribute extends Model
{
    use HasFactory;

    protected $fillable = [
        'athlete_id',
        'speed',
        'technique',
        'tactical',
        'discipline',
        'academic_score',
    ];

    protected function casts(): array
    {
        return [
            'academic_score' => 'float',
        ];
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }
}
