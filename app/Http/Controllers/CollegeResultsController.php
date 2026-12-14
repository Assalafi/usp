<?php

namespace App\Http\Controllers;

use App\Http\Controllers\SystemSettingsController;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Read-only college-wide result monitoring.
 *
 * The approval workspace is deliberately scoped to a reviewer's queue. This
 * report has a different job: give authorised academic offices one concise
 * view of every course batch, without exposing student-level rows or adding
 * another approval path.
 */
class CollegeResultsController extends Controller
{
    public const STAGES = [
        'yet_to_upload' => 'Yet to Upload',
        'system' => 'Lecturer Level',
        'lecturer' => 'Department Level',
        'hod' => 'Faculty Level',
        'dean' => 'Course System Level',
        'cs' => 'VC Level',
        'vc' => 'Approved',
    ];

    public function index(Request $request)
    {
        if (!session()->has('log')) return redirect('/');

        $filters = $this->filters($request);
        $data = [
            'page' => 'college results',
            'title' => 'College Results',
            'filters' => $filters,
            'stageLabels' => self::STAGES,
            'faculties' => $this->faculties(),
            'departments' => $this->departments(),
            'academicSessions' => $this->sessions(),
        ];

        return view('main', $data);
    }

    public function data(Request $request)
    {
        abort_unless(session()->has('log'), 401);

        $filters = $this->filters($request);
        $result = $this->buildResult($filters);

        return response()->json([
            'status' => 'ok',
            'filters' => $filters,
            'stages' => self::STAGES,
            'summary' => $result['summary'],
            'rows' => $result['rows']->items(),
            'pagination' => [
                'current_page' => $result['rows']->currentPage(),
                'last_page' => $result['rows']->lastPage(),
                'per_page' => $result['rows']->perPage(),
                'total' => $result['rows']->total(),
                'from' => $result['rows']->firstItem(),
                'to' => $result['rows']->lastItem(),
            ],
        ]);
    }

