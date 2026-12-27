<?php

namespace App\Http\Controllers;

use App\Services\NelfundReceiptArchive;
use App\Support\NelfundActivity;
use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NelfundOfficerController extends Controller
{
    private const PAID = ['Paid', 'Successful', 'Success'];
    private const ACTIVITY_ACTIONS = ['payment_imported', 'payment_created', 'payment_updated', 'payment_removed', 'receipt_requested', 'receipts_bulk_downloaded', 'ledger_exported', 'payment_action_submitted', 'payment_action_approved', 'payment_action_rejected'];
    private const RECEIPT_FILTERS = ['session', 'search', 'faculty', 'department', 'program', 'level', 'service', 'date_from', 'date_to'];

    public function officer(): object
    {
        abort_unless(session()->has('log') && session('accType') === 'Staff', 403);

        $staff = DB::table('staff')->where('username', session('username'))
            ->first(['id', 'username', 'name', 'appointment', 'unit', 'unit_id']);
        abort_unless($staff && strtoupper(trim((string) $staff->appointment)) === 'NELFUND OFFICER', 403,
            'This workspace is available to the appointed NELFUND Officer.');

        return $staff;
    }

    private function currentSession(): ?string
    {
        return SystemSettingsController::getSchoolFeesSession()
            ?: DB::table('session')->where('status', '1')->value('title');
    }

    private function ledger()
    {
        return DB::table('invoices as i')->whereIn('i.status', self::PAID)
            ->where('i.fees_type', 'nelfund')
            ->where(fn ($q) => $q->whereNull('i.description')->orWhere('i.description', '!=', 'REFUND'));
    }

    private function summarize($query): object
    {
        return (clone $query)->selectRaw('COUNT(*) as records, COUNT(DISTINCT i.username) as students, COALESCE(SUM(COALESCE(NULLIF(i.base_amount, 0), i.amount, 0)), 0) as amount')->first();
    }

    private function recordQuery(Request $request)
    {
        $query = $this->ledger();

        $session = trim((string) $request->input('session', ''));
        if ($session !== '' && strtolower($session) !== 'all') {
            $query->where('i.session', $session);
        }
        $service = trim((string) $request->input('service', ''));
        if ($service !== '' && strtolower($service) !== 'all') {
            $query->where('i.description', $service);
        }
        foreach (['faculty', 'department', 'program', 'level'] as $field) {
            $value = trim((string) $request->input($field, ''));
            if ($value !== '' && $value !== 'all') $query->where('i.' . $field, $value);
        }
        $from = trim((string) $request->input('date_from', ''));
        $to = trim((string) $request->input('date_to', ''));
        if ($from !== '') $query->whereDate('i.updated_at', '>=', $from);
        if ($to !== '') $query->whereDate('i.updated_at', '<=', $to);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $sub->where('i.rrr', 'like', $like)
                    ->orWhere('i.name', 'like', $like)
                    ->orWhere('i.username', 'like', $like)
                    ->orWhereExists(function ($q) use ($like) {
                        $q->selectRaw('1')->from('students as person')->whereColumn('person.user_id', 'i.username')
                            ->where(fn ($s) => $s->where('person.username', 'like', $like)->orWhere('person.fullname', 'like', $like));
                    });
            });
        }

        return $query;
    }

    /** Resolve catalogue titles without multiplying invoice rows when codes repeat. */
    private function detailQuery($query)
    {
        return (clone $query)->leftJoin('students as s', 's.user_id', '=', 'i.username')
            ->select(['i.id', 'i.username as student_user_id', 'i.name', 'i.rrr', 'i.amount', 'i.base_amount',
                'i.description', 'i.session', 'i.status', 'i.payment_method', 'i.faculty', 'i.department', 'i.program',
                'i.level', 'i.created_at', 'i.updated_at', 's.username as student_number', 's.fullname as student_name'])
            ->selectSub(DB::table('faculty as f')->select('f.title')->whereRaw('f.code COLLATE utf8mb4_unicode_ci = i.faculty COLLATE utf8mb4_unicode_ci')->orderByDesc('f.status')->orderBy('f.id')->limit(1), 'faculty_title')
            ->selectSub(DB::table('department as d')->select('d.title')->whereRaw('d.code COLLATE utf8mb4_unicode_ci = i.department COLLATE utf8mb4_unicode_ci AND d.faculty COLLATE utf8mb4_unicode_ci = i.faculty COLLATE utf8mb4_unicode_ci')->orderByDesc('d.status')->orderBy('d.id')->limit(1), 'department_title')
            ->selectSub(DB::table('program as p')->select('p.title')->whereRaw('p.code COLLATE utf8mb4_unicode_ci = i.program COLLATE utf8mb4_unicode_ci AND p.department COLLATE utf8mb4_unicode_ci = i.department COLLATE utf8mb4_unicode_ci AND p.faculty COLLATE utf8mb4_unicode_ci = i.faculty COLLATE utf8mb4_unicode_ci')->orderByDesc('p.status')->orderBy('p.id')->limit(1), 'program_title');
    }

    public function index(Request $request)
    {
        $staff = $this->officer();
        $data = $this->overviewData($request);
        return view('main', $data + [
            'page' => 'nelfund officer', 'title' => 'NELFUND', 'nelfundOfficer' => $staff,
            'nelfundSessions' => DB::table('session')->select('title')->orderByDesc('title')->pluck('title'),
        ]);
    }

    public function overview(Request $request)
    {
        $this->officer();
        $data = $this->overviewData($request);
        return response()->json([
            'html' => view('Admin.nelfund-officer-overview-content', $data)->render(),
            'session' => $data['nelfundSelectedSession'],
        ])->header('Cache-Control', 'private, no-store');
    }

    private function overviewData(Request $request): array
    {
        $request->validate(['session'=>'nullable|string|max:15']);
        $currentSession = $this->currentSession();
        $selectedSession = trim((string) $request->input('session', $currentSession ?: 'all')) ?: 'all';
        $base = $this->ledger();
        if (strtolower($selectedSession) !== 'all') {
            $base->where('i.session', $selectedSession);
        }
        $services = (clone $base)->select('i.description')->selectRaw('COUNT(*) as records, SUM(COALESCE(NULLIF(i.base_amount, 0), i.amount, 0)) as amount')->groupBy('i.description')->orderByDesc('amount')->get();
        $sessionBreakdown = $this->ledger()->select('i.session')
            ->selectRaw('COUNT(*) as records, COUNT(DISTINCT i.username) as students, SUM(COALESCE(NULLIF(i.base_amount, 0), i.amount, 0)) as amount')
            ->groupBy('i.session')->orderByDesc('i.session')->get();

        $summary = strtolower($selectedSession) === 'all' ? $this->summarize($base)
            : ($sessionBreakdown->firstWhere('session', $selectedSession) ?: (object) ['records'=>0, 'students'=>0, 'amount'=>0]);
        return [
            'nelfundCurrentSession' => $currentSession, 'nelfundSelectedSession' => $selectedSession,
            'nelfundReportCounts' => \App\Support\PaymentClaimProgress::nelfundCounts($selectedSession),
            'nelfundPendingActionCount' => Schema::hasTable('nelfund_payment_action_requests')
                ? DB::table('nelfund_payment_action_requests')->where('actor_username', session('username'))->where('status', 'pending')->count()
                : 0,
            'nelfundSummary' => $summary,
            'nelfundServicesBreakdown' => $services,
            'nelfundSessionBreakdown' => $sessionBreakdown,
        ];
    }

    public function manage(Request $request)
    {
        $staff = $this->officer();
        $data = $this->ledgerData($request);
        $data['nelfundPendingActionCount'] = Schema::hasTable('nelfund_payment_action_requests')
            ? DB::table('nelfund_payment_action_requests')->where('actor_username', $staff->username)->where('status','pending')->count()
            : 0;
        $sessions = DB::table('session')->select('title')->orderByDesc('title')->pluck('title');
        $services = $this->ledger()->whereNotNull('i.description')->where('i.description', '!=', '')->distinct()->orderBy('i.description')->pluck('i.description');
        return view('main', $data + [
            'page' => 'nelfund officer management', 'title' => 'NELFUND PAYMENT MANAGEMENT', 'nelfundOfficer' => $staff,
            'nelfundSessions' => $sessions, 'nelfundServices' => $services,
            'nelfundFaculties' => DB::table('faculty')->select('code', 'title')->distinct()->orderBy('title')->get(),
            'nelfundDepartments' => DB::table('department')->select('code', 'title', 'faculty')->distinct()->orderBy('title')->get(),
            'nelfundProgrammes' => DB::table('program')->select('code', 'title', 'faculty', 'department')->distinct()->orderBy('title')->get(),
        ]);
    }

    public function records(Request $request)
    {
        $this->officer();
        $data = $this->ledgerData($request);
        $records = $data['nelfundRecords'];
        $session = $data['nelfundSelectedSession'];
        $filters = $request->except(['page', 'category']);
        $filters['session'] = $session;
        $filters['per_page'] = $records->perPage();
        $page = $records->currentPage();
        return response()->json([
            'html' => view('Admin.nelfund-payment-results', $data)->render(),
            'summary' => $data['nelfundSummary'], 'session' => $session, 'page' => $page,
            'url' => $records->url($page),
            'export_url' => route('nelfund-officer.export', $filters),
            'receipt_plan_url' => route('nelfund-officer.receipts.plan', array_intersect_key($filters, array_flip(self::RECEIPT_FILTERS))),
            'overview_url' => route('nelfund-officer.dashboard', ['session'=>$session]),
            'activity_url' => route('nelfund-officer.activity', ['session'=>$session]),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function validateLedgerFilters(Request $request): void
    {
        $request->validate([
            'session'=>'nullable|string|max:15', 'search'=>'nullable|string|max:150',
            'faculty'=>'nullable|string|max:50', 'department'=>'nullable|string|max:50', 'program'=>'nullable|string|max:50',
            'level'=>'nullable|in:100,200,300,400,500,600,700', 'service'=>'nullable|string|max:255',
            'date_from'=>'nullable|date_format:Y-m-d', 'date_to'=>'nullable|date_format:Y-m-d',
            'per_page'=>'nullable|in:25,50,100', 'page'=>'nullable|integer|min:1',
        ]);
    }

    private function ledgerData(Request $request): array
    {
        $this->validateLedgerFilters($request);
        $currentSession = $this->currentSession();
        $request->query->remove('category');
        $request->mergeIfMissing(['session' => $currentSession ?: 'all']);

        $filtered = $this->recordQuery($request);
        $summary = $this->summarize($filtered);
        $perPage = in_array((int) $request->input('per_page'), [25, 50, 100], true) ? (int) $request->input('per_page') : 25;
        $page = min(max(1, Paginator::resolveCurrentPage()), max(1, (int) ceil($summary->records / $perPage)));
        $rows = $this->detailQuery($filtered)->orderByDesc('i.updated_at')->orderByDesc('i.id')->forPage($page, $perPage)->get();
        $records = new LengthAwarePaginator($rows, (int) $summary->records, $perPage, $page, ['path' => route('nelfund-officer.manage'), 'query' => $request->except('page')]);
        $pendingActions = $this->pendingInvoiceActions((string) $this->officer()->username);
        return [
            'nelfundCurrentSession' => $currentSession, 'nelfundSelectedSession' => (string) $request->input('session'),
            'nelfundRecords' => $records, 'nelfundSummary' => $summary,
            'nelfundPendingInvoiceActions' => $pendingActions,
        ];
    }

    /**
     * Return pending officer requests keyed by invoice ID. New records are not
     * in the paid ledger yet, while edits/removals need to be visibly locked
     * in the ledger until an administrator decides them.
     */
    private function pendingInvoiceActions(string $username): array
    {
        if (!Schema::hasTable('nelfund_payment_action_requests')) return [];

        $actions = [];
        $rows = DB::table('nelfund_payment_action_requests')
            ->where('actor_username', $username)
            ->where('status', 'pending')
            ->get(['id', 'action', 'source', 'payload', 'created_at']);

        foreach ($rows as $row) {
            $payload = json_decode((string) $row->payload, true) ?: [];
            $ids = [];
            if (!empty($payload['invoice_id'])) $ids[] = (int) $payload['invoice_id'];
            foreach ((array) ($payload['invoice_ids'] ?? []) as $id) $ids[] = (int) $id;
            foreach ((array) ($payload['rows'] ?? []) as $item) {
                if (!empty($item['existing_id'])) $ids[] = (int) $item['existing_id'];
            }
            foreach (array_unique(array_filter($ids)) as $invoiceId) {
                $actions[$invoiceId] = [
                    'request_id' => (int) $row->id,
                    'action' => (string) $row->action,
                    'source' => (string) $row->source,
                    'created_at' => $row->created_at,
                ];
            }
        }

        return $actions;
    }

    public function receipt(string $rrr)
    {
        $this->officer();
        abort_unless(PortalPermission::allows('/nelfund-officer', 'getpdf'), 403);
        $invoice = $this->ledger()->where('i.rrr', $rrr)
            ->first(['i.id', 'i.rrr', 'i.username', 'i.amount', 'i.base_amount', 'i.session']);
        abort_unless($invoice, 404, 'A paid NELFUND receipt was not found for that reference.');

        $student = DB::table('students')->where('user_id', $invoice->username)->first(['username']);
        NelfundActivity::record('receipt_requested', (int) $invoice->id, [
            'student_user_id' => $invoice->username, 'student_number' => $student->username ?? null,
            'rrr' => $invoice->rrr, 'session' => $invoice->session, 'amount' => (float) $invoice->base_amount > 0 ? $invoice->base_amount : $invoice->amount,
        ]);

        return redirect('/print-receipt/' . rawurlencode((string) $invoice->rrr));
    }

    private function receiptBulkQuery(Request $request)
    {
        $this->officer();
        abort_unless(PortalPermission::allows('/nelfund-officer', 'getpdf'), 403);
        $this->validateLedgerFilters($request);
        if (!$request->has('session')) {
            $request->merge(['session' => $this->currentSession() ?: 'all']);
        }
        // Reuse the same strictly NELFUND-only paid, non-refund ledger scope.
        return $this->recordQuery($request);
    }

    public function receiptBulkPlan(Request $request)
    {
        $query = $this->receiptBulkQuery($request);
        $filters = $request->only(self::RECEIPT_FILTERS);
        $parts = [];
        $first = null;
        $last = null;
        $count = 0;
        $total = 0;

        $addPart = function () use (&$parts, &$first, &$last, &$count, $filters) {
            if (!$count) return;
            $part = count($parts) + 1;
            $parts[] = [
                'part' => $part, 'count' => $count,
                'url' => route('nelfund-officer.receipts.download', $filters + [
                    'part' => $part, 'from_id' => $first, 'to_id' => $last, 'expected' => $count,
                ]),
            ];
            $first = null;
            $count = 0;
        };
        // Only read indexed invoice IDs; do not load or render receipts while
        // opening the dialog. Stable ID ranges avoid offset-based duplication.
        $query->select('i.id')->chunkById(2000, function ($rows) use (&$first, &$last, &$count, &$total, $addPart) {
            foreach ($rows as $row) {
                if ($first === null) $first = $row->id;
                $last = $row->id;
                $count++;
                $total++;
                if ($count === NelfundReceiptArchive::BATCH_SIZE) $addPart();
            }
        }, 'i.id', 'id');
        $addPart();

        return response()->json([
            'total' => $total, 'session' => $request->input('session'),
            'batch_size' => NelfundReceiptArchive::BATCH_SIZE, 'parts' => $parts,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function receiptBulkDownload(Request $request, NelfundReceiptArchive $archive): BinaryFileResponse
    {
        // Generating 500 individual PDFs is intentionally bounded, but can
        // take longer than PHP's default execution window on production data.
        set_time_limit(600);
        $query = $this->receiptBulkQuery($request);
        $batch = $request->validate([
            'part' => 'required|integer|min:1',
            'from_id' => 'required|integer|min:1',
            'to_id' => 'required|integer|gte:from_id',
            'expected' => 'required|integer|min:1|max:' . NelfundReceiptArchive::BATCH_SIZE,
        ]);
        $ids = (clone $query)->whereBetween('i.id', [$batch['from_id'], $batch['to_id']])
            ->orderBy('i.id')->limit(NelfundReceiptArchive::BATCH_SIZE + 1)->pluck('i.id');
        abort_unless($ids->count() === (int) $batch['expected'], 409,
            'The matching records have changed. Close and reopen the receipt download to refresh the list.');

        $records = $this->detailQuery($query)->whereIn('i.id', $ids)->orderBy('i.id')->get()->unique('id')->values();
        abort_unless($records->count() === $ids->count(), 409,
            'The matching records have changed. Close and reopen the receipt download.');

        // Legacy invoices can store the student number rather than the user
        // ID. The admin receipt flow supports both lookup strategies.
        $missingStudents = $records->filter(fn ($record) => !$record->student_number)
            ->pluck('student_user_id')->filter()->unique();
        if ($missingStudents->isNotEmpty()) {
            $legacyStudents = DB::table('students')->whereIn('username', $missingStudents)
                ->get(['username', 'fullname'])->keyBy('username');
            foreach ($records as $record) {
                if (!$record->student_number && ($student = $legacyStudents->get($record->student_user_id))) {
                    $record->student_number = $student->username;
                    $record->student_name = $student->fullname;
                }
            }
        }

        $path = $archive->create($records);
        try {
            NelfundActivity::record('receipts_bulk_downloaded', null, [
                'session' => $request->input('session'), 'record_count' => $records->count(),
                'part' => (int) $batch['part'], 'filters' => $request->only(self::RECEIPT_FILTERS),
                'first_invoice_id' => $ids->first(), 'last_invoice_id' => $ids->last(),
            ]);
            $session = preg_replace('/[^A-Za-z0-9-]/', '-', (string) $request->input('session', 'all'));
            $filename = 'NELFUND-receipts-' . $session . '-part-' . $batch['part'] . '-' . now()->format('Ymd-His') . '.zip';
            clearstatcache(true, $path);
            return response()->download($path, $filename, [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            if (is_file($path)) unlink($path);
            throw $exception;
        }
    }

    public function activity(Request $request)
    {
        $staff = $this->officer();
        $currentSession = $this->currentSession();
        $data = $this->activityData($request);
        $actions = DB::table('nelfund_activity_events')->whereIn('action', self::ACTIVITY_ACTIONS)->select('action')->distinct()->orderBy('action')->pluck('action');
        $sessions = DB::table('session')->select('title')->orderByDesc('title')->pluck('title');
        return view('main', $data + [
            'page' => 'nelfund officer activity', 'title' => 'NELFUND ACTIVITY HISTORY',
            'nelfundOfficer' => $staff, 'nelfundActivityActions' => $actions,
            'nelfundSessions' => $sessions, 'nelfundCurrentSession' => $currentSession,
        ]);
    }

    public function activityRecords(Request $request)
    {
        $this->officer();
        $data = $this->activityData($request);
        $rows = $data['nelfundActivityRows'];
        return response()->json(['html'=>view('Admin.nelfund-activity-results',$data)->render(), 'total'=>$rows->total(), 'url'=>$rows->url($rows->currentPage()), 'session'=>(string) $request->input('session','all')])->header('Cache-Control','private, no-store');
    }

    private function activityData(Request $request): array
    {
        $request->validate(['session'=>'nullable|string|max:15','search'=>'nullable|string|max:150','action'=>'nullable|string|max:80','date_from'=>'nullable|date_format:Y-m-d','date_to'=>'nullable|date_format:Y-m-d','page'=>'nullable|integer|min:1']);
        $query = DB::table('nelfund_activity_events as e')
            ->leftJoin('invoices as i', 'i.id', '=', 'e.invoice_id')
            ->leftJoin('users as actor', 'actor.id', '=', 'e.actor_id')
            ->leftJoin('staff as actor_staff', 'actor_staff.user_id', '=', 'e.actor_id')
            ->select('e.*', 'i.description as service_description', DB::raw('COALESCE(NULLIF(actor_staff.name, ""), NULLIF(actor.name, ""), e.actor_username) as actor_display_name'))
            ->whereIn('e.action', self::ACTIVITY_ACTIONS)
            ->where(fn ($q) => $q->whereNull('e.details')->orWhere('e.details', 'not like', '%"category":"refunds"%'))
            ->when($request->filled('session') && strtolower((string) $request->session) !== 'all', fn ($q) => $q->where('e.session', $request->session));

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('e.student_number', 'like', $like)
                    ->orWhere('e.rrr', 'like', $like)
                    ->orWhere('e.actor_username', 'like', $like);
            });
        }
        if ($request->filled('action') && $request->action !== 'all') $query->where('e.action', $request->action);
        if ($request->filled('date_from')) $query->whereDate('e.created_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('e.created_at', '<=', $request->date_to);

        $activities = $query->orderByDesc('e.created_at')->orderByDesc('e.id')->paginate(50)->withPath(route('nelfund-officer.activity'))->withQueryString();
        return ['nelfundActivityRows'=>$activities];
    }

    public function export(Request $request): StreamedResponse
    {
        $this->officer();
        abort_unless(PortalPermission::allows('/nelfund-officer', 'export'), 403);
        $request->mergeIfMissing(['session' => $this->currentSession() ?: 'all']);
        $query = $this->recordQuery($request);
        $recordCount = (clone $query)->count();
        $records = $this->detailQuery($query)->orderByDesc('i.updated_at')->orderByDesc('i.id');
        $filename = 'nelfund-payments-' . now()->format('Ymd-His') . '.csv';
        NelfundActivity::record('ledger_exported', null, ['session' => $request->input('session', 'all'), 'record_count' => $recordCount]);

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Session', 'Student ID', 'Student name', 'Faculty', 'Department', 'Programme', 'Level', 'Service', 'Reference', 'Amount', 'Status', 'Payment method', 'Last updated']);
            foreach ($records->cursor() as $row) {
                fputcsv($out, [$row->session, $row->student_number ?: $row->student_user_id, $row->student_name ?: $row->name,
                    $row->faculty_title ?: $row->faculty, $row->department_title ?: $row->department,
                    $row->program_title ?: $row->program, $row->level, $row->description, $row->rrr,
                    (float) $row->base_amount > 0 ? $row->base_amount : $row->amount, $row->status, $row->payment_method, $row->updated_at]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
