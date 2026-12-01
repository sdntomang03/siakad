<?php

namespace App\Exports;

use App\Models\Extracurricular;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExtracurricularsExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly int $schoolId,
        private readonly ?int $academicYearId,
        private readonly ?int $classroomId = null
    ) {}

    public function sheets(): array
    {
        $sheets = [
            new ExtracurricularSummarySheet(
                $this->schoolId,
                $this->academicYearId,
                $this->classroomId
            ),
        ];
        $usedTitles = ['rekap siswa'];

        foreach (Extracurricular::query()
            ->where('school_id', $this->schoolId)
            ->orderBy('nama_ekskul')
            ->get() as $extracurricular) {
            $title = $this->uniqueSheetTitle($extracurricular->nama_ekskul, $usedTitles);
            $sheets[] = new ExtracurricularParticipantsSheet(
                $this->schoolId,
                $this->academicYearId,
                $this->classroomId,
                $extracurricular->id,
                $title
            );
        }

        return $sheets;
    }

    public function collection(): Collection
    {
        return $this->summarySheet()->collection();
    }

    public function headings(): array
    {
        return $this->summarySheet()->headings();
    }

    public function map(Student $student): array
    {
        return $this->summarySheet()->map($student);
    }

    private function summarySheet(): ExtracurricularSummarySheet
    {
        return new ExtracurricularSummarySheet(
            $this->schoolId,
            $this->academicYearId,
            $this->classroomId
        );
    }

    private function uniqueSheetTitle(string $name, array &$usedTitles): string
    {
        $title = preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', trim($name)) ?? '';
        $title = mb_substr(trim($title, " '"), 0, 31);
        $title = $title !== '' ? $title : 'Ekstrakurikuler';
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
