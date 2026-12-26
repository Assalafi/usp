@php
    use Illuminate\Support\Collection;
    use Illuminate\Support\Facades\DB;

    $isAlumni = (bool) ($isAlumni ?? session('accType') === 'Alumni');
    $isStaff = (bool) ($isStaff ?? session('accType') === 'Staff');
    $student = null;
    if ($isStaff && !empty($staff)) {
        $student = (object) [
            'fullname' => $staff->name ?? 'Staff member',
            'username' => $staff->username ?? session('username'),
            'faculty' => null,
            'department' => $staff->department ?? ($staff->unit ?? null),
            'program' => null,
            'level' => null,
            'level_of_entry' => null,
            'session_of_entry' => null,
        ];
    } else {
        $student = DB::table('students')
            ->where('user_id', session('id'))
            ->select('fullname', 'username', 'faculty', 'department', 'program', 'level', 'level_of_entry', 'session_of_entry')
            ->first();
    }
    if (!$student && !$isStaff && $isAlumni) {
        $student = DB::table('alumni')
            ->select(
                'fullname',
                DB::raw('COALESCE(username, id_no) as username'),
                DB::raw('NULL as faculty'),
                DB::raw('NULL as department'),
                'program',
                DB::raw('NULL as level'),
                DB::raw('NULL as level_of_entry'),
                DB::raw('NULL as session_of_entry')
            )
            ->where('user_id', session('id'))
            ->first();
    }

    $invoices = collect($data ?? [])->map(function ($invoice) {
        // Keep the Remita/gross amount for payment actions, but show only the
        // base amount to the student throughout this page.
        $invoice->gross_amount = (float) ($invoice->amount ?? 0);
        $invoice->amount = (float) ($invoice->base_amount ?? $invoice->amount ?? 0);
        return $invoice;
    })->sortByDesc(function ($invoice) {
        return $invoice->updated_at ?? $invoice->created_at ?? '';
    });
    $pendingProgramme = $invoices->filter(fn ($invoice) =>
        ($invoice->description ?? '') === 'UNIVERSITY OF MAIDUGURI-1000127 FEES' &&
        in_array(strtolower((string) ($invoice->status ?? '')), ['pending', 'processing'], true)
    );
    $optionalServices = collect($optionalServices ?? []);
    $staffServices = $isStaff ? $optionalServices : collect();
    // Kept as the initial selection for the shared amount markup; JavaScript
    // updates it whenever staff choose another published service.
    $staffInitialService = $staffServices->first();
    // Backwards-compatible alias for the shared initial amount markup.
    $staffIdCardService = $staffInitialService;
    $optionalDescriptions = $optionalServices->pluck('label')->filter()->push('ID CARDS')->unique()->values();
    $pendingOptionalServices = $invoices->filter(fn ($invoice) =>
        in_array(strtolower((string) ($invoice->status ?? '')), ['pending', 'processing'], true) &&
        $optionalDescriptions->contains((string) ($invoice->description ?? ''))
    );
    $paidInvoices = $invoices->filter(fn ($invoice) => ($invoice->status ?? '') === 'Paid');
    $staffPendingCount = $isStaff ? $pendingOptionalServices->count() : 0;
    $staffPaidCount = $isStaff ? $paidInvoices->count() : 0;
    // Staff may complete only one optional-service payment at a time. Keep
    // the first pending reference visible in the payment workspace so a page
    // refresh never brings back the create button while payment is waiting.
    $staffPendingInvoice = $isStaff ? $pendingOptionalServices->first() : null;

    $paymentData = [];
    $totalDue = 0;
    $totalPaid = 0;
    $schoolStatus = true;
    // Do not rely on a stale login-session value when determining whether a
    // student is returning.  The settings value is the source of truth.
    $currentSession = \App\Http\Controllers\SystemSettingsController::getSystemSession();
    $entrySession = $student?->session_of_entry;
    $programCode = $student?->program;
    $entryLevel = $student?->level_of_entry;
    $recoveryBalance = !$isAlumni && !$isStaff && $student
        ? \App\Support\ReturningStudentFeeBalance::forUser(session('id'))
        : [
            'is_returning' => false,
            'session' => '2025/2026',
            'assessed' => 0.0,
            'paid' => 0.0,
            'balance' => 0.0,
        ];
    $forceFullProgrammePayment = !$isAlumni && !$isStaff
        && !empty($recoveryBalance['is_returning'])
        && (float) ($recoveryBalance['balance'] ?? 0) > 0;

    if (!$isAlumni && !$isStaff && $student) {
        if ($currentSession === session('student_session')) {
            $due = (float) (DB::table('school_fees')
                ->where(['program' => $programCode, 'level' => $entryLevel, 'type' => 'NEW'])
                ->value('amount') ?? 0);
            $paid = (float) $paidInvoices
                ->filter(fn ($invoice) => ($invoice->description ?? '') === 'UNIVERSITY OF MAIDUGURI-1000127 FEES')
                ->sum(fn ($invoice) => (float) ($invoice->base_amount ?? $invoice->amount ?? 0));
            $totalDue = $due;
            $totalPaid = $paid;
            $paymentData[] = ['session' => $currentSession, 'amount' => $due, 'paid' => $paid];
        } else {
            // Returning students clear the complete recovery balance before
            // entering the active session. Keep the displayed session fixed
            // to the recovery session (2025/2026 by default), even when the
            // balance contains older unpaid session rows.
            if (!empty($recoveryBalance['is_returning'])) {
                $totalDue = (float) ($recoveryBalance['assessed'] ?? 0);
                $totalPaid = (float) ($recoveryBalance['paid'] ?? 0);
                $paymentData[] = [
                    'session' => $recoveryBalance['session'],
                    'amount' => $totalDue,
                    'paid' => $totalPaid,
                ];
                $schoolStatus = true;
            } else {
                $history = DB::table('session_history')->where('username', session('id_number'))->orderBy('session')->get();
                $hasEligibleSession = false;

                foreach ($history as $record) {
                    $status = strtoupper((string) ($record->status ?? ''));
                    if (in_array($status, ['PROCEED', 'REPEAT', 'PENDING'], true)) {
                        $hasEligibleSession = true;
                    }

                    $feeType = $record->session === $entrySession ? 'NEW' : 'RETURNING';
                    $due = (float) (DB::table('school_fees')
                        ->where(['program' => $programCode, 'level' => $record->level, 'type' => $feeType])
                        ->value('amount') ?? 0);
                    $paid = (float) $paidInvoices
                        ->filter(fn ($invoice) =>
                            ($invoice->description ?? '') === 'UNIVERSITY OF MAIDUGURI-1000127 FEES' &&
                            ($invoice->session ?? '') === $record->session
                        )
                        ->sum(fn ($invoice) => (float) ($invoice->base_amount ?? $invoice->amount ?? 0));

                    $totalDue += $due;
                    $totalPaid += $paid;
                    $paymentData[] = ['session' => $record->session, 'amount' => $due, 'paid' => $paid];
                }

                $schoolStatus = $hasEligibleSession;
            }
        }
    }

    $remaining = max(0, $totalDue - $totalPaid);
    $programmePaid = $totalPaid > 0;
    $programmeCovered = $totalDue > 0 && $remaining <= 0;
    $programmeConfigured = $totalDue > 0;
    $programTitle = $programCode ? DB::table('program')->where('code', $programCode)->value('title') : null;
@endphp

