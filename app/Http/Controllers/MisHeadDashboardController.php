<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\MisSupportAccess;
use App\Support\IdCardAudit;

class MisHeadDashboardController extends Controller
{
    private const UNIT_ID = 35;
    private const APPOINTMENT = 'MIS HEAD';
    private const SUPPORT_APPOINTMENT = 'MIS SUPPORT';

    public function index()
    {
        return view('main', array_merge(['page' => 'dashboards'], $this->dashboardData()));
    }

    /** Data shared by the standard dashboard entry point and the legacy URL. */
    public function dashboardData(): array
    {
        $staff = $this->currentMisHead();
        $unitName = DB::table('units')->where('id', self::UNIT_ID)->value('name') ?: 'Unit 35';

        return [
            'title' => 'MIS HEAD DASHBOARD',
            'misHead' => $staff,
            'misUnitName' => $unitName,
            'misSummary' => $this->cardSummary(),
            'misStaffCount' => $this->unitStaffQuery()->count(),
        ];
    }

    public function staff()
    {
        $this->currentMisHead();
        $unitName = DB::table('units')->where('id', self::UNIT_ID)->value('name') ?: 'Unit 35';
        $staff = $this->unitStaffQuery()->orderBy('s.name')->get();
        $staff->each(function ($member) {
            $member->mis_permissions = MisSupportAccess::isSupport($member) ? MisSupportAccess::forStaff((int) $member->id) : [];
        });
        $supportCount = $staff->filter(fn ($member) => strtoupper(trim((string) ($member->appointment ?? ''))) === self::SUPPORT_APPOINTMENT)->count();
        $availableCount = $staff->filter(function ($member) {
            return in_array(strtoupper(trim((string) ($member->appointment ?? ''))), ['', 'STAFF'], true);
        })->count();

        return view('main', [
            'page' => 'mis head staff',
            'title' => 'MIS UNIT STAFF',
            'misUnitName' => $unitName,
            'misStaff' => $staff,
            'misSupportCount' => $supportCount,
            'misAvailableCount' => $availableCount,
            'misPermissionDefinitions' => MisSupportAccess::definitions(),
        ]);
    }

    public function records()
    {
        $this->currentMisHead();
        $unitName = DB::table('units')->where('id', self::UNIT_ID)->value('name') ?: 'Unit 35';

        return view('main', [
            'page' => 'mis head records',
            'title' => 'MIS STUDENTS AND STAFF',
            'misUnitName' => $unitName,
            'misRecordFaculties' => DB::table('faculty')->where('status', '1')->select('code', 'title')->orderBy('title')->get(),
            'misRecordDepartments' => DB::table('department')->select('code', 'title')->orderBy('title')->get(),
            'misRecordPrograms' => DB::table('program')->select('code', 'title')->orderBy('title')->get(),
            'misRecordUnits' => DB::table('units')->where('status', '1')->select('id', 'name')->orderBy('name')->get(),
            'misRecordSessions' => DB::table('session')->select('title', 'status')->orderByDesc('title')->get(),
            'misRecordCurrentSession' => DB::table('session')->where('status', '1')->value('title'),
        ]);
    }

