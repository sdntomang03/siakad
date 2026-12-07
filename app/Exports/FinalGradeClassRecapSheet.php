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

class FinalGradeClassRecapSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStyles, WithTitle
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
            'Nama Siswa',
            ...$subjects->map(fn ($grade) => $grade->subject->nama_mapel)->all(),
            'Rata-rata',
        ]];

        foreach ($this->grades->groupBy('student_id')->sortKeys()->values() as $index => $studentGrades) {
            $gradesBySubject = $studentGrades->keyBy('subject_id');
            $subjectScores = $subjects
                ->map(fn ($subjectGrade) => $gradesBySubject->get($subjectGrade->subject_id)?->nilai_akhir)
                ->filter(fn ($score) => $score !== null)
                ->map(fn ($score) => (float) $score);

            $rows[] = [
                $index + 1,
                $studentGrades->first()->student->nama_lengkap,
                ...$subjects
                    ->map(fn ($subjectGrade) => $gradesBySubject->get($subjectGrade->subject_id)?->nilai_akhir ?? '')
                    ->all(),
                round($subjectScores->avg(), 2),
            ];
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
        return [1 => ['font' => ['bold' => true]]];
    }
}
