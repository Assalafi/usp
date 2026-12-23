<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * The same individual-receipt layout used by Admin.receipts-bulk-pdf,
 * with bounded batches and unique filenames for offline references.
 */
final class NelfundReceiptArchive
{
    /** Keep a single download practical while allowing large officer batches. */
    public const BATCH_SIZE = 500;

    public function create(Collection $records): string
    {
        if ($records->isEmpty() || $records->count() > self::BATCH_SIZE) {
            throw new RuntimeException('Invalid receipt batch size.');
        }

        $directory = storage_path('app/temp/nelfund-receipts');
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the receipt archive directory.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('The receipt archive directory is not writable.');
        }
        $path = tempnam($directory, 'nf-receipts-');
        if ($path === false) {
            throw new RuntimeException('Unable to prepare the receipt archive.');
        }
        $zip = new ZipArchive();
        $opened = false;

        try {
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open the receipt archive.');
            }
            $opened = true;
            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
            foreach ($records as $record) {
                $receipt = $this->receiptData($record, $formatter);
                $pdf = $this->render($receipt);
                $reference = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $receipt->rrr);
                $reference = trim(substr($reference, 0, 80), '_') ?: 'no-reference';
                // Include the invoice ID so duplicate/offline references cannot
                // silently replace another receipt inside the archive.
                $filename = 'receipt_' . $reference . '_' . (int) $receipt->id . '.pdf';
                if (!$zip->addFromString($filename, $pdf)) {
                    throw new RuntimeException('A receipt could not be added to the ZIP.');
                }
                $zip->setCompressionName($filename, ZipArchive::CM_STORE);
                unset($pdf, $receipt);
                gc_collect_cycles();
            }
            $closed = $zip->close();
            $opened = false;
            if (!$closed || !is_file($path) || filesize($path) === 0) {
                throw new RuntimeException('Unable to finalize the receipt archive.');
            }
            return $path;
        } catch (\Throwable $exception) {
            if ($opened) {
                $zip->close();
            }
            if (is_file($path)) {
                unlink($path);
            }
            throw $exception;
        }
    }

    private function receiptData(object $row, \NumberFormatter $formatter): object
    {
        $amount = (float) $row->base_amount > 0 ? (float) $row->base_amount : (float) $row->amount;
        $minorUnits = (int) round($amount * 100);
        $naira = intdiv($minorUnits, 100);
        $kobo = $minorUnits % 100;
        $words = ucfirst($formatter->format($naira)) . ' Naira';
        if ($kobo > 0) {
            $words .= ' and ' . ucfirst($formatter->format($kobo)) . ' Kobo';
        }

        $name = trim((string) ($row->student_name ?: $row->name ?: 'Student record'));
        $number = $row->student_number ?: null;
        if (!$row->student_name && preg_match('/^(.+?)\s*\((.+?)\)$/', $name, $matches)) {
            $name = trim($matches[1]);
            $number = $number ?: trim($matches[2]);
        }

        return (object) [
            'id' => $row->id, 'rrr' => $row->rrr, 'name' => $name,
            'studentUsername' => $number ?: 'N/A',
            'programTitle' => $row->program_title ?: $row->program ?: 'N/A',
            'description' => $row->description, 'session' => $row->session,
            'amount' => $row->amount, 'base_amount' => $amount,
            'fees_type' => 'nelfund', 'updated_at' => $row->updated_at,
            'amountInWords' => $words,
        ];
    }

    private function render(object $receipt): string
    {
        $options = new Options();
        // The existing template uses local university logo/signature assets.
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', public_path());
        $options->set('defaultFont', 'Helvetica');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('Admin.receipts-bulk-pdf', ['receipts' => [$receipt]])->render());
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    }
}
