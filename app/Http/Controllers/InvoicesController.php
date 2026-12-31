<?php

namespace App\Http\Controllers;

use App\Imports\PaymentImport;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use App\Services\RemitaPaymentService;
use App\Support\ReturningStudentFeeBalance;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;
use FPDF;

class InvoicesController extends Controller
{
    //
    //

    /**
     * Generate a PDF receipt for a paid invoice
     *
     * @param string $rrr The RRR (Remita Retrieval Reference) number
     * @return \Illuminate\Http\Response
     */
    public function printReceipt($rrr)
    {
        // Students use the Remita RRR. Administrators may also print a paid
        // offline invoice by its record id, but only from an
        // authenticated Admin/Staff session.
        $invoice = Invoice::where('rrr', $rrr)->first();
        if (!$invoice && session()->has('log') && in_array(session('accType'), ['Admin', 'Staff'], true)) {
            $invoice = is_numeric($rrr) ? Invoice::where('id', $rrr)->first() : null;
        }

        // Check if invoice exists and is paid
        if (!$invoice) {
            return redirect()->back()->with('error', 'Invoice not found');
        }

        if (!in_array(strtolower((string) $invoice->status), ['paid', 'successful', 'success'], true)) {
            return redirect()->back()->with('error', 'Receipt is only available for paid invoices');
        }

        // Get student information - try multiple lookup strategies
        $student = Student::where('user_id', $invoice->username)->first();
        if (!$student) {
            $student = Student::where('username', $invoice->username)->first();
        }
        $studentUsername = null;

        if ($student) {
            $invoice->name = $student->fullname;
            $invoice->program = $student->program;
            $studentUsername = $student->username;
        } else {
            // Try to extract clean name (remove appended ID like "NAME (ID)")
            $rawName = $invoice->name ?? 'N/A';
            if (preg_match('/^(.+?)\s*\((.+?)\)$/', $rawName, $m)) {
                $invoice->name = trim($m[1]);
                $studentUsername = trim($m[2]);
            } else {
                $invoice->name = $rawName;
                $studentUsername = 'N/A';
            }
            $invoice->program = $invoice->program ?? 'N/A';
        }

        // Generate PDF
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('chroot', public_path());

        // Separate the Naira and Kobo
        $receiptAmount = (float) ($invoice->base_amount ?? $invoice->amount);
        $naira = floor($receiptAmount);
        $kobo = round(($receiptAmount - $naira) * 100);

        // Convert Naira to words
        $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $nairaInWords = $formatter->format($naira);

        $amountInWords = ucfirst($nairaInWords) . ' Naira';

        // Add Kobo if it's not zero
        if ($kobo > 0) {
            $koboInWords = $formatter->format($kobo);
            $amountInWords .= ' and ' . ucfirst($koboInWords) . ' Kobo';
        }

        $dompdf = new Dompdf($options);
        $html = view('Student.receipt-pdf', ['invoice' => $invoice, 'amountInWords' => $amountInWords, 'studentUsername' => $studentUsername])->render();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Return the PDF as a download
        // Return the PDF to be viewed in the browser
        return $dompdf->stream('receipt-' . $rrr . '.pdf', [
            'Attachment' => false
        ]);
    }

    /**
     * Admin: Receipts page with filters
     */
    public function adminReceipts(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $data['faculty'] = DB::table('faculty')->where('status', '1')->select('code', 'title')->orderBy('title', 'ASC')->get();
        $data['page'] = 'receipts';
        $data['title'] = 'RECEIPTS';

        $query = DB::table('invoices');

        $hasFilter = false;

        if ($request->filled('faculty')) {
            $query->where('invoices.faculty', $request->faculty);
            $hasFilter = true;
        }
        if ($request->filled('department')) {
            $query->where('invoices.department', $request->department);
            $hasFilter = true;
        }
        if ($request->filled('program')) {
            $query->where('invoices.program', $request->program);
            $hasFilter = true;
        }
        if ($request->filled('status')) {
            $query->where('invoices.status', $request->status);
            $hasFilter = true;
        }
        if ($request->filled('fees_type')) {
            if ($request->fees_type === 'nelfund') {
                $query->where('invoices.fees_type', 'nelfund');
            } else {
                $query->where(function ($q) {
                    $q->where('invoices.fees_type', '!=', 'nelfund')
                      ->orWhereNull('invoices.fees_type');
                });
            }
            $hasFilter = true;
        }
        if ($request->filled('session')) {
            $query->where('invoices.session', $request->session);
            $hasFilter = true;
        }
        if ($request->filled('description')) {
            $query->where('invoices.description', $request->description);
            $hasFilter = true;
        }

        if ($hasFilter) {
            $data['data'] = $query->orderBy('invoices.updated_at', 'DESC')->get();
        } else {
            $data['data'] = collect();
        }

        return view('main', $data);
    }

    /**
     * Admin: Download all filtered paid receipts as ZIP of individual PDFs
     */
    public function downloadAllReceipts(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        set_time_limit(600);
        ini_set('memory_limit', '256M');

        $query = DB::table('invoices')->where('status', 'Paid');

        if ($request->filled('faculty')) {
            $query->where('faculty', $request->faculty);
        }
        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }
        if ($request->filled('program')) {
            $query->where('program', $request->program);
        }
        if ($request->filled('fees_type')) {
            if ($request->fees_type === 'nelfund') {
                $query->where('fees_type', 'nelfund');
            } else {
                $query->where(function ($q) {
                    $q->where('fees_type', '!=', 'nelfund')
                      ->orWhereNull('fees_type');
                });
            }
        }
        if ($request->filled('session')) {
            $query->where('session', $request->session);
        }
        if ($request->filled('description')) {
            $query->where('description', $request->description);
        }

        $invoices = $query->orderBy('updated_at', 'DESC')->get();

        if ($invoices->isEmpty()) {
            return redirect()->back()->with('error', 'No paid invoices found for the selected filters.');
        }

        // Process in chunks to avoid memory issues
        $chunkSize = 50;
        $invoiceChunks = $invoices->chunk($chunkSize);

