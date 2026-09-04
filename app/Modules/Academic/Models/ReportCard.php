<?php

namespace App\Modules\Academic\Models;

use App\Modules\Athlete\Models\Athlete;
use App\Models\User;
use Database\Factories\ReportCardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'athlete_id',
        'period',
        'year',
        'grades_json',
        'avg_grade',
        'inserted_by',
    ];

    protected static function newFactory(): ReportCardFactory
    {
        return ReportCardFactory::new();
    }

    protected function casts(): array
    {
        return [
            'grades_json' => 'array',
            'avg_grade' => 'float',
        ];
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }
}
