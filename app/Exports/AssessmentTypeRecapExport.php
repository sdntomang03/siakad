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
        return [
            new AssessmentTypeRecapSummarySheet(
                $this->students,
                $this->subjects,
                $this->subjectAverages
            ),
            new AssessmentTypeRecapDetailSheet(
                $this->students,
                $this->subjects,
                $this->usedTypesPerSubject,
                $this->averageScores,
                $this->includeSubjectAverages
            ),
        ];
    }
}
