<?php

namespace App\Http\Controllers;

use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Response;

/**
 * Executive ID-card report.  This controller deliberately reads the same
 * generation and inventory ledgers used by the card centre; it never creates
 * or changes a card record while producing a report.
 */
class IdCardSummaryController extends Controller
{
    private function authorizeReport(string $action = 'summary'): void
    {
        $isAdmin = strtoupper((string) session('accType')) === 'ADMIN';
        $isVc = PortalPermission::hasAnyRole(['VC', 'Vice-Chancellor', 'Vice Chancellor']);
        abort_unless(session()->has('log') && ($isAdmin || $isVc || PortalPermission::allows('/student id card', $action)), 403,
            'You do not have permission to view the ID-card summary.');
    }

    public function index(Request $request)
    {
        $this->authorizeReport('summary');
        $sessions = DB::table('session')->select('title')->orderByDesc('title')->get();
        $faculties = DB::table('faculty')->where('status', '1')->select('code', 'title')->orderBy('title')->get();
        $departments = DB::table('department')->select('code', 'title', 'faculty')->orderBy('title')->get();
        $programs = DB::table('program')->select('code', 'title', 'faculty', 'department')->orderBy('title')->get();
        return view('main', [
            'page' => 'student id card summary',
            'title' => 'ID-CARD SUMMARY',
            'idCardSummarySessions' => $sessions,
            'idCardSummaryFaculties' => $faculties,
            'idCardSummaryDepartments' => $departments,
            'idCardSummaryPrograms' => $programs,
            'idCardSummaryCurrentSession' => DB::table('session')->where('status', '1')->value('title'),
        ]);
    }

    public function data(Request $request)
    {
        $this->authorizeReport('summary');
        try {
            $filters = $this->filters($request);
            return response()->json($this->report($filters));
        } catch (\Throwable $exception) {
            Log::error('ID-card executive summary failed', ['error' => $exception->getMessage()]);
            return response()->json(['message' => 'The ID-card summary could not be loaded. Please try again.'], 500);
        }
    }

