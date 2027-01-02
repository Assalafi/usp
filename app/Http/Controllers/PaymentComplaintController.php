<?php

namespace App\Http\Controllers;

use App\Support\PortalPermission;
use App\Support\PaymentClaimProgress;
use App\Services\NelfundPaymentService;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PaymentComplaintController extends Controller
{
    private const REVIEW_STAGES = PaymentClaimProgress::REVIEW;
    private const UNRESOLVED = PaymentClaimProgress::OPEN;

    private function requireStudent(): void
    {
        abort_unless(session()->has('log') && session('id'), 401);
        abort_unless(session('accType') === 'Student', 403);
    }

    private function requireAdminAction(string $action = 'view'): void
    {
        abort_unless(session()->has('log'), 401);
        abort_unless(in_array(session('accType'), ['Staff', 'Admin'], true), 403);
        // An additional page assignment must not expose the unrestricted finance endpoints.
        abort_if(session('accType') === 'Staff' && PortalPermission::hasRole('NELFUND OFFICER'), 403);
        // Bursary Officers may open postgraduate reports and perform verification only.
        if (session('accType') === 'Staff' && request()->is('verify-payments/pg*')
            && PortalPermission::hasRole('BURSARY OFFICER')
            && in_array($action, ['view', 'verify'], true)) {
            return;
        }
        abort_unless(PortalPermission::allows('/verify payments', $action), 403, 'You do not have permission to manage payment reports.');
    }

    private function profile(string $userId): ?object
    {
        $student = DB::table('students')
            ->leftJoin('users', 'users.id', '=', 'students.user_id')
            ->where('students.user_id', $userId)
            ->select([
                'students.user_id', 'students.username', 'students.fullname', 'students.contact_email',
                'students.home_email', 'students.contact_phone', 'students.home_phone', 'students.faculty',
                'students.department', 'students.program', 'students.level', 'students.session_of_entry',
                'users.name as account_name', 'users.phone as account_phone',
            ])->first();
        if ($student) return $student;

        return DB::table('users')->where('id', $userId)->select([
            'id as user_id', 'username', 'name as account_name', 'phone as account_phone',
        ])->first();
    }

    private function sessions(): array
    {
        $items = DB::table('session')->whereNotNull('title')->pluck('title')
            ->map(fn ($value) => trim((string) $value))->filter()->values()->all();
        $current = trim((string) SystemSettingsController::getSystemSession());
        if ($current !== '') array_unshift($items, $current);
        return array_values(array_unique($items));
    }

    private function services(): array
    {
        return collect(SystemSettingsController::getRemitaServiceCatalog())
            ->filter(fn (array $service) => !empty($service['active']) && trim((string) ($service['service_type_id'] ?? '')) !== '')
            ->values()->all();
    }

    private function recordEvent(object $complaint, string $action, ?string $from, ?string $to, ?string $note = null, array $metadata = []): void
    {
        if (!Schema::hasTable('payment_complaint_events')) return;
        DB::table('payment_complaint_events')->insert([
            'complaint_id' => $complaint->id,
            'actor_id' => (string) (session('id') ?? ''),
            'actor_name' => (string) (session('username') ?? session('name') ?? 'Portal user'),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'metadata' => $metadata ? json_encode($metadata, JSON_UNESCAPED_SLASHES) : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function service(string $key): ?array
    {
        return collect($this->services())->first(fn (array $item) => trim((string) ($item['key'] ?? '')) === $key);
    }

    public function dismiss(int $id)
    {
        $this->requireStudent();
        DB::table('payment_complaints')->where('user_id', (string) session('id'))
            ->where('id', $id)->whereIn('status', ['approved', 'rejected'])
            ->whereNull('dashboard_dismissed_at')->update(['dashboard_dismissed_at' => now()]);
        return redirect(request()->input('from') === 'payment' ? '/payment' : '/dash');
    }

    public function studentIndex()
    {
        $this->requireStudent();
        $complaints = PaymentClaimProgress::forStudent((string) session('id'));
        $correction = null;
        if (request()->has('correct')) {
            $source = request()->query('correct');
            $correction = $complaints->first(fn ($row) => (string) $row->id === $source
                && $row->status === 'rejected' && !$row->corrected_by_id && !$row->invoice_id);
            if (!$correction) {
                return redirect()->to(route('payment-issues.index').'#reports')
                    ->with('error', 'This report is no longer available for correction. Check your reports below.');
            }
        }
        return view('main', [
            'correction' => $correction,
            'page' => 'payment issues', 'title' => 'Payment Issues',
            'paymentComplaintServices' => $this->services(),
            'paymentComplaintSessions' => $this->sessions(),
            'paymentComplaints' => $complaints,
        ]);
    }

    public function store(Request $request)
    {
        $this->requireStudent();
        if ($request->input('sponsor') === 'SELF' && is_string($request->input('reference'))) {
            $request->merge(['reference' => preg_replace('/[ -]/', '', $request->input('reference'))]);
        }
        $sponsor = $request->input('sponsor');
        $referenceRules = $sponsor === 'NELFUND'
            // NELFUND tracking IDs are not Remita RRRs and may be longer than
            // 20 characters. Accept the formats copied from the NELFUND portal.
            ? ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9#][A-Za-z0-9 ._\/:#\-]{2,119}$/']
            : ['required', 'string', 'regex:/^[0-9]{12}$/D'];
        $validated = $request->validate([
            'service_key' => ['required', 'string', 'max:80', Rule::in(array_column($this->services(), 'key'))],
            'sponsor' => ['required', 'in:SELF,NELFUND'],
            'session' => ['required', 'string', 'max:30', Rule::in($this->sessions())],
            'level' => ['required', 'regex:/^[1-7]00$/'],
            'reference' => $referenceRules,
            'amount_claimed' => ['nullable', 'numeric', 'min:0.01', 'max:100000000'],
            'student_note' => ['required', 'string', 'min:20', 'max:2000'],
            'agreement' => ['accepted'],
            'correct' => ['nullable', 'integer', 'min:1'],
        ], [
            'service_key.in' => 'Choose a payment service from the list.',
            'session.in' => 'Choose an academic session from the list.',
            'level.required' => 'Choose your level for the selected session.',
            'sponsor.required' => 'Tell us who paid.',
            'reference.required' => $sponsor === 'NELFUND' ? 'Enter your NELFUND Tracking ID.' : 'Enter the RRR on your Remita receipt.',
            'agreement.accepted' => 'Please confirm that the payment details are correct.',
            'student_note.required' => 'Please explain the payment issue so we can investigate it.',
            'student_note.min' => 'Please enter at least 20 characters in your message.',
            'amount_claimed.numeric' => 'Enter the amount in numbers, without commas or the naira sign.',
            'reference.regex' => $sponsor === 'NELFUND' ? 'Enter the Tracking ID exactly as shown in the NELFUND portal.' : 'Enter the 12-digit Remita RRR.',
        ], [
            'service_key' => 'payment service', 'reference' => $sponsor === 'NELFUND' ? 'Tracking ID' : 'RRR',
            'amount_claimed' => 'amount paid', 'student_note' => 'message',
        ]);

        $service = $this->service(trim((string) $validated['service_key']));
        if (!$service) return back()->withInput()->withErrors(['service_key'=>'Please choose an available payment service.']);
        $reference = trim((string) $validated['reference']);
        $existing = DB::table('payment_complaints')->whereRaw('LOWER(TRIM(reference)) = ?', [strtolower($reference)])
            ->whereIn('status', self::UNRESOLVED)->first();
        if ($existing) return back()->withInput()->withErrors(['reference' => 'We’re already checking this reference. Please don’t submit it again.']);

        $profile = $this->profile((string) session('id'));
        $id = DB::transaction(function () use ($validated, $service, $sponsor, $reference, $profile) {
            $source = $validated['correct'] ?? null;
            if ($source) {
                $original = DB::table('payment_complaints')->where('id', $source)
                    ->where('user_id', (string) session('id'))->lockForUpdate()->first();
                if (!$original || $original->status !== 'rejected' || $original->invoice_id
                    || DB::table('payment_complaints')->where('resubmitted_from_id', $source)->exists()) {
                    throw ValidationException::withMessages(['correct' => 'This report has changed. Please check your reports before resending.']);
                }
            }
            // A correction goes to the end of the queue. Retain the original decision for history.
            $id = DB::table('payment_complaints')->insertGetId([
                'resubmitted_from_id' => $source,
                'user_id' => (string) session('id'),
                'student_number' => $profile->username ?? session('username'),
                'student_name' => $profile->fullname ?? $profile->account_name ?? session('username'),
                'service_key' => $service['key'], 'service_label' => $service['label'] ?? $service['key'],
                'sponsor' => $sponsor === 'NELFUND' ? 'NELFUND' : 'Self Sponsor',
                'session' => trim((string) $validated['session']), 'level' => $validated['level'],
                'reference' => $reference, 'amount_claimed' => $validated['amount_claimed'] ?? null,
                'student_note' => trim((string) ($validated['student_note'] ?? '')) ?: null,
                'agreement_accepted' => true, 'status' => 'submitted',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $complaint = DB::table('payment_complaints')->where('id', $id)->first();
            $this->recordEvent($complaint, 'submitted', null, 'submitted',
                $source ? "Student corrected report #$source." : 'Student sent a report.');
            return $id;
        });
        return redirect()->to(route('payment-issues.index') . '#reports')->with('success', 'Report #' . $id . ' received. You can follow it here or on your dashboard.');
    }

    private function requireFundOfficer(): void
    {
        abort_unless(session()->has('log') && session('id') && session('accType') === 'Staff'
            && trim((string) session('username')) !== '', 403);
        $appointment = DB::table('staff')->where('username', session('username'))->value('appointment');
        abort_unless(strtoupper(trim((string) $appointment)) === 'NELFUND OFFICER', 403);
    }

    public function officerIndex(Request $request)
    {
        $this->requireFundOfficer();
        return $this->reportList($request, true);
    }

    public function adminIndex(Request $request)
    {
        $this->requireAdminAction('view');
        return $this->reportList($request, false);
    }

    /** Postgraduate reports are reviewed from the same finance workspace as UG claims. */
    public function pgIndex(Request $request)
    {
        $this->requireAdminAction('view');
        $filters = [
            'status' => trim((string) $request->query('status', '')),
            'search' => trim((string) $request->query('search', '')),
            'session' => trim((string) $request->query('session', '')),
            'page' => max(1, (int) $request->query('page', 1)),
        ];
        $result = $this->pgApi('get', '', $filters);
        $payload = $result['payload']['data'] ?? [];
        return view('main', [
            'page' => 'verify pg payments', 'title' => 'Postgraduate payment reports',
            'pgPaymentReports' => collect($payload['reports'] ?? []),
            'pgPaymentCounts' => $payload['counts'] ?? [],
            'pgPaymentPagination' => $payload['pagination'] ?? ['current_page'=>1,'last_page'=>1,'total'=>0],
            'pgPaymentSessions' => $payload['sessions'] ?? [],
            'pgPaymentFilters' => $filters,
            'pgPaymentApiError' => $result['error'],
        ]);
    }

    public function pgShow(string $id)
    {
        $this->requireAdminAction('view');
        abort_unless((bool) preg_match('/^[0-9a-f-]{36}$/iD', $id), 404);
        $result = $this->pgApi('get', '/' . rawurlencode($id));
        if ($result['error'] !== null) return redirect()->route('verify-payments.pg')->with('error', $result['error']);
        abort_unless(($result['payload']['success'] ?? false) === true, 404);
        return view('main', [
            'page' => 'verify pg payment detail', 'title' => 'Review postgraduate payment report',
            'pgPaymentCase' => $result['payload']['data']['case'] ?? null,
            'pgPaymentItems' => collect($result['payload']['data']['items'] ?? []),
            'pgPaymentRecords' => collect($result['payload']['data']['payments'] ?? []),
            'pgPaymentEvents' => collect($result['payload']['data']['events'] ?? []),
        ]);
    }

    public function pgAttachment(string $attachment)
    {
        $this->requireAdminAction('view');
        abort_unless((bool) preg_match('/^[0-9a-f-]{36}$/iD', $attachment), 404);
        $result = $this->pgApi('get', '/attachments/' . rawurlencode($attachment), [], false);
        abort_if($result['error'] !== null, 503, 'The evidence file is not available right now. Please try again.');
        $remote = $result['response'];
        $body = $remote->body();
        $disposition = (string) $remote->header('Content-Disposition', 'attachment; filename="payment-evidence"');
        $filename = basename(trim(str_replace(['attachment;', 'filename=', '"'], '', $disposition)));
        $filename = preg_replace('/[^A-Za-z0-9._ -]/', '_', $filename) ?: 'payment-evidence';
        $detectedType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body) ?: 'application/octet-stream';
        $inlineTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $openInline = in_array(strtolower($detectedType), $inlineTypes, true);
        return response($body, 200, [
            'Content-Type' => $openInline ? $detectedType : 'application/octet-stream',
            'Content-Disposition' => ($openInline ? 'inline' : 'attachment') . '; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function pgAction(Request $request, string $id, string $action)
    {
        $this->requireAdminAction($action);
        abort_unless(in_array($action, ['verify', 'approve', 'reject'], true), 404);
        abort_unless((bool) preg_match('/^[0-9a-f-]{36}$/iD', $id), 404);
        return redirect()->route('verify-payments.pg.show', array_merge(['id' => $id], $request->query()))
            ->with('error', 'Choose the action on the specific session you want to review. No session was changed.');
    }

    /** Review one postgraduate session without changing the other sessions in the report. */
    public function pgItemAction(Request $request, string $id, string $item, string $action)
    {
        $this->requireAdminAction($action);
        abort_unless(in_array($action, ['verify', 'approve', 'reject'], true), 404);
        abort_unless((bool) preg_match('/^[0-9a-f-]{36}$/iD', $id)
            && (bool) preg_match('/^[0-9a-f-]{36}$/iD', $item), 404);

        $rules = [
            'verify' => ['note' => ['nullable', 'string', 'max:2000']],
            'approve' => [],
            'reject' => ['reason' => ['required', 'string', 'min:10', 'max:2000']],
        ];
        $data = $request->validate($rules[$action]);
        $body = [
            'actor_id' => (string) (session('username') ?: session('id')),
            'actor_name' => (string) (session('name') ?: session('fullname') ?: session('username') ?: 'UG administrator'),
        ] + $data;

        $path = '/' . rawurlencode($id) . '/items/' . rawurlencode($item) . '/' . $action;
        $result = $this->pgApi('post', $path, $body);
        if ($result['error'] !== null) return back()->with('error', $result['error']);
        $payload = $result['payload'];
        if (($payload['success'] ?? false) !== true) {
            return back()->with('error', $payload['message'] ?? 'This session could not be updated. Refresh the report and try again.');
        }

        return redirect()->route('verify-payments.pg.show', array_merge(['id' => $id], $request->query()))
            ->with('success', $payload['message'] ?? 'The session review was updated. Other sessions were not changed.');
    }

    public function pgBulkApprove(Request $request)
    {
        $this->requireAdminAction('bulk_approve');
        $data = $request->validate(['ids' => ['required','array','min:1','max:250'], 'ids.*' => ['required','uuid']]);
        $body = [
            'ids' => array_values(array_unique($data['ids'])),
            'actor_id' => (string) (session('username') ?: session('id')),
            'actor_name' => (string) (session('name') ?: session('fullname') ?: session('username') ?: 'UG administrator'),
        ];
        $result = $this->pgApi('post', '/bulk-approve', $body);
        if ($result['error'] !== null) return back()->with('error', $result['error']);
        $payload = $result['payload'];
        if (($payload['success'] ?? false) !== true) return back()->with('error', $payload['message'] ?? 'No postgraduate reports were approved.');
        return redirect()->route('verify-payments.pg')->with('success', $payload['message'] ?? 'Selected postgraduate reports were approved.')
            ->with('issue_warnings', $payload['warnings'] ?? []);
    }

    /** One server-side client keeps the PG shared secret out of browser HTML and URLs. */
    private function pgApi(string $method, string $path, array $queryOrBody = [], bool $json = true): array
    {
        $base = rtrim((string) config('app.pg_payment_issues_api_url'), '/');
        $key = trim((string) config('app.pg_payment_issues_api_key'));
        if ($base === '' || $key === '') return ['error' => 'Postgraduate reports are temporarily unavailable. Please contact the system administrator.', 'payload' => [], 'response' => null];
        try {
            // This portal's Laravel HTTP client version does not support
            // connectTimeout(); timeout() covers the request without raising a
            // BadMethodCallException before the PG API is contacted.
            $client = Http::withHeaders(['X-API-Key' => $key])->acceptJson()->timeout(25);
            $response = $method === 'post'
                ? $client->post($base . $path, $queryOrBody)
                : $client->get($base . $path, $queryOrBody);
            if (!$response->successful()) {
                $message = $response->json('message');
                if (in_array($response->status(), [401, 403], true)) {
                    $message = 'The postgraduate payment service is not connected correctly. Please contact the system administrator.';
                } elseif ($response->serverError()) {
                    $message = 'The postgraduate payment service is temporarily unavailable. Please try again shortly.';
                }
                return ['error' => is_string($message) && $message !== '' ? $message : 'The postgraduate payment service did not respond. Please try again shortly.', 'payload' => $response->json() ?: [], 'response' => $response];
            }
            return ['error' => null, 'payload' => $json ? ($response->json() ?: []) : [], 'response' => $response];
        } catch (\Throwable $exception) {
            Log::warning('PG payment issue API request failed', ['path' => $path, 'type' => get_class($exception)]);
            return ['error' => 'Postgraduate reports could not be reached right now. Your action was not completed. Please try again shortly.', 'payload' => [], 'response' => null];
        }
    }

    private function reportList(Request $request, bool $officer)
    {
        $filters = array_map(function ($value) {
            return is_string($value) ? mb_substr(trim($value), 0, 120) : '';
        }, array_merge(array_fill_keys(['status','sponsor','session','search'], ''), $request->only(['status','sponsor','session','search'])));
        if ($officer) {
            $filters['sponsor'] = 'NELFUND';
            if ($filters['session'] === 'all') $filters['session'] = '';
        }
        if (!$officer) {
            $serviceFilter = $request->query('service', '');
            $filters['service'] = is_string($serviceFilter) ? mb_substr(trim($serviceFilter), 0, 80) : '';
        }
        $query = DB::table('payment_complaints as c')
            ->select($officer ? ['c.id','c.status','c.student_number','c.student_name','c.user_id','c.service_label',
                'c.session','c.level','c.reference','c.amount_claimed','c.verified_at','c.created_at'] : ['c.*'])
            ->selectSub(DB::table('payment_complaints as earlier')
                ->whereIn('earlier.status', $officer ? self::REVIEW_STAGES : self::UNRESOLVED)
                ->when($officer, fn ($earlier) => $earlier->where('earlier.sponsor', 'NELFUND'))
                ->whereColumn('earlier.id', '<=', 'c.id')->selectRaw('COUNT(*)'), 'position');
        // Keep older bookmarked links working without offering separate queues.
        $filters['status'] = PaymentClaimProgress::stage($filters['status']);
        if ($officer && $filters['status'] === 'waiting') $filters['status'] = 'under_review';
        if ($officer) {
            $query->where('c.sponsor', 'NELFUND');
        } elseif ($filters['sponsor'] !== '') {
            $query->where('c.sponsor', $filters['sponsor']);
        }
        $query->when($filters['session'] !== '', fn ($q) => $q->where('session', $filters['session']));
        $query->when($filters['search'] !== '', function ($q) use ($filters) {
            // A leading # can be part of a NELFUND ID, not just a report number.
            if (preg_match('/^report\s*#?([0-9]{1,18})$/iD', $filters['search'], $match)) {
                $q->where('c.id', $match[1]);
                return;
            }
            $term = '%' . $filters['search'] . '%';
            $q->where(function ($inner) use ($term) {
                $inner->where('student_name', 'like', $term)->orWhere('student_number', 'like', $term)->orWhere('reference', 'like', $term);
            });
        });
        // Keep the search and session in every total, but count before filtering by status.
        if (!$officer && $filters['service'] !== '') $query->where('c.service_key', $filters['service']);
        $counts = (clone $query)->select('c.status')->selectRaw('COUNT(*) as total')
            ->groupBy('c.status')->pluck('total', 'status');
        $counts['under_review'] = ($counts['under_review'] ?? 0) + $counts->pull('submitted', 0);
        if ($filters['status'] === 'under_review') {
            $query->whereIn('c.status', self::REVIEW_STAGES);
        } elseif ($filters['status'] !== '') {
            $query->where('c.status', $filters['status']);
        }
        if ($officer) {
            return view('main', [
                'page' => 'nelfund reports', 'title' => 'NELFUND payment reports',
                'reports' => $query->orderByRaw("CASE WHEN status IN ('submitted','under_review') THEN 0 ELSE 1 END")
                    ->orderBy('id')->paginate(25)->appends($request->only(['search','status','session'])),
                'filters' => $filters, 'counts' => $counts,
                'sessions' => PaymentClaimProgress::nelfundReports()->distinct()->orderByDesc('session')->pluck('session'),
            ]);
        }
        return view('main', [
            'page' => 'verify payments', 'title' => 'Verify Payments',
            'paymentComplaintRows' => $query->orderByRaw("CASE WHEN status IN ('submitted','under_review','verified') THEN 0 ELSE 1 END")->orderBy('id')->paginate(25)->withQueryString(),
            'paymentComplaintFilters' => $filters, 'paymentComplaintCounts' => $counts,
            'paymentComplaintSessions' => $this->sessions(), 'paymentComplaintServices' => $this->services(),
        ]);
    }

    public function adminShow(Request $request, int $id)
    {
        $this->requireAdminAction('view');
        return $this->reportDetail($id, false);
    }

    public function officerShow(Request $request, int $id)
    {
        $this->requireFundOfficer();
        return $this->reportDetail($id, true);
    }

    /** Update only the academic context of a linked invoice from the report detail page. */
    public function updatePaymentAcademic(Request $request, int $id, int $invoice)
    {
        abort_unless(session()->has('log'), 401);
        abort_unless(session('accType') === 'Admin', 403, 'Only administrators can edit payment records.');

        $validated = $request->validate([
            'session' => ['required', 'string', 'max:20'],
            'level' => ['required', 'string', 'max:20'],
        ]);
        $session = trim((string) $validated['session']);
        $level = trim((string) $validated['level']);
        $allowedSessions = $this->sessions();
        if ($allowedSessions !== [] && !in_array($session, $allowedSessions, true)) {
            return back()->withErrors(['session' => 'Choose one of the available academic sessions.']);
        }

        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        $profile = $this->profile((string) $complaint->user_id);
        $identifiers = collect([
            (string) $complaint->user_id,
            (string) ($profile->username ?? ''),
            (string) ($complaint->student_number ?? ''),
        ])->map(fn ($value) => trim($value))->filter()->unique()->values()->all();
        $record = DB::table('invoices')->where('id', $invoice)->whereIn('username', $identifiers)->first();
        abort_unless($record, 404);

        DB::table('invoices')->where('id', $record->id)->update([
            'session' => $session, 'level' => $level, 'updated_at' => now(),
        ]);
        $this->recordEvent($complaint, 'invoice_academic_updated', $complaint->status, $complaint->status,
            'Payment record #' . $record->id . ' academic session and level updated by an administrator.', [
                'invoice_id' => $record->id, 'session' => $session, 'level' => $level,
            ]);

        return back()->with('success', 'Payment record updated successfully.');
    }

    private function reportDetail(int $id, bool $officer)
    {
        $scope = $officer ? PaymentClaimProgress::nelfundReports() : DB::table('payment_complaints');
        $complaint = (clone $scope)->where('id', $id)->first();
        abort_unless($complaint, 404);
        if ($officer && $complaint->resubmitted_from_id && !(clone $scope)->where('user_id', $complaint->user_id)
            ->where('id', $complaint->resubmitted_from_id)->exists()) {
            $complaint->resubmitted_from_id = null;
        }
        $child = (clone $scope)->where('resubmitted_from_id', $id)
            ->where('user_id', $complaint->user_id)->value('id');
        $events = Schema::hasTable('payment_complaint_events') ? DB::table('payment_complaint_events')
            ->where('complaint_id', $id)->orderByDesc('id')
            ->get(['action', 'to_status', 'actor_name', 'created_at', 'note']) : collect();
        if ($officer) {
            // The finance team's internal notes and gateway data are not part of the officer's checks.
            $complaint->gateway_response = null;
            $complaint->admin_note = null;
            foreach ($events as $event) $event->note = null;
        }
        $gateway = $officer ? [] : (json_decode((string) ($complaint->gateway_response ?? ''), true) ?: []);
        // Give administrators enough context to verify that a report belongs to the
        // right student.  Keep this out of the NELFUND officer view because that
        // workflow deliberately exposes only the funding fields they need.
        $studentProfile = null;
        $studentPayments = collect();
        $studentPaymentSummary = [
            'records' => 0, 'paid_count' => 0, 'paid_amount' => 0.0,
            'pending_count' => 0, 'other_count' => 0,
        ];
        $studentAcademicTitles = ['faculty' => null, 'department' => null, 'program' => null];
        if (!$officer) {
            $studentProfile = $this->profile((string) $complaint->user_id);
            if ($studentProfile) {
                foreach (['faculty' => 'faculty', 'department' => 'department', 'program' => 'program'] as $key => $table) {
                    $code = trim((string) ($studentProfile->{$key} ?? ''));
                    if ($code !== '' && Schema::hasTable($table)) {
                        $studentAcademicTitles[$key] = DB::table($table)->where('code', $code)->value('title') ?: $code;
                    } elseif ($code !== '') {
                        $studentAcademicTitles[$key] = $code;
                    }
                }
                $identifiers = collect([
                    (string) $complaint->user_id,
                    (string) ($studentProfile->username ?? ''),
                    (string) ($complaint->student_number ?? ''),
                ])->map(fn ($value) => trim($value))->filter()->unique()->values()->all();
                if ($identifiers !== []) {
                    $studentPayments = DB::table('invoices')
                        ->where(function ($query) use ($identifiers) {
                            foreach ($identifiers as $index => $identifier) {
                                $index === 0
                                    ? $query->where('username', $identifier)
                                    : $query->orWhere('username', $identifier);
                            }
                        })
                        ->select([
                            'id', 'username', 'name', 'description', 'fees_type', 'session', 'level',
                            'amount', 'base_amount', 'surcharge_amount', 'status', 'rrr',
                            'payment_method', 'orderId', 'created_at', 'updated_at',
                        ])->orderByDesc('created_at')->orderByDesc('id')->get();
                    $paidStatuses = ['paid', 'successful', 'success'];
                    $studentPaymentSummary['records'] = $studentPayments->count();
                    $studentPaymentSummary['paid_count'] = $studentPayments->filter(fn ($row) => in_array(strtolower(trim((string) $row->status)), $paidStatuses, true))->count();
                    $studentPaymentSummary['paid_amount'] = $studentPayments->sum(function ($row) use ($paidStatuses) {
                        return in_array(strtolower(trim((string) $row->status)), $paidStatuses, true)
                            ? (float) (($row->base_amount ?? 0) ?: ($row->amount ?? 0)) : 0.0;
                    });
                    $studentPaymentSummary['pending_count'] = $studentPayments->filter(fn ($row) => in_array(strtolower(trim((string) $row->status)), ['pending', 'processing'], true))->count();
                    $studentPaymentSummary['other_count'] = max(0, $studentPaymentSummary['records'] - $studentPaymentSummary['paid_count'] - $studentPaymentSummary['pending_count']);
                }
            }
        }
        return view('main', [
            'officerReview' => $officer,
            'page' => $officer ? 'nelfund report detail' : 'verify payment detail', 'title' => 'Review payment',
            'correctionId' => $child,
            'paymentComplaint' => $complaint, 'paymentComplaintEvents' => $events,
            'paymentComplaintGateway' => $gateway, 'paymentComplaintServices' => $this->services(),
            'paymentComplaintSessions' => $this->sessions(),
            'studentProfile' => $studentProfile, 'studentPaymentRecords' => $studentPayments,
            'studentPaymentSummary' => $studentPaymentSummary, 'studentAcademicTitles' => $studentAcademicTitles,
        ]);
    }

    public function officerVerify(Request $request, int $id)
    {
        $this->requireFundOfficer();
        $report = PaymentClaimProgress::nelfundReports()->where('id', $id)->first();
        abort_unless($report && $report->sponsor === 'NELFUND', 404);
        return $this->checkPayment($request, $report);
    }

    public function verify(Request $request, int $id)
    {
        $this->requireAdminAction('verify');
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        return $this->checkPayment($request, $complaint);
    }

    private function checkPayment(Request $request, object $complaint)
    {
        $id = $complaint->id;
        if (!in_array($complaint->status, self::REVIEW_STAGES, true)) {
            return back()->with('error', 'This report has already been reviewed. Refresh to see the latest update.');
        }
        if ($complaint->sponsor === 'NELFUND') {
            $request->validate(['amount' => 'required|numeric|min:0.01|max:100000000|regex:/^[0-9]+(\.[0-9]{1,2})?$/D', 'checked_record' => 'accepted'], [
                'amount.required' => 'Enter the amount shown in the NELFUND record.',
                'amount.regex' => 'Enter an amount with no more than two decimal places.',
                'checked_record.accepted' => 'Please check the student, Tracking ID and amount against the NELFUND records.',
            ]);
            $amount = round((float) $request->input('amount'), 2);
            $dryRunError = $this->dryRunNelfundInvoice($complaint, $amount);
            if ($dryRunError) return back()->with('error', $dryRunError);
            return $this->saveCheck($complaint, [
                'amount_claimed' => $amount,
            ], 'verified', 'Tracking ID checked and invoice creation simulation passed without inserting a record.');
        }
        try {
            $gateway = app(\App\Services\RemitaVerificationService::class)->lookupReference(
                trim((string) $complaint->reference), (string) SystemSettingsController::getRemitaBaseUrl(),
                (string) config('services.remita.merchant_id'), (string) config('services.remita.api_key')
            );
        } catch (\Throwable $exception) {
            Log::warning('Payment complaint Remita verification failed', ['complaint_id' => $id, 'type' => get_class($exception)]);
            return back()->with('error', 'Remita could not be reached. Please try again shortly.');
        }
        $state = (string) ($gateway['state'] ?? 'unavailable');
        $service = $this->service((string) $complaint->service_key);
        $gatewayService = trim((string) ($gateway['serviceTypeId'] ?? ''));
        $configuredService = trim((string) ($service['service_type_id'] ?? ''));
        $serviceMismatch = $state === 'paid' && $gatewayService !== '' && $configuredService !== '' && $gatewayService !== $configuredService;
        if ($serviceMismatch) {
            $state = 'review';
            $gateway['reason'] = 'service_mismatch';
            $gateway['state'] = $state;
        }
        return $this->saveCheck($complaint, [
            'gateway_response' => json_encode($gateway, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
        ], 'gateway_check', 'Remita check: ' . $state, $gateway);
    }

    /**
     * Build and insert the same invoice payload used at approval time, but inside
     * a transaction that is deliberately rolled back. This catches schema and
     * duplicate-reference errors before an officer marks a report verified.
     */
    private function dryRunNelfundInvoice(object $complaint, float $amount): ?string
    {
        $service = $this->service((string) $complaint->service_key);
        if (!$service) return 'This payment service is no longer available. Please ask an administrator to refresh the service settings.';
        $profile = $this->profile((string) $complaint->user_id);
        if (!$profile) return 'The student account could not be found, so this payment cannot be prepared.';

        $reference = trim((string) $complaint->reference);
        $rrr = strlen($reference) <= 20 ? $reference : 'NF-' . substr(hash('sha256', strtolower($reference)), 0, 17);
        $existing = DB::table('invoices')->where('rrr', $rrr)->first([
            'id', 'username', 'name', 'session', 'level', 'status', 'rrr',
        ]);
        if ($existing) {
            $owner = DB::table('students')->where(function ($query) use ($existing) {
                $query->where('user_id', $existing->username)->orWhere('username', $existing->username);
            })->first(['username', 'fullname', 'level', 'session_of_entry']);
            $ownerName = trim((string) ($existing->name ?: ($owner->fullname ?? 'another student')));
            $ownerId = trim((string) ($owner->username ?? $existing->username ?? 'unknown ID'));
            $ownerSession = trim((string) ($existing->session ?: ($owner->session_of_entry ?? 'unknown session')));
            $ownerLevel = trim((string) ($existing->level ?: ($owner->level ?? 'unknown level')));
            return 'This reference is already recorded for ' . $ownerName . ' (' . $ownerId . ') in ' . $ownerSession . ', ' . $ownerLevel . '. It cannot be used for this student.';
        }
        if ($complaint->service_key === 'school_fees' && DB::table('invoices')
            ->where('username', $complaint->user_id)->where('session', $complaint->session)
            ->where('fees_type', 'nelfund')->where('description', NelfundPaymentService::DESCRIPTION)
            ->whereIn('status', NelfundPaymentService::PAID)->exists()) {
            return 'This student already has a confirmed NELFUND school-fee payment for ' . $complaint->session . '. Check the existing payment before verifying another report.';
        }

        $description = [
            'school_fees' => NelfundPaymentService::DESCRIPTION,
            'id_card' => 'ID CARDS',
            'change_of_course' => 'CHANGE OF COURSE FEE',
            'inter_university_transfer' => 'INTER-UNIVERSITY TRANSFER FEE',
        ][$complaint->service_key] ?? $complaint->service_label;
        $payload = [
            'username' => $complaint->user_id, 'name' => $profile->fullname ?? $complaint->student_name,
            'email' => $profile->contact_email ?? $profile->home_email ?? '',
            'phone' => $profile->contact_phone ?? $profile->home_phone ?? $profile->account_phone ?? '',
            'amount' => $amount, 'base_amount' => $amount, 'surcharge_amount' => 0,
            'rrr' => $rrr, 'orderId' => $reference, 'description' => $description,
            'payment_method' => 'Upload', 'status' => 'Paid', 'rrr_status' => 'NELFUND_MANUAL',
            'serviceTypeId' => $service['service_type_id'], 'fees_type' => 'nelfund',
            'amount_type' => 'nelfund', 'session' => $complaint->session,
            'faculty' => $profile->faculty ?? null, 'department' => $profile->department ?? null,
            'program' => $profile->program ?? null, 'level' => $complaint->level,
            'created_at' => now(), 'updated_at' => now(),
        ];
        try {
            DB::transaction(function () use ($payload) {
                DB::table('invoices')->insert($payload);
                throw new \RuntimeException('__nelfund_invoice_dry_run__');
            });
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === '__nelfund_invoice_dry_run__') return null;
            Log::warning('NELFUND invoice dry-run failed', ['complaint_id' => $complaint->id, 'type' => get_class($exception)]);
            return 'The payment could not be prepared for approval. Please check the student account and try again.';
        } catch (\Throwable $exception) {
            Log::warning('NELFUND invoice dry-run failed', ['complaint_id' => $complaint->id, 'type' => get_class($exception)]);
            return 'The payment could not be prepared for approval. Please check the student account and try again.';
        }
        return null;
    }

    // Do not hold a database lock while waiting for Remita. Recheck after the
    // lookup so a delayed response cannot overwrite another officer’s decision.
    private function saveCheck(object $original, array $fields, string $action, string $note, array $gateway = [])
    {
        return DB::transaction(function () use ($original, $fields, $action, $note, $gateway) {
            $current = DB::table('payment_complaints')->where('id', $original->id)->lockForUpdate()->first();
            if (!$current || $current->sponsor !== $original->sponsor || $current->status !== $original->status || $current->invoice_id
                || $current->updated_at !== $original->updated_at) {
                return back()->with('error', 'Another officer updated this report. Please check the latest details.');
            }
            $manual = $current->sponsor === 'NELFUND';
            $paid = $manual || ($gateway['state'] ?? null) === 'paid';
            $stage = $paid ? 'verified' : 'under_review';
            DB::table('payment_complaints')->where('id', $current->id)->update($fields + [
                'status' => $stage, 'verified_by' => $paid ? session('id') : null,
                'verified_at' => $paid ? now() : null, 'updated_at' => now(),
            ]);
            $evidence = $manual ? [
                'student_amount' => $current->amount_claimed,
                'confirmed_amount' => $fields['amount_claimed'],
            ] : $gateway;
            $this->recordEvent($current, $action, $current->status, $stage, $note, $evidence);
            if ($paid) return back()->with('success', ($manual ? 'NELFUND record checked.' : 'Remita confirmed the payment.') . ' This report is ready for approval.');
            $message = [
                'review' => 'Check the details from Remita before continuing.',
                'pending' => 'The payment is still pending. Please check again later.',
                'unavailable' => 'Remita is unavailable. Please try again later.',
            ][$gateway['state'] ?? ''] ?? 'Remita did not confirm payment. The report is still under review.';
            return back()->with('error', $message);
        });
    }

    private function approveOne(int $id): void
    {
        DB::transaction(function () use ($id) {
            $complaint = DB::table('payment_complaints')->where('id', $id)->lockForUpdate()->first();
            if (!$complaint || $complaint->status !== 'verified' || !$complaint->verified_at || $complaint->invoice_id) {
                throw new \DomainException('Please verify this report before approving it.');
            }
            $service = $this->service($complaint->service_key);
            if (!$service) throw new \DomainException('This payment service is no longer available.');
            $fund = $complaint->sponsor === 'NELFUND';
            $gateway = $fund ? [] : (json_decode((string) $complaint->gateway_response, true) ?: []);
            if (!$fund && (($gateway['state'] ?? '') !== 'paid' || ($gateway['rrr'] ?? '') !== $complaint->reference
                || (!empty($gateway['serviceTypeId']) && $gateway['serviceTypeId'] !== (string) $service['service_type_id']))) {
                throw new \DomainException('Check this reference with Remita again before approval.');
            }
            $amount = round((float) ($fund ? $complaint->amount_claimed : ($gateway['amount'] ?? 0)), 2);
            if ($amount <= 0) throw new \DomainException('Check the amount before approving this report.');

            // The invoice reference is unique and limited to 20 characters. Keep the full
            // NELFUND ID on the report and order, never truncate two IDs to the same prefix.
            $ref = $complaint->reference;
            $rrr = strlen($ref) <= 20 ? $ref : 'NF-' . substr(hash('sha256', strtolower($ref)), 0, 17);
            $referenceConflict = DB::table('invoices')->where('rrr', $rrr)->first([
                'id', 'rrr', 'username', 'name', 'session', 'level', 'amount', 'base_amount',
                'status', 'fees_type', 'description', 'created_at',
            ]);
            if ($referenceConflict) {
                throw new \DomainException($this->invoiceConflictMessage($referenceConflict, 'reference'));
            }
            $existingFunding = $fund && $complaint->service_key === 'school_fees' ? DB::table('invoices')
                ->where('username', $complaint->user_id)->where('session', $complaint->session)
                ->where('fees_type', 'nelfund')->where('description', NelfundPaymentService::DESCRIPTION)
                ->whereIn('status', NelfundPaymentService::PAID)->first([
                    'id', 'rrr', 'username', 'name', 'session', 'level', 'amount', 'base_amount',
                    'status', 'fees_type', 'description', 'created_at',
                ]) : null;
            if ($existingFunding) {
                throw new \DomainException($this->invoiceConflictMessage($existingFunding, 'funding'));
            }
            $profile = $this->profile($complaint->user_id);
            if (!$profile) throw new \DomainException('The student account could not be found.');
            $description = [
                'school_fees' => NelfundPaymentService::DESCRIPTION,
                'id_card' => 'ID CARDS',
                'change_of_course' => 'CHANGE OF COURSE FEE',
                'inter_university_transfer' => 'INTER-UNIVERSITY TRANSFER FEE',
            ][$complaint->service_key] ?? $complaint->service_label;
            $invoiceId = DB::table('invoices')->insertGetId([
                'username' => $complaint->user_id, 'name' => $profile->fullname ?? $complaint->student_name,
                'email' => $profile->contact_email ?? $profile->home_email ?? '',
                'phone' => $profile->contact_phone ?? $profile->home_phone ?? $profile->account_phone ?? '',
                'amount' => $amount, 'base_amount' => $amount, 'surcharge_amount' => 0,
                'rrr' => $rrr, 'orderId' => $gateway['orderId'] ?? $ref,
                'description' => $description, 'payment_method' => $fund ? 'Upload' : 'Remita',
                'status' => 'Paid', 'rrr_status' => $fund ? 'NELFUND_MANUAL' : $gateway['status'],
                'serviceTypeId' => ($gateway['serviceTypeId'] ?? null) ?: $service['service_type_id'],
                'fees_type' => $fund ? 'nelfund' : 'Self Sponsor', 'amount_type' => $fund ? 'nelfund' : 'Student',
                'session' => $complaint->session, 'faculty' => $profile->faculty ?? null,
                'department' => $profile->department ?? null, 'program' => $profile->program ?? null,
                'level' => $complaint->level, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('payment_complaints')->where('id', $id)->update([
                'status' => 'approved', 'invoice_id' => $invoiceId, 'approved_by' => session('id'),
                'approved_at' => now(), 'updated_at' => now(),
            ]);
            $this->recordEvent($complaint, 'approved', 'verified', 'approved', 'Payment added to the student’s history.', ['invoice_id' => $invoiceId, 'amount' => $amount]);
        });
    }

    private function invoiceConflictMessage(object $invoice, string $kind = 'reference'): string
    {
        $student = DB::table('students as s')->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->where(function ($query) use ($invoice) {
                $query->where('s.user_id', (string) $invoice->username)
                    ->orWhere('s.username', (string) $invoice->username)
                    ->orWhere('u.username', (string) $invoice->username);
            })->select([
                's.username', 's.fullname', 's.level', 's.session_of_entry',
            ])->first();
        $name = trim((string) ($invoice->name ?: ($student->fullname ?? 'Unknown student')));
        $studentNumber = trim((string) ($student->username ?? $invoice->username ?? 'Unknown ID'));
        $session = trim((string) ($invoice->session ?: ($student->session_of_entry ?? 'Unknown session')));
        $level = trim((string) ($invoice->level ?: ($student->level ?? 'Unknown level')));
        $amount = (float) (($invoice->base_amount ?? 0) ?: ($invoice->amount ?? 0));
        $status = trim((string) ($invoice->status ?? 'Unknown'));
        $date = !empty($invoice->created_at) ? (string) $invoice->created_at : 'Not provided';
        $reason = $kind === 'funding'
            ? 'This student already has a confirmed NELFUND payment for the selected session.'
            : 'This payment reference is already used by another payment.';
        return $reason . ' Existing record #' . $invoice->id . ': ' . $name . ' (' . $studentNumber . '). '
            . 'Session: ' . $session . '; level: ' . $level . '; amount: NGN ' . number_format($amount, 2)
            . '; status: ' . $status . '; reference: ' . ($invoice->rrr ?: 'Not provided')
            . '; recorded: ' . $date . '. Review this existing record before approving.';
    }

    private function approvalError(\Throwable $error): string
    {
        if ($error instanceof \DomainException) return $error->getMessage();
        report($error);
        return 'We could not save this payment. Check the payment history before trying again.';
    }

    public function approve(Request $request, int $id)
    {
        $this->requireAdminAction('approve');
        try {
            $this->approveOne($id);
            return back()->with('success', 'Payment approved and added to the student’s history.');
        } catch (\Throwable $error) {
            return back()->with('error', $this->approvalError($error));
        }
    }

    public function reject(Request $request, int $id)
    {
        $this->requireAdminAction('reject');
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:2000']], [
            'reason.required' => 'Please tell the student why you cannot approve this report.',
        ]);
        return $this->changeStage($id, 'rejected', trim($request->reason));
    }

    public function updateStatus(Request $request, int $id)
    {
        $this->requireAdminAction('status');
        $request->validate(['status' => ['required', 'in:' . implode(',', self::REVIEW_STAGES)], 'note' => ['nullable', 'string', 'max:2000']]);
        return $this->changeStage($id, $request->status, $request->input('note'));
    }

    private function changeStage(int $id, string $stage, ?string $note)
    {
        return DB::transaction(function () use ($id, $stage, $note) {
            $claim = DB::table('payment_complaints')->where('id', $id)->lockForUpdate()->first();
            abort_unless($claim, 404);
            if (DB::table('payment_complaints')->where('resubmitted_from_id', $claim->id)->exists()) {
                return back()->with('error', 'The student has sent a correction. Please review the new report instead.');
            }
            if ($claim->invoice_id || $claim->status === 'approved') {
                return back()->with('error', 'This payment has already been recorded. Changing a report cannot reverse a payment.');
            }
            $reject = $stage === 'rejected';
            DB::table('payment_complaints')->where('id', $id)->update([
                'status' => $stage, 'admin_note' => $note, 'updated_at' => now(),
                'dashboard_dismissed_at' => null,
                'rejection_reason' => $reject ? $note : null, 'rejected_by' => $reject ? session('id') : null,
                'rejected_at' => $reject ? now() : null, 'verified_by' => null, 'verified_at' => null,
            ]);
            $this->recordEvent($claim, $reject ? 'rejected' : 'status_changed', $claim->status, $stage, $note);
            return back()->with('success', $reject ? 'The student can now see your reason.' : 'The student can now see the new status.');
        });
    }

    public function bulkApprove(Request $request)
    {
        $this->requireAdminAction('bulk_approve');
        $request->validate(['ids' => 'required|array|min:1|max:25', 'ids.*' => 'integer|distinct'], [
            'ids.required' => 'Select at least one verified report.',
        ]);
        $approved = 0;
        $errors = [];
        foreach ($request->input('ids') as $id) {
            try {
                $this->approveOne((int) $id);
                $approved++;
            } catch (\Throwable $error) {
                $errors[] = '#' . $id . ': ' . $this->approvalError($error);
            }
        }
        $message = $approved === 1 ? '1 payment approved.' : "$approved payments approved.";
        return back()->with($errors ? 'error' : 'success', $message . ' ' . implode(' ', $errors));
    }
}
