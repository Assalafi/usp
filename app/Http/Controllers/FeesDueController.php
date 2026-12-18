<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Exports\PaidStudentsExport;
use App\Exports\UnpaidStudentsExport;
use App\Services\FinanceSummaryAggregationService;
use App\Services\RemitaPaymentService;
use App\Support\PortalPermission;

class FeesDueController extends Controller
{
    //
    //
    public function __construct(Request $req)
    {
        // Module Data
        $contents = $req->segment(1);
        $contents = str_replace("create ", "", $contents);
        $contents = str_replace("upload ", "", $contents);
        $contents = str_replace("download ", "", $contents);
        $contents = str_replace("update ", "", $contents);
        $contents = str_replace("delete ", "", $contents);
        $this->page = $contents;
        $this->table = 'invoices';
        $this->title = strtoupper($this->page);
    }

    /**
     * The payment desk is an administrative workspace. Administrators always
     * have access; staff must receive the explicit Admin Payment Desk grant.
     */
    private function canAccessAdminPaymentDesk(): bool
    {
        if (!session()->has('log')) {
            return false;
        }

        if (strtolower(trim((string) session('accType'))) === 'admin') {
            return true;
        }

        // SU is the portal super-user account. Keep this explicit and scoped
        // to the payment desk rather than relying on a stale role assignment.
        if (strtoupper(trim((string) session('username'))) === 'SU') {
            return true;
        }

        return strtolower(trim((string) session('accType'))) === 'staff'
            && PortalPermission::hasPageAccess('/admin/make-payment');
    }

    public function index(Request $req)
    {
        return view('main', [
            'page' => 'fees due',
            'title' => 'Fees & collections',
            'fees_session' => \App\Support\FinanceAcademicSession::resolve($req->input('session')),
            'session' => DB::table('session')->select('title')->orderByDesc('title')->get(),
            'faculty' => DB::table('faculty')->where('status', '1')->select('code', 'title')->orderBy('title')->get(),
            'exportLevels' => range(100, 800, 100),
        ]);
    }

    public function undergraduateSummary(Request $request)
    {
        abort_unless(session()->has('log') && in_array(session('accType'), ['Admin', 'Staff'], true), 403);
        $validated = $request->validate(['session' => 'required|string|max:20']);
        $session = \App\Support\FinanceAcademicSession::resolve($validated['session']);
        $data = Cache::remember('fees_ug_details_v2:' . Cache::get('finance_ledger_revision', '0') . ':' . md5($session), 60, function () use ($session) {
            $paid = PaidStudentsExport::paidTotals($session);
            $unpaid = UnpaidStudentsExport::summaryByLevel($session);
            return [
                'paid' => $paid,
                'sponsors' => PaidStudentsExport::sponsorTotals($session),
                'paid_levels' => PaidStudentsExport::levelTotals($session),
                'unpaid_levels' => $unpaid,
                'outstanding' => (float) collect($unpaid)->sum('outstanding_amount'),
                'students' => (int) collect($unpaid)->sum('students'),
            ];
        });
        return response()->json(['success' => true, 'session' => $session, 'data' => $data]);
    }

