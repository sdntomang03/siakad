<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FinalGradeRecapExport implements Export, WithMultipleSheets
{
    public function __construct(private Collection $grades, private bool $includeAllSubjects = false) {}

    public function sheets(): array
    {
        if ($this->includeAllSubjects) {
            return [new FinalGradeClassRecapSheet($this->grades)];
        }

        return [new FinalGradeRecapSheet($this->grades, 'Nilai Rapor')];
    }
}
