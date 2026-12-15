<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
        $type = $request->input('type', 'all');
        $payload = ['students' => null, 'staff' => null];
        if ($type !== 'staff') {
            $studentRequest = Request::create('/student-id-card/data', 'GET', array_merge($request->query(), [
                'status' => $request->input('status', 'all'),
                'per_page' => (int) $request->input('per_page', 25),
            ]));
            $studentResponse = app(StudentIdCardController::class)->data($studentRequest);
            if ($studentResponse->getStatusCode() >= 400) {
                return response($studentResponse->getContent(), $studentResponse->getStatusCode())
                    ->header('Content-Type', 'application/json');
            }
            $payload['students'] = json_decode($studentResponse->getContent(), true);
        }
        if ($type !== 'students') {
            $staffRequest = Request::create('/student-id-card/staff/data', 'GET', array_merge($request->query(), [
                'status' => $request->input('status', 'all'),
                'per_page' => min(100, max(25, (int) $request->input('per_page', 25))),
            ]));
            $staffResponse = app(StaffIdCardCentreController::class)->data($staffRequest);
            if ($staffResponse->getStatusCode() >= 400) {
                return response($staffResponse->getContent(), $staffResponse->getStatusCode())
                    ->header('Content-Type', 'application/json');
            }
            $payload['staff'] = json_decode($staffResponse->getContent(), true);
        }
        return response()->json($payload);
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

            return redirect()->back()->with('success', $removed . ' MIS Support responsibility(ies) removed.');
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->with('error', 'The bulk MIS Support removal could not be completed. No changes were made.');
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
                's.id', 's.username', 's.name', 's.staff_category', 's.appointment',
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
