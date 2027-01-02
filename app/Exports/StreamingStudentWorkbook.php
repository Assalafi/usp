<?php

namespace App\Exports;

use RuntimeException;
use Throwable;
use XMLWriter;
use ZipArchive;

/** Writes rows directly to worksheet XML; no in-memory workbook or cell cache. */
class StreamingStudentWorkbook
{
    public function write(array $headings, iterable $rows): string
    {
        $sheet = tempnam(sys_get_temp_dir(), 'student-sheet-');
        $archive = tempnam(sys_get_temp_dir(), 'student-xlsx-');
        $xml = new XMLWriter();
        $zip = new ZipArchive();
        try {
            if (!$sheet || !$archive || !$xml->openUri($sheet)) {
                throw new RuntimeException('Cannot create the student export temporary file.');
            }
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElement('worksheet');
            $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $xml->startElement('sheetViews');
            $xml->startElement('sheetView');
            $xml->writeAttribute('workbookViewId', '0');
            $xml->startElement('pane');
            foreach (['ySplit' => '1', 'topLeftCell' => 'A2', 'activePane' => 'bottomLeft', 'state' => 'frozen'] as $key => $value) {
                $xml->writeAttribute($key, $value);
            }
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
            $xml->startElement('cols');
            foreach ($headings as $index => $heading) {
                $xml->startElement('col');
                foreach (['min' => $index + 1, 'max' => $index + 1, 'width' => max(18, min(36, strlen($heading) + 8)), 'customWidth' => 1] as $key => $value) {
                    $xml->writeAttribute($key, (string) $value);
                }
                $xml->endElement();
            }
            $xml->endElement();
            $xml->startElement('sheetData');
            $number = 1;
            $this->row($xml, $headings, $number);
            foreach ($rows as $row) {
                if (++$number > 1048576) {
                    throw new RuntimeException('This selection exceeds the Excel worksheet row limit. Please narrow your filters.');
                }
                $this->row($xml, $row, $number);
                if ($number % 500 === 0) {
                    $xml->flush();
                }
            }
            $xml->endElement();
            $xml->startElement('autoFilter');
            $xml->writeAttribute('ref', 'A1:' . $this->column(count($headings)) . $number);
            $xml->endElement();
            $xml->endElement();
            $xml->endDocument();
            $xml->flush();
            unset($xml);

            if ($zip->open($archive, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot package the student workbook.');
            }
            $parts = [
                '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
                '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
                'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Students" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
                'xl/styles.xml' => '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF17649C"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf xfId="0"/><xf fontId="1" fillId="2" xfId="0" applyFont="1" applyFill="1"/></cellXfs></styleSheet>',
            ];
            foreach ($parts as $name => $content) {
                if (!$zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8"?>' . $content)) {
                    throw new RuntimeException('Cannot write workbook metadata.');
                }
            }
            if (!$zip->addFile($sheet, 'xl/worksheets/sheet1.xml') || !$zip->close()) {
                throw new RuntimeException('Cannot finish the student workbook.');
            }
            return $archive;
        } catch (Throwable $exception) {
            unset($zip, $xml);
            if ($archive && is_file($archive)) {
                unlink($archive);
            }
            throw $exception;
        } finally {
            unset($xml);
            if ($sheet && is_file($sheet)) {
                unlink($sheet);
            }
        }
    }

    private function row(XMLWriter $xml, array $values, int $number): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $number);
        foreach (array_values($values) as $index => $value) {
            $xml->startElement('c');
            $xml->writeAttribute('r', $this->column($index + 1) . $number);
            $xml->writeAttribute('t', 'inlineStr');
            if ($number === 1) {
                $xml->writeAttribute('s', '1');
            }
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttribute('xml:space', 'preserve');
            $value = mb_convert_encoding((string) $value, 'UTF-8', 'UTF-8');
            $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
            $xml->text(mb_substr($value, 0, 32767));
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
    }

    private function column(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + $index % 26) . $name;
            $index = intdiv($index, 26);
        }
        return $name;
    }
}
