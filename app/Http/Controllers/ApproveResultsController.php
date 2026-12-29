<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Student;
use App\Models\Program;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ApproveResultsController extends Controller
{
    //
    public function __construct(Request $req)
    {
        // Module Data
        $contents = $req->segment(1);
        $contents = str_replace('create ', '', $contents);
        $contents = str_replace('upload ', '', $contents);
        $contents = str_replace('download ', '', $contents);
        $contents = str_replace('update ', '', $contents);
        $contents = str_replace('delete ', '', $contents);
        $this->page = $contents;
        $this->table = 'results';
        $this->title = strtoupper($this->page);
    }

    public function index(Request $req)
    {
        if (!session()->has('log')) return redirect('/');
        $workspace = new \App\Support\ResultApprovalWorkspace();
        $key = \App\Support\ResultApprovalWorkspace::stateKey();
        if ($req->boolean('reset')) {
            session()->forget($key);
            return redirect('/approve results');
        }
        // A plain return from a review restores the user's last list, including
        // its page. Explicit filters always take precedence.
        if (!$req->query() && session()->has($key)) {
            $saved = session($key);
            if (($saved['stage'] ?? '') === '') {
                $appointment = strtoupper(trim((string) session('appointment')));
                $saved['stage'] = \App\Support\ResultApprovalWorkspace::isFinalReviewer()
                    ? 'cs'
                    : (['HOD' => 'lecturer', 'DEAN' => 'hod', 'COURSE SYSTEM' => 'dean'][$appointment] ?? 'system');
                session([$key => $saved]);
            }
            return redirect(\App\Support\ResultApprovalWorkspace::returnUrl());
        }
        $filters = $workspace->filters($req);
        $data = $workspace->data($filters);
        if ($filters['page'] > $data['rows']->lastPage()) {
            $filters['page'] = $data['rows']->lastPage();
            session([$key => $filters]);
            session()->reflash();
            return redirect(\App\Support\ResultApprovalWorkspace::returnUrl());
        }
        $data['page'] = 'approve results';
        $data['title'] = 'Result approval';
        return view('main', $data);
    }


    public function create(Request $req)
    {
        if (!session()->has('log')) return redirect('/');
        $validated = $req->validate([
            'code' => ['required', 'string', 'max:50'],
            'session' => ['required', 'string', 'max:15'],
            'semester' => ['required', 'string', 'max:25'],
            'approve' => ['required', 'in:system,lecturer,hod,dean,cs'],
        ]);
        $validated = array_map('trim', $validated);
        DB::transaction(function () use ($validated) {
            $batch = DB::table('results')->where([
                'code' => $validated['code'], 'session' => $validated['session'],
                'semester' => $validated['semester'], 'approve' => $validated['approve'],
            ]);
            // Lecturer submission is a lecturer-owned batch. Do not merge
            // another lecturer's rows merely because they share the same
            // course code, session and semester (for example MCB/BTECH).
            if ($validated['approve'] === 'system'
                && strtoupper(trim((string) session('accType'))) === 'STAFF') {
                $batch->whereRaw('UPPER(TRIM(lecturer)) = ?', [strtoupper(trim((string) session('username')))]);
            }
            $rows = (clone $batch)->lockForUpdate()->get();
            abort_if($rows->isEmpty(), 409, 'This result has already moved to another approval stage. Refresh the course review.');
            abort_unless($this->canSubmitApprovalStage($validated), 403,
                'You do not have permission to submit this course at its current approval stage.');
            if ($validated['approve'] === 'system') {
                $missingComments = DB::table('student_course_registration as scr')
                    ->leftJoin('students as st', 'st.username', '=', 'scr.username')
                    ->where(['scr.code' => $validated['code'], 'scr.session' => $validated['session'], 'scr.semester' => $validated['semester']])
                    ->whereNotIn('scr.username', $rows->pluck('username'))
                    ->when($rows->pluck('department')->filter()->unique()->isNotEmpty(), function ($query) use ($rows) {
                        $departments = $rows->pluck('department')->filter()->map(fn ($value) => strtoupper(trim((string) $value)))->unique()->values();
                        $query->whereIn(DB::raw('UPPER(TRIM(st.department))'), $departments->all());
                    })
                    ->where(function ($query) {
                        $query->whereNull('scr.comment')->orWhereRaw("TRIM(scr.comment) = ''")->orWhere('scr.comment', 'No Comment');
                    })->exists();
                if ($missingComments) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'comment' => 'Please explain each missing result before submitting this course.',
                    ]);
                }
            }
            $stages = [
                'system' => ['lecturer', 'lecturer'], 'lecturer' => ['hod', 'hod'],
                'hod' => ['dean', 'dean'], 'dean' => ['cs', 'cs'], 'cs' => ['vc', 'vc'],
            ];
            [$next, $actor] = $stages[$validated['approve']];
            if ($next === 'vc') {
                foreach ($rows as $row) {
                    DB::table('student_course_registration')->where([
                        'code' => $validated['code'], 'session' => $validated['session'],
                        'semester' => $validated['semester'], 'username' => $row->username,
                    ])->update([
                        'total' => $row->total, 'grade' => $row->grade, 'status' => $row->remark,
                        'unit' => $row->unit, 'point' => $row->point, 'ugp' => $row->ugp,
                    ]);
                }
            }
            $batch->update(['approve' => $next, $actor => session('username'), 'updated_at' => now()]);
        }, 3);
        return redirect(\App\Support\ResultApprovalWorkspace::returnUrl(['session' => $validated['session']]))
            ->with('success', 'The course results have been submitted successfully.');
    }

    /**
     * Match the reviewer rules used by pending-results.blade.php and apply
     * them on the server for every approval submission.
     */
    public function canSubmitApprovalStage(array $validated, string $action = 'create'): bool
    {
        $isAdmin = strtoupper(trim((string) session('accType'))) === 'ADMIN';
        if (!$isAdmin && strtoupper(trim((string) session('accType'))) !== 'STAFF') {
            return false;
        }

        $stage = strtolower(trim((string) ($validated['approve'] ?? '')));

        // Result approval is a staged workflow. Legacy Dean/HOD/Course System
        // grants were created as page access (their action column is empty),
        // while the academic responsibility below is the write authorization.
        // A view-only row must therefore not block a legitimate reviewer, but
        // it also never bypasses the stage and ownership checks below.
        $actions = \App\Support\PortalPermission::actionsForLink('/approve results');
        $workflowStage = in_array($stage, ['lecturer', 'hod', 'dean', 'cs'], true);
        // A lecturer who uploaded a draft batch owns the first submission
        // step.  Do not hide/deny that submit action merely because their
        // legacy page grant contains only `view`; ownership is confirmed
        // below against the MAIN allocation and lecturer column.  Reviewer
        // stages remain permission-controlled as before.
        if ($stage !== 'system'
            && $actions && !array_intersect($actions, ['*', 'approve', $action])
            && !($workflowStage && in_array('view', $actions, true))) {
            return false;
        }

        $code = trim((string) ($validated['code'] ?? ''));
        $sessionName = trim((string) ($validated['session'] ?? ''));
        $semester = trim((string) ($validated['semester'] ?? ''));
        $username = strtoupper(trim((string) session('username')));
        $appointment = strtoupper(trim((string) session('appointment')));

        if (!in_array($stage, ['system', 'lecturer', 'hod', 'dean', 'cs'], true) || $code === '' || $sessionName === '' || $semester === '' || $username === '') {
            return false;
        }

        $sampleQuery = DB::table('results')
            ->where('code', $code)
            ->where('session', $sessionName)
            ->where('semester', $semester)
            ->where('approve', $stage)
            ->select('department', 'lecturer');
        if (!$isAdmin && $stage === 'system') {
            $sampleQuery->whereRaw('UPPER(TRIM(lecturer)) = ?', [$username]);
        }
        $sample = $sampleQuery->first();

        if (!$sample) {
            return false;
        }
        if ($isAdmin) return true;

        // Lecturer submits to the Department. This deliberately follows the
        // same lecturer ownership check as the submit button in the view.
        if ($stage === 'system') {
            return strtoupper(trim((string) ($sample->lecturer ?? ''))) === $username
                && \App\Support\PendingResultAccess::canComment($code, $sessionName, $semester);
        }

        $course = DB::table('course')
            ->whereRaw('UPPER(TRIM(code)) = ?', [strtoupper($code)])
            ->select('department', 'faculty')
            ->first();

        $department = trim((string) ($course->department ?? $sample->department ?? ''));
        $faculty = trim((string) ($course->faculty ?? ''));

        // Course data has historically stored either an academic code or its
        // displayed title. Resolve the department first and prefer its
        // authoritative faculty, so a Dean assigned to ENG (for example) can
        // review a course stored with the faculty title instead of the code.
        $departmentRecord = $this->academicEntity('department', $department);
        if ($departmentRecord) {
            $department = trim((string) ($departmentRecord->code ?? $department));
            $departmentFaculty = trim((string) ($departmentRecord->faculty ?? ''));
            if ($departmentFaculty !== '') {
                $faculty = $departmentFaculty;
            }
        }
        if ($faculty === '' && $department !== '') {
            $faculty = trim((string) DB::table('department')->whereRaw('UPPER(TRIM(code)) = ?', [strtoupper($department)])->value('faculty'));
        }

        if ($stage === 'lecturer') {
            return ($appointment === 'HOD' || \App\Support\PortalPermission::hasRole('HOD'))
                && $department !== ''
                && $this->academicEntityMatches('department', $department, session('department'));
        }

        if ($stage === 'hod') {
            return ($appointment === 'DEAN' || \App\Support\PortalPermission::hasRole('DEAN'))
                && $faculty !== ''
                && $this->academicEntityMatches('faculty', $faculty, session('faculty'));
        }

        if ($stage === 'dean') {
            return $appointment === 'COURSE SYSTEM'
                || strtoupper(trim((string) session('unit'))) === 'COURSE SYSTEM'
                || \App\Support\PortalPermission::hasRole('COURSE SYSTEM');
        }

        if ($stage === 'cs') {
            return $this->isVcApprover();
        }

        return false;
    }

    /**
     * Return an academic entity by either its stored code or displayed title.
     * Older course/department rows are not consistent about which one they
     * store, so approval ownership must support both representations.
     */
    private function academicEntity(string $table, ?string $value): ?object
    {
        $value = trim((string) $value);
        if ($value === '' || !in_array($table, ['faculty', 'department'], true)) {
            return null;
        }

        $normalized = strtoupper($value);
        $columns = ['code', 'title'];
        if ($table === 'department') {
            $columns[] = 'faculty';
        }

        return DB::table($table)
            ->where(function ($query) use ($normalized) {
                $query->whereRaw('UPPER(TRIM(code)) = ?', [$normalized])
                    ->orWhereRaw('UPPER(TRIM(title)) = ?', [$normalized]);
            })
            ->select($columns)
            ->first();
    }

    private function academicEntityMatches(string $table, ?string $recordValue, ?string $sessionValue): bool
    {
        $recordValue = trim((string) $recordValue);
        $sessionValue = trim((string) $sessionValue);
        if ($recordValue === '' || $sessionValue === '') {
            return false;
        }

        $normalize = static fn ($value) => strtoupper(trim(preg_replace('/\\s+/u', ' ', (string) $value)));
        if ($normalize($recordValue) === $normalize($sessionValue)) {
            return true;
        }

        $record = $this->academicEntity($table, $recordValue);
        $session = $this->academicEntity($table, $sessionValue);
        if (!$record || !$session) {
            return false;
        }

        return $normalize($record->code ?? '') === $normalize($session->code ?? '')
            || $normalize($record->title ?? '') === $normalize($session->title ?? '');
    }

    private function isVcApprover(): bool
    {
        if (strtoupper(trim((string) session('accType'))) === 'ADMIN') {
            return true;
        }

        return strtoupper(trim((string) session('accType'))) === 'STAFF'
            && (strtoupper(trim((string) session('appointment'))) === 'VC'
                || \App\Support\PortalPermission::hasRole('VC'));
    }

    public function update(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $validated = $req->validate([
            'code' => ['required', 'string', 'max:50'],
            'session' => ['required', 'string', 'max:15'],
            'semester' => ['required', 'string', 'max:25'],
            'approve' => ['required', 'in:system,lecturer,hod,dean,cs'],
            'comment' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'comment.required' => 'Please explain why this result is being rejected.',
            'comment.min' => 'Please provide a meaningful rejection reason (at least 5 characters).',
        ]);

        $code = trim($validated['code']);
        $session = trim($validated['session']);
        $semester = trim($validated['semester']);
        $currentStage = strtolower(trim($validated['approve']));
        abort_unless($this->canSubmitApprovalStage($validated, 'update'), 403,
            'You cannot reject this course at its current approval stage. Check your assigned responsibility and department.');
        $reason = trim($validated['comment']);
        $username = (string) session('username');
        $appointment = strtoupper(trim((string) session('appointment')));
        $isAdmin = strtoupper(trim((string) session('accType'))) === 'ADMIN';

        $stageActions = [
            'system' => [
                'next' => 'system',
                'actor' => 'lecturer',
                'label' => 'Rejected back to the lecturer',
                'allowed_appointments' => ['LECTURER'],
                'clear' => ['hod', 'dean', 'cs', 'vc'],
            ],
            'lecturer' => [
                'next' => 'system',
                'actor' => 'hod',
                'label' => 'Rejected back to the lecturer',
                'allowed_appointments' => ['HOD'],
                'clear' => ['dean', 'cs', 'vc'],
            ],
            'hod' => [
                'next' => 'lecturer',
                'actor' => 'dean',
                'label' => 'Rejected back to the department',
                'allowed_appointments' => ['DEAN'],
                'clear' => ['cs', 'vc'],
            ],
            'dean' => [
                'next' => 'hod',
                'actor' => 'cs',
                'label' => 'Rejected back to the faculty',
                'allowed_appointments' => ['COURSE SYSTEM'],
                'clear' => ['vc'],
            ],
            'cs' => [
                'next' => 'dean',
                'actor' => 'vc',
                'label' => 'Rejected back to the course system',
                'allowed_appointments' => ['VC'],
                'clear' => [],
            ],
        ];

        $action = $stageActions[$currentStage] ?? null;
        if (!$action) {
            return redirect()->back()->withInput()->with('error', 'This result cannot be rejected from its current approval stage.');
        }

        // The page only exposes the rejection button to the correct reviewer,
        // but the server must enforce the same rule for forged/replayed posts.
        if (!$isAdmin
            && !in_array($appointment, $action['allowed_appointments'], true)
            && !($currentStage === 'cs' && $this->isVcApprover())) {
            return redirect()->back()->withInput()->with('error', 'You are not authorised to reject results at this approval stage.');
        }

        try {
            $resultQuery = DB::table('results')
                ->where('code', $code)
                ->where('session', $session)
                ->where('semester', $semester);

            $resultSample = (clone $resultQuery)->select('department', 'program', 'lecturer')->first();
            if (!$resultSample) {
                return redirect()->back()->withInput()->with('error', 'No result was found for the selected course, session and semester.');
            }

            $course = DB::table('course')
                ->where('code', $code)
                ->select('department', 'faculty')
                ->first();
            $courseDepartment = (string) ($course->department ?? $resultSample->department ?? '');
            $courseFaculty = (string) ($course->faculty ?? '');
            // Course rows from older imports can carry a stale faculty code.
            // The department's authoritative faculty must win, just as it does
            // in canSubmitApprovalStage(), otherwise a valid Dean rejection is
            // incorrectly rejected with "does not belong to your faculty".
            $departmentRecord = $this->academicEntity('department', $courseDepartment);
            if ($departmentRecord) {
                $courseDepartment = trim((string) ($departmentRecord->code ?? $courseDepartment));
                if (trim((string) ($departmentRecord->faculty ?? '')) !== '') {
                    $courseFaculty = trim((string) $departmentRecord->faculty);
                }
            }
            if ($courseFaculty === '' && $courseDepartment !== '') {
                $courseFaculty = (string) DB::table('department')
                    ->whereRaw('UPPER(TRIM(code)) = ?', [strtoupper($courseDepartment)])
                    ->value('faculty');
            }

            if (!$isAdmin && $currentStage === 'lecturer'
                && !$this->academicEntityMatches('department', $courseDepartment, session('department'))) {
                return redirect()->back()->withInput()->with('error', 'This result does not belong to your department.');
            }
            if (!$isAdmin && $currentStage === 'hod' && session('faculty')
                && !$this->academicEntityMatches('faculty', $courseFaculty, session('faculty'))) {
                return redirect()->back()->withInput()->with('error', 'This result does not belong to your faculty.');
            }
            if (!$isAdmin && $currentStage === 'system' && strtoupper((string) ($resultSample->lecturer ?? '')) !== strtoupper($username)) {
                return redirect()->back()->withInput()->with('error', 'You can only reject results assigned to your lecturer account.');
            }

            $affected = DB::transaction(function () use ($resultQuery, $currentStage, $action, $reason, $username) {
                // Lock the batch and only move rows that are still at the stage
                // the reviewer saw. A stale/replayed form cannot overwrite a
                // batch that has already progressed to another approval stage.
                $stageQuery = (clone $resultQuery)
                    ->where('approve', $currentStage)
                    ->lockForUpdate();
                $count = $stageQuery->count();
                if ($count === 0) {
                    return 0;
                }

                $records = [
                    'approve' => $action['next'],
                    'comment' => $reason,
                    $action['actor'] => $username,
                    'updated_at' => now(),
                ];
                foreach ($action['clear'] as $field) {
                    $records[$field] = null;
                }

                return (clone $resultQuery)
                    ->where('approve', $currentStage)
                    ->update($records);
            });

            if ($affected === 0) {
                return redirect()->back()->withInput()->with('error', 'This result has already changed approval stage. Refresh the page and review it again.');
            }

            return redirect(\App\Support\ResultApprovalWorkspace::returnUrl(['session' => $session]))->with('success', $action['label'] . ' successfully. ' . $affected . ' result row(s) were updated.');
        } catch (QueryException $e) {
            Log::error('Result rejection failed', [
                'code' => $code,
                'session' => $session,
                'semester' => $semester,
                'approval_stage' => $currentStage,
                'username' => $username,
                'exception' => $e,
            ]);

            return redirect()->back()->withInput()->with('error', 'The result could not be rejected right now. No changes were saved.');
        } catch (\Throwable $e) {
            Log::error('Unexpected result rejection failure', [
                'code' => $code,
                'session' => $session,
                'semester' => $semester,
                'approval_stage' => $currentStage,
                'username' => $username,
                'exception' => $e,
            ]);

            return redirect()->back()->withInput()->with('error', 'The result could not be rejected right now. No changes were saved.');
        }
    }

    public function approveDeptResultss(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $datas = $req->all();
        $status = $datas['status'];
        $session = '2023/2024';
        $dept = $datas['dept'];
        $getPrograms = DB::table('program')->where(['department' => $dept])->select('code')->pluck('code');

        if ($status == 'approved') {
            $records['approve'] = 'vc';
            $records['vc'] = session('username');
        } elseif ($status == 'rejected') {
            $records['approve'] = 'dean';
            $records['cs'] = session('username');
        } else {
            return redirect()->back()->with('error', 'Something Went Wrong');
        }
        DB::table('results')->whereIn('program', $getPrograms)->where(['session' => $session, 'approve' => 'cs'])->update($records);
        return redirect()->back()->with('success', 'Results ' . $status);
    }

    public function approveDeptResults(Request $req)
    {
        abort_unless($this->isVcApprover(), 403,
            'Only the final approving office can approve or reject a department batch.');
        abort_unless(\App\Support\ResultApprovalWorkspace::canDecideDepartment((string) $req->input('status')), 403,
            'Your access allows viewing these results, but not making this decision.');
        if (!session()->has('log')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        try {
            $data = $req->validate([
                'status' => ['required', 'in:Approved,Rejected'],
                'dept' => ['required', 'string', 'max:50'],
                'session' => ['nullable', 'string', 'max:30'],
            ]);
            $status = $data['status'];
            $dept = trim($data['dept']);
            $session = trim((string) ($data['session'] ?? '')) ?: 'all';

            $programs = DB::table('program')->where('department', $dept)->pluck('code')->toArray();
            $pendingResults = DB::table('results')
                ->whereIn('program', $programs)
                ->where('approve', 'cs');
            if ($session !== 'all') {
                $pendingResults->where('session', $session);
            }
            $totalResults = $pendingResults->count();

            if ($totalResults === 0) {
                session()->forget(['processed', 'total', 'approval_session']);
                $sessionLabel = $session === 'all' ? 'any session' : 'the selected session';
                return response()->json([
                    'status' => 'complete',
                    'progress' => 100,
                    'message' => "There are no results awaiting final approval for this department in {$sessionLabel}.",
                ]);
            }

            session(['processed' => 0, 'total' => $totalResults, 'approval_session' => $session]);

            // Log::info('Processing started for department: ' . $dept, [
            //     'status' => $status,
            //     'total_results' => $totalResults,
            // ]);

            return response()->json([
                'status' => 'processing',
                'progress' => 0,
                'nextBatchUrl' => route('process-next-batch', ['dept' => $dept, 'status' => $status, 'session' => $session])
            ]);
        } catch (\Exception $e) {
            Log::error('Error in approveDeptResults: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['status' => 'error', 'message' => 'An error occurred'], 500);
        }
    }

    public function processNextBatch(Request $req)
    {
        abort_unless($this->isVcApprover(), 403,
            'Only the final approving office can process department approval batches.');
        abort_unless(\App\Support\ResultApprovalWorkspace::canDecideDepartment((string) $req->status), 403,
            'Your access allows viewing these results, but not making this decision.');
        $dept = $req->dept;
        $status = $req->status;
        $session = trim((string) ($req->query('session') ?: session('approval_session'))) ?: 'all';

        abort_unless(in_array($status, ['Approved', 'Rejected'], true), 422, 'The approval decision is invalid.');

        try {
            $programs = DB::table('program')->where('department', $dept)->pluck('code')->toArray();
            $batchSize = 100;
            $processed = session('processed', 0);
            $total = session('total', 0);

            // The approval update removes rows from the `approve = cs` set.
            // Always read the first page of the remaining set; using
            // skip($processed) would skip rows after the first batch and can
            // leave the progress loop running forever.
            $pendingResults = DB::table('results')
                ->whereIn('program', $programs)
                ->where('approve', 'cs');
            if ($session !== 'all') {
                $pendingResults->where('session', $session);
            }
            $results = $pendingResults->take($batchSize)->get();

            if ($results->isEmpty()) {
                session()->forget(['processed', 'total', 'approval_session']);
                return response()->json(['status' => 'complete', 'progress' => 100]);
            }

            foreach ($results as $result) {
                $records = [];
                if ($status == 'Approved') {
                    $records['approve'] = 'vc';
                    $records['apply'] = 0;
                    $records['vc'] = session('username');
                } elseif ($status == 'Rejected') {
                    $records['approve'] = 'dean';
                    $records['cs'] = session('username');
                }

                DB::table('results')
                    ->where('id', $result->id)
                    ->update($records);
            }

            $processed += count($results);
            session(['processed' => $processed]);

            // Ensure $processed does not exceed $total
            if ($processed > $total) {
                $processed = $total;
                session(['processed' => $processed]);
            }

            $progress = ($total > 0) ? ($processed / $total) * 100 : 0;
            $progress = (int) $progress;

            // Log::info('Batch processed for department: ' . $dept, [
            //     'processed' => $processed,
            //     'total' => $total,
            //     'progress' => $progress,
            // ]);

            if ($processed >= $total) {
                session()->forget(['processed', 'total', 'approval_session']);
                return response()->json(['status' => 'complete', 'progress' => 100]);
            }

            return response()->json([
                'status' => 'processing',
                'progress' => $progress,
                'nextBatchUrl' => route('process-next-batch', ['dept' => $dept, 'status' => $status, 'session' => $session])
            ]);
        } catch (\Exception $e) {
            Log::error('Error in processNextBatch: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['status' => 'error', 'message' => 'An error occurred'], 500);
        }
    }

    // generate status mehtod
    public function generateStatuss(Request $req)
    {
        // Input parameters
        $session = '2023/2024';  // Replace with your current session
        $lvl = $req->input('level');
        $program = $req->input('program');

        // Validate inputs
        if (empty($lvl) || empty($program)) {
            return response()->json(['error' => 'Level and program are required'], 400);
        }

        // Fetch session history
        $sessionHistory = DB::table('session_history')
            ->where(['session' => $session, 'level' => $lvl, 'program' => $program])
            ->get();

        // Initialize counters
        $proceedWithoutCarryover = 0;
        $proceedWithCarryover = 0;
        $repeatProbation = 0;
        $pending = 0;

        // Initialize results array
        $rows = [];

        // Helper function to format course lists
        $formatCourses = function ($courses) {
            if (count($courses) === 0) {
                return '';
            }
            if (count($courses) === 1) {
                return $courses[0];
            }
            return implode(', ', array_slice($courses, 0, -1)) . ' and ' . end($courses);
        };

        // Process each student
        foreach ($sessionHistory as $record) {
            $studentId = $record->username;
            $studentName = DB::table('students')->where('username', $studentId)->value('fullname');
            $registrations = DB::table('student_course_registration')
                ->where('username', $studentId)
                ->orderBy('username', 'ASC')
                ->get();

            $totalUnits = 0;
            $totalGradePoints = 0;
            $failedCourses = [];
            $pendingCourses = [];
            $failedCoursesCount = 0;
            $pendingCoursesCount = 0;

            foreach ($registrations as $registration) {
                $totalUnits += $registration->unit;

                if ($registration->status === 'awaiting') {
                    $pendingCoursesCount++;
                    $pendingCourses[] = codeMod($registration->code);
                } else {
                    $totalGradePoints += $registration->ugp;
                    if ($registration->grade === 'F') {
                        $failedCoursesCount++;
                        $failedCourses[] = $registration;  // Store the entire registration object
                    }
                }
            }

            $cgpa = $totalUnits > 0 ? $totalGradePoints / $totalUnits : 0;

            // Determine status and remarks
            $status = 'Unknown';
            $remarks = '';

            // $f == 0 && $p == 0 && $cgpa > 1.0
            // $cgpa > 1.0 && ($p + $f) < 7
            // $f > 6 || ($cgpa < 1.0 && $p == 0 && $ugp != 0)
            // ($f + $p) > 6

            if ($failedCoursesCount == 0 && $pendingCoursesCount == 0 && $cgpa > 1.0) {
                $status = 'Proceed';
                $remarks = $pendingCoursesCount > 0 ? "F: Nil\nP[$pendingCoursesCount]: " . $formatCourses($pendingCourses) : 'F: Nil';
                $proceedWithoutCarryover++;
            } elseif ($cgpa > 1.0 && ($failedCoursesCount + $pendingCoursesCount) < 7) {
                $status = 'Proceed';
                $remarks = $pendingCoursesCount > 0 ? "F[$failedCoursesCount]: " . $formatCourses($failedCourses) . "\nP[$pendingCoursesCount]: " . $formatCourses($pendingCourses) : "F[$failedCoursesCount]: " . $formatCourses($failedCourses);
                $proceedWithCarryover++;
            } elseif ($failedCoursesCount > 6 || ($cgpa < 1.0 && $pendingCoursesCount == 0 && $totalGradePoints != 0)) {
                $status = 'Repeat';
                $remarks = $pendingCoursesCount > 0 ? "F[$failedCoursesCount]: " . $formatCourses($failedCourses) . "\nP[$pendingCoursesCount]: " . $formatCourses($pendingCourses) : "F[$failedCoursesCount]: " . $formatCourses($failedCourses);
                $repeatProbation++;
            } elseif (($failedCoursesCount + $pendingCoursesCount) > 6) {
                $status = 'Pending';
                $remarks = $pendingCoursesCount > 0 ? "F[$failedCoursesCount]: " . $formatCourses($failedCourses) . "\nP[$pendingCoursesCount]: " . $formatCourses($pendingCourses) : "F[$failedCoursesCount]: " . $formatCourses($failedCourses);
                $pending++;
            }

            // Add row to results
            $rows[] = [
                'S/No' => count($rows) + 1,
                'ID No' => $studentId,
                'Name' => $studentName,
                'Cum. Unit' => $totalUnits,
                'Cum. Product' => $totalGradePoints,
                'CGPA' => number_format((float) $cgpa, 2, '.', ''),
                'Status' => $status,
                'Remarks' => $remarks,
            ];

            // Prepare data for the next session
            $this->updateNextSession($studentId, $program, $session, $lvl, $totalUnits, $totalGradePoints, $cgpa, $status);

            // Register failed courses for the next session
            if ($failedCoursesCount > 0) {
                $this->registerFailedCoursesForNextSession($studentId, $failedCourses, $session, $lvl);
            }
        }

        // Output results
        echo json_encode($rows, JSON_PRETTY_PRINT);

        // Generate summary
        $summary = [
            'Proceed without carryover' => $proceedWithoutCarryover,
            'Proceed with carryover' => $proceedWithCarryover,
            'Repeat (probation)' => $repeatProbation,
            'Pending' => $pending,
            'Total' => $proceedWithoutCarryover + $proceedWithCarryover + $repeatProbation + $pending,
        ];

        echo "\nSummary:\n";
        echo json_encode($summary, JSON_PRETTY_PRINT);
    }

    public function generateStatus_(Request $req)
    {
        // Input parameters
        $session = '2023/2024';  // Replace with your current session
        $lvl = $req->input('level');
        $program = $req->input('program');

        // Validate inputs
        if (empty($lvl) || empty($program)) {
            return response()->json(['error' => 'Level and program are required'], 400);
        }

        // Get the starting offset from the query parameter (default to 0 if not provided)
        $offset = $req->input('offset', 0);
        $limit = 100;  // Number of records to process per request

        try {
            // Fetch the total number of students to process
            $totalStudents = DB::table('session_history')
                ->where(['session' => $session, 'level' => $lvl, 'program' => $program])
                ->count();

            // If there are no students to process, return a completion message
            if ($totalStudents === 0) {
                return 'No students to process!';
            }

            // Fetch the next batch of students
            $students = DB::table('session_history')
                ->where(['session' => $session, 'level' => $lvl, 'program' => $program])
                ->skip($offset)
                ->take($limit)
                ->get();

            // If no more students are left, return a completion message
            if ($students->isEmpty()) {
                return 'All students processed!';
            }

            // Initialize counters
            $proceedWithoutCarryover = 0;
            $proceedWithCarryover = 0;
            $repeatProbation = 0;
            $pending = 0;

            // Helper function to format course lists
            $formatCourses = function ($courses) {
                if (count($courses) === 0) {
                    return '';
                }
                if (count($courses) === 1) {
                    return $courses[0];
                }
                return implode(', ', array_slice($courses, 0, -1)) . ' and ' . end($courses);
            };

            // Process each student in the current batch
            foreach ($students as $record) {
                $studentId = $record->username;
                $level = $record->level;
                $session_history = $record->status;
                $registrations = DB::table('student_course_registration')
                    ->where(['username' => $studentId, 'session' => $session])
                    ->orderBy('username', 'ASC')
                    ->get();

                $totalUnits = 0;
                $totalGradePoints = 0;
                $failedCourses = [];
                $pendingCourses = [];
                $failedCoursesCount = 0;
                $pendingCoursesCount = 0;

                foreach ($registrations as $registration) {
                    if ($registration->level == $level && strtoupper($session_history) != 'REPEAT') {
                        $totalUnits += $registration->unit;
                    }

                    if ($registration->status === 'awaiting') {
                        $pendingCoursesCount++;
                        $pendingCourses[] = $registration->code;
                    } else {
                        $totalGradePoints += $registration->ugp;
                        if ($registration->grade === 'F') {
                            $failedCoursesCount++;
                            $failedCourses[] = $registration;
                        }
                    }
                }

                $cgpa = $totalUnits > 0 ? $totalGradePoints / $totalUnits : 0;

                // Determine status and remarks
                $status = 'Unknown';
                $remarks = '';

                if ($failedCoursesCount == 0 && $pendingCoursesCount == 0 && $cgpa > 1.0) {
                    $status = 'Proceed';
                } elseif ($cgpa > 1.0 && ($failedCoursesCount + $pendingCoursesCount) < 7) {
                    $status = 'Proceed';
                } elseif ($failedCoursesCount > 6 || ($cgpa < 1.0 && $pendingCoursesCount == 0 && $totalGradePoints != 0)) {
                    $status = 'Repeat';
                } elseif (($failedCoursesCount + $pendingCoursesCount) > 6) {
                    $status = 'Pending';
                }

                // Prepare data for the next session
                $this->updateNextSession($studentId, $program, $session, $lvl, $totalUnits, $totalGradePoints, $cgpa, $status);

                // Register failed courses for the next session
                if ($failedCoursesCount > 0) {
                    $this->registerFailedCoursesForNextSession($studentId, $failedCourses, $session, $lvl);
                }
            }

            // Calculate the number of students processed so far
            $processedStudents = $offset + $students->count();
            $remainingStudents = $totalStudents - $processedStudents;

            // Output progress in a single line
            echo "Processed: $processedStudents / $totalStudents | Remaining: $remainingStudents<br>";

            // Calculate the new offset for the next batch
            $newOffset = $offset + $limit;

            // If all students are processed, return a completion message
            if ($processedStudents >= $totalStudents) {
                return 'All students processed!';
            }

            // Return JavaScript to handle the delay and redirect
            return <<<HTML
                <script>
                    // Display a message indicating the delay
                    document.write("Waiting 1 second before processing the next batch...<br>");

                    // Wait for 5 seconds (5000 milliseconds) before redirecting
                    setTimeout(function() {
                        window.location.href = "/generate-status?level=$lvl&program=$program&offset=$newOffset";
                    }, 1000); // 5000ms = 5 seconds
                </script>
                HTML;
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error generating status: ' . $e->getMessage());
            dd($e->getMessage());
            // return response()->json(['error' => 'An error occurred while processing the request.'], 500);
        }
    }

    public function generateStatus(Request $req)
    {
        // Input parameters
        $session = '2024/2025';  // Replace with your current session
        $lvl = $req->input('level');
        $faculty = $req->input('faculty');
        $program = $req->input('program');

        // Validate inputs
        if (empty($lvl) || empty($program)) {
            return response()->json(['error' => 'Level and program are required'], 400);
        }

        // Get the starting offset from the query parameter (default to 0 if not provided)
        $offset = $req->input('offset', 0);
        $limit = 100;  // Number of records to process per request

        try {
            // Fetch the total number of students to process
            $totalStudents = DB::table('session_history')
                ->where(['session' => $session, 'level' => $lvl, 'program' => $program])
                ->count();

            // If there are no students to process, return a completion message
            if ($totalStudents === 0) {
                return 'No students to process!';
            }

            // Fetch the next batch of students
            $students = DB::table('session_history')
                ->where(['session' => $session, 'level' => $lvl, 'program' => $program])
                ->skip($offset)
                ->take($limit)
                ->get();

            // If no more students are left, return a completion message
            if ($students->isEmpty()) {
                return 'All students processed!';
            }

            // Initialize counters
            $proceedWithoutCarryover = 0;
            $proceedWithCarryover = 0;
            $repeatProbation = 0;
            $pending = 0;

            // Helper function to format course lists
            $formatCourses = function ($courses) {
                if (count($courses) === 0) {
                    return '';
                }
                if (count($courses) === 1) {
                    return $courses[0];
                }
                return implode(', ', array_slice($courses, 0, -1)) . ' and ' . end($courses);
            };

            // Process each student in the current batch
            foreach ($students as $record) {
                $studentId = $record->username;
                $level = $record->level;
                $sessionHistoryStatus = $record->status;

                // Fetch course registrations for the student
                $registrations = DB::table('student_course_registration')
                    ->where(['username' => $studentId, 'session' => $session])
                    ->orderBy('username', 'ASC')
                    ->get();

                $totalUnits = 0;
                $totalGradePoints = 0;
                $failedCourses = [];
                $pendingCourses = [];
                $failedCoursesCount = 0;
                $pendingCoursesCount = 0;

                foreach ($registrations as $registration) {
                    if ($registration->level == $level && strtoupper($sessionHistoryStatus) != 'REPEAT') {
                        $totalUnits += $registration->unit;
                    }

                    if ($registration->status === 'awaiting') {
                        $pendingCoursesCount++;
                        $pendingCourses[] = $registration->code;
                    } else {
                        $totalGradePoints += $registration->ugp;
                        if ($registration->grade === 'F') {
                            $failedCoursesCount++;
                            $failedCourses[] = $registration;
                        }
                    }
                }

                $cgpa = $totalUnits > 0 ? $totalGradePoints / $totalUnits : 0;

                // Determine status and remarks
                $status = 'Unknown';
                $remarks = '';

                $getFaculty = $faculty;
                $baseCGPA = 0.99;
                if($getFaculty == 'PHARM' || $getFaculty == 'VET'){
                    $baseCGPA = 2.39;
                }

                if ($failedCoursesCount == 0 && $pendingCoursesCount == 0 && $cgpa > $baseCGPA) {
                    $status = 'Proceed';
                } elseif ($cgpa > $baseCGPA && ($failedCoursesCount + $pendingCoursesCount) < 7) {
                    $status = 'Proceed';
                } elseif ($failedCoursesCount > 6 || ($cgpa < $baseCGPA && $pendingCoursesCount == 0 && $totalGradePoints != 0)) {
                    $status = 'Repeat';
                } elseif (($failedCoursesCount + $pendingCoursesCount) > 6) {
                    $status = 'Pending';
                }

                // Prepare data for the next session
                $this->updateNextSession($studentId, $program, $session, $lvl, $totalUnits, $totalGradePoints, $cgpa, $status);

                // Register failed courses for the next session
                if ($failedCoursesCount > 0) {
                    $this->registerFailedCoursesForNextSession($studentId, $failedCourses, $session, $lvl);
                }

                // Register next-level courses for proceeding students
                if ($status == 'Proceed') {
                    $this->registerNextLevelCourses($studentId, $req->program, $session, $lvl);
                }
            }

            // Calculate the number of students processed so far
            $processedStudents = $offset + $students->count();
            $remainingStudents = $totalStudents - $processedStudents;
            $newOffset = $offset + $limit;
            $progressPercent = round(($processedStudents / $totalStudents) * 100);

            // If all students are processed, return a completion message
            if ($processedStudents >= $totalStudents) {
                return "
                    <html>
                    <head><title>Generate Status Complete</title></head>
                    <body style='font-family: Arial, sans-serif; padding: 50px; text-align: center;'>
                        <h3 style='color: #28a745;'>✓ Generate Status Complete</h3>
                        <p><strong>Program:</strong> {$program} | <strong>Level:</strong> {$lvl}</p>
                        <p>Processed: {$totalStudents} / {$totalStudents} students</p>
                        <div style='width: 300px; margin: 20px auto; background: #eee; border-radius: 5px;'>
                            <div style='width: 100%; background: #28a745; height: 20px; border-radius: 5px;'></div>
                        </div>
                        <p style='color: #666;'>Redirecting to Status Page in 3 seconds...</p>
                        <script>
                            setTimeout(function() {
                                window.location.href = '/status';
                            }, 3000);
                        </script>
                    </body>
                    </html>
                ";
            }

            // Return styled progress page with auto-redirect
            return "
                <html>
                <head><title>Generating Status...</title></head>
                <body style='font-family: Arial, sans-serif; padding: 50px; text-align: center;'>
                    <h3>Generating Student Status</h3>
                    <p><strong>Program:</strong> {$program} | <strong>Level:</strong> {$lvl} | <strong>Session:</strong> {$session}</p>
                    <p>Processed: {$processedStudents} / {$totalStudents} students</p>
                    <p>Remaining: {$remainingStudents}</p>
                    <div style='width: 300px; margin: 20px auto; background: #eee; border-radius: 5px;'>
                        <div style='width: {$progressPercent}%; background: #ffc107; height: 20px; border-radius: 5px;'></div>
                    </div>
                    <p><small>Please wait...</small></p>
                    <script>
                        setTimeout(function() {
                            window.location.href = '/generate-status?level={$lvl}&faculty={$faculty}&program={$program}&offset={$newOffset}';
                        }, 500);
                    </script>
                </body>
                </html>
            ";
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error generating status: ' . $e->getMessage());
            dd($e->getMessage());
        }
    }

    private function updateNextSession(string $studentId, string $program, string $currentSession, string $currentLevel, float $totalUnits, float $totalGradePoints, float $cgpa, string $status)
    {
        // Increment the session
        $nextSession = $this->incrementSession($currentSession);

        // Increment the level only for students who are proceeding and repeat
        $nextLevel = $status === 'Proceed' || $status === 'Repeat' ? $this->incrementLevel($currentLevel) : $currentLevel;

        DB::table('student_course_registration')
                        ->where([
                            'username' => $studentId,
                            'session' => $nextSession,
                        ])
                        ->delete();

        // get total units and grade points for other sessions from the session_history table and add them to the current total units and grade points to get new cgpa as double
        $totalUnits = DB::table('session_history')->where('username', $studentId)->where('session', '<=', $currentSession)->sum('total_unit') + $totalUnits;
        $totalGradePoints = DB::table('session_history')->where('username', $studentId)->where('session', '<=', $currentSession)->sum('product') + $totalGradePoints;
        $cgpa = $totalUnits > 0 ? $totalGradePoints / $totalUnits : 0;

        // Prepare data for the next session
        $sr['username'] = $studentId;
        $sr['program'] = $program;
        $sr['session'] = $nextSession;  // Updated session
        $sr['level'] = $nextLevel;  // Incremented level (or unchanged for Repeat/Pending)
        $sr['total_unit'] = $totalUnits;  // Carry forward total units
        $sr['product'] = $totalGradePoints;  // Carry forward grade points
        $sr['cgpa'] = $cgpa;  // Carry forward CGPA
        $sr['status'] = $status;  // Store the status for the next session

        $lvl['level'] = $nextLevel;
        DB::table('students')->where(['username' => $studentId])->update($lvl);

        try {
            // Insert the new session record
            DB::table('session_history')->insert($sr);
        } catch (\Illuminate\Database\QueryException $e) {
            // Handle duplicate entry error (if the record already exists)
            if ($e->errorInfo[1] == 1062) {  // Duplicate entry error code
                DB::table('session_history')
                    ->where(['session' => $nextSession, 'username' => $studentId])
                    ->update($sr);
            } else {
                // Log other exceptions
                \Log::error('Error inserting session history: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            // Handle other exceptions
            \Log::error('General error inserting session history: ' . $e->getMessage());
        }
    }

    private function registerNextLevelCourses(string $studentId, string $program, string $currentSession, string $currentLevel)
    {
        // Increment the session
        $nextSession = $this->incrementSession($currentSession);

        // Increment the level
        $nextLevel = $this->incrementLevel($currentLevel);

        // Get student's structure_id based on entry year
        $studentModel = Student::where('username', $studentId)->first();
        $structureId = $studentModel ? $studentModel->structure_id : null;

        $coreCourses = DB::table('program_course_registration')
            ->where('program', $program)
            ->where('structure_id', $structureId)
            ->where('level', $nextLevel)
            ->where('type', 'CORE')
            ->get();

        $electiveCourses = DB::table('program_course_registration as pr1')
            ->select('pr1.*')
            ->where('pr1.program', $program)
            ->where('pr1.structure_id', $structureId)
            ->where('pr1.level', $nextLevel)
            ->where('pr1.type', 'ELECTIVE')
            ->join(
                DB::raw('(SELECT MIN(id) as min_id, level, semester, elective
                        FROM program_course_registration
                        WHERE program = "' . $program . '"
                        AND structure_id = ' . ($structureId ?? 'NULL') . '
                        AND level = ' . $nextLevel . '
                        AND type = "ELECTIVE"
                        GROUP BY level, semester, elective) as pr2'),
                function ($join) {
                    $join->on('pr1.id', '=', 'pr2.min_id');
                }
            )
            ->get();

        $data = $coreCourses->merge($electiveCourses);

        // Register courses for the student
        foreach ($data as $rows) {
            $codeLevel = DB::table('course')->where(['code' => $rows->code])->value('level');
            if ($codeLevel != $nextLevel) {
                $records['unit'] = 0;
            } else {
                $records['unit'] = $rows->unit;
            }

            $records['username'] = $studentId;
            $records['code'] = $rows->code;
            $records['type'] = $rows->type;
            $records['elective'] = $rows->elective;
            $records['semester'] = $rows->semester;
            $records['session'] = $nextSession;
            $records['level'] = $nextLevel;
            $records['updated_at'] = now();

            try {
                $records['created_at'] = now();
                // dd($rows);
                DB::table('student_course_registration')->insert($records);
            } catch (\Illuminate\Database\QueryException $e) {
                // dd($e);
                // Handle duplicate entry error (if the record already exists)
                if ($e->errorInfo[1] == 1062) {  // Duplicate entry error code

                    DB::table('student_course_registration')
                        ->where([
                            'username' => $studentId,
                            'code' => $rows->code,
                            'session' => $nextSession,
                        ])
                        ->update($records);
                    // dd($rows);
                } else {
                    // Log other exceptions
                    \Log::error('Error inserting course registration: ' . $e->getMessage());
                }
            } catch (\Exception $e) {
                // Handle other exceptions
                dd($e);
                \Log::error('General error inserting course registration: ' . $e->getMessage());
            }
        }
    }

    private function registerFailedCoursesForNextSession(string $studentId, array $failedCourses, string $currentSession, string $currentLevel)
    {
        // Increment the session
        $nextSession = $this->incrementSession($currentSession);

        // Increment the level only for students who are proceeding
        $nextLevel = $this->incrementLevel($currentLevel);

        // Insert or update records for the next session
        foreach ($failedCourses as $course) {
            $records['username'] = $studentId;
            $records['code'] = $course->code;
            $records['unit'] = $course->unit;
            $records['type'] = $course->type;
            $records['elective'] = $course->elective;
            $records['semester'] = $course->semester;
            $records['session'] = $nextSession;  // Updated session
            $records['level'] = $nextLevel;  // Incremented level

            try {
                // Insert the new course registration record
                DB::table('student_course_registration')->insert($records);
            } catch (\Illuminate\Database\QueryException $e) {
                // Handle duplicate entry error (if the record already exists)
                if ($e->errorInfo[1] == 1062) {  // Duplicate entry error code
                    DB::table('student_course_registration')
                        ->where([
                            'username' => $studentId,
                            'code' => $course->code,
                            'session' => $nextSession,
                        ])
                        ->update($records);
                } else {
                    // Log other exceptions
                    \Log::error('Error inserting course registration: ' . $e->getMessage());
                }
            } catch (\Exception $e) {
                // Handle other exceptions
                \Log::error('General error inserting course registration: ' . $e->getMessage());
            }
        }
    }

    private function incrementSession(string $session): string
    {
        [$startYear, $endYear] = explode('/', $session);
        $nextStartYear = (int) $startYear + 1;
        $nextEndYear = (int) $endYear + 1;
        return "$nextStartYear/$nextEndYear";
    }

    private function incrementLevel(string $level): string
    {
        $levels = ['100', '200', '300', '400', '500'];
        $currentIndex = array_search($level, $levels);

        if ($currentIndex !== false && isset($levels[$currentIndex + 1])) {
            return $levels[$currentIndex + 1];
        }

        // If the student is already at the highest level, keep the level unchanged
        return $level;
    }

    public function updateMark(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        abort_unless(\App\Support\PendingResultAccess::canComment((string) $req->code, (string) $req->session, (string) $req->semester), 403,
            'Marks can only be adjusted by the assigned main lecturer while the course is awaiting submission.');
        $datas = $req->all();
        $code = $datas['code'];
        $session = $datas['session'];
        $semester = $datas['semester'];
        $mark = $datas['mark'];
        $data = DB::table('results')->where(['code' => $code, 'session' => $session, 'semester' => $semester])->whereBetween('total', [$datas['min'], $datas['max']])->select('id', 'ca', 'exam', 'total', 'username', 'total', 'program')->get();
        foreach ($data as $row) {
            $exam = (int) ($row->exam) + (int) $mark;
            if ($exam > 70) {
                $exam = 70;
            }

            $id = $row->username;
            // echo $id;
            // die;
            $getYear = explode('/', $id);
            $getYear = '20' . $getYear[0];

            $std_program = DB::table('students')->where(['username' => $id])->select('program', 'structure_id')->first();
            if (!$std_program || !$std_program->structure_id) {
                continue;
            }
            $grading = DB::table('program_course_registration')
                ->where(['code' => $code, 'program' => $std_program?->program, 'structure_id' => $std_program?->structure_id])
                ->select('grading')
                ->value('grading');

            $year = $id[0] . $id[1];

            $ca = $row->ca;
            $total = (int) $ca + (int) $exam;
            $unit = DB::table('course')->where(['code' => $code])->value('unit');
            $unit = (int) $unit;
            $remark = 'PASS';

            $gradings = DB::table('grading_system')
                ->where(function ($query) use ($getYear) {
                    $query
                        ->where(function ($innerQuery) use ($getYear) {
                            $innerQuery
                                ->where('to', '!=', 'current')
                                ->where('from', '<=', $getYear)
                                ->where('to', '>=', $getYear);
                        })
                        ->orWhere(function ($innerQuery) use ($getYear) {
                            $innerQuery
                                ->where('to', '=', 'current')
                                ->where('from', '<=', $getYear);
                        });
                })
                ->where('min_score', '<=', $total)
                ->where('max_score', '>=', $total)
                ->where('name', $grading)
                ->get();

            foreach ($gradings as $gs) {
                $grade = $gs->grade;
                $point = $unit * $gs->point;
                $remark = $gs->remark;
                $records['ca'] = $ca;
                $records['exam'] = $exam;
                $records['total'] = $total;
                $records['grade'] = $grade;
                $records['remark'] = $remark;
                $records['ugp'] = $point;
                $records['updated_at'] = NOW();
                // print_r($records['grade']);
                // die;
                if ($point > 0) {
                    $records['point'] = $point / $unit;
                } else {
                    $records['point'] = $point;
                }
            }
            DB::table('results')->where(['code' => $code, 'session' => $session, 'semester' => $semester, 'username' => $row->username])->update($records);
        }
        return redirect()->back()->with('success', 'Results Updated!!!');
    }

    public function delete(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $id = DB::table($this->table)->where('id', $req->id)->delete();
        return redirect()->back()->with('success', 'Record Delete!!!');
    }

    /**
     * Delete results by code
     *
     * @param Request $req
     * @return \Illuminate\Http\JsonResponse
     */

    /**
     * Count records matching the given code and session
     *
     * @param Request $req
     * @return \Illuminate\Http\JsonResponse
     */
    public function countRecords(Request $req)
    {
        abort_unless(\App\Support\PendingResultAccess::canView((string) $req->code, (string) $req->session), 403, 'You do not have access to this course result.');
        try {
            if (!session()->has('log')) {
                return response()->json([
                    'success' => false,
                    'error' => 'Unauthorized: User not logged in.'
                ], 401);
            }

            $code = $req->input('code');
            $session = $req->input('session');

            if (empty($code)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Result code is required.'
                ], 400);
            }

            if (empty($session)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session is required.'
                ], 400);
            }

            // Log the query being executed
            $query = DB::table($this->table)
                ->where('code', $code)
                ->where('session', $session);

            $sql = $query->toSql();
            $bindings = $query->getBindings();

            // Log the raw SQL and bindings
            \Log::info('Count query: ', [
                'sql' => $sql,
                'bindings' => $bindings,
                'table' => $this->table,
                'code' => $code,
                'session' => $session
            ]);

            $count = $query->count();

            // Log the count result
            \Log::info('Count result: ' . $count . ' records found for code: ' . $code . ' and session: ' . $session);

            return response()->json([
                'success' => true,
                'total_records' => $count,
                'code' => $code,
                'session' => $session,
                'debug' => [
                    'table' => $this->table,
                    'sql' => $sql,
                    'bindings' => $bindings
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error counting records: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while counting records.'
            ], 500);
        }
    }

    /**
     * Delete results by code and session
     *
     * @param Request $req
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteResult(Request $req)
    {
        try {
            if (!session()->has('log')) {
                return response()->json([
                    'success' => false,
                    'error' => 'Unauthorized: User not logged in.'
                ], 401);
            }

            $code = $req->input('code');
            $session = $req->input('session');
            $semester = $req->input('semester');

            if (empty($code)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Result code is required.'
                ], 400);
            }

            if (empty($session)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Session is required.'
                ], 400);
            }

            // Log the deletion attempt for debugging
            \Log::info("Attempting to delete results for code: $code and session: $session");

            // Log the query being executed
            $query = DB::table($this->table)
                ->where('code', $code)
                ->where('session', $session)
                ->where('semester', $semester);

            $sql = $query->toSql();
            $bindings = $query->getBindings();

            // Log the raw SQL and bindings
            \Log::info('Delete query: ', [
                'sql' => $sql,
                'bindings' => $bindings,
                'table' => $this->table,
                'code' => $code,
                'session' => $session,
                'semester' => $semester
            ]);

            // First check if any records exist
            $exists = $query->exists();

            if (!$exists) {
                \Log::warning("No records found to delete for code: $code and session: $session");
                return response()->json([
                    'success' => false,
                    'error' => "No results found with code: $code for session: $session",
                    'debug' => [
                        'table' => $this->table,
                        'sql' => $sql,
                        'bindings' => $bindings
                    ]
                ], 404);
            }

            // Get the records that will be deleted
            $recordsToDelete = $query->get();
            \Log::info('Records to be deleted:', $recordsToDelete->toArray());

            // Perform the deletion
            $deleted = $query->delete();

            \Log::info("Successfully deleted $deleted record(s) for code: $code and session: $session");

            return response()->json([
                'success' => true,
                'message' => "Successfully deleted $deleted result(s) for code: $code in session: $session",
                'deleted_count' => $deleted,
                'debug' => [
                    'table' => $this->table,
                    'sql' => $sql,
                    'bindings' => $bindings
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error deleting results: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while deleting results.'
            ], 500);
        }
    }

    /**
     * Update result status by code, session, and semester
     *
     * @param Request $req
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateResultStatus(Request $req)
    {
        try {
            if (!session()->has('log')) {
                return response()->json(['success' => false, 'error' => 'Unauthorized: User not logged in.'], 401);
            }

            $code = $req->input('code');
            $session = $req->input('session');
            $semester = $req->input('semester');
            $status = $req->input('status');

            if (empty($code)) {
                return response()->json(['success' => false, 'error' => 'Result code is required.'], 400);
            }

            if (empty($session)) {
                return response()->json(['success' => false, 'error' => 'Session is required.'], 400);
            }

            if (empty($semester)) {
                return response()->json(['success' => false, 'error' => 'Semester is required.'], 400);
            }

            if (empty($status)) {
                return response()->json(['success' => false, 'error' => 'Status is required.'], 400);
            }

            // Validate status is one of the allowed values
            $allowedStatuses = ['system', 'lecturer', 'hod', 'dean', 'cs', 'vc'];
            if (!in_array($status, $allowedStatuses)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invalid status value. Must be one of: ' . implode(', ', $allowedStatuses)
                ], 400);
            }

            // Log the update attempt for debugging
            \Log::info("Attempting to update result status for code: $code, session: $session, semester: $semester, status: $status");

            // Log the query being executed
            $query = DB::table($this->table)
                ->where('code', $code)
                ->where('session', $session)
                ->where('semester', $semester);

            $sql = $query->toSql();
            $bindings = $query->getBindings();

            // Log the raw SQL and bindings
            \Log::info('Update status query: ', [
                'sql' => $sql,
                'bindings' => $bindings,
                'table' => $this->table,
                'code' => $code,
                'session' => $session,
                'semester' => $semester,
                'status' => $status
            ]);

            // First check if any records exist
            $exists = $query->exists();

            if (!$exists) {
                \Log::warning("No records found to update for code: $code, session: $session, semester: $semester");
                return response()->json([
                    'success' => false,
                    'error' => "No results found with code: $code for session: $session and semester: $semester",
                    'debug' => [
                        'table' => $this->table,
                        'sql' => $sql,
                        'bindings' => $bindings
                    ]
                ], 404);
            }

            // Get the records that will be updated
            $recordsToUpdate = $query->get();
            \Log::info('Records to be updated:', $recordsToUpdate->toArray());

            // Perform the update
            $updated = $query->update(['approve' => $status]);

            \Log::info("Successfully updated $updated record(s) for code: $code, session: $session, semester: $semester to status: $status");

            return response()->json([
                'success' => true,
                'message' => "Successfully updated $updated result(s) for code: $code in session: $session, semester: $semester to status: $status",
                'updated_count' => $updated,
                'debug' => [
                    'table' => $this->table,
                    'sql' => $sql,
                    'bindings' => $bindings
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error updating result status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while updating result status: ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Apply final VC-approved results to the matching course registrations.
     *
     * Processing is session-scoped, batched, and transactional. Existing
     * registrations are updated only when an exact student/course/session/
     * semester match exists. Missing registrations are marked F only when
     * that course has result rows in the same session, level and academic
     * scope; courses with no result activity are left untouched.
     */
    public function applyApprovedResults(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = strtoupper(trim((string) session('username')));
        $accountType = strtoupper(trim((string) session('accType')));
        if (!in_array($username, ['SP11913', 'SU'], true) && $accountType !== 'ADMIN') {
            abort(403, 'You are not authorised to apply approved results.');
        }

        $validated = $request->validate([
            'session' => 'required|string|max:25',
            'faculty' => 'required|string|max:20',
            'department' => 'required|string|max:20',
            'levels' => 'required|in:100,200,300,400,500,600,700,800',
            'by_department' => 'nullable|boolean',
            'offset' => 'nullable|integer|min:0',
            'applied_total' => 'nullable|integer|min:0',
            'failed_total' => 'nullable|integer|min:0',
            'unmatched_total' => 'nullable|integer|min:0',
        ]);

        $targetSession = trim($validated['session']);
        $faculty = trim($validated['faculty']);
        $department = trim($validated['department']);
        $level = trim($validated['levels']);
        $byDepartment = $request->boolean('by_department');
        $offset = max(0, (int) ($validated['offset'] ?? 0));
        $appliedTotal = max(0, (int) ($validated['applied_total'] ?? 0));
        $failedTotal = max(0, (int) ($validated['failed_total'] ?? 0));
        $unmatchedTotal = max(0, (int) ($validated['unmatched_total'] ?? 0));

        $departmentQuery = DB::table('department')->where('code', $department);
        if ($faculty !== '') {
            $departmentQuery->where('faculty', $faculty);
        }
        if (!$departmentQuery->exists()) {
            return redirect('/status')->with('error', 'The selected department does not belong to the selected faculty.');
        }

        // Include historical programmes as well as currently active ones. Old
        // approved results must remain apply-able after a programme is retired.
        $programCodes = DB::table('program')
            ->where('department', $department)
            ->when($faculty !== '', function ($query) use ($faculty) {
                $query->where('faculty', $faculty);
            })
            ->pluck('code')
            ->filter()
            ->values()
            ->all();

        if (!$byDepartment && empty($programCodes)) {
            return redirect('/status')->with('error', 'No programmes were found for the selected department.');
        }

        $baseQuery = DB::table('results')
            ->where('approve', 'vc')
            ->where('session', $targetSession)
            ->where('level', $level);

        if ($byDepartment) {
            $baseQuery->where('department', $department);
        } else {
            $baseQuery->whereIn('program', $programCodes);
        }

        $totalRecords = (clone $baseQuery)->count();
        if ($totalRecords === 0) {
            return redirect('/status')->with('error', 'No VC-approved results were found for the selected session, department, and level.');
        }

        $data = (clone $baseQuery)
            ->select('id', 'username', 'code', 'unit', 'point', 'ugp', 'total', 'grade', 'remark', 'session', 'semester')
            ->orderBy('id', 'asc')
            ->skip($offset)
            ->take(500)
            ->get();

        if ($data->isEmpty()) {
            return redirect('/status')->with('success', "Approved-result reconciliation completed. {$appliedTotal} registration(s) matched; {$failedTotal} missing result registration(s) marked F; {$unmatchedTotal} result(s) had no exact registration match. Existing result records were not changed.");
        }

        $batchStats = [
            'applied' => 0,
            'failed' => 0,
            'unmatched' => 0,
        ];

        try {
            DB::transaction(function () use ($data, $targetSession, $level, $department, $programCodes, $byDepartment, &$batchStats) {
                $usernames = $data->pluck('username')->filter()->unique()->values()->all();
                $registrationKey = function ($username, $code, $semester) {
                    $semester = trim((string) ($semester ?? ''));
                    return (string) $username . "\0" . (string) $code . "\0" . $semester;
                };

                // Load the batch registrations once. This prevents hundreds of
                // duplicate lookup queries and ensures matching is deterministic.
                $registrations = empty($usernames)
                    ? collect()
                    : DB::table('student_course_registration')
                        ->whereIn('username', $usernames)
                        ->where('session', $targetSession)
                        ->get();
                $registrationMap = [];
                foreach ($registrations as $registration) {
                    $key = $registrationKey($registration->username, $registration->code, $registration->semester);
                    $registrationMap[$key][] = $registration;
                }

                foreach ($data as $result) {
                    $key = $registrationKey($result->username, $result->code, $result->semester);
                    $matches = $registrationMap[$key] ?? [];
                    if (count($matches) !== 1) {
                        $batchStats['unmatched']++;
                        continue;
                    }

                    $registrationStatus = trim((string) ($result->remark ?? ''));
                    if ($registrationStatus === '') {
                        $registrationStatus = strtoupper((string) $result->grade) === 'F' ? 'FAILED' : 'PASSED';
                    }

                    DB::table('student_course_registration')
                        ->where('id', $matches[0]->id)
                        ->update([
                            'total' => $result->total,
                            'grade' => $result->grade,
                            'status' => $registrationStatus,
                            'unit' => $result->unit,
                            'point' => $result->point,
                            'ugp' => $result->ugp,
                            'updated_at' => now(),
                        ]);
                    $batchStats['applied']++;
                }

                // Reconcile only courses that have an uploaded result in this
                // same session, level and academic scope. A course with no
                // result activity in the scope must remain untouched; absence
                // of an entire course result batch is not evidence of failure.
                $pendingRegistrations = empty($usernames)
                    ? collect()
                    : DB::table('student_course_registration')
                        ->whereIn('username', $usernames)
                        ->where('session', $targetSession)
                        ->where('level', $level)
                        ->where('status', 'awaiting')
                        ->where(function ($query) {
                            $query->whereNull('grade')->orWhere('grade', '');
                        })
                        ->get();

                if ($pendingRegistrations->isEmpty()) {
                    return;
                }

                $pendingCodes = $pendingRegistrations->pluck('code')->filter()->unique()->values()->all();
                $courseResultsQuery = DB::table('results')
                    ->where('session', $targetSession)
                    ->where('level', $level)
                    ->whereIn('code', $pendingCodes);
                if ($byDepartment) {
                    $courseResultsQuery->where('department', $department);
                } else {
                    $courseResultsQuery->whereIn('program', $programCodes);
                }

                $courseResults = $courseResultsQuery
                    ->select('username', 'code', 'semester')
                    ->get();
                $existingResultKeys = $courseResults->mapWithKeys(function ($result) {
                    $key = (string) $result->username . "\0" . (string) $result->code . "\0" . trim((string) ($result->semester ?? ''));
                    return [$key => true];
                });
                $coursesWithResults = $courseResults->mapWithKeys(function ($result) {
                    $key = (string) $result->code . "\0" . trim((string) ($result->semester ?? ''));
                    return [$key => true];
                });

                foreach ($pendingRegistrations as $registration) {
                    $semester = trim((string) ($registration->semester ?? ''));
                    $courseKey = (string) $registration->code . "\0" . $semester;
                    if (!$coursesWithResults->has($courseKey)) {
                        continue;
                    }

                    $resultKey = (string) $registration->username . "\0" . (string) $registration->code . "\0" . $semester;
                    if ($existingResultKeys->has($resultKey)) {
                        continue;
                    }

                    DB::table('student_course_registration')
                        ->where('id', $registration->id)
                        ->update([
                            'grade' => 'F',
                            'total' => 0,
                            'point' => 0,
                            'ugp' => 0,
                            'status' => 'FAILED',
                            'updated_at' => now(),
                        ]);
                    $batchStats['failed']++;
                }
            }, 3);
        } catch (\Throwable $exception) {
            Log::error('Failed to apply approved results batch.', [
                'session' => $targetSession,
                'faculty' => $faculty,
                'department' => $department,
                'level' => $level,
                'offset' => $offset,
                'exception' => $exception,
            ]);

            return redirect('/status')->with('error', 'The approved-result batch could not be completed. No partial changes from this batch were saved.');
        }

        $appliedTotal += $batchStats['applied'];
        $failedTotal += $batchStats['failed'];
        $unmatchedTotal += $batchStats['unmatched'];
        $processedRecords = min($offset + $data->count(), $totalRecords);
        $remainingRecords = max(0, $totalRecords - $processedRecords);

        if ($processedRecords >= $totalRecords) {
            $message = "Approved-result reconciliation completed for {$totalRecords} VC-approved result(s). {$appliedTotal} registration(s) matched; {$failedTotal} missing result registration(s) marked F; {$unmatchedTotal} result(s) had no exact registration match. Existing result records were not changed.";
            return redirect('/status')->with('success', $message);
        }

        $params = http_build_query([
            'session' => $targetSession,
            'faculty' => $faculty,
            'department' => $department,
            'levels' => $level,
            'by_department' => $byDepartment ? 1 : 0,
            'offset' => $offset + $data->count(),
            'applied_total' => $appliedTotal,
            'failed_total' => $failedTotal,
            'unmatched_total' => $unmatchedTotal,
        ]);
        $progress = (int) round(($processedRecords / $totalRecords) * 100);
        $nextUrl = url('/apply-result') . '?' . $params;

        return "
            <html>
            <head>
                <title>Applying Approved Results</title>
                <meta name='viewport' content='width=device-width, initial-scale=1'>
                <style>
                    body { font-family: Arial, sans-serif; background: #f4f7fb; color: #24344d; padding: 24px; }
                    .card { max-width: 560px; margin: 8vh auto; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 8px 30px rgba(22,40,70,.10); }
                    .bar { height: 12px; background: #e8edf5; border-radius: 999px; overflow: hidden; }
                    .bar > div { height: 100%; width: {$progress}%; background: #1677d2; border-radius: inherit; transition: width .2s ease; }
                    .muted { color: #6d7b91; font-size: .9rem; }
                    .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin: 20px 0; }
                    .summary div { background: #f7f9fc; border-radius: 10px; padding: 11px; text-align: center; }
                    .summary strong { display: block; font-size: 1.1rem; }
                    @media(max-width:520px) { body { padding: 12px; } .card { padding: 20px; } .summary { grid-template-columns: 1fr; } }
                </style>
            </head>
            <body>
                <main class='card'>
                    <h2>Applying approved results</h2>
                    <p class='muted'>The system is reconciling only VC-approved results for {$targetSession}, level {$level}.</p>
                    <p><strong>{$processedRecords} of {$totalRecords}</strong> result records processed ({$progress}%).</p>
                    <div class='bar' aria-label='Progress'><div></div></div>
                    <div class='summary'>
                        <div><strong>{$appliedTotal}</strong><span class='muted'>Matched</span></div>
                        <div><strong>{$failedTotal}</strong><span class='muted'>Marked F</span></div>
                        <div><strong>{$unmatchedTotal}</strong><span class='muted'>Unmatched</span></div>
                    </div>
                    <p class='muted'>{$remainingRecords} result records remaining. Please keep this page open.</p>
                </main>
                <script>setTimeout(function () { window.location.href = '{$nextUrl}'; }, 700);</script>
            </body>
            </html>
        ";
    }
}