    public function recordsData(Request $request)
    {
        $this->currentMisHead();
        $type = $request->input('type', 'students') === 'staff' ? 'staff' : 'students';
        $perPage = min(100, max(10, (int) $request->input('per_page', 25)));
        $search = trim((string) $request->input('search', ''));
        $session = (string) $request->input('session', '');
        $faculty = (string) $request->input('faculty', '');
        $department = (string) $request->input('department', '');
        $program = (string) $request->input('program', '');
        $level = (string) $request->input('level', '');
        $unit = (int) $request->input('unit', 0);

        if ($type === 'students') {
            $query = DB::table('students as s')
                ->leftJoin('faculty as f', 'f.code', '=', 's.faculty')
                ->leftJoin('department as d', 'd.code', '=', 's.department')
                ->leftJoin('program as p', 'p.code', '=', 's.program')
                ->where('s.status', 1)
                ->select([
                    's.id', 's.id_no', 's.username', 's.fullname', 's.faculty', 's.department', 's.program',
                    's.level', 's.level_of_entry', 's.session_of_entry', 's.contact_phone', 's.contact_email',
                    's.home_phone', 's.home_email', 's.picture', 's.signiture', 's.kin_name', 's.kin_phone',
                    'f.title as faculty_title', 'd.title as department_title', 'p.title as program_title',
                ])
                ->when($search !== '', function ($q) use ($search) {
                    $term = '%' . $search . '%';
                    $q->where(function ($inner) use ($term) {
                        $inner->where('s.fullname', 'like', $term)
                            ->orWhere('s.username', 'like', $term)
                            ->orWhere('s.id_no', 'like', $term);
                    });
                })
                ->when($session !== '' && $session !== 'all', fn ($q) => $q->where('s.session_of_entry', $session))
                ->when($faculty !== '' && $faculty !== 'all', fn ($q) => $q->where('s.faculty', $faculty))
                ->when($department !== '' && $department !== 'all', fn ($q) => $q->where('s.department', $department))
                ->when($program !== '' && $program !== 'all', fn ($q) => $q->where('s.program', $program))
                ->when($level !== '' && $level !== 'all', fn ($q) => $q->where('s.level', $level))
                ->orderBy('s.fullname');
        } else {
            $query = DB::table('staff as s')
                ->leftJoin('faculty as f', 'f.code', '=', 's.faculty')
                ->leftJoin('department as d', 'd.code', '=', 's.department')
                ->leftJoin('program as p', 'p.code', '=', 's.program')
                ->leftJoin('units as u', 'u.id', '=', 's.unit_id')
                ->where('s.status', 1)
                ->select([
                    's.id', 's.username', 's.name', 's.phone', 's.email', 's.staff_category', 's.unit', 's.unit_id',
                    's.faculty', 's.department', 's.program', 's.current_rank', 's.appointment', 's.picture', 's.signiture',
                    'f.title as faculty_title', 'd.title as department_title', 'p.title as program_title', 'u.name as unit_title',
                ])
                ->when($search !== '', function ($q) use ($search) {
                    $term = '%' . $search . '%';
                    $q->where(function ($inner) use ($term) {
                        $inner->where('s.name', 'like', $term)->orWhere('s.username', 'like', $term);
                    });
                })
                ->when($faculty !== '' && $faculty !== 'all', fn ($q) => $q->where('s.faculty', $faculty))
                ->when($department !== '' && $department !== 'all', fn ($q) => $q->where('s.department', $department))
                ->when($program !== '' && $program !== 'all', fn ($q) => $q->where('s.program', $program))
                ->when($unit > 0, fn ($q) => $q->where('s.unit_id', $unit))
                ->orderBy('s.name');
        }

        $paginator = $query->paginate($perPage)->withQueryString();
        $rows = collect($paginator->items())->map(function ($row) use ($type) {
            if ($type === 'staff') {
                return [
                    'kind' => 'staff', 'record_id' => (int) $row->id, 'name' => (string) ($row->name ?: 'Staff member'),
                    'id_number' => (string) ($row->username ?: 'Not assigned'), 'faculty' => (string) ($row->faculty_title ?: ($row->faculty ?: 'Not recorded')),
                    'department' => (string) ($row->department_title ?: ($row->department ?: 'Not recorded')), 'program' => (string) ($row->program_title ?: ($row->program ?: 'Not recorded')),
                    'level' => (string) ($row->staff_category ?: 'Staff'), 'unit' => (string) ($row->unit_title ?: ($row->unit ?: 'Not recorded')),
                    'role' => (string) ($row->appointment ?: ($row->current_rank ?: 'Staff')), 'phone' => (string) ($row->phone ?: 'Not recorded'),
                    'email' => (string) ($row->email ?: 'Not recorded'), 'photo' => filled($row->picture), 'signature' => filled($row->signiture),
                ];
            }
            return [
                'kind' => 'student', 'record_id' => (int) $row->id, 'name' => (string) ($row->fullname ?: 'Student'),
                'id_number' => (string) ($row->id_no ?: ($row->username ?: 'Not assigned')), 'faculty' => (string) ($row->faculty_title ?: ($row->faculty ?: 'Not recorded')),
                'department' => (string) ($row->department_title ?: ($row->department ?: 'Not recorded')), 'program' => (string) ($row->program_title ?: ($row->program ?: 'Not recorded')),
                'level' => (string) ($row->level ?: 'Not recorded'), 'unit' => '—', 'role' => (string) ($row->session_of_entry ?: 'Session not recorded'),
                'phone' => (string) ($row->contact_phone ?: ($row->home_phone ?: 'Not recorded')), 'email' => (string) ($row->contact_email ?: ($row->home_email ?: 'Not recorded')),
                'photo' => filled($row->picture), 'signature' => filled($row->signiture), 'next_of_kin' => (string) ($row->kin_name ?: 'Not recorded'),
                'next_of_kin_phone' => (string) ($row->kin_phone ?: 'Not recorded'),
            ];
        })->values();

        return response()->json([
            'type' => $type, 'rows' => $rows, 'pagination' => [
                'page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(), 'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function assignSupport(Request $request)
    {
        $this->currentMisHead();
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
                $staff = DB::table('staff')
                    ->where('id', $validated['staff_id'])
                    ->where('unit_id', self::UNIT_ID)
                    ->where('status', '1')
                    ->lockForUpdate()
                    ->first(['id', 'name', 'appointment']);

                if (!$staff) {
                    return ['ok' => false, 'message' => 'That staff member is not an active member of the MIS unit.'];
                }

                $current = strtoupper(trim((string) ($staff->appointment ?? '')));
                if ($current === self::SUPPORT_APPOINTMENT) {
                    return ['ok' => true, 'message' => ($staff->name ?: 'This staff member') . ' is already MIS Support.'];
                }

                if (!in_array($current, ['', 'STAFF'], true)) {
                    return [
                        'ok' => false,
                        'message' => 'This staff member already has another responsibility (' . $staff->appointment . '). Remove it before assigning MIS Support.',
                    ];
                }

                DB::table('staff')->where('id', $staff->id)->update([
                    'appointment' => self::SUPPORT_APPOINTMENT,
                    'updated_at' => now(),
                ]);
                MisSupportAccess::save((int) $staff->id, ['view'], (int) (session('user_id') ?: 0) ?: null);
                IdCardAudit::record('mis_support_assigned', 'staff', (int) $staff->id, ['permissions' => ['view']]);

                return ['ok' => true, 'message' => ($staff->name ?: 'Staff member') . ' is now MIS Support.'];
            }, 3);

            return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->with('error', 'The MIS Support assignment could not be saved. No changes were made.');
        }
    }

    public function removeSupport(Request $request)
    {
        $this->currentMisHead();
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $updated = DB::transaction(function () use ($validated) {
                return DB::table('staff')
                    ->where('id', $validated['staff_id'])
                    ->where('unit_id', self::UNIT_ID)
                    ->where('status', '1')
                    ->whereRaw("UPPER(TRIM(COALESCE(appointment, ''))) = ?", [self::SUPPORT_APPOINTMENT])
                    ->lockForUpdate()
                    ->update([
                        'appointment' => 'STAFF',
                        'updated_at' => now(),
                    ]);
            }, 3);

            if ($updated) MisSupportAccess::clear((int) $validated['staff_id']);
            if ($updated) IdCardAudit::record('mis_support_removed', 'staff', (int) $validated['staff_id']);

            return redirect()->back()->with(
                $updated ? 'success' : 'error',
                $updated ? 'MIS Support responsibility removed.' : 'No current MIS Support responsibility was found for that staff member.'
            );
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->with('error', 'The MIS Support responsibility could not be removed. No changes were made.');
        }
    }

