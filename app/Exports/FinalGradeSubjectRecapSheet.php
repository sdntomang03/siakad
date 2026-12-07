<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinalGradeSubjectRecapSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStyles, WithTitle
{
    public function __construct(
        private Collection $grades,
        private Collection $assessmentTypes,
        private array $averageScores,
        private string $sheetTitle
    ) {}

    public function array(): array
    {
        $subjectId = $this->grades->first()->subject_id;
        $rows = [[
            'No',
            'Nama Siswa',
            ...$this->assessmentTypes->map(fn ($type) => $type->nama)->all(),
            'Nilai Asli Berbobot',
            'Nilai Akhir Rapor',
            'Predikat',
        ]];

        foreach ($this->grades as $index => $grade) {
            $rows[] = [
                $index + 1,
                $grade->student->nama_lengkap,
                ...$this->assessmentTypes
                    ->map(fn ($type) => $this->averageScores[$grade->student_id][$subjectId][$type->id] ?? '')
                    ->all(),
                (float) $grade->nilai_asli,
                (float) $grade->nilai_akhir,
                $grade->predikat,
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return $this->sheetTitle;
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
        return [1 => ['font' => ['bold' => true]]];
    }
}
