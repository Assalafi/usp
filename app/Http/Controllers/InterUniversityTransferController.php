<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Services\RemitaPaymentService;
use App\Support\PortalPermission;
use Dompdf\Dompdf;
use Dompdf\Options;

class InterUniversityTransferController extends Controller
{
    private $merchantId;
    private $apiKey;
    private $facultyCollegeCache = [];

    public function __construct()
    {
        $this->merchantId = config('services.remita.merchant_id');
        $this->apiKey = config('services.remita.api_key');
    }

    /**
     * Resolve the configured academic session at request time. A session
     * stored at login can become stale when administrators open a new session.
     */
    private function currentAcademicSession(): string
    {
        $current = trim((string) SystemSettingsController::getSystemSession());

        return $current !== ''
            ? $current
            : trim((string) session('system_session'));
    }

    private function previousUnapprovedTransfer($userId, string $currentSession)
    {
        return DB::table('inter_university_transfer')
            ->where('user_id', $userId)
            ->whereNotNull('session')
            ->where('session', '<>', $currentSession)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', ['Approved', 'Completed']);
            })
            ->orderByDesc('id')
            ->first();
    }

    private function isHistoricalUnfinishedTransfer($application): bool
    {
        return $application
            && trim((string) $application->session) !== $this->currentAcademicSession()
            && !in_array(strtolower(trim((string) $application->status)), ['approved', 'completed'], true);
    }

    private function historicalTransferActionMessage(): string
    {
        return 'This application belongs to a previous academic session and was not approved. No further action is available; a new current-session application and payment are required.';
    }

    /**
     * Keep the status column in sync with the approval fields. Some older
     * transfer records were advanced by one stage without updating status,
     * which made the applicant timeline and the staff action page disagree.
     */
    private function synchronizeWorkflowStatus($application, bool $persist = true): string
    {
        if (!$application) {
            return '';
        }

        $currentStatus = trim((string) ($application->status ?? ''));
        $paymentStatus = strtolower(trim((string) ($application->payment_status ?? '')));

        if ($paymentStatus !== '' && !in_array($paymentStatus, ['paid', 'successful', 'completed'], true)) {
            $nextStatus = 'Payment Pending';
        } elseif ($this->isHistoricalUnfinishedTransfer($application)) {
            // Previous-session unfinished records are read-only. Do not
            // rewrite their historical stage while a new session is active.
            $nextStatus = $currentStatus;
        } else {
            $isAccepted = function ($value, array $accepted = ['Yes']): bool {
                return in_array(strtolower(trim((string) $value)), array_map('strtolower', $accepted), true);
            };
            $isRejected = function ($value): bool {
                return in_array(strtolower(trim((string) $value)), ['no', 'rejected'], true);
            };

            if ($currentStatus === 'Rejected'
                || $isRejected($application->unimaid_hod_recommendation ?? null)
                || $isRejected($application->unimaid_dean_recommendation ?? null)
                || $isRejected($application->provost_recommendation ?? null)
                || $isRejected($application->registrar_decision ?? null)
                || $isRejected($application->vc_decision ?? null)) {
                $nextStatus = 'Rejected';
            } elseif (empty($application->certificates_upload) || empty($application->present_institution_approval)) {
                $nextStatus = 'Awaiting Documents';
            } else {
                $isMedical = $this->isMedicalOrDentalProgram($application->new_program ?? null);
                $requiresProvost = $isMedical || $this->facultyCollegeValue($application->new_faculty ?? null) === 1;

                // Medical/dental transfers are handled by the Provost first;
                // other programmes pass through the new HOD and Dean.
                if (!$isMedical && !$this->isApprovalAccepted($application->unimaid_hod_recommendation ?? null)) {
                    $nextStatus = 'Awaiting UNIMAID HOD';
                } elseif (!$isMedical && !$this->isApprovalAccepted($application->unimaid_dean_recommendation ?? null)) {
                    $nextStatus = 'Awaiting UNIMAID Dean';
                } elseif ($requiresProvost && !$this->isApprovalAccepted($application->provost_recommendation ?? null)) {
                    $nextStatus = 'Awaiting Provost';
                } elseif (!$this->isApprovalAccepted($application->registrar_decision ?? null, ['Approved', 'Yes'])) {
                    $nextStatus = 'Awaiting Registrar';
                } elseif (!$this->isApprovalAccepted($application->vc_decision ?? null, ['Approved', 'Yes'])) {
                    $nextStatus = 'Awaiting VC';
                } else {
                    $nextStatus = 'Approved';
                }
            }
        }

        if ($persist && !empty($application->id) && $nextStatus !== $currentStatus) {
            DB::table('inter_university_transfer')->where('id', $application->id)->update([
                'status' => $nextStatus,
                'updated_at' => now(),
            ]);
        }

        return $nextStatus;
    }

    private function isCurrentWorkflowSession($application): bool
    {
        return $application
            && trim((string) ($application->session ?? '')) === $this->currentAcademicSession();
    }

    private function facultyCollegeValue($code): int
    {
        $code = trim((string) $code);
        if ($code === '') {
            return 0;
        }

        if (!array_key_exists($code, $this->facultyCollegeCache)) {
            $this->facultyCollegeCache[$code] = (int) (DB::table('faculty')->where('code', $code)->value('college') ?? 0);
        }

        return $this->facultyCollegeCache[$code];
    }

    private function isApprovalAccepted($value, array $accepted = ['Yes']): bool
    {
        return in_array(strtolower(trim((string) $value)), array_map('strtolower', $accepted), true);
    }

    private function isApprovalPending($value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['', 'pending'], true);
    }

    /** UI visibility is not security: every action endpoint also uses this guard. */
    private function ensureWorkflowStage($application, string $expectedStage, string $field, string $stageLabel)
    {
        $actualStage = $this->synchronizeWorkflowStatus($application);

        if ($actualStage !== $expectedStage) {
            return response()->json([
                'error' => "This application is currently {$actualStage}. It cannot be processed at the {$stageLabel} stage.",
            ], 409);
        }

        if (!$this->isApprovalPending($application->{$field} ?? null)) {
            return response()->json([
                'error' => "The {$stageLabel} decision has already been recorded.",
            ], 409);
        }

        return null;
    }

    private function synchronizeCurrentWorkflowStatuses(): void
    {
        $currentSession = $this->currentAcademicSession();

        DB::table('inter_university_transfer')
            ->where('session', $currentSession)
            ->orderBy('id')
            ->chunkById(100, function ($applications) {
                foreach ($applications as $application) {
                    $this->synchronizeWorkflowStatus($application);
                }
            });
    }

    // ==========================================
    // REGISTRATION & AUTH (standalone pages)
    // ==========================================

    /**
     * Show registration form (standalone, no auth required)
     */
    public function showRegister()
    {
        if (session()->has('log')) {
            return redirect('/inter-university-transfer');
        }
        return view('InterUniversityTransfer.register');
    }

    /**
     * Handle registration
     */
    public function register(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:100',
            'surname' => 'required|string|max:100',
            'email' => 'required|email|unique:users,username',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $fullname = strtoupper($request->surname . ' ' . $request->first_name . ' ' . ($request->middle_name ?? ''));

        $userId = DB::table('users')->insertGetId([
            'username' => strtolower($request->email),
            'password' => Hash::make($request->password),
            'accType' => 'Transfer',
            'name' => trim($fullname),
            'gender' => $request->gender ?? 'MALE',
            'status' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/')->with('success', 'Account created successfully! Please login with your email and password.');
    }

    // ==========================================
    // DASHBOARD (after login)
    // ==========================================

    /**
     * Transfer applicant dashboard
     */
    public function index()
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $currentSession = $this->currentAcademicSession();
        $application = DB::table('inter_university_transfer')
            ->where('user_id', session('id'))
            ->where('session', $currentSession)
            ->orderBy('id', 'desc')
            ->first();

        if ($application) {
            $application->status = $this->synchronizeWorkflowStatus($application);
        }

        // Payment data can contain legacy spacing/casing differences. Use the
        // same normalized check everywhere so a verified invoice unlocks the
        // application consistently.
        $hasPaid = $this->hasPaidTransferInvoice($currentSession);
        $previousUnapproved = $this->previousUnapprovedTransfer(session('id'), $currentSession);

        $data = [
            'page' => 'inter university transfer',
            'application' => $application,
            'hasPaid' => $hasPaid,
            'currentSession' => $currentSession,
            'sessionResetRequired' => $previousUnapproved !== null,
            'previousApplicationSession' => $previousUnapproved->session ?? null,
        ];

        return view('main', $data);
    }

    // ==========================================
    // PAYMENT
    // ==========================================

    /**
     * Show payment page
     */
    public function paymentPage()
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $transferInvoices = $this->transferInvoiceQuery()
            ->orderByDesc('id')
            ->get();

        $currentSession = $this->currentAcademicSession();
        $currentPaid = $transferInvoices->contains(function ($invoice) use ($currentSession) {
            return trim((string) $invoice->session) === $currentSession
                && in_array(strtolower(trim((string) $invoice->status)), ['paid', 'successful', 'completed'], true);
        });
        $currentPending = $transferInvoices
            ->first(function ($invoice) use ($currentSession) {
                return trim((string) $invoice->session) === $currentSession
                    && in_array(strtolower(trim((string) $invoice->status)), ['pending', 'processing'], true)
                    && trim((string) $invoice->rrr) !== '';
            });

        // Only prevent a new invoice for the current session when one is
        // already pending. Historical invoices remain visible and verifiable.
        $existingInvoice = $currentPending;
        $previousUnapproved = $this->previousUnapprovedTransfer(session('id'), $currentSession);

        $withinNigeriaFee = (float) SystemSettingsController::get('inter_university_transfer_fee_nigeria', 150000);
        $abroadFee = (float) SystemSettingsController::get('inter_university_transfer_fee_abroad', 250000);
        $paidCount = $transferInvoices->where('status', 'Paid')->count();
        $pendingCount = $transferInvoices->filter(fn ($invoice) => in_array(strtolower(trim((string) $invoice->status)), ['pending', 'processing'], true))->count();

        $data = [
            'page' => 'inter university transfer payment',
            'withinNigeriaFee' => $withinNigeriaFee,
            'abroadFee' => $abroadFee,
            'payments' => $transferInvoices,
            'currentSession' => $currentSession,
            'currentPaid' => $currentPaid,
            'currentPending' => $currentPending,
            'paidCount' => $paidCount,
            'pendingCount' => $pendingCount,
            'existingRrr' => $existingInvoice ? $existingInvoice->rrr : null,
            'existingAmount' => $existingInvoice ? (float) $existingInvoice->amount : null,
            'sessionResetRequired' => $previousUnapproved !== null,
            'previousApplicationSession' => $previousUnapproved->session ?? null,
        ];

        return view('main', $data);
    }

    /**
     * Return the current session's pending invoice, if any, when creating a
     * new transfer payment. Older-session invoices must not block this check.
     */
    private function currentPendingTransferInvoice()
    {
        return $this->transferInvoiceQuery()
            ->whereRaw('TRIM(session) = ?', [$this->currentAcademicSession()])
            ->whereRaw("LOWER(TRIM(status)) IN ('pending', 'processing')")
            ->whereNotNull('rrr')
            ->first();
    }

    /**
     * Base query for transfer invoices, normalizing legacy description data.
     */
    private function transferInvoiceQuery()
    {
        return DB::table('invoices')
            ->where('username', session('id'))
            ->whereRaw('UPPER(TRIM(description)) = ?', ['INTER-UNIVERSITY TRANSFER FEE']);
    }

    /**
     * Determine whether the signed-in transfer applicant has a completed
     * payment for a particular session.
     */
    private function hasPaidTransferInvoice($session = null)
    {
        $query = $this->transferInvoiceQuery()
            ->whereRaw("LOWER(TRIM(status)) IN ('paid', 'successful', 'completed')");

        if ($session !== null) {
            $query->whereRaw('TRIM(session) = ?', [trim((string) $session)]);
        }

        return $query->exists();
    }

    /**
     * Initialize Remita payment
     */
    public function initializePayment(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->validate([
            'transfer_type' => 'required|in:within_nigeria,abroad',
        ]);

        // A completed payment for the current session must remain the only
        // payable transfer fee. Older-session references are still displayed
        // and can be verified independently on the payment history page.
        $currentSession = $this->currentAcademicSession();
        $currentPaid = $this->hasPaidTransferInvoice($currentSession);

        if ($currentPaid) {
            return response()->json([
                'error' => 'Your transfer payment for the current session is already complete.',
            ], 422);
        }

        $amount = $request->transfer_type == 'within_nigeria'
            ? (float) SystemSettingsController::get('inter_university_transfer_fee_nigeria', 150000)
            : (float) SystemSettingsController::get('inter_university_transfer_fee_abroad', 250000);

        // Check for existing pending invoice with RRR
        $existingInvoice = $this->currentPendingTransferInvoice();

        if ($existingInvoice) {
            return response()->json([
                'success' => true,
                'rrr' => $existingInvoice->rrr,
                'amount' => (float) $existingInvoice->amount,
                'merchantId' => $this->merchantId,
                'existing' => true
            ]);
        }

        $user = DB::table('users')->where('id', session('id'))->first();
        $orderId = RemitaPaymentService::generateOrderId();
        $description = 'INTER-UNIVERSITY TRANSFER FEE';
        try {
            $prepared = RemitaPaymentService::prepare(
                'inter_university_transfer',
                $amount,
                (string) $orderId,
                [
                    'name' => $user->name ?? session('username'),
                    'email' => session('username'),
                    'phone' => '08000000000',
                ],
                $description
            );
            $amount = $prepared['total_amount'];
            $serviceTypeId = $prepared['service_type_id'];
        } catch (\Throwable $exception) {
            \Log::error('Inter-university transfer payment preparation failed', ['message' => $exception->getMessage()]);
            return response()->json(['error' => 'This payment is not configured correctly. Please contact the accounts office.'], 422);
        }

        $result = RemitaPaymentService::createRecoverableInvoice([
            'username' => session('id'),
            'name' => $user->name ?? session('username'),
            'phone' => '08000000000',
            'email' => session('username'),
            'description' => $description,
            'amount' => $amount,
            'orderId' => $orderId,
            'serviceTypeId' => $serviceTypeId,
            'session' => $currentSession,
            'payment_method' => 'Remita',
            'fees_type' => 'Inter-university transfer',
            'amount_type' => 'Transfer applicant',
        ], $prepared, 'Inter-university transfer Remita payment');
        if ($result['success']) {
            return response()->json([
                'success' => true,
                'rrr' => $result['rrr'],
                'amount' => $amount,
                'merchantId' => $this->merchantId,
                'invoice_id' => $result['invoice_id'] ?? null,
            ]);
        }

        return response()->json([
            'error' => 'Payment initialization failed: ' . ($result['message'] ?? 'Please try again.'),
        ], !empty($result['ambiguous']) ? 409 : 500);
    }

    /**
     * Verify Remita payment
     */
    public function verifyPayment(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized');
        }

        $rrr = trim((string) $request->query('rrr'));
        if (!$rrr) {
            return redirect('/inter-university-transfer/payment')->with('error', 'RRR is required for verification');
        }

        $invoice = $this->transferInvoiceQuery()
            ->where('rrr', $rrr)
            ->first();

        if (!$invoice) {
            return redirect('/inter-university-transfer/payment')
                ->with('error', 'That payment reference does not belong to this transfer account.');
        }

        if ((string) $invoice->status === 'Paid') {
            return redirect('/inter-university-transfer/payment')
                ->with('info', 'This payment has already been verified.');
        }

        $remitaBaseUrl = SystemSettingsController::getRemitaBaseUrl();
        $apiHash = hash('sha512', $rrr . $this->apiKey . $this->merchantId);
        $url = $remitaBaseUrl . '/remita/exapp/api/v1/send/api/echannelsvc/' . $this->merchantId . '/' . $rrr . '/' . $apiHash . '/status.reg';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: remitaConsumerKey=' . $this->merchantId . ',remitaConsumerToken=' . $apiHash,
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        $cleanResponse = str_replace('jsonp (', '', $response);
        $cleanResponse = rtrim($cleanResponse, ')');
        $result = json_decode($cleanResponse, true);

        \Log::info('Inter-University Transfer Verify:', [
            'rrr' => $rrr,
            'status' => is_array($result) ? ($result['status'] ?? null) : null,
        ]);

        if (isset($result['status']) && in_array($result['status'], ['00', '01'])) {
            DB::table('invoices')->where('id', $invoice->id)->update([
                'status' => 'Paid',
                'updated_at' => date('Y-m-d'),
            ]);

            return redirect('/inter-university-transfer/payment')
                ->with('success', 'Payment '.$rrr.' was verified successfully.');
        }

        $errorMsg = 'Payment verification failed.';
        if (isset($result['message'])) $errorMsg .= ' ' . $result['message'];
        return redirect('/inter-university-transfer/payment')->with('error', $errorMsg);
    }

    // ==========================================
    // APPLICATION FORM
    // ==========================================

    /**
     * Show application form
     */
    public function applicationForm()
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $currentSession = $this->currentAcademicSession();

        // Check payment for the current session only.
        $hasPaid = $this->hasPaidTransferInvoice($currentSession);

        if (!$hasPaid) {
            return redirect('/inter-university-transfer/payment')->with('error', 'Please complete payment first.');
        }

        // Check if already submitted
        $application = DB::table('inter_university_transfer')
            ->where('user_id', session('id'))
            ->where('session', $currentSession)
            ->first();

        if ($application && $application->status != 'Draft') {
            return redirect('/inter-university-transfer')->with('info', 'Application already submitted.');
        }

        $faculties = DB::table('faculty')->where('status', '1')->orderBy('title', 'ASC')->get();

        // Get invoice to determine transfer type
        $invoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'INTER-UNIVERSITY TRANSFER FEE')
            ->where('session', $currentSession)
            ->where('status', 'Paid')
            ->first();

        $data = [
            'page' => 'inter university transfer form',
            'application' => $application,
            'faculties' => $faculties,
            'invoice' => $invoice,
            'currentSession' => $currentSession,
        ];

        return view('main', $data);
    }

    /**
     * Store/update application
     */
    public function store(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $request->validate([
            'first_name' => 'required|string|max:100',
            'surname' => 'required|string|max:100',
            'date_of_birth' => 'required|date',
            'nationality' => 'required|string',
            'postal_address' => 'required|string',
            'present_institution' => 'required|string',
            'registration_number' => 'required|string',
            'year_of_study' => 'required|string',
            'new_faculty' => 'required',
            'new_department' => 'required',
            'new_program' => 'required',
            'reason_for_transfer' => 'required|string|min:20',
            'transfer_type' => 'required|in:within_nigeria,abroad',
            'admission_type' => 'required|in:UTME,DE',
            'jamb_score' => 'required_if:admission_type,UTME|nullable|integer|min:0|max:400',
            'jamb_result_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $currentSession = $this->currentAcademicSession();
        $invoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'INTER-UNIVERSITY TRANSFER FEE')
            ->where('session', $currentSession)
            ->where('status', 'Paid')
            ->first();

        if (!$invoice) {
            return redirect()->back()->with('error', 'Payment not found.');
        }

        $applicationNo = 'UM/IUT/' . date('Y') . '/' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

        $existing = DB::table('inter_university_transfer')
            ->where('user_id', session('id'))
            ->where('session', $currentSession)
            ->first();

        // Handle JAMB result file upload
        $jambResultFile = $existing->jamb_result_file ?? null;
        if ($request->hasFile('jamb_result_file')) {
            $file = $request->file('jamb_result_file');
            $filename = 'jamb_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/transfer_documents'), $filename);
            $jambResultFile = $filename;
        }

        $applicationData = [
            'user_id' => session('id'),
            'application_no' => $applicationNo,
            'first_name' => strtoupper($request->first_name),
            'middle_name' => strtoupper($request->middle_name ?? ''),
            'surname' => strtoupper($request->surname),
            'admission_type' => $request->admission_type,
            'jamb_score' => $request->admission_type === 'UTME' ? $request->jamb_score : null,
            'jamb_result_file' => $jambResultFile,
            'date_of_birth' => $request->date_of_birth,
            'nationality' => strtoupper($request->nationality),
            'postal_address' => strtoupper($request->postal_address),
            'phone' => $request->phone,
            'email' => session('username'),
            'present_institution' => strtoupper($request->present_institution),
            'registration_number' => strtoupper($request->registration_number),
            'year_of_study' => $request->year_of_study,
            'transfer_type' => $request->transfer_type,
            'new_faculty' => $request->new_faculty,
            'new_department' => $request->new_department,
            'new_program' => $request->new_program,
            'reason_for_transfer' => $request->reason_for_transfer,
            'qualifications_wasc' => $request->qualifications_wasc,
            'qualifications_tc2' => $request->qualifications_tc2,
            'qualifications_gce' => $request->qualifications_gce,
            'qualifications_ijmb' => $request->qualifications_ijmb,
            'qualifications_nce' => $request->qualifications_nce,
            'qualifications_others' => $request->qualifications_others,
            'rrr' => $invoice->rrr,
            'payment_status' => 'Paid',
            'amount' => $invoice->amount,
            'payment_date' => date('Y-m-d'),
            'status' => 'Awaiting Documents',
            'session' => $currentSession,
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('inter_university_transfer')->where('id', $existing->id)->update($applicationData);
        } else {
            $applicationData['created_at'] = now();
            DB::table('inter_university_transfer')->insert($applicationData);
        }

        return redirect('/inter-university-transfer')->with('success', 'Application saved! Please upload your documents.');
    }

    /**
     * Upload documents
     */
    public function uploadDocuments(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $application = DB::table('inter_university_transfer')
            ->where('user_id', session('id'))
            ->where('session', $this->currentAcademicSession())
            ->first();

        if (!$application) {
            return redirect('/inter-university-transfer')->with('error', 'Application not found.');
        }

        $updateData = ['updated_at' => now()];

        if ($request->hasFile('certificates_upload')) {
            $request->validate(['certificates_upload' => 'file|mimes:pdf,jpg,jpeg,png|max:5120']);
            $file = $request->file('certificates_upload');
            $filename = 'certificates_' . session('id') . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/inter_transfer'), $filename);
            $updateData['certificates_upload'] = 'uploads/inter_transfer/' . $filename;
        }

        if ($request->hasFile('present_institution_approval')) {
            $request->validate(['present_institution_approval' => 'file|mimes:pdf,jpg,jpeg,png|max:5120']);
            $file = $request->file('present_institution_approval');
            $filename = 'approval_' . session('id') . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/inter_transfer'), $filename);
            $updateData['present_institution_approval'] = 'uploads/inter_transfer/' . $filename;
        }

        if ($request->hasFile('transcript_upload')) {
            $request->validate(['transcript_upload' => 'file|mimes:pdf,jpg,jpeg,png|max:5120']);
            $file = $request->file('transcript_upload');
            $filename = 'transcript_' . session('id') . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/inter_transfer'), $filename);
            $updateData['transcript_upload'] = 'uploads/inter_transfer/' . $filename;
        }

        DB::table('inter_university_transfer')->where('id', $application->id)->update($updateData);

        // Reconcile the workflow from the complete record. This handles both
        // new submissions and legacy records whose approval fields already
        // contain decisions but whose status was left behind.
        $updated = DB::table('inter_university_transfer')->where('id', $application->id)->first();
        $this->synchronizeWorkflowStatus($updated);

        return redirect('/inter-university-transfer')->with('success', 'Documents uploaded successfully!');
    }

    /**
     * Upload JAMB result for existing applicants
     */
    public function uploadJambResult(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Transfer') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $request->validate([
            'jamb_result_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'jamb_score' => 'nullable|integer|min:0|max:400',
        ]);

        $application = DB::table('inter_university_transfer')
            ->where('user_id', session('id'))
            ->where('session', $this->currentAcademicSession())
            ->first();

        if (!$application) {
            return redirect()->back()->with('error', 'Application not found.');
        }

        $updateData = ['updated_at' => now()];

        // Handle file upload
        if ($request->hasFile('jamb_result_file')) {
            $file = $request->file('jamb_result_file');
            $filename = 'jamb_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/transfer_documents'), $filename);
            $updateData['jamb_result_file'] = $filename;
        }

        // Save JAMB score if provided (for UTME applicants)
        if ($request->filled('jamb_score') && $application->admission_type == 'UTME') {
            $updateData['jamb_score'] = $request->jamb_score;
        }

        if (count($updateData) <= 1) {
            return redirect()->back()->with('error', 'Please provide JAMB result file or score.');
        }

        DB::table('inter_university_transfer')->where('id', $application->id)->update($updateData);

        return redirect('/inter-university-transfer')->with('success', 'JAMB information updated successfully!');
    }

    // ==========================================
    // AJAX helpers (same as departmental)
    // ==========================================

    public function getDepartments(Request $request)
    {
        $departments = DB::table('department')
            ->where('faculty', $request->faculty)
            ->where('status', '1')
            ->orderBy('title', 'ASC')
            ->get();
        return response()->json($departments);
    }

    public function getPrograms(Request $request)
    {
        $programs = DB::table('program')
            ->where('department', $request->department)
            ->where('status', '1')
            ->orderBy('title', 'ASC')
            ->get();
        if ($request->boolean('include_levels')) {
            foreach ($programs as $program) {
                $program->levels = $this->transferLevelOptions($program->code);
            }
        }
        return response()->json($programs);
    }

    // ==========================================
    // ADMIN / STAFF APPROVAL
    // ==========================================

    /**
     * Get approver name from staff table or Admin
     */
    private function getApproverName()
    {
        if (session('accType') == 'Admin') {
            return 'Admin (' . session('username') . ')';
        }
        $staff = DB::table('staff')->where('username', session('username'))->first();
        if ($staff && isset($staff->name)) {
            return $staff->name;
        }
        $user = DB::table('users')->where('username', session('username'))->first();
        return $user ? $user->name : session('username');
    }

    private function canApproveAsHOD($department)
    {
        if (session('accType') == 'Admin') return true;
        if (session('accType') == 'Staff'
            && strtoupper(trim((string) session('appointment'))) == 'HOD'
            && session('department') == $department) return true;
        return false;
    }

    private function canApproveAsDean($faculty)
    {
        if (session('accType') == 'Admin') return true;
        if (session('accType') == 'Staff'
            && strtoupper(trim((string) session('appointment'))) == 'DEAN'
            && session('faculty') == $faculty) return true;
        return false;
    }

    private function canApproveAsProvost()
    {
        if (session('accType') == 'Admin') return true;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'PROVOST') return true;
        return false;
    }

    private function canApproveAsRegistrar()
    {
        if (session('accType') == 'Admin') return true;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'REGISTRAR') return true;
        return false;
    }

    /**
     * Check if a program is MBBS or DBS (no HOD/Dean required)
     */
    private function isMedicalOrDentalProgram($programCode)
    {
        $medicalPrograms = ['MBBS', 'DBS'];
        return in_array($programCode, $medicalPrograms);
    }

    /**
     * Transfer entry levels are intentionally narrow. Regular programmes
     * accept 100/200 level, while MBBS and DBS accept 300/400 level only.
     */
    private function transferLevelOptions($programCode): array
    {
        return $this->isMedicalOrDentalProgram($programCode)
            ? ['300', '400']
            : ['100', '200'];
    }

    private function levelRuleForProgram($programCode): string
    {
        return 'in:' . implode(',', $this->transferLevelOptions($programCode));
    }

    private function canApproveAsVC()
    {
        if (session('accType') == 'Admin') return true;
        if (session('accType') == 'Staff' && PortalPermission::hasRole('VC')) return true;
        return false;
    }

    /**
     * Admin/Staff: View all applications
     */
    public function adminIndex(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        [$query, $isAdmin] = $this->transferQueue();

        // Repair legacy records before the list and its filters are built so
        // counts, badges and available actions all use the same stage.
        $this->synchronizeCurrentWorkflowStatuses();

        $request->validate([
            'search' => 'nullable|string|max:120', 'department' => 'nullable|string|max:80',
            'session' => 'nullable|string|max:60', 'status' => 'nullable|string|max:80',
            'transfer_type' => 'nullable|string|max:40', 'payment_status' => 'nullable|string|max:30',
            'page' => 'nullable|integer|min:1',
        ]);
        $letters = $request->boolean('letters');
        $department = trim((string) $request->input('department'));
        if ($department !== '') {
            $query->where('new_department', $department);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($filter) use ($like) {
                $filter->where('application_no', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('present_institution', 'like', $like)
                    ->orWhere('registration_number', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('surname', 'like', $like)
                    ->orWhereRaw("CONCAT_WS(' ', surname, first_name, middle_name) LIKE ?", [$like]);
            });
        }

        $transferType = trim((string) $request->input('transfer_type', ''));
        if (in_array($transferType, ['abroad', 'from_abroad'], true)) {
            $transferType = 'abroad';
            $query->whereIn('transfer_type', ['abroad', 'from_abroad']);
        } elseif ($transferType === 'within_nigeria') {
            $query->where('transfer_type', $transferType);
        } else {
            $transferType = '';
        }

        $paymentStatus = trim((string) $request->input('payment_status', ''));
        if (in_array($paymentStatus, ['Paid', 'Pending'], true)) {
            $query->where('payment_status', $paymentStatus);
        } else {
            $paymentStatus = '';
        }

        $currentSession = $this->currentAcademicSession();
        $sessionFilterProvided = $request->has('session');
        $selectedSession = $sessionFilterProvided
            ? trim((string) $request->input('session'))
            : $currentSession;

        if ($selectedSession !== '') {
            $query->where('session', $selectedSession);
        }

        $sessions = DB::table('session')->select('title')->orderByDesc('title')->get();

        $stage = trim((string) $request->input('status'));
        if ($letters) {
            $stage = 'Approved';
        }
        // Keep the other queues visible when a reviewer chooses a specific stage.
        $totals = (clone $query)->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');
        if ($stage === 'processing') {
            $query->whereNotIn('status', ['Approved', 'Rejected']);
        } elseif ($stage !== '') {
            $query->where('status', $stage);
        }

        $applications = $query->orderByDesc('id')->paginate(25);
        $departments = DB::table('department')->orderBy('title')->pluck('title', 'code');
        $programTitles = DB::table('program')->whereIn('code', $applications->getCollection()->pluck('new_program')->unique())
            ->pluck('title','code');

        $data = compact('applications','sessions','currentSession','selectedSession','search',
            'transferType','paymentStatus','letters','department','departments','stage','totals','programTitles') + [
            'page' => 'inter university transfer admin',
            'canEdit' => $isAdmin,
        ];
        if ($request->header('X-Course-List') === 'results') {
            return response()->view('Admin.partials.transfer-results', $data)
                ->header('Cache-Control', 'private, no-store');
        }

        return view('main', $data);
    }

    /** The list and batch actions must use the same officer and academic scope. */
    private function transferQueue()
    {
        abort_unless(session()->has('log'), 403);
        $isAdmin = session('accType') == 'Admin';
        $appointment = strtoupper(trim((string) session('appointment')));
        $isHOD = session('accType') == 'Staff' && $appointment == 'HOD';
        $isDean = session('accType') == 'Staff' && $appointment == 'DEAN';
        $isProvost = session('accType') == 'Staff' && $appointment == 'PROVOST';
        $isRegistrar = session('accType') == 'Staff' && $appointment == 'REGISTRAR';
        $isVC = session('accType') == 'Staff' && PortalPermission::hasRole('VC');
        $isCOC = session('accType') == 'Staff' && $appointment == 'COC';

        if (!$isAdmin && !$isHOD && !$isDean && !$isProvost && !$isRegistrar && !$isVC && !$isCOC) {
            abort(403);
        }

        $query = DB::table('inter_university_transfer')
            ->whereNotIn('status', ['Draft', 'Payment Pending', 'Awaiting Documents']);

        if ($isHOD) {
            $query->where('new_department', session('department'));
        } elseif ($isDean) {
            $query->where('new_faculty', session('faculty'));
        } elseif ($isProvost) {
            // Provost sees applications where new faculty is a college (college = 1)
            $query->whereExists(function($subQuery) {
                $subQuery->select(DB::raw(1))
                    ->from('faculty')
                    ->whereRaw('faculty.code COLLATE utf8mb4_unicode_ci = inter_university_transfer.new_faculty COLLATE utf8mb4_unicode_ci')
                    ->where('faculty.college', 1);
            });
        }
        return [$query, $isAdmin];
    }

    /**
     * Admin/Staff: View single application
     */
    public function show($id)
    {
        if (!session()->has('log')) {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $isAdmin = session('accType') == 'Admin';
        $appointment = strtoupper(trim((string) session('appointment')));
        $isHOD = session('accType') == 'Staff' && $appointment == 'HOD';
        $isDean = session('accType') == 'Staff' && $appointment == 'DEAN';
        $isProvost = session('accType') == 'Staff' && $appointment == 'PROVOST';
        $isRegistrar = session('accType') == 'Staff' && $appointment == 'REGISTRAR';
        $isVC = session('accType') == 'Staff' && PortalPermission::hasRole('VC');
        $isCOC = session('accType') == 'Staff' && $appointment == 'COC';

        if (!$isAdmin && !$isHOD && !$isDean && !$isProvost && !$isRegistrar && !$isVC && !$isCOC) {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return redirect()->back()->with('error', 'Application not found');
        }

        $application->status = $this->synchronizeWorkflowStatus($application);
        $historicalActionBlocked = $this->isHistoricalUnfinishedTransfer($application);

        $newFacultyTitle = DB::table('faculty')->where('code', $application->new_faculty)->value('title');
        $newDepartmentTitle = DB::table('department')->where('code', $application->new_department)->value('title');
        $newProgramTitle = DB::table('program')->where('code', $application->new_program)->value('title');

        $canApproveHOD = !$historicalActionBlocked && $this->canApproveAsHOD($application->new_department);
        $canApproveDean = !$historicalActionBlocked && $this->canApproveAsDean($application->new_faculty);
        $canApproveProvost = !$historicalActionBlocked && $this->canApproveAsProvost();
        $canApproveRegistrar = !$historicalActionBlocked && $this->canApproveAsRegistrar();
        $canApproveVC = !$historicalActionBlocked && $this->canApproveAsVC();

        $data = [
            'page' => 'inter university transfer details',
            'application' => $application,
            'newFacultyTitle' => $newFacultyTitle,
            'newDepartmentTitle' => $newDepartmentTitle,
            'newProgramTitle' => $newProgramTitle,
            'userRole' => $isAdmin ? 'Admin' : ($isCOC ? 'COC' : ($isHOD ? 'HOD' : ($isDean ? 'Dean' : ($isProvost ? 'Provost' : ($isRegistrar ? 'Registrar' : 'VC'))))),
            'canApproveHOD' => $canApproveHOD,
            'canApproveDean' => $canApproveDean,
            'canApproveProvost' => $canApproveProvost,
            'canApproveRegistrar' => $canApproveRegistrar,
            'canApproveVC' => $canApproveVC,
            'historicalActionBlocked' => $historicalActionBlocked,
            'destinationCollege' => $this->facultyCollegeValue($application->new_faculty) === 1,
            'canEdit' => $isAdmin && !$historicalActionBlocked,
            'specialProgram' => $this->isMedicalOrDentalProgram($application->new_program),
            'transferLevelOptions' => $this->transferLevelOptions($application->new_program),
            'historicalActionMessage' => $historicalActionBlocked ? $this->historicalTransferActionMessage() : null,
        ];

        return view('main', $data);
    }

    /**
     * UNIMAID HOD Action
     */
    public function hodAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return response()->json(['error' => $this->historicalTransferActionMessage()], 409);
        }

        if (!$this->canApproveAsHOD($application->new_department)) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting UNIMAID HOD', 'unimaid_hod_recommendation', 'UNIMAID HOD')) {
            return $stageError;
        }

        $levelRule = 'in:' . implode(',', $this->transferLevelOptions($application->new_program));
        $request->validate([
            'decision' => 'required|in:Yes,No',
            'remarks' => 'required_if:decision,No|nullable|string|max:2000',
            'recommended_level' => 'required_if:decision,Yes|' . $levelRule,
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'unimaid_hod_recommendation' => $request->decision,
            'unimaid_hod_remarks' => $request->remarks,
            'unimaid_hod_name' => $approverName,
            'unimaid_hod_date' => date('Y-m-d'),
            'updated_at' => now(),
        ];

        if ($request->decision == 'Yes') {
            $updateData['new_hod_recommended_level'] = $request->recommended_level;
            $updateData['status'] = 'Awaiting UNIMAID Dean';
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('inter_university_transfer')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('inter_university_transfer')->where('id', $id)->first());

        return response()->json(['success' => true, 'message' => 'Your recommendation has been recorded.']);
    }

    /**
     * UNIMAID Dean Action
     */
    public function deanAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return response()->json(['error' => $this->historicalTransferActionMessage()], 409);
        }

        if (!$this->canApproveAsDean($application->new_faculty)) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting UNIMAID Dean', 'unimaid_dean_recommendation', 'UNIMAID Dean')) {
            return $stageError;
        }

        $request->validate([
            'decision' => 'required|in:Yes,No',
            'remarks' => 'required_if:decision,No|nullable|string|max:2000',
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'unimaid_dean_recommendation' => $request->decision,
            'unimaid_dean_remarks' => $request->remarks,
            'unimaid_dean_name' => $approverName,
            'unimaid_dean_date' => date('Y-m-d'),
            'updated_at' => now(),
        ];

        if ($request->decision == 'Yes') {
            // Check if new faculty has college = 1, then route to Provost
            $newFaculty = DB::table('faculty')->where('code', $application->new_faculty)->first();
            if ($newFaculty && $newFaculty->college == 1) {
                $updateData['status'] = 'Awaiting Provost';
            } else {
                $updateData['status'] = 'Awaiting Registrar';
            }
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('inter_university_transfer')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('inter_university_transfer')->where('id', $id)->first());

        return response()->json(['success' => true, 'message' => 'Your recommendation has been recorded.']);
    }

    /**
     * Provost Action (for colleges and MBBS/DBS)
     */
    public function provostAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return response()->json(['error' => $this->historicalTransferActionMessage()], 409);
        }

        if (!$this->canApproveAsProvost()) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting Provost', 'provost_recommendation', 'Provost')) {
            return $stageError;
        }

        $rules = [
            'decision' => 'required|in:Yes,No',
            'remarks' => 'required_if:decision,No|nullable|string|max:2000',
        ];
        if ($this->isMedicalOrDentalProgram($application->new_program)) {
            $rules['recommended_level'] = 'required_if:decision,Yes|' . $this->levelRuleForProgram($application->new_program);
        }
        $request->validate($rules);

        $approverName = $this->getApproverName();

        $updateData = [
            'provost_recommendation' => $request->decision,
            'provost_remarks' => $request->remarks,
            'provost_name' => $approverName,
            'provost_date' => date('Y-m-d'),
            'updated_at' => now(),
        ];

        if ($request->decision == 'Yes') {
            // Auto-fill MBBS/DBS HOD/Dean fields that Provost is handling
            if ($this->isMedicalOrDentalProgram($application->new_program)) {
                $updateData['new_hod_recommended_level'] = $request->recommended_level;
                $updateData['unimaid_hod_recommendation'] = 'Yes';
                $updateData['unimaid_hod_name'] = $approverName . ' (Provost)';
                $updateData['unimaid_hod_date'] = date('Y-m-d');
                $updateData['unimaid_dean_recommendation'] = 'Yes';
                $updateData['unimaid_dean_name'] = $approverName . ' (Provost)';
                $updateData['unimaid_dean_date'] = date('Y-m-d');
            }
            $updateData['status'] = 'Awaiting Registrar';
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('inter_university_transfer')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('inter_university_transfer')->where('id', $id)->first());

        return response()->json(['success' => true, 'message' => 'Your recommendation has been recorded.']);
    }

    /**
     * Registrar Action
     */
    public function registrarAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (!$this->canApproveAsRegistrar()) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return response()->json(['error' => $this->historicalTransferActionMessage()], 409);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting Registrar', 'registrar_decision', 'Registrar')) {
            return $stageError;
        }

        $levelRule = 'in:' . implode(',', $this->transferLevelOptions($application->new_program));
        $request->validate([
            'decision' => 'required|in:Approved,Rejected',
            'remarks' => 'required_if:decision,Rejected|nullable|string|max:2000',
            'recommended_level' => 'required_if:decision,Approved|' . $levelRule,
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'registrar_decision' => $request->decision,
            'registrar_remarks' => $request->remarks,
            'registrar_name' => $approverName,
            'registrar_date' => date('Y-m-d'),
            'status' => $request->decision == 'Approved' ? 'Awaiting VC' : 'Rejected',
            'updated_at' => now(),
        ];

        if ($request->decision == 'Approved') {
            $updateData['new_hod_recommended_level'] = $request->recommended_level;
        }

        DB::table('inter_university_transfer')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('inter_university_transfer')->where('id', $id)->first());

        return response()->json(['success' => true, 'message' => 'Forwarded to VC for final approval.']);
    }

    /**
     * VC Action (Final Approval)
     */
    public function vcAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (!$this->canApproveAsVC()) {
            return response()->json(['error' => 'You are not authorized as VC'], 403);
        }

        $request->validate([
            'decision' => 'required|in:Approved,Rejected',
            'remarks' => 'required_if:decision,Rejected|nullable|string|max:2000',
        ]);

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return response()->json(['error' => $this->historicalTransferActionMessage()], 409);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting VC', 'vc_decision', 'VC')) {
            return $stageError;
        }

        if ($request->decision == 'Approved' && empty($application->new_hod_recommended_level)) {
            return response()->json(['error' => 'An approved entry level is required before this transfer can be finalised. Please have the Registrar assign the level first.'], 422);
        }

        $approverName = $this->getApproverName();

        $updateData = [
            'vc_decision' => $request->decision,
            'vc_remarks' => $request->remarks,
            'vc_name' => $approverName,
            'vc_date' => date('Y-m-d'),
            'status' => $request->decision,
            'updated_at' => now(),
        ];

        DB::table('inter_university_transfer')->where('id', $id)->update($updateData);

        if ($request->decision == 'Approved') {
            $newFaculty = DB::table('faculty')->where('code', $application->new_faculty)->first();
            $newDepartment = DB::table('department')->where('code', $application->new_department)->first();
            $f = $newFaculty ? $newFaculty->no : '00';
            $d = $newDepartment ? $newDepartment->no : '00';
            $newIdFormat = '/' . str_pad($f, 2, '0', STR_PAD_LEFT) . '/' . str_pad($d, 2, '0', STR_PAD_LEFT) . '/';
            $fullname = strtoupper(trim($application->surname . ' ' . $application->first_name . ' ' . $application->middle_name));

            $newUserId = DB::table('users')->insertGetId([
                'username' => $application->application_no,
                'password' => \Hash::make(SystemSettingsController::get('default_student_password', 'umstad@2026')),
                'accType' => 'Student',
                'gender' => 'MALE',
                'name' => $fullname,
                'status' => '0',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::table('students')->insert([
                'user_id' => $newUserId,
                'last_name' => $application->surname,
                'first_name' => $application->first_name,
                'other_name' => $application->middle_name,
                'fullname' => $fullname,
                'program' => $application->new_program,
                'department' => $application->new_department,
                'faculty' => $application->new_faculty,
                'id_format' => $newIdFormat,
                'session_of_entry' => $application->session,
                'level_of_entry' => $application->new_hod_recommended_level,
                'level' => $application->new_hod_recommended_level,
                'mode_of_entry' => 'TRANSFER',
                'transfer_from' => $application->present_institution,
                'country' => $application->nationality,
                'contact_phone' => $application->phone,
                'contact_email' => $application->email,
                'status' => '1',
                'school_fee' => '1',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            \Log::info('Inter-University Transfer VC Approved - Student Record Created', [
                'application_id' => $id,
                'application_no' => $application->application_no,
                'new_user_id' => $newUserId,
                'approved_by' => session('username'),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'VC decision recorded successfully.']);
    }

    /**
     * Admin: Bulk edit application
     */
    public function bulkEdit($id)
    {
        if (!session()->has('log') || session('accType') != 'Admin') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return redirect()->back()->with('error', 'Application not found');
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return redirect()->route('inter-transfer.show', $id)
                ->with('error', $this->historicalTransferActionMessage());
        }

        // Get all faculties, departments, and programs for dropdowns
        $faculties = DB::table('faculty')->orderBy('title')->get();
        $departments = DB::table('department')
            ->where('faculty', $application->new_faculty)->orderBy('title')->get();
        $programs = DB::table('program')
            ->where('department', $application->new_department)->orderBy('title')->get();

        // Get current titles
        $newFacultyTitle = DB::table('faculty')->where('code', $application->new_faculty)->value('title');
        $newDepartmentTitle = DB::table('department')->where('code', $application->new_department)->value('title');
        $newProgramTitle = DB::table('program')->where('code', $application->new_program)->value('title');

        $data = [
            'page' => 'inter university transfer bulk-edit',
            'application' => $application,
            'faculties' => $faculties,
            'departments' => $departments,
            'programs' => $programs,
            'newFacultyTitle' => $newFacultyTitle,
            'newDepartmentTitle' => $newDepartmentTitle,
            'newProgramTitle' => $newProgramTitle,
            'transferLevelOptions' => $this->transferLevelOptions($application->new_program),
            'programLevels' => $programs->mapWithKeys(function ($program) {
                return [$program->code => $this->transferLevelOptions($program->code)];
            }),
        ];

        return view('main', $data);
    }

    /**
     * Admin: Bulk update application
     */
    public function bulkUpdate(Request $request, $id)
    {
        if (!session()->has('log') || session('accType') != 'Admin') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedTransfer($application)) {
            return response()->json(['error' => $this->historicalTransferActionMessage()], 409);
        }

        $request->validate([
            'surname' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'new_faculty' => 'required|string',
            'new_department' => 'required|string',
            'new_program' => 'required|string',
            'status' => 'required|string',
            'admission_type' => 'nullable|string',
            'jamb_score' => 'nullable|integer|min:0|max:400',
            'reason_for_transfer' => 'required|string',
            'present_institution' => 'required|string',
            'registration_number' => 'required|string',
            'year_of_study' => 'required|string',
            'transfer_type' => 'required|string|in:within_nigeria,abroad,from_abroad',
            'new_hod_recommended_level' => 'nullable|string',
        ]);

        if ($request->filled('new_hod_recommended_level') && !in_array((string) $request->new_hod_recommended_level, $this->transferLevelOptions($request->new_program), true)) {
            return response()->json(['error' => 'The selected level is not valid for this programme.'], 422);
        }

        $updateData = [
            'surname' => $request->surname,
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'new_faculty' => $request->new_faculty,
            'new_department' => $request->new_department,
            'new_program' => $request->new_program,
            'status' => $request->status,
            'admission_type' => $request->admission_type,
            'jamb_score' => $request->jamb_score,
            'reason_for_transfer' => $request->reason_for_transfer,
            'present_institution' => $request->present_institution,
            'registration_number' => $request->registration_number,
            'year_of_study' => $request->year_of_study,
            'transfer_type' => $request->transfer_type,
            'updated_at' => now(),
        ];

        // Update officer actions if provided
        if ($request->has('unimaid_hod_recommendation')) {
            $updateData['unimaid_hod_recommendation'] = $request->unimaid_hod_recommendation ?: 'Pending';
            $updateData['new_hod_recommended_level'] = $request->new_hod_recommended_level ?: null;
            $updateData['unimaid_hod_remarks'] = $request->unimaid_hod_remarks;
            $updateData['unimaid_hod_name'] = $request->unimaid_hod_name ?: 'Admin Override';
            $updateData['unimaid_hod_date'] = $request->unimaid_hod_date ?: date('Y-m-d');
        }

        if ($request->has('unimaid_dean_recommendation')) {
            $updateData['unimaid_dean_recommendation'] = $request->unimaid_dean_recommendation ?: 'Pending';
            $updateData['unimaid_dean_remarks'] = $request->unimaid_dean_remarks;
            $updateData['unimaid_dean_name'] = $request->unimaid_dean_name ?: 'Admin Override';
            $updateData['unimaid_dean_date'] = $request->unimaid_dean_date ?: date('Y-m-d');
        }

        if ($request->has('provost_recommendation')) {
            $updateData['provost_recommendation'] = $request->provost_recommendation ?: 'Pending';
            $updateData['provost_remarks'] = $request->provost_remarks;
            $updateData['provost_name'] = $request->provost_name ?: 'Admin Override';
            $updateData['provost_date'] = $request->provost_date ?: date('Y-m-d');
        }

        if ($request->has('registrar_decision')) {
            $updateData['registrar_decision'] = $request->registrar_decision ?: 'Pending';
            $updateData['registrar_remarks'] = $request->registrar_remarks;
            $updateData['registrar_name'] = $request->registrar_name ?: 'Admin Override';
            $updateData['registrar_date'] = $request->registrar_date ?: date('Y-m-d');
        }

        if ($request->has('vc_decision')) {
            $updateData['vc_decision'] = $request->vc_decision ?: 'Pending';
            $updateData['vc_remarks'] = $request->vc_remarks;
            $updateData['vc_name'] = $request->vc_name ?: 'Admin Override';
            $updateData['vc_date'] = $request->vc_date ?: date('Y-m-d');
        }

        DB::table('inter_university_transfer')->where('id', $id)->update($updateData);

        // Log the admin action
        \Log::info('Inter-University Transfer Bulk Updated by Admin', [
            'application_id' => $id,
            'application_no' => $application->application_no,
            'admin_id' => session('id'),
            'updated_fields' => array_keys($updateData),
            'updated_date' => date('Y-m-d H:i:s')
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application has been successfully updated.'
        ]);
    }

    /**
     * Admin: Generate admission letter PDF for approved IUT application
     */
    public function generateAdmissionLetter($id)
    {
        if (!session()->has('log')) {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $isAdmin = session('accType') == 'Admin';
        $isStaff = session('accType') == 'Staff';
        if (!$isAdmin && !$isStaff) {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $application = DB::table('inter_university_transfer')->where('id', $id)->first();
        if (!$application) {
            return redirect()->back()->with('error', 'Application not found');
        }

        if ($application->status != 'Approved') {
            return redirect()->back()->with('error', 'Admission letter is only available for approved applications.');
        }

        $dompdf = $this->renderTransferLetter($application);
        $filename = $application->application_no . '_ADMISSION_LETTER_' . date('Y-m-d') . '.pdf';
        $filename = str_replace(['/', ' '], '_', $filename);

        return $dompdf->stream($filename, ['Attachment' => false]);
    }

    /** Generate from the same approved record and template as the single PDF. */
    private function renderTransferLetter($application)
    {
        $options = new Options();
        $options->set('defaultFont', 'Times');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', false);
        $options->set('chroot', public_path());
        $options->set('tempDir', sys_get_temp_dir());

        $dompdf = new Dompdf($options);

        $dompdf->loadHtml(view('admission-letter-iut-pdf', compact('application'))->render());
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf;
    }

    public function downloadSelection(Request $request)
    {
        [$query] = $this->transferQueue();
        $params = $request->validate([
            'ids' => 'required|array|min:1|max:25',
            'ids.*' => 'integer|distinct|min:1',
            'format' => 'required|in:zip,csv',
        ]);
        $rows = $query->where('status', 'Approved')->whereIn('id', $params['ids'])
            ->orderBy('application_no')->get();
        abort_if($rows->count() !== count($params['ids']), 409, 'Refresh the approved list and select your records again.');

        if ($params['format'] === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $csv = fopen('php://output', 'w');
                fputcsv($csv, ['Application', 'Session', 'Applicant', 'Institution', 'Registration', 'Department', 'Programme', 'Status']);
                foreach ($rows as $row) {
                    $fields = [$row->application_no, $row->session, trim($row->surname.' '.$row->first_name.' '.$row->middle_name),
                        $row->present_institution, $row->registration_number, $row->new_department, $row->new_program, $row->status];
                    fputcsv($csv, array_map(static function ($value) {
                        return preg_match('/^[\s]*[=+@-]/', (string) $value) ? "'".$value : $value;
                    }, $fields));
                }
                fclose($csv);
            }, 'Approved-transfers.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control'=>'private, no-store']);
        }

        $path = tempnam(storage_path('app'), 'transfer-');
        abort_if($path === false, 500, 'Could not prepare the archive.');
        try {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Cannot open the letter archive.');
            }
            try {
                foreach ($rows as $row) {
                    $name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $row->application_no);
                    if (!$zip->addFromString($name.'_'.$row->id.'.pdf', $this->renderTransferLetter($row)->output())) {
                        throw new \RuntimeException('Cannot add the selected letter.');
                    }
                }
            } finally {
                $closed = $zip->close();
            }
            if (!$closed) {
                throw new \RuntimeException('Cannot finish the archive.');
            }
            return response()->download($path, 'Transfer-letters.zip', ['Cache-Control'=>'private, no-store'])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $error) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $error;
        }
    }
}
