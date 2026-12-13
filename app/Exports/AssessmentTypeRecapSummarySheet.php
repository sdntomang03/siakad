<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssessmentTypeRecapSummarySheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(
        private Collection $students,
        private Collection $subjects,
        private array $subjectAverages
    ) {}

    public function array(): array
    {
        $subjects = $this->subjects->values();
        $summaries = $this->students->map(function ($student) use ($subjects) {
            $scores = [];
            foreach ($subjects as $subject) {
                $score = $this->subjectAverages[$student->id][$subject->id] ?? null;
                $scores[$subject->id] = $score;
            }

            $availableScores = array_filter($scores, fn ($score) => $score !== null);
            $total = array_sum($availableScores);

            return [
                'student' => $student,
                'scores' => $scores,
                'total' => $total,
                'average' => count($availableScores) > 0 ? round($total / count($availableScores), 1) : null,
            ];
        })->sort(function (array $left, array $right) {
            $leftAverage = $left['average'] ?? -1;
            $rightAverage = $right['average'] ?? -1;
            $byAverage = $rightAverage <=> $leftAverage;

            return $byAverage !== 0
                ? $byAverage
                : strcasecmp($left['student']->nama_lengkap, $right['student']->nama_lengkap);
        })->values();

        $rows = [[
            'No',
            'Peringkat',
            'Nama Siswa',
            ...$subjects->map(fn ($subject) => $subject->nama_mapel)->all(),
            'Jumlah Nilai',
            'Rata-rata',
        ]];
        $rank = 0;
        $previousAverage = null;

        foreach ($summaries as $index => $summary) {
            if ($summary['average'] !== null) {
                if ($previousAverage === null || $summary['average'] !== $previousAverage) {
                    $rank++;
                }
                $previousAverage = $summary['average'];
            }

            $rows[] = [
                $index + 1,
                $summary['average'] === null ? '-' : $rank,
                $summary['student']->nama_lengkap,
                ...$subjects->map(fn ($subject) => $summary['scores'][$subject->id] ?? '')->all(),
                $summary['average'] === null ? '' : round($summary['total'], 1),
                $summary['average'] ?? '',
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Rekap Nilai';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '173C32']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ],
        ];
    }
}
