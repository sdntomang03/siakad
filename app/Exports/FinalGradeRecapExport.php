<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FinalGradeRecapExport implements Export, WithMultipleSheets
{
    public function __construct(private Collection $grades, private bool $splitBySubject = false) {}

    public function sheets(): array
    {
        $gradeGroups = $this->splitBySubject
            ? $this->grades->groupBy('subject_id')->values()
            : collect([$this->grades]);
        $usedTitles = [];

        return $gradeGroups
            ->map(function (Collection $grades) use (&$usedTitles) {
                $subjectName = $grades->first()?->subject?->nama_mapel ?? 'Mata Pelajaran';
                $title = $this->splitBySubject
                    ? $this->uniqueSheetTitle($subjectName, $usedTitles)
                    : 'Nilai Rapor';

                return new FinalGradeRecapSheet($grades, $title);
            })
            ->all();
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
