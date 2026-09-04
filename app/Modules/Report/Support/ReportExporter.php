<?php

namespace App\Modules\Report\Support;

class ReportExporter
{
    public function overviewToCsv(array $report): string
    {
        $rows = [
            ['section', 'summary'],
        ];

        foreach ($report['summary'] as $key => $value) {
            $rows[] = [$key, (string) $value];
        }

        $rows[] = [];
        $rows[] = ['section', 'athletes'];
        $rows[] = ['athlete_id', 'name', 'email', 'school_id', 'level', 'xp_total'];
        foreach ($report['athletes'] as $athlete) {
            $rows[] = [
                (string) $athlete['athlete_id'],
                (string) $athlete['name'],
                (string) $athlete['email'],
                (string) $athlete['school_id'],
                (string) $athlete['level'],
                (string) $athlete['xp_total'],
            ];
        }

        $rows[] = [];
        $rows[] = ['section', 'academic_evolution'];
        $rows[] = ['year', 'period', 'avg_grade', 'samples'];
        foreach ($report['academic_evolution'] as $row) {
            $rows[] = [
                (string) $row['year'],
                (string) $row['period'],
                (string) $row['avg_grade'],
                (string) $row['samples'],
            ];
        }

        $rows[] = [];
        $rows[] = ['section', 'xp_evolution'];
        $rows[] = ['date', 'xp_total'];
        foreach ($report['xp_evolution'] as $row) {
            $rows[] = [
                (string) $row['date'],
                (string) $row['xp_total'],
            ];
        }

        return $this->buildCsv($rows);
    }

    public function individualToCsv(array $report): string
    {
        $rows = [
            ['section', 'athlete'],
            ['id', (string) $report['athlete']['id']],
            ['name', (string) $report['athlete']['name']],
            ['email', (string) $report['athlete']['email']],
            ['school_id', (string) $report['athlete']['school_id']],
            ['position', (string) ($report['athlete']['position'] ?? '')],
            ['level', (string) $report['athlete']['level']],
            ['xp_total', (string) $report['athlete']['xp_total']],
            [],
            ['section', 'report_cards'],
            ['id', 'year', 'period', 'avg_grade'],
        ];

        foreach ($report['report_cards'] as $card) {
            $rows[] = [
                (string) $card['id'],
                (string) $card['year'],
                (string) $card['period'],
                (string) $card['avg_grade'],
            ];
        }

        $rows[] = [];
        $rows[] = ['section', 'goals'];
        $rows[] = ['id', 'type', 'target_value', 'status', 'reward_type', 'reward_value', 'deadline'];
        foreach ($report['goals'] as $goal) {
            $rows[] = [
                (string) $goal['id'],
                (string) $goal['type'],
                (string) $goal['target_value'],
                (string) $goal['status'],
                (string) $goal['reward_type'],
                (string) $goal['reward_value'],
                (string) ($goal['deadline'] ?? ''),
            ];
        }

        $rows[] = [];
        $rows[] = ['section', 'attendance_summary'];
        foreach ($report['attendance']['summary'] as $key => $value) {
            $rows[] = [$key, (string) $value];
        }

        $rows[] = [];
        $rows[] = ['section', 'attendance_records'];
        $rows[] = ['id', 'session_id', 'date', 'time', 'present', 'justified', 'is_highlight', 'coach_name'];
        foreach ($report['attendance']['records'] as $record) {
            $rows[] = [
                (string) $record['id'],
                (string) $record['session_id'],
                (string) ($record['date'] ?? ''),
                (string) ($record['time'] ?? ''),
                (string) ($record['present'] ? '1' : '0'),
                (string) ($record['justified'] ? '1' : '0'),
                (string) ($record['is_highlight'] ? '1' : '0'),
                (string) ($record['coach']['name'] ?? ''),
            ];
        }

        $rows[] = [];
        $rows[] = ['section', 'xp_transactions'];
        $rows[] = ['id', 'amount', 'reason', 'reference_type', 'reference_id', 'created_at'];
        foreach ($report['achievements']['xp_transactions'] as $tx) {
            $rows[] = [
                (string) $tx['id'],
                (string) $tx['amount'],
                (string) $tx['reason'],
                (string) ($tx['reference_type'] ?? ''),
                (string) ($tx['reference_id'] ?? ''),
                (string) ($tx['created_at'] ?? ''),
            ];
        }

        $rows[] = [];
        $rows[] = ['section', 'badges'];
        $rows[] = ['id', 'name', 'slug', 'category', 'xp_reward', 'earned_at'];
        foreach ($report['achievements']['badges'] as $badge) {
            $rows[] = [
                (string) $badge['id'],
                (string) $badge['name'],
                (string) $badge['slug'],
                (string) ($badge['category'] ?? ''),
                (string) $badge['xp_reward'],
                (string) ($badge['earned_at'] ?? ''),
            ];
        }

        return $this->buildCsv($rows);
    }

