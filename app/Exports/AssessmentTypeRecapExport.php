<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AssessmentTypeRecapExport implements Export, WithMultipleSheets
{
    public function __construct(
        private Collection $students,
        private Collection $subjects,
        private array $usedTypesPerSubject,
        private array $averageScores,
        private array $subjectAverages,
        private bool $includeSubjectAverages = false
    ) {}

    public function sheets(): array
    {
        $sheets = [
            new AssessmentTypeRecapSummarySheet(
                $this->students,
                $this->subjects,
                $this->subjectAverages
            ),
        ];
        $usedTitles = [mb_strtolower('Rekap Nilai')];

        foreach ($this->subjects as $subject) {
            $sheets[] = new AssessmentTypeRecapDetailSheet(
                $this->students,
                $subject,
                $this->usedTypesPerSubject[$subject->id] ?? [],
                $this->averageScores,
                $this->includeSubjectAverages,
                $this->uniqueSheetTitle($subject->nama_mapel, $usedTitles)
            );
        }

        return $sheets;
    }

    private function uniqueSheetTitle(string $name, array &$usedTitles): string
    {
        $title = preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', trim($name)) ?? '';
        $title = mb_substr(trim($title, " '"), 0, 31);
        $title = $title !== '' ? $title : 'Mata Pelajaran';
        $candidate = $title;
        $suffixNumber = 2;

        while (in_array(mb_strtolower($candidate), $usedTitles, true)) {
            $suffix = ' ('.$suffixNumber++.')';
            $candidate = mb_substr($title, 0, 31 - mb_strlen($suffix)).$suffix;
        }

        $usedTitles[] = mb_strtolower($candidate);

        return $candidate;
    }
}
