<?php

namespace App\Jobs;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Notification\Services\NotificationService;
use App\Modules\Report\Support\ReportExporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class MonthlyReportJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        /** @var ReportExporter $reportExporter */
        $reportExporter = App::make(ReportExporter::class);
        /** @var NotificationService $notificationService */
        $notificationService = App::make(NotificationService::class);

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
                'month_label' => $lastMonth->translatedFormat('F Y'),
                'athlete_id' => $athlete->id,
                'athlete_name' => $athlete->user?->name,
                'presences' => $presences,
                'grades_count' => $grades->count(),
                'xp_gained' => $xpGained,
                'badges_unlocked' => $badgesUnlocked,
            ];

            $pdf = $reportExporter->monthlyToPdf($reportData);
            $filePath = sprintf(
                'reports/monthly/%s/athlete-%d.pdf',
                $reportData['month'],
                $athlete->id
            );

            Storage::disk('public')->put($filePath, $pdf);

            $context = [
                ...$reportData,
                'report_path' => $filePath,
                'report_url' => Storage::disk('public')->url($filePath),
            ];

            if ($athlete->parents()->exists()) {
                $notificationService->notifyUsers(
                    $athlete->parents()->get(),
                    'monthly_report_ready',
                    'Relatorio mensal disponivel',
                    "O relatorio de {$lastMonth->translatedFormat('F Y')} de {$athlete->user?->name} esta pronto.",
                    'ReportCardDetail',
                    ['athlete_id' => $athlete->id],
                    $context
                );
            }
        }
    }
}
