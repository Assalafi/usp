<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class AvailableBedSpacesExport implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function __construct(private array $rows, private array $summary) {}

    public function array(): array
    {
        return array_merge([
            ['AVAILABLE BED SPACES REPORT'],
            ['Generated', now()->format('d M Y, h:i A')],
            ['Filters', $this->summary['filters'] ?? 'All locations'],
            ['SUMMARY'],
            ['Spaces in this view', $this->summary['total'] ?? 0],
            ['Available to assign', $this->summary['available'] ?? 0],
            ['Occupied', $this->summary['occupied'] ?? 0],
            ['S/N', 'Hall', 'Block', 'Room', 'Bed', 'Category', 'Room type', 'Assignment type', 'Status', 'Student ID', 'Student name', 'Faculty / college', 'Department', 'Programme', 'Level', 'Gender', 'Amount', 'Payment method', 'Hostel session', 'Flag status'],
        ], $this->rows);
    }

    public function title(): string { return 'Available bed spaces'; }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $sheet->mergeCells('A1:T1');
            $sheet->mergeCells('A4:T4');
            $sheet->mergeCells('B2:T2');
            $sheet->mergeCells('B3:T3');
            $sheet->getStyle('A1')->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '155E8A']],
                'alignment' => ['horizontal' => 'center'],
            ]);
            $sheet->getStyle('A4')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '155E8A']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E8F4FA']],
            ]);
            $sheet->getStyle('A5:A7')->getFont()->setBold(true);
            $sheet->getStyle('A8:T8')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '168ACB']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ]);
            $lastRow = 8 + count($this->rows);
            $sheet->getStyle('Q9:Q' . max(9, $lastRow))->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('B2:B3')->getFont()->setItalic(true);
            $sheet->freezePane('A9');
            $sheet->setAutoFilter('A8:T' . max(8, $lastRow));
            $sheet->getRowDimension(1)->setRowHeight(28);
            $sheet->getRowDimension(8)->setRowHeight(32);
        }];
    }
}
