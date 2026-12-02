<?php

namespace App\Imports;

use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/** Restricts result-sheet reads to the student ID, CA, and exam columns. */
class ResultImportChunkFilter implements IReadFilter
{
    private string $worksheetName;
    private int $startRow;
    private int $endRow;

    public function __construct(string $worksheetName, int $startRow, int $endRow)
    {
        $this->worksheetName = $worksheetName;
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell($columnAddress, $row, $worksheetName = '')
    {
        return $worksheetName === $this->worksheetName
            && $row >= $this->startRow
            && $row <= $this->endRow
            && in_array(strtoupper((string) $columnAddress), ['A', 'B', 'C', 'D'], true);
    }
}
