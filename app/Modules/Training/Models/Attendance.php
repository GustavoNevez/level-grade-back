<?php

namespace App\Modules\Training\Models;

use App\Modules\Athlete\Models\Athlete;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'session_id',
        'athlete_id',
        'present',
        'justified',
        'note',
        'is_highlight',
    ];

    protected static function newFactory(): AttendanceFactory
    {
        return AttendanceFactory::new();
    }

    protected function casts(): array
    {
        return [
            'present' => 'boolean',
            'justified' => 'boolean',
            'is_highlight' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'session_id');
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }
}
