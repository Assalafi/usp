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
        $rows = [
            ['AVAILABLE BED SPACES REPORT'],
            ['Generated', now()->format('d M Y, h:i A')],
            ['Filters', $this->summary['filters'] ?? 'All locations'],
            ['SUMMARY'],
            ['Spaces in this view', $this->summary['total'] ?? 0],
            ['Available to assign', $this->summary['available'] ?? 0],
            ['Occupied', $this->summary['occupied'] ?? 0],
        ];

        $hallSummary = $this->summary['hall_summary'] ?? [];
        if ($hallSummary) {
            $rows[] = ['HALL SUMMARY'];
            $rows[] = ['Hall', 'Spaces', 'Available', 'Occupied'];
            foreach ($hallSummary as $hall) {
                $rows[] = $hall;
            }
        }

        $rows[] = ['S/N', 'Hall', 'Block', 'Room', 'Bed', 'Category', 'Room type', 'Assignment type', 'Status', 'Student ID', 'Student name', 'Faculty / college', 'Department', 'Programme', 'Level', 'Gender', 'Amount', 'Payment method', 'Hostel session'];

        return array_merge($rows, $this->rows);
    }

    public function title(): string { return 'Available bed spaces'; }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $lastColumn = 'S';
            $hallSummary = $this->summary['hall_summary'] ?? [];
            $detailHeaderRow = $hallSummary ? 10 + count($hallSummary) : 8;
            $detailFirstRow = $detailHeaderRow + 1;
            $lastRow = $detailHeaderRow + count($this->rows);

            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->mergeCells("A4:{$lastColumn}4");
            $sheet->mergeCells("B2:{$lastColumn}2");
            $sheet->mergeCells("B3:{$lastColumn}3");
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
            if ($hallSummary) {
                $sheet->mergeCells("A8:{$lastColumn}8");
                $sheet->getStyle('A8')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '155E8A']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E8F4FA']],
                ]);
                $sheet->getStyle('A9:D9')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '168ACB']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                ]);
            }
            $sheet->getStyle("A{$detailHeaderRow}:{$lastColumn}{$detailHeaderRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '168ACB']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ]);
            $sheet->getStyle('Q' . $detailFirstRow . ':Q' . max($detailFirstRow, $lastRow))->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('B2:B3')->getFont()->setItalic(true);
            $sheet->freezePane('A' . $detailFirstRow);
            $sheet->setAutoFilter("A{$detailHeaderRow}:{$lastColumn}" . max($detailHeaderRow, $lastRow));
            $sheet->getRowDimension(1)->setRowHeight(28);
            $sheet->getRowDimension($detailHeaderRow)->setRowHeight(32);
        }];
    }
}
