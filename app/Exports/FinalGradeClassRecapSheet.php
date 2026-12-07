<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinalGradeClassRecapSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithStyles, WithTitle
{
    public function __construct(private Collection $grades) {}

    public function array(): array
    {
        $subjects = $this->grades
            ->sortBy('subject_id')
            ->unique('subject_id')
            ->values();
        $rows = [[
            'No',
            'Peringkat',
            'Nama Siswa',
            ...$subjects->map(fn ($grade) => $grade->subject->nama_mapel)->all(),
            'Rata-rata',
        ]];

        $studentSummaries = $this->grades->groupBy('student_id')->map(function (Collection $studentGrades) use ($subjects) {
            $gradesBySubject = $studentGrades->keyBy('subject_id');
            $subjectScores = $subjects
                ->map(fn ($subjectGrade) => $gradesBySubject->get($subjectGrade->subject_id)?->nilai_akhir)
                ->filter(fn ($score) => $score !== null)
                ->map(fn ($score) => (int) round($score));

            return [
                'student' => $studentGrades->first()->student,
                'grades' => $gradesBySubject,
                'average' => (float) ($subjectScores->avg() ?? 0),
            ];
        })->sort(function (array $left, array $right) {
            $byAverage = $right['average'] <=> $left['average'];

            return $byAverage !== 0
                ? $byAverage
                : strcasecmp($left['student']->nama_lengkap, $right['student']->nama_lengkap);
        })->values();

        $rank = 0;
        $previousAverage = null;
        foreach ($studentSummaries as $index => $summary) {
            if ($previousAverage === null || $summary['average'] !== $previousAverage) {
                $rank = $index + 1;
            }

            $rows[] = [
                $index + 1,
                $rank,
                $summary['student']->nama_lengkap,
                ...$subjects
                    ->map(fn ($subjectGrade) => $summary['grades']->get($subjectGrade->subject_id)?->nilai_akhir === null
                        ? ''
                        : (int) round($summary['grades']->get($subjectGrade->subject_id)->nilai_akhir))
                    ->all(),
                (int) round($summary['average']),
            ];

            $previousAverage = $summary['average'];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Rekap Semua Mapel';
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '173C32']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '173C32']]],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $sheet->getHighestColumn();
                $lastRow = $sheet->getHighestRow();

                $sheet->freezePane('D2');
                $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle('A1:'.$lastColumn.$lastRow)
                    ->getBorders()
                    ->getBottom()
                    ->setBorderStyle(Border::BORDER_HAIR);
                $sheet->getStyle('A2:'.$lastColumn.$lastRow)
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('A2:B'.$lastRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D2:'.$lastColumn.$lastRow)
                    ->getNumberFormat()
                    ->setFormatCode('0');
                $sheet->getStyle('D2:'.$lastColumn.$lastRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getColumnDimension('A')->setWidth(8);
                $sheet->getColumnDimension('B')->setWidth(12);
                $sheet->getColumnDimension('C')->setWidth(28);
                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setRowsToRepeatAtTopByStartAndEnd(1, 1);
            },
        ];
    }
}