    public function export(Request $request)
    {
        $this->authorizeReport('export');
        try {
            $filters = $this->filters($request);
            $report = $this->report($filters);
            $filename = 'id-card-summary-' . now()->format('Ymd-His') . '.csv';

            return Response::streamDownload(function () use ($report, $filters): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['UNIVERSITY OF MAIDUGURI - ID-CARD MANAGEMENT SUMMARY']);
                fputcsv($out, ['Generated', now()->format('d M Y H:i')]);
                fputcsv($out, ['Filters', $this->filterLabel($filters)]);
                fputcsv($out, []);
                fputcsv($out, ['SUMMARY']);
                foreach ($report['summary'] as $key => $value) {
                    fputcsv($out, [$this->label($key), $value]);
                }
                fputcsv($out, []);
                fputcsv($out, ['PRODUCTION AND COLLECTION']);
                fputcsv($out, ['Period', 'Card type', 'Produced', 'Collected', 'Awaiting collection']);
                foreach ($report['production_by_period'] as $row) {
                    fputcsv($out, [$row['period'], $row['card_type'], $row['produced'], $row['collected'], $row['awaiting_collection']]);
                }
                fputcsv($out, []);
                fputcsv($out, ['INVENTORY RECEIVED']);
                fputcsv($out, ['Item', 'Category', 'Quantity received', 'Expected production', 'Received on', 'Status']);
                foreach ($report['items'] as $row) {
                    fputcsv($out, [$row['item_name'], $row['category'], $row['quantity'], $row['expected_production'], $row['received_on'], $row['status']]);
                }
                fputcsv($out, []);
                fputcsv($out, ['DAMAGED CARDS']);
                fputcsv($out, ['Category', 'Quantity', 'Date from', 'Date to', 'Description', 'Status']);
                foreach ($report['damage'] as $row) {
                    fputcsv($out, [$row['category'], $row['quantity'], $row['date_from'], $row['date_to'], $row['description'], $row['status']]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        } catch (\Throwable $exception) {
            Log::error('ID-card executive summary export failed', ['error' => $exception->getMessage()]);
            return response('The ID-card summary could not be exported. Please try again.', 500);
        }
    }

    private function filters(Request $request): array
    {
        $cardType = strtolower((string) $request->input('card_type', 'all'));
        $status = strtolower((string) $request->input('status', 'all'));
        return [
            'card_type' => in_array($cardType, ['all', 'student', 'staff'], true) ? $cardType : 'all',
            'status' => in_array($status, ['all', 'produced', 'collected', 'awaiting'], true) ? $status : 'all',
            'session' => trim((string) $request->input('session', 'all')) ?: 'all',
            'faculty' => trim((string) $request->input('faculty', 'all')) ?: 'all',
            'department' => trim((string) $request->input('department', 'all')) ?: 'all',
            'program' => trim((string) $request->input('program', 'all')) ?: 'all',
            'level' => trim((string) $request->input('level', 'all')) ?: 'all',
            'search' => trim((string) $request->input('search', '')),
            'date_from' => $request->filled('date_from') ? (string) $request->input('date_from') : null,
            'date_to' => $request->filled('date_to') ? (string) $request->input('date_to') : null,
        ];
    }

    private function report(array $filters): array
    {
        $student = $filters['card_type'] === 'staff' ? $this->emptyQuery('g') : $this->studentQuery($filters);
        $staff = $filters['card_type'] === 'student' ? $this->emptyQuery('g') : $this->staffQuery($filters);
        $studentCounts = $this->counts(clone $student);
        $staffCounts = $this->counts(clone $staff);
        // Keep this queue figure independent from the production-status
        // filter. It answers the operational question: how many eligible
        // people still need a card generated?
        $studentQueue = $this->studentQueueCounts($filters);
        $staffQueue = $this->staffQueueCounts($filters);

        $items = Schema::hasTable('student_id_card_inventory_items')
            ? $this->items($filters) : [];
        $damage = Schema::hasTable('student_id_card_damage_records')
            ? $this->damage($filters) : [];
        $received = collect($items)->where('status', 'active')->sum('quantity');
        $planned = collect($items)->where('status', 'active')->sum('expected_production');
        $damaged = collect($damage)->where('status', 'active')->sum('quantity');
        $produced = $studentCounts['produced'] + $staffCounts['produced'];
        $collected = $studentCounts['collected'] + $staffCounts['collected'];

        $periods = $this->periodBreakdown($filters);
        return [
            'summary' => [
                'produced' => $produced,
                'student_produced' => $studentCounts['produced'],
                'staff_produced' => $staffCounts['produced'],
                'collected' => $collected,
                'student_collected' => $studentCounts['collected'],
                'staff_collected' => $staffCounts['collected'],
                'awaiting_collection' => max(0, $produced - $collected),
                'awaiting_production' => $studentQueue['awaiting'] + $staffQueue['awaiting'],
                'student_awaiting_production' => $studentQueue['awaiting'],
                'staff_awaiting_production' => $staffQueue['awaiting'],
                'items_received' => (int) $received,
                'planned_production' => (int) $planned,
                'damaged' => (int) $damaged,
                'available_stock' => max(0, (int) $planned - $produced - (int) $damaged),
                'inventory_batches' => count($items),
                'damage_records' => count($damage),
            ],
            'production_by_period' => $periods,
            'items' => array_values($items),
            'damage' => array_values($damage),
            'filters' => $filters,
        ];
    }

    private function counts($query): array
    {
        $row = $query->selectRaw('COUNT(*) as produced, SUM(CASE WHEN collected_at IS NOT NULL THEN 1 ELSE 0 END) as collected')->first();
        return ['produced' => (int) ($row->produced ?? 0), 'collected' => (int) ($row->collected ?? 0)];
    }

    private function studentQueueCounts(array $filters): array
    {
        $empty = ['total' => 0, 'generated' => 0, 'collected' => 0, 'awaiting' => 0, 'awaiting_collection' => 0];
        if ($filters['card_type'] === 'staff' || !Schema::hasTable('student_id_card_generations')) return $empty;

        // StudentIdCardController owns the payment-backed eligibility rules.
        // Reusing its aggregate prevents this executive page from disagreeing
        // with the operational card queue when coverage rules change.
        $controller = new StudentIdCardController(request());
        $queueRequest = Request::create('/student-id-card/data', 'GET', [
            'session' => $filters['session'],
            'faculty' => $filters['faculty'],
            'department' => $filters['department'],
            'program' => $filters['program'],
            'level' => $filters['level'],
            'search' => $filters['search'],
            'status' => 'all',
        ]);
        return $controller->summaryCounts($queueRequest);
    }

    private function staffQueueCounts(array $filters): array
    {
        $empty = ['total' => 0, 'generated' => 0, 'collected' => 0, 'awaiting' => 0, 'awaiting_collection' => 0];
        if ($filters['card_type'] === 'student' || !Schema::hasTable('staff_id_card_generations')) return $empty;

        $paidStaffUserIds = $this->paidStaffUserIds();
        if (!$paidStaffUserIds) return $empty;
        $query = DB::table('staff as s')
            ->leftJoin('staff_id_card_generations as g', 'g.staff_id', '=', 's.id')
            ->whereIntegerInRaw('s.user_id', $paidStaffUserIds);
        if ($filters['search'] !== '') {
            $like = '%' . addcslashes($filters['search'], '%_') . '%';
            $query->where(function ($inner) use ($like) {
                $inner->where('s.name', 'like', $like)->orWhere('s.username', 'like', $like);
            });
        }
        $row = $query->selectRaw('COUNT(DISTINCT s.id) as total, COUNT(DISTINCT CASE WHEN g.id IS NOT NULL THEN s.id END) as generated_count, COUNT(DISTINCT CASE WHEN g.collected_at IS NOT NULL THEN s.id END) as collected_count')->first();
        $total = (int) ($row->total ?? 0);
        $generated = (int) ($row->generated_count ?? 0);
        $collected = (int) ($row->collected_count ?? 0);
        return [
            'total' => $total,
            'generated' => $generated,
            'collected' => $collected,
            'awaiting' => max(0, $total - $generated),
            'awaiting_collection' => max(0, $generated - $collected),
        ];
    }

    private function studentQuery(array $f)
    {
        if (!Schema::hasTable('student_id_card_generations')) return $this->emptyQuery('g');
        $q = DB::table('student_id_card_generations as g')
            ->join('students as s', 's.id', '=', 'g.student_id')
            ->whereNotNull('g.generated_at')
            ->when($f['session'] !== 'all', fn ($q) => $q->where('g.session', $f['session']))
            ->when($f['faculty'] !== 'all', fn ($q) => $q->where('s.faculty', $f['faculty']))
            ->when($f['department'] !== 'all', fn ($q) => $q->where('s.department', $f['department']))
            ->when($f['program'] !== 'all', fn ($q) => $q->where('s.program', $f['program']))
            ->when($f['level'] !== 'all', fn ($q) => $q->where('s.level', $f['level']))
            ->when($f['search'] !== '', function ($q) use ($f) {
                $like = '%' . addcslashes($f['search'], '%_') . '%';
                $q->where(fn ($inner) => $inner->where('s.fullname', 'like', $like)->orWhere('s.username', 'like', $like)->orWhere('s.id_no', 'like', $like));
            })
            ->when($f['date_from'], fn ($q, $date) => $q->whereDate('g.generated_at', '>=', $date))
            ->when($f['date_to'], fn ($q, $date) => $q->whereDate('g.generated_at', '<=', $date));
        return $this->statusQuery($q, $f['status']);
    }

    private function staffQuery(array $f)
    {
        if (!Schema::hasTable('staff_id_card_generations')) return $this->emptyQuery('g');
        $paidStaffUserIds = $this->paidStaffUserIds();
        if (!$paidStaffUserIds) return $this->emptyQuery('g');
        $q = DB::table('staff_id_card_generations as g')
            ->join('staff as s', 's.id', '=', 'g.staff_id')
            ->whereNotNull('g.generated_at')
            ->whereIntegerInRaw('s.user_id', $paidStaffUserIds)
            ->when($f['search'] !== '', function ($q) use ($f) {
                $like = '%' . addcslashes($f['search'], '%_') . '%';
                $q->where(fn ($inner) => $inner->where('s.name', 'like', $like)->orWhere('s.username', 'like', $like));
            })
            ->when($f['date_from'], fn ($q, $date) => $q->whereDate('g.generated_at', '>=', $date))
            ->when($f['date_to'], fn ($q, $date) => $q->whereDate('g.generated_at', '<=', $date));
        return $this->statusQuery($q, $f['status']);
    }

    private function statusQuery($query, string $status)
    {
        return match ($status) {
            'collected' => $query->whereNotNull('g.collected_at'),
            'awaiting' => $query->whereNull('g.collected_at'),
            default => $query,
        };
    }

    private function periodBreakdown(array $f): array
    {
        $rows = [];
        if ($f['card_type'] !== 'staff' && Schema::hasTable('student_id_card_generations')) {
            $q = DB::table('student_id_card_generations as g')->join('students as s', 's.id', '=', 'g.student_id')->whereNotNull('g.generated_at');
            $this->applyStudentFilters($q, $f);
            $grouped = $q->select('g.session')->selectRaw('COUNT(*) as produced, SUM(CASE WHEN g.collected_at IS NOT NULL THEN 1 ELSE 0 END) as collected')->groupBy('g.session')->orderByDesc('g.session')->get();
            foreach ($grouped as $row) {
                $rows[] = ['period' => (string) $row->session, 'card_type' => 'Students', 'produced' => (int) $row->produced, 'collected' => (int) $row->collected, 'awaiting_collection' => max(0, (int) $row->produced - (int) $row->collected)];
            }
        }
        if ($f['card_type'] !== 'student' && Schema::hasTable('staff_id_card_generations')) {
            $paidStaffUserIds = $this->paidStaffUserIds();
            if (!$paidStaffUserIds) return $rows;
            $q = DB::table('staff_id_card_generations as g')
                ->join('staff as s', 's.id', '=', 'g.staff_id')
                ->whereNotNull('g.generated_at')
                ->whereIntegerInRaw('s.user_id', $paidStaffUserIds);
            $this->applyStaffFilters($q, $f);
            $row = $q->selectRaw('COUNT(*) as produced, SUM(CASE WHEN g.collected_at IS NOT NULL THEN 1 ELSE 0 END) as collected')->first();
            if ((int) ($row->produced ?? 0) > 0) $rows[] = ['period' => 'All staff records', 'card_type' => 'Staff', 'produced' => (int) $row->produced, 'collected' => (int) $row->collected, 'awaiting_collection' => max(0, (int) $row->produced - (int) $row->collected)];
        }
        return $rows;
    }

    private function paidStaffUserIds(): array
    {
        return DB::table('invoices')
            ->where('description', 'ID CARDS')
            ->where('status', 'Paid')
            ->whereNotNull('username')
            ->distinct()
            ->pluck('username')
            ->map(fn ($value) => is_numeric($value) ? (int) $value : null)
            ->filter(fn ($value) => $value !== null && $value > 0)
            ->unique()->values()->all();
    }

    private function applyStudentFilters($q, array $f): void
    {
        $q->when($f['session'] !== 'all', fn ($q) => $q->where('g.session', $f['session']))
            ->when($f['faculty'] !== 'all', fn ($q) => $q->where('s.faculty', $f['faculty']))
            ->when($f['department'] !== 'all', fn ($q) => $q->where('s.department', $f['department']))
            ->when($f['program'] !== 'all', fn ($q) => $q->where('s.program', $f['program']))
            ->when($f['level'] !== 'all', fn ($q) => $q->where('s.level', $f['level']))
            ->when($f['search'] !== '', function ($q) use ($f) { $like = '%' . addcslashes($f['search'], '%_') . '%'; $q->where(fn ($i) => $i->where('s.fullname', 'like', $like)->orWhere('s.username', 'like', $like)->orWhere('s.id_no', 'like', $like)); })
            ->when($f['date_from'], fn ($q, $date) => $q->whereDate('g.generated_at', '>=', $date))
            ->when($f['date_to'], fn ($q, $date) => $q->whereDate('g.generated_at', '<=', $date));
        if ($f['status'] === 'collected') $q->whereNotNull('g.collected_at');
        if ($f['status'] === 'awaiting') $q->whereNull('g.collected_at');
    }

    private function applyStaffFilters($q, array $f): void
    {
        $q->when($f['search'] !== '', function ($q) use ($f) { $like = '%' . addcslashes($f['search'], '%_') . '%'; $q->where(fn ($i) => $i->where('s.name', 'like', $like)->orWhere('s.username', 'like', $like)); })
            ->when($f['date_from'], fn ($q, $date) => $q->whereDate('g.generated_at', '>=', $date))
            ->when($f['date_to'], fn ($q, $date) => $q->whereDate('g.generated_at', '<=', $date));
        if ($f['status'] === 'collected') $q->whereNotNull('g.collected_at');
        if ($f['status'] === 'awaiting') $q->whereNull('g.collected_at');
    }

    private function items(array $f): array
    {
        return DB::table('student_id_card_inventory_items')
            ->where('status', 'active')
            ->when($f['card_type'] !== 'all', fn ($q) => $q->whereIn('category', [$f['card_type'], 'both']))
            ->when($f['date_from'], fn ($q, $d) => $q->whereDate('received_on', '>=', $d))
            ->when($f['date_to'], fn ($q, $d) => $q->whereDate('received_on', '<=', $d))
            ->orderByDesc('received_on')->orderByDesc('id')->get()->map(fn ($r) => (array) $r)->all();
    }

    private function damage(array $f): array
    {
        return DB::table('student_id_card_damage_records')
            ->where('status', 'active')
            ->when($f['card_type'] !== 'all', fn ($q) => $q->whereIn('category', [$f['card_type'], 'both']))
            ->when($f['date_from'], fn ($q, $d) => $q->whereDate('date_to', '>=', $d))
            ->when($f['date_to'], fn ($q, $d) => $q->whereDate('date_from', '<=', $d))
            ->orderByDesc('date_to')->orderByDesc('id')->get()->map(fn ($r) => (array) $r)->all();
    }

    private function emptyQuery(string $alias)
    {
        return DB::table(DB::raw('(SELECT NULL AS id, NULL AS generated_at, NULL AS collected_at WHERE 1 = 0) as ' . $alias));
    }

    private function label(string $key): string
    {
        return ucwords(str_replace('_', ' ', $key));
    }

    private function filterLabel(array $f): string
    {
        return collect($f)->map(fn ($value, $key) => $this->label($key) . ': ' . (($value === '' || $value === null) ? 'Any' : $value))->implode(' | ');
    }
}