    public function bulkAssignSupport(Request $request)
    {
        $this->currentMisHead();
        $validated = $request->validate([
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', 'distinct', 'min:1'],
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
                $staff = DB::table('staff')
                    ->whereIn('id', $validated['staff_ids'])
                    ->where('unit_id', self::UNIT_ID)
                    ->where('status', '1')
                    ->lockForUpdate()
                    ->get(['id', 'name', 'appointment']);

                $assigned = 0;
                $already = 0;
                $skipped = 0;
                foreach ($staff as $member) {
                    $current = strtoupper(trim((string) ($member->appointment ?? '')));
                    if ($current === self::SUPPORT_APPOINTMENT) {
                        $already++;
                    } elseif (in_array($current, ['', 'STAFF'], true)) {
                        DB::table('staff')->where('id', $member->id)->update([
                            'appointment' => self::SUPPORT_APPOINTMENT,
                            'updated_at' => now(),
                        ]);
                        MisSupportAccess::save((int) $member->id, ['view'], (int) (session('user_id') ?: 0) ?: null);
                        IdCardAudit::record('mis_support_assigned', 'staff', (int) $member->id, ['permissions' => ['view'], 'bulk' => true]);
                        $assigned++;
                    } else {
                        $skipped++;
                    }
                }

                return compact('assigned', 'already', 'skipped');
            }, 3);

            $message = $result['assigned'] . ' staff member(s) assigned to MIS Support.';
            if ($result['already']) $message .= ' ' . $result['already'] . ' already had MIS Support.';
            if ($result['skipped']) $message .= ' ' . $result['skipped'] . ' skipped because they have another responsibility.';
            return redirect()->back()->with('success', $message);
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->with('error', 'The bulk MIS Support assignment could not be saved. No changes were made.');
        }
    }

    public function bulkRemoveSupport(Request $request)
    {
        $this->currentMisHead();
        $validated = $request->validate([
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', 'distinct', 'min:1'],
        ]);

        try {
            $removed = DB::transaction(function () use ($validated) {
                return DB::table('staff')
                    ->whereIn('id', $validated['staff_ids'])
                    ->where('unit_id', self::UNIT_ID)
                    ->where('status', '1')
                    ->whereRaw("UPPER(TRIM(COALESCE(appointment, ''))) = ?", [self::SUPPORT_APPOINTMENT])
                    ->lockForUpdate()
                    ->update([
                        'appointment' => 'STAFF',
                        'updated_at' => now(),
                    ]);
            }, 3);

            foreach ($validated['staff_ids'] as $staffId) {
                MisSupportAccess::clear((int) $staffId);
                IdCardAudit::record('mis_support_removed', 'staff', (int) $staffId, ['bulk' => true]);
            }

            return redirect()->back()->with('success', $removed . ' MIS Support responsibility(ies) removed.');
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->with('error', 'The bulk MIS Support removal could not be completed. No changes were made.');
        }
    }

    public function saveSupportAccess(Request $request)
    {
        $head = $this->currentMisHead();
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'min:1'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);
        try {
            $result = DB::transaction(function () use ($validated, $head) {
                $staff = DB::table('staff')->where('id', $validated['staff_id'])->where('unit_id', self::UNIT_ID)->where('status', '1')->lockForUpdate()->first(['id', 'name', 'appointment']);
                if (!$staff) return ['ok' => false, 'message' => 'That staff member is not an active member of the MIS unit.'];
                $current = strtoupper(trim((string) ($staff->appointment ?? '')));
                if (!in_array($current, ['', 'STAFF', self::SUPPORT_APPOINTMENT], true)) return ['ok' => false, 'message' => 'This staff member already has another responsibility.'];
                DB::table('staff')->where('id', $staff->id)->update(['appointment' => self::SUPPORT_APPOINTMENT, 'updated_at' => now()]);
                MisSupportAccess::save((int) $staff->id, $validated['permissions'] ?? [], (int) ($head->id ?? 0) ?: null);
                IdCardAudit::record('mis_support_permissions_updated', 'staff', (int) $staff->id, ['permissions' => MisSupportAccess::normalize($validated['permissions'] ?? [])]);
                return ['ok' => true, 'message' => ($staff->name ?: 'Staff member') . ' access has been saved.'];
            }, 3);
            return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->with('error', 'The MIS Support access could not be saved. No changes were made.');
        }
    }

    private function currentMisHead(): object
    {
        abort_unless(session()->has('log') && strtolower(trim((string) session('accType'))) === 'staff', 403);

        $staff = DB::table('staff')->where('username', session('username'))->first();
        $appointment = strtoupper(trim((string) ($staff->appointment ?? session('appointment') ?? '')));
        abort_unless($staff && $appointment === self::APPOINTMENT && (int) ($staff->unit_id ?? 0) === self::UNIT_ID, 403,
            'This dashboard is available to the MIS Head assigned to the MIS unit.');

        return $staff;
    }

    private function unitStaffQuery()
    {
        return DB::table('staff as s')
            ->leftJoin('designations as d', 'd.id', '=', 's.designation_id')
            ->where('s.unit_id', self::UNIT_ID)
            ->where('s.status', '1')
            ->select([
                's.id', 's.username', 's.name', 's.staff_category', 's.appointment', 's.unit_id',
                's.department', 's.phone', 's.email', 's.picture',
                DB::raw("COALESCE(NULLIF(s.current_rank, ''), NULLIF(d.name, '')) as designation"),
            ]);
    }

    private function cardSummary(): array
    {
        $summary = [
            'produced' => 0, 'collected' => 0, 'awaiting_collection' => 0,
            'awaiting_production' => 0, 'inventory_received' => 0,
            'planned_production' => 0, 'damaged' => 0, 'available_stock' => 0,
            'inventory_batches' => 0,
        ];

        if (Schema::hasTable('student_id_card_generations')) {
            $row = DB::table('student_id_card_generations')
                ->selectRaw('COUNT(*) as produced, SUM(CASE WHEN collected_at IS NOT NULL THEN 1 ELSE 0 END) as collected')
                ->whereNotNull('generated_at')->first();
            $summary['produced'] += (int) ($row->produced ?? 0);
            $summary['collected'] += (int) ($row->collected ?? 0);
        }
        if (Schema::hasTable('staff_id_card_generations')) {
            $row = DB::table('staff_id_card_generations as g')
                ->join('staff as s', 's.id', '=', 'g.staff_id')
                ->selectRaw('COUNT(*) as produced, SUM(CASE WHEN g.collected_at IS NOT NULL THEN 1 ELSE 0 END) as collected')
                ->whereNotNull('g.generated_at')->first();
            $summary['produced'] += (int) ($row->produced ?? 0);
            $summary['collected'] += (int) ($row->collected ?? 0);
        }

        if (Schema::hasTable('student_id_card_inventory_items')) {
            $row = DB::table('student_id_card_inventory_items')->where('status', 'active')
                ->selectRaw('COUNT(*) as batches, COALESCE(SUM(quantity),0) as received, COALESCE(SUM(expected_production),0) as planned')->first();
            $summary['inventory_batches'] = (int) ($row->batches ?? 0);
            $summary['inventory_received'] = (int) ($row->received ?? 0);
            $summary['planned_production'] = (int) ($row->planned ?? 0);
        }
        if (Schema::hasTable('student_id_card_damage_records')) {
            $summary['damaged'] = (int) DB::table('student_id_card_damage_records')->where('status', 'active')->sum('quantity');
        }

        $summary['awaiting_collection'] = max(0, $summary['produced'] - $summary['collected']);
        $summary['available_stock'] = max(0, $summary['planned_production'] - $summary['produced'] - $summary['damaged']);

        try {
            $queue = app(StudentIdCardController::class)->summaryCounts(Request::create('/student-id-card/data', 'GET', [
                'session' => 'all', 'status' => 'all', 'page' => 1, 'per_page' => 1,
            ]));
            $summary['awaiting_production'] = (int) ($queue['awaiting'] ?? 0);
        } catch (\Throwable $exception) {
            $summary['awaiting_production'] = 0;
        }

        return $summary;
    }
}
