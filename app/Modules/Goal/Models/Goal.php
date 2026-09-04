<?php

namespace App\Modules\Goal\Models;

use App\Modules\Athlete\Models\Athlete;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goal extends Model
{
    use HasFactory;

    protected $fillable = [
        'athlete_id',
        'type',
        'target_value',
        'reward_type',
        'reward_value',
        'deadline',
        'status',
    ];

    protected static function newFactory(): GoalFactory
    {
        return GoalFactory::new();
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