    public function overviewToPdf(array $report): string
    {
        $lines = [
            'Admin Overview Report',
            'Athletes count: '.$report['summary']['athletes_count'],
            'Report cards count: '.$report['summary']['report_cards_count'],
            'Attendance rate: '.$report['summary']['attendance_rate'].'%',
            'Average academic score: '.$report['summary']['avg_academic_score'],
            'XP total: '.$report['summary']['xp_total'],
        ];

        if (! empty($report['academic_evolution'])) {
            $first = $report['academic_evolution'][0];
            $lines[] = 'Academic evolution sample: '.$first['year'].' '.$first['period'].' avg '.$first['avg_grade'];
        }

        if (! empty($report['xp_evolution'])) {
            $first = $report['xp_evolution'][0];
            $lines[] = 'XP evolution sample: '.$first['date'].' total '.$first['xp_total'];
        }

        return $this->buildSimplePdf($lines);
    }

    public function individualToPdf(array $report): string
    {
        $lines = [
            'Admin Individual Report',
            'Athlete: '.$report['athlete']['name'].' (#'.$report['athlete']['id'].')',
            'School: '.$report['athlete']['school_id'],
            'Level: '.$report['athlete']['level'],
            'XP total: '.$report['athlete']['xp_total'],
            'Report cards: '.count($report['report_cards']),
            'Goals: '.count($report['goals']),
            'Attendance rate: '.$report['attendance']['summary']['rate'].'%',
            'XP in period: '.$report['achievements']['xp_total_period'],
            'Badges: '.count($report['achievements']['badges']),
        ];

        return $this->buildSimplePdf($lines);
    }

    public function monthlyToPdf(array $report): string
    {
        $lines = [
            'Monthly Athlete Report',
            'Month: '.($report['month_label'] ?? $report['month'] ?? ''),
            'Athlete: '.($report['athlete_name'] ?? 'Unknown'),
            'Athlete id: '.($report['athlete_id'] ?? ''),
            'Presences: '.($report['presences'] ?? 0),
            'Report cards published: '.($report['grades_count'] ?? 0),
            'XP gained: '.($report['xp_gained'] ?? 0),
            'Badges unlocked: '.($report['badges_unlocked'] ?? 0),
        ];

        return $this->buildSimplePdf($lines);
    }

    private function buildCsv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content === false ? '' : $content;
    }

    private function buildSimplePdf(array $lines): string
    {
        $cleanLines = array_values(array_filter(array_map(
            fn ($line) => trim((string) $line),
            $lines
        ), fn ($line) => $line !== ''));

        $content = "BT\n/F1 12 Tf\n14 TL\n50 790 Td\n";

        foreach ($cleanLines as $index => $line) {
            $escaped = $this->escapePdfText($line);
            if ($index === 0) {
                $content .= "({$escaped}) Tj\n";

                continue;
            }

            $content .= "T*\n({$escaped}) Tj\n";
        }

        $content .= 'ET';

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj',
            '4 0 obj << /Length '.strlen($content).' >> stream'."\n{$content}\n".'endstream endobj',
            '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object."\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n";
        $pdf .= '0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$index])."\n";
        }

        $pdf .= 'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= 'startxref'."\n";
        $pdf .= $xrefOffset."\n";
        $pdf .= '%%EOF';

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            $text
        );
    }
}