    /**
     * Read-only lookup for one Remita reference from the Fees Due workspace.
     * It displays gateway and local invoice details without changing records.
     */
    public function lookupFeesDueRemitaReference(Request $request)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return response()->json(['message' => 'You do not have permission to check payment references.'], 403);
        }

        $validated = $request->validate(['rrr' => ['required', 'regex:/^\d{12}$/']]);
        $rrr = trim((string) $validated['rrr']);
        $invoiceQuery = DB::table('invoices')->where('rrr', $rrr);
        $localCount = (clone $invoiceQuery)->count();
        $invoice = (clone $invoiceQuery)->orderByDesc('id')->first([
            'id', 'username', 'name', 'email', 'phone', 'description', 'session',
            'amount', 'base_amount', 'surcharge_amount', 'rrr', 'orderId',
            'serviceTypeId', 'status', 'payment_method', 'created_at', 'updated_at',
        ]);

        try {
            $gateway = app(\App\Services\RemitaVerificationService::class)->lookupReference(
                $rrr,
                (string) SystemSettingsController::getRemitaBaseUrl(),
                (string) config('services.remita.merchant_id'),
                (string) config('services.remita.api_key')
            );
        } catch (\Throwable $exception) {
            Log::warning('Fees Due RRR lookup failed', ['exception_type' => get_class($exception)]);
            $gateway = ['state' => 'unavailable'];
        }

        $state = (string) ($gateway['state'] ?? 'unavailable');
        $messages = [
            'paid' => 'Remita confirms that this payment was completed.',
            'pending' => 'Remita has not confirmed this payment yet. If the payer was debited, ask them to wait before paying again.',
            'failed' => 'Remita does not show a successful payment for this reference.',
            'review' => 'Remita returned details that need a staff review before this payment can be confirmed.',
            'unavailable' => 'The payment service could not be reached. No portal record was changed; please try again shortly.',
        ];

        $gatewayAmount = is_numeric($gateway['amount'] ?? null) ? round((float) $gateway['amount'], 2) : null;
        $portalAmount = $invoice && is_numeric($invoice->amount ?? null) ? round((float) $invoice->amount, 2) : null;
        $portalService = trim((string) ($invoice->serviceTypeId ?? ''));
        $gatewayService = trim((string) ($gateway['serviceTypeId'] ?? ''));
        $studentId = $invoice
            ? (string) DB::table('students')->where('user_id', $invoice->username)->value('username')
            : '';

        return response()->json([
            'ok' => true,
            'message' => $messages[$state] ?? $messages['unavailable'],
            'state' => $state,
            'merchant' => [
                'name' => trim((string) config('services.remita.merchant_name')) ?: 'University of Maiduguri (UNIMAID)',
                'id' => (string) config('services.remita.merchant_id'),
            ],
            'gateway' => collect($gateway)->only([
                'rrr', 'status', 'amount', 'orderId', 'serviceTypeId', 'payerName',
                'payerEmail', 'payerPhone', 'paymentDate', 'paymentChannel',
            ])->all(),
            'portal' => $invoice ? [
                'found' => true,
                'count' => $localCount,
                'id' => (string) $invoice->id,
                'account' => (string) ($invoice->username ?? ''),
                'studentId' => $studentId,
                'payerName' => (string) ($invoice->name ?? ''),
                'email' => (string) ($invoice->email ?? ''),
                'phone' => (string) ($invoice->phone ?? ''),
                'description' => (string) ($invoice->description ?? ''),
                'session' => (string) ($invoice->session ?? ''),
                'amount' => $portalAmount,
                'baseAmount' => is_numeric($invoice->base_amount ?? null) ? (float) $invoice->base_amount : null,
                'surcharge' => is_numeric($invoice->surcharge_amount ?? null) ? (float) $invoice->surcharge_amount : null,
                'rrr' => (string) ($invoice->rrr ?? ''),
                'orderId' => (string) ($invoice->orderId ?? ''),
                'serviceTypeId' => $portalService,
                'status' => (string) ($invoice->status ?? ''),
                'paymentMethod' => (string) ($invoice->payment_method ?? ''),
                'createdAt' => $invoice->created_at ?? null,
                'updatedAt' => $invoice->updated_at ?? null,
            ] : ['found' => false, 'count' => 0],
            'comparison' => [
                'amountMatches' => $gatewayAmount !== null && $portalAmount !== null
                    ? (int) round($gatewayAmount * 100) === (int) round($portalAmount * 100) : null,
                'serviceMatches' => $invoice && $gatewayService !== '' && $portalService !== ''
                    ? $gatewayService === $portalService : null,
                'rrrMatches' => isset($gateway['rrr']) ? (string) $gateway['rrr'] === $rrr : null,
            ],
        ]);
    }

    /**
     * Return a cached cross-school collection overview for the Fees Due page.
     * The page loads this endpoint asynchronously so a slow external school
     * system never blocks the UG invoice table.
     */
    public function schoolSummary(Request $request)
    {
        if (! session()->has('log') || ! in_array(session('accType'), ['Admin', 'Staff'], true)) {
            return response()->json(['message' => 'You do not have permission to view school collections.'], 403);
        }

        $session = \App\Support\FinanceAcademicSession::resolve($request->query('session'));
        if ($session === '') {
            $session = SystemSettingsController::getSchoolFeesSession();
        }
        $cacheKey = 'fees_due_school_summary:' . Cache::get('finance_ledger_revision', '0') . ':' . md5($session ?: 'all');
        $payload = Cache::remember($cacheKey, now()->addSeconds(45), function () use ($session) {
            return $this->buildSchoolSummary($session);
        });

        return response()->json($payload)->header('Cache-Control', 'private, max-age=30');
    }

    /**
     * Load the records for one school tab. UG is read from the local invoice
     * ledger; the other schools are read from their protected finance-summary
     * endpoints. Every response uses the same paid-record shape.
     */
    public function schoolRecords(Request $request)
    {
        // Detailed payment records and their filters are restricted to administrators.
        // Keep the summary endpoint available to authorised staff, but never expose
        // the underlying ledger through a direct request.
        if (! session()->has('log') || strtoupper((string) session('accType')) !== 'ADMIN') {
            return response()->json(['message' => 'Only administrators can view payment records.'], 403);
        }

        $request->validate([
            'session' => 'nullable|string|max:20', 'q' => 'nullable|string|max:150',
            'service' => 'nullable|string|max:255', 'student_id' => 'nullable|string|max:60',
            'faculty' => 'nullable|string|max:100', 'department' => 'nullable|string|max:100',
            'program' => 'nullable|string|max:100', 'rrr' => 'nullable|string|max:100',
            'date_from' => 'nullable|date_format:Y-m-d', 'date_to' => 'nullable|date_format:Y-m-d',
            'page' => 'nullable|integer|min:1', 'limit' => 'nullable|integer|min:10|max:100',
        ]);
        if ($request->filled('date_from') && $request->filled('date_to') && $request->date_to < $request->date_from) {
            return response()->json(['message' => 'The end date must be on or after the start date.'], 422);
        }
        $school = strtolower(trim((string) $request->query('school', 'ug')));
        if (! in_array($school, ['ug', 'pg', 'sbrs', 'institute'], true)) {
            return response()->json(['message' => 'Select a valid school.'], 422);
        }

        $filters = [
            'session' => \App\Support\FinanceAcademicSession::resolve($request->query('session')),
            'q' => trim((string) $request->query('q', '')),
            'service' => trim((string) $request->query('service', '')),
            'student_id' => trim((string) $request->query('student_id', '')),
            'faculty' => trim((string) $request->query('faculty', '')),
            'department' => trim((string) $request->query('department', '')),
            'program' => trim((string) $request->query('program', '')),
            'rrr' => trim((string) $request->query('rrr', '')),
            'status' => strtolower(trim((string) $request->query('status', 'paid'))) ?: 'paid',
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
            'limit' => min(100, max(10, (int) $request->query('limit', 50))),
            'page' => max(1, (int) $request->query('page', 1)),
        ];
        if (! in_array($filters['status'], ['all', 'paid', 'pending', 'processing', 'failed', 'cancelled'], true)) {
            $filters['status'] = 'paid';
        }
        $cacheKey = 'fees_due_school_records_v3:' . Cache::get('finance_ledger_revision', '0') . ':' . md5($school . '|' . json_encode($filters));
        $payload = Cache::remember($cacheKey, now()->addSeconds(20), function () use ($school, $filters) {
            return $school === 'ug'
                ? $this->buildUndergraduateRecords($filters)
                : $this->buildRemoteSchoolRecords($school, $filters);
        });

        return response()->json($payload)->header('Cache-Control', 'private, max-age=15');
    }

    private function buildUndergraduateRecords(array $filters): array
    {
        $baseAmount = "COALESCE(CAST(invoices.base_amount AS DECIMAL(15,2)), GREATEST(CAST(invoices.amount AS DECIMAL(15,2)) - COALESCE(CAST(invoices.surcharge_amount AS DECIMAL(15,2)), 0), 0))";
        $query = DB::table('invoices')
            ->whereRaw("UPPER(COALESCE(invoices.description, '')) NOT LIKE ?", ['%REFUND%']);
        if ($filters['status'] === 'all') {
            $query->whereNotIn('invoices.status', ['Refund', 'Refunded']);
        } else {
            $query->where('invoices.status', ucfirst($filters['status']));
        }
        if (strtolower($filters['session']) !== 'all') $query->where('invoices.session', $filters['session']);
        if ($filters['q'] !== '') {
            $like = '%' . $filters['q'] . '%';
            $query->where(function ($nested) use ($like) {
                $nested->where('invoices.name', 'LIKE', $like)
                    ->orWhere('invoices.rrr', 'LIKE', $like)
                    ->orWhere('invoices.description', 'LIKE', $like)
                    ->orWhere('invoices.username', 'LIKE', $like)
                    ->orWhereIn('invoices.username', function ($students) use ($like) {
                        $students->select('user_id')->from('students')->where('username', 'LIKE', $like);
                    });
            });
        }
        if ($filters['student_id'] !== '' || $filters['faculty'] !== '' || $filters['department'] !== '' || $filters['program'] !== '') {
            $query->whereIn('invoices.username', function ($studentQuery) use ($filters) {
                $studentQuery->select('user_id')->from('students');
                if ($filters['student_id'] !== '') $studentQuery->where('username', $filters['student_id']);
                if ($filters['faculty'] !== '') $studentQuery->where('faculty', $filters['faculty']);
                if ($filters['department'] !== '') $studentQuery->where('department', $filters['department']);
                if ($filters['program'] !== '') $studentQuery->where('program', $filters['program']);
            });
        }
        if ($filters['rrr'] !== '') $query->where('invoices.rrr', 'LIKE', '%' . $filters['rrr'] . '%');
        if ($filters['service'] !== '') $query->where('invoices.description', $filters['service']);
        if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $filters['date_from'])) $query->whereDate('invoices.updated_at', '>=', $filters['date_from']);
        if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $filters['date_to'])) $query->whereDate('invoices.updated_at', '<=', $filters['date_to']);

        $summary = (clone $query)->selectRaw('COUNT(*) AS payments, COALESCE(SUM(' . $baseAmount . '), 0) AS amount')->first();
        $services = (clone $query)
            ->selectRaw('invoices.description AS payment_description')
            ->selectRaw('COUNT(*) AS payments, COALESCE(SUM(' . $baseAmount . '), 0) AS amount')
            ->groupBy('invoices.description')->orderByDesc('amount')->limit(100)->get()
            ->map(fn ($row) => ['label' => trim((string) ($row->payment_description ?? '')) ?: 'Other payments', 'payments' => (int) $row->payments, 'amount' => (float) $row->amount])->values()->all();
        $rows = (clone $query)
            ->select(['invoices.id', 'invoices.name', 'invoices.username', 'invoices.rrr', 'invoices.description', 'invoices.status', 'invoices.session', 'invoices.updated_at'])
            ->selectRaw($baseAmount . ' AS amount')
            ->orderByDesc('invoices.updated_at')->orderByDesc('invoices.id')->offset(($filters['page'] - 1) * $filters['limit'])->limit($filters['limit'])->get()
            ->map(fn ($row) => [
                'id' => (string) $row->id,
                'session' => (string) $row->session,
                'name' => (string) ($row->name ?: 'Payment record'),
                'student_id' => (string) ($row->username ?: ''),
                'reference' => (string) ($row->rrr ?: ''),
                'description' => trim((string) ($row->description ?? '')) ?: 'Other payments',
                'status' => (string) ($row->status ?: 'Paid'),
                'amount' => (float) $row->amount,
                'created_at' => $row->updated_at ? \Carbon\Carbon::parse($row->updated_at)->toIso8601String() : null,
            ])->values()->all();

        $matrics = DB::table('students')->whereIn('user_id', array_column($rows, 'student_id'))->pluck('username', 'user_id');
        foreach ($rows as &$row) {
            $row['student_id'] = (string) ($matrics[$row['student_id']] ?? '');
        }
        unset($row);

        return [
            'success' => true, 'school' => 'ug', 'label' => 'Undergraduate', 'status' => 'ok',
            'session' => $filters['session'], 'status_filter' => $filters['status'], 'summary' => ['payments' => (int) ($summary->payments ?? 0), 'amount' => (float) ($summary->amount ?? 0)],
            'services' => $services, 'rows' => $rows, 'page' => $filters['page'],
            'last_page' => max(1, (int) ceil(($summary->payments ?? 0) / $filters['limit'])),
            'has_more' => $filters['page'] * $filters['limit'] < ($summary->payments ?? 0),
        ];
    }

    private function buildRemoteSchoolRecords(string $school, array $filters): array
    {
        $source = (array) config('services.finance_summary.sources.' . $school, []);
        $label = (string) ($source['label'] ?? ucfirst($school));
        $url = trim((string) ($source['url'] ?? ''));
        $apiKey = trim((string) ($source['api_key'] ?? ''));
        if ($url === '' || $apiKey === '') {
            return ['success' => true, 'school' => $school, 'label' => $label, 'status' => 'unavailable', 'error' => 'This school payment source is not configured.', 'session' => $filters['session'], 'summary' => ['payments' => 0, 'amount' => 0], 'services' => [], 'rows' => [], 'has_more' => false];
        }

        try {
            $response = Http::timeout(6)->withOptions(['connect_timeout' => 2])->retry(1, 120)
                ->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                ->get($url, array_filter([
                    'session' => $filters['session'],
                    'status' => 'Paid',
                    'scope' => 'base',
                    'date_from' => $filters['date_from'] ?: null,
                    'date_to' => $filters['date_to'] ?: null,
                    'limit' => 250,
                ], static fn ($value) => $value !== null && $value !== ''));
            if (! $response->successful() || ! $response->json('success')) {
                return ['success' => true, 'school' => $school, 'label' => $label, 'status' => 'unavailable', 'error' => 'The school payment source returned an error.', 'session' => $filters['session'], 'summary' => ['payments' => 0, 'amount' => 0], 'services' => [], 'rows' => [], 'has_more' => false];
            }

            $payload = (array) $response->json();
            $rows = collect((array) ($payload['rows'] ?? []))->map(fn ($row) => [
                'id' => (string) ($row['id'] ?? ''),
                'name' => (string) ($row['name'] ?? 'Payment record'),
                'student_id' => (string) ($row['student_id'] ?? ''),
                'reference' => (string) ($row['reference'] ?? ''),
                'description' => (string) ($row['description'] ?? 'Payment'),
                'status' => (string) ($row['status'] ?? 'Paid'),
                'amount' => (float) ($row['base_amount'] ?? $row['gross_amount'] ?? 0),
                'created_at' => $row['created_at'] ?? null,
            ]);
            $descriptionOptions = $rows->pluck('description')->unique()->sort()->map(fn ($label) => ['label' => $label])->values()->all();
            if ($filters['q'] !== '') {
                $needle = strtolower($filters['q']);
                $rows = $rows->filter(fn ($row) => str_contains(strtolower(implode(' ', [$row['name'], $row['student_id'], $row['reference'], $row['description']])), $needle));
            }
            if ($filters['service'] !== '') $rows = $rows->filter(fn ($row) => strcasecmp($row['description'], $filters['service']) === 0);
            $rows = $rows->values();

            $useApiTotals = $filters['q'] === '' && $filters['service'] === '';
            $summary = (array) ($payload['summary'] ?? []);
            $services = collect((array) ($payload['service_summary'] ?? []))->map(fn ($service) => [
                'label' => (string) ($service['label'] ?? 'Payment'),
                'payments' => (int) ($service['invoice_count'] ?? 0),
                'amount' => (float) ($service['gross_amount'] ?? 0),
            ])->values();
            if (! $useApiTotals) {
                $summary = ['invoice_count' => $rows->count(), 'gross_amount' => $rows->sum('amount')];
                $services = $rows->groupBy('description')->map(fn ($items, $name) => ['label' => $name ?: 'Other payments', 'payments' => $items->count(), 'amount' => $items->sum('amount')])->sortByDesc('amount')->values();
            }

            return [
                'success' => true, 'school' => $school, 'label' => $label, 'status' => 'ok', 'error' => null, 'session' => $filters['session'], 'status_filter' => 'paid',
                'summary' => ['payments' => (int) ($summary['invoice_count'] ?? 0), 'amount' => (float) ($summary['gross_amount'] ?? 0)],
                'services' => $services->all(), 'rows' => $rows->slice(($filters['page'] - 1) * $filters['limit'], $filters['limit'])->values()->all(),
                'page' => $filters['page'], 'last_page' => max(1, (int) ceil($rows->count() / $filters['limit'])),
                'has_more' => $filters['page'] * $filters['limit'] < $rows->count(),
                'limited' => true, 'available_count' => $rows->count(),
                'description_options' => $descriptionOptions,
                'scope_note' => 'The list and its search cover the latest 250 paid records supplied by this school. Narrow the dates to find older payments. Unfiltered totals cover the full selected period.',
            ];
        } catch (\Throwable $exception) {
            Log::warning('School payment records unavailable', ['school' => $school, 'error' => $exception->getMessage()]);
            return ['success' => true, 'school' => $school, 'label' => $label, 'status' => 'unavailable', 'error' => 'The school payment source could not be reached.', 'session' => $filters['session'], 'summary' => ['payments' => 0, 'amount' => 0], 'services' => [], 'rows' => [], 'has_more' => false];
        }
    }

    private function buildSchoolSummary(string $session): array
    {
        $sessionFilter = strtolower($session) === 'all' ? null : $session;
        $baseAmount = "COALESCE(CAST(invoices.base_amount AS DECIMAL(15,2)), GREATEST(CAST(invoices.amount AS DECIMAL(15,2)) - COALESCE(CAST(invoices.surcharge_amount AS DECIMAL(15,2)), 0), 0))";
        $query = DB::table('invoices')
            ->where('invoices.status', 'Paid')
            ->whereRaw("UPPER(COALESCE(invoices.description, '')) NOT LIKE ?", ['%REFUND%']);
        if ($sessionFilter) {
            $query->where('invoices.session', $sessionFilter);
        }

        $summary = (clone $query)
            ->selectRaw('COUNT(*) AS payment_count, COALESCE(SUM(' . $baseAmount . '), 0) AS amount')
            ->first();
        $services = (clone $query)
            ->selectRaw("invoices.description AS payment_description")
            ->selectRaw('COUNT(*) AS payment_count, COALESCE(SUM(' . $baseAmount . '), 0) AS amount')
            ->groupBy('invoices.description')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($row) => [
                'label' => trim((string) ($row->payment_description ?? '')) ?: 'Other payments',
                'payments' => (int) $row->payment_count,
                'amount' => (float) $row->amount,
            ])->values()->all();

        $schools = [[
            'key' => 'ug',
            'label' => 'Undergraduate',
            'short_label' => 'UG',
            'status' => 'ok',
            'error' => null,
            'payments' => (int) ($summary->payment_count ?? 0),
            'amount' => (float) ($summary->amount ?? 0),
            'services' => $services,
        ]];

        $remote = app(FinanceSummaryAggregationService::class)->collect(null, null, $sessionFilter);
        foreach ((array) ($remote['sources'] ?? []) as $source) {
            $sourceKey = strtolower((string) ($source['source'] ?? 'school'));
            $remoteAmount = (float) ($source['paid_amount'] ?? 0);
            if ($remoteAmount <= 0 && (float) ($source['gross_amount'] ?? 0) > 0) {
                $remoteAmount = (float) $source['gross_amount'];
            }
            $remotePayments = (int) ($source['paid_count'] ?? 0);
            if ($remotePayments <= 0) {
                $remotePayments = (int) ($source['count'] ?? 0);
            }
            $schools[] = [
                'key' => $sourceKey,
                'label' => (string) ($source['label'] ?? ucfirst($sourceKey)),
                'short_label' => $sourceKey === 'sbrs' ? 'SBRS' : ($sourceKey === 'institute' ? 'Institute' : 'PG'),
                'status' => (string) ($source['status'] ?? 'unavailable'),
                'error' => $source['error'] ?? null,
                'payments' => $remotePayments,
                'amount' => $remoteAmount,
                'services' => collect((array) ($source['services'] ?? []))->map(fn ($service) => [
                    'label' => (string) ($service['label'] ?? 'Payment'),
                    'payments' => (int) ($service['invoice_count'] ?? $service['payment_count'] ?? 0),
                    'amount' => (float) ($service['gross_amount'] ?? $service['amount'] ?? 0),
                ])->values()->all(),
            ];
        }

        return [
            'success' => true,
            'session' => $session ?: 'All sessions',
            'updated_at' => now()->toIso8601String(),
            'schools' => $schools,
            'totals' => [
                'payments' => (int) collect($schools)->sum('payments'),
                'amount' => (float) collect($schools)->sum('amount'),
            ],
        ];
    }

    /**
     * Show the administrator payment workspace. This is separate from the
     * student payment page so an administrator can create a payment for a
     * payer who is not a portal student.
     */
    public function adminPaymentPage(Request $request)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return redirect('/')->with('error', 'You do not have permission to open the payment desk.');
        }

        $services = collect(SystemSettingsController::getRemitaServiceCatalog())
            ->filter(function (array $service) {
                return !empty($service['active'])
                    && trim((string) ($service['service_type_id'] ?? '')) !== '';
            })
            ->values();

        // Keep the payment desk useful after an invoice is created: administrators
        // should be able to find every invoice without leaving this workspace.
        // The query is deliberately server-side and paginated because the invoices
        // table contains the complete payment history.
        $search = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));
        $sessionFilter = trim((string) $request->input('payment_session', ''));
        $descriptionFilter = trim((string) $request->input('description', ''));
        $from = trim((string) $request->input('from', ''));
        $to = trim((string) $request->input('to', ''));

        $paymentQuery = DB::table('invoices')
            ->leftJoin('users', 'users.id', '=', 'invoices.username')
            ->leftJoin('students', 'students.user_id', '=', 'invoices.username')
            // The admin payment desk must not mix student-generated invoices
            // into its records. Admin invoices are marked at creation time.
            ->whereIn('invoices.fees_type', ['Admin initiated', 'Admin reconciled']);

        if ($search !== '') {
            $paymentQuery->where(function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where('invoices.name', 'LIKE', $like)
                    ->orWhere('invoices.email', 'LIKE', $like)
                    ->orWhere('invoices.phone', 'LIKE', $like)
                    ->orWhere('invoices.rrr', 'LIKE', $like)
                    ->orWhere('invoices.orderId', 'LIKE', $like)
                    ->orWhere('invoices.description', 'LIKE', $like)
                    ->orWhere('students.username', 'LIKE', $like)
                    ->orWhere('users.name', 'LIKE', $like);
            });
        }
        if ($status !== '' && strtolower($status) !== 'all') {
            $paymentQuery->where('invoices.status', $status);
        }
        if ($sessionFilter !== '' && strtolower($sessionFilter) !== 'all') {
            $paymentQuery->where('invoices.session', $sessionFilter);
        }
        if ($descriptionFilter !== '' && strtolower($descriptionFilter) !== 'all') {
            $paymentQuery->where('invoices.description', $descriptionFilter);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $paymentQuery->whereDate('invoices.created_at', '>=', $from);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $paymentQuery->whereDate('invoices.created_at', '<=', $to);
        }

        $payments = (clone $paymentQuery)
            ->select([
                'invoices.id', 'invoices.username', 'invoices.name', 'invoices.email',
                'invoices.phone', 'invoices.description', 'invoices.amount',
                'invoices.base_amount', 'invoices.surcharge_amount', 'invoices.session',
                'invoices.rrr', 'invoices.orderId', 'invoices.status',
                'invoices.payment_method', 'invoices.created_at', 'invoices.updated_at',
                'users.name as account_name', 'students.username as student_id',
            ])
            ->orderByDesc('invoices.created_at')
            ->orderByDesc('invoices.id')
            ->paginate(25, ['*'], 'payments_page')
            ->withQueryString();

        $paymentMetrics = [
            'records' => (int) (clone $paymentQuery)->count('invoices.id'),
            'paid_count' => (int) (clone $paymentQuery)->where('invoices.status', 'Paid')->count('invoices.id'),
            'paid_amount' => (float) (clone $paymentQuery)->where('invoices.status', 'Paid')->sum('invoices.amount'),
            'pending_count' => (int) (clone $paymentQuery)->whereIn('invoices.status', ['Pending', 'Processing'])->count('invoices.id'),
            'pending_amount' => (float) (clone $paymentQuery)->whereIn('invoices.status', ['Pending', 'Processing'])->sum('invoices.amount'),
            'failed_count' => (int) (clone $paymentQuery)->whereIn('invoices.status', ['Failed', 'Cancelled', 'Rejected'])->count('invoices.id'),
        ];

        $paymentDescriptions = DB::table('invoices')
            ->whereIn('fees_type', ['Admin initiated', 'Admin reconciled'])
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->select('description')
            ->distinct()
            ->orderBy('description')
            ->limit(250)
            ->pluck('description');

        $currentPaymentSession = trim((string) SystemSettingsController::getSchoolFeesSession());
        $paymentSessions = DB::table('session')
            ->whereNotNull('title')
            ->where('title', '!=', '')
            ->orderByDesc('title')
            ->pluck('title')
            ->map(fn ($title) => trim((string) $title))
            ->filter()
            ->unique()
            ->values();

        // Keep the current session and the next academic session available even
        // before the next session has been entered in the session table.
        $futurePaymentSession = $this->nextAcademicSession($currentPaymentSession);
        if ($futurePaymentSession !== null && !$paymentSessions->contains($futurePaymentSession)) {
            $paymentSessions->prepend($futurePaymentSession);
        }
        if ($currentPaymentSession !== '' && !$paymentSessions->contains($currentPaymentSession)) {
            $paymentSessions->prepend($currentPaymentSession);
        }

        return view('main', [
            'page' => 'admin make payment',
            'title' => 'ADMIN PAYMENTS',
            'paymentServices' => $services,
            'paymentSessions' => $paymentSessions->map(fn ($title) => (object) ['title' => $title]),
            'paymentSession' => $currentPaymentSession,
            'futurePaymentSession' => $futurePaymentSession,
            'payments' => $payments,
            'paymentMetrics' => $paymentMetrics,
            'paymentDescriptions' => $paymentDescriptions,
            'paymentFilters' => [
                'q' => $search,
                'status' => $status,
                'payment_session' => $sessionFilter,
                'description' => $descriptionFilter,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    /**
     * Resolve a student number for the administrator payment form. The linked
     * user ID is returned because invoices use users.id as their owner key.
     */
    public function adminPaymentRecipient(Request $request)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return response()->json(['message' => 'You do not have permission to search payment recipients.'], 403);
        }

        $reference = trim((string) $request->query('student_number', ''));
        $recipientType = trim((string) $request->query('recipient_type', 'student'));
        if ($reference === '') {
            return response()->json(['message' => 'Enter a student ID number first.'], 422);
        }
        if ($recipientType === 'user') {
            $user = DB::table('users')
                ->where('username', $reference)
                ->orWhere('id', $reference)
                ->first(['id', 'username', 'name', 'phone', 'accType']);
            if (!$user) {
                return response()->json(['message' => 'No portal account was found for that username or account ID.'], 404);
            }
            return response()->json(['user' => [
                'user_id' => (string) $user->id,
                'username' => (string) $user->username,
                'name' => trim((string) $user->name),
                'phone' => trim((string) $user->phone),
                'account_type' => trim((string) $user->accType),
            ]]);
        }
        if ($recipientType !== 'student') {
            return response()->json(['message' => 'Choose a student or portal user.'], 422);
        }

        $student = DB::table('students')
            ->leftJoin('users', 'users.id', '=', 'students.user_id')
            ->whereRaw('TRIM(students.username) = ?', [$reference])
            ->select([
                'students.user_id',
                'students.username',
                'students.fullname',
                'students.contact_email',
                'students.home_email',
                'students.contact_phone',
                'students.home_phone',
                'students.program',
                'students.level',
                'students.level_of_entry',
                'students.session_of_entry',
                'users.name as account_name',
                'users.phone as account_phone',
            ])
            ->first();

        if (!$student || trim((string) $student->user_id) === '') {
            return response()->json(['message' => 'No student record was found for that ID number.'], 404);
        }

        $feeLevels = DB::table('school_fees')
            ->where('program', trim((string) $student->program))
            ->whereIn('type', ['NEW', 'RETURNING'])
            ->where('status', '1')
            ->orderByRaw('CAST(level AS UNSIGNED)')
            ->get(['level', 'type', 'amount'])
            ->map(fn ($fee) => [
                'level' => trim((string) $fee->level),
                'type' => strtoupper(trim((string) $fee->type)),
                'amount' => (float) $fee->amount,
            ])
            ->values();

        return response()->json([
            'student' => [
                'user_id' => (string) $student->user_id,
                'student_number' => (string) ($student->username ?: $reference),
                'name' => trim((string) ($student->fullname ?: $student->account_name)),
                'email' => trim((string) ($student->contact_email ?: $student->home_email)),
                'phone' => trim((string) ($student->contact_phone ?: $student->home_phone ?: $student->account_phone)),
                'program' => trim((string) $student->program),
                'current_level' => trim((string) $student->level),
                'level_of_entry' => trim((string) $student->level_of_entry),
                'session_of_entry' => trim((string) $student->session_of_entry),
                'fee_levels' => $feeLevels,
            ],
        ]);
    }

    private function nextAcademicSession(?string $session): ?string
    {
        if (!preg_match('/^(\d{4})\s*\/\s*(\d{4})$/', trim((string) $session), $matches)) {
            return null;
        }

        return ((int) $matches[1] + 1) . '/' . ((int) $matches[2] + 1);
    }

    /**
     * Look up a Remita payment that was successful at the gateway but never
     * reached the local invoices table. This endpoint is read-only; it never
     * creates a local record until the administrator submits the reconciliation
     * form after choosing the account, service and academic session.
     */
    public function lookupExternalRemitaPayment(Request $request)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return response()->json(['message' => 'You do not have permission to look up external payments.'], 403);
        }

        $rrr = trim((string) $request->input('rrr', ''));
        if (!preg_match('/^\d{12}$/', $rrr)) {
            return response()->json(['message' => 'Enter the 12-digit Remita reference.'], 422);
        }

        $existing = DB::table('invoices')->where('rrr', $rrr)->first([
            'id', 'username', 'name', 'description', 'session', 'amount', 'status', 'payment_method',
        ]);
        if ($existing) {
            return response()->json([
                'message' => 'This RRR is already recorded on the portal.',
                'existing' => $existing,
            ], 409);
        }

        $result = app(\App\Services\RemitaVerificationService::class)->lookupReference(
            $rrr,
            (string) SystemSettingsController::getRemitaBaseUrl(),
            (string) config('services.remita.merchant_id'),
            (string) config('services.remita.api_key')
        );

        if (($result['state'] ?? '') !== 'paid') {
            $messages = [
                'pending' => 'Remita still reports this reference as pending. Do not record it as paid yet.',
                'failed' => 'Remita did not confirm this reference as successful.',
                'review' => 'Remita returned details that need review before this reference can be recorded.',
                'unavailable' => 'The Remita verification service is unavailable. Please try again shortly.',
            ];
            return response()->json([
                'message' => $messages[$result['state'] ?? 'unavailable'] ?? 'The reference could not be confirmed.',
                'state' => $result['state'] ?? 'unavailable',
                'gateway' => $this->reconciliationGatewaySummary($result),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Remita confirmed this payment. Complete the reconciliation details below.',
            'state' => 'paid',
            'gateway' => $this->reconciliationGatewaySummary($result),
        ]);
    }

    /**
     * Create a local paid invoice for a gateway-confirmed RRR that is missing
     * locally. The gateway is checked again server-side before insertion so the
     * browser cannot manufacture a successful payment or change its amount.
     */
    public function reconcileExternalRemitaPayment(Request $request)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return response()->json(['message' => 'You do not have permission to reconcile external payments.'], 403);
        }

        $validated = $request->validate([
            'rrr' => ['required', 'regex:/^\d{12}$/'],
            'recipient_type' => 'required|in:student,user,other',
            'student_number' => 'nullable|string|max:80|required_if:recipient_type,student',
            'portal_username' => 'nullable|string|max:100|required_if:recipient_type,user',
            'payer_name' => 'nullable|string|max:160',
            'email' => 'nullable|email:rfc,dns|max:160',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]{7,30}$/'],
            'service_type' => 'required|string|max:80',
            'description' => 'required|string|max:180',
            'session' => 'required|string|max:30',
        ]);

        $rrr = trim((string) $validated['rrr']);
        if (DB::table('invoices')->where('rrr', $rrr)->exists()) {
            return response()->json(['message' => 'This RRR is already recorded. Refresh the payment desk before trying again.'], 409);
        }

        $gateway = app(\App\Services\RemitaVerificationService::class)->lookupReference(
            $rrr,
            (string) SystemSettingsController::getRemitaBaseUrl(),
            (string) config('services.remita.merchant_id'),
            (string) config('services.remita.api_key')
        );
        if (($gateway['state'] ?? '') !== 'paid' || !is_numeric($gateway['amount'] ?? null) || (float) $gateway['amount'] <= 0) {
            return response()->json(['message' => 'Remita did not confirm a successful payment with a valid amount. Look up the RRR again before saving it.'], 422);
        }

        $services = collect(SystemSettingsController::getRemitaServiceCatalog());
        $service = $services->first(function (array $item) use ($validated) {
            return trim((string) ($item['key'] ?? '')) === trim((string) $validated['service_type'])
                && !empty($item['active'])
                && trim((string) ($item['service_type_id'] ?? '')) !== '';
        });
        if (!is_array($service)) {
            return response()->json(['message' => 'Select an active payment service from the catalogue.'], 422);
        }
        $gatewayService = trim((string) ($gateway['serviceTypeId'] ?? ''));
        $configuredService = trim((string) ($service['service_type_id'] ?? ''));
        if ($gatewayService !== '' && $configuredService !== $gatewayService) {
            return response()->json(['message' => 'The selected service does not match the service recorded by Remita for this RRR.'], 422);
        }

        $student = null;
        $portalUser = null;
        $recipientType = (string) $validated['recipient_type'];
        if ($recipientType === 'student') {
            $student = DB::table('students')
                ->leftJoin('users', 'users.id', '=', 'students.user_id')
                ->whereRaw('TRIM(students.username) = ?', [trim((string) $validated['student_number'])])
                ->select([
                    'students.user_id', 'students.username', 'students.fullname', 'students.contact_email',
                    'students.home_email', 'students.contact_phone', 'students.home_phone', 'students.faculty',
                    'students.department', 'students.program', 'students.level', 'students.level_of_entry',
                    'users.name as account_name', 'users.phone as account_phone',
                ])->first();
            if (!$student || trim((string) $student->user_id) === '') {
                return response()->json(['message' => 'No student record was found for that ID number.'], 422);
            }
        } elseif ($recipientType === 'user') {
            $reference = trim((string) $validated['portal_username']);
            $portalUser = DB::table('users')
                ->where(function ($query) use ($reference) {
                    $query->where('username', $reference)->orWhere('id', $reference);
                })->first(['id', 'username', 'name', 'phone']);
            if (!$portalUser) {
                return response()->json(['message' => 'No portal account was found for that username or account ID.'], 422);
            }
        }

        $payerName = trim((string) ($validated['payer_name'] ?? ''));
        $payerEmail = strtolower(trim((string) ($validated['email'] ?? '')));
        $payerPhone = trim((string) ($validated['phone'] ?? ''));
        if ($student) {
            $payerName = $payerName ?: trim((string) ($student->fullname ?: $student->account_name));
            $payerEmail = $payerEmail ?: strtolower(trim((string) ($student->contact_email ?: $student->home_email)));
            $payerPhone = $payerPhone ?: trim((string) ($student->contact_phone ?: $student->home_phone ?: $student->account_phone));
        } elseif ($portalUser) {
            $payerName = $payerName ?: trim((string) $portalUser->name);
            $payerPhone = $payerPhone ?: trim((string) $portalUser->phone);
        }
        if ($payerName === '') {
            return response()->json(['message' => 'Enter or find the payer name before saving the payment.'], 422);
        }

        $allowedSessions = DB::table('session')->whereNotNull('title')->pluck('title')
            ->map(fn ($value) => trim((string) $value))->filter()->all();
        $currentSession = trim((string) SystemSettingsController::getSchoolFeesSession());
        if ($currentSession !== '') $allowedSessions[] = $currentSession;
        $nextSession = $this->nextAcademicSession($currentSession);
        if ($nextSession !== null) $allowedSessions[] = $nextSession;
        $paymentSession = trim((string) $validated['session']);
        if (!in_array($paymentSession, array_unique($allowedSessions), true)) {
            return response()->json(['message' => 'Choose a listed academic session.'], 422);
        }

        $gatewayAmount = round((float) $gateway['amount'], 2);
        $serviceTypeId = $gatewayService !== '' ? $gatewayService : $configuredService;
        $orderId = trim((string) ($gateway['orderId'] ?? '')) ?: ('RECONCILED-' . $rrr);
        $invoiceId = DB::table('invoices')->insertGetId([
            'username' => $student ? $student->user_id : ($portalUser ? $portalUser->id : session('id')),
            'name' => $payerName,
            'email' => $payerEmail ?: null,
            'phone' => $payerPhone ?: null,
            'amount' => $gatewayAmount,
            'base_amount' => $gatewayAmount,
            'surcharge_amount' => 0,
            'rrr' => $rrr,
            'orderId' => $orderId,
            'description' => trim((string) $validated['description']),
            'payment_method' => 'Remita (reconciled)',
            'status' => 'Processing',
            'rrr_status' => (string) ($gateway['status'] ?? '00'),
            'serviceTypeId' => $serviceTypeId,
            'fees_type' => 'Admin reconciled',
            'amount_type' => ($student || $portalUser) ? 'Portal account' : 'External payer',
            'session' => $paymentSession,
            'faculty' => $student->faculty ?? null,
            'department' => $student->department ?? null,
            'program' => $student->program ?? null,
            'level' => $student->level ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $invoice = DB::table('invoices')->where('id', $invoiceId)->first();
            $request->headers->set('Accept', 'application/json');
            app(\App\Http\Controllers\InvoicesController::class)
                ->settleReconciledInvoice($request, $invoice, (string) ($gateway['status'] ?? '00'));

            $settledStatus = DB::table('invoices')->where('id', $invoiceId)->value('status');
            if (strcasecmp((string) $settledStatus, 'Paid') !== 0) {
                Log::warning('Reconciled Remita payment did not settle as paid', [
                    'invoice_id' => $invoiceId,
                    'status' => $settledStatus,
                ]);
                return response()->json(['message' => 'Remita confirmed the payment, but the portal could not mark it as paid. The record was retained for administrator review.'], 500);
            }
        } catch (\Throwable $exception) {
            Log::error('Reconciled Remita payment settlement failed', [
                'invoice_id' => $invoiceId,
                'exception_type' => get_class($exception),
            ]);
            return response()->json(['message' => 'The payment was verified, but the portal could not finish applying it. The record was retained for administrator review.'], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'The confirmed payment was added to the portal successfully.',
            'invoice_id' => $invoiceId,
            'rrr' => $rrr,
            'amount' => $gatewayAmount,
        ]);
    }

    private function reconciliationGatewaySummary(array $result): array
    {
        return collect($result)->only([
            'state', 'status', 'rrr', 'amount', 'orderId', 'serviceTypeId', 'payerName', 'paymentDate', 'reason',
        ])->all();
    }

    /**
     * Generate a Remita invoice for an administrator-entered payer using the
     * same preparation, split allocation and invoice transaction as students.
     */
    public function createAdminPayment(Request $request)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return redirect('/')->with('error', 'You do not have permission to create a payment.');
        }

        $validated = $request->validate([
            'recipient_type' => 'required|in:student,user,other',
            'student_number' => 'nullable|string|max:80|required_if:recipient_type,student',
            'portal_username' => 'nullable|string|max:100|required_if:recipient_type,user',
            'payer_name' => 'nullable|string|max:160',
            'email' => 'nullable|email:rfc,dns|max:160',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]{7,30}$/'],
            'description' => 'required|string|max:180',
            'service_type' => 'required|string|max:80',
            'level' => 'nullable|string|max:10|required_if:service_type,school_fees',
            'amount' => 'nullable|numeric|min:1|max:999999999.99',
            'session' => 'required|string|max:30',
            'primary_account_name' => 'required|string|max:160',
            'primary_account_number' => ['required', 'string', 'regex:/^\d{10,20}$/'],
            'primary_bank_code' => ['required', 'string', 'regex:/^\d{3,12}$/'],
        ], [
            'student_number.required_if' => 'Enter the student ID number for this payment.',
            'primary_account_number.regex' => 'Enter the 10 to 20 digit account number that Remita has whitelisted for this merchant profile.',
            'primary_bank_code.regex' => 'Enter a numeric bank code or routing code between 3 and 12 digits.',
        ]);

        $recipientType = (string) $validated['recipient_type'];
        $student = null;
        $portalUser = null;
        if ($recipientType === 'student') {
            $student = DB::table('students')
                ->leftJoin('users', 'users.id', '=', 'students.user_id')
                ->whereRaw('TRIM(students.username) = ?', [trim((string) $validated['student_number'])])
                ->select([
                    'students.user_id', 'students.username', 'students.fullname',
                    'students.contact_email', 'students.home_email',
                    'students.contact_phone', 'students.home_phone',
                    'students.faculty', 'students.department', 'students.program', 'students.level',
                    'students.level_of_entry',
                    'students.session_of_entry',
                    'users.name as account_name', 'users.phone as account_phone',
                ])
                ->first();

            if (!$student || trim((string) $student->user_id) === '') {
                return redirect()->back()->withInput()->withErrors([
                    'student_number' => 'No student record was found for that ID number.',
                ]);
            }
        } elseif ($recipientType === 'user') {
            $portalUser = DB::table('users')
                ->where(function ($query) use ($validated) {
                    $reference = trim((string) $validated['portal_username']);
                    $query->where('username', $reference)->orWhere('id', $reference);
                })
                ->first(['id', 'username', 'name', 'phone', 'accType']);
            if (!$portalUser) {
                return redirect()->back()->withInput()->withErrors([
                    'portal_username' => 'No portal account was found for that username or account ID.',
                ]);
            }
        }

        $payerName = trim((string) ($validated['payer_name'] ?? ''));
        $payerEmail = strtolower(trim((string) ($validated['email'] ?? '')));
        $payerPhone = trim((string) ($validated['phone'] ?? ''));
        if ($student) {
            $payerName = $payerName ?: trim((string) ($student->fullname ?: $student->account_name));
            $payerEmail = $payerEmail ?: strtolower(trim((string) ($student->contact_email ?: $student->home_email)));
            $payerPhone = $payerPhone ?: trim((string) ($student->contact_phone ?: $student->home_phone ?: $student->account_phone));
        }
        if ($portalUser) {
            $payerName = $payerName ?: trim((string) $portalUser->name);
            $payerPhone = $payerPhone ?: trim((string) $portalUser->phone);
        }
        if ($payerName === '' || $payerEmail === '' || $payerPhone === '') {
            $missing = [];
            if ($payerName === '') {
                $missing['payer_name'] = 'Enter the payer name.';
            }
            if ($payerEmail === '') {
                $missing['email'] = 'Enter an email address for the payment receipt.';
            }
            if ($payerPhone === '') {
                $missing['phone'] = 'Enter a phone number for the payment receipt.';
            }
            return redirect()->back()->withInput()->withErrors($missing);
        }

        $service = collect(SystemSettingsController::getRemitaServiceCatalog())
            ->filter(fn (array $item) => !empty($item['active']) && trim((string) ($item['service_type_id'] ?? '')) !== '')
            ->firstWhere('key', trim((string) $validated['service_type']));

        if (!is_array($service)) {
            return redirect()->back()->withInput()->with('error', 'Select a valid payment service from the list.');
        }

        $baseAmount = (float) ($validated['amount'] ?? 0);
        if ($service['key'] === 'school_fees') {
            if (!$student) {
                return redirect()->back()->withInput()->withErrors([
                    'student_number' => 'School fees can only be created for a student record. Select a student and find the record first.',
                ]);
            }
            $level = trim((string) $validated['level']);
            $entrySession = trim((string) $student->session_of_entry);
            $paymentSession = trim((string) $validated['session']);
            $feeType = $entrySession !== '' && $entrySession === $paymentSession ? 'NEW' : 'RETURNING';
            $fee = DB::table('school_fees')
                ->where('program', trim((string) $student->program))
                ->where('level', $level)
                ->where('type', $feeType)
                ->where('status', '1')
                ->first(['amount']);
            if (!$fee || (float) $fee->amount <= 0) {
                return redirect()->back()->withInput()->withErrors([
                    'level' => 'No active ' . strtolower($feeType) . ' school-fee amount is configured for this student’s programme and selected level.',
                ]);
            }
            $baseAmount = (float) $fee->amount;
        } elseif ($baseAmount <= 0) {
            $baseAmount = (float) ($service['amount'] ?? 0);
        }
        if ($baseAmount <= 0) {
            return redirect()->back()->withInput()->with('error', 'Enter the amount to collect for this service.');
        }

        $currentSession = trim((string) SystemSettingsController::getSchoolFeesSession());
        $allowedSessions = DB::table('session')->whereNotNull('title')->pluck('title')
            ->map(fn ($value) => trim((string) $value))->filter()->all();
        if ($currentSession !== '') $allowedSessions[] = $currentSession;
        $nextSession = $this->nextAcademicSession($currentSession);
        if ($nextSession !== null) $allowedSessions[] = $nextSession;
        if (!in_array(trim((string) $validated['session']), array_unique($allowedSessions), true)) {
            return redirect()->back()->withInput()->withErrors(['session' => 'Choose the current, a listed, or the next academic session.']);
        }

        $orderId = (string) random_int(92343459459, 93438458488);
        $payer = [
            'name' => $payerName,
            'email' => $payerEmail,
            'phone' => $payerPhone,
        ];
        $description = trim($validated['description']);

        try {
            $prepared = RemitaPaymentService::prepare(
                (string) $service['key'],
                $baseAmount,
                $orderId,
                $payer,
                $description,
                [], [
                    'label' => trim($validated['primary_account_name']),
                    'account_number' => trim($validated['primary_account_number']),
                    'bank_code' => trim($validated['primary_bank_code']),
                ]
            );
        } catch (\Throwable $exception) {
            Log::error('UG administrator payment preparation failed', [
                'service_key' => $service['key'] ?? null,
                'message' => $exception->getMessage(),
            ]);
            return redirect()->back()->withInput()->with('error', 'This payment service is not configured correctly. Please review the payment settings.');
        }

        $result = RemitaPaymentService::createRecoverableInvoice([
            'username' => $student ? $student->user_id : ($portalUser ? $portalUser->id : session('id')),
            'name' => $payer['name'],
            'phone' => $payer['phone'],
            'email' => $payer['email'],
            'session' => trim($validated['session']),
            'description' => $description,
            'amount' => $prepared['total_amount'],
            'orderId' => $orderId,
            'serviceTypeId' => $prepared['service_type_id'],
            'payment_method' => 'Remita',
            'fees_type' => 'Admin initiated',
            'amount_type' => ($student || $portalUser) ? 'Student' : 'External payer',
            'faculty' => $student->faculty ?? null,
            'department' => $student->department ?? null,
            'program' => $student->program ?? null,
            'level' => $student->level ?? null,
        ], $prepared, 'UG administrator payment');
        if (!$result['success']) {
            return redirect()->back()->withInput()->with('error', $result['message'] ?? 'The payment reference is still being processed. Please try again shortly.');
        }
        $invoiceId = $result['invoice_id'];

        return redirect()->route('admin.make-payment')->with([
            'success' => 'Payment invoice created successfully.',
            'adminPaymentResult' => [
                'invoice_id' => $invoiceId,
                'rrr' => $result['rrr'],
                'order_id' => $orderId,
                'payer_name' => $payer['name'],
                'description' => $description,
                'service_label' => $service['label'] ?? $service['key'],
                'base_amount' => $prepared['base_amount'],
                'surcharge_amount' => $prepared['surcharge_amount'],
                'total_amount' => $prepared['total_amount'],
            ],
        ]);
    }

    /**
     * Verify an admin-created Remita invoice without applying student-only
     * side effects such as ID assignment or hostel settlement.
     */
    public function verifyAdminPayment(Request $request, $id)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return redirect('/')->with('error', 'You do not have permission to verify this payment.');
        }

        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->whereIn('fees_type', ['Admin initiated', 'Admin reconciled'])
            ->first(['id', 'rrr', 'status']);

        if (!$invoice) {
            return redirect()->back()->with('error', 'Admin payment record not found.');
        }
        if (in_array(strtolower((string) $invoice->status), ['paid', 'successful', 'success'], true)) {
            return redirect()->back()->with('success', 'This payment is already marked as paid.');
        }
        if (trim((string) $invoice->rrr) === '') {
            return redirect()->back()->with('error', 'This invoice has no Remita reference to verify.');
        }

        $merchantId = trim((string) config('services.remita.merchant_id'));
        $apiKey = trim((string) config('services.remita.api_key'));
        if ($merchantId === '' || $apiKey === '') {
            return redirect()->back()->with('error', 'Remita verification is not configured.');
        }

        $rrr = trim((string) $invoice->rrr);
        $apiHash = hash('sha512', $rrr . $apiKey . $merchantId);
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => SystemSettingsController::getRemitaBaseUrl() . '/remita/exapp/api/v1/send/api/echannelsvc/' . $merchantId . '/' . $rrr . '/' . $apiHash . '/status.reg',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $apiHash,
            ],
        ]);
        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false || $curlError !== '') {
            return redirect()->back()->with('error', 'Payment verification could not connect to Remita. Please try again.');
        }
        if ($httpCode !== 200) {
            return redirect()->back()->with('error', 'Remita verification is temporarily unavailable (HTTP ' . $httpCode . ').');
        }

        $payload = json_decode($response, true);
        $remitaStatus = is_array($payload) ? trim((string) ($payload['status'] ?? '')) : '';
        if ($remitaStatus === '') {
            return redirect()->back()->with('error', 'Remita returned an incomplete verification response.');
        }

        $newStatus = in_array($remitaStatus, ['00', '01'], true)
            ? 'Paid'
            : (in_array($remitaStatus, ['021'], true) ? 'Pending' : 'Failed');

        DB::table('invoices')
            ->where('id', $invoice->id)
            ->whereIn('fees_type', ['Admin initiated', 'Admin reconciled'])
            ->update([
                'status' => $newStatus,
                'rrr_status' => $remitaStatus,
                'updated_at' => now(),
            ]);

        if ($newStatus === 'Paid') {
            return redirect()->back()->with('success', 'Payment verified successfully and marked as paid.');
        }
        if ($newStatus === 'Pending') {
            return redirect()->back()->with('error', 'Remita still reports this payment as pending.');
        }

        return redirect()->back()->with('error', 'Remita did not confirm this payment (status ' . $remitaStatus . ').');
    }

    /** Cancel a pending admin-created invoice while keeping its audit trail. */
    public function cancelAdminPayment(Request $request, $id)
    {
        if (!$this->canAccessAdminPaymentDesk()) {
            return redirect('/')->with('error', 'You do not have permission to cancel this payment.');
        }

        $updated = DB::table('invoices')
            ->where('id', $id)
            ->whereIn('fees_type', ['Admin initiated', 'Admin reconciled'])
            ->whereIn('status', ['Pending', 'Processing'])
            ->update([
                'status' => 'Cancelled',
                'rrr_status' => 'CANCELLED',
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return redirect()->back()->with('error', 'Only an open admin payment can be cancelled.');
        }

        return redirect()->back()->with('success', 'Admin payment cancelled successfully. A new reference can be created now.');
    }

    public function create(Request $req)
    {
        if(!session()->has('log')){return redirect('/');}
        $datas = $req->all();
        unset($datas['_token']);
        $datas = array_map('strtoupper', $datas);
        DB::table($this->table)->insert($datas);
        return redirect()->back()->with('success', 'Record Created!!!');
    }

    public function update(Request $req)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            if ($req->expectsJson()) return response()->json(['message' => 'Only administrators can update payment transactions.'], 403);
            return redirect('/')->with('error', 'Only administrators can update payment transactions.');
        }
        $validated = $req->validate([
            'id' => 'required|integer',
            'session' => 'required|string|max:20',
            'base_amount' => 'required|numeric|min:0',
        ]);

        $invoice = DB::table($this->table)
            ->where('id', $validated['id'])
            ->first(['amount', 'base_amount', 'surcharge_amount']);

        if (!$invoice) {
            if ($req->expectsJson()) return response()->json(['message' => 'Payment transaction not found.'], 404);
            return redirect()->back()->withErrors(['id' => 'Payment transaction not found.']);
        }

        $baseAmount = round((float) $validated['base_amount'], 2);
        $surchargeAmount = round((float) ($invoice->surcharge_amount ?? 0), 2);

        DB::table($this->table)
            ->where('id', $validated['id'])
            ->update([
                'session' => strtoupper(trim($validated['session'])),
                'base_amount' => $baseAmount,
                'amount' => round($baseAmount + $surchargeAmount, 2),
            ]);

        Cache::forever('finance_ledger_revision', (string) microtime(true));
        if ($req->expectsJson()) return response()->json(['success' => true]);
        return redirect()->back()->with('success', 'Record Updated!!!');
    }

    public function delete(Request $req)
    {
        if (!session()->has('log') || session('accType') !== 'Admin') {
            if ($req->expectsJson()) return response()->json(['message' => 'Only administrators can delete payment transactions.'], 403);
            return redirect('/')->with('error', 'Only administrators can delete payment transactions.');
        }
        $req->validate(['id' => 'required|integer']);
        $id = DB::table($this->table)->where('id',$req->id)->delete();
        Cache::forever('finance_ledger_revision', (string) microtime(true));
        if ($req->expectsJson()) return response()->json(['success' => true]);
        return redirect()->back()->with('success', 'Record Delete!!!');
    }
    public function searchApplicants(Request $req)
    {
        if (!session()->has('log') || session('accType') != 'Admin') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $query = trim($req->input('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        $results = [];
        $session = session('system_session');

        // Search users table only (fast, indexed on id)
        $users = DB::table('users')
            ->whereIn('accType', ['Student', 'Transfer'])
            ->where(function($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%")
                  ->orWhere('username', 'LIKE', "%{$query}%");
                if (is_numeric($query)) {
                    $q->orWhere('id', $query);
                }
            })
            ->select('id', 'name', 'username', 'accType')
            ->limit(20)
            ->get();

        if ($users->isEmpty()) {
            return response()->json([]);
        }

        // Batch: get all user IDs and check payments in one query
        $userIds = $users->pluck('id')->toArray();

        $paidInvoices = DB::table('invoices')
            ->whereIn('username', $userIds)
            ->whereIn('description', ['CHANGE OF COURSE FEE', 'INTER-UNIVERSITY TRANSFER FEE'])
            ->where('session', $session)
            ->where('status', 'Paid')
            ->select('username', 'description')
            ->get();

        $paidMap = [];
        foreach ($paidInvoices as $inv) {
            $paidMap[$inv->username . '|' . $inv->description] = true;
        }

        // Batch: get student details for student users
        $studentIds = $users->where('accType', 'Student')->pluck('id')->toArray();
        $studentDetails = [];
        if ($studentIds) {
            $stuRows = DB::table('students')->whereIn('user_id', $studentIds)->select('user_id', 'faculty', 'department')->get();
            foreach ($stuRows as $s) {
                $studentDetails[$s->user_id] = $s;
            }
        }

        foreach ($users as $u) {
            $stu = $studentDetails[$u->id] ?? null;
            $results[] = [
                'user_id' => $u->id,
                'name' => $u->name,
                'identifier' => $u->username,
                'faculty' => $stu->faculty ?? null,
                'department' => $stu->department ?? null,
                'type' => $u->accType == 'Student' ? 'student' : 'transfer',
                'type_label' => $u->accType == 'Student' ? 'Student' : 'Transfer Applicant',
                'has_paid_coc' => isset($paidMap[$u->id . '|CHANGE OF COURSE FEE']),
                'has_paid_iut' => isset($paidMap[$u->id . '|INTER-UNIVERSITY TRANSFER FEE']),
            ];
        }

        return response()->json($results);
    }

    public function confirmPayment(Request $req)
    {
        if (!session()->has('log') || session('accType') != 'Admin') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $req->validate([
            'user_id' => 'required|integer',
            'fee_type' => 'required|in:coc_voluntary,coc_obligatory,iut_nigeria,iut_abroad',
            'payment_reference' => 'required|string|max:100',
            'payment_receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $user = DB::table('users')->where('id', $req->user_id)->first();
        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Determine description and amount based on fee type
        switch ($req->fee_type) {
            case 'coc_voluntary':
                $description = 'CHANGE OF COURSE FEE';
                $amount = (float) SystemSettingsController::get('change_of_course_fee_voluntary', 100000);
                break;
            case 'coc_obligatory':
                $description = 'CHANGE OF COURSE FEE';
                $amount = (float) SystemSettingsController::get('change_of_course_fee_obligatory', 50000);
                break;
            case 'iut_nigeria':
                $description = 'INTER-UNIVERSITY TRANSFER FEE';
                $amount = (float) SystemSettingsController::get('inter_university_transfer_fee_nigeria', 150000);
                break;
            case 'iut_abroad':
                $description = 'INTER-UNIVERSITY TRANSFER FEE';
                $amount = (float) SystemSettingsController::get('inter_university_transfer_fee_abroad', 250000);
                break;
        }

        // Check if already has paid invoice for this
        $exists = DB::table('invoices')
            ->where('username', $user->id)
            ->where('description', $description)
            ->where('session', session('system_session'))
            ->where('status', 'Paid')
            ->exists();

        if ($exists) {
            return response()->json(['error' => 'This user already has a paid ' . $description . ' for this session'], 400);
        }

        // Handle receipt upload
        $receiptPath = null;
        if ($req->hasFile('payment_receipt')) {
            $file = $req->file('payment_receipt');
            $filename = 'offline_' . $req->user_id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/payment_receipts'), $filename);
            $receiptPath = 'uploads/payment_receipts/' . $filename;
        }

        // Create paid invoice
        DB::table('invoices')->insert([
            'username' => $user->id,
            'name' => $user->name,
            'amount' => $amount,
            'rrr' => 'OFFLINE-' . $req->payment_reference,
            'orderId' => 'OFFLINE-' . time() . rand(100,999),
            'description' => $description,
            'payment_method' => 'Offline',
            'status' => 'Paid',
            'session' => session('system_session'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $feeLabels = [
            'coc_voluntary' => 'Change of Course (Voluntary)',
            'coc_obligatory' => 'Change of Course (Obligatory)',
            'iut_nigeria' => 'Inter-University Transfer (Within Nigeria)',
            'iut_abroad' => 'Inter-University Transfer (Abroad)',
        ];

        return response()->json([
            'success' => true,
            'message' => 'Payment created for ' . $user->name . ' — ' . $feeLabels[$req->fee_type] . ' (₦' . number_format($amount, 2) . ')',
        ]);
    }
}
