<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExtracurricularSummarySheet extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    private bool $hasStudents = false;

    public function __construct(
        private readonly int $schoolId,
        private readonly ?int $academicYearId,
        private readonly ?int $classroomId
    ) {}

    public function collection(): Collection
    {
        $students = Student::query()
            ->where('school_id', $this->schoolId)
            ->when(
                $this->classroomId,
                fn ($students) => $students->whereHas('classrooms', fn ($classrooms) => $classrooms
                    ->where('classrooms.id', $this->classroomId)
                    ->where('classrooms.school_id', $this->schoolId)
                    ->when(
                        $this->academicYearId,
                        fn ($classrooms) => $classrooms->where('academic_year_id', $this->academicYearId)
                    ))
            )
            ->with([
                'extracurriculars' => fn ($query) => $query
                    ->where('school_id', $this->schoolId)
                    ->orderBy('nama_ekskul'),
                'classrooms' => fn ($classrooms) => $classrooms
                    ->where('school_id', $this->schoolId)
                    ->when(
                        $this->academicYearId,
                        fn ($classrooms) => $classrooms->where('academic_year_id', $this->academicYearId),
                        fn ($classrooms) => $classrooms->whereNull('classrooms.id')
                    )
                    ->when(
                        $this->classroomId,
                        fn ($classrooms) => $classrooms->where('classrooms.id', $this->classroomId)
                    )
                    ->orderBy('nama_kelas'),
            ])
            ->orderBy('nama_lengkap')
            ->get();

        $this->hasStudents = $students->isNotEmpty();

        return $students;
    }

    public function headings(): array
    {
        return ['NISN', 'NIPD', 'Nama Siswa', 'Kelas', 'Ekstrakurikuler'];
    }

    public function map(mixed $student): array
    {
        $classroom = $student->classrooms->first();

        return [
            $student->nisn,
            $student->nipd,
            $student->nama_lengkap,
            $classroom ? trim($classroom->tingkat.' '.$classroom->nama_kelas) : '',
            $student->extracurriculars->pluck('nama_ekskul')->implode(', '),
        ];
    }

    public function title(): string
    {
        return 'Rekap Siswa';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '173C32']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '173C32']]],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getRowDimension(1)->setRowHeight(26);
                $lastColumn = $sheet->getHighestColumn();
                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle('A1:'.$lastColumn.$lastRow)
                    ->getBorders()
                    ->getBottom()
                    ->setBorderStyle(Border::BORDER_HAIR);

                if ($this->hasStudents) {
                    $sheet->getStyle('A2:'.$lastColumn.$lastRow)
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);
                } else {
                    $sheet->setCellValue('A2', 'Belum ada data siswa untuk cakupan rekap ini.');
                    $sheet->mergeCells('A2:E2');
                }
            },
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
