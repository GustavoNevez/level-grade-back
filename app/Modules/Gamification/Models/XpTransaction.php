<?php

namespace App\Modules\Gamification\Models;

use App\Modules\Athlete\Models\Athlete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class XpTransaction extends Model
{
    protected $fillable = [
        'athlete_id',
        'amount',
        'reason',
        'reference_type',
        'reference_id',
    ];

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }
}
