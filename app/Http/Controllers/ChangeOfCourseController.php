<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\RemitaPaymentService;
use App\Support\PortalPermission;
use Dompdf\Dompdf;
use Dompdf\Options;

class ChangeOfCourseController extends Controller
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
     * Return the academic session that is currently configured for the portal.
     *
     * The value stored in the login session is only a snapshot from sign-in;
     * administrators can change the active session while a user remains
     * logged in. Payment and application queries must therefore resolve the
     * current value at the time of the request.
     */
    private function currentAcademicSession(): string
    {
        $current = trim((string) SystemSettingsController::getSystemSession());

        return $current !== ''
            ? $current
            : trim((string) session('system_session'));
    }

    /**
     * Approved applications remain historical records. Any other application
     * from an earlier session must be started again with a new-session fee.
     */
    private function isApprovedApplicationStatus($status): bool
    {
        return in_array(strtolower(trim((string) $status)), ['approved', 'completed'], true);
    }

    private function isHistoricalUnfinishedApplication($application): bool
    {
        return $application
            && trim((string) $application->session) !== $this->currentAcademicSession()
            && !$this->isApprovedApplicationStatus($application->status);
    }

    private function historicalApplicationActionMessage(): string
    {
        return 'This application belongs to a previous academic session and was not approved. No further action is available; a new current-session application and payment are required.';
    }

    private function previousUnapprovedApplication(string $username, string $currentSession)
    {
        return DB::table('change_of_course')
            ->where('username', $username)
            ->whereNotNull('session')
            ->where('session', '<>', $currentSession)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', ['Approved', 'Completed']);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Keep the workflow status column in sync with the individual approval
     * decisions. Older records (and administrative edits) can contain the
     * correct approval fields while retaining the status from an earlier
     * stage. The student timeline reads the fields and the header/admin lists
     * read status, so both must be derived from the same workflow state.
     */
    private function synchronizeWorkflowStatus($application, bool $persist = true): string
    {
        if (!$application) {
            return '';
        }

        $currentStatus = trim((string) ($application->status ?? ''));
        $paymentStatus = strtolower(trim((string) ($application->payment_status ?? '')));

        if ($paymentStatus !== '' && $paymentStatus !== 'paid') {
            $nextStatus = 'Payment Pending';
        } else {
            $isApproved = static function ($value, array $approvedValues = ['Yes']): bool {
                return in_array(strtolower(trim((string) $value)), array_map('strtolower', $approvedValues), true);
            };
            $isRejected = static function ($value, array $rejectedValues = ['No', 'Rejected']): bool {
                return in_array(strtolower(trim((string) $value)), array_map('strtolower', $rejectedValues), true);
            };

            if ($currentStatus === 'Rejected'
                || $isRejected($application->new_hod_willing ?? null)
                || $isRejected($application->new_dean_recommendation ?? null)
                || $isRejected($application->current_hod_willing ?? null)
                || $isRejected($application->current_dean_recommendation ?? null)
                || $isRejected($application->provost_recommendation ?? null)
                || $isRejected($application->registrar_decision ?? null)
                || $isRejected($application->vc_decision ?? null)) {
                $nextStatus = 'Rejected';
            } elseif (!$this->isCurrentWorkflowSession($application)
                && ($currentStatus === 'Approved' || $currentStatus === 'Completed')) {
                // Preserve genuinely historical completed records from older
                // data models that did not store every final decision field.
                $nextStatus = $currentStatus;
            } else {
                $newProgramIsSpecial = $this->isMedicalOrDentalProgram($application->new_program ?? null);
                $currentProgramIsSpecial = $this->isMedicalOrDentalProgram($application->current_program ?? null);

                $newFacultyCollege = $this->facultyCollegeValue($application->new_faculty ?? null);
                $currentFacultyCollege = $this->facultyCollegeValue($application->current_faculty ?? null);
                $requiresProvost = $newProgramIsSpecial
                    || $currentProgramIsSpecial
                    || $newFacultyCollege === 1
                    || $currentFacultyCollege === 1;

                // MBBS/DBS transfers start with the Provost. The Provost
                // action fills the new-side HOD/Dean approvals automatically.
                if ($newProgramIsSpecial && !$isApproved($application->provost_recommendation ?? null)) {
                    $nextStatus = 'Awaiting Provost';
                } elseif (!$newProgramIsSpecial && !$isApproved($application->new_hod_willing ?? null)) {
                    $nextStatus = 'Awaiting New HOD';
                } elseif (!$newProgramIsSpecial && !$isApproved($application->new_dean_recommendation ?? null)) {
                    $nextStatus = 'Awaiting New Dean';
                } elseif ($currentProgramIsSpecial && !$isApproved($application->provost_recommendation ?? null)) {
                    // The current MBBS/DBS side is released by the Provost.
                    $nextStatus = 'Awaiting Provost';
                } elseif (!$currentProgramIsSpecial && !$isApproved($application->current_hod_willing ?? null)) {
                    $nextStatus = 'Awaiting Current HOD';
                } elseif (!$currentProgramIsSpecial && !$isApproved($application->current_dean_recommendation ?? null)) {
                    $nextStatus = 'Awaiting Current Dean';
                } elseif ($requiresProvost && !$isApproved($application->provost_recommendation ?? null)) {
                    $nextStatus = 'Awaiting Provost';
                } elseif (!$isApproved($application->registrar_decision ?? null, ['Approved', 'Yes'])) {
                    $nextStatus = 'Awaiting Registrar';
                } elseif (!$isApproved($application->vc_decision ?? null, ['Approved', 'Yes'])) {
                    $nextStatus = 'Awaiting VC';
                } else {
                    $nextStatus = 'Approved';
                }
            }
        }

        if ($persist && !empty($application->id) && $nextStatus !== $currentStatus) {
            DB::table('change_of_course')->where('id', $application->id)->update([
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

    /**
     * Every approval endpoint uses this guard. UI visibility is not security:
     * a direct POST must also be rejected when the application is not waiting
     * for that officer or the officer has already decided.
     */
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

        DB::table('change_of_course')
            ->where('session', $currentSession)
            ->orderBy('id')
            ->chunkById(100, function ($applications) {
                foreach ($applications as $application) {
                    $this->synchronizeWorkflowStatus($application);
                }
            });
    }

    /**
     * Administrative Change of Course access is permission based. The old
     * implementation additionally required a hard-coded appointment, so a
     * staff member with the page permission could not open records or edit.
     * Approval authority is still checked separately by the workflow helpers.
     */
    private function canUseAdminPage(string $action = 'view'): bool
    {
        if (!session()->has('log')) {
            return false;
        }

        if (session('accType') === 'Admin') {
            return true;
        }

        if (session('accType') !== 'Staff') {
            return false;
        }

        return PortalPermission::hasPageAccess('/change-of-course/admin')
            && PortalPermission::allows('/change-of-course/admin', $action);
    }

    private function rejectAdminPageAccess(bool $json = false, string $message = 'You do not have permission to use this Change of Course action.')
    {
        if ($json) {
            return response()->json(['error' => $message], 403);
        }

        return redirect('/')->with('error', $message);
    }

    /**
     * Student: View change of course application form
     * Payment MUST be completed first before accessing the form
     */
    public function index()
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        // Get student data
        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->first();

        if (!$student) {
            return redirect('/')->with('error', 'Student record not found');
        }

        $currentSession = $this->currentAcademicSession();

        // Only applications for the current session can be continued.
        $applications = DB::table('change_of_course')
            ->where('username', session('id_number'))
            ->where('session', $currentSession)
            ->orderBy('id', 'desc')
            ->get();

        // Repair any legacy record whose stage fields and status column have
        // drifted apart before rendering the student-facing badge.
        foreach ($applications as $application) {
            $application->status = $this->synchronizeWorkflowStatus($application);
        }

        $previousUnapproved = $this->previousUnapprovedApplication(
            (string) session('id_number'),
            $currentSession
        );

        // Get RRRs already used by applications
        $usedRrrs = $applications->whereNotNull('rrr')->pluck('rrr')->toArray();

        // Check for unused paid invoice (paid but not linked to any application)
        $unusedPaidInvoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $currentSession)
            ->where('status', 'Paid')
            ->when(!empty($usedRrrs), function ($q) use ($usedRrrs) {
                return $q->whereNotIn('rrr', $usedRrrs);
            })
            ->first();

        $hasUnusedPayment = $unusedPaidInvoice ? true : false;

        // If no applications and no unused payment, show payment page
        if ($applications->isEmpty() && !$hasUnusedPayment) {
            // Check for existing pending invoice with RRR
            $existingInvoice = DB::table('invoices')
                ->where('username', session('id'))
                ->where('description', 'CHANGE OF COURSE FEE')
                ->where('session', $currentSession)
                ->whereIn('status', ['Pending', 'Processing'])
                ->whereNotNull('rrr')
                ->first();

            $data = [
                'page' => 'change of course payment',
                'student' => $student,
                'voluntaryFee' => (float) SystemSettingsController::get('change_of_course_fee_voluntary', 100000),
                'obligatoryFee' => (float) SystemSettingsController::get('change_of_course_fee_obligatory', 50000),
                'existingRrr' => $existingInvoice ? $existingInvoice->rrr : null,
                'existingInvoiceAmount' => $existingInvoice ? (float) $existingInvoice->amount : null,
                'currentSession' => $currentSession,
                'sessionResetRequired' => $previousUnapproved !== null,
                'previousApplicationSession' => $previousUnapproved->session ?? null,
            ];
            return view('main', $data);
        }

        // Get faculties and departments for dropdowns
        $faculties = DB::table('faculty')
            ->where('status', '1')
            ->orderBy('title', 'ASC')
            ->get();

        $data = [
            'page' => 'change of course',
            'student' => $student,
            'applications' => $applications,
            'application' => $applications->first(), // latest for backward compat
            'faculties' => $faculties,
            'hasPaid' => $hasUnusedPayment,
            'currentSession' => $currentSession,
        ];

        return view('main', $data);
    }

    /**
     * Student: Start a new application (after previous was Approved/Rejected)
     */
    public function newApplication()
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->first();

        if (!$student) {
            return redirect('/')->with('error', 'Student record not found');
        }

        $currentSession = $this->currentAcademicSession();
        $previousUnapproved = $this->previousUnapprovedApplication(
            (string) session('id_number'),
            $currentSession
        );

        // Get RRRs already used by existing applications
        $usedRrrs = DB::table('change_of_course')
            ->where('username', session('id_number'))
            ->where('session', $currentSession)
            ->whereNotNull('rrr')
            ->pluck('rrr')
            ->toArray();

        // Check for unused paid invoice
        $unusedPaidInvoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $currentSession)
            ->where('status', 'Paid')
            ->when(!empty($usedRrrs), function ($q) use ($usedRrrs) {
                return $q->whereNotIn('rrr', $usedRrrs);
            })
            ->first();

        // If there's an unused paid invoice, go straight to application form
        if ($unusedPaidInvoice) {
            return redirect()->route('change-of-course.index')
                ->with('success', 'You have an unused payment. Please submit your application.');
        }

        // Check for existing pending invoice with RRR
        $existingInvoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $currentSession)
            ->whereIn('status', ['Pending', 'Processing'])
            ->whereNotNull('rrr')
            ->first();

        $data = [
            'page' => 'change of course payment',
            'student' => $student,
            'voluntaryFee' => (float) SystemSettingsController::get('change_of_course_fee_voluntary', 100000),
            'obligatoryFee' => (float) SystemSettingsController::get('change_of_course_fee_obligatory', 50000),
            'existingRrr' => $existingInvoice ? $existingInvoice->rrr : null,
            'existingInvoiceAmount' => $existingInvoice ? (float) $existingInvoice->amount : null,
            'isNewApplication' => true,
            'currentSession' => $currentSession,
            'sessionResetRequired' => $previousUnapproved !== null,
            'previousApplicationSession' => $previousUnapproved->session ?? null,
        ];
        return view('main', $data);
    }

    /**
     * Get departments by faculty (AJAX)
     */
    public function getDepartments(Request $request)
    {
        $departments = DB::table('department')
            ->where('faculty', $request->faculty)
            ->where('status', '1')
            ->orderBy('title', 'ASC')
            ->get();

        return response()->json($departments);
    }

    /**
     * Get programs by department (AJAX)
     */
    public function getPrograms(Request $request)
    {
        $programs = DB::table('program')
            ->where('department', $request->department)
            ->where('status', '1')
            ->orderBy('title', 'ASC')
            ->get();

        return response()->json($programs);
    }

    /**
     * Upload JAMB result for existing applicants
     */
    public function uploadJambResult(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $request->validate([
            'jamb_result_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'jamb_score' => 'nullable|integer|min:0|max:400',
            'application_id' => 'nullable|integer',
        ]);

        $query = DB::table('change_of_course')
            ->where('username', session('id_number'))
            ->where('session', $this->currentAcademicSession());

        if ($request->application_id) {
            $query->where('id', $request->application_id);
        }

        $application = $query->first();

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

        DB::table('change_of_course')->where('id', $application->id)->update($updateData);

        return redirect()->route('change-of-course.index')->with('success', 'JAMB information updated successfully!');
    }

    /**
     * Student: Submit application (payment must be completed first)
     */
    public function store(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        // Get student data
        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->first();

        if (!$student) {
            return redirect()->back()->with('error', 'Student record not found');
        }

        // Get RRRs already used by existing applications
        $usedRrrs = DB::table('change_of_course')
            ->where('username', session('id_number'))
            ->where('session', $this->currentAcademicSession())
            ->whereNotNull('rrr')
            ->pluck('rrr')
            ->toArray();

        // Find an unused paid invoice
        $invoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $this->currentAcademicSession())
            ->where('status', 'Paid')
            ->when(!empty($usedRrrs), function ($q) use ($usedRrrs) {
                return $q->whereNotIn('rrr', $usedRrrs);
            })
            ->first();

        if (!$invoice) {
            return redirect()->route('change-of-course.index')
                ->with('error', 'Please complete payment before submitting your application');
        }

        $request->validate([
            'new_faculty' => 'required',
            'new_department' => 'required',
            'new_program' => 'required',
            'reason_for_change' => 'required|min:20',
            'admission_type' => 'required|in:UTME,DE',
            'jamb_score' => 'required_if:admission_type,UTME|nullable|integer|min:0|max:400',
            'jamb_result_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        // Validate JAMB number - must be at least 7 digits
        if (empty($student->jamb_no) || strlen(preg_replace('/\D/', '', $student->jamb_no)) < 7) {
            return redirect()->back()->with('error', 'You must have a valid JAMB number before applying for change of course.');
        }

        // Check if same department AND same program (only block if both are the same)
        if ($student->department == $request->new_department && $student->program == $request->new_program) {
            return redirect()->back()->with('error', 'You cannot transfer to the same department and same program. Please select a different program or department.');
        }

        // Handle JAMB result file upload
        $jambResultFile = null;
        if ($request->hasFile('jamb_result_file')) {
            $file = $request->file('jamb_result_file');
            $filename = 'jamb_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/transfer_documents'), $filename);
            $jambResultFile = $filename;
        }

        // Generate unique application number
        $jambNo = $student->jamb_no ?? 'UNKNOWN';
        $appCount = DB::table('change_of_course')
            ->where('username', session('id_number'))
            ->where('session', $this->currentAcademicSession())
            ->count();
        $applicationNo = 'UM/COC/' . $jambNo . ($appCount > 0 ? '/' . ($appCount + 1) : '');

        // Create application
        $applicationId = DB::table('change_of_course')->insertGetId([
            'username' => session('id_number'),
            'user_id' => session('id'),
            'application_no' => $applicationNo,
            'student_name' => $student->fullname,
            'admission_type' => $request->admission_type,
            'jamb_score' => $request->admission_type === 'UTME' ? $request->jamb_score : null,
            'jamb_result_file' => $jambResultFile,
            'current_faculty' => $student->faculty,
            'current_department' => $student->department,
            'current_program' => $student->program,
            'current_level' => $student->level,
            'new_faculty' => $request->new_faculty,
            'new_department' => $request->new_department,
            'new_program' => $request->new_program,
            'reason_for_change' => $request->reason_for_change,
            'transfer_type' => $invoice->amount >= SystemSettingsController::get('change_of_course_fee_voluntary', 100000) ? 'voluntary' : 'obligatory',
            'student_applied_date' => date('Y-m-d'),
            'rrr' => $invoice->rrr ?? null,
            'payment_status' => 'Paid',
            'payment_date' => date('Y-m-d'),
            'amount' => (float) ($invoice->amount ?? 0),
            'status' => $this->isMedicalOrDentalProgram($request->new_program) ? 'Awaiting Provost' : 'Awaiting New HOD',
            'session' => $this->currentAcademicSession(),
            'created_at' => date('Y-m-d'),
            'updated_at' => date('Y-m-d'),
        ]);

        return redirect()->route('change-of-course.index')
            ->with('success', 'Application submitted successfully! Your application is now being processed.');
    }

    /**
     * Student: Payment page
     */
    public function payment($id)
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return redirect('/')->with('error', 'Unauthorized access');
        }

        $application = DB::table('change_of_course')
            ->where('id', $id)
            ->where('username', session('id_number'))
            ->first();

        if (!$application) {
            return redirect()->route('change-of-course.index')
                ->with('error', 'Application not found');
        }

        $currentSession = $this->currentAcademicSession();

        if ((string) $application->session !== $currentSession
            && !$this->isApprovedApplicationStatus($application->status)) {
            return redirect()->route('change-of-course.index')
                ->with('error', 'This application belongs to a previous academic session and was not approved. Please make a new payment for the current session.');
        }

        // Check if already paid
        if ($application->payment_status == 'Paid') {
            return redirect()->route('change-of-course.index')
                ->with('info', 'Payment already completed');
        }

        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->first();

        // Check for existing pending invoice with RRR
        $existingInvoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $currentSession)
            ->whereIn('status', ['Pending', 'Processing'])
            ->whereNotNull('rrr')
            ->first();

        $data = [
            'page' => 'change of course payment',
            'application' => $application,
            'student' => $student,
            'existingRrr' => $existingInvoice ? $existingInvoice->rrr : null,
            'currentSession' => $currentSession,
        ];

        return view('main', $data);
    }

    /**
     * Initialize Remita payment for initial fee (before application)
     */
    public function initializeInitialPayment(Request $request)
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->first();

        if (!$student) {
            return response()->json(['error' => 'Student record not found'], 404);
        }

        // Determine fee based on transfer type
        $transferType = $request->input('transfer_type', 'voluntary');
        $voluntaryFee = (float) SystemSettingsController::get('change_of_course_fee_voluntary', 100000);
        $obligatoryFee = (float) SystemSettingsController::get('change_of_course_fee_obligatory', 50000);
        $requestedAmount = ($transferType == 'obligatory') ? $obligatoryFee : $voluntaryFee;

        // Get RRRs already used by existing applications
        $usedRrrs = DB::table('change_of_course')
            ->where('username', session('id_number'))
            ->where('session', $this->currentAcademicSession())
            ->whereNotNull('rrr')
            ->pluck('rrr')
            ->toArray();

        // Block if there's an unused paid invoice already
        $unusedPaidInvoice = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $this->currentAcademicSession())
            ->where('status', 'Paid')
            ->when(!empty($usedRrrs), function ($q) use ($usedRrrs) {
                return $q->whereNotIn('rrr', $usedRrrs);
            })
            ->first();

        if ($unusedPaidInvoice) {
            return response()->json(['error' => 'You already have an unused paid invoice. Please submit your application first before making another payment.'], 400);
        }

        // Check for existing pending invoices with RRR
        $existingPendingInvoices = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'CHANGE OF COURSE FEE')
            ->where('session', $this->currentAcademicSession())
            ->whereIn('status', ['Pending', 'Processing'])
            ->whereNotNull('rrr')
            ->get();

        foreach ($existingPendingInvoices as $existingInvoice) {
            $existingType = ((float) $existingInvoice->amount >= $voluntaryFee) ? 'voluntary' : 'obligatory';

            if ($existingType === $transferType) {
                // Same type pending - return existing RRR (don't create duplicate)
                return response()->json([
                    'success' => true,
                    'rrr' => $existingInvoice->rrr,
                    'amount' => (float) $existingInvoice->amount,
                    'merchantId' => $this->merchantId,
                    'existing' => true
                ]);
            }
        }

        // If switching type, cancel ALL pending invoices for this description/session
        if ($existingPendingInvoices->isNotEmpty()) {
            DB::table('invoices')
                ->where('username', session('id'))
                ->where('description', 'CHANGE OF COURSE FEE')
                ->where('session', $this->currentAcademicSession())
                ->whereIn('status', ['Pending', 'Processing'])
                ->update(['status' => 'Cancelled', 'rrr_status' => 'CANCELLED', 'updated_at' => now()]);
        }
        if ($transferType == 'obligatory') {
            $amount = (float) SystemSettingsController::get('change_of_course_fee_obligatory', 50000);
        } else {
            $amount = (float) SystemSettingsController::get('change_of_course_fee_voluntary', 100000);
        }
        $orderId = time() . rand(1000, 9999);
        $description = 'CHANGE OF COURSE FEE';

        // Sanitize strings - remove non-ASCII chars (Remita Java backend rejects them)
        $payerName = trim(preg_replace('/[^\x20-\x7E]/', '', $student->fullname)) ?: 'STUDENT';
        $payerEmail = trim(preg_replace('/[^\x20-\x7E]/', '', $student->contact_email ?? 'student@unimaid.edu.ng'));
        $payerPhone = trim(preg_replace('/[^0-9+]/', '', $student->contact_phone ?? '08000000000'));

        try {
            $prepared = RemitaPaymentService::prepare(
                'change_of_course',
                $amount,
                (string) $orderId,
                ['name' => $payerName, 'email' => $payerEmail, 'phone' => $payerPhone],
                $description
            );
            $amount = $prepared['total_amount'];
            $serviceTypeId = $prepared['service_type_id'];
        } catch (\Throwable $exception) {
            \Log::error('Change-of-course payment preparation failed', ['message' => $exception->getMessage()]);
            return response()->json(['error' => 'This payment is not configured correctly. Please contact the accounts office.'], 422);
        }

        $result = RemitaPaymentService::createRecoverableInvoice([
            'username' => session('id'),
            'name' => $student->fullname,
            'phone' => $student->contact_phone,
            'email' => $student->contact_email,
            'description' => $description,
            'amount' => $amount,
            'orderId' => $orderId,
            'serviceTypeId' => $serviceTypeId,
            'faculty' => $student->faculty,
            'department' => $student->department,
            'program' => $student->program,
            'session' => $this->currentAcademicSession(),
            'payment_method' => 'Remita',
            'fees_type' => 'Change of course',
            'amount_type' => 'Student',
        ], $prepared, 'Change-of-course Remita payment');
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
     * Initialize Remita payment (legacy - for applications that already exist)
     */
    public function initializePayment(Request $request, $id)
    {
        if (!session()->has('log') || session('accType') != 'Student') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('change_of_course')
            ->where('id', $id)
            ->where('username', session('id_number'))
            ->first();

        if (!$application || $application->payment_status == 'Paid') {
            return response()->json(['error' => 'Invalid application'], 400);
        }

        $currentSession = $this->currentAcademicSession();
        if ((string) $application->session !== $currentSession
            && !$this->isApprovedApplicationStatus($application->status)) {
            return response()->json([
                'error' => 'This application belongs to a previous academic session. Please start a new application and payment for the current session.',
            ], 409);
        }

        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->first();

        // Prepare Remita payment data
        $amount = $application->amount;
        $orderId = time() . rand(1000, 9999);
        $description = 'CHANGE OF COURSE FEE';

        // Sanitize strings - remove non-ASCII chars (Remita Java backend rejects them)
        $payerName = trim(preg_replace('/[^\x20-\x7E]/', '', $student->fullname)) ?: 'STUDENT';
        $payerEmail = trim(preg_replace('/[^\x20-\x7E]/', '', $student->contact_email ?? 'student@unimaid.edu.ng'));
        $payerPhone = trim(preg_replace('/[^0-9+]/', '', $student->contact_phone ?? '08000000000'));

        try {
            $prepared = RemitaPaymentService::prepare(
                'change_of_course',
                $amount,
                (string) $orderId,
                ['name' => $payerName, 'email' => $payerEmail, 'phone' => $payerPhone],
                $description
            );
            $amount = $prepared['total_amount'];
            $serviceTypeId = $prepared['service_type_id'];
        } catch (\Throwable $exception) {
            \Log::error('Change-of-course payment preparation failed', ['message' => $exception->getMessage()]);
            return response()->json(['error' => 'This payment is not configured correctly. Please contact the accounts office.'], 422);
        }

        $result = RemitaPaymentService::createRecoverableInvoice([
            'username' => session('id'),
            'name' => $student->fullname,
            'phone' => $student->contact_phone,
            'email' => $student->contact_email,
            'description' => $description,
            'amount' => $amount,
            'orderId' => $orderId,
            'serviceTypeId' => $serviceTypeId,
            'faculty' => $student->faculty,
            'department' => $student->department,
            'program' => $student->program,
            'session' => $this->currentAcademicSession(),
            'payment_method' => 'Remita',
            'fees_type' => 'Change of course',
            'amount_type' => 'Student',
        ], $prepared, 'Change-of-course Remita payment');
        if ($result['success']) {
            $rrr = $result['rrr'];
            DB::table('change_of_course')->where('id', $id)->update([
                'rrr' => $rrr,
                'updated_at' => date('Y-m-d'),
            ]);
            return response()->json([
                'success' => true,
                'rrr' => $rrr,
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
     * Verify payment callback
     */
    public function verifyPayment(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/')->with('error', 'Session expired');
        }

        $rrr = $request->rrr;
        
        if (!$rrr) {
            return redirect()->route('change-of-course.index')
                ->with('error', 'Invalid payment reference');
        }

        $currentSession = $this->currentAcademicSession();
        $invoice = DB::table('invoices')
            ->where('rrr', $rrr)
            ->where('username', session('id'))
            ->first();

        if (!$invoice) {
            return redirect()->route('change-of-course.index')
                ->with('error', 'This payment reference does not belong to your Change of Course payment.');
        }

        if (trim((string) $invoice->session) !== $currentSession) {
            return redirect()->route('change-of-course.index')
                ->with('error', 'This payment belongs to a previous academic session. Please create a new payment for the current session.');
        }

        // Verify payment with Remita
        $apiHash = hash('sha512', $rrr . $this->apiKey . $this->merchantId);
        $remitaBaseUrl = \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl();
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $remitaBaseUrl . "/remita/exapp/api/v1/send/api/echannelsvc/$this->merchantId/$rrr/$apiHash/status.reg");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: remitaConsumerKey=' . $this->merchantId . ',remitaConsumerToken=' . $apiHash,
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Follow redirects
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Debug logging
        \Log::info('Remita Verify Response', [
            'rrr' => $rrr,
            'httpCode' => $httpCode,
            'response_status' => is_string($response) ? substr($response, 0, 300) : null,
            'curlError' => $curlError
        ]);

        $result = json_decode($response, true);

        // Check for successful payment (status 00 or 01 means paid)
        if (isset($result['status']) && in_array($result['status'], ['00', '01'])) {
            // Payment successful - update invoice
            DB::table('invoices')
                ->where('id', $invoice->id)
                ->update([
                    'status' => 'Paid',
                    'updated_at' => date('Y-m-d'),
                ]);

            // Check if this is for an existing application or initial payment
            $application = DB::table('change_of_course')
                ->where('rrr', $rrr)
                ->where('username', session('id_number'))
                ->first();

            if ($application) {
                // Update existing application
                DB::table('change_of_course')
                    ->where('rrr', $rrr)
                    ->update([
                        'payment_status' => 'Paid',
                        'payment_date' => date('Y-m-d'),
                        'status' => $this->isMedicalOrDentalProgram($application->new_program) ? 'Awaiting Provost' : 'Awaiting New HOD',
                        'updated_at' => date('Y-m-d'),
                    ]);
            }

            return redirect()->route('change-of-course.index')
                ->with('success', 'Payment successful! You can now proceed to fill the application form.');
        }

        $errorMsg = 'Payment verification failed.';
        if (isset($result['message'])) {
            $errorMsg .= ' ' . $result['message'];
        } elseif ($curlError) {
            $errorMsg .= ' Connection error: ' . $curlError;
        }
        
        return redirect()->route('change-of-course.index')
            ->with('error', $errorMsg);
    }

    /**
     * Admin/Staff: View applications (for HOD, Dean, Registrar)
     */
    public function adminIndex(Request $request)
    {
        if (!$this->canUseAdminPage('view')) {
            return $this->rejectAdminPageAccess(false, 'You do not have access to the Change of Course page.');
        }

        // Repair current-session stage/status drift before filtering or
        // calculating summary cards so officers see records in the correct
        // queue immediately.
        $this->synchronizeCurrentWorkflowStatuses();

        // Check if Admin or Staff with appropriate appointment
        $isAdmin = session('accType') == 'Admin';
        $appointment = strtoupper(trim((string) session('appointment')));
        $isHOD = session('accType') == 'Staff' && $appointment == 'HOD';
        $isDean = session('accType') == 'Staff' && $appointment == 'DEAN';
        $isProvost = session('accType') == 'Staff' && $appointment == 'PROVOST';
        $isRegistrar = session('accType') == 'Staff' && $appointment == 'REGISTRAR';
        $isVC = session('accType') == 'Staff' && $appointment == 'VC';
        $isCOC = session('accType') == 'Staff' && $appointment == 'COC';

        $query = DB::table('change_of_course');

        // Filter based on role - Staff see only relevant applications
        if ($isHOD) {
            // HOD sees applications where their department is involved (current or new)
            $query->where(function($q) {
                $q->where('current_department', session('department'))
                  ->orWhere('new_department', session('department'));
            });
        } elseif ($isDean) {
            // Dean sees applications where their faculty is involved (current or new)
            $query->where(function($q) {
                $q->where('current_faculty', session('faculty'))
                  ->orWhere('new_faculty', session('faculty'));
            });
        } elseif ($isProvost) {
            // Provost sees applications where either faculty is a college (college = 1)
            $query->where(function($q) {
                $q->whereExists(function($subQuery) {
                    $subQuery->select(DB::raw(1))
                        ->from('faculty')
                        ->whereRaw('faculty.code COLLATE utf8mb4_unicode_ci = change_of_course.new_faculty COLLATE utf8mb4_unicode_ci')
                        ->where('faculty.college', 1);
                })
                ->orWhereExists(function($subQuery) {
                    $subQuery->select(DB::raw(1))
                        ->from('faculty')
                        ->whereRaw('faculty.code COLLATE utf8mb4_unicode_ci = change_of_course.current_faculty COLLATE utf8mb4_unicode_ci')
                        ->where('faculty.college', 1);
                });
            });
        }
        // Registrar, Admin, and VC see all applications

        // Filter by status if provided
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        // Use the configured current academic session on a fresh page load.
        // An explicitly supplied session (including an empty value for all
        // sessions) is always respected so administrators can broaden the view.
        $currentSession = trim((string) SystemSettingsController::getSystemSession());
        $sessionFilterProvided = $request->has('session');
        $selectedSession = $sessionFilterProvided
            ? trim((string) $request->input('session'))
            : $currentSession;

        if ($selectedSession !== '') {
            $query->where('session', $selectedSession);
        }

        $sessions = DB::table('session')
            ->select('title')
            ->orderByDesc('title')
            ->get();

        // Keep the summary cards tied to exactly the same role, session and
        // status scope as the table. Previously the cards queried the whole
        // change_of_course table, so their numbers did not change when a
        // user filtered the list.
        $statusCounts = [
            'processing' => (clone $query)->whereNotIn('status', ['Payment Pending', 'Approved', 'Rejected'])->count(),
            'approved' => (clone $query)->where('status', 'Approved')->count(),
            'rejected' => (clone $query)->where('status', 'Rejected')->count(),
        ];

        $applications = $query->orderBy('id', 'desc')->paginate(50);

        $data = [
            'page' => 'change of course admin',
            'applications' => $applications,
            'sessions' => $sessions,
            'currentSession' => $currentSession,
            'selectedSession' => $selectedSession,
            'sessionFilterProvided' => $sessionFilterProvided,
            'statusCounts' => $statusCounts,
            'userRole' => $isAdmin ? 'Admin' : ($isCOC ? 'COC' : ($isHOD ? 'HOD' : ($isDean ? 'Dean' : ($isProvost ? 'Provost' : ($isRegistrar ? 'Registrar' : ($isVC ? 'VC' : 'Staff')))))),
            'canEdit' => $this->canUseAdminPage('update'),
            'canExport' => $this->canUseAdminPage('export'),
        ];

        return view('main', $data);
    }

    /**
     * Admin/Staff: View single application details
     */
    public function show($id)
    {
        if (!$this->canUseAdminPage('view')) {
            return $this->rejectAdminPageAccess(false, 'You do not have access to view Change of Course records.');
        }

        // Check if Admin or Staff with appropriate appointment
        $isAdmin = session('accType') == 'Admin';
        $appointment = strtoupper(trim((string) session('appointment')));
        $isHOD = session('accType') == 'Staff' && $appointment == 'HOD';
        $isDean = session('accType') == 'Staff' && $appointment == 'DEAN';
        $isProvost = session('accType') == 'Staff' && $appointment == 'PROVOST';
        $isRegistrar = session('accType') == 'Staff' && $appointment == 'REGISTRAR';
        $isVC = session('accType') == 'Staff' && $appointment == 'VC';
        $isCOC = session('accType') == 'Staff' && $appointment == 'COC';

        $application = DB::table('change_of_course')->where('id', $id)->first();

        if (!$application) {
            return redirect()->back()->with('error', 'Application not found');
        }

        $application->status = $this->synchronizeWorkflowStatus($application);

        $historicalActionBlocked = $this->isHistoricalUnfinishedApplication($application);

        // Check if staff can view this application
        if ($isHOD && $application->current_department != session('department') && $application->new_department != session('department')) {
            return redirect()->back()->with('error', 'You are not authorized to view this application');
        }
        if ($isDean && $application->current_faculty != session('faculty') && $application->new_faculty != session('faculty')) {
            return redirect()->back()->with('error', 'You are not authorized to view this application');
        }
        if ($isProvost) {
            // Provost can only view applications where either faculty is a college
            $currentFaculty = DB::table('faculty')->where('code', $application->current_faculty)->first();
            $newFaculty = DB::table('faculty')->where('code', $application->new_faculty)->first();
            
            if ((!$currentFaculty || $currentFaculty->college != 1) && (!$newFaculty || $newFaculty->college != 1)) {
                return redirect()->back()->with('error', 'You are not authorized to view this application');
            }
        }

        // Get faculty/department/program titles
        $currentFacultyTitle = DB::table('faculty')->where('code', $application->current_faculty)->value('title');
        $currentDepartmentTitle = DB::table('department')->where('code', $application->current_department)->value('title');
        $currentProgramTitle = DB::table('program')->where('code', $application->current_program)->value('title');
        
        $newFacultyTitle = DB::table('faculty')->where('code', $application->new_faculty)->value('title');
        $newDepartmentTitle = DB::table('department')->where('code', $application->new_department)->value('title');
        $newProgramTitle = DB::table('program')->where('code', $application->new_program)->value('title');

        // Get student's results
        $results = DB::table('results')
            ->where('username', $application->username)
            ->orderBy('session', 'asc')
            ->orderBy('semester', 'asc')
            ->get();

        // Determine what actions this user can take
        $canApproveNewHOD = !$historicalActionBlocked && $this->canApproveAsHOD($application->new_department);
        $canApproveNewDean = !$historicalActionBlocked && $this->canApproveAsDean($application->new_faculty);
        $canApproveProvost = !$historicalActionBlocked && $this->canApproveAsProvost();
        $canApproveCurrentHOD = !$historicalActionBlocked && $this->canApproveAsHOD($application->current_department);
        $canApproveCurrentDean = !$historicalActionBlocked && $this->canApproveAsDean($application->current_faculty);
        $canApproveRegistrar = !$historicalActionBlocked && $this->canApproveAsRegistrar();

        $data = [
            'page' => 'change of course details',
            'application' => $application,
            'currentFacultyTitle' => $currentFacultyTitle,
            'currentDepartmentTitle' => $currentDepartmentTitle,
            'currentProgramTitle' => $currentProgramTitle,
            'newFacultyTitle' => $newFacultyTitle,
            'newDepartmentTitle' => $newDepartmentTitle,
            'newProgramTitle' => $newProgramTitle,
            'results' => $results,
            'userRole' => $isAdmin ? 'Admin' : ($isCOC ? 'COC' : ($isHOD ? 'HOD' : ($isDean ? 'Dean' : ($isProvost ? 'Provost' : ($isRegistrar ? 'Registrar' : 'VC'))))),
            'canApproveVC' => !$historicalActionBlocked && $this->canApproveAsVC(),
            'canApproveNewHOD' => $canApproveNewHOD,
            'canApproveNewDean' => $canApproveNewDean,
            'canApproveProvost' => $canApproveProvost,
            'canApproveCurrentHOD' => $canApproveCurrentHOD,
            'canApproveCurrentDean' => $canApproveCurrentDean,
            'canApproveRegistrar' => $canApproveRegistrar,
            'canEdit' => !$historicalActionBlocked && $this->canUseAdminPage('update'),
            'canExport' => $this->canUseAdminPage('export'),
            'historicalActionBlocked' => $historicalActionBlocked,
            'historicalActionMessage' => $historicalActionBlocked ? $this->historicalApplicationActionMessage() : null,
        ];

        return view('main', $data);
    }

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
        
        // Fallback to users table
        $user = DB::table('users')->where('username', session('username'))->first();
        return $user ? $user->name : session('username');
    }

    /**
     * Check if user can approve as HOD for a specific department
     */
    private function canApproveAsHOD($department)
    {
        if (session('accType') == 'Admin') return true;
        if (!PortalPermission::allows('/change-of-course/admin', 'approve')) return false;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'HOD' && session('department') == $department) return true;
        return false;
    }

    /**
     * Check if user can approve as DEAN for a specific faculty
     */
    private function canApproveAsDean($faculty)
    {
        if (session('accType') == 'Admin') return true;
        if (!PortalPermission::allows('/change-of-course/admin', 'approve')) return false;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'DEAN' && session('faculty') == $faculty) return true;
        return false;
    }

    /**
     * Check if user can approve as Provost (for colleges)
     */
    private function canApproveAsProvost()
    {
        if (session('accType') == 'Admin') return true;
        if (!PortalPermission::allows('/change-of-course/admin', 'approve')) return false;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'PROVOST') return true;
        return false;
    }

    /**
     * Check if user can approve as Registrar
     */
    private function canApproveAsRegistrar()
    {
        if (session('accType') == 'Admin') return true;
        if (!PortalPermission::allows('/change-of-course/admin', 'approve')) return false;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'REGISTRAR') return true;
        return false;
    }

    private function canApproveAsVC()
    {
        if (session('accType') == 'Admin') return true;
        if (!PortalPermission::allows('/change-of-course/admin', 'approve')) return false;
        if (session('accType') == 'Staff' && strtoupper(trim((string) session('appointment'))) == 'VC') return true;
        return false;
    }

    /**
     * HOD: Approve/Reject from new department
     */
    public function newHodAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        // Check authorization: Admin or HOD of the new department
        if (!$this->canApproveAsHOD($application->new_department)) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting New HOD', 'new_hod_willing', 'New HOD')) {
            return $stageError;
        }

        $request->validate([
            'decision' => 'required|in:Yes,No',
            'recommended_level' => 'nullable|required_if:decision,Yes|in:100,200,300,400,500,600,700',
            'remarks' => 'required_if:decision,No|nullable',
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'new_hod_willing' => $request->decision,
            'new_hod_name' => $approverName,
            'new_hod_remarks' => $request->remarks,
            'new_hod_date' => date('Y-m-d'),
            'updated_at' => date('Y-m-d'),
        ];

        if ($request->decision == 'Yes') {
            $updateData['new_hod_recommended_level'] = $request->recommended_level;
            $updateData['status'] = 'Awaiting New Dean';
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('change_of_course')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('change_of_course')->where('id', $id)->first());

        return response()->json([
            'success' => true,
            'message' => 'Your decision has been recorded successfully.'
        ]);
    }

    /**
     * Dean: Approve/Reject from new faculty
     */
    public function newDeanAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        // Check authorization: Admin or Dean of the new faculty
        if (!$this->canApproveAsDean($application->new_faculty)) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting New Dean', 'new_dean_recommendation', 'New Dean')) {
            return $stageError;
        }

        $request->validate([
            'decision' => 'required|in:Yes,No',
            'remarks' => 'required_if:decision,No|nullable',
            'recommended_level' => 'nullable|in:100,200,300,400,500,600,700',
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'new_dean_recommendation' => $request->decision,
            'new_dean_name' => $approverName,
            'new_dean_remarks' => $request->remarks,
            'new_dean_date' => date('Y-m-d'),
            'updated_at' => date('Y-m-d'),
        ];

        if ($request->decision == 'Yes') {
            // If current program is MBBS/DBS, skip Current HOD/Dean → go to Provost
            if ($this->isMedicalOrDentalProgram($application->current_program)) {
                $updateData['status'] = 'Awaiting Provost';
            } else {
                $updateData['status'] = 'Awaiting Current HOD';
            }
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('change_of_course')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('change_of_course')->where('id', $id)->first());

        return response()->json([
            'success' => true,
            'message' => 'Your recommendation has been recorded successfully.'
        ]);
    }

    /**
     * HOD: Release from current department
     */
    public function currentHodAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        // Check authorization: Admin or HOD of the current department
        if (!$this->canApproveAsHOD($application->current_department)) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting Current HOD', 'current_hod_willing', 'Current HOD')) {
            return $stageError;
        }

        $request->validate([
            'decision' => 'required|in:Yes,No',
            'reason' => 'required_if:decision,No',
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'current_hod_willing' => $request->decision,
            'current_hod_name' => $approverName,
            'current_hod_reason' => $request->reason,
            'current_hod_date' => date('Y-m-d'),
            'updated_at' => date('Y-m-d'),
        ];

        if ($request->decision == 'Yes') {
            $updateData['status'] = 'Awaiting Current Dean';
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('change_of_course')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('change_of_course')->where('id', $id)->first());

        return response()->json([
            'success' => true,
            'message' => 'Your decision has been recorded successfully.'
        ]);
    }

    /**
     * Dean: Approve release from current faculty
     */
    public function currentDeanAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        // Check authorization: Admin or Dean of the current faculty
        if (!$this->canApproveAsDean($application->current_faculty)) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting Current Dean', 'current_dean_recommendation', 'Current Dean')) {
            return $stageError;
        }

        $request->validate([
            'decision' => 'required|in:Yes,No',
            'remarks' => 'required_if:decision,No|nullable',
            'recommended_level' => 'nullable|in:100,200,300,400,500,600,700',
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'current_dean_recommendation' => $request->decision,
            'current_dean_name' => $approverName,
            'current_dean_remarks' => $request->remarks,
            'current_dean_date' => date('Y-m-d'),
            'updated_at' => date('Y-m-d'),
        ];

        if ($request->decision == 'Yes') {
            // If Provost already acted (new program was MBBS/DBS), skip Provost → Registrar
            if ($this->isApprovalAccepted($application->provost_recommendation, ['Yes'])) {
                $updateData['status'] = 'Awaiting Registrar';
            } else {
                // Check if either faculty has college = 1, then route to Provost
                $newFaculty = DB::table('faculty')->where('code', $application->new_faculty)->first();
                $currentFaculty = DB::table('faculty')->where('code', $application->current_faculty)->first();
                if (($newFaculty && $newFaculty->college == 1) || ($currentFaculty && $currentFaculty->college == 1)) {
                    $updateData['status'] = 'Awaiting Provost';
                } else {
                    $updateData['status'] = 'Awaiting Registrar';
                }
            }
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('change_of_course')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('change_of_course')->where('id', $id)->first());

        return response()->json([
            'success' => true,
            'message' => 'Your recommendation has been recorded successfully.'
        ]);
    }

    /**
     * Provost: Approve for college faculties (Registrar level)
     */
    public function provostAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        // Check authorization: Admin or Provost
        if (!$this->canApproveAsProvost()) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting Provost', 'provost_recommendation', 'Provost')) {
            return $stageError;
        }

        $request->validate([
            'decision' => 'required|in:Yes,No',
            'remarks' => 'required_if:decision,No|nullable',
            'recommended_level' => 'nullable|in:100,200,300,400,500,600,700',
        ]);

        $approverName = $this->getApproverName();

        $updateData = [
            'provost_recommendation' => $request->decision,
            'provost_name' => $approverName,
            'provost_remarks' => $request->remarks,
            'provost_date' => date('Y-m-d'),
            'updated_at' => date('Y-m-d'),
        ];

        if ($request->decision == 'Yes') {
            // Auto-fill MBBS/DBS HOD/Dean fields that Provost is handling
            if ($this->isMedicalOrDentalProgram($application->new_program)) {
                $updateData['new_hod_willing'] = 'Yes';
                $updateData['new_hod_name'] = $approverName . ' (Provost)';
                $updateData['new_hod_date'] = date('Y-m-d');
                if ($request->recommended_level) {
                    $updateData['new_hod_recommended_level'] = $request->recommended_level;
                }
                $updateData['new_dean_recommendation'] = 'Yes';
                $updateData['new_dean_name'] = $approverName . ' (Provost)';
                $updateData['new_dean_date'] = date('Y-m-d');
            }
            if ($this->isMedicalOrDentalProgram($application->current_program)) {
                $updateData['current_hod_willing'] = 'Yes';
                $updateData['current_hod_name'] = $approverName . ' (Provost)';
                $updateData['current_hod_date'] = date('Y-m-d');
                $updateData['current_dean_recommendation'] = 'Yes';
                $updateData['current_dean_name'] = $approverName . ' (Provost)';
                $updateData['current_dean_date'] = date('Y-m-d');
            }

            // Determine next status
            if ($this->isMedicalOrDentalProgram($application->new_program) && !$this->isMedicalOrDentalProgram($application->current_program)) {
                // Scenario 1: Normal → MBBS/DBS - Provost handled new side, current side is normal
                $updateData['status'] = 'Awaiting Current HOD';
            } else {
                // Scenario 2 & 3: Provost handled current side (or both) → go to Registrar
                $updateData['status'] = 'Awaiting Registrar';
            }
        } else {
            $updateData['status'] = 'Rejected';
        }

        DB::table('change_of_course')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('change_of_course')->where('id', $id)->first());

        return response()->json([
            'success' => true,
            'message' => 'Your recommendation has been recorded successfully.'
        ]);
    }

    /**
     * Registrar: Final decision
     */
    public function registrarAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Check authorization: Admin or Registrar
        if (!$this->canApproveAsRegistrar()) {
            return response()->json(['error' => 'You are not authorized to approve this application'], 403);
        }

        $request->validate([
            'decision' => 'required|in:Approved,Rejected',
            'remarks' => 'required_if:decision,Rejected|nullable',
            'recommended_level' => 'nullable|required_if:decision,Approved|in:100,200,300,400,500,600,700',
        ]);

        $application = DB::table('change_of_course')->where('id', $id)->first();

        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting Registrar', 'registrar_decision', 'Registrar')) {
            return $stageError;
        }

        $approverName = $this->getApproverName();

        $updateData = [
            'registrar_decision' => $request->decision,
            'registrar_name' => $approverName,
            'registrar_remarks' => $request->remarks,
            'registrar_date' => date('Y-m-d'),
            'status' => $request->decision == 'Approved' ? 'Awaiting VC' : 'Rejected',
            'updated_at' => date('Y-m-d'),
        ];

        // If approved, update the recommended level (registrar can override HOD's recommendation)
        if ($request->decision == 'Approved' && $request->recommended_level) {
            $updateData['new_hod_recommended_level'] = $request->recommended_level;
        }

        DB::table('change_of_course')->where('id', $id)->update($updateData);
        $this->synchronizeWorkflowStatus(DB::table('change_of_course')->where('id', $id)->first());

        return response()->json([
            'success' => true,
            'message' => 'Forwarded to VC for final approval.'
        ]);
    }

    /**
     * VC: Final decision
     */
    public function vcAction(Request $request, $id)
    {
        if (!session()->has('log')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        if (!$this->canApproveAsVC()) {
            return response()->json(['error' => 'You are not authorized as VC'], 403);
        }
        $request->validate(['decision' => 'required|in:Approved,Rejected', 'remarks' => 'required_if:decision,Rejected|nullable']);

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        if ($stageError = $this->ensureWorkflowStage($application, 'Awaiting VC', 'vc_decision', 'VC')) {
            return $stageError;
        }

        $approverName = $this->getApproverName();
        DB::table('change_of_course')->where('id', $id)->update([
            'vc_decision' => $request->decision,
            'vc_name' => $approverName,
            'vc_remarks' => $request->remarks,
            'vc_date' => date('Y-m-d'),
            'status' => $request->decision,
            'updated_at' => date('Y-m-d'),
        ]);

        if ($request->decision == 'Approved') {
            // Get current student record for reference data
            $oldStudent = DB::table('students')->where('username', $application->username)->first();
            
            if ($oldStudent) {
                // Get new faculty/department info for ID format
                $newFaculty = DB::table('faculty')->where('code', $application->new_faculty)->first();
                $newDepartment = DB::table('department')->where('code', $application->new_department)->first();
                
                // Generate new ID format
                $f = $newFaculty ? $newFaculty->no : '00';
                $d = $newDepartment ? $newDepartment->no : '00';
                $newIdFormat = '/' . str_pad($f, 2, '0', STR_PAD_LEFT) . '/' . str_pad($d, 2, '0', STR_PAD_LEFT) . '/';
                
                // Create NEW user record with application_no as username
                $newUserId = DB::table('users')->insertGetId([
                    'username' => $application->application_no,
                    'password' => \Hash::make(\App\Http\Controllers\SystemSettingsController::get('default_student_password', 'umstad@2026')),
                    'accType' => 'Student',
                    'gender' => $oldStudent->gender == 'F' ? 'FEMALE' : 'MALE',
                    'name' => $oldStudent->fullname,
                    'status' => '0',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                // Create NEW student record
                DB::table('students')->insert([
                    'user_id' => $newUserId,
                    'jamb_no' => $oldStudent->jamb_no,
                    'last_name' => $oldStudent->last_name,
                    'first_name' => $oldStudent->first_name,
                    'other_name' => $oldStudent->other_name,
                    'fullname' => $oldStudent->fullname,
                    'program' => $application->new_program,
                    'department' => $application->new_department,
                    'faculty' => $application->new_faculty,
                    'id_format' => $newIdFormat,
                    'gender' => $oldStudent->gender,
                    'session_of_entry' => $application->session,
                    'level_of_entry' => $application->new_hod_recommended_level ?? $oldStudent->level,
                    'level' => $application->new_hod_recommended_level ?? $oldStudent->level,
                    'mode_of_entry' => $oldStudent->mode_of_entry,
                    'state_origin' => $oldStudent->state_origin,
                    'lga_origin' => $oldStudent->lga_origin,
                    'contact_phone' => $oldStudent->contact_phone,
                    'contact_email' => $oldStudent->contact_email,
                    'status' => '1',
                    'school_fee' => '1',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                // Log the change
                \Log::info('Change of Course Approved - New Student Record Created', [
                    'application_id' => $id,
                    'application_no' => $application->application_no,
                    'old_username' => $application->username,
                    'new_username' => $application->application_no,
                    'new_user_id' => $newUserId,
                    'old_program' => $oldStudent->program,
                    'new_program' => $application->new_program,
                    'approved_by' => session('id'),
                    'approved_date' => date('Y-m-d H:i:s')
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Final decision has been recorded and student record updated.'
        ]);
    }

    /**
     * Admin: Bulk edit application
     */
    public function bulkEdit($id)
    {
        if (!$this->canUseAdminPage('update')) {
            return $this->rejectAdminPageAccess(false, 'You do not have permission to edit Change of Course records.');
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return redirect()->back()->with('error', 'Application not found');
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return redirect()->route('change-of-course.show', $id)
                ->with('error', $this->historicalApplicationActionMessage());
        }

        // Get all faculties, departments, and programs for dropdowns
        $faculties = DB::table('faculty')->orderBy('title')->get();
        $departments = DB::table('department')->orderBy('title')->get();
        $programs = DB::table('program')->orderBy('title')->get();

        // Get current titles
        $currentFacultyTitle = DB::table('faculty')->where('code', $application->current_faculty)->value('title');
        $currentDepartmentTitle = DB::table('department')->where('code', $application->current_department)->value('title');
        $currentProgramTitle = DB::table('program')->where('code', $application->current_program)->value('title');
        $newFacultyTitle = DB::table('faculty')->where('code', $application->new_faculty)->value('title');
        $newDepartmentTitle = DB::table('department')->where('code', $application->new_department)->value('title');
        $newProgramTitle = DB::table('program')->where('code', $application->new_program)->value('title');

        $data = [
            'page' => 'change of course bulk-edit',
            'application' => $application,
            'faculties' => $faculties,
            'departments' => $departments,
            'programs' => $programs,
            'currentFacultyTitle' => $currentFacultyTitle,
            'currentDepartmentTitle' => $currentDepartmentTitle,
            'currentProgramTitle' => $currentProgramTitle,
            'newFacultyTitle' => $newFacultyTitle,
            'newDepartmentTitle' => $newDepartmentTitle,
            'newProgramTitle' => $newProgramTitle,
        ];

        return view('main', $data);
    }

    /**
     * Admin: Bulk update application
     */
    public function bulkUpdate(Request $request, $id)
    {
        if (!$this->canUseAdminPage('update')) {
            return $this->rejectAdminPageAccess(true, 'You do not have permission to edit Change of Course records.');
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return response()->json(['error' => 'Application not found'], 404);
        }

        if ($this->isHistoricalUnfinishedApplication($application)) {
            return response()->json(['error' => $this->historicalApplicationActionMessage()], 409);
        }

        $request->validate([
            'student_name' => 'required|string|max:255',
            'new_faculty' => 'required|string',
            'new_department' => 'required|string',
            'new_program' => 'required|string',
            'current_faculty' => 'required|string',
            'current_department' => 'required|string',
            'current_program' => 'required|string',
            'status' => 'required|string',
            'payment_status' => 'required|string|in:Paid,Pending',
            'admission_type' => 'nullable|string',
            'jamb_score' => 'nullable|integer|min:0|max:400',
            'reason_for_change' => 'required|string',
        ]);

        $updateData = [
            'student_name' => $request->student_name,
            'new_faculty' => $request->new_faculty,
            'new_department' => $request->new_department,
            'new_program' => $request->new_program,
            'current_faculty' => $request->current_faculty,
            'current_department' => $request->current_department,
            'current_program' => $request->current_program,
            'status' => $request->status,
            'payment_status' => $request->payment_status,
            'admission_type' => $request->admission_type,
            'jamb_score' => $request->jamb_score,
            'reason_for_change' => $request->reason_for_change,
            'updated_at' => now(),
        ];

        // Update officer actions if provided
        if ($request->has('new_hod_willing')) {
            $updateData['new_hod_willing'] = $request->new_hod_willing ?: 'Pending';
            $updateData['new_hod_recommended_level'] = $request->new_hod_recommended_level;
            $updateData['new_hod_remarks'] = $request->new_hod_remarks;
            $updateData['new_hod_name'] = $request->new_hod_name ?: 'Admin Override';
            $updateData['new_hod_date'] = $request->new_hod_date ?: date('Y-m-d');
        }

        if ($request->has('new_dean_recommendation')) {
            $updateData['new_dean_recommendation'] = $request->new_dean_recommendation ?: 'Pending';
            $updateData['new_dean_remarks'] = $request->new_dean_remarks;
            $updateData['new_dean_name'] = $request->new_dean_name ?: 'Admin Override';
            $updateData['new_dean_date'] = $request->new_dean_date ?: date('Y-m-d');
        }

        if ($request->has('current_hod_willing')) {
            $updateData['current_hod_willing'] = $request->current_hod_willing ?: 'Pending';
            $updateData['current_hod_reason'] = $request->current_hod_reason;
            $updateData['current_hod_name'] = $request->current_hod_name ?: 'Admin Override';
            $updateData['current_hod_date'] = $request->current_hod_date ?: date('Y-m-d');
        }

        if ($request->has('current_dean_recommendation')) {
            $updateData['current_dean_recommendation'] = $request->current_dean_recommendation ?: 'Pending';
            $updateData['current_dean_remarks'] = $request->current_dean_remarks;
            $updateData['current_dean_name'] = $request->current_dean_name ?: 'Admin Override';
            $updateData['current_dean_date'] = $request->current_dean_date ?: date('Y-m-d');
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

        DB::table('change_of_course')->where('id', $id)->update($updateData);

        // The status is derived from all approval fields so an administrative
        // edit cannot leave the application displaying an earlier stage.
        $updatedApplication = DB::table('change_of_course')->where('id', $id)->first();
        $this->synchronizeWorkflowStatus($updatedApplication);

        // Log the admin action
        \Log::info('Change of Course Bulk Updated by Admin', [
            'application_id' => $id,
            'application_no' => $application->application_no,
            'admin_id' => session('id'),
            'updated_fields' => array_keys($updateData),
            'updated_date' => date('Y-m-d H:i:s')
        ]);

        return response()->json(['success' => true, 'message' => 'Application updated successfully']);
    }

    /**
     * Admin: Resubmit application (reset all approval levels)
     */
    public function resubmitApplication(Request $request, $id)
    {
        // Log 1: Method entry
        \Log::info('RESUBMIT: Method started', ['id' => $id, 'user' => session('username')]);
        
        if (!$this->canUseAdminPage('update')) {
            \Log::error('RESUBMIT: Unauthorized access attempt', ['session' => session()->all()]);
            return $this->rejectAdminPageAccess(true, 'You do not have permission to reset this Change of Course application.');
        }
        
        \Log::info('RESUBMIT: Authorization passed');

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            \Log::error('RESUBMIT: Application not found', ['id' => $id]);
            return response()->json(['error' => 'Application not found'], 404);
        }
        
        \Log::info('RESUBMIT: Application found', ['app_no' => $application->application_no]);

        try {
            // Delete the existing application entirely so student can create a fresh one
            // This is the cleanest approach - it's like they never submitted
            DB::table('change_of_course')->where('id', $id)->delete();
            \Log::info('RESUBMIT: Application deleted successfully', ['application_id' => $id]);
            
        } catch (\Exception $e) {
            \Log::error('RESUBMIT: Failed to delete application', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to reset application: ' . $e->getMessage()], 500);
        }

        try {
            // Log the action for audit purposes
            \Log::info('RESUBMIT: Attempting to log activity');
            $logData = [
                'user_id' => session('id'),
                'username' => session('username'),
                'action' => 'Resubmitted Change of Course Application',
                'description' => "Application {$application->application_no} was resubmitted and all approval levels were reset",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ];
            
            \Log::info('RESUBMIT: Log data prepared', ['log_data' => $logData]);
            
            // Try to insert into activity_logs, but don't fail if table doesn't exist
            try {
                DB::table('activity_logs')->insert($logData);
                \Log::info('RESUBMIT: Activity logged successfully');
            } catch (\Exception $logEx) {
                \Log::warning('RESUBMIT: Could not log to activity_logs table', ['error' => $logEx->getMessage()]);
                // Continue even if logging fails
            }
        } catch (\Exception $e) {
            \Log::warning('RESUBMIT: Logging section failed', ['error' => $e->getMessage()]);
            // Continue even if logging fails
        }

        \Log::info('RESUBMIT: Method completed successfully');
        
        return response()->json([
            'success' => true, 
            'message' => 'Application has been successfully reset! The student can now submit a fresh application.'
        ]);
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
     * Check if either current or new program is medical/dental (requires special workflow)
     */
    private function requiresSpecialWorkflow($application)
    {
        return $this->isMedicalOrDentalProgram($application->new_program) || 
               $this->isMedicalOrDentalProgram($application->current_program);
    }

    /**
     * Admin: Generate admission letter PDF for approved COC application
     */
    public function generateAdmissionLetter($id)
    {
        if (!$this->canUseAdminPage('export')) {
            return $this->rejectAdminPageAccess(false, 'You do not have permission to download Change of Course letters.');
        }

        $application = DB::table('change_of_course')->where('id', $id)->first();
        if (!$application) {
            return redirect()->back()->with('error', 'Application not found');
        }

        if ($application->status != 'Approved') {
            return redirect()->back()->with('error', 'Admission letter is only available for approved applications.');
        }

        // Track the download
        $this->trackDownload($id, 'single');

        $currentFacultyTitle = DB::table('faculty')->where('code', $application->current_faculty)->value('title');
        $currentDepartmentTitle = DB::table('department')->where('code', $application->current_department)->value('title');
        $currentProgramTitle = DB::table('program')->where('code', $application->current_program)->value('title');
        $jambNo = DB::table('students')->where('username', $application->username)->value('jamb_no');

        $options = new Options();
        $options->set('defaultFont', 'Times');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);
        $options->set('chroot', public_path());
        $options->set('tempDir', sys_get_temp_dir());

        $dompdf = new Dompdf($options);

        $html = view('admission-letter-coc-pdf', compact('application', 'currentFacultyTitle', 'currentDepartmentTitle', 'currentProgramTitle', 'jambNo'))->render();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = $application->application_no . '_ADMISSION_LETTER_' . date('Y-m-d') . '.pdf';
        $filename = str_replace(['/', ' '], '_', $filename);

        return $dompdf->stream($filename, ['Attachment' => false]);
    }

    /**
     * Admin: Download management page (admin only)
     */
    public function downloadManagement(Request $request)
    {
        if (!$this->canUseAdminPage('export')) {
            return $this->rejectAdminPageAccess(false, 'You do not have permission to manage Change of Course downloads.');
        }

        // Get base query - ONLY approved applications for download management
        $query = DB::table('change_of_course')->where('status', 'Approved');
        
        // Apply filters
        if ($request->filled('session')) {
            $query->where('session', $request->session);
        }
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('application_no', 'like', "%{$search}%")
                  ->orWhere('student_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }
        
        // Order and paginate
        $applications = $query->orderBy('created_at', 'desc')->paginate(15);
        
        // Get status counts (all applications for context)
        $statusCounts = [
            'processing' => DB::table('change_of_course')->whereNotIn('status',['Payment Pending','Approved','Rejected'])->count(),
            'approved' => DB::table('change_of_course')->where('status','Approved')->count(),
            'rejected' => DB::table('change_of_course')->where('status','Rejected')->count(),
        ];
        
        // Get download statistics for approved applications only
        $approvedIds = DB::table('change_of_course')->where('status','Approved')->pluck('id');
        $downloadStats = [];
        if($approvedIds->isNotEmpty()) {
            $downloads = DB::table('change_of_course_downloads')
                ->whereIn('application_id', $approvedIds)
                ->selectRaw('application_id, COUNT(*) as download_count, MAX(downloaded_at) as last_downloaded')
                ->groupBy('application_id')
                ->get()
                ->keyBy('application_id');
            $downloadStats = $downloads->toArray();
        }
        
        // Calculate download status counts
        $downloadStatusCounts = [
            'awaiting_download' => 0,
            'downloaded' => 0,
            'redownloaded' => 0
        ];
        
        // Count from all approved applications (not just paginated)
        $allApprovedApplications = DB::table('change_of_course')->where('status', 'Approved')->get();
        foreach($allApprovedApplications as $app) {
            if(isset($downloadStats[$app->id])) {
                if($downloadStats[$app->id]->download_count == 1) {
                    $downloadStatusCounts['downloaded']++;
                } else {
                    $downloadStatusCounts['redownloaded']++;
                }
            } else {
                $downloadStatusCounts['awaiting_download']++;
            }
        }
        
        $data = [
            'page' => 'change of course downloads',
            'applications' => $applications, 
            'statusCounts' => $statusCounts, 
            'downloadStats' => $downloadStats, 
            'downloadStatusCounts' => $downloadStatusCounts,
            'canEdit' => $this->canUseAdminPage('update'),
            'canExport' => $this->canUseAdminPage('export'),
        ];
        
        return view('main', $data);
    }

    /**
     * Admin: Bulk download admission letters for approved applications
     */
    public function bulkDownload(Request $request)
    {
        if (!$this->canUseAdminPage('export')) {
            return $this->rejectAdminPageAccess(true, 'You do not have permission to download Change of Course letters.');
        }

        $downloadOption = $request->input('download_option', 'separate');
        $namingOption = $request->input('naming_option', 'appno');
        $markAsDownloaded = $request->input('mark_as_downloaded', true);
        $isRedownload = $request->input('is_redownload', false);
        $selectedIds = $request->input('application_ids', []);

        // Get applications to download
        $query = DB::table('change_of_course')->where('status', 'Approved');
        
        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        }
        
        $approvedApplications = $query->orderBy('application_no', 'ASC')->get();

        if ($approvedApplications->isEmpty()) {
            return response()->json(['error' => 'No approved applications found'], 404);
        }

        try {
            if ($downloadOption === 'combined') {
                // Create combined PDF
                return $this->createCombinedPDF($approvedApplications, $namingOption, $markAsDownloaded, $isRedownload);
            } else {
                // Create separate PDFs
                return $this->createSeparatePDFs($approvedApplications, $namingOption, $markAsDownloaded, $isRedownload);
            }
        } catch (\Exception $e) {
            \Log::error('Bulk download error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to generate PDFs: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Create separate PDF files for bulk download
     */
    private function createSeparatePDFs($applications, $namingOption, $markAsDownloaded, $isRedownload = false)
    {
        $files = [];
        $tempDir = storage_path('app/temp_downloads');
        
        // Ensure temp directory exists
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        foreach ($applications as $application) {
            try {
                $filename = $this->generateSinglePDF($application, $tempDir, $namingOption);
                
                if ($filename) {
                    $files[] = [
                        'url' => url('storage/app/temp_downloads/' . $filename),
                        'filename' => $filename,
                        'application_id' => $application->id
                    ];

                    // Track download
                    if ($markAsDownloaded) {
                        $this->trackDownload($application->id, $isRedownload ? 'bulk_redownload' : 'bulk');
                    }
                }
            } catch (\Exception $e) {
                \Log::error("Error generating PDF for application {$application->id}: " . $e->getMessage());
                continue;
            }
        }

        return response()->json([
            'success' => true,
            'files' => $files,
            'message' => 'Generated ' . count($files) . ' PDF files'
        ]);
    }

    /**
     * Create combined PDF file for bulk download
     */
    private function createCombinedPDF($applications, $namingOption, $markAsDownloaded, $isRedownload = false)
    {
        $options = new Options();
        $options->set('defaultFont', 'Times');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);

        $dompdf = new Dompdf($options);
        
        // Generate combined HTML
        $html = '<div style="page-break-after: always;">';
        $html .= '<h2 style="text-align: center; margin-bottom: 30px;">BULK ADMISSION LETTERS - CHANGE OF COURSE</h2>';
        $html .= '<p style="text-align: center; margin-bottom: 30px;">Generated on: ' . date('d M Y H:i:s') . '</p>';
        $html .= '<p style="text-align: center; margin-bottom: 30px;">Total Applications: ' . count($applications) . '</p>';
        $html .= '</div>';

        foreach ($applications as $index => $application) {
            try {
                $currentFacultyTitle = DB::table('faculty')->where('code', $application->current_faculty)->value('title');
                $currentDepartmentTitle = DB::table('department')->where('code', $application->current_department)->value('title');
                $currentProgramTitle = DB::table('program')->where('code', $application->current_program)->value('title');
                $jambNo = DB::table('students')->where('username', $application->username)->value('jamb_no');

                $html .= view('admission-letter-coc-pdf', compact('application', 'currentFacultyTitle', 'currentDepartmentTitle', 'currentProgramTitle', 'jambNo'))->render();
                
                // Add page break except for last page
                if ($index < count($applications) - 1) {
                    $html .= '<div style="page-break-after: always;"></div>';
                }

                // Track download
                if ($markAsDownloaded) {
                    $this->trackDownload($application->id, $isRedownload ? 'bulk_redownload' : 'bulk');
                }
            } catch (\Exception $e) {
                \Log::error("Error adding application {$application->id} to combined PDF: " . $e->getMessage());
                continue;
            }
        }

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'BULK_ADMISSION_LETTERS_COC_' . date('Y-m-d_H-i-s') . '.pdf';
        
        // Save to temporary file
        $tempPath = storage_path('app/temp_downloads/' . $filename);
        if (!file_exists(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }
        file_put_contents($tempPath, $dompdf->output());

        return response()->json([
            'success' => true,
            'download_url' => url('storage/app/temp_downloads/' . $filename),
            'filename' => $filename,
            'message' => 'Combined PDF generated successfully'
        ]);
    }

    /**
     * Generate single PDF file
     */
    private function generateSinglePDF($application, $tempDir, $namingOption)
    {
        $currentFacultyTitle = DB::table('faculty')->where('code', $application->current_faculty)->value('title');
        $currentDepartmentTitle = DB::table('department')->where('code', $application->current_department)->value('title');
        $currentProgramTitle = DB::table('program')->where('code', $application->current_program)->value('title');
        $jambNo = DB::table('students')->where('username', $application->username)->value('jamb_no');

        $options = new Options();
        $options->set('defaultFont', 'Times');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);

        $dompdf = new Dompdf($options);
        $html = view('admission-letter-coc-pdf', compact('application', 'currentFacultyTitle', 'currentDepartmentTitle', 'currentProgramTitle', 'jambNo'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Generate filename based on naming option
        if ($namingOption === 'student') {
            $studentName = preg_replace('/[^a-zA-Z0-9]/', '_', $application->student_name);
            $filename = 'Admission_Letter_' . $studentName . '_' . $application->application_no . '.pdf';
        } else {
            $filename = 'Admission_Letter_' . $application->application_no . '.pdf';
        }

        // Save to temporary file
        $tempPath = $tempDir . '/' . $filename;
        file_put_contents($tempPath, $dompdf->output());

        return $filename;
    }

    /**
     * Track download activity
     */
    private function trackDownload($applicationId, $downloadType)
    {
        try {
            $application = DB::table('change_of_course')->where('id', $applicationId)->first();
            if (!$application) {
                return;
            }

            DB::table('change_of_course_downloads')->insert([
                'application_id' => $applicationId,
                'application_no' => $application->application_no,
                'downloaded_by' => session('id'),
                'downloaded_by_name' => session('name') ?? session('fullname') ?? 'Unknown',
                'download_type' => $downloadType,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'downloaded_at' => now(),
                'session_id' => session()->getId(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error tracking download: ' . $e->getMessage());
        }
    }

    /**
     * Get selected applications details for bulk download modal
     */
    public function getSelectedApplications(Request $request)
    {
        if (!$this->canUseAdminPage('view')) {
            return $this->rejectAdminPageAccess(true, 'You do not have permission to view selected applications.');
        }

        $applicationIds = $request->input('application_ids', []);
        
        if (empty($applicationIds)) {
            return response()->json(['error' => 'No application IDs provided'], 400);
        }

        // Get applications with download statistics
        $applications = DB::table('change_of_course')
            ->whereIn('id', $applicationIds)
            ->get();

        // Get download counts for these applications
        $downloadStats = [];
        if ($applications->isNotEmpty()) {
            $downloads = DB::table('change_of_course_downloads')
                ->whereIn('application_id', $applicationIds)
                ->selectRaw('application_id, COUNT(*) as download_count')
                ->groupBy('application_id')
                ->get()
                ->keyBy('application_id');
            $downloadStats = $downloads->toArray();
        }

        // Format response
        $formattedApplications = $applications->map(function($app) use ($downloadStats) {
            return [
                'id' => $app->id,
                'application_no' => $app->application_no,
                'student_name' => $app->student_name,
                'status' => $app->status,
                'download_count' => isset($downloadStats[$app->id]) ? $downloadStats[$app->id]->download_count : 0
            ];
        });

        return response()->json([
            'success' => true,
            'applications' => $formattedApplications
        ]);
    }

    /**
     * Track single download (AJAX endpoint)
     */
    public function trackSingleDownload(Request $request)
    {
        if (!$this->canUseAdminPage('export')) {
            return $this->rejectAdminPageAccess(true, 'You do not have permission to track downloads.');
        }

        $applicationId = $request->input('application_id');
        $downloadType = $request->input('download_type', 'single');

        if (!$applicationId) {
            return response()->json(['error' => 'Application ID required'], 400);
        }

        $this->trackDownload($applicationId, $downloadType);

        return response()->json(['success' => true]);
    }

    /**
     * Export selected applications data
     */
    public function exportSelectedApplications(Request $request)
    {
        if (!$this->canUseAdminPage('export')) {
            return $this->rejectAdminPageAccess(false, 'You do not have permission to export Change of Course records.');
        }

        $applicationIds = $request->input('ids', []);
        
        if (empty($applicationIds)) {
            return redirect()->back()->with('error', 'No applications selected for export');
        }

        // Get applications with download statistics
        $applications = DB::table('change_of_course')
            ->whereIn('id', $applicationIds)
            ->orderBy('application_no', 'ASC')
            ->get();

        // Get download statistics
        $downloadStats = [];
        if ($applications->isNotEmpty()) {
            $downloads = DB::table('change_of_course_downloads')
                ->whereIn('application_id', $applicationIds)
                ->selectRaw('application_id, COUNT(*) as download_count, MAX(downloaded_at) as last_downloaded')
                ->groupBy('application_id')
                ->get()
                ->keyBy('application_id');
            $downloadStats = $downloads->toArray();
        }

        // Prepare CSV data
        $csvData = [];
        $csvData[] = ['Application No', 'Student Name', 'Username', 'From Department', 'To Department', 'Status', 'Download Count', 'Last Downloaded', 'Application Date'];

        foreach ($applications as $app) {
            $fromDept = DB::table('department')->where('code', $app->current_department)->value('title');
            $toDept = DB::table('department')->where('code', $app->new_department)->value('title');
            
            $downloadCount = isset($downloadStats[$app->id]) ? $downloadStats[$app->id]->download_count : 0;
            $lastDownloaded = isset($downloadStats[$app->id]) ? $downloadStats[$app->id]->last_downloaded : null;

            $csvData[] = [
                $app->application_no,
                $app->student_name,
                $app->username,
                $fromDept,
                $toDept,
                $app->status,
                $downloadCount,
                $lastDownloaded ? date('Y-m-d H:i:s', strtotime($lastDownloaded)) : 'Never',
                date('Y-m-d', strtotime($app->created_at))
            ];
        }

        // Generate CSV
        $filename = 'change_of_course_export_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($csvData) {
            $file = fopen('php://output', 'w');
            foreach ($csvData as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
