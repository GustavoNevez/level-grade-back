<?php

namespace App\Jobs;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Notification\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class MonthlyReportJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $lastMonth = Carbon::now()->subMonth();
        $start = $lastMonth->copy()->startOfMonth();
        $end = $lastMonth->copy()->endOfMonth();

        $athletes = Athlete::with(['user', 'reportCards', 'attendance', 'badges', 'xpTransactions'])->get();

        foreach ($athletes as $athlete) {
            $presences = $athlete->attendance()
                ->where('present', true)
                ->whereHas('session', fn ($q) => $q->whereBetween('date', [$start, $end]))
                ->count();

            $grades = $athlete->reportCards()
                ->whereYear('created_at', $lastMonth->year)
                ->whereMonth('created_at', $lastMonth->month)
                ->get();

            $xpGained = $athlete->xpTransactions()
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');

            $badgesUnlocked = \Illuminate\Support\Facades\DB::table('athlete_badges')
                ->where('athlete_id', $athlete->id)
                ->whereBetween('earned_at', [$start, $end])
                ->count();

            $reportData = [
                'month' => $lastMonth->format('Y-m'),
                'presences' => $presences,
                'grades_count' => $grades->count(),
                'xp_gained' => $xpGained,
                'badges_unlocked' => $badgesUnlocked,
            ];

            // TODO: implementar com DomPDF - gerar PDF do relatório

            $parentUser = $athlete->user;
            if ($parentUser) {
                Notification::create([
                    'user_id' => $parentUser->id,
                    'type' => 'monthly_report_ready',
                    'title' => 'Relatório mensal disponível',
                    'body' => "O relatório de {$lastMonth->translatedFormat('F Y')} do atleta está disponível.",
                    'data_json' => $reportData,
                ]);
            }
        }
    }
}