        $zipFilename = 'receipts-bulk-' . date('Y-m-d-His') . '.zip';
        $zipPath = storage_path('app/temp/' . $zipFilename);

        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            return redirect()->back()->with('error', 'Failed to create ZIP file');
        }

        $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);

        foreach ($invoiceChunks as $chunk) {
            // Batch-load students for this chunk
            $userIds = $chunk->pluck('username')->unique()->filter()->values();
            $studentsByUserId = Student::whereIn('user_id', $userIds)->get()->keyBy('user_id');
            $studentsByUsername = Student::whereIn('username', $userIds)->get()->keyBy('username');

            // Batch-load programs for this chunk
            $programCodes = $chunk->pluck('program')->unique()->filter()->values();
            $programTitles = DB::table('program')->whereIn('code', $programCodes)->pluck('title', 'code');

            foreach ($chunk as $invoice) {
                $student = $studentsByUserId->get($invoice->username)
                        ?? $studentsByUsername->get($invoice->username);

                $receipt = new \stdClass();
                $receipt->id = $invoice->id;
                $receipt->rrr = $invoice->rrr;
                $receipt->amount = $invoice->amount;
                $receipt->base_amount = $invoice->base_amount ?? $invoice->amount;
                $receipt->surcharge_amount = $invoice->surcharge_amount ?? 0;
                $receipt->split_enabled = (bool) ($invoice->split_enabled ?? false);
                $receipt->description = $invoice->description;
                $receipt->session = $invoice->session;
                $receipt->fees_type = $invoice->fees_type ?? null;
                $receipt->updated_at = $invoice->updated_at;

                if ($student) {
                    $receipt->name = $student->fullname;
                    $receipt->studentUsername = $student->username;
                    $receipt->programTitle = $programTitles->get($student->program, 'N/A');
                } else {
                    $rawName = $invoice->name ?? 'N/A';
                    if (preg_match('/^(.+?)\s*\((.+?)\)$/', $rawName, $m)) {
                        $receipt->name = trim($m[1]);
                        $receipt->studentUsername = trim($m[2]);
                    } else {
                        $receipt->name = $rawName;
                        $receipt->studentUsername = 'N/A';
                    }
                    $receipt->programTitle = $programTitles->get($invoice->program, $invoice->program ?? 'N/A');
                }

                // Amount in words
                $receiptAmount = (float) ($invoice->base_amount ?? $invoice->amount);
                $naira = floor($receiptAmount);
                $kobo = round(($receiptAmount - $naira) * 100);
                $nairaInWords = $formatter->format($naira);
                $receipt->amountInWords = ucfirst($nairaInWords) . ' Naira';
                if ($kobo > 0) {
                    $koboInWords = $formatter->format($kobo);
                    $receipt->amountInWords .= ' and ' . ucfirst($koboInWords) . ' Kobo';
                }

                // Generate single receipt PDF
                $html = view('Admin.receipts-bulk-pdf', ['receipts' => [$receipt]])->render();

                $options = new Options();
                $options->set('isRemoteEnabled', true);
                $options->set('chroot', public_path());
                $options->set('defaultFont', 'Helvetica');

                $dompdf = new Dompdf($options);
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();

                $pdfContent = $dompdf->output();
                $pdfFilename = 'receipt_' . $receipt->rrr . '.pdf';
                $zip->addFromString($pdfFilename, $pdfContent);

                // Free memory
                unset($dompdf);
                unset($html);
                unset($pdfContent);
                gc_collect_cycles();
            }

            // Free chunk memory
            unset($studentsByUserId);
            unset($studentsByUsername);
            unset($programTitles);
            gc_collect_cycles();
        }

        $zip->close();

        // Stream ZIP file
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment;filename="' . $zipFilename . '"');
        header('Content-Length: ' . filesize($zipPath));
        header('Cache-Control: max-age=0');

        readfile($zipPath);

        // Delete temp file
        unlink($zipPath);

        exit;
    }

    /**
     * Admin: Export paid students to Excel
     */
    public function exportPaidStudents(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $session = $request->input('session');
        if (!$session) {
            return redirect()->back()->with('error', 'Session is required');
        }

        $feesType = (string) ($request->input('fees_type') ?? '');
        $filters = $request->validate([
            'faculty' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'program' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'max:50'],
        ]);
        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '' && $value !== 'all';
        });

        set_time_limit(300);
        ini_set('memory_limit', '512M');

        $export = new \App\Exports\PaidStudentsExport($session, $feesType, $filters);

        $filename = 'paid_students_' . str_replace('/', '-', $session) . '_' . ($feesType ? $feesType : 'all') . '_' . date('Y-m-d') . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download($export, $filename);
    }


    /**
     * Admin: Export active students with an outstanding programme-fee balance.
     * Activity is session-specific: a result or session_history row is enough
     * to establish that the student was active in the selected session.
     */
    public function exportUnpaidStudents(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $validated = $request->validate([
            'session' => ['required', 'string', 'max:20'],
            'fees_type' => ['nullable', 'in:nelfund,others'],
            'faculty' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'program' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'max:50'],
        ]);

        set_time_limit(300);
        ini_set('memory_limit', '512M');

        $feesType = $validated['fees_type'] ?? '';
        $session = $validated['session'];
        $filters = array_filter([
            'faculty' => $validated['faculty'] ?? null,
            'department' => $validated['department'] ?? null,
            'program' => $validated['program'] ?? null,
            'level' => $validated['level'] ?? null,
        ], function ($value) {
            return $value !== null && $value !== '' && $value !== 'all';
        });
        $export = new \App\Exports\UnpaidStudentsExport($session, $feesType, $filters);
        $filename = 'unpaid_active_students_' . str_replace('/', '-', $session) . '_' . ($feesType ?: 'all') . '_' . date('Y-m-d') . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download($export, $filename);
    }

    public function __construct(Request $req)
    {
        // Module Data
        $contents = $req->segment(1);
        $contents = str_replace('create ', '', $contents);
        $contents = str_replace('upload ', '', $contents);
        $contents = str_replace('download ', '', $contents);
        $contents = str_replace('update ', '', $contents);
        $contents = str_replace('delete ', '', $contents);
        $this->page = $contents;
        $this->table = str_replace(' ', '_', $this->page);
        $this->title = strtoupper($this->page);
        $this->merchantId = config('services.remita.merchant_id');
        $this->apiKey = config('services.remita.api_key');
    }

    public function index()
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $data['data'] = DB::table($this->table)->get();
        $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
        $data['page'] = $this->page;
        $data['title'] = $this->title;
        return view('main', $data);
    }

    public function initialize(Request $req)
    {
        // Keep the legacy URL compatible, but route ID-card payments through
        // the administrator-managed optional-service catalogue. This prevents
        // a hard-coded fee or Remita service from bypassing the new settings.
        if ($req->input('page') === 'id-card') {
            return $this->initializeOptionalService($req->merge(['service' => 'id_card']));
        }

        $x = 0;
        $data = DB::table('students')->select('fullname', 'contact_phone', 'contact_email', 'faculty', 'department', 'program', 'level', 'level_of_entry', 'session_of_entry')->where('user_id', session('id'))->get();
        foreach ($data as $row) {
            $name = $datas['name'] = $row->fullname;
            $phone = $datas['phone'] = $row->contact_phone;
            $email = $datas['email'] = strtolower($req->email);
            $datas['faculty'] = $row->faculty;
            $datas['department'] = $row->department;
            $datas['program'] = $row->program;
            $datas['level'] = $row->level;
            $datas['created_at'] = date('Y-m-d');
            $datas['updated_at'] = date('Y-m-d');
            $x++;
        }

        $datas['session'] = \App\Http\Controllers\SystemSettingsController::getSchoolFeesSession();
        $x++;
        if ($x != 2) {
            return redirect()->back()->with('error', 'Your Personal Record Not Found in Current Uploaded Data, Report to Student Affairs.');
        }

        $hostelId = null;
        $remitaProfile = RemitaPaymentService::ugProfile();
        $pgPaymentConfig = null;
        if ($req->page == 'hostel-pin') {
            $datas['session'] = \App\Http\Controllers\SystemSettingsController::getHostelFeesSession();
            $name = $datas['name'] = $name . ' (' . session('id_number') . ')';
            $phone = $datas['phone'] = $req->phone ?: ($row->contact_phone ?? '');
            $email = $datas['email'] = strtolower($req->email ?: ($row->contact_email ?? ''));
            $description = 'HOSTEL-PIN/FEES';
            $assignedPgSpace = DB::table('hostel')->where('occupant', session('id_number'))->whereIn('bed_type', [4, 5, 6])->exists();
            if (!$assignedPgSpace) {
                return redirect()->back()->with('error', 'UG bed spaces use a hostel PIN issued by Student Affairs. Validate your PIN instead of buying one online.');
            }
            if ($assignedPgSpace) {
                $remitaProfile = RemitaPaymentService::pgProfile();
            }
            $serviceTypeId = \App\Http\Controllers\SystemSettingsController::getRemitaServiceType('hostel', config('services.remita.hostel_key'));
            if ($assignedPgSpace) {
                $pgPaymentConfig = app(\App\Services\PgHostelPinFee::class)->getConfig();
                $amount = (float) ($pgPaymentConfig['fee'] ?? 0);
            } else {
                $amount = (float) \App\Http\Controllers\SystemSettingsController::get('hostel_pin_fee', 0);
            }
            if ($amount <= 0) {
                return redirect()->back()->with('error', $assignedPgSpace
                    ? 'The PG Hostel PIN Fee is not available right now. Please try again later or contact Hostel Management.'
                    : 'The hostel PIN fee has not been configured yet. Please contact Student Affairs.');
            }
            $pinSchool = $assignedPgSpace ? 'pg' : 'ug';
            $pinPaid = DB::table('hostel_pin_payments')
                ->where('registration_number', session('id_number'))
                ->where('school', $pinSchool)->where('status', 'paid')->exists();
            if ($pinPaid) {
                return redirect()->back()->with('info', 'Your hostel PIN payment is already confirmed.');
            }
            $pendingPinInvoice = DB::table('invoices')
                ->where('username', session('id'))
                ->where('description', $description)
                ->where('session', $datas['session'])
                ->whereIn('status', ['Pending', 'Processing'])
                ->orderByDesc('id')->first();
            if ($pendingPinInvoice) {
                return redirect()->back()->with('info', 'A hostel PIN payment reference is already open. Use the existing reference.');
            }
        } elseif ($req->page == 'hostel') {
            $datas['session'] = \App\Http\Controllers\SystemSettingsController::getHostelFeesSession();
            $name = $datas['name'] = $name . ' (' . session('id_number') . ')';
            $phone = $datas['phone'] = $req->phone;
            $email = $datas['email'] = strtolower($req->email);

            $hostelId = (int) $req->input('hostel_id');
            $studentSpaces = DB::table('hostel')
                ->where('occupant', session('id_number'))
                ->orderBy('id')
                ->get(['id', 'amount', 'hostel_payment', 'bed_type']);
            if (!$hostelId && $studentSpaces->count() === 1) {
                $hostelId = (int) $studentSpaces->first()->id;
            }
            if (!$hostelId) {
                return redirect()->back()->with('error', 'Select the specific hostel space you want to pay for.');
            }

            $hostel = $studentSpaces->firstWhere('id', $hostelId);
            if (!$hostel) {
                return redirect()->back()->with('error', 'That hostel space is not assigned to your account.');
            }
            if ((string) $hostel->hostel_payment === '1') {
                return redirect()->back()->with('error', 'This hostel space has already been paid for.');
            }

            // The space owns the payment account. PG beds (online, reserved
            // and new-student categories) must never create a UG Remita RRR,
            // even when the occupant is an undergraduate student assigned by
            // the PG hostel office.
            $isPgHostelSpace = in_array((int) ($hostel->bed_type ?? 0), [4, 5, 6], true);
            if ($isPgHostelSpace) {
                $remitaProfile = RemitaPaymentService::pgProfile();
                // PG-designated bed payments use PG's service type and split
                // beneficiaries, even when the payer is an UG student. The
                // bed amount remains the amount assigned to this space.
                $pgPaymentConfig = app(\App\Services\PgHostelPinFee::class)->getConfig();
                if (! $pgPaymentConfig) {
                    return redirect()->back()->with('error', 'PG hostel payments are temporarily unavailable. Please try again shortly or contact Hostel Management.');
                }
            }

            $description = config('services.remita.hostel_description');
            $serviceTypeId = $remitaProfile['service_type_id']
                ?: \App\Http\Controllers\SystemSettingsController::getRemitaServiceType('hostel', config('services.remita.hostel_key'));
            $amount = $hostel->amount;
            if ($amount > 0) {
            } else {
                return redirect()->back()->with('error', 'No Bed Space Reservation Assign to Your ID NO.');
            }

            $pendingHostelInvoice = DB::table('invoices')
                ->where('username', session('id'))
                ->where('description', 'HOSTEL-MAINTENANCE/FEES')
                ->where('session', $datas['session'])
                ->where('hostel_id', $hostelId)
                ->whereIn('status', ['Pending', 'Processing'])
                ->orderByDesc('id')
                ->first();
            if ($pendingHostelInvoice) {
                return redirect()->back()->with('error', 'A payment invoice is already open for this hostel space. Use its existing payment reference.');
            }
        } else if ($req->page == 'school-fees') {
            $amounts = DB::table('school_fees')->where(['program' => $row->program, 'level' => $row->level_of_entry, 'type' => 'NEW'])->select('amount')->value('amount');
            $amount = $req->amount;
            $half = $amounts * 0.5;
            $full = $amounts;
            $systemSession = \App\Http\Controllers\SystemSettingsController::getSystemSession();
            $isReturning = trim((string) ($row->session_of_entry ?? '')) !== trim((string) $systemSession);
            if (($amount == $half || $amount == $full) && $req->try == '1' && !$isReturning) {
                $description = 'UNIVERSITY OF MAIDUGURI-1000127 FEES';
                $serviceTypeId = \App\Http\Controllers\SystemSettingsController::getRemitaServiceType('school_fees', config('services.remita.school_fees_key'));
                $name = $datas['name'] = $name . ' (' . session('username') . ')';
                $amount = $amount;
            } else if ($req->try == 'second') {
                $description = 'UNIVERSITY OF MAIDUGURI-1000127 FEES';
                $serviceTypeId = \App\Http\Controllers\SystemSettingsController::getRemitaServiceType('school_fees', config('services.remita.school_fees_key'));
                $name = $datas['name'] = $name . ' (' . session('username') . ')';
                $amountPay = 0;
                $amountPaid = 0;

                $schoolFeesSession = \App\Http\Controllers\SystemSettingsController::getSchoolFeesSession();
                $systemSession = \App\Http\Controllers\SystemSettingsController::getSystemSession();
                $isReturning = trim((string) ($row->session_of_entry ?? '')) !== trim((string) $systemSession);
                if ($isReturning) {
                    $recovery = ReturningStudentFeeBalance::forUser(session('id'));
                    $amountPay = (float) ($recovery['assessed'] ?? 0);
                    $amountPaid = (float) ($recovery['paid'] ?? 0);
                    $datas['session'] = $recovery['session'];
                    if ($amountPay <= 0 || (float) ($recovery['balance'] ?? 0) <= 0) {
                        return redirect()->back()->with('error', 'No outstanding programme-fee balance is due for the recovery session.');
                    }
                } elseif ($schoolFeesSession == session('student_session')) {
                    $amountPaid = DB::table('invoices')
                        ->where([
                            'username' => session('id'),
                            'description' => 'UNIVERSITY OF MAIDUGURI-1000127 FEES',
                            'status' => 'Paid',
                        ])
                        ->orderBy('id', 'ASC')
                        ->sum(DB::raw('COALESCE(base_amount, amount)'));
                    $amountPay = DB::table('school_fees')
                        ->where(['program' => $row->program, 'level' => $row->level_of_entry, 'type' => 'NEW'])
                        ->select('amount')
                        ->value('amount');
                    // dd($amountPaid, $amountPay, $amount);
                } else {
                    $returnData = DB::table('session_history')
                        ->where(['username' => session('id_number')])
                        ->get();
                    foreach ($returnData as $return) {
                        // Check if this is a fresh student with no results yet
                        if ($return->session == session('student_session')) {
                            $amountPay += DB::table('school_fees')
                                ->where(['program' => $row->program, 'level' => $return->level, 'type' => 'NEW'])
                                ->select('amount')
                                ->value('amount');
                        } else {
                            $amountPay += DB::table('school_fees')
                                ->where(['program' => $row->program, 'level' => $return->level, 'type' => 'RETURNING'])
                                ->select('amount')
                                ->value('amount');
                        }

                        $amountPaid += DB::table('invoices')
                            ->where([
                                'username' => session('id'),
                                'description' => 'UNIVERSITY OF MAIDUGURI-1000127 FEES',
                                'status' => 'Paid',
                                'session' => $return->session,
                            ])
                            ->orderBy('id', 'ASC')
                            ->sum(DB::raw('COALESCE(base_amount, amount)'));
                    }
                }

                $remain = $amountPay - $amountPaid;
                if ($remain < 0) {
                    $remain = 0;
                }
                $amount = (float) $amount;
                $half = $amount * 0.5;
                $full = (float) $amount;
                $rhalf = $remain * 0.5;
                $rfull = (float) $remain;
                if ($isReturning) {
                    if (abs((float) $amount - $rfull) > 0.01) {
                        return redirect()->back()->with('error', 'Returning students must pay the full outstanding balance for ' . $datas['session'] . '.');
                    }
                } elseif ($rhalf == $amount || $rfull == $amount) {
                } else {
                    return redirect()->back()->with('error', 'Invalid Amount...');
                }
            } else {
                return redirect()->back()->with('error', 'Invalid Amount.');
            }
        } else if ($req->page == 'id-card') {
            $amount = (float) \App\Http\Controllers\SystemSettingsController::get('id_card_fee', 2000);
            $description = 'ID CARDS';
            $serviceTypeId = \App\Http\Controllers\SystemSettingsController::getRemitaServiceType('id_card', \App\Http\Controllers\SystemSettingsController::get('id_card_service_type', '767553585'));
            $name = $datas['name'] = $name . ' (' . session('username') . ')';
            $phone = $datas['phone'] = $req->phone;
            $email = $datas['email'] = strtolower($req->email);
            $datas['fees_type'] = 'Self Sponsor';
            $datas['amount_type'] = 'Student';
        } else {
            return redirect()->back()->with('error', 'Undefined Payment Description');
        }

        $serviceKey = in_array($req->page, ['hostel', 'hostel-pin'], true)
            ? 'hostel'
            : ($req->page === 'id-card' ? 'id_card' : 'school_fees');

        $orderId = RemitaPaymentService::generateOrderId();
        try {
            $prepared = RemitaPaymentService::prepare(
                $serviceKey,
                $amount,
                $orderId,
                ['name' => $name, 'email' => $email, 'phone' => $phone],
                $description,
                [],
                null,
                $remitaProfile,
                $pgPaymentConfig
            );
        } catch (\Throwable $exception) {
            Log::error('UG Remita payment preparation failed', [
                'service_key' => $serviceKey,
                'message' => $exception->getMessage(),
            ]);
            return redirect()->back()->with('error', 'This payment is not configured correctly. Please contact the accounts office.');
        }
        $amount = $prepared['total_amount'];
        $serviceTypeId = $prepared['service_type_id'];

        $attemptData = $datas;
        if ($req->page === 'hostel') $attemptData['hostel_id'] = $hostelId;
        $attemptData['username'] = session('id');
        $attemptData['description'] = $description;
        $attemptData['fee_clearance'] = ($req->page === 'school-fees' && !empty($isReturning)) ? 1 : 0;
        $attemptData['amount'] = $prepared['total_amount'];
        $attemptData['orderId'] = $orderId;
        $attemptData['serviceTypeId'] = $serviceTypeId;
        $result = RemitaPaymentService::createRecoverableInvoice($attemptData, $prepared, 'UG Remita payment');
        if (!$result['success']) {
            return redirect()->back()->with((($result['ambiguous'] ?? true) ? 'info' : 'error'), $result['message'] ?? 'Remita could not create this payment reference. Please try again.');
        }

        return redirect()->back()->with('success', 'Payment reference created. Use the RRR shown in your payment history to continue.');
    }

    /**
     * Generate an undergraduate invoice for an administrator-registered
     * optional service. Programme fees continue to use initialize() so their
     * session balance and half/full-payment rules remain unchanged.
     */
    public function initializeOptionalService(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/')->with('error', 'Please sign in before starting a payment.');
        }

        $respond = static function (Request $request, string $message, bool $success = false, array $payload = []) {
            if ($request->expectsJson() || $request->boolean('ajax')) {
                return response()->json(array_merge([
                    'ok' => $success,
                    'message' => $message,
                ], $payload), $success ? 200 : 422);
            }

            return redirect('/payment')->with($success ? 'success' : 'error', $message);
        };

        $serviceKey = strtolower(trim((string) $request->input('service')));
        $isStaff = session('accType') === 'Staff';
        $audience = session('accType') === 'Alumni' ? 'alumni' : 'student';
        $service = $isStaff
            ? collect(SystemSettingsController::getOptionalStudentServices('student'))->firstWhere('key', $serviceKey)
            : collect(SystemSettingsController::getOptionalStudentServices($audience))
                ->firstWhere('key', $serviceKey);
        if (!is_array($service)) {
            return $respond($request, 'That payment service is not currently available. Please try again later.');
        }

        $student = DB::table('students')
            ->select('fullname', 'contact_phone', 'contact_email', 'faculty', 'department', 'program', 'level', 'level_of_entry')
            ->where('user_id', session('id'))
            ->first();
        if (!$student && $isStaff) {
            $staff = DB::table('staff')
                ->where('user_id', session('id'))
                ->select(
                    'name', 'phone', 'department', 'unit', 'username'
                )
                ->first();
            if ($staff) {
                $student = (object) [
                    'fullname' => $staff->name,
                    'contact_phone' => $staff->phone,
                    // Staff email is collected directly in the payment form;
                    // the portal users table has no email column.
                    'contact_email' => null,
                    'faculty' => null,
                    'department' => $staff->department ?: $staff->unit,
                    'program' => null,
                    'level' => null,
                    'level_of_entry' => null,
                ];
            }
        }
        if (!$student && $audience === 'alumni') {
            $student = DB::table('alumni')
                ->select(
                    'fullname',
                    DB::raw('phone as contact_phone'),
                    DB::raw('email as contact_email'),
                    DB::raw('NULL as faculty'),
                    DB::raw('NULL as department'),
                    'program',
                    DB::raw('NULL as level'),
                    DB::raw('NULL as level_of_entry')
                )
                ->where('user_id', session('id'))
                ->first();
        }
        if (!$student) {
            return $respond($request, $isStaff
                ? 'Your staff record could not be found. Please contact Human Resources.'
                : 'Your student record could not be found. Please contact Student Affairs.');
        }

        $email = strtolower(trim((string) $request->input('email')));
        $phone = trim((string) $request->input('phone'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
            return $respond($request, 'Enter a valid email address and phone number before generating the invoice.');
        }

        // ID-card eligibility is intentionally keyed to this stable value for
        // students and staff alike, regardless of how the service is labelled
        // in settings.
        $description = $serviceKey === 'id_card'
            ? 'ID CARDS'
            : trim((string) ($service['label'] ?? 'Optional service'));
        $pending = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', $description)
            ->whereIn('status', ['Pending', 'Processing'])
            ->exists();
        if ($pending) {
            return $respond($request, 'You already have an open payment for this service. Complete, verify or cancel it before creating another one.');
        }

        $orderId = RemitaPaymentService::generateOrderId();
        $name = trim((string) $student->fullname) . ' (' . session('username') . ')';
        $amount = (float) ($service['amount'] ?? 0);
        if ($amount <= 0) {
            return $respond($request, 'This payment service is not ready yet. Please contact the accounts office.');
        }

        try {
            $prepared = RemitaPaymentService::prepare(
                $serviceKey,
                $amount,
                $orderId,
                ['name' => $name, 'email' => $email, 'phone' => $phone],
                $description
            );
        } catch (\Throwable $exception) {
            Log::error('UG optional service payment preparation failed', [
                'service_key' => $serviceKey,
                'message' => $exception->getMessage(),
            ]);
            return $respond($request, 'This payment service is not ready yet. Please contact the accounts office.');
        }

        $datas = [
            'username' => session('id'),
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'faculty' => $student->faculty,
            'department' => $student->department,
            'program' => $student->program,
            'level' => $student->level,
            'session' => SystemSettingsController::getSchoolFeesSession(),
            'description' => $description,
            'amount' => $prepared['total_amount'],
            'orderId' => $orderId,
            'serviceTypeId' => $prepared['service_type_id'],
            'rrr' => null,
            'base_amount' => $prepared['base_amount'],
            'surcharge_amount' => $prepared['surcharge_amount'],
            'split_enabled' => $prepared['split_enabled'] ? 1 : 0,
            'split_details' => $prepared['line_item_summary'] !== []
                ? json_encode($prepared['line_item_summary'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                : null,
            'fees_type' => 'Self Sponsor',
            'amount_type' => $isStaff ? 'Staff' : 'Student',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $result = RemitaPaymentService::createRecoverableInvoice($datas, $prepared, 'UG optional service payment');
        if (!$result['success']) return $respond($request, $result['message'] ?? 'The payment is still being checked. Please try again shortly.');
        $invoice = DB::table('invoices')->where('id', $result['invoice_id'])->first();
        return $respond($request, 'Payment reference created successfully.', true, [
            'invoice' => $invoice ? [
                'id' => $invoice->id,
                'rrr' => $invoice->rrr,
                'description' => $invoice->description,
                'session' => $invoice->session,
                'amount' => (float) ($invoice->base_amount ?? $invoice->amount ?? 0),
                'status' => $invoice->status,
                'created_at' => (string) ($invoice->created_at ?? ''),
            ] : null,
        ]);
    }

    public function initializeApplicant(Request $req)
    {
        $x = 0;
        $data = DB::table('applicants')->select('fullname', 'phone', 'email', 'faculty', 'department', 'program')->where('user_id', session('id'))->get();
        foreach ($data as $row) {
            $name = $datas['name'] = $row->fullname;
            $phone = $datas['phone'] = $req->phone;
            $email = $datas['email'] = strtolower($req->email);
            $datas['faculty'] = $row->faculty;
            $datas['department'] = $row->department;
            $datas['program'] = $row->program;
            $datas['level'] = '100';
            $datas['created_at'] = date('Y-m-d');
            $datas['updated_at'] = date('Y-m-d');
            $x++;
        }

        $datas['session'] = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
        $x++;
        if ($x != 2) {
            return redirect()->back()->with('error', 'Your Personal Record Not Found in Current Uploaded Data, Report to Student Affairs.');
        }
        $amount = (float) \App\Http\Controllers\SystemSettingsController::get('putme_fee', 2000);
        $description = config('services.remita.post_utme_description');
        $name = $datas['name'] = $name . ' (' . session('username') . ')';
        $orderId = RemitaPaymentService::generateOrderId();
        try {
            $prepared = RemitaPaymentService::prepare(
                'post_utme',
                $amount,
                $orderId,
                ['name' => $name, 'email' => $email, 'phone' => $phone],
                $description
            );
        } catch (\Throwable $exception) {
            Log::error('UG Post-UTME payment preparation failed', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'This payment is not configured correctly. Please contact the accounts office.');
        }
        $amount = $prepared['total_amount'];
        $serviceTypeId = $prepared['service_type_id'];

        $datas['username'] = session('id');
        $datas['description'] = $description;
        $datas['amount'] = $amount;
        $datas['orderId'] = $orderId;
        $datas['serviceTypeId'] = $serviceTypeId;
        $datas['rrr'] = null;
        $datas['base_amount'] = $prepared['base_amount'];
        $datas['surcharge_amount'] = $prepared['surcharge_amount'];
        $datas['split_enabled'] = $prepared['split_enabled'] ? 1 : 0;
        $datas['split_details'] = $prepared['line_item_summary'] !== []
            ? json_encode($prepared['line_item_summary'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : null;
        $result = RemitaPaymentService::createRecoverableInvoice($datas, $prepared, 'UG Post-UTME Remita');
        if (!$result['success']) return redirect()->back()->with('info', $result['message'] ?? 'Your payment is still being checked. Please try again shortly.');

        return redirect()->back()->with('success', 'Payment Generated');
    }

    public function create(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $datas = $req->all();
        unset($datas['_token']);
        $datas = array_map('strtoupper', $datas);
        DB::table($this->table)->insert($datas);
        return redirect()->back()->with('success', 'Record Created!!!');
    }

    public function update(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $datas = $req->all();
        $id = $datas['id'];
        unset($datas['id']);
        unset($datas['_token']);
        $datas = array_map('strtoupper', $datas);
        DB::table($this->table)->where('id', $id)->update($datas);

        return redirect()->back()->with('success', 'Record Updated!!!');
    }

    public function delete(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $id = DB::table($this->table)->where('id', $req->id)->delete();
        return redirect()->back()->with('success', 'Record Delete!!!');
    }

    /**
     * Allow a logged-in undergraduate student, staff member or Alumni to cancel only their own
     * open invoice. Both Pending (RRR already issued) and Processing (the gateway request is
     * still being reconciled) are cancellable. We keep the invoice as Cancelled for audit
     * history instead of deleting the payment record permanently; cancelled rows are excluded
     * from all duplicate-payment guards, so the payer can start a fresh reference immediately.
     */
    public function cancelStudentPayment(Request $request, $id)
    {
        if (!session()->has('log') || !in_array(session('accType'), ['Student', 'Staff', 'Alumni'], true)) {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->where('username', session('id'))
            ->first();

        if (!$invoice) {
            $back = $request->boolean('hostel') ? '/bed space reservations' : '/payment';
            return redirect($back)->with('error', 'Payment record not found.');
        }

        $cancellableStatuses = ['Pending', 'Processing'];
        if (!in_array((string) $invoice->status, $cancellableStatuses, true)) {
            if ($request->expectsJson() || $request->boolean('ajax')) {
                return response()->json(['ok' => false, 'message' => 'Only open payments can be cancelled.'], 422);
            }
            return redirect('/payment')->with('error', 'Only open payments can be cancelled.');
        }

        $updated = DB::table('invoices')
            ->where('id', $invoice->id)
            ->where('username', session('id'))
            ->whereIn('status', $cancellableStatuses)
            ->update([
                'status' => 'Cancelled',
                'rrr_status' => 'CANCELLED',
                'updated_at' => now(),
            ]);

        // A verification request may have completed between the read above and
        // this update. Never report a cancellation when the row has already
        // moved to another terminal state.
        if ($updated !== 1) {
            if ($request->expectsJson() || $request->boolean('ajax')) {
                return response()->json(['ok' => false, 'message' => 'This payment has already changed status. Refresh the page before trying again.'], 409);
            }
            $back = $request->boolean('clearance')
                ? '/student-fee-clearance'
                : ($request->boolean('hostel') ? '/bed space reservations' : '/payment');
            return redirect($back)
                ->with('error', 'This payment has already changed status. Refresh the page before trying again.');
        }

        $back = $request->boolean('clearance')
            ? '/student-fee-clearance'
            : ($request->boolean('hostel') ? '/bed space reservations' : '/payment');
        if ($request->expectsJson() || $request->boolean('ajax')) {
            return response()->json(['ok' => true, 'message' => 'Payment cancelled successfully. You can create a new payment reference now.', 'invoice_id' => (int) $invoice->id]);
        }
        return redirect($back)->with('success', 'Payment cancelled successfully. You can create a new payment reference now.');
    }

    public function invoice($rrr)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $data['data'] = $check = DB::table('invoices')->where('rrr', $rrr)->get();
        $dompdf = new Dompdf();
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);
        $dompdf->setOptions($options);
        $html = View::make('print invoice', $data)->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('document.pdf', array('Attachment' => 0));
        die;
        // Storage::put('public/pdf/'.session('id').'.pdf', );
    }

    public function verify(Request $req)
    {
        // Applicants use a temporary payment session until their Post-UTME
        // invoice is confirmed.  Do not send them back to login when the
        // Remita widget returns them to this verification endpoint.
        $applicantPaymentSession = session('accType') === 'Applicant'
            && session()->has('payment')
            && !empty(session('id'));
        if (!session()->has('log') && !$applicantPaymentSession) {
            return redirect('/');
        }
        $rrr = trim((string) ($req->route('rrr') ?? $req->input('rrr', '')));
        if (!preg_match('/^[0-9]{12}$/', $rrr)) {
            return $this->verificationNotice($req, 'error', 'Enter the 12-digit Remita reference printed on your invoice.');
        }

        $query = DB::table('invoices')->where('rrr', $rrr);
        if (session('accType') !== 'Admin') {
            $query->where('username', session('id'));
        }
        $existingInvoice = $query->first();
        if (!$existingInvoice) {
            return $this->verificationNotice($req, 'error', 'This payment reference was not found on your account. Check the RRR or contact the accounts office.');
        }
        if ($this->invoiceIsConfirmed($existingInvoice)) {
            $this->recordHostelPinPayment($existingInvoice);
            $studentRedirect = $this->studentSchoolFeeRedirect($req, $existingInvoice);
            if ($studentRedirect) {
                return $studentRedirect;
            }
            return $this->verificationNotice($req, 'success', 'Payment already verified. Your receipt is available.');
        }

        // File locks are shared by PHP workers, including installations whose
        // default cache is not configured to support distributed locks.
        $lock = \Illuminate\Support\Facades\Cache::store('file')->lock('remita-verify-' . $existingInvoice->id, 45);
        if (!$lock->get()) {
            return $this->verificationNotice($req, 'info', 'This payment is already being checked. Please wait a moment before checking again.');
        }

        try {
            $existingInvoice = DB::table('invoices')->where('id', $existingInvoice->id)->first();
            if (!$existingInvoice) {
                return $this->verificationNotice($req, 'error', 'This invoice is no longer available. Please contact the accounts office.');
            }
            if ($this->invoiceIsConfirmed($existingInvoice)) {
                $this->recordHostelPinPayment($existingInvoice);
                $studentRedirect = $this->studentSchoolFeeRedirect($req, $existingInvoice);
                if ($studentRedirect) {
                    return $studentRedirect;
                }
                return $this->verificationNotice($req, 'success', 'Payment already verified. Your receipt is available.');
            }

            $remitaProfile = $this->remitaProfileForInvoice($existingInvoice);
            $baseUrl = (string) $remitaProfile['base_url'];
            $cacheKey = 'remita-check-v2-' . hash('sha256', implode('|', [
                $existingInvoice->id, $existingInvoice->rrr, $existingInvoice->orderId,
                $existingInvoice->amount, $existingInvoice->serviceTypeId,
                $existingInvoice->status, $baseUrl, (string) $remitaProfile['merchant_id'],
            ]));
            $cache = \Illuminate\Support\Facades\Cache::store('file');
            $result = $cache->get($cacheKey);
            if (!is_array($result)) {
                $result = app(\App\Services\RemitaVerificationService::class)->verify(
                    $existingInvoice, $baseUrl, (string) $remitaProfile['merchant_id'], (string) $remitaProfile['api_key']
                );
                // Briefly share the result across repeat clicks. Never cache
                // pending long enough to hide a newly settled payment.
                $cache->put($cacheKey, $result, 10);
                Log::info('Remita payment verification', [
                    'invoice_id' => $existingInvoice->id,
                    'state' => $result['state'],
                    'reason' => $result['reason'] ?? null,
                    'attempts' => $result['attempts'],
                ]);
            }

            if ($result['state'] === 'paid') {
                return $this->settleVerifiedInvoice($req, $existingInvoice, $result['status']);
            }
            // A webhook or administrator may have confirmed it while we were
            // waiting for the gateway. A failed check must not override that.
            if ($this->invoiceIsConfirmed(DB::table('invoices')->where('id', $existingInvoice->id)->first())) {
                $this->recordHostelPinPayment(DB::table('invoices')->where('id', $existingInvoice->id)->first());
                return $this->verificationNotice($req, 'success', 'Payment already verified. Your receipt is available.');
            }
            if ($result['state'] === 'pending') {
                return $this->verificationNotice($req, 'info', 'Remita has not confirmed this payment yet. If you have been debited, please wait and check again; do not pay again while confirmation is pending.');
            }
            if ($result['state'] === 'review') {
                return $this->verificationNotice($req, 'error', 'Remita returned payment details that do not match this invoice. Please contact the accounts office with your RRR. Do not pay again.');
            }
            return $this->verificationNotice($req, 'info', 'We could not obtain confirmation from Remita after retrying. Your recorded payment status has not changed. Please check again shortly. If you have been debited, do not pay again.');
        } catch (\Throwable $e) {
            // Do not log exception messages: HTTP exceptions may contain a
            // signed URL or a gateway response containing personal details.
            Log::error('Payment verification could not complete', [
                'invoice_id' => $existingInvoice->id ?? null,
                'exception_type' => get_class($e),
            ]);
            return $this->verificationNotice($req, 'error', 'We could not complete the payment check. Please try again shortly or contact the accounts office with your RRR.');
        } finally {
            $lock->release();
        }
    }

    private function invoiceIsConfirmed($invoice): bool
    {
        return $invoice && (string) $invoice->status === 'Paid';
    }

    private function recordHostelPinPayment($invoice): void
    {
        if (!$invoice || (string) ($invoice->description ?? '') !== 'HOSTEL-PIN/FEES'
            || (string) ($invoice->status ?? '') !== 'Paid'
            || trim((string) ($invoice->rrr ?? '')) === ''
            || !\Illuminate\Support\Facades\Schema::hasTable('hostel_pin_payments')) {
            return;
        }
        $registration = DB::table('students')->where('user_id', $invoice->username)->value('username');
        if (!$registration) {
            $registration = DB::table('students')->where('username', $invoice->username)->value('username');
        }
        if (!$registration) return;

        $school = (string) ($invoice->payment_source ?? '') === 'pg' ? 'pg' : 'ug';
        DB::table('hostel_pin_payments')->updateOrInsert(
            ['school' => $school, 'rrr' => trim((string) ($invoice->rrr ?? ''))],
            [
                'registration_number' => trim((string) $registration),
                'amount' => (float) ($invoice->base_amount ?? $invoice->amount ?? 0),
                'status' => 'paid',
                'payment_source' => $school,
                'paid_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /** Resolve the Remita account from the bed being paid, never from portal. */
    private function remitaProfileForInvoice($invoice): array
    {
        if ((string) ($invoice->payment_source ?? '') === 'pg') {
            return RemitaPaymentService::pgProfile();
        }

        if (!empty($invoice->hostel_id)) {
            $bedType = DB::table('hostel')->where('id', (int) $invoice->hostel_id)->value('bed_type');
            if (in_array((int) $bedType, [4, 5, 6], true)) {
                return RemitaPaymentService::pgProfile();
            }
        }

        return RemitaPaymentService::ugProfile();
    }

    private function studentSchoolFeeRedirect(Request $request, $invoice)
    {
        if (!$invoice
            || (string) ($invoice->description ?? '') !== 'UNIVERSITY OF MAIDUGURI-1000127 FEES'
            || session('accType') !== 'Student'
            || (string) ($invoice->username ?? '') !== (string) session('id')) {
            return null;
        }

        $student = DB::table('students')
            ->where('user_id', (string) session('id'))
            ->first(['username', 'id_no']);
        if (!$student) {
            return null;
        }

        $request->session()->put('log', '1');
        $request->session()->forget('payment');
        if (!empty($student->username)) {
            $request->session()->put('id_number', $student->username);
        }
        if ($student->id_no !== null) {
            $request->session()->put('id_no', $student->id_no);
        }

        return redirect('/dash')->with('success', 'Your school-fee payment is already confirmed. You can now use the portal.');
    }

    private function verificationNotice(Request $request, string $type, string $message)
    {
        if ($request->expectsJson() || $request->boolean('ajax')) {
            return response()->json([
                'ok' => $type === 'success',
                'type' => $type,
                'message' => $message,
            ]);
        }

        // Clear the previous check's flash message to avoid simultaneous,
        // contradictory notices. A direct verification link returns to payments.
        $request->session()->forget(['error', 'info', 'success', 'warning']);
        $back = url()->previous();
        if ($request->boolean('clearance')) {
            $back = url('/student-fee-clearance');
        } elseif (!$request->headers->get('referer') || strpos((string) parse_url($back, PHP_URL_PATH), '/verify') === 0) {
            // Keep applicants in their application-fee centre.  They do not
            // have access to the regular student payment page.
            $back = session('accType') === 'Applicant'
                ? url('/applicant-fees')
                : url('/payment');
        }
        return redirect($back)->with($type, $message);
    }

    /**
     * Settle an administrator-reconciled invoice through the same guarded
     * side-effect path used by normal student verification.
     */
    public function settleReconciledInvoice(Request $req, $existingInvoice, string $status)
    {
        return $this->settleVerifiedInvoice($req, $existingInvoice, $status);
    }

    private function settleVerifiedInvoice(Request $req, $existingInvoice, string $status)
    {
        return DB::transaction(function () use ($req, $existingInvoice, $status) {
            $lockedInvoice = DB::table('invoices')->where('id', $existingInvoice->id)->lockForUpdate()->first();
            if (!$lockedInvoice) {
                throw new \RuntimeException('Invoice removed during verification.');
            }
            if ($this->invoiceIsConfirmed($lockedInvoice)) {
                $this->recordHostelPinPayment($lockedInvoice);
                return $this->verificationNotice($req, 'success', 'Payment already verified. Your receipt is available.');
            }
            if ((string) $lockedInvoice->rrr !== (string) $existingInvoice->rrr
                || (string) $lockedInvoice->orderId !== (string) $existingInvoice->orderId
                || (string) $lockedInvoice->username !== (string) $existingInvoice->username
                || (string) $lockedInvoice->serviceTypeId !== (string) $existingInvoice->serviceTypeId
                || (string) $lockedInvoice->status !== (string) $existingInvoice->status
                || (int) round((float) $lockedInvoice->amount * 100) !== (int) round((float) $existingInvoice->amount * 100)) {
                return $this->verificationNotice($req, 'info', 'This invoice changed while it was being checked. Please verify it again.');
            }
            DB::table('invoices')->where('id', $existingInvoice->id)->update([
                'status' => 'Paid', 'rrr_status' => $status, 'updated_at' => now(),
            ]);
            $existingInvoice->status = 'Paid';
            $this->recordHostelPinPayment($existingInvoice);

            // Get invoice descriptions for this payment
            $invoices = DB::table('invoices')
                ->where('id', $existingInvoice->id)
                ->select('description', 'username', 'hostel_id')
                ->get();

            $hasPostUtme = false;
            $schoolFeePaid = false;
            $assignedIdNumber = null;
            $assignedIdNo = null;
            foreach ($invoices as $invoice) {
                if ($invoice->description == 'HOSTEL-PIN/FEES') {
                    $invoice->rrr = $rrr;
                    $invoice->amount = DB::table('invoices')->where('rrr', $rrr)->value('amount');
                    $this->recordHostelPinPayment($invoice);
                } elseif ($invoice->description == 'HOSTEL-MAINTENANCE/FEES') {
                    // Update hostel payment status
                    if (!empty($invoice->hostel_id)) {
                        // A verified invoice linked to a bed is authoritative.
                        // Do not require a student lookup first: legacy/admin
                        // records may store the student's number in username
                        // instead of the internal users.id.
                        DB::table('hostel')
                            ->where('id', $invoice->hostel_id)
                            ->whereNotNull('occupant')
                            ->where('occupant', '<>', '')
                            ->update(['hostel_payment' => '1']);
                    } else {
                        $username = DB::table('students')
                            ->where('user_id', $invoice->username)
                            ->value('username');
                        if (!$username) {
                            $username = DB::table('students')
                                ->where('username', $invoice->username)
                                ->value('username');
                        }
                        if (!$username) {
                            continue;
                        }

                        $hostelQuery = DB::table('hostel')->where('occupant', $username);
                        // Legacy invoice fallback: only settle one unpaid space,
                        // never every space owned by the student.
                        $hostelQuery->where(function ($query) {
                            $query->whereNull('hostel_payment')->orWhere('hostel_payment', '!=', '1');
                        })->orderBy('id');
                        $hostelToSettle = $hostelQuery->first(['id']);
                        if ($hostelToSettle) {
                            DB::table('hostel')
                                ->where('id', $hostelToSettle->id)
                                ->update(['hostel_payment' => '1']);
                        }
                    }
                } elseif ($invoice->description == 'UNIVERSITY OF MAIDUGURI-1000127 FEES') {
                    // Handle ID number assignment
                    $schoolFeePaid = true;
                    $session = DB::table('session')->where('status', '1')->value('title');

                    $student = Student::where([
                        'user_id' => $existingInvoice->username,
                        'session_of_entry' => $session,
                    ])->lockForUpdate()->first();

                    // Skip if student not found
                    if (!$student) {
                        continue;
                    }

                    // Only assign ID if student doesn't have one
                    if ($student->id_no == 0) {
                        $data = Student::where(['user_id' => $existingInvoice->username])
                            ->select('id_format', 'department', 'session_of_entry')
                            ->first();

                        if (!$data) {
                            continue;
                        }

                        // Get all used IDs for this department/session/level
                        $usedIds = Student::where([
                            'session_of_entry' => $data->session_of_entry,
                            'department' => $data->department,
                        ])->pluck('id_no')->toArray();

                        // Find first available ID
                        $id_no = 1;
                        while (in_array($id_no, $usedIds)) {
                            $id_no++;

                            // Safety check
                            if ($id_no > 9999) {
                                break;
                            }
                        }

                        // Format the ID
                        $sessionShort = substr($data->session_of_entry, 2, 2);
                        $paddedId = str_pad($id_no, 4, '0', STR_PAD_LEFT);
                        $id_number = $sessionShort . $data->id_format . $paddedId;

                        // Verify ID is unique
                        if (!Student::where('username', $id_number)->exists()) {
                            Student::where(['user_id' => $existingInvoice->username])
                                ->where('id_no', 0)
                                ->update([
                                    'username' => $id_number,
                                    'id_no' => $id_no
                                ]);

                            if ((string) $existingInvoice->username === (string) session('id')) {
                                $req->session()->put('id_number', $id_number);
                                $req->session()->put('id_no', $id_no);
                            }
                            $req->session()->put('log', '1');
                            $assignedIdNumber = $id_number;
                            $assignedIdNo = $id_no;
                        }
                    }
                } elseif ($invoice->description == 'POST UTME') {
                    $hasPostUtme = true;
                }
            }

            if ($hasPostUtme) {
                $req->session()->forget(['error', 'info', 'success', 'warning']);
                $req->session()->put('log', '1');
                $req->session()->forget('payment');
                return redirect('/application')->with('success', 'Successfully Paid');
            }
            if ($schoolFeePaid && (string) $existingInvoice->username === (string) session('id')) {
                $req->session()->forget('payment');
                $req->session()->put('log', '1');
                if ($assignedIdNumber !== null) {
                    $req->session()->put('id_number', $assignedIdNumber);
                    $req->session()->put('id_no', $assignedIdNo);
                    return redirect('/dash')->with('success', $assignedIdNumber . ' assigned as your ID Number. Your school-fee payment was confirmed.');
                }
                return redirect('/dash')->with('success', 'Your school-fee payment was confirmed successfully.');
            }
            return $this->verificationNotice($req, 'success', 'Payment verified successfully.');
        }, 3);
    }

    public function uploadPayment(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return redirect('/')->with('error', 'Only administrators can upload payment records.');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $upload_type = $request->upload_type;
            $session = $request->session;
            $sponsor = $request->sponsor;
            $service = $request->service;
            // dd($upload_type, $session, $sponsor, $service);

            // Load the uploaded file using Maatwebsite/Excel
            $import = new PaymentImport($upload_type, $session, $sponsor, $service);
            Excel::import($import, $file);
            // dd(session('studentImportMsg'));
            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect('/fees due')->with(session('studentImportStatus'), session('studentImportMsg'));
        }

        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }

    /**
     * Show the bulk verify progress page
     */
    public function showBulkVerifyProgress(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return redirect('/')->with('error', 'Only administrators can verify payment references in bulk.');
        }

        $serviceTypeId = $request->input('serviceTypeId');
        if (!$serviceTypeId) {
            return redirect()->back()->with('error', 'Please select a service type.');
        }

        $data['page'] = 'invoices/bulk_verify_progress';
        $data['title'] = 'Bulk Verify RRR';
        $data['serviceTypeId'] = $serviceTypeId;
        return view('main', $data);
    }

    /**
     * Stream the progress of bulk RRR verification
     */
    public function bulkVerifyStream(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $serviceTypeId = $request->input('serviceTypeId');
        if (!$serviceTypeId) {
            return response()->json(['error' => 'Service type ID is required'], 400);
        }

        $response = new StreamedResponse(function() use ($serviceTypeId) {
            // Set headers for Server-Sent Events
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no'); // Disable nginx buffering

            // Set time and memory limits to prevent timeout
            set_time_limit(0); // Unlimited execution time
            ini_set('memory_limit', '512M'); // Increase memory limit
            ignore_user_abort(true); // Continue script even if user disconnects

            // Send initial status
            $this->sendSseMessage('status', [
                'message' => "Starting bulk verification for service type {$serviceTypeId}..."
            ]);

            try {
                // Get the highest session for this serviceTypeId
                $highestSession = DB::table('invoices')
                    ->where('serviceTypeId', $serviceTypeId)
                    ->whereNotNull('rrr')
                    ->whereRaw('CHAR_LENGTH(rrr) = 12')
                    ->max('session');

                if (!$highestSession) {
                    $this->sendSseMessage('finished', [
                        'message' => "No invoices found for service type {$serviceTypeId} with valid 12-digit RRR."
                    ]);
                    return;
                }

                // Get all invoices for the highest session with 12-digit RRR
                $allInvoices = DB::table('invoices')
                    ->select('rrr', 'username', 'session', 'description')
                    ->where('serviceTypeId', $serviceTypeId)
                    ->where('session', $highestSession)
                    ->whereNotNull('rrr')
                    ->whereRaw('CHAR_LENGTH(rrr) = 12')
                    ->get();

                $totalInvoices = $allInvoices->count();
                $processedCount = 0;
                $successCount = 0;
                $errorCount = 0;

                if ($totalInvoices === 0) {
                    $this->sendSseMessage('finished', [
                        'message' => "No invoices found for service type {$serviceTypeId} in session {$highestSession}."
                    ]);
                    return;
                }

                $this->sendSseMessage('status', [
                    'message' => "Found {$totalInvoices} invoices to verify for highest session: {$highestSession}..."
                ]);

                $this->sendSseMessage('status', [
                    'message' => "Processing {$totalInvoices} invoices..."
                ]);

                foreach ($allInvoices as $invoice) {
                    // Add connection check
                    if (connection_aborted()) {
                        break;
                    }

                    try {
                        // Verify this RRR
                        $result = $this->verifySingleRrr($invoice->rrr, $invoice->username);

                        if ($result['success']) {
                            $successCount++;
                            $this->sendSseMessage('progress', [
                                'message' => "✓ Verified {$invoice->rrr} - {$invoice->username}",
                                'progress' => round((++$processedCount / $totalInvoices) * 100)
                            ]);
                        } else {
                            $errorCount++;
                            $this->sendSseMessage('progress', [
                                'message' => "✗ Failed {$invoice->rrr} - {$invoice->username}: {$result['message']}",
                                'progress' => round((++$processedCount / $totalInvoices) * 100)
                            ]);
                        }

                    } catch (\Exception $e) {
                        $errorCount++;
                        \Log::error('Error verifying RRR in bulk', [
                            'rrr' => $invoice->rrr ?? 'unknown',
                            'username' => $invoice->username ?? 'unknown',
                            'serviceTypeId' => $serviceTypeId,
                            'error' => $e->getMessage()
                        ]);
                        $this->sendSseMessage('progress', [
                            'message' => "✗ Error verifying {$invoice->rrr}: " . $e->getMessage(),
                            'progress' => round((++$processedCount / $totalInvoices) * 100)
                        ]);
                    }

                    // Flush output to send messages immediately
                    if (ob_get_level()) ob_flush();
                    flush();

                    // Small delay to prevent overwhelming the connection
                    usleep(10000); // 10ms delay
                }

                // Send final status
                $finalMessage = "Bulk verification completed! Success: {$successCount}, Errors: {$errorCount}";
                $this->sendSseMessage('finished', [
                    'message' => $finalMessage
                ]);

            } catch (\Exception $e) {
                $this->sendSseMessage('finished', [
                    'message' => 'Process failed: ' . $e->getMessage()
                ]);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

    /**
     * Helper method to verify a single RRR
     */
    private function verifySingleRrr($rrr, $username)
    {
        $merchantId = $this->merchantId;
        $apiKey = $this->apiKey;
        $apiHash = hash('sha512', $rrr . '' . $apiKey . '' . $merchantId);

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl() . '/remita/exapp/api/v1/send/api/echannelsvc/' . $merchantId . '/' . $rrr . '/' . $apiHash . '/status.reg',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $apiHash . ''
            ),
        ));

        $response = curl_exec($curl);
        $curl_error = curl_error($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        // Check for cURL errors
        if ($response === false || !empty($curl_error)) {
            if (strpos($curl_error, 'timeout') !== false) {
                return ['success' => false, 'message' => 'Verification timed out'];
            } elseif (!empty($curl_error)) {
                return ['success' => false, 'message' => 'Connection error'];
            } else {
                return ['success' => false, 'message' => 'Unable to connect to payment gateway'];
            }
        }

        // Check HTTP response code
        if ($http_code !== 200) {
            return ['success' => false, 'message' => 'Service unavailable (HTTP ' . $http_code . ')'];
        }

        $obj = json_decode($response, true);
        if (!is_array($obj) || !isset($obj['status'])) {
            return ['success' => false, 'message' => 'Invalid response from payment gateway'];
        }

        $status = $obj['status'];

        // Update invoice with current status
        $datas['rrr_status'] = $status;
        $datas['updated_at'] = now();

        if (in_array($status, ['00', '01'])) {
            // Payment successful
            $datas['status'] = 'Paid';

            // Perform post-payment actions
            $this->performPostPaymentActions($rrr, $username);

            $statusMessage = 'Payment verified and marked as Paid';
            $success = true;
        } elseif ($status == '021') {
            // Transaction pending
            $datas['status'] = 'Pending';
            $statusMessage = 'Payment is Pending';
            $success = false;
        } elseif ($status == '023') {
            // Invalid RRR
            $datas['status'] = 'Invalid';
            $statusMessage = 'Invalid RRR';
            $success = false;
        } else {
            // Other statuses
            $datas['status'] = 'Unpaid';
            $statusMessage = 'Payment not successful (Status: ' . $status . ')';
            $success = false;
        }

        DB::table('invoices')->where('rrr', $rrr)->update($datas);

        return ['success' => $success, 'message' => $statusMessage];
    }

    /**
     * Perform post-payment actions based on invoice description
     */
    private function performPostPaymentActions($rrr, $username)
    {
        try {
            // Get invoice descriptions for this payment
            $invoices = DB::table('invoices')
                ->where('rrr', $rrr)
                ->select('description', 'username', 'session', 'hostel_id')
                ->get();

            foreach ($invoices as $invoice) {
                if ($invoice->description == 'HOSTEL-MAINTENANCE/FEES') {
                    // Update hostel payment status
                    if (!empty($invoice->hostel_id)) {
                        DB::table('hostel')
                            ->where('id', $invoice->hostel_id)
                            ->whereNotNull('occupant')
                            ->where('occupant', '<>', '')
                            ->update(['hostel_payment' => '1']);
                    } else {
                        $studentUsername = DB::table('students')
                            ->where('user_id', $invoice->username)
                            ->value('username');
                        if (!$studentUsername) {
                            $studentUsername = DB::table('students')
                                ->where('username', $invoice->username)
                                ->value('username');
                        }
                        if ($studentUsername) {
                            $hostelToSettle = DB::table('hostel')
                                ->where('occupant', $studentUsername)
                                ->where(function ($query) {
                                    $query->whereNull('hostel_payment')->orWhere('hostel_payment', '!=', '1');
                                })
                                ->orderBy('id')
                                ->first(['id']);
                            if ($hostelToSettle) {
                                DB::table('hostel')->where('id', $hostelToSettle->id)->update(['hostel_payment' => '1']);
                            }
                        }
                    }
                } elseif ($invoice->description == 'UNIVERSITY OF MAIDUGURI-1000127 FEES') {
                    // Handle ID number assignment
                    $session = DB::table('session')->where('status', '1')->value('title');

                    $student = Student::where([
                        'user_id' => $invoice->username,
                        'session_of_entry' => $session,
                    ])->first();

                    // Skip if student not found
                    if (!$student) {
                        continue;
                    }

                    // Only assign ID if student doesn't have one
                    if ($student->id_no == 0) {
                        $data = Student::where(['user_id' => $invoice->username])
                            ->select('id_format', 'department', 'session_of_entry')
                            ->first();

                        if (!$data) {
                            continue;
                        }

                        // Get all used IDs for this department/session
                        $usedIds = Student::where([
                            'session_of_entry' => $data->session_of_entry,
                            'department' => $data->department,
                        ])->pluck('id_no')->toArray();

                        // Find first available ID
                        $id_no = 1;
                        while (in_array($id_no, $usedIds)) {
                            $id_no++;

                            // Safety check
                            if ($id_no > 9999) {
                                break;
                            }
                        }

                        // Format the ID
                        $sessionShort = substr($data->session_of_entry, 2, 2);
                        $paddedId = str_pad($id_no, 4, '0', STR_PAD_LEFT);
                        $id_number = $sessionShort . $data->id_format . $paddedId;

                        // Verify ID is unique
                        if (!Student::where('username', $id_number)->exists()) {
                            Student::where(['user_id' => $invoice->username])
                                ->where('id_no', 0)
                                ->update([
                                    'username' => $id_number,
                                    'id_no' => $id_no
                                ]);
                        }
                    }
                }
                // POST UTME handling is not needed in bulk verification since it requires redirect
            }
        } catch (\Exception $e) {
            \Log::error('Error performing post-payment actions', [
                'rrr' => $rrr,
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Helper method to send SSE messages
     */
    private function sendSseMessage($type, $data)
    {
        echo "event: {$type}\n";
        echo "data: " . json_encode($data) . "\n\n";
    }
}
