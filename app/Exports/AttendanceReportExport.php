<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AttendanceReportExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(private array $reportData) {}

    public function array(): array
    {
        $rows = [];

        foreach ($this->reportData as $className => $students) {
            foreach ($students as $index => $student) {
                $rows[] = [
                    $className,
                    $index + 1,
                    $student['nama'],
                    $student['nisn'] ?? '',
                    $student['sakit'],
                    $student['izin'],
                    $student['alfa'],
                ];
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Kelas',
            'No',
            'Nama Siswa',
            'NISN',
            'Sakit',
            'Izin',
            'Alfa',
        ];
    }
}
