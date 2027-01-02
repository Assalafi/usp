<?php

namespace Tests\Unit;

use App\Exports\StreamingStudentWorkbook;
use App\Exports\UsersExport;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

class StreamingStudentWorkbookTest extends TestCase
{
    public function test_workbook_preserves_text_order_and_special_characters(): void
    {
        $export = new UsersExport(null, ['contact_phone', 'username', 'fullname']);
        $rows = [$export->map((object) ['contact_phone' => '08001234567', 'username' => '22/08/08/0010', 'fullname' => "A & B <Test> é\x01"])];
        $path = (new StreamingStudentWorkbook())->write($export->headings(), $rows);
        try {
            $book = IOFactory::load($path);
            $sheet = $book->getActiveSheet();
            $this->assertSame('Phone', (string) $sheet->getCell('A1')->getValue());
            $this->assertSame('08001234567', (string) $sheet->getCell('A2')->getValue());
            $this->assertSame('22/08/08/0010', (string) $sheet->getCell('B2')->getValue());
            $this->assertSame('A & B <Test> é', (string) $sheet->getCell('C2')->getValue());
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertSame('A1:C2', $sheet->getAutoFilter()->getRange());
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_empty_selection_still_produces_valid_headers(): void
    {
        $path = (new StreamingStudentWorkbook())->write(['ID No.'], []);
        try {
            $book = IOFactory::load($path);
            $this->assertSame('ID No.', (string) $book->getActiveSheet()->getCell('A1')->getValue());
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_large_export_uses_bounded_memory(): void
    {
        $rows = (function () {
            for ($row = 0; $row < 30000; $row++) {
                yield array_fill(0, 38, 'Student ' . $row . ' & example');
            }
        })();
        $before = memory_get_usage(true);
        $start = microtime(true);
        $path = (new StreamingStudentWorkbook())->write(array_values(UsersExport::columns()), $rows);
        try {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($path, \ZipArchive::CHECKCONS));
            $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
            $zip->close();
            $reader = new \XMLReader();
            $reader->open('zip://' . $path . '#xl/worksheets/sheet1.xml');
            $rowCount = 0;
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'row') {
                    $rowCount++;
                }
            }
            $reader->close();
            $this->assertSame(30001, $rowCount);
            $this->assertLessThan(32 * 1024 * 1024, memory_get_usage(true) - $before);
            fwrite(STDERR, sprintf("\n30,000 rows / 38 columns: %.2fs, %.2f MB output\n", microtime(true) - $start, filesize($path) / 1048576));
        } finally {
            unlink($path);
        }
    }
}
