<?php

namespace App\Modules\Goal\Models;

use App\Modules\Athlete\Models\Athlete;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    protected $fillable = [
        'goal_id',
        'athlete_id',
        'amount',
        'status',
        'released_at',
        'released_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
            'released_at' => 'datetime',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
