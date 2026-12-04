<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class HostelRecipientsExport implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function __construct(private array $rows, private array $summary)
    {
    }

    public function array(): array
    {
        $headers = [
            'S/N', 'Student ID', 'Student name', 'Faculty / college', 'Department',
            'Programme', 'Level', 'Gender', 'Phone', 'Hall', 'Block', 'Room', 'Bed',
            'Assignment type', 'Hostel category', 'Amount', 'Payment status',
            'Payment method', 'Latest RRR', 'Allocated at',
        ];

        return array_merge([
            ['HOSTEL RECIPIENTS REPORT'],
            ['Generated', now()->format('d M Y, h:i A')],
            ['Filters', $this->summary['filters'] ?? 'All recipients'],
            [],
            ['SUMMARY'],
            ['Recipients', $this->summary['total'] ?? 0],
            ['Payment confirmed', $this->summary['paid'] ?? 0],
            ['Payment pending', $this->summary['unpaid'] ?? 0],
            ['Total accommodation amount', $this->summary['amount'] ?? 0],
            [],
            $headers,
        ], $this->rows);
    }

    public function title(): string
    {
        return 'Hostel recipients';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = 'T';
                $sheet->mergeCells('A1:' . $lastColumn . '1');
                $sheet->mergeCells('B2:' . $lastColumn . '2');
                $sheet->mergeCells('B3:' . $lastColumn . '3');
                $sheet->mergeCells('A5:' . $lastColumn . '5');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '155E8A']],
                    'alignment' => ['horizontal' => 'center'],
                ]);
                $sheet->getStyle('A5')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '155E8A']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E8F4FA']],
                ]);
                $sheet->getStyle('A6:A9')->getFont()->setBold(true);
                $sheet->getStyle('A11:S11')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '168ACB']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                ]);
                $lastRow = 11 + count($this->rows);
                $sheet->getStyle('P12:P' . max(12, $lastRow))->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('B2:B3')->getFont()->setItalic(true);
                $sheet->freezePane('A12');
                $sheet->setAutoFilter('A11:T' . max(11, $lastRow));
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getRowDimension(11)->setRowHeight(32);
            },
        ];
    }
}