<div class="main-body ug-payment-page {{ $isStaff ? 'staff-payment-page' : '' }}">
    <div class="page-wrapper">
        @if (!$student)
            <div class="alert alert-danger shadow-sm">{{ $isStaff ? 'Your staff record could not be found. Please contact Human Resources.' : 'Your student record could not be found. Please contact Student Affairs.' }}</div>
        @else
            @if (!$isAlumni && !$isStaff)
                <div class="payment-summary-grid mb-4">
                    <div class="payment-summary-card summary-primary">
                        <span class="summary-icon"><i class="fas fa-graduation-cap"></i></span>
                        <div><small>Programme</small><strong>{{ $programTitle ?: $programCode ?: 'Not set' }}</strong><span>Current level: {{ $student->level ?: 'Not set' }}</span></div>
                    </div>
                    <div class="payment-summary-card summary-info">
                        <span class="summary-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                        <div><small>Total programme fee</small><strong>₦{{ number_format($totalDue, 2) }}</strong><span>{{ count($paymentData) }} session{{ count($paymentData) === 1 ? '' : 's' }} recorded</span></div>
                    </div>
                    <div class="payment-summary-card summary-success">
                        <span class="summary-icon"><i class="fas fa-check-circle"></i></span>
                        <div><small>Paid so far</small><strong>₦{{ number_format($totalPaid, 2) }}</strong><span>{{ $programmeCovered ? 'Programme fee covered' : ($programmePaid ? 'Part payment recorded' : 'No payment recorded') }}</span></div>
                    </div>
                    <div class="payment-summary-card {{ $remaining > 0 ? 'summary-warning' : 'summary-success' }}">
                        <span class="summary-icon"><i class="fas {{ $remaining > 0 ? 'fa-wallet' : 'fa-check' }}"></i></span>
                        <div><small>Outstanding balance</small><strong>₦{{ number_format($remaining, 2) }}</strong><span>Registration is not blocked</span></div>
                    </div>
                </div>
            @elseif ($isStaff)
                <div class="staff-payment-hero mb-4">
                    <div class="staff-payment-hero-main"><span class="staff-hero-mark"><i class="fas fa-wallet"></i></span><div><span class="staff-hero-kicker">STAFF PAYMENTS</span><h1>Payments made simple</h1><p>Choose a service, create your payment reference and track everything from one place.</p></div></div>
                    <div class="staff-account-chip"><span class="staff-account-avatar"><i class="fas fa-user-tie"></i></span><span><small>Signed in as</small><strong>{{ $student->fullname ?? 'Staff account' }}</strong></span></div>
                </div>
                <div class="staff-kpi-grid mb-4">
                    <div class="staff-kpi"><span class="staff-kpi-icon staff-kpi-blue"><i class="fas fa-list-check"></i></span><div><small>Available services</small><strong>{{ $staffServices->count() }}</strong><span>Choose what you need</span></div></div>
                    <div class="staff-kpi"><span class="staff-kpi-icon staff-kpi-amber"><i class="fas fa-clock"></i></span><div><small>Pending payments</small><strong data-staff-pending-count>{{ $staffPendingCount }}</strong><span>Waiting for completion</span></div></div>
                    <div class="staff-kpi"><span class="staff-kpi-icon staff-kpi-green"><i class="fas fa-circle-check"></i></span><div><small>Completed payments</small><strong data-staff-paid-count>{{ $staffPaidCount }}</strong><span>Receipts available</span></div></div>
                </div>
            @else
                <div class="payment-summary-grid alumni-payment-summary mb-4">
                    <div class="payment-summary-card summary-primary">
                        <span class="summary-icon"><i class="fas fa-user-graduate"></i></span>
                        <div><small>Account</small><strong>Alumni</strong><span>{{ $student->fullname ?? 'Alumni account' }}</span></div>
                    </div>
                    <div class="payment-summary-card summary-info">
                        <span class="summary-icon"><i class="fas fa-layer-group"></i></span>
                        <div><small>Available services</small><strong>{{ $optionalServices->count() }}</strong><span>Published by the accounts office</span></div>
                    </div>
                    <div class="payment-summary-card summary-success">
                        <span class="summary-icon"><i class="fas fa-receipt"></i></span>
                        <div><small>Payment records</small><strong>{{ $invoices->count() }}</strong><span>Receipts remain available below</span></div>
                    </div>
                    <div class="payment-summary-card summary-warning">
                        <span class="summary-icon"><i class="fas fa-shield-alt"></i></span>
                        <div><small>Payment access</small><strong>Available</strong><span>Programme fees do not apply</span></div>
                    </div>
                </div>
            @endif

            @if ($isStaff)
                <div class="staff-workspace-grid">
                <section class="staff-payment-panel mb-4" aria-labelledby="staffPaymentTitle">
                    <div class="staff-payment-panel-head">
                        <div class="staff-payment-icon"><i class="fas fa-wallet"></i></div>
                        <div><span class="payment-eyebrow">STAFF PAYMENTS</span><h2 id="staffPaymentTitle">Make a payment</h2><p>Choose a service, enter your contact details and create one payment reference. You can complete and verify it from the payment history below.</p></div><button type="button" class="staff-panel-toggle" id="staffPaymentToggle" aria-expanded="{{ $staffPendingInvoice ? 'true' : 'false' }}" aria-controls="staffPaymentPanelBody"><span>{{ $staffPendingInvoice ? 'View pending payment' : 'Open payment form' }}</span><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                    </div>
                    <div id="staffPaymentPanelBody" class="staff-payment-panel-body" @if (!$staffPendingInvoice) hidden @endif>
                    @if ($staffPendingInvoice)
                        <div id="staffActivePaymentCard" class="staff-active-payment-card" data-invoice-id="{{ $staffPendingInvoice->id }}" data-rrr="{{ $staffPendingInvoice->rrr }}">
                            <div class="staff-active-payment-top">
                                <div><span class="staff-active-kicker"><i class="fas fa-clock"></i> PAYMENT OPEN</span><h3>{{ $staffPendingInvoice->description ?: 'Payment' }}</h3><p>Complete, verify or cancel this payment before creating another reference.</p></div>
                                <span class="staff-active-status"><i class="fas fa-hourglass-half"></i> {{ ucfirst(strtolower((string) ($staffPendingInvoice->status ?? 'Pending'))) }}</span>
                            </div>
                            <div class="staff-active-payment-details">
                                <div><small>Amount</small><strong>₦{{ number_format((float) ($staffPendingInvoice->amount ?? 0), 2) }}</strong></div>
                                <div><small>Payment reference</small><strong class="staff-active-rrr">{{ $staffPendingInvoice->rrr ?: 'Not available' }}</strong></div>
                                <div><small>Started</small><strong>{{ !empty($staffPendingInvoice->created_at) ? \Carbon\Carbon::parse($staffPendingInvoice->created_at)->format('d M Y, h:i A') : 'Recently' }}</strong></div>
                            </div>
                            <div class="staff-active-payment-actions">
                                @if (filled($staffPendingInvoice->rrr))
                                    <button type="button" class="btn btn-primary js-paynow" data-rrr="{{ $staffPendingInvoice->rrr }}" data-amount="{{ (float) ($staffPendingInvoice->gross_amount ?? $staffPendingInvoice->amount) }}"><i class="fas fa-credit-card"></i> Pay now</button>
                                    <button type="button" class="btn btn-outline-primary js-staff-verify" data-rrr="{{ $staffPendingInvoice->rrr }}"><i class="fas fa-sync-alt"></i> Verify payment</button>
                                @else
                                    <span class="text-muted small align-self-center"><i class="fas fa-hourglass-half"></i> Reference is still being prepared</span>
                                @endif
                                <button type="button" class="btn btn-outline-danger js-active-cancel" data-invoice-id="{{ $staffPendingInvoice->id }}"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                            <div class="staff-active-payment-note"><i class="fas fa-circle-info"></i><span>After Remita confirms your payment, select <strong>Verify payment</strong> to make your receipt available.</span></div>
                        </div>
                    @endif
                    @if ($staffServices->isNotEmpty())
                        <div id="staffPaymentFormWrap" @if ($staffPendingInvoice) hidden @endif>
                        <form id="staffPaymentForm" action="{{ route('student.optional-service') }}" method="GET" novalidate>
                            <div class="staff-payment-service"><label for="staffPaymentService">Payment service</label><select id="staffPaymentService" name="service" class="form-control" required>@foreach ($staffServices as $service)<option value="{{ $service['key'] }}" data-amount="{{ $service['amount'] ?? 0 }}">{{ $service['label'] }}@if(($service['key'] ?? '') === 'id_card') (staff identity card)@endif</option>@endforeach</select></div>
                            <div class="staff-payment-fields">
                                <div><label for="staffPaymentEmail">Email address</label><input id="staffPaymentEmail" name="email" type="email" class="form-control" autocomplete="email" placeholder="you@example.com" required></div>
                                <div><label for="staffPaymentPhone">Phone number</label><input id="staffPaymentPhone" name="phone" type="tel" class="form-control" autocomplete="tel" placeholder="08012345678" required></div>
                            </div>
                            <div class="staff-payment-amount"><span>Identity card fee</span><strong>₦{{ number_format((float) ($staffIdCardService['amount'] ?? 0), 2) }}</strong></div>
                            <div id="staffPaymentStatus" class="staff-payment-status" role="status" aria-live="polite"></div>
                            <button id="staffPaymentSubmit" type="submit" class="btn btn-primary btn-lg w-100"><i class="fas fa-file-invoice-dollar"></i> Create payment reference</button>
                        </form>
                        </div>
                    @else
                        <div class="empty-payment-state compact"><i class="fas fa-clock"></i><h6>No staff payment service is available</h6><p>The accounts office has not published a payment service for staff yet. Please try again later.</p></div>
                    @endif
                    </div>
                </section>
                <div class="staff-payment-tools mb-4"><button type="button" class="payment-action-card" data-bs-toggle="modal" data-bs-target="#verifyInvoiceModal"><span class="action-icon action-green"><i class="fas fa-search-dollar"></i></span><span><strong>Verify a payment</strong><small>Check a Remita reference after paying</small></span><i class="fas fa-chevron-right action-chevron"></i></button></div>
                <aside class="staff-help-panel mb-4">
                    <div class="staff-help-heading"><span class="staff-help-icon"><i class="fas fa-circle-info"></i></span><div><h3>Payment help</h3><p>Follow these three simple steps.</p></div></div>
                    <ol class="staff-payment-steps"><li><span>1</span><div><strong>Create a reference</strong><small>Choose a service and enter your contact details.</small></div></li><li><span>2</span><div><strong>Complete payment</strong><small>Open Pay Now on the pending payment below.</small></div></li><li><span>3</span><div><strong>Verify and download</strong><small>Verify the reference, then download your receipt.</small></div></li></ol>
                    <div class="staff-inline-verify"><div><strong>Already paid?</strong><small>Enter your reference to check the status.</small></div><form id="staffVerifyForm"><div class="staff-verify-row"><input name="rrr" inputmode="numeric" maxlength="12" placeholder="12-digit reference" required><button type="submit"><i class="fas fa-check"></i> Verify</button></div></form></div>
                </aside>
                </div>
            @else
            <div class="payment-action-grid mb-4">
                @if (!$isAlumni && !$isStaff)
                    <button type="button" class="payment-action-card" data-bs-toggle="modal" data-bs-target="#schoolFeesModal">
                        <span class="action-icon action-blue"><i class="fas fa-school"></i></span>
                        <span><strong>Programme fees</strong><small>View balance and generate an invoice</small></span>
                        <i class="fas fa-chevron-right action-chevron"></i>
                    </button>
                @endif
                <button type="button" class="payment-action-card" data-bs-toggle="modal" data-bs-target="#optionalServicesModal">
                    <span class="action-icon action-purple"><i class="fas fa-id-card"></i></span>
                    <span><strong>{{ $isStaff ? 'Staff identity card' : 'Optional services' }}</strong><small>{{ $isStaff ? 'Pay for your staff identity card' : 'Pay an administrator-registered service' }}</small></span>
                    <i class="fas fa-chevron-right action-chevron"></i>
                </button>
                <button type="button" class="payment-action-card" data-bs-toggle="modal" data-bs-target="#verifyInvoiceModal">
                    <span class="action-icon action-green"><i class="fas fa-search-dollar"></i></span>
                    <span><strong>Verify a payment</strong><small>Check any Remita RRR status</small></span>
                    <i class="fas fa-chevron-right action-chevron"></i>
                </button>
                @if (!$isAlumni && !$isStaff)
                    <a class="payment-action-card payment-complaint-action" href="{{ route('payment-issues.index') }}">
                        <span class="action-icon action-red"><i class="fas fa-triangle-exclamation"></i></span>
                        <span><strong>Missing a payment?</strong><small>Report a payment or check an earlier report</small></span>
                        <i class="fas fa-chevron-right action-chevron"></i>
                    </a>
                @endif
            </div>
            @endif

            <section id="payment-history" style="scroll-margin-top:105px" class="card border-0 shadow-sm payment-history-card">
                <div class="card-header payment-section-header">
                    <div><h5><i class="fas fa-history"></i> {{ $isStaff ? 'Your payment history' : 'Payment history' }}</h5><p>{{ $isStaff ? 'Track every reference, status and receipt in one place.' : 'Pending payments can be completed with the secure Remita PayNow widget.' }}</p></div>
                    <span class="history-count" data-staff-record-count>{{ $invoices->count() }} record{{ $invoices->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="card-body p-0">
                    @if ($invoices->isEmpty() && !$isStaff)
                        <div class="empty-payment-state" data-staff-empty-state><i class="fas fa-receipt"></i><h6>{{ $isStaff ? 'No identity-card payment yet' : 'No payment records yet' }}</h6><p>{{ $isStaff ? 'Create a payment reference above to get started.' : 'Generate a programme-fee or optional-service invoice to get started.' }}</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table payment-history-table mb-0">
                                <thead><tr><th>Payment</th><th>Session</th><th>Amount</th><th>Reference</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    @if ($invoices->isEmpty() && $isStaff)
                                        <tr data-staff-empty-row><td colspan="6"><div class="empty-payment-state"><i class="fas fa-receipt"></i><h6>No identity-card payment yet</h6><p>Create a payment reference above to get started.</p></div></td></tr>
                                    @endif
                                    @foreach ($invoices as $invoice)
                                        @php
                                            $status = strtolower((string) ($invoice->status ?? 'unknown'));
                                            $isPending = in_array($status, ['pending', 'processing'], true);
                                            $invoiceDescription = (string) ($invoice->description ?? '');
                                            $invoiceCategory = $invoiceDescription === 'UNIVERSITY OF MAIDUGURI-1000127 FEES'
                                                ? (($invoice->fees_type ?? '') === 'nelfund' ? 'NELFUND programme fee' : 'Self-sponsored programme fee')
                                                : ($optionalDescriptions->contains($invoiceDescription) ? 'Optional service' : 'Student payment');
                                        @endphp
                                        <tr data-invoice-id="{{ $invoice->id }}" data-invoice-rrr="{{ $invoice->rrr }}">
                                            <td data-label="Payment"><strong>{{ $invoice->description ?: 'Payment' }}</strong></td>
                                            <td data-label="Session">{{ $invoice->session ?: '—' }}</td>
                                            <td data-label="Amount"><strong>₦{{ number_format((float) $invoice->amount, 2) }}</strong><small>{{ $invoiceCategory }}</small></td>
                                            <td data-label="Reference"><span class="reference-value">{{ $invoice->rrr ?: ($invoice->orderId ?: 'N/A') }}</span></td>
                                            <td data-label="Status"><span class="payment-status status-{{ $status }}"><i class="fas {{ $status === 'paid' ? 'fa-check-circle' : (in_array($status, ['pending', 'processing'], true) ? 'fa-clock' : 'fa-info-circle') }}"></i>{{ ucfirst($status) }}</span></td>
                                            <td data-label="Action" class="text-end">
                                                @if ($isPending)
                                                    <div class="payment-row-actions">
                                                        @if (filled($invoice->rrr))
                                                            <button type="button" class="btn btn-primary btn-sm js-paynow" data-rrr="{{ $invoice->rrr }}" data-amount="{{ (float) ($invoice->gross_amount ?? $invoice->amount) }}" aria-label="Pay this open invoice" title="Pay this open invoice"><i class="fas fa-credit-card"></i> Pay now</button>
                                                            <a class="btn btn-light btn-sm {{ $isStaff ? 'js-staff-verify' : '' }}" href="{{ url('/verify/' . urlencode($invoice->rrr)) }}" aria-label="Verify this payment" title="Verify this payment"><i class="fas fa-sync-alt"></i><span class="d-none d-lg-inline"> Verify</span></a>
                                                        @else
                                                            <span class="text-muted small align-self-center"><i class="fas fa-hourglass-half"></i> Preparing reference</span>
                                                        @endif
                                                        <form action="{{ route('student.payment.cancel', $invoice->id) }}" method="POST" class="d-inline {{ $isStaff ? 'js-staff-cancel' : '' }}" data-invoice-id="{{ $invoice->id }}" onsubmit="return confirm('Cancel this open payment? You can create a new invoice afterwards.');">
                                                            @csrf
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Cancel this open payment" title="Cancel this open payment"><i class="fas fa-times"></i><span class="d-none d-lg-inline"> Cancel</span></button>
                                                        </form>
                                                    </div>
                                                @elseif ($status === 'paid')
                                                    <a class="btn btn-outline-success btn-sm" href="{{ route('print.receipt', $invoice->rrr ?: '0') }}"><i class="fas fa-download"></i> Receipt</a>
                                                @else
                                                    <span class="text-muted small">No action</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </div>
</div>

@if ($student)
    @if (!$isAlumni && !$isStaff)
    <div class="modal fade" id="schoolFeesModal" tabindex="-1" aria-labelledby="schoolFeesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content payment-modal">
            <div class="modal-header"><div><span class="modal-kicker">PROGRAMME FEES</span><h5 class="modal-title" id="schoolFeesModalLabel">Programme fee payment</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="fee-overview-grid">
                    <div><small>Total assessed</small><strong>₦{{ number_format($totalDue, 2) }}</strong></div><div><small>Paid</small><strong class="text-success">₦{{ number_format($totalPaid, 2) }}</strong></div><div><small>Balance</small><strong class="{{ $remaining > 0 ? 'text-danger' : ($programmeConfigured ? 'text-success' : 'text-warning') }}">₦{{ number_format($remaining, 2) }}</strong></div>
                </div>
                @if ($paymentData)
                    <div class="session-fee-list">@foreach ($paymentData as $fee)<div class="session-fee-row"><span><strong>{{ $fee['session'] }}</strong><small>Amount paid: ₦{{ number_format($fee['paid'], 2) }}</small></span><strong>₦{{ number_format($fee['amount'], 2) }}</strong></div>@endforeach</div>
                @endif
                @if ($forceFullProgrammePayment)
                    <div class="pending-notice mb-3"><i class="fas fa-lock"></i><div><strong>Full outstanding balance required</strong><span>Your outstanding programme fees must be paid in full for {{ $recoveryBalance['session'] }} before you can use the new academic session.</span></div></div>
                @endif
                @if ($pendingProgramme->isNotEmpty())
                    <div class="pending-notice"><i class="fas fa-clock"></i><div><strong>Pending invoice available</strong><span>Complete it with the PayNow button in your payment history.</span></div></div>
                @elseif (!$programmeConfigured)
                    <div class="pending-notice fee-not-ready"><i class="fas fa-info-circle"></i><div><strong>Fee schedule not available</strong><span>Your programme fee has not been configured for this session yet. Please try again later or contact the accounts office.</span></div></div>
                @elseif ($remaining > 0 && $schoolStatus)
                    <form action="{{ url('/invoices/school-fees') }}" method="GET" class="payment-generate-form">
                        <input type="hidden" name="page" value="school-fees"><input type="hidden" name="try" value="second">
                        <label for="programmeAmount">Amount to pay</label>
                        <select id="programmeAmount" name="amount" class="form-control" required>
                            <option value="">Select an amount</option>
                            @if ($forceFullProgrammePayment)
                                <option value="{{ $remaining }}">Full outstanding balance</option>
                            @else
                            @if ($programmePaid)<option value="{{ $remaining }}">Full balance — ₦{{ number_format($remaining, 2) }}</option>@else<option value="{{ $remaining }}">Full payment — ₦{{ number_format($remaining, 2) }}</option><option value="{{ $remaining * 0.5 }}">Half payment — ₦{{ number_format($remaining * 0.5, 2) }}</option>@endif
                            @endif
                        </select>
                        <label for="programmeEmail">Active email address</label><input id="programmeEmail" type="email" name="email" class="form-control" placeholder="you@example.com" required>
                        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fas fa-file-invoice-dollar"></i> Generate Remita invoice</button>
                    </form>
                @elseif (!$schoolStatus)
                    <div class="empty-payment-state compact"><i class="fas fa-hourglass-half"></i><h6>Academic status pending</h6><p>Programme fees will be available when your academic status is updated.</p></div>
                @else
                    <div class="success-notice"><i class="fas fa-check-circle"></i><div><strong>Programme fee covered</strong><span>No programme-fee balance is currently due.</span></div></div>
                @endif
            </div>
        </div></div>
    </div>
    @endif

    <div class="modal fade" id="optionalServicesModal" tabindex="-1" aria-labelledby="optionalServicesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content payment-modal">
            <div class="modal-header"><div><span class="modal-kicker">{{ $isStaff ? 'STAFF ID CARD' : 'OPTIONAL SERVICES' }}</span><h5 class="modal-title" id="optionalServicesModalLabel">{{ $isStaff ? 'Pay for your staff identity card' : 'Pay for a service' }}</h5><p class="text-muted small mb-0">{{ $isStaff ? 'Complete the confirmed payment before your card is prepared.' : 'These services are published by the accounts office. Programme fees are handled separately.' }}</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                @if ($pendingOptionalServices->isNotEmpty())
                                    <div class="pending-notice mb-3"><i class="fas fa-clock"></i><div><strong>Open optional-service invoice</strong><span>Complete, verify or cancel the open invoice from Payment history before creating another one for the same service.</span></div></div>
                @endif
                @if ($optionalServices->isEmpty())
                    <div class="empty-payment-state compact"><i class="fas fa-concierge-bell"></i><h6>{{ $isStaff ? 'Staff ID-card payment is unavailable' : 'No optional service is available' }}</h6><p>{{ $isStaff ? 'The accounts office has not enabled the staff identity-card fee yet.' : 'The accounts office has not published any optional service for students yet.' }}</p></div>
                @else
                    <form action="{{ route('student.optional-service') }}" method="GET" class="payment-generate-form">
                        <label for="optionalService">Service</label>
                        <select id="optionalService" name="service" class="form-control" required>
                            <option value="">Select a service</option>
                            @foreach ($optionalServices as $service)
                                <option value="{{ $service['key'] }}">{{ $service['label'] }} — ₦{{ number_format((float) ($service['amount'] ?? 0), 2) }}</option>
                            @endforeach
                        </select>
                        <label for="optionalPhone">Active phone number</label><input id="optionalPhone" type="tel" name="phone" class="form-control" placeholder="080..." required>
                        <label for="optionalEmail">Active email address</label><input id="optionalEmail" type="email" name="email" class="form-control" placeholder="you@example.com" required>
                        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fas fa-file-invoice-dollar"></i> Generate Remita invoice</button>
                    </form>
                @endif
            </div>
        </div></div>
    </div>

    <div class="modal fade" id="verifyInvoiceModal" tabindex="-1" aria-labelledby="verifyInvoiceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content payment-modal"><div class="modal-header"><div><span class="modal-kicker">REMITA</span><h5 class="modal-title" id="verifyInvoiceModalLabel">Verify payment</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><form action="{{ url('/verify') }}" method="GET"><div class="modal-body"><label for="verifyRrr">Remita Retrieval Reference</label><input id="verifyRrr" name="rrr" class="form-control form-control-lg" placeholder="Enter your RRR" required><small class="text-muted d-block mt-2">Use the 12-digit reference on your Remita invoice.</small></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Verify</button></div></form></div></div>
    </div>
@endif

<style>
    .ug-payment-page { background: #f6f8fc; min-height: calc(100vh - 80px); }
    .payment-hero { background: linear-gradient(135deg,#0b4edb,#153b8f); color:#fff; overflow:hidden; }
    .payment-hero-content { display:flex; justify-content:space-between; gap:24px; align-items:center; padding:32px; }
    .payment-eyebrow { display:inline-flex; gap:8px; align-items:center; text-transform:uppercase; letter-spacing:.08em; font-size:.72rem; opacity:.8; }
    .payment-hero h2 { margin:8px 0 6px; font-weight:700; }.payment-hero p { margin:0; opacity:.85; }.payment-context { min-width:220px; text-align:right; display:flex; flex-direction:column; gap:4px; font-size:.85rem; opacity:.9; }.payment-context strong { font-size:1.05rem; }.payment-context i { margin-right:5px; }
    .payment-summary-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; }.payment-summary-card { background:#fff; border-radius:14px; padding:18px; display:flex; gap:14px; align-items:flex-start; box-shadow:0 4px 16px rgba(24,39,75,.06); border-left:4px solid transparent; }.summary-primary{border-color:#2563eb}.summary-info{border-color:#0891b2}.summary-success{border-color:#16a34a}.summary-warning{border-color:#f59e0b}.summary-icon { width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:#eff6ff;color:#2563eb;flex:none; }.summary-info .summary-icon{background:#ecfeff;color:#0891b2}.summary-success .summary-icon{background:#f0fdf4;color:#16a34a}.summary-warning .summary-icon{background:#fffbeb;color:#d97706}.payment-summary-card small,.payment-summary-card span{display:block;color:#6b7280;font-size:.78rem}.payment-summary-card strong{display:block;color:#172033;font-size:1.12rem;line-height:1.35;margin:3px 0}.payment-summary-card > div{min-width:0}.payment-summary-card strong{overflow-wrap:anywhere}
    .payment-action-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; }.payment-action-card { border:1px solid #e5eaf2; background:#fff; border-radius:14px; padding:18px; display:flex; align-items:center; gap:13px; text-align:left; transition:.2s; width:100%; }.payment-action-card:hover{border-color:#2563eb; box-shadow:0 8px 24px rgba(37,99,235,.1); transform:translateY(-1px)}.payment-action-card>span:nth-child(2){display:flex;flex-direction:column;flex:1}.payment-action-card strong{color:#172033}.payment-action-card small{color:#6b7280;margin-top:3px}.action-icon{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;flex:none}.action-blue{background:#eff6ff;color:#2563eb}.action-purple{background:#f5f3ff;color:#7c3aed}.action-green{background:#f0fdf4;color:#16a34a}.action-chevron{color:#9ca3af}
    .payment-history-card{overflow:hidden}.payment-section-header{display:flex;justify-content:space-between;align-items:center;gap:16px;background:#fff;padding:20px 24px;border-bottom:1px solid #edf0f5}.payment-section-header h5{margin:0;font-weight:700;color:#172033}.payment-section-header h5 i{color:#2563eb;margin-right:8px}.payment-section-header p{margin:5px 0 0;color:#6b7280;font-size:.84rem}.history-count{background:#eff6ff;color:#2563eb;padding:7px 11px;border-radius:99px;font-size:.78rem;white-space:nowrap}.payment-history-table thead th{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;background:#f8fafc;border:0;padding:13px 18px}.payment-history-table tbody td{padding:16px 18px;vertical-align:middle;border-color:#edf0f5;color:#273247}.payment-history-table td strong{display:block}.payment-history-table td small{display:block;color:#7b8494;font-size:.78rem;margin-top:3px}.reference-value{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.82rem;color:#334155}.payment-status{display:inline-flex;align-items:center;gap:6px;border-radius:99px;padding:6px 10px;font-size:.75rem;font-weight:600}.status-paid{background:#ecfdf3;color:#15803d}.status-pending{background:#fff7ed;color:#c2410c}.status-unknown{background:#f1f5f9;color:#475569}.payment-row-actions{display:flex;justify-content:flex-end;gap:6px}.payment-row-actions .btn{white-space:nowrap}.empty-payment-state{text-align:center;padding:48px 24px;color:#6b7280}.empty-payment-state i{font-size:2rem;color:#a8b3c6;margin-bottom:10px}.empty-payment-state h6{color:#273247;margin:0 0 5px}.empty-payment-state p{margin:0}.empty-payment-state.compact{padding:26px 12px}
    .payment-modal{border:0;border-radius:16px;overflow:hidden}.payment-modal .modal-header{padding:20px 24px;border-bottom:1px solid #edf0f5}.modal-kicker{display:block;color:#2563eb;font-size:.68rem;font-weight:700;letter-spacing:.08em;margin-bottom:4px}.payment-modal .modal-title{font-weight:700;color:#172033}.payment-modal .modal-body{padding:24px}.payment-modal label{font-size:.82rem;font-weight:600;color:#374151;margin:14px 0 6px;display:block}.payment-modal label:first-child{margin-top:0}.payment-generate-form .form-control{min-height:46px;border-color:#dbe2ec}.payment-generate-form button{margin-top:20px}.fee-overview-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:18px}.fee-overview-grid>div{background:#f8fafc;border-radius:10px;padding:14px}.fee-overview-grid small{display:block;color:#6b7280;font-size:.74rem}.fee-overview-grid strong{display:block;font-size:1.05rem;margin-top:3px}.session-fee-list{border:1px solid #edf0f5;border-radius:10px;margin-bottom:18px}.session-fee-row{padding:11px 14px;display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #edf0f5}.session-fee-row:last-child{border-bottom:0}.session-fee-row span{display:flex;flex-direction:column}.session-fee-row small{color:#6b7280;font-size:.76rem;margin-top:2px}.pending-notice,.success-notice{display:flex;gap:12px;align-items:flex-start;border-radius:11px;padding:14px;background:#fff7ed;color:#9a3412}.pending-notice>i{margin-top:2px}.pending-notice strong,.success-notice strong{display:block}.pending-notice span,.success-notice span{display:block;font-size:.8rem;margin-top:3px;color:#6b7280}.success-notice{background:#f0fdf4;color:#15803d}.id-card-fee-banner{display:flex;gap:14px;align-items:center;background:#f5f3ff;border-radius:12px;padding:18px;color:#6d28d9;margin-bottom:18px}.id-card-fee-banner i{font-size:1.7rem}.id-card-fee-banner small,.id-card-fee-banner strong{display:block}.id-card-fee-banner small{font-size:.78rem;color:#6b7280}.id-card-fee-banner strong{font-size:1.3rem}
    .optional-service-help{display:flex;gap:8px;align-items:flex-start;margin-top:10px;padding:10px 12px;border-radius:10px;background:#f8fafc;color:#64748b;font-size:.78rem;line-height:1.45}.optional-service-help i{color:#2563eb;margin-top:2px}
    .staff-payment-panel{background:#fff;border:1px solid #e5eaf2;border-radius:18px;box-shadow:0 8px 26px rgba(24,39,75,.07);padding:24px}.staff-payment-panel-head{display:flex;align-items:flex-start;gap:16px;padding-bottom:20px;border-bottom:1px solid #edf0f5}.staff-payment-icon{width:52px;height:52px;display:grid;place-items:center;flex:none;border-radius:15px;background:#eff6ff;color:#2563eb;font-size:1.35rem}.staff-payment-panel-head h2{margin:4px 0 5px;color:#172033;font-size:1.35rem;font-weight:750}.staff-payment-panel-head p{margin:0;color:#64748b;max-width:680px;line-height:1.55;font-size:.9rem}.staff-payment-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:20px 0 14px}.staff-payment-fields label{display:block;margin:0 0 7px;color:#374151;font-size:.8rem;font-weight:650}.staff-payment-fields .form-control{height:48px;border-color:#dbe2ec;border-radius:10px}.staff-payment-amount{display:flex;align-items:center;justify-content:space-between;gap:12px;background:#f8fafc;border:1px solid #edf0f5;border-radius:11px;padding:13px 15px;margin-bottom:12px;color:#475569}.staff-payment-amount strong{font-size:1.15rem;color:#172033}.staff-payment-status{display:none;border-radius:10px;padding:11px 13px;margin:0 0 12px;font-size:.82rem;line-height:1.45}.staff-payment-status.is-visible{display:block}.staff-payment-status.is-error{background:#fff1f2;color:#be123c;border:1px solid #fecdd3}.staff-payment-status.is-success{background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0}.staff-payment-status.is-info{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}.staff-payment-panel button[type=submit]{min-height:49px}.staff-payment-tools{display:flex;justify-content:flex-end}.staff-payment-tools .payment-action-card{max-width:360px}.staff-payment-page .payment-summary-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.staff-payment-page .payment-summary-card:last-child{display:none}
    .staff-payment-service{margin-top:20px}.staff-payment-service label{display:block;margin:0 0 7px;color:#374151;font-size:.8rem;font-weight:650}.staff-payment-service .form-control{height:48px;border-color:#dbe2ec;border-radius:10px}
    .staff-payment-hero{display:flex;align-items:center;justify-content:space-between;gap:24px;padding:30px 32px;border-radius:20px;background:linear-gradient(115deg,#0f3b68 0%,#176fa6 62%,#1b8db0 100%);color:#fff;box-shadow:0 12px 30px rgba(13,61,104,.18)}.staff-payment-hero-main{display:flex;align-items:center;gap:17px;min-width:0}.staff-hero-mark{width:56px;height:56px;display:grid;place-items:center;border-radius:17px;background:rgba(255,255,255,.16);font-size:1.35rem;flex:none}.staff-hero-kicker{display:block;letter-spacing:.13em;font-size:.7rem;font-weight:750;opacity:.78}.staff-payment-hero h1{margin:4px 0 7px;font-size:1.8rem;font-weight:760;letter-spacing:-.02em}.staff-payment-hero p{margin:0;max-width:650px;color:rgba(255,255,255,.84);font-size:.92rem}.staff-account-chip{display:flex;align-items:center;gap:10px;padding:10px 13px;border-radius:13px;background:rgba(3,22,46,.22);min-width:220px}.staff-account-avatar{width:35px;height:35px;display:grid;place-items:center;border-radius:10px;background:rgba(255,255,255,.18)}.staff-account-chip small,.staff-account-chip strong{display:block}.staff-account-chip small{font-size:.68rem;color:rgba(255,255,255,.72)}.staff-account-chip strong{font-size:.8rem;max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.staff-kpi-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.staff-kpi{display:flex;align-items:center;gap:12px;padding:17px 18px;background:#fff;border:1px solid #e6edf5;border-radius:15px;box-shadow:0 5px 17px rgba(24,39,75,.05)}.staff-kpi-icon{width:39px;height:39px;display:grid;place-items:center;border-radius:11px;flex:none}.staff-kpi-blue{background:#eaf3ff;color:#1769aa}.staff-kpi-amber{background:#fff6df;color:#b87900}.staff-kpi-green{background:#eaf9f0;color:#17804b}.staff-kpi small,.staff-kpi span{display:block;color:#718096;font-size:.72rem}.staff-kpi strong{display:block;color:#14253b;font-size:1.22rem;line-height:1.2;margin:2px 0}.staff-workspace-grid{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(280px,.85fr);gap:16px;align-items:start}.staff-workspace-grid .staff-payment-panel{margin-bottom:0!important}.staff-help-panel{background:#fff;border:1px solid #e6edf5;border-radius:18px;padding:21px;box-shadow:0 7px 22px rgba(24,39,75,.05)}.staff-help-heading{display:flex;align-items:flex-start;gap:11px;padding-bottom:15px;border-bottom:1px solid #edf0f5}.staff-help-icon{width:37px;height:37px;display:grid;place-items:center;border-radius:11px;background:#eef7ff;color:#1677b4}.staff-help-heading h3{margin:0;color:#14253b;font-size:1rem}.staff-help-heading p{margin:3px 0 0;color:#718096;font-size:.75rem}.staff-payment-steps{list-style:none;padding:0;margin:17px 0 18px}.staff-payment-steps li{display:flex;align-items:flex-start;gap:10px;margin-bottom:14px}.staff-payment-steps li:last-child{margin-bottom:0}.staff-payment-steps li>span{width:24px;height:24px;display:grid;place-items:center;border-radius:50%;background:#edf5fb;color:#1769aa;font-size:.72rem;font-weight:750;flex:none}.staff-payment-steps strong,.staff-payment-steps small{display:block}.staff-payment-steps strong{color:#243b53;font-size:.78rem}.staff-payment-steps small{color:#718096;font-size:.71rem;line-height:1.4;margin-top:2px}.staff-inline-verify{border-radius:12px;background:#f7fafc;border:1px solid #e8eef5;padding:13px}.staff-inline-verify>div strong,.staff-inline-verify>div small{display:block}.staff-inline-verify>div strong{color:#243b53;font-size:.8rem}.staff-inline-verify>div small{color:#718096;font-size:.7rem;margin-top:2px}.staff-verify-row{display:flex;gap:7px;margin-top:10px}.staff-verify-row input{min-width:0;flex:1;border:1px solid #d6e0ea;border-radius:8px;padding:9px 10px;font-size:.75rem}.staff-verify-row button{border:0;border-radius:8px;background:#147bb5;color:#fff;padding:0 12px;font-weight:650;font-size:.73rem}.staff-payment-tools{display:none!important}.staff-payment-page .payment-history-card{margin-top:16px;border-radius:18px}.staff-payment-page .payment-section-header{padding:20px 22px}.staff-payment-page .payment-section-header h5{font-size:1.05rem}
    @media (max-width: 992px){.payment-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.payment-action-grid{grid-template-columns:1fr}.payment-context{text-align:left}}
    .staff-panel-toggle{display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(22,119,180,.22);background:#eef7ff;color:#12699f;border-radius:10px;padding:10px 13px;font-size:.75rem;font-weight:700;white-space:nowrap}.staff-panel-toggle i{transition:transform .2s}.staff-panel-toggle[aria-expanded=true] i{transform:rotate(180deg)}.staff-payment-panel-body{padding-top:2px}.staff-payment-panel-body[hidden]{display:none}.staff-workspace-grid .staff-payment-panel{margin-bottom:0!important}.staff-workspace-grid .staff-help-panel{margin-bottom:0!important}
    .staff-payment-page .staff-payment-panel,.staff-payment-page .staff-help-panel,.staff-payment-page .staff-kpi{color:#263f56}.staff-payment-page .staff-payment-panel-head h2,.staff-payment-page .staff-help-heading h3,.staff-payment-page .payment-history-card h5{color:#102a43}.staff-payment-page .staff-payment-panel-head p,.staff-payment-page .staff-help-heading p,.staff-payment-page .staff-payment-service label,.staff-payment-page .staff-payment-fields label{color:#526b80}.staff-payment-page .staff-payment-amount span,.staff-payment-page .staff-kpi small,.staff-payment-page .staff-kpi span,.staff-payment-page .staff-payment-steps small,.staff-payment-page .staff-inline-verify small{color:#61798d}.staff-payment-page .staff-kpi strong,.staff-payment-page .staff-payment-amount strong{color:#173b5c}.staff-payment-page .staff-panel-toggle{color:#0b5f91;background:#edf7ff}.staff-payment-page .staff-verify-row button{color:#fff;background:#116fa6}.staff-payment-page .payment-section-header p{color:#62798b}.staff-payment-page .payment-history-table td,.staff-payment-page .payment-history-table td strong{color:#2a435a}.staff-payment-page .payment-history-table td small{color:#6a8192}.staff-payment-page .payment-history-table .reference-value{color:#245272}.staff-payment-page .payment-history-table .text-muted{color:#657b8d!important}
    @media (max-width: 768px){.staff-payment-hero{align-items:flex-start;flex-direction:column;padding:22px 20px;gap:16px;border-radius:16px}.staff-payment-hero-main{align-items:flex-start}.staff-payment-hero h1{font-size:1.45rem}.staff-payment-hero p{font-size:.8rem;line-height:1.45}.staff-account-chip{width:100%;min-width:0}.staff-workspace-grid{grid-template-columns:1fr}.staff-help-panel{padding:17px}.staff-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.staff-kpi{padding:12px 9px;gap:7px;align-items:flex-start}.staff-kpi-icon{width:31px;height:31px;border-radius:8px;font-size:.75rem}.staff-kpi small,.staff-kpi span{font-size:.61rem;line-height:1.2}.staff-kpi strong{font-size:1rem}}
    @media (max-width: 576px){
        .ug-payment-page{margin:0 -5px;min-height:calc(100vh - 62px)}
        .ug-payment-page .page-wrapper{padding:12px 10px 28px}
        .payment-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-bottom:14px!important}
        .staff-payment-page .payment-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.staff-payment-page .payment-summary-card:last-child{display:flex}.staff-payment-panel{padding:16px;border-radius:13px}.staff-payment-panel-head{gap:11px;padding-bottom:15px}.staff-payment-icon{width:40px;height:40px;border-radius:11px;font-size:1rem}.staff-payment-panel-head h2{font-size:1.05rem}.staff-payment-panel-head p{font-size:.75rem;line-height:1.4}.staff-payment-fields{grid-template-columns:1fr;gap:11px;margin:15px 0 12px}.staff-payment-fields .form-control{height:48px}.staff-payment-amount{font-size:.78rem;padding:11px 12px}.staff-payment-amount strong{font-size:1rem}.staff-payment-tools{justify-content:stretch}.staff-payment-tools .payment-action-card{max-width:none}
        .payment-summary-card{min-width:0;min-height:96px;padding:13px 10px;border-left-width:3px;border-radius:11px;gap:8px;box-shadow:0 2px 10px rgba(24,39,75,.06);align-items:flex-start}
        .summary-icon{width:33px;height:33px;border-radius:9px;font-size:.85rem}
        .payment-summary-card small,.payment-summary-card span{font-size:.67rem;line-height:1.25}
        .payment-summary-card strong{font-size:.82rem;line-height:1.25;margin:2px 0;word-break:break-word}
        .payment-action-grid{gap:9px;margin-bottom:14px!important}
        .payment-action-card{min-height:68px;padding:12px 11px;border-radius:11px;gap:10px}
        .action-icon{width:34px;height:34px;border-radius:9px;font-size:.86rem}
        .payment-action-card strong{font-size:.87rem}.payment-action-card small{font-size:.7rem;line-height:1.25}.action-chevron{font-size:.75rem}
        .payment-history-card{border-radius:11px}.payment-section-header{padding:14px 13px;gap:8px;align-items:flex-start}.payment-section-header h5{font-size:.95rem}.payment-section-header h5 i{margin-right:5px}.payment-section-header p{font-size:.7rem;line-height:1.35;margin-top:4px}.history-count{font-size:.65rem;padding:5px 7px}
        .payment-history-table thead{display:none}.payment-history-table,.payment-history-table tbody,.payment-history-table tr,.payment-history-table td{display:block;width:100%}.payment-history-table tr{padding:13px 13px 11px;border-bottom:1px solid #edf0f5}.payment-history-table tr:last-child{border-bottom:0}.payment-history-table td{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:6px 0;border:0;text-align:right;font-size:.79rem;line-height:1.25}.payment-history-table td:before{content:attr(data-label);flex:0 0 auto;font-size:.64rem;text-transform:uppercase;letter-spacing:.04em;color:#7b8494;text-align:left;padding-top:1px}.payment-history-table td:first-child{display:block;text-align:left;padding-top:0;padding-bottom:9px}.payment-history-table td:first-child:before{display:none}.payment-history-table td:first-child strong{font-size:.86rem;line-height:1.3;overflow-wrap:anywhere}.payment-history-table td:first-child small{font-size:.7rem}.payment-history-table td:nth-child(4) .reference-value{max-width:62%;overflow-wrap:anywhere}.payment-row-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));width:100%;gap:6px}.payment-row-actions .btn{min-height:40px;padding:8px 5px;font-size:.72rem}.payment-history-table td:last-child{display:block;text-align:left;padding-top:9px}.payment-history-table td:last-child:before{display:none}
        .empty-payment-state{padding:34px 16px}.empty-payment-state i{font-size:1.6rem}.empty-payment-state h6{font-size:.9rem}.empty-payment-state p{font-size:.75rem}
        .modal-dialog{margin:.5rem}.payment-modal{border-radius:13px}.payment-modal .modal-header{padding:15px 16px}.payment-modal .modal-body{padding:16px}.payment-modal .modal-footer{padding:12px 16px;gap:7px}.payment-modal .modal-footer .btn{flex:1;min-height:44px}.payment-modal .modal-title{font-size:1rem}.payment-modal label{font-size:.76rem}.payment-generate-form .form-control,.payment-modal .form-control{min-height:48px;font-size:16px}.payment-generate-form button{min-height:49px;margin-top:17px;font-size:.88rem}.fee-overview-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.fee-overview-grid>div{padding:10px 8px}.fee-overview-grid small{font-size:.63rem}.fee-overview-grid strong{font-size:.84rem;overflow-wrap:anywhere}.session-fee-row{padding:10px 11px;font-size:.8rem}.session-fee-row small{font-size:.68rem}.pending-notice,.success-notice{padding:12px;font-size:.8rem}.pending-notice span,.success-notice span{font-size:.72rem}.id-card-fee-banner{padding:14px;margin-bottom:14px}.id-card-fee-banner i{font-size:1.4rem}.id-card-fee-banner strong{font-size:1.15rem}
    }
    @media (max-width: 576px){
        .staff-payment-page{overflow-x:hidden}.staff-payment-page .page-wrapper{padding:10px 9px 24px}.staff-payment-hero{padding:18px 15px;margin-left:0;margin-right:0;border-radius:14px;gap:14px}.staff-payment-hero-main{width:100%;gap:11px}.staff-hero-mark{width:42px;height:42px;border-radius:12px;font-size:1rem}.staff-hero-kicker{font-size:.61rem}.staff-payment-hero h1{font-size:1.22rem;margin:3px 0 5px}.staff-payment-hero p{font-size:.72rem;line-height:1.4}.staff-account-chip{padding:9px 10px;border-radius:10px}.staff-account-avatar{width:31px;height:31px;border-radius:8px;font-size:.8rem}.staff-account-chip small{font-size:.6rem}.staff-account-chip strong{font-size:.72rem;max-width:calc(100vw - 90px)}.staff-kpi-grid{grid-template-columns:1fr;gap:7px;margin-bottom:12px!important}.staff-kpi{min-height:57px;padding:10px 11px;border-radius:11px;gap:10px}.staff-kpi-icon{width:32px;height:32px;border-radius:9px}.staff-kpi small,.staff-kpi span{font-size:.65rem}.staff-kpi strong{font-size:1rem;margin:1px 0}.staff-workspace-grid{gap:10px}.staff-payment-panel,.staff-help-panel{border-radius:13px}.staff-payment-panel{padding:14px}.staff-payment-panel-head{flex-direction:column;gap:10px;padding-bottom:13px}.staff-payment-panel-head h2{font-size:1.05rem}.staff-payment-panel-head p{font-size:.72rem;line-height:1.4}.staff-panel-toggle{width:100%;justify-content:center;min-height:44px;font-size:.76rem}.staff-payment-service{margin-top:14px}.staff-payment-service label,.staff-payment-fields label{font-size:.72rem}.staff-payment-service .form-control,.staff-payment-fields .form-control{height:47px;font-size:16px}.staff-payment-fields{gap:9px;margin:10px 0 11px}.staff-payment-amount{padding:10px 11px;font-size:.75rem}.staff-payment-amount strong{font-size:.96rem}.staff-payment-panel button[type=submit]{min-height:47px;font-size:.8rem}.staff-help-panel{padding:14px}.staff-help-heading h3{font-size:.9rem}.staff-help-heading p{font-size:.69rem}.staff-payment-steps{margin:14px 0 15px}.staff-payment-steps li{margin-bottom:12px}.staff-payment-steps strong{font-size:.74rem}.staff-payment-steps small{font-size:.67rem}.staff-inline-verify{padding:11px}.staff-inline-verify>div strong{font-size:.75rem}.staff-inline-verify>div small{font-size:.66rem}.staff-verify-row{display:grid;grid-template-columns:1fr;gap:7px}.staff-verify-row input{height:42px;font-size:16px}.staff-verify-row button{height:42px}.staff-payment-page .payment-history-card{margin-top:10px;border-radius:13px}.staff-payment-page .payment-section-header{padding:13px 12px}.staff-payment-page .payment-section-header h5{font-size:.91rem}.staff-payment-page .payment-section-header p{font-size:.67rem}.staff-payment-page .history-count{font-size:.61rem}.staff-payment-page .payment-history-table tr{padding:12px}.staff-payment-page .payment-row-actions{grid-template-columns:1fr 1fr 1fr;gap:5px}.staff-payment-page .payment-row-actions .btn{min-height:38px;padding:7px 3px;font-size:.66rem}.staff-payment-page .payment-row-actions .btn i{margin-right:0}.staff-payment-page .payment-history-table td{font-size:.75rem}
        .staff-payment-hero{padding:17px 14px;border-radius:15px}.staff-payment-hero h1{font-size:1.36rem;letter-spacing:-.015em}.staff-payment-hero p{font-size:.77rem}.staff-account-chip{margin-top:1px}.staff-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin-bottom:10px!important}.staff-kpi{min-height:76px;display:block;padding:10px 8px;border-radius:10px}.staff-kpi-icon{width:27px;height:27px;border-radius:8px;font-size:.68rem;margin-bottom:6px}.staff-kpi small{font-size:.58rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.staff-kpi strong{font-size:.98rem}.staff-kpi span{font-size:.57rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.staff-payment-panel{padding:13px}.staff-payment-panel-head{gap:8px}.staff-payment-panel-head h2{font-size:1.08rem}.staff-payment-panel-head p{font-size:.75rem}.staff-panel-toggle{min-height:43px}.staff-help-panel{padding:13px}
    }
    .staff-payment-page .staff-payment-hero h1,.staff-payment-page .staff-payment-hero .staff-hero-kicker{color:#fff!important}.staff-payment-page .staff-payment-hero p{color:rgba(255,255,255,.88)!important}.staff-payment-page .staff-account-chip,.staff-payment-page .staff-account-chip small,.staff-payment-page .staff-account-chip strong{color:#fff}.staff-payment-page .staff-account-chip small{color:rgba(255,255,255,.78)}
    .staff-active-payment-card{margin:0 0 20px;padding:20px;border:1px solid #b9e2d0;border-radius:16px;background:linear-gradient(145deg,#f0fdf7 0%,#ffffff 72%);box-shadow:0 8px 20px rgba(16,115,75,.08)}.staff-active-payment-top{display:flex;align-items:flex-start;justify-content:space-between;gap:14px}.staff-active-kicker{display:block;color:#087443;font-size:.68rem;font-weight:800;letter-spacing:.1em}.staff-active-payment-top h3{margin:5px 0 3px;color:#123b2c;font-size:1.06rem;font-weight:750}.staff-active-payment-top p{margin:0;color:#557568;font-size:.79rem}.staff-active-status{display:inline-flex;align-items:center;gap:6px;flex:none;padding:7px 10px;border-radius:99px;background:#fff7e6;color:#9a6500;font-size:.72rem;font-weight:700}.staff-active-payment-details{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:18px 0 15px}.staff-active-payment-details>div{padding:11px 12px;border-radius:10px;background:rgba(255,255,255,.82);border:1px solid #dcefe5;min-width:0}.staff-active-payment-details small{display:block;color:#6a8377;font-size:.7rem}.staff-active-payment-details strong{display:block;margin-top:4px;color:#173f30;font-size:.91rem;overflow-wrap:anywhere}.staff-active-payment-details .staff-active-rrr{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.82rem}.staff-active-payment-actions{display:flex;flex-wrap:wrap;gap:8px}.staff-active-payment-actions .btn{min-height:41px;border-radius:9px;font-size:.77rem;font-weight:700}.staff-active-payment-note{display:flex;align-items:flex-start;gap:7px;margin-top:14px;color:#547467;font-size:.72rem;line-height:1.45}.staff-active-payment-note i{color:#168454;margin-top:2px}.staff-active-payment-note strong{color:#236047}.staff-payment-panel-body>[hidden]{display:none!important}
    @media (max-width:576px){.staff-active-payment-card{padding:14px;border-radius:12px;margin-bottom:14px}.staff-active-payment-top{display:block}.staff-active-payment-top h3{font-size:.95rem;line-height:1.35}.staff-active-payment-top p{font-size:.7rem;line-height:1.4}.staff-active-status{margin-top:10px;font-size:.67rem}.staff-active-payment-details{grid-template-columns:1fr 1fr;gap:7px;margin:13px 0 11px}.staff-active-payment-details>div{padding:9px}.staff-active-payment-details>div:last-child{grid-column:1/-1}.staff-active-payment-details small{font-size:.62rem}.staff-active-payment-details strong{font-size:.79rem}.staff-active-payment-details .staff-active-rrr{font-size:.72rem}.staff-active-payment-actions{display:grid;grid-template-columns:1fr;gap:6px}.staff-active-payment-actions .btn{width:100%;min-height:42px;font-size:.72rem}.staff-active-payment-note{font-size:.65rem;margin-top:11px}}
</style>

<script id="remita-widget-script" src="{{ \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl() }}/payment/v1/remita-pay-inline.bundle.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    (function () {
        const verifyUrl = @json(url('/verify'));
        const printReceiptUrl = @json(url('/print receipt'));
        const staffPage = document.querySelector('.staff-payment-page');
        const staffForm = document.getElementById('staffPaymentForm');
        const staffPaymentToggle = document.getElementById('staffPaymentToggle');
        const staffPaymentPanelBody = document.getElementById('staffPaymentPanelBody');
        const staffServiceSelect = document.getElementById('staffPaymentService');
        const staffPaymentFormWrap = document.getElementById('staffPaymentFormWrap');
        const staffAmountLabel = document.querySelector('.staff-payment-amount span');
        const staffAmountValue = document.querySelector('.staff-payment-amount strong');
        const staffStatus = document.getElementById('staffPaymentStatus');
        const staffSubmit = document.getElementById('staffPaymentSubmit');
        const staffTbody = document.querySelector('.staff-payment-page .payment-history-table tbody');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.querySelector('input[name="_token"]')?.value || '';

        function setStaffStatus(message, type) {
            if (!staffStatus) return;
            staffStatus.textContent = message || '';
            staffStatus.className = 'staff-payment-status' + (message ? ' is-visible' : '') + (type ? ' is-' + type : '');
        }

        if (staffPaymentToggle && staffPaymentPanelBody) {
            staffPaymentToggle.addEventListener('click', function () {
                const open = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', open ? 'false' : 'true');
                this.querySelector('span').textContent = open ? 'Open payment form' : 'Hide payment form';
                staffPaymentPanelBody.hidden = open;
            });
        }

        function updateStaffServiceAmount() {
            if (!staffServiceSelect || !staffAmountValue) return;
            const option = staffServiceSelect.options[staffServiceSelect.selectedIndex];
            const amount = Number(option?.dataset.amount || 0);
            if (staffAmountLabel) staffAmountLabel.textContent = option?.textContent?.trim() || 'Amount';
            staffAmountValue.textContent = '₦' + amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        staffServiceSelect?.addEventListener('change', updateStaffServiceAmount);
        updateStaffServiceAmount();

        function updateStaffCount(delta) {
            const counts = document.querySelectorAll('[data-staff-record-count]');
            if (!counts.length) return;
            const current = parseInt(counts[0].dataset.count || counts[0].textContent, 10) || 0;
            const next = Math.max(0, current + delta);
            counts.forEach(function (count) {
                count.dataset.count = String(next);
                count.textContent = next + ' record' + (next === 1 ? '' : 's');
            });
        }

        function updateStaffMetric(selector, delta) {
            const metric = document.querySelector(selector);
            if (!metric) return;
            const current = parseInt(metric.textContent, 10) || 0;
            metric.textContent = String(Math.max(0, current + delta));
        }

        function escapeStaffHtml(value) {
            return String(value ?? '').replace(/[&<>\"']/g, function (character) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;', "'": '&#039;' })[character];
            });
        }

        function toggleStaffCreationForm(show) {
            if (staffPaymentFormWrap) staffPaymentFormWrap.hidden = !show;
        }

        function showStaffActivePayment(invoice) {
            if (!staffPaymentPanelBody || !invoice) return;
            document.getElementById('staffActivePaymentCard')?.remove();
            const card = document.createElement('div');
            card.id = 'staffActivePaymentCard';
            card.className = 'staff-active-payment-card';
            card.dataset.invoiceId = invoice.id || '';
            card.dataset.rrr = invoice.rrr || '';
            const description = escapeStaffHtml(invoice.description || 'Payment');
            const amount = Number(invoice.amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const reference = escapeStaffHtml(invoice.rrr || 'Not available');
            const invoiceId = escapeStaffHtml(invoice.id || '');
            card.innerHTML = '<div class="staff-active-payment-top"><div><span class="staff-active-kicker"><i class="fas fa-clock"></i> PAYMENT WAITING</span><h3>' + description + '</h3><p>Complete this payment before creating another reference.</p></div><span class="staff-active-status"><i class="fas fa-hourglass-half"></i> Pending</span></div>'
                + '<div class="staff-active-payment-details"><div><small>Amount</small><strong>₦' + amount + '</strong></div><div><small>Payment reference</small><strong class="staff-active-rrr">' + reference + '</strong></div><div><small>Started</small><strong>Just now</strong></div></div>'
                + '<div class="staff-active-payment-actions"><button type="button" class="btn btn-primary js-paynow" data-rrr="' + reference + '" data-amount="' + Number(invoice.gross_amount || invoice.amount || 0) + '"><i class="fas fa-credit-card"></i> Pay now</button><button type="button" class="btn btn-outline-primary js-staff-verify" data-rrr="' + reference + '"><i class="fas fa-sync-alt"></i> Verify payment</button><button type="button" class="btn btn-outline-danger js-active-cancel" data-invoice-id="' + invoiceId + '"><i class="fas fa-times"></i> Cancel</button></div>'
                + '<div class="staff-active-payment-note"><i class="fas fa-circle-info"></i><span>After Remita confirms your payment, select <strong>Verify payment</strong> to make your receipt available.</span></div>';
            staffPaymentPanelBody.insertBefore(card, staffPaymentFormWrap || null);
            toggleStaffCreationForm(false);
        }

        function markStaffActivePaymentPaid(rrr) {
            const card = document.getElementById('staffActivePaymentCard');
            if (!card || String(card.dataset.rrr) !== String(rrr)) return;
            const status = card.querySelector('.staff-active-status');
            if (status) {
                status.className = 'staff-active-status';
                status.style.background = '#ecfdf3';
                status.style.color = '#15803d';
                status.innerHTML = '<i class="fas fa-check-circle"></i> Paid';
            }
            const actions = card.querySelector('.staff-active-payment-actions');
            if (actions) actions.innerHTML = '<a class="btn btn-outline-success" href="' + printReceiptUrl + '/' + encodeURIComponent(rrr) + '"><i class="fas fa-download"></i> Download receipt</a>';
            const note = card.querySelector('.staff-active-payment-note span');
            if (note) note.innerHTML = 'Payment confirmed. Your receipt is ready to download.';
            toggleStaffCreationForm(true);
        }

        function staffRowForRrr(rrr) {
            return Array.from(document.querySelectorAll('.staff-payment-page [data-invoice-rrr]'))
                .find(row => row.dataset.invoiceRrr === String(rrr)) || null;
        }

        function markStaffRowPaid(rrr) {
            const row = staffRowForRrr(rrr);
            if (!row) {
                markStaffActivePaymentPaid(rrr);
                return;
            }
            const status = row.querySelector('[data-label="Status"] .payment-status');
            if (status?.classList.contains('status-paid')) return;
            if (status) {
                status.className = 'payment-status status-paid';
                status.innerHTML = '<i class="fas fa-check-circle"></i>Paid';
            }
            const actions = row.querySelector('[data-label="Action"]');
            if (actions) actions.innerHTML = '<a class="btn btn-outline-success btn-sm" href="' + printReceiptUrl + '/' + encodeURIComponent(rrr) + '"><i class="fas fa-download"></i> Receipt</a>';
            updateStaffMetric('[data-staff-pending-count]', -1);
            updateStaffMetric('[data-staff-paid-count]', 1);
            markStaffActivePaymentPaid(rrr);
        }

        async function verifyStaffRrr(rrr, trigger) {
            if (!rrr) return;
            const original = trigger ? trigger.innerHTML : '';
            if (trigger) {
                trigger.disabled = true;
                trigger.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span class="d-none d-lg-inline"> Checking</span>';
            }
            try {
                const response = await fetch(verifyUrl + '/' + encodeURIComponent(rrr), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const data = await response.json().catch(() => ({}));
                if (data.ok) {
                    markStaffRowPaid(rrr);
                    const verifyModal = document.getElementById('verifyInvoiceModal');
                    if (verifyModal && window.bootstrap?.Modal) window.bootstrap.Modal.getInstance(verifyModal)?.hide();
                    setStaffStatus('Payment confirmed. Your receipt is now available below.', 'success');
                } else {
                    setStaffStatus(data.message || 'The payment is not confirmed yet. Please try again later.', data.type === 'error' ? 'error' : 'info');
                }
            } catch (error) {
                setStaffStatus('The payment check could not be completed. Please try again shortly.', 'error');
            } finally {
                if (trigger && document.body.contains(trigger)) {
                    trigger.disabled = false;
                    trigger.innerHTML = original;
                }
            }
        }

        function appendStaffInvoice(invoice) {
            if (!staffTbody || !invoice) return;
            staffTbody.querySelector('[data-staff-empty-row]')?.remove();
            const row = document.createElement('tr');
            row.dataset.invoiceId = invoice.id || '';
            row.dataset.invoiceRrr = invoice.rrr || '';
            const receiptText = invoice.rrr || 'N/A';
            row.innerHTML = '<td data-label="Payment"><strong>' + (invoice.description || 'Payment') + '</strong></td>'
                + '<td data-label="Session">' + (invoice.session || '—') + '</td>'
                + '<td data-label="Amount"><strong>₦' + Number(invoice.amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</strong><small>Staff identity card</small></td>'
                + '<td data-label="Reference"><span class="reference-value">' + receiptText + '</span></td>'
                + '<td data-label="Status"><span class="payment-status status-pending"><i class="fas fa-clock"></i>Pending</span></td>'
                + '<td data-label="Action" class="text-end"><div class="payment-row-actions"><button type="button" class="btn btn-primary btn-sm js-paynow" data-rrr="' + receiptText + '"><i class="fas fa-credit-card"></i> Pay now</button><a class="btn btn-light btn-sm js-staff-verify" href="' + verifyUrl + '/' + encodeURIComponent(receiptText) + '"><i class="fas fa-sync-alt"></i><span class="d-none d-lg-inline"> Verify</span></a><button type="button" class="btn btn-outline-danger btn-sm js-staff-cancel" data-invoice-id="' + (invoice.id || '') + '"><i class="fas fa-times"></i><span class="d-none d-lg-inline"> Cancel</span></button></div></td>';
            staffTbody.insertBefore(row, staffTbody.firstChild);
            updateStaffCount(1);
            updateStaffMetric('[data-staff-pending-count]', 1);
            showStaffActivePayment(invoice);
        }

        if (staffForm) {
            staffForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                const form = this;
                if (!form.checkValidity()) { form.reportValidity(); return; }
                const original = staffSubmit?.innerHTML || '';
                if (staffSubmit) { staffSubmit.disabled = true; staffSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating reference...'; }
                setStaffStatus('Creating your payment reference…', 'info');
                try {
                    const params = new URLSearchParams(new FormData(form));
                    params.set('ajax', '1');
                    const response = await fetch(form.action + '?' + params.toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || !data.ok) throw new Error(data.message || 'The payment reference could not be created.');
                    appendStaffInvoice(data.invoice);
                    form.reset();
                    setStaffStatus('Payment reference created. Use Pay now to complete it, then Verify.', 'success');
                } catch (error) {
                    setStaffStatus(error.message || 'The payment reference could not be created. Please try again.', 'error');
                } finally {
                    if (staffSubmit) { staffSubmit.disabled = false; staffSubmit.innerHTML = original; }
                }
            });
        }

        const staffVerifyForm = document.getElementById('staffVerifyForm');
        if (staffVerifyForm) {
            staffVerifyForm.addEventListener('submit', function (event) {
                event.preventDefault();
                const button = this.querySelector('button[type="submit"]');
                const rrr = this.querySelector('input[name="rrr"]')?.value.trim();
                if (!rrr || !/^\d{12}$/.test(rrr)) {
                    setStaffStatus('Enter the 12-digit payment reference from your invoice.', 'error');
                    return;
                }
                verifyStaffRrr(rrr, button);
            });
        }

        document.addEventListener('click', async function (event) {
            const verifyLink = event.target.closest('.js-staff-verify');
            if (verifyLink && staffPage) {
                event.preventDefault();
                const verifyRrr = verifyLink.dataset.rrr || (verifyLink.href ? verifyLink.href.split('/').pop() : '');
                await verifyStaffRrr(verifyRrr, verifyLink);
                return;
            }
            const activeCancelButton = event.target.closest('.js-active-cancel');
            if (activeCancelButton && staffPage) {
                event.preventDefault();
                if (!window.confirm('Cancel this open payment? You can create a new reference afterwards.')) return;
                const original = activeCancelButton.innerHTML;
                activeCancelButton.disabled = true;
                activeCancelButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
                try {
                    const response = await fetch('{{ url('/cancel-student-payment') }}/' + encodeURIComponent(activeCancelButton.dataset.invoiceId), { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }, credentials: 'same-origin' });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || !data.ok) throw new Error(data.message || 'The payment could not be cancelled.');
                    document.getElementById('staffActivePaymentCard')?.remove();
                    toggleStaffCreationForm(true);
                    updateStaffMetric('[data-staff-pending-count]', -1);
                    setStaffStatus('Payment cancelled. You can create a new reference now.', 'success');
                } catch (error) {
                    activeCancelButton.disabled = false;
                    activeCancelButton.innerHTML = original;
                    setStaffStatus(error.message || 'The payment could not be cancelled.', 'error');
                }
                return;
            }
            const cancelButton = event.target.closest('.js-staff-cancel');
            if (cancelButton && staffPage) {
                event.preventDefault();
                if (!window.confirm('Cancel this open payment? You can create a new reference afterwards.')) return;
                const row = cancelButton.closest('tr');
                cancelButton.disabled = true;
                cancelButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                try {
                    const response = await fetch('{{ url('/cancel-student-payment') }}/' + encodeURIComponent(cancelButton.dataset.invoiceId), { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }, credentials: 'same-origin' });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || !data.ok) throw new Error(data.message || 'The payment could not be cancelled.');
                    row?.remove();
                    const activeCard = document.getElementById('staffActivePaymentCard');
                    if (activeCard && String(activeCard.dataset.invoiceId) === String(cancelButton.dataset.invoiceId)) {
                        activeCard.remove();
                        toggleStaffCreationForm(true);
                    }
                    updateStaffCount(-1);
                    updateStaffMetric('[data-staff-pending-count]', -1);
                    if (staffTbody && !staffTbody.querySelector('tr')) {
                        const emptyRow = document.createElement('tr');
                        emptyRow.dataset.staffEmptyRow = '1';
                        emptyRow.innerHTML = '<td colspan="6"><div class="empty-payment-state"><i class="fas fa-receipt"></i><h6>No identity-card payment yet</h6><p>Create a payment reference above to get started.</p></div></td>';
                        staffTbody.appendChild(emptyRow);
                    }
                    setStaffStatus('Payment cancelled. You can create a new reference now.', 'success');
                } catch (error) {
                    cancelButton.disabled = false;
                    cancelButton.innerHTML = '<i class="fas fa-times"></i><span class="d-none d-lg-inline"> Cancel</span>';
                    setStaffStatus(error.message || 'The payment could not be cancelled.', 'error');
                }
            }
        });
        let verificationStarted = false;
        function startVerification(control) {
            if (verificationStarted) return false;
            verificationStarted = true;
            control.dataset.originalVerificationLabel = control.innerHTML;
            control.setAttribute('aria-disabled', 'true');
            control.setAttribute('aria-busy', 'true');
            control.classList.add('disabled');
            control.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Checking...';
            if (control.tagName === 'BUTTON') control.disabled = true;
            return true;
        }
        document.addEventListener('click', function (event) {
            const link = event.target.closest('a[href]');
            if (link && !link.classList.contains('js-staff-verify') && link.href.startsWith(verifyUrl + '/')) {
                if (!startVerification(link)) event.preventDefault();
            }
        });
        document.querySelector('#verifyInvoiceModal form')?.addEventListener('submit', function (event) {
            const button = this.querySelector('button[type="submit"]');
            if (staffPage) {
                event.preventDefault();
                const rrr = this.querySelector('#verifyRrr')?.value.trim();
                if (!rrr) {
                    setStaffStatus('Enter the payment reference first.', 'error');
                    return;
                }
                verifyStaffRrr(rrr, button);
                return;
            }
            if (!startVerification(button)) event.preventDefault();
        });
        // Restore controls when returning through the browser's back/forward cache.
        window.addEventListener('pageshow', function () {
            verificationStarted = false;
            document.querySelectorAll('[data-original-verification-label]').forEach(function (control) {
                control.innerHTML = control.dataset.originalVerificationLabel;
                control.classList.remove('disabled');
                control.removeAttribute('aria-disabled');
                control.removeAttribute('aria-busy');
                control.disabled = false;
                delete control.dataset.originalVerificationLabel;
            });
        });
        const publicKey = @json(config('services.remita.public_key'));
        const remitaScript = document.getElementById('remita-widget-script');
        let remitaLoadError = null;

        remitaScript?.addEventListener('error', function () {
            remitaLoadError = new Error('The Remita payment service could not be loaded. Check your internet connection and try again.');
        }, { once: true });

        function showPaymentError(message) {
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Payment error', text: message });
            } else {
                window.alert(message);
            }
        }

        function waitForRemita(timeout = 15000) {
            if (typeof window.RmPaymentEngine !== 'undefined') {
                return Promise.resolve();
            }

            return new Promise((resolve, reject) => {
                const started = Date.now();
                const check = () => {
                    if (typeof window.RmPaymentEngine !== 'undefined') {
                        resolve();
                        return;
                    }
                    if (remitaLoadError) {
                        reject(remitaLoadError);
                        return;
                    }
                    if (Date.now() - started >= timeout) {
                        reject(new Error('The Remita payment service is taking too long to load. Please refresh the page and try again.'));
                        return;
                    }
                    window.setTimeout(check, 100);
                };
                check();
            });
        }

        async function launchPayNow(button) {
            const rrr = button.dataset.rrr;
            if (!rrr) {
                showPaymentError('This invoice does not have a valid Remita reference.');
                return;
            }

            const original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Opening payment...';
            let completed = false;

            try {
                await waitForRemita();
                const engine = window.RmPaymentEngine.init({
                    key: publicKey,
                    processRrr: true,
                    channels: 'card,bank,branch,ussd,qr,ibank,paywithremita,buyoncredit,wallet,phonenumber,transfer,enaira',
                    transactionId: 'UG-' + Date.now() + '-' + Math.floor(Math.random() * 100000),
                    extendedData: { customFields: [{ name: 'rrr', value: rrr }] },
                    onSuccess: function () {
                        completed = true;
                        if (staffPage) {
                            verifyStaffRrr(rrr, button);
                        } else {
                            window.location.href = verifyUrl + '?rrr=' + encodeURIComponent(rrr);
                        }
                    },
                    onError: function (response) {
                        button.disabled = false;
                        button.innerHTML = original;
                        showPaymentError((response && (response.message || response.error)) || 'Payment was not completed.');
                    },
                    onClose: function () {
                        if (!completed) {
                            button.disabled = false;
                            button.innerHTML = original;
                        }
                    }
                });
                engine.showPaymentWidget();
            } catch (error) {
                button.disabled = false;
                button.innerHTML = original;
                showPaymentError(error?.message || 'The Remita payment service is unavailable. Please refresh and try again.');
                console.error(error);
            }
        }

        document.addEventListener('click', function (event) {
            const button = event.target.closest('.js-paynow');
            if (button) {
                event.preventDefault();
                launchPayNow(button);
            }
        });
    })();
</script>
