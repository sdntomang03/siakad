<?php

namespace App\Exports;

use App\Models\Subject;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssessmentTypeRecapDetailSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(
        private Collection $students,
        private Subject $subject,
        private array $assessmentTypes,
        private array $averageScores,
        private bool $includeSubjectAverage,
        private string $sheetTitle
    ) {}

    public function array(): array
    {
        $headings = ['No', 'Nama Siswa'];
        $typeColumns = [];

        foreach ($this->assessmentTypes as $type) {
            $headings[] = $type->nama;
            $typeColumns[] = [
                'column' => Coordinate::stringFromColumnIndex(count($headings)),
                'weight' => (float) ($type->bobot ?? 1),
            ];
        }

        if ($this->includeSubjectAverage && count($this->assessmentTypes) > 1) {
            $headings[] = 'Rata-Rata';
        }

        $rows = [$headings];
        foreach ($this->students as $index => $student) {
            $row = [$index + 1, $student->nama_lengkap];
            $excelRow = $index + 2;

            foreach ($this->assessmentTypes as $type) {
                $row[] = $this->averageScores[$student->id][$this->subject->id][$type->id] ?? '';
            }

            if ($this->includeSubjectAverage && count($this->assessmentTypes) > 1) {
                $row[] = $this->subjectAverageFormula($typeColumns, $excelRow);
            }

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

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
