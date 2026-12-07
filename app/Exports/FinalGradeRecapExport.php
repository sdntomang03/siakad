<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FinalGradeRecapExport implements Export, WithMultipleSheets
{
    public function __construct(
        private Collection $grades,
        private bool $includeAllSubjects = false,
        private array $usedTypesPerSubject = [],
        private array $averageScores = []
    ) {}

    public function sheets(): array
    {
        $gradeGroups = $this->includeAllSubjects
            ? $this->grades->groupBy('subject_id')->sortKeys()
            : collect([$this->grades->first()?->subject_id => $this->grades]);
        $sheets = [];
        $usedTitles = $this->includeAllSubjects ? [mb_strtolower('Rekap Semua Mapel')] : [];

        if ($this->includeAllSubjects) {
            $sheets[] = new FinalGradeClassRecapSheet($this->grades);
        }

        foreach ($gradeGroups as $subjectId => $grades) {
            $subjectName = $grades->first()?->subject?->nama_mapel ?? 'Mata Pelajaran';
            $title = $this->includeAllSubjects
                ? $this->uniqueSheetTitle($subjectName, $usedTitles)
                : 'Nilai Rapor';
            $types = collect($this->usedTypesPerSubject[$subjectId] ?? [])
                ->sortBy('nama')
                ->values();

            $sheets[] = new FinalGradeSubjectRecapSheet(
                $grades,
                $types,
                $this->averageScores,
                $title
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
