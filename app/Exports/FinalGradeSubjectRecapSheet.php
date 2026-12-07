<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinalGradeSubjectRecapSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithStyles, WithTitle
{
    public function __construct(
        private Collection $grades,
        private Collection $assessmentTypes,
        private array $averageScores,
        private string $sheetTitle
    ) {}

    public function array(): array
    {
        $subjectId = $this->grades->first()->subject_id;
        $rows = [[
            'No',
            'Nama Siswa',
            ...$this->assessmentTypes->map(fn ($type) => $type->nama)->all(),
            'Nilai Asli Berbobot',
            'Nilai Akhir Rapor',
            'Predikat',
        ]];

        foreach ($this->grades as $index => $grade) {
            $rows[] = [
                $index + 1,
                $grade->student->nama_lengkap,
                ...$this->assessmentTypes
                    ->map(fn ($type) => $this->averageScores[$grade->student_id][$subjectId][$type->id] ?? '')
                    ->all(),
                (float) $grade->nilai_asli,
                (int) round($grade->nilai_akhir),
                $grade->predikat,
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return $this->sheetTitle;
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
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '173C32']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '173C32']]],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $weightedColumn = Coordinate::stringFromColumnIndex(3 + $this->assessmentTypes->count());
                $finalColumn = Coordinate::stringFromColumnIndex(4 + $this->assessmentTypes->count());
                $lastColumn = Coordinate::stringFromColumnIndex(5 + $this->assessmentTypes->count());

                $sheet->freezePane('C2');
                $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle('A1:'.$lastColumn.$lastRow)
                    ->getBorders()
                    ->getBottom()
                    ->setBorderStyle(Border::BORDER_HAIR);
                $sheet->getStyle('A2:'.$lastColumn.$lastRow)
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('A2:A'.$lastRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('C2:'.$weightedColumn.$lastRow)
                    ->getNumberFormat()
                    ->setFormatCode('0.##');
                $sheet->getStyle('C2:'.$finalColumn.$lastRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle($finalColumn.'2:'.$finalColumn.$lastRow)
                    ->getNumberFormat()
                    ->setFormatCode('0');
                $sheet->getStyle($lastColumn.'2:'.$lastColumn.$lastRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setRowsToRepeatAtTopByStartAndEnd(1, 1);
            },
        ];
    }
}