    private function filters(Request $request): array
    {
        $defaultSession = (string) SystemSettingsController::getResultsSession();
        $values = $request->validate([
            'session' => ['nullable', 'string', 'max:30'],
            'semester' => ['nullable', 'string', 'max:25'],
            'faculty' => ['nullable', 'string', 'max:50'],
            'department' => ['nullable', 'string', 'max:80'],
            'lecturer' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:all,yet_to_upload,system,lecturer,hod,dean,cs,vc'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return [
            'session' => trim((string) ($values['session'] ?? $defaultSession)) ?: $defaultSession,
            'semester' => strtoupper(trim((string) ($values['semester'] ?? ''))),
            'faculty' => trim((string) ($values['faculty'] ?? '')),
            'department' => trim((string) ($values['department'] ?? '')),
            'lecturer' => trim((string) ($values['lecturer'] ?? '')),
            'search' => trim((string) ($values['search'] ?? '')),
            'status' => trim((string) ($values['status'] ?? 'all')) ?: 'all',
            'page' => max(1, (int) ($values['page'] ?? 1)),
        ];
    }

    private function buildResult(array $filters): array
    {
        $base = DB::table('results as r')
            ->select([
                'r.code', 'r.session', 'r.semester', 'r.lecturer', 'r.approve',
                'r.program', 'r.department', DB::raw('MAX(r.updated_at) AS updated_at'),
            ])
            ->when($filters['session'] !== 'all', fn ($q) => $q->where('r.session', $filters['session']))
            ->when($filters['semester'] !== '', fn ($q) => $q->where('r.semester', $filters['semester']))
            ->groupBy('r.code', 'r.session', 'r.semester', 'r.lecturer', 'r.approve', 'r.program', 'r.department');

        $courseCodes = $this->courseCodesForFilters($filters);
        if ($courseCodes !== null) {
            $base->whereIn('r.code', $courseCodes ?: ['__none__']);
        }
        if ($filters['lecturer'] !== '') {
            $base->whereRaw('UPPER(TRIM(r.lecturer)) = ?', [strtoupper($filters['lecturer'])]);
        }
        if ($filters['search'] !== '') {
            $term = '%' . $filters['search'] . '%';
            $base->where(function ($q) use ($term) {
                $q->where('r.code', 'like', $term)
                    ->orWhereExists(function ($course) use ($term) {
                        $course->selectRaw('1')->from('course as search_course')
                            ->whereColumn('search_course.code', 'r.code')
                            ->where('search_course.title', 'like', $term);
                    });
            });
        }

        // Fetch each filtered batch set once, then calculate cards and pages in
        // memory. The old approval report had already adopted this pattern;
        // using it here avoids repeating a million-row GROUP BY for the
        // summary, paginator count, and table on every request.
        $scopeKey = sha1(json_encode(collect($filters)->except(['status', 'page'])->all()));
        $batches = Cache::remember('college_results_batches:' . $scopeKey, now()->addSeconds(15), function () use ($base) {
            $listing = DB::query()->fromSub($base, 'b')
                ->leftJoin('course as c', 'c.code', '=', 'b.code')
                ->select([
                    'b.code', 'b.session', 'b.semester', 'b.lecturer', 'b.approve', 'b.program',
                    DB::raw('COALESCE(NULLIF(c.title, ""), b.code) AS title'),
                    DB::raw('COALESCE(NULLIF(c.department, ""), b.department) AS department_code'),
                    'c.faculty as faculty_code', 'b.updated_at',
                ])
                ->orderByRaw('CASE WHEN b.approve = "system" THEN 0 WHEN b.approve = "lecturer" THEN 1 WHEN b.approve = "hod" THEN 2 WHEN b.approve = "dean" THEN 3 WHEN b.approve = "cs" THEN 4 WHEN b.approve = "vc" THEN 5 ELSE 6 END')
                ->orderByDesc('b.session')->orderBy('b.code')->orderBy('b.semester')->orderBy('b.lecturer');
            return $listing->get();
        });
        $missing = Cache::remember('college_results_missing:' . $scopeKey, now()->addSeconds(15), function () use ($filters, $courseCodes) {
            $missing = $this->missingCourses($filters, $courseCodes);
            return $missing['query']->get();
        });

        $summary = $batches->groupBy('approve')->map->count()->map(fn ($value) => (int) $value)->all();
        $summary['yet_to_upload'] = $missing->count();
        $summary['total'] = $missing->count() + $batches->count();
        $visible = $filters['status'] === 'yet_to_upload'
            ? $missing
            : ($filters['status'] === 'all' ? $batches : $batches->where('approve', $filters['status'])->values());
        $page = max(1, (int) $filters['page']);
        $rows = new LengthAwarePaginator(
            $visible->forPage($page, 25)->values(),
            $visible->count(),
            25,
            $page,
            ['path' => url('/college-results'), 'query' => collect($filters)->except('page')->all()]
        );

        $this->decorateRows($rows);

        return compact('summary', 'rows');
    }

    private function missingCourses(array $filters, ?array $courseCodes): array
    {
        $query = DB::table('course as c')
            ->leftJoinSub($this->allocationLookup($filters), 'a', 'a.course', '=', 'c.code')
            ->select([
                'c.code', 'c.title', 'c.department as department_code', 'c.faculty as faculty_code',
                DB::raw('NULL AS session'), DB::raw('c.semester AS semester'),
                DB::raw('COALESCE(a.lecturer, "—") AS lecturer'), DB::raw('"yet_to_upload" AS approve'),
                DB::raw('NULL AS updated_at'),
            ])
            ->where(function ($q) {
                $q->whereNull('c.status')->orWhere('c.status', '!=', 0);
            })
            ->when($courseCodes !== null, fn ($q) => $q->whereIn('c.code', $courseCodes ?: ['__none__']))
            ->when($filters['semester'] !== '', fn ($q) => $q->where('c.semester', $filters['semester']))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('c.code', 'like', $term)->orWhere('c.title', 'like', $term);
                });
            })
            ->when($filters['lecturer'] !== '', fn ($q) => $q->whereExists(function ($allocation) use ($filters) {
                $allocation->selectRaw('1')->from('course_allocation as ca')
                    ->whereColumn('ca.course', 'c.code')
                    ->whereRaw('UPPER(TRIM(ca.username)) = ?', [strtoupper($filters['lecturer'])]);
            }))
            ->whereNotExists(function ($result) use ($filters) {
                $result->selectRaw('1')->from('results as uploaded')
                    ->whereColumn('uploaded.code', 'c.code')
                    ->when($filters['session'] !== 'all', fn ($q) => $q->where('uploaded.session', $filters['session']))
                    ->when($filters['semester'] !== '', fn ($q) => $q->where('uploaded.semester', $filters['semester']));
            })
            ->groupBy('c.code', 'c.title', 'c.department', 'c.faculty', 'c.semester', 'a.lecturer');

        // The query is grouped by course/lecturer so one course can never
        // appear twice in the report. Count the grouped subquery, rather than
        // asking MySQL for COUNT() on a grouped statement (which returns only
        // the first group on some drivers).
        return ['query' => $query, 'count' => DB::query()->fromSub($query, 'missing_courses')->count()];
    }

    private function allocationLookup(array $filters)
    {
        return DB::table('course_allocation as ca')
            ->select('ca.course', DB::raw('MAX(NULLIF(ca.username, "")) AS lecturer'))
            ->whereRaw('UPPER(TRIM(ca.type)) = ?', ['MAIN'])
            ->when($filters['session'] !== 'all', fn ($q) => $q->where(function ($scope) use ($filters) {
                $scope->whereNull('ca.session')->orWhere('ca.session', '')->orWhere('ca.session', $filters['session']);
            }))
            ->groupBy('ca.course');
    }

    private function courseCodesForFilters(array $filters): ?array
    {
        $collegeFacultyKeys = DB::table('faculty')->where('college', 1)
            ->select('code', 'title')->get()->flatMap(fn ($faculty) => [$faculty->code, $faculty->title])
            ->filter()->unique()->values()->all();
        if (!$collegeFacultyKeys) return ['__none__'];

        $collegeFacultyCodes = DB::table('faculty')->where('college', 1)->pluck('code')->all();
        $selectedFacultyKeys = $filters['faculty'] !== ''
            ? DB::table('faculty')->where('college', 1)->where('code', $filters['faculty'])
                ->select('code', 'title')->first()
            : null;
        $selectedFacultyKeys = $selectedFacultyKeys
            ? [$selectedFacultyKeys->code, $selectedFacultyKeys->title]
            : $collegeFacultyKeys;
        $selectedFaculty = collect($selectedFacultyKeys)->filter(fn ($value) => in_array($value, $collegeFacultyCodes, true))->values()->all();
        $departmentCodes = DB::table('department')->whereIn('faculty', $selectedFacultyKeys)->pluck('code')->all();
        $selectedDepartmentCodes = $filters['department'] !== '' ? [$filters['department']] : $departmentCodes;
        $programCodes = DB::table('program')->where(function ($q) use ($selectedFaculty, $selectedDepartmentCodes) {
            $q->whereIn('faculty', $selectedFaculty)->orWhereIn('department', $selectedDepartmentCodes);
        })->pluck('code')->all();

        $courseCodes = DB::table('course')->where(function ($q) use ($selectedFaculty, $selectedDepartmentCodes, $programCodes) {
            $q->whereIn('faculty', $selectedFaculty)->orWhereIn('department', $selectedDepartmentCodes);
            if ($programCodes) $q->orWhereIn('program', $programCodes);
        })->pluck('code')->all();

        // Keep the scope catalogue-backed. Scanning the full results table to
        // discover legacy orphan codes makes a college report unnecessarily
        // expensive; an orphan with no academic catalogue placement cannot be
        // reliably attributed to a college anyway.
        return collect($courseCodes)->filter()->unique()->values()->all();
    }

    private function decorateRows($paginator): void
    {
        $items = collect($paginator->items());
        if ($items->isEmpty()) return;
        $departments = $this->departments()->keyBy('code');
        $faculties = $this->faculties()->keyBy('code');
        $staff = $this->staffNames();
        $items->each(function ($row) use ($departments, $faculties, $staff) {
            $row->status = self::STAGES[$row->approve] ?? 'Under review';
            $row->department = $departments->get($row->department_code)->title ?? ($row->department_code ?: '—');
            $row->faculty = $faculties->get($row->faculty_code)->title ?? ($row->faculty_code ?: '—');
            $row->lecturer_name = $staff[strtoupper(trim((string) $row->lecturer))] ?? $row->lecturer;
        });
        $paginator->setCollection($items);
    }

    private function faculties()
    {
        return Cache::remember('college_results_faculties', now()->addMinutes(10), fn () => DB::table('faculty')->where('college', 1)->select('code', 'title')->orderBy('title')->get());
    }

    private function departments()
    {
        return Cache::remember('college_results_departments', now()->addMinutes(10), function () {
            $facultyKeys = DB::table('faculty')->where('college', 1)->select('code', 'title')->get()
                ->flatMap(fn ($faculty) => [$faculty->code, $faculty->title])->filter()->unique()->values()->all();
            return DB::table('department')->when($facultyKeys, fn ($q) => $q->whereIn('faculty', $facultyKeys))
                ->select('code', 'title', 'faculty')->orderBy('title')->get();
        });
    }

    private function sessions()
    {
        return Cache::remember('college_results_sessions', now()->addMinutes(10), fn () => DB::table('session')->orderByDesc('title')->pluck('title'));
    }

    private function staffNames(): array
    {
        return Cache::remember('college_results_staff_names', now()->addMinutes(10), fn () => DB::table('staff')->whereNotNull('username')->pluck('name', 'username')->mapWithKeys(fn ($name, $username) => [strtoupper(trim($username)) => $name])->all());
    }
}
