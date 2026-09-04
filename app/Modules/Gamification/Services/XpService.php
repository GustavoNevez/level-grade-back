<?php

namespace App\Modules\Gamification\Services;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Notification\Services\NotificationService;

class XpService
{
    private const LEVEL_THRESHOLDS = [
        1 => 0,
        2 => 500,
        3 => 1200,
        4 => 2500,
        5 => 5000,
    ];

    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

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

        $this->notificationService->notifyAthleteAndParents(
            $athlete,
            'xp_credited',
            'XP creditado',
            "Voce recebeu {$amount} XP.",
            'AthleteProgress',
            ['athlete_id' => $athlete->id],
            ['reason' => $reason, 'amount' => $amount]
        );

        $newLevel = $this->calculateLevel($athlete->xp_total);
        if ($newLevel > $athlete->level) {
            $athlete->update(['level' => $newLevel]);

            $this->notificationService->notifyAthleteAndParents(
                $athlete,
                'level_up',
                'Subiu de nivel',
                "Parabens! Nivel {$newLevel} alcançado.",
                'AthleteProgress',
                ['athlete_id' => $athleteId],
                ['level' => $newLevel]
            );
        }
    }

    public function debit(
        int $athleteId,
        int $amount,
        string $reason,
        int|string|null $referenceId = null,
        ?string $referenceType = null
    ): void {
        if ($amount <= 0) {
            return;
        }

        $athlete = Athlete::findOrFail($athleteId);

        XpTransaction::create([
            'athlete_id' => $athleteId,
            'amount' => -1 * $amount,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);

        $newXpTotal = max(0, $athlete->xp_total - $amount);
        $athlete->update(['xp_total' => $newXpTotal]);

        $newLevel = $this->calculateLevel($newXpTotal);
        if ($newLevel !== $athlete->level) {
            $athlete->update(['level' => $newLevel]);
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
