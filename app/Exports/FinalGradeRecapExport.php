<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinalGradeRecapExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    private int $rowNumber = 0;

    public function __construct(private Collection $grades, private bool $includeSubject = false) {}

    public function collection(): Collection
    {
        return $this->grades;
    }

    public function headings(): array
    {
        $headings = ['No', 'Nama Siswa'];

        if ($this->includeSubject) {
            $headings[] = 'Mata Pelajaran';
        }

        return [...$headings, 'Nilai Asli Berbobot', 'Nilai Akhir Rapor', 'Predikat'];
    }

    public function map($grade): array
    {
        $row = [
            ++$this->rowNumber,
            $grade->student->nama_lengkap,
        ];

        if ($this->includeSubject) {
            $row[] = $grade->subject->nama_mapel;
        }

        return [...$row, (float) $grade->nilai_asli, (float) $grade->nilai_akhir, $grade->predikat];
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
