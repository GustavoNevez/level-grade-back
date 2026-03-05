<?php

namespace App\Modules\Gamification\Services;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Notification\Models\Notification;

class XpService
{
    private const LEVEL_THRESHOLDS = [
        1 => 0,
        2 => 500,
        3 => 1200,
        4 => 2500,
        5 => 5000,
    ];

    public function credit(
        int $athleteId,
        int $amount,
        string $reason,
        int|string|null $referenceId = null,
        ?string $referenceType = null
    ): void {
        $athlete = Athlete::findOrFail($athleteId);

        XpTransaction::create([
            'athlete_id' => $athleteId,
            'amount' => $amount,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);

        $athlete->increment('xp_total', $amount);
        $athlete->refresh();

        $newLevel = $this->calculateLevel($athlete->xp_total);
        if ($newLevel > $athlete->level) {
            $athlete->update(['level' => $newLevel]);

            $user = $athlete->user;
            if ($user) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'level_up',
                    'title' => 'Subiu de nível!',
                    'body' => "Parabéns! Você alcançou o nível {$newLevel}.",
                    'data_json' => ['level' => $newLevel, 'athlete_id' => $athleteId],
                ]);
            }
        }
    }

    private function calculateLevel(int $xpTotal): int
    {
        $level = 1;
        foreach (self::LEVEL_THRESHOLDS as $lvl => $threshold) {
            if ($xpTotal >= $threshold) {
                $level = $lvl;
            }
        }

        return $level;
    }
}
