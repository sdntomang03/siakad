<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssessmentTypeRecapExport implements FromArray, ShouldAutoSize, WithStyles
{
    public function __construct(
        private Collection $students,
        private Collection $subjects,
        private array $usedTypesPerSubject,
        private array $averageScores,
        private array $studentAverages,
        private array $studentRanks,
        private bool $includeSubjectAverages = false
    ) {}

    public function array(): array
    {
        $headings = ['No', 'Nama Siswa'];
        $typeColumnsBySubject = [];

        foreach ($this->subjects as $subject) {
            $types = $this->usedTypesPerSubject[$subject->id] ?? [];
            if ($types === []) {
                continue;
            }

            $typeColumns = [];
            foreach ($types as $type) {
                $headings[] = $subject->nama_mapel.' - '.$type->nama;
                $typeColumns[] = [
                    'column' => Coordinate::stringFromColumnIndex(count($headings)),
                    'weight' => (float) ($type->bobot ?? 1),
                ];
            }

            $typeColumnsBySubject[$subject->id] = $typeColumns;
            if ($this->includeSubjectAverages && count($types) > 1) {
                $headings[] = $subject->nama_mapel.' - Rata-Rata';
            }
        }

        $headings[] = 'Rata-rata Total';
        $headings[] = 'Peringkat';
        $rows = [$headings];

        foreach ($this->students as $index => $student) {
            $row = [$index + 1, $student->nama_lengkap];
            $excelRow = $index + 2;

            foreach ($this->subjects as $subject) {
                $types = $this->usedTypesPerSubject[$subject->id] ?? [];
                if ($types === []) {
                    continue;
                }

                foreach ($types as $type) {
                    $row[] = $this->averageScores[$student->id][$subject->id][$type->id] ?? '';
                }

                if ($this->includeSubjectAverages && count($types) > 1) {
                    $row[] = $this->subjectAverageFormula(
                        $typeColumnsBySubject[$subject->id],
                        $excelRow
                    );
                }
            }

            $average = $this->studentAverages[$student->id] ?? 0;
            $row[] = $average > 0 ? $average : '';
            $row[] = $this->studentRanks[$student->id] ?? '-';
            $rows[] = $row;
        }

        return $rows;
    }

    private function subjectAverageFormula(array $typeColumns, int $row): string
    {
        $weightedScores = [];
        $weights = [];

        foreach ($typeColumns as ['column' => $column, 'weight' => $weight]) {
            $cell = $column.$row;
            $weight = rtrim(rtrim(number_format($weight, 8, '.', ''), '0'), '.');
            $weight = $weight === '' ? '0' : $weight;

            $weightedScores[] = $cell.'*'.$weight;
            $weights[] = 'IF(ISNUMBER('.$cell.'),'.$weight.',0)';
        }

        return '=IFERROR(('.implode('+', $weightedScores).')/SUM('.implode(',', $weights).'),"")';
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
