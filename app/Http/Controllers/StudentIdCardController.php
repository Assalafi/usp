<?php


namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\PortalPermission;
use App\Support\IdCardAudit;
use App\Services\ProfilePhotoProcessor;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

class StudentIdCardController extends Controller
{
    protected string $page = "student id card";
    protected string $table = "student_id_card";
    protected string $title = "STUDENT ID CARD";
    //
    //
    public function __construct(Request $req)
    {
        // Module Data
        $contents = (string) $req->segment(1);
        $contents = str_replace("create ", "", $contents);
        $contents = str_replace("upload ", "", $contents);
        $contents = str_replace("download ", "", $contents);
        $contents = str_replace("update ", "", $contents);
        $contents = str_replace("delete ", "", $contents);
        $this->page = 'student id card';
        $this->table = str_replace(" ", "_", $this->page);
        $this->title = strtoupper($this->page);
    }

    public function index(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $data['idCardFaculties'] = DB::table('faculty')
            ->where('status', '1')
            ->select('code', 'title')
            ->orderBy('title')
            ->get();
        $data['idCardSessions'] = DB::table('session')
            ->select('title', 'status')
            ->orderByDesc('title')
            ->get();
        $data['idCardCurrentSession'] = DB::table('session')->where('status', '1')->value('title');
        $data['page'] = $this->page;
        $data['title'] = 'STUDENT ID CARD';

        return view('main', $data);
    }

    /** Return the live, payment-backed ID-card queue for the management page. */
    public function data(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }

        try {
            // Keep the summary independent of the active table tab. The tab
            // controls which rows are listed; the cards must always describe
            // every eligible record for the selected academic filters.
            $status = (string) $request->input('status', 'awaiting');
            $baseRecords = $status === 'collected' ? null : $this->eligibleRecordsQuery($request, false);
            // Collection history is an audit trail. Read it directly from the
            // generation ledger so it remains fast and visible even if a
            // student's payment eligibility changes after the card was issued.
            $records = $status === 'collected' ? $this->collectedRecordsQuery($request) : clone $baseRecords;
            if ($status === 'awaiting') {
                $records->where(function ($query): void {
                    $query->whereNull('g.id')->orWhereNull('g.verification_status')->orWhere('g.verification_status', 'pending');
                });
            } elseif ($status === 'verified') {
                $records->where('g.verification_status', 'verified')->where(function ($query): void {
                    $query->whereNull('g.approval_status')->orWhere('g.approval_status', 'pending');
                });
            } elseif ($status === 'approved') {
                $records->where('g.approval_status', 'approved')->whereNull('g.generated_at');
            } elseif ($status === 'rejected') {
                $records->where(function ($query): void {
                    $query->where('g.verification_status', 'rejected')->orWhere('g.approval_status', 'rejected');
                });
            } elseif ($status === 'generated') {
                $records->whereNotNull('g.generated_at')->whereNull('g.collected_at');
            } elseif ($status === 'collected') {
                $records->whereNotNull('g.collected_at');
            } elseif ($status === 'issues') {
                $records->whereNotNull('oi.issue_id');
            }
            $queueVersion = (int) Cache::get('student-id-card:queue-version', 1);
            $filterKey = collect($request->query())->except(['page', 'per_page', 'status'])->merge(['queue_version' => $queueVersion])->sortKeys()->toJson();
            if ($status === 'collected') {
                // This tab is a handout log. Its request should not depend on
                // recalculating payment eligibility or the full queue summary.
                $collected = Cache::remember('student-id-card:collected-count:' . md5($filterKey), now()->addSeconds(60), function () use ($records) {
                    return (clone $records)->count();
                });
                $total = $generated = $paid = $covered = $issueCount = 0;
                $filteredTotal = $collected;
            } else {
                $summaryRow = Cache::remember('student-id-card:summary:' . md5($filterKey), now()->addSeconds(60), function () use ($baseRecords) {
                    return (clone $baseRecords)
                        ->select([])
                        ->selectRaw("COUNT(*) as total, SUM(CASE WHEN eligible.source = 'id_card' THEN 1 ELSE 0 END) as paid_count, SUM(CASE WHEN eligible.source = 'school_fee' THEN 1 ELSE 0 END) as covered_count, SUM(CASE WHEN g.generated_at IS NOT NULL THEN 1 ELSE 0 END) as generated_count, SUM(CASE WHEN g.verification_status = 'verified' AND COALESCE(g.approval_status, 'pending') = 'pending' THEN 1 ELSE 0 END) as verified_count, SUM(CASE WHEN g.approval_status = 'approved' AND g.generated_at IS NULL THEN 1 ELSE 0 END) as approved_count, SUM(CASE WHEN g.verification_status = 'rejected' OR g.approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected_count, SUM(CASE WHEN COALESCE(g.verification_status, 'pending') = 'pending' THEN 1 ELSE 0 END) as verification_pending_count, SUM(CASE WHEN oi.issue_id IS NOT NULL THEN 1 ELSE 0 END) as issue_count")
                        ->first();
                });
                $total = (int) ($summaryRow->total ?? 0);
                $generated = (int) ($summaryRow->generated_count ?? 0);
                $collected = Cache::remember('student-id-card:collected-count:' . md5($filterKey), now()->addSeconds(60), function () use ($request) {
                    return $this->collectedRecordsQuery($request)->count();
                });
                $paid = (int) ($summaryRow->paid_count ?? 0);
                $covered = (int) ($summaryRow->covered_count ?? 0);
                $verified = (int) ($summaryRow->verified_count ?? 0);
                $approved = (int) ($summaryRow->approved_count ?? 0);
                $rejected = (int) ($summaryRow->rejected_count ?? 0);
                $issueCount = (int) ($summaryRow->issue_count ?? 0);
                $filteredTotal = Cache::remember('student-id-card:filtered-count:' . md5($filterKey . ':' . $status), now()->addSeconds(60), function () use ($records) {
                    return (clone $records)->count();
                });
            }

            $perPage = max(10, min(100, (int) $request->input('per_page', 25)));
            $page = max(1, (int) $request->input('page', 1));
            $rows = Cache::remember('student-id-card:rows:' . md5($filterKey . ':' . $status . ':' . $page . ':' . $perPage), now()->addSeconds(60), function () use ($records, $page, $perPage) {
                return (clone $records)
                    ->orderByRaw('generation_generated_at IS NULL DESC')
                    ->orderByDesc('paid_at')
                    ->orderBy('fullname')
                    ->forPage($page, $perPage)
                    ->get();
            });

            $payload = $rows->map(function ($row) {
                return [
                    'student_id' => (int) $row->student_id,
                    'session' => (string) $row->session,
                    'username' => (string) ($row->username ?: 'Not assigned'),
                    'fullname' => (string) ($row->fullname ?: 'Student'),
                    'faculty' => (string) ($row->faculty_title ?: ($row->faculty ?: 'Not recorded')),
                    'department' => (string) ($row->department_title ?: ($row->department ?: 'Not recorded')),
                    'program' => (string) ($row->program_title ?: ($row->program ?: 'Not recorded')),
                    'level' => (string) ($row->level ?: 'Not recorded'),
                    'phone' => (string) ($row->contact_phone ?: $row->home_phone ?: 'Not recorded'),
                    'source' => $row->source === 'school_fee' ? 'Current-session school-fee coverage' : 'ID-card payment',
                    'source_key' => $row->source,
                    'paid_at' => $row->paid_at ? (string) $row->paid_at : null,
                    'payment_id' => $row->payment_id ? (int) $row->payment_id : null,
                    'generated_at' => $row->generation_generated_at ? (string) $row->generation_generated_at : null,
                    'generated' => (bool) $row->generation_generated_at,
                    'verification_status' => (string) ($row->verification_status ?: 'pending'),
                    'verification_comment' => $row->verification_comment ? (string) $row->verification_comment : null,
                    'approval_status' => (string) ($row->approval_status ?: 'pending'),
                    'approval_comment' => $row->approval_comment ? (string) $row->approval_comment : null,
                    'workflow_status' => $this->workflowStatus($row),
                    'can_verify' => $this->allowsAction('verify') && !$row->generation_generated_at && (string) ($row->verification_status ?: 'pending') === 'pending',
                    'can_approve' => $this->allowsAction('approve') && !$row->generation_generated_at && (string) $row->verification_status === 'verified' && (string) ($row->approval_status ?: 'pending') === 'pending',
                    'can_generate' => $this->allowsAction('idcard') && !$row->generation_generated_at && (string) ($row->verification_status ?: 'pending') === 'verified' && (string) ($row->approval_status ?: 'pending') === 'approved' && !$row->issue_id && $this->studentMediaReady($row),
                    'collected_at' => $row->generation_collected_at ? (string) $row->generation_collected_at : null,
                    'collected' => (bool) $row->generation_collected_at,
                    'collected_by' => $row->generation_collected_by ? (string) $row->generation_collected_by : null,
                    'has_issue' => (bool) $row->issue_id,
                    'issue_description' => $row->issue_description ? (string) $row->issue_description : null,
                    'media_ready' => $this->studentMediaReady($row),
                    'missing_media' => $this->missingStudentMedia($row),
                    'preview_url' => url('/student-id-card/preview/' . (int) $row->student_id),
                    'card_url' => url('/id card/' . (int) $row->student_id),
                ];
            })->values();

            return response()->json([
                'rows' => $payload,
                'summary' => $status === 'collected' ? ['collected' => $collected] : [
                    'total' => $total,
                    'generated' => $generated,
                    'awaiting' => max(0, $total - $generated),
                    'collected' => $collected,
                    'ready_for_collection' => max(0, $generated - $collected),
                    'paid' => $paid,
                    'school_fee_covered' => $covered,
                    'issues' => $issueCount,
                    'verified' => $verified,
                    'approved' => $approved,
                    'rejected' => $rejected,
                    'verification_pending' => (int) ($summaryRow->verification_pending_count ?? 0),
                ],
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $filteredTotal,
                    'last_page' => max(1, (int) ceil($filteredTotal / $perPage)),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Student ID-card queue failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'The ID-card list could not be loaded. Please try again.'], 500);
        }
    }

    /**
     * Return the payment-backed queue totals used by executive summaries.
     * This deliberately reuses the card centre's eligibility rules so the
     * awaiting-production figure cannot drift from the operational queue.
     */
    public function summaryCounts(Request $request): array
    {
        $row = $this->eligibleRecordsQuery($request, false)
            ->select([])
            // `generated` is reserved by MySQL for generated columns. Use
            // explicit count aliases so the executive summary works on both
            // strict and non-strict MySQL configurations.
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN g.generated_at IS NOT NULL THEN 1 ELSE 0 END) as generated_count, SUM(CASE WHEN g.collected_at IS NOT NULL THEN 1 ELSE 0 END) as collected_count')
            ->first();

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

    public function options(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }

        $departments = DB::table('department')
            ->when($request->filled('faculty') && $request->faculty !== 'all', fn ($q) => $q->where('faculty', $request->faculty))
            ->select('code', 'title')->orderBy('title')->get();
        $programs = DB::table('program')
            ->when($request->filled('faculty') && $request->faculty !== 'all', fn ($q) => $q->where('faculty', $request->faculty))
            ->when($request->filled('department') && $request->department !== 'all', fn ($q) => $q->where('department', $request->department))
            ->select('code', 'title')->orderBy('title')->get();

        return response()->json(['departments' => $departments, 'programs' => $programs]);
    }

    public function preview(int $id)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }

        $student = Student::query()->whereKey($id)->first();
        if (!$student) {
            return response()->json(['message' => 'Student record was not found.'], 404);
        }

        $openIssue = DB::table('student_id_card_issues')
            ->where('student_id', $student->id)
            ->where('status', 'open')
            ->latest('id')
            ->first(['id', 'session', 'description', 'created_at']);
        $media = $this->studentMedia($student);

        return response()->json([
            'student' => [
                'id' => (int) $student->id,
                'name' => $student->fullname ?: 'Student',
                'username' => $student->username ?: $student->id_no ?: 'Not assigned',
                'faculty' => DB::table('faculty')->where('code', $student->faculty)->value('title') ?: ($student->faculty ?: 'Not recorded'),
                'department' => DB::table('department')->where('code', $student->department)->value('title') ?: ($student->department ?: 'Not recorded'),
                'program' => DB::table('program')->where('code', $student->program)->value('title') ?: ($student->program ?: 'Not recorded'),
                'level' => $student->level ?: 'Not recorded',
                'phone' => $student->contact_phone ?: $student->home_phone ?: 'Not recorded',
                'state' => $student->state_origin ?: 'Not recorded',
                'nationality' => $student->country ?: 'Not recorded',
                'emergency_contact' => $student->kin_name ?: 'Not recorded',
                'emergency_phone' => $student->kin_phone ?: 'Not recorded',
                'picture_url' => $student->picture
                    ? asset('storage/picture/' . ltrim((string) $student->picture, '/'))
                    : asset('storage/picture/default.jpg'),
                'default_picture_url' => asset('storage/picture/default.jpg'),
                'signature_url' => $student->signiture
                    ? asset('storage/signature/' . ltrim((string) $student->signiture, '/'))
                    : ($student->passport_sign
                        ? asset('storage/passport_sign/' . ltrim((string) $student->passport_sign, '/'))
                        : null),
                'media_ready' => $media['ready'],
                'missing_media' => $media['missing'],
                'issue' => $openIssue ? [
                    'id' => (int) $openIssue->id,
                    'session' => $openIssue->session,
                    'description' => $openIssue->description,
                    'created_at' => (string) $openIssue->created_at,
                ] : null,
            ],
        ]);
    }

    /** Process an ID-card photo with the same preparation used by student profile editing. */
    public function previewMediaPhoto(Request $request, ProfilePhotoProcessor $photoProcessor)
    {
        if (!session()->has('log')) return response()->json(['message' => 'Please sign in again.'], 401);
        abort_unless($this->allowsAction('media'), 403, 'You do not have permission to update student ID-card documents.');
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'picture' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
        ]);
        if ($validator->fails()) return response()->json(['message' => $validator->errors()->first()], 422);
        $student = Student::query()->find((int) $request->student_id);
        if (!$student) return response()->json(['message' => 'Student record was not found.'], 404);
        try {
            $disk = Storage::disk('public');
            $path = $photoProcessor->process($request->file('picture'), 'picture/previews');
            $preview = 'data:image/jpeg;base64,' . base64_encode($disk->get($path));
            $disk->delete($path);
            return response()->json(['preview' => $preview, 'message' => 'Photo prepared successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->validator->errors()->first() ?: 'The photo could not be prepared.'], 422);
        } catch (\Throwable $e) {
            Log::error('ID-card photo preview failed', ['student_id' => $student->id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'The photo could not be prepared. Please choose a clear, front-facing photo and try again.'], 422);
        }
    }

    /** Update the official photo and/or signature from the details view. */
    public function updateMedia(Request $request, ProfilePhotoProcessor $photoProcessor)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        abort_unless($this->allowsAction('media'), 403, 'You do not have permission to update student ID-card documents.');

        // The media route also serves the live photo preview so the ID-card page
        // uses exactly the same preparation as profile editing without saving a draft.
        if ($request->boolean('preview')) {
            $processExisting = $request->boolean('process_existing');
            $previewValidator = Validator::make($request->all(), [
                'student_id' => ['required', 'integer'],
                'picture' => [$processExisting ? 'nullable' : 'required', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            ]);
            if ($previewValidator->fails()) {
                return response()->json(['message' => $previewValidator->errors()->first()], 422);
            }
            $student = Student::query()->find((int) $request->student_id);
            if (!$student) {
                return response()->json(['message' => 'Student record was not found.'], 404);
            }
            try {
                $disk = Storage::disk('public');
                $path = $processExisting
                    ? $photoProcessor->processStored($student->picture, 'picture/previews')
                    : $photoProcessor->process($request->file('picture'), 'picture/previews');
                $preview = 'data:image/jpeg;base64,' . base64_encode($disk->get($path));
                $disk->delete($path);
                return response()->json(['preview' => $preview, 'message' => $processExisting
                    ? 'The current photo was prepared. Save the update to replace the stored photo.'
                    : 'Photo prepared successfully.']);
            } catch (ValidationException $e) {
                return response()->json(['message' => $e->validator->errors()->first() ?: 'The photo could not be prepared.'], 422);
            } catch (\Throwable $e) {
                Log::error('ID-card photo preview failed', ['student_id' => $student->id, 'error' => $e->getMessage()]);
                return response()->json(['message' => 'The photo could not be prepared. Please choose a clear, front-facing photo and try again.'], 422);
            }
        }

        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'picture' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'signiture' => ['nullable', 'file', 'image', 'mimes:png,jpeg,jpg', 'max:2048'],
            'process_existing' => ['nullable', 'boolean'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        if (!$request->hasFile('picture') && !$request->hasFile('signiture') && !$request->boolean('process_existing')) {
            return response()->json(['message' => 'Choose a photo, a signature, or both before saving.'], 422);
        }

        $student = Student::query()->find((int) $request->student_id);
        if (!$student) {
            return response()->json(['message' => 'Student record was not found.'], 404);
        }

        try {
            DB::transaction(function () use ($request, $student, $photoProcessor): void {
                $updates = [];
                if ($request->hasFile('picture') || $request->boolean('process_existing')) {
                    // Use the same face/background preparation as student profile editing.
                    $processedPath = $request->hasFile('picture')
                        ? $photoProcessor->process($request->file('picture'), 'picture/processed')
                        : $photoProcessor->processStored($student->picture, 'picture/processed');
                    $updates['picture'] = preg_replace('/^picture\\//', '', $processedPath);
                    $updates['profile_photo_updated_at'] = now();
                }
                if ($request->hasFile('signiture')) {
                    $name = $student->id . '_' . Str::uuid() . '.' . strtolower($request->file('signiture')->getClientOriginalExtension());
                    if (!$request->file('signiture')->storeAs('signature', $name, 'public')) {
                        throw new \RuntimeException('The student signature could not be saved.');
                    }
                    $updates['signiture'] = $name;
                }
                Student::whereKey($student->id)->update($updates);
            });
            IdCardAudit::record('documents_updated', 'student', $student->id, ['student_number' => (string) $student->id_no, 'photo_changed' => $request->hasFile('picture') || $request->boolean('process_existing'), 'signature_changed' => $request->hasFile('signiture')]);
            $this->bumpQueueVersion();
            return response()->json(['message' => 'Student document(s) updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->validator->errors()->first() ?: 'The document update could not be saved.'], 422);
        } catch (\Throwable $e) {
            Log::error('Student ID-card media update failed', ['student_id' => $student->id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'The document update could not be saved. Please try again.'], 422);
        }
    }

    /** Record a review issue against a student ID-card record. */
    public function markIssue(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        abort_unless($this->allowsAction('issue'), 403, 'You do not have permission to record ID-card issues.');
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'session' => ['nullable', 'string', 'max:30'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $student = Student::query()->find((int) $request->student_id);
        if (!$student) {
            return response()->json(['message' => 'Student record was not found.'], 404);
        }
        $issueId = DB::table('student_id_card_issues')->insertGetId([
            'student_id' => $student->id,
            'username' => $student->username,
            'session' => $request->input('session') ?: DB::table('session')->where('status', '1')->value('title'),
            'description' => trim((string) $request->input('description')),
            'status' => 'open',
            'reported_by' => session('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        IdCardAudit::record('issue_recorded', 'student', $student->id, ['issue_id' => $issueId, 'description' => trim((string) $request->input('description'))]);
        $this->bumpQueueVersion();
        return response()->json(['message' => 'The ID-card issue was recorded.']);
    }

    /** Close an issue after the correction has been reviewed. */
    public function resolveIssue(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        abort_unless($this->allowsAction('resolve_issue'), 403, 'You do not have permission to resolve ID-card issues.');
        $validator = Validator::make($request->all(), ['issue_id' => ['required', 'integer']]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $updated = DB::table('student_id_card_issues')
            ->where('id', (int) $request->issue_id)
            ->where('status', 'open')
            ->update(['status' => 'resolved', 'resolved_by' => session('id'), 'resolved_at' => now(), 'updated_at' => now()]);
        if (!$updated) {
            return response()->json(['message' => 'The issue is already resolved or could not be found.'], 404);
        }
        IdCardAudit::record('issue_resolved', 'student_issue', (int) $request->issue_id);
        $this->bumpQueueVersion();
        return response()->json(['message' => 'The ID-card issue was resolved.']);
    }

    /** Return open ID-card issues for the dedicated issues tab. */
    public function issues(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        $query = DB::table('student_id_card_issues as i')
            ->join('students as s', 's.id', '=', 'i.student_id')
            ->leftJoin('faculty as f', 'f.code', '=', 's.faculty')
            ->leftJoin('department as d', 'd.code', '=', 's.department')
            ->leftJoin('program as p', 'p.code', '=', 's.program')
            ->where('i.status', 'open')
            ->when($request->filled('session') && $request->session !== 'all', fn ($q) => $q->where('i.session', $request->session))
            ->when($request->filled('faculty') && $request->faculty !== 'all', fn ($q) => $q->where('s.faculty', $request->faculty))
            ->when($request->filled('department') && $request->department !== 'all', fn ($q) => $q->where('s.department', $request->department))
            ->when($request->filled('program') && $request->program !== 'all', fn ($q) => $q->where('s.program', $request->program))
            ->when($request->filled('level') && $request->level !== 'all', fn ($q) => $q->where('s.level', $request->level));
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
                $q->where('s.fullname', 'like', $like)->orWhere('s.username', 'like', $like);
            });
        }
        $perPage = max(10, min(100, (int) $request->input('per_page', 25)));
        $rows = $query->select('i.id as issue_id', 'i.session', 'i.description', 'i.created_at as issue_created_at', 's.id as student_id', 's.username', 's.fullname', 'f.title as faculty', 'd.title as department', 'p.title as program', 's.level')
            ->orderByDesc('i.created_at')->paginate($perPage);
        return response()->json($rows);
    }

    /**
     * Return the current workflow status for a student's paid ID-card request.
     * This is intentionally a small array so the dashboard and payment page
     * can present the same status without exposing an admin queue endpoint.
     */
    public function studentStatusForUser($userId, ?string $session = null): ?array
    {
        if (!Schema::hasTable('student_id_card_generations')) {
            return null;
        }

        $student = Student::query()->where('user_id', $userId)->first();
        // Former students may legitimately have no generated ID number yet.
        // They must still be able to track a paid card request, including its
        // review comments and resubmission state. ID-number validation remains
        // enforced by the review and generation actions themselves.
        if (!$student) {
            return null;
        }

        $currentSession = (string) (DB::table('session')->where('status', '1')->value('title') ?: '');

        // A card remains an active student request until it is collected. Do
        // not restrict this lookup to the current academic session: students
        // may still need to collect a card generated or reviewed in an older
        // session. The latest active generation is the authoritative record.
        $generation = DB::table('student_id_card_generations')
            ->where('student_id', $student->id)
            ->whereNull('collected_at')
            ->when($session, fn ($query) => $query->where('session', $session))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        // If a payment exists but its generation row has not been created yet,
        // use that payment as the pending request. Skip payments whose card was
        // already collected so a completed request does not reappear.
        $payment = null;
        $paidInvoices = DB::table('invoices')
            ->where('username', $userId)
            ->where('description', 'ID CARDS')
            ->where('status', 'Paid')
            ->when($session, fn ($query) => $query->where('session', $session))
            ->orderByDesc('updated_at')->orderByDesc('id')->get();

        if ($generation) {
            $payment = $paidInvoices->first(function ($invoice) use ($generation) {
                return ($generation->invoice_id && (int) $invoice->id === (int) $generation->invoice_id)
                    || (string) $invoice->session === (string) $generation->session;
            });
        } else {
            foreach ($paidInvoices as $invoice) {
                $invoiceGeneration = DB::table('student_id_card_generations')
                    ->where('student_id', $student->id)
                    ->where('session', (string) $invoice->session)
                    ->first();
                if (!$invoiceGeneration || !$invoiceGeneration->collected_at) {
                    $payment = $invoice;
                    $generation = $invoiceGeneration;
                    break;
                }
            }
        }

        // New students are covered by the current-session school-fee payment.
        // This is intentionally limited to the current entry session; unlike
        // paid ID-card requests, old school-fee coverage is not a new-card
        // entitlement.
        $covered = !$payment && !$generation && $currentSession !== ''
            && (string) $student->session_of_entry === $currentSession
            && DB::table('invoices')->where('username', $userId)
                ->where('serviceTypeId', '365039916')->where('session', $currentSession)
                ->where('status', 'Paid')->exists();

        if (!$payment && !$generation && !$covered) {
            return null;
        }

        $requestSession = (string) ($generation->session ?? $payment->session ?? $currentSession);
        if (!$generation && $requestSession !== '') {
            $generation = DB::table('student_id_card_generations')
                ->where('student_id', $student->id)->where('session', $requestSession)->first();
        }
        $verification = (string) ($generation->verification_status ?? 'pending');
        $approval = (string) ($generation->approval_status ?? 'pending');
        if ($generation && $generation->generated_at) {
            $stage = $generation->collected_at ? 'collected' : 'ready';
            $label = $generation->collected_at ? 'Collected' : 'Ready for collection';
        } elseif ($verification === 'rejected' || $approval === 'rejected') {
            $stage = 'rejected';
            $label = 'Action required';
        } elseif ($approval === 'approved') {
            $stage = 'approved';
            $label = 'Approved — awaiting production';
        } elseif ($verification === 'verified') {
            $stage = 'verified';
            $label = 'Verified — awaiting approval';
        } else {
            $stage = 'awaiting';
            $label = 'Awaiting verification';
        }

        $comment = $approval === 'rejected'
            ? ($generation->approval_comment ?? null)
            : ($generation->verification_comment ?? null);

        return [
            'student_id' => (int) $student->id,
            'session' => $requestSession,
            'stage' => $stage,
            'label' => $label,
            'comment' => $comment ? (string) $comment : null,
            'can_resubmit' => $stage === 'rejected',
            'payment_reference' => $payment?->rrr,
            'paid_at' => $payment?->updated_at,
            'verification_status' => $verification,
            'approval_status' => $approval,
        ];
    }

    public function studentStatus(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Student') {
            return response()->json(['message' => 'Please sign in as a student.'], 403);
        }
        return response()->json(['status' => $this->studentStatusForUser(session('id'), $request->input('session'))]);
    }

    private function workflowStatus($row): string
    {
        if ($row->generation_generated_at) {
            return $row->generation_collected_at ? 'collected' : 'ready';
        }
        if (($row->verification_status ?? 'pending') === 'rejected' || ($row->approval_status ?? 'pending') === 'rejected') return 'rejected';
        if (($row->approval_status ?? 'pending') === 'approved') return 'approved';
        if (($row->verification_status ?? 'pending') === 'verified') return 'verified';
        return 'awaiting';
    }

    /** Verify or reject a paid student card before production. */
    public function review(Request $request, string $stage)
    {
        if (!session()->has('log')) return response()->json(['message' => 'Please sign in again.'], 401);
        $stage = strtolower(trim($stage));
        abort_unless(in_array($stage, ['verify', 'approve'], true), 404);
        abort_unless($this->allowsAction($stage), 403, 'You do not have permission to review ID-card production.');

        $decisionRule = $stage === 'verify' ? 'verified,rejected' : 'approved,rejected';
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'session' => ['required', 'string', 'max:30'],
            'decision' => ['required', 'in:' . $decisionRule],
            'comment' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected'],
        ]);
        if ($validator->fails()) return response()->json(['message' => $validator->errors()->first()], 422);

        try {
            $result = DB::transaction(function () use ($request, $stage): array {
                $student = Student::query()->whereKey((int) $request->student_id)->lockForUpdate()->first();
                if (!$student) throw new \RuntimeException('Student record was not found.');
                if (!trim((string) $student->id_no) || trim((string) $student->id_no) === '0') throw new \RuntimeException('A student ID number must be assigned before card review.');
                $session = (string) $request->session;
                $payment = DB::table('invoices')->where('username', $student->user_id)
                    ->where('description', 'ID CARDS')->where('status', 'Paid')->where('session', $session)
                    ->orderByDesc('updated_at')->orderByDesc('id')->first();
                $current = (string) (DB::table('session')->where('status', '1')->value('title') ?: '');
                $covered = !$payment && $current !== '' && $session === $current
                    && (string) $student->session_of_entry === $current
                    && DB::table('invoices')->where('username', $student->user_id)->where('serviceTypeId', '365039916')
                        ->where('session', $current)->where('status', 'Paid')->exists();
                if (!$payment && !$covered) throw new \RuntimeException('A confirmed ID-card payment is required before review.');

                $existing = DB::table('student_id_card_generations')->where('student_id', $student->id)->where('session', $session)->lockForUpdate()->first();
                if ($existing && $existing->generated_at) throw new \RuntimeException('This card has already been generated.');
                if ($stage === 'verify' && $existing && (string) ($existing->verification_status ?: 'pending') !== 'pending') {
                    throw new \RuntimeException('This card has already been reviewed. The student must submit the requested corrections before it can be reviewed again.');
                }
                if ($stage === 'approve' && (!$existing || (string) $existing->verification_status !== 'verified')) {
                    throw new \RuntimeException('Verify the card documents before approving production.');
                }
                if ($stage === 'approve' && (string) ($existing->approval_status ?: 'pending') !== 'pending') {
                    throw new \RuntimeException('This card has already been reviewed. The student must submit the requested corrections before it can be reviewed again.');
                }

                $decision = (string) $request->decision;
                $values = [
                    'username' => $student->username,
                    'source' => $payment ? 'id_card' : 'school_fee',
                    'invoice_id' => $payment?->id,
                    'updated_at' => now(),
                ];
                if ($stage === 'verify') {
                    $values += [
                        'verification_status' => $decision,
                        'verification_comment' => $decision === 'rejected' ? trim((string) $request->comment) : null,
                        'verified_by' => session('id'),
                        'verified_at' => now(),
                        'approval_status' => 'pending',
                        'approval_comment' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                    ];
                } else {
                    $values += [
                        'approval_status' => $decision,
                        'approval_comment' => $decision === 'rejected' ? trim((string) $request->comment) : null,
                        'approved_by' => session('id'),
                        'approved_at' => now(),
                    ];
                }
                DB::table('student_id_card_generations')->updateOrInsert(
                    ['student_id' => $student->id, 'session' => $session],
                    $values + ['created_at' => $existing->created_at ?? now()]
                );
                return ['student_id' => $student->id, 'session' => $session, 'decision' => $decision];
            });
            $this->bumpQueueVersion();
            IdCardAudit::record($stage . '_' . $result['decision'], 'student', $result['student_id'], ['session' => $result['session'], 'comment' => $request->input('comment')]);
            return response()->json(['message' => $result['decision'] === 'rejected' ? 'The card was returned with your correction note.' : ($stage === 'verify' ? 'The card documents were verified.' : 'The card was approved for production.'), 'result' => $result]);
        } catch (\Throwable $exception) {
            return response()->json(['message' => $exception->getMessage() ?: 'The card review could not be completed.'], 422);
        }
    }

    /** Return a rejected paid request to the administrator's verification queue. */
    public function resubmit(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Student') return response()->json(['message' => 'Please sign in as a student.'], 403);
        $student = Student::query()->where('user_id', session('id'))->first();
        if (!$student) return response()->json(['message' => 'Student record was not found.'], 404);
        $status = $this->studentStatusForUser(session('id'));
        if (!$status || !$status['can_resubmit']) return response()->json(['message' => 'There is no rejected card waiting to be resubmitted.'], 422);
        $updated = DB::table('student_id_card_generations')->where('student_id', $student->id)->where('session', $status['session'])
            ->whereNull('generated_at')->where(function ($query) {
                $query->where('verification_status', 'rejected')->orWhere('approval_status', 'rejected');
            })->update([
            'verification_status' => 'pending', 'verification_comment' => null,
            'approval_status' => 'pending', 'approval_comment' => null,
            'verified_by' => null, 'verified_at' => null, 'approved_by' => null, 'approved_at' => null,
            'resubmitted_at' => now(), 'updated_at' => now(),
        ]);
        if (!$updated) return response()->json(['message' => 'The card could not be returned to review. Please try again.'], 422);
        IdCardAudit::record('resubmitted', 'student', $student->id, ['session' => $status['session']]);
        $this->bumpQueueVersion();
        return response()->json(['message' => 'Your ID-card request has been submitted again for review.']);
    }

    public function generate(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'session' => ['required', 'string', 'max:30'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            $result = DB::transaction(function () use ($request) {
                $student = Student::query()->whereKey((int) $request->student_id)->lockForUpdate()->first();
                if (!$student) {
                    throw new \RuntimeException('Student record was not found.');
                }
                if (trim((string) $student->id_no) === '' || trim((string) $student->id_no) === '0') {
                    throw new \RuntimeException('Generation is blocked until the student has a valid ID number.');
                }

                $media = $this->studentMedia($student);
                if (!$media['ready']) {
                    throw new \RuntimeException('Generation is blocked until the student has both a profile photo and a signature. Missing: ' . implode(' and ', $media['missing']) . '.');
                }
                if (DB::table('student_id_card_issues')->where('student_id', $student->id)->where('status', 'open')->exists()) {
                    throw new \RuntimeException('Generation is blocked because this student has an open ID-card issue. Review and resolve the issue first.');
                }

                $session = (string) $request->session;
                $payment = DB::table('invoices')->where('username', $student->user_id)
                    ->where('description', 'ID CARDS')->where('status', 'Paid')->where('session', $session)
                    ->orderByDesc('updated_at')->orderByDesc('id')->first();
                $source = $payment ? 'id_card' : null;
                $currentSession = DB::table('session')->where('status', '1')->value('title');
                $schoolFeePayment = $currentSession
                    ? DB::table('invoices')
                        ->whereRaw("CONVERT(username USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_general_ci", [$student->user_id])
                        ->where('serviceTypeId', '365039916')
                        ->where('session', $currentSession)
                        ->where('status', 'Paid')
                        ->exists()
                    : false;
                if (!$payment
                    && $currentSession
                    && $session === (string) $currentSession
                    && (string) $student->session_of_entry === (string) $currentSession
                    && $schoolFeePayment) {
                    $source = 'school_fee';
                }
                if (!$source) {
                    throw new \RuntimeException('This student has no confirmed ID-card payment or current-session school-fee coverage.');
                }

                $existing = DB::table('student_id_card_generations')
                    ->where('student_id', $student->id)->where('session', $session)->first();
                if (!$existing || (string) $existing->verification_status !== 'verified' || (string) $existing->approval_status !== 'approved') {
                    throw new \RuntimeException('Generation is available only after the card documents are verified and production is approved.');
                }
                $values = [
                    'username' => $student->username,
                    'source' => $source,
                    'invoice_id' => $payment?->id,
                    'generated_by' => session('id'),
                    'generated_at' => now(),
                    // A newly printed/reprinted card must be collected again.
                    'collected_by' => null,
                    'collected_at' => null,
                    'updated_at' => now(),
                ];
                if ($existing) {
                    DB::table('student_id_card_generations')->where('id', $existing->id)->update($values);
                } else {
                    DB::table('student_id_card_generations')->insert(array_merge($values, [
                        'student_id' => $student->id,
                        'session' => $session,
                        'created_at' => now(),
                    ]));
                }

                return [
                    'student_id' => $student->id,
                    'student_name' => $student->fullname ?: 'Student',
                    'username' => $student->username ?: $student->id_no,
                    'session' => $session,
                    'source' => $source,
                    'card_url' => url('/id card/' . $student->id),
                ];
            });
            IdCardAudit::record('card_generated', 'student', $result['student_id'], ['session' => $request->session, 'source' => $result['source']]);

            $this->bumpQueueVersion();
            return response()->json(['message' => 'ID card marked as generated.', 'result' => $result]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage() ?: 'The card could not be marked as generated.'], 422);
        }
    }

    public function generateBulk(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }

        $items = collect($request->input('items', []))->filter(fn ($item) => is_array($item))->take(100)->values();
        if ($items->isEmpty()) {
            return response()->json(['message' => 'Select at least one awaiting card.'], 422);
        }

        $done = 0;
        $failed = [];
        $results = [];
        foreach ($items as $item) {
            try {
                $response = $this->generate(new Request([
                    'student_id' => $item['student_id'] ?? null,
                    'session' => $item['session'] ?? null,
                ]));
                if ($response->getStatusCode() >= 400) {
                    $body = $response->getData(true);
                    $failed[] = $body['message'] ?? 'The card could not be marked as generated.';
                } else {
                    $done++;
                    $body = $response->getData(true);
                    if (!empty($body['result'])) {
                        $results[] = $body['result'];
                    }
                }
            } catch (\Throwable $e) {
                $failed[] = $e->getMessage();
            }
        }

        return response()->json([
            'message' => $done . ' card(s) marked as generated.',
            'done' => $done,
            'failed' => $failed,
            'results' => $results,
        ]);
    }

    /** Mark one generated student card as collected by the student. */
    public function collect(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        abort_unless($this->allowsAction('collect'), 403, 'You do not have permission to record card collection.');

        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'session' => ['required', 'string', 'max:30'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $updated = DB::transaction(function () use ($request): int {
            $query = DB::table('student_id_card_generations')
                ->where('student_id', (int) $request->student_id)
                ->where('session', (string) $request->session)
                ->whereNotNull('generated_at')
                ->whereNull('collected_at');
            $row = $query->lockForUpdate()->first(['id']);
            if (!$row) {
                return 0;
            }
            return DB::table('student_id_card_generations')->where('id', $row->id)->update([
                'collected_at' => now(),
                'collected_by' => (string) (session('username') ?: session('id')),
                'updated_at' => now(),
            ]);
        });

        if (!$updated) {
            return response()->json(['message' => 'This card is either not generated yet or has already been marked as collected.'], 422);
        }
        IdCardAudit::record('card_collected', 'student', (int) $request->student_id, ['session' => (string) $request->session]);
        $this->bumpQueueVersion();
        return response()->json(['message' => 'The student card was marked as collected.']);
    }

    /** Mark several generated student cards as collected in one request. */
    public function collectBulk(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        abort_unless($this->allowsAction('collect'), 403, 'You do not have permission to record card collection.');

        $items = collect($request->input('items', []))
            ->filter(fn ($item) => is_array($item) && !empty($item['student_id']) && !empty($item['session']))
            ->take(200)->values();
        if ($items->isEmpty()) {
            return response()->json(['message' => 'Select at least one generated card.'], 422);
        }

        $done = 0;
        foreach ($items as $item) {
            $collected = (int) DB::transaction(function () use ($item): int {
                $row = DB::table('student_id_card_generations')
                    ->where('student_id', (int) $item['student_id'])
                    ->where('session', (string) $item['session'])
                    ->whereNotNull('generated_at')
                    ->whereNull('collected_at')
                    ->lockForUpdate()->first(['id']);
                if (!$row) return 0;
                return DB::table('student_id_card_generations')->where('id', $row->id)->update([
                    'collected_at' => now(),
                    'collected_by' => (string) (session('username') ?: session('id')),
                    'updated_at' => now(),
                ]);
            });
            $done += $collected;
            if ($collected > 0) IdCardAudit::record('card_collected', 'student', (int) $item['student_id'], ['session' => (string) $item['session'], 'bulk' => true]);
        }
        $this->bumpQueueVersion();
        return response()->json(['message' => $done . ' student card(s) marked as collected.', 'done' => $done]);
    }

    public function reset(Request $request)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Please sign in again.'], 401);
        }
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer'],
            'session' => ['required', 'string', 'max:30'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        DB::table('student_id_card_generations')
            ->where('student_id', (int) $request->student_id)
            ->where('session', (string) $request->session)
            ->delete();
        IdCardAudit::record('generation_record_reset', 'student', (int) $request->student_id, ['session' => (string) $request->session]);
        $this->bumpQueueVersion();
        return response()->json(['message' => 'The card was returned to the awaiting list.']);
    }

    private function bumpQueueVersion(): void
    {
        Cache::forever('student-id-card:queue-version', (int) Cache::get('student-id-card:queue-version', 1) + 1);
    }

    private function allowsAction(string $action): bool
    {
        return strtoupper((string) session('accType')) === 'ADMIN'
            || PortalPermission::allows('/student id card', $action);
    }

    private function studentMedia($student): array
    {
        $disk = Storage::disk('public');
        $picture = !empty($student->picture) && ($disk->exists('picture/' . ltrim((string) $student->picture, '/'))
            || file_exists(public_path('storage/picture/' . ltrim((string) $student->picture, '/'))));
        $signatureName = $student->signiture ?: $student->passport_sign;
        $signatureDir = $student->signiture ? 'signature/' : 'passport_sign/';
        $signature = !empty($signatureName) && ($disk->exists($signatureDir . ltrim((string) $signatureName, '/'))
            || file_exists(public_path('storage/' . $signatureDir . ltrim((string) $signatureName, '/'))));
        $missing = [];
        if (!$picture) {
            $missing[] = 'profile photo';
        }
        if (!$signature) {
            $missing[] = 'signature';
        }
        return ['ready' => $picture && $signature, 'missing' => $missing];
    }

    private function studentMediaReady($row): bool
    {
        $disk = Storage::disk('public');
        $picture = !empty($row->picture) && $disk->exists('picture/' . ltrim((string) $row->picture, '/'));
        $signatureName = $row->signiture ?: $row->passport_sign;
        $signatureDir = $row->signiture ? 'signature/' : 'passport_sign/';
        $signature = !empty($signatureName) && $disk->exists($signatureDir . ltrim((string) $signatureName, '/'));
        return $picture && $signature;
    }

    private function missingStudentMedia($row): array
    {
        $missing = [];
        if (!$this->studentMediaReady($row)) {
            $disk = Storage::disk('public');
            if (empty($row->picture) || !$disk->exists('picture/' . ltrim((string) $row->picture, '/'))) {
                $missing[] = 'profile photo';
            }
            $signatureName = $row->signiture ?: $row->passport_sign;
            $signatureDir = $row->signiture ? 'signature/' : 'passport_sign/';
            if (empty($signatureName) || !$disk->exists($signatureDir . ltrim((string) $signatureName, '/'))) {
                $missing[] = 'signature';
            }
        }
        return $missing;
    }

    private function collectedRecordsQuery(Request $request)
    {
        $currentSession = (string) (DB::table('session')->where('status', '1')->value('title') ?: '');
        $records = DB::table('student_id_card_generations as g')
            ->join('students as s', 's.id', '=', 'g.student_id')
            ->leftJoin('faculty as f', 'f.code', '=', 's.faculty')
            ->leftJoin('department as d', 'd.code', '=', 's.department')
            ->leftJoin('program as p', 'p.code', '=', 's.program')
            ->whereNotNull('g.generated_at')
            ->whereNotNull('g.collected_at')
            ->selectRaw("s.id as student_id, g.session as session, s.username as username, s.fullname as fullname,
                s.faculty as faculty, s.department as department, s.program as program, s.level as level,
                s.contact_phone as contact_phone, s.home_phone as home_phone, s.picture as picture,
                s.signiture as signiture, s.passport_sign as passport_sign, f.title as faculty_title,
                d.title as department_title, p.title as program_title,
                CASE WHEN s.school_fee = 1
                    AND CONVERT(s.session_of_entry USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(g.session USING utf8mb4) COLLATE utf8mb4_general_ci
                    AND g.session = ? THEN 'school_fee' ELSE 'id_card' END as source,
                NULL as payment_id, NULL as paid_at, g.generated_at as generation_generated_at,
                g.collected_at as generation_collected_at, g.collected_by as generation_collected_by,
                g.verification_status, g.verification_comment, g.approval_status, g.approval_comment,
                NULL as issue_id, NULL as issue_description", [$currentSession]);

        $session = (string) $request->input('session', '');
        if ($session !== '' && $session !== 'all') $records->where('g.session', $session);
        foreach (['faculty', 'department', 'program', 'level'] as $field) {
            $value = $request->input($field);
            if ($value !== null && $value !== '' && $value !== 'all') $records->where('s.' . $field, $value);
        }
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $records->where(function ($query) use ($like) {
                $query->where('s.fullname', 'like', $like)->orWhere('s.username', 'like', $like);
            });
        }
        return $records;
    }

    private function eligibleRecordsQuery(Request $request, bool $applyStatus = true)
    {
        $session = (string) $request->input('session', '');
        $selectedSession = $session !== '' && $session !== 'all' ? $session : null;
        // School-fee coverage identifies new students only in the active
        // academic session. It must never make an older-session student
        // eligible without a confirmed ID-card payment.
        $currentSession = (string) (DB::table('session')->where('status', '1')->value('title') ?: '');

        $paid = DB::table('invoices as i')
            ->join('students as s', function ($join) {
                // Legacy invoices and student accounts use different utf8mb4
                // collations. Normalize both sides so the queue works on the
                // production database without requiring a risky table rebuild.
                $join->on(
                    DB::raw('CONVERT(s.user_id USING utf8mb4) COLLATE utf8mb4_general_ci'),
                    '=',
                    DB::raw('i.username')
                );
            })
            ->leftJoin('faculty as f', 'f.code', '=', 's.faculty')
            ->leftJoin('department as d', 'd.code', '=', 's.department')
            ->leftJoin('program as p', 'p.code', '=', 's.program')
            ->whereNotNull('s.id_no')
            ->whereRaw("TRIM(COALESCE(s.id_no, '')) NOT IN ('', '0')")
            ->where('i.description', 'ID CARDS')
            ->where('i.status', 'Paid')
            ->when($selectedSession, fn ($q) => $q->where('i.session', $selectedSession))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('invoices as newer')
                    ->whereColumn('newer.username', 'i.username')
                    ->whereColumn('newer.session', 'i.session')
                    ->where('newer.description', 'ID CARDS')
                    ->where('newer.status', 'Paid')
                    ->whereColumn('newer.id', '>', 'i.id');
            })
            ->selectRaw("s.id as student_id, s.username as username, s.fullname as fullname, s.faculty as faculty, s.department as department, s.program as program, s.level as level, s.contact_phone as contact_phone, s.home_phone as home_phone, s.picture as picture, s.signiture as signiture, s.passport_sign as passport_sign, f.title as faculty_title, d.title as department_title, p.title as program_title, i.session as session, 'id_card' as source, i.id as payment_id, i.updated_at as paid_at");

        // Invoice usernames are numeric user IDs stored as text.  Comparing
        // both columns through CONVERT() caused a full cross-collation scan
        // across tens of thousands of school-fee invoices on the ID-card
        // centre.  Resolve the small invoice key set once, then let the
        // indexed students.user_id column do the filtering.
        $coverageUserIds = DB::table('invoices')
            ->where('serviceTypeId', '365039916')
            ->where('status', 'Paid')
            ->when($currentSession !== '', fn ($q) => $q->where('session', $currentSession))
            ->pluck('username')
            ->map(fn ($value) => is_numeric($value) ? (int) $value : null)
            ->filter(fn ($value) => $value !== null && $value > 0)
            ->unique()->values()->all();

        $coverageQuery = function (string $entrySession, array $paidUserIds = []) use ($coverageUserIds) {
            $query = DB::table('students as s')
                ->leftJoin('faculty as f', 'f.code', '=', 's.faculty')
                ->leftJoin('department as d', 'd.code', '=', 's.department')
                ->leftJoin('program as p', 'p.code', '=', 's.program')
                ->where('s.status', 1)
                ->whereNotNull('s.id_no')
                ->whereRaw("TRIM(COALESCE(s.id_no, '')) NOT IN ('', '0')")
                ->where('s.session_of_entry', $entrySession)
                ->selectRaw("s.id as student_id, s.username as username, s.fullname as fullname, s.faculty as faculty, s.department as department, s.program as program, s.level as level, s.contact_phone as contact_phone, s.home_phone as home_phone, s.picture as picture, s.signiture as signiture, s.passport_sign as passport_sign, f.title as faculty_title, d.title as department_title, p.title as program_title, s.session_of_entry as session, 'school_fee' as source, NULL as payment_id, NULL as paid_at");
            if ($coverageUserIds) {
                $query->whereIntegerInRaw('s.user_id', $coverageUserIds);
            } else {
                $query->whereRaw('1 = 0');
            }
            if ($paidUserIds) {
                $query->whereNotIn('s.user_id', $paidUserIds);
            }
            return $query;
        };

        if ($selectedSession) {
            // The default/current-session view is the hot path. Resolve the
            // small set of paid accounts first, then let the indexed student
            // query exclude them without a cross-collation correlated scan.
            $paidUserIds = DB::table('invoices')
                ->where('description', 'ID CARDS')->where('status', 'Paid')->where('session', $selectedSession)
                ->whereNotNull('username')->distinct()->pluck('username')
                ->map(fn ($value) => is_numeric($value) ? (int) $value : null)->filter(fn ($value) => $value !== null && $value > 0)->unique()->values()->all();
            $covered = $selectedSession === $currentSession
                ? $coverageQuery($currentSession, $paidUserIds)
                : $coverageQuery('__no_current_session_coverage__', ['__no_match__']);
        } else {
            // The all-session view still gets coverage only for new students
            // in the current session. Paid ID-card records remain available
            // from every session.
            if ($currentSession !== '') {
                $paidUserIds = DB::table('invoices')
                    ->where('description', 'ID CARDS')->where('status', 'Paid')->where('session', $currentSession)
                    ->whereNotNull('username')->distinct()->pluck('username')
                    ->map(fn ($value) => is_numeric($value) ? (int) $value : null)->filter(fn ($value) => $value !== null && $value > 0)->unique()->values()->all();
                $covered = $coverageQuery($currentSession, $paidUserIds);
            } else {
                $covered = $coverageQuery('__no_current_session_coverage__', ['__no_match__']);
            }
        }

        $union = $paid->unionAll($covered);
        $records = DB::query()->fromSub($union, 'eligible')
            ->leftJoin('student_id_card_generations as g', function ($join) {
                $join->on('g.student_id', '=', 'eligible.student_id')->on(
                    DB::raw('g.session COLLATE utf8mb4_general_ci'),
                    '=',
                    DB::raw('eligible.session COLLATE utf8mb4_general_ci')
                );
            })
            ->leftJoinSub(
                DB::table('student_id_card_issues')
                    ->where('status', 'open')
                    ->select('student_id')
                    ->selectRaw('MAX(id) as issue_id')
                    ->groupBy('student_id'),
                'oi',
                'oi.student_id', '=', 'eligible.student_id'
            )
            ->select('eligible.*', 'g.id as generation_id', 'g.generated_at as generation_generated_at', 'g.collected_at as generation_collected_at', 'g.collected_by as generation_collected_by', 'g.verification_status', 'g.verification_comment', 'g.approval_status', 'g.approval_comment', 'oi.issue_id as issue_id')
            ->addSelect(DB::raw("(SELECT issue_latest.description FROM student_id_card_issues AS issue_latest WHERE issue_latest.student_id = eligible.student_id AND issue_latest.status = 'open' ORDER BY issue_latest.id DESC LIMIT 1) AS issue_description"));

        if ($selectedSession) {
            $records->where('eligible.session', $selectedSession);
        }
        foreach (['faculty', 'department', 'program', 'level'] as $field) {
            $value = $request->input($field);
            if ($value !== null && $value !== '' && $value !== 'all') {
                $records->where('eligible.' . $field, $value);
            }
        }
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $records->where(function ($q) use ($search) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
                $q->where('eligible.fullname', 'like', $like)->orWhere('eligible.username', 'like', $like);
            });
        }
        if ($applyStatus) {
            $status = (string) $request->input('status', 'all');
            if ($status === 'awaiting') {
                $records->whereNull('g.generated_at');
            } elseif ($status === 'generated') {
                $records->whereNotNull('g.generated_at');
            }
        }

        return $records;
    }

    /**
     * Generate a print-ready, two-sided CR80 student ID card.
     *
     * Each side is a portrait ID-1 page: 53.98mm wide by 85.6mm tall.
     */
    public function download($id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        try {
            $student = Student::query()->where('id', $id)->firstOrFail();

            $isPostgraduate = Str::contains(strtoupper((string) $student->username), 'PG')
                || Str::contains(strtoupper((string) $student->faculty), '.PG');

            // Keep the established postgraduate card unchanged. The new
            // Dompdf CR80 design is intentionally for undergraduate cards only.
            if ($isPostgraduate) {
                return view('pdf/pg id card', ['id' => $id]);
            }

            $facultyTitle = DB::table('faculty')->where('code', $student->faculty)->value('title')
                ?: ($student->faculty ?: 'Not recorded');
            $programRecord = DB::table('program')
                ->where('code', $student->program)
                ->first(['title', 'duration', 'award']);
            $programTitle = $programRecord?->title ?: ($student->program ?: 'Not recorded');
            $award = trim((string) ($programRecord?->award ?? ''));
            if ($award !== '' && stripos($programTitle, $award) !== 0) {
                $programTitle = $award . ' ' . $programTitle;
            }
            $facultyTitle = preg_replace('/^FACULTY\s+OF\s+/i', '', trim($facultyTitle));

            $photoPath = $this->firstExistingPath([
                $student->picture ? public_path('storage/picture/' . $student->picture) : null,
                $student->picture ? storage_path('app/public/picture/' . $student->picture) : null,
                $student->passport_pic ? public_path('storage/passport_pic/' . $student->passport_pic) : null,
                public_path('card/default.jpg'),
            ]);

            $signaturePath = $this->firstExistingPath([
                $student->signiture ? public_path('storage/signature/' . $student->signiture) : null,
                $student->signiture ? storage_path('app/public/signature/' . $student->signiture) : null,
                $student->passport_sign ? public_path('storage/passport_sign/' . $student->passport_sign) : null,
            ]);

            $logoPath = $this->firstExistingPath([
                public_path('uploads/logo-transparent.png'),
                public_path('uploads/logo.png'),
            ]);
            $registrarSignaturePath = $this->firstExistingPath([
                public_path('card/registrar sign.png'),
            ]);

            $matric = trim((string) ($student->username ?: $student->jamb_no ?: 'Not assigned'));
            $fullName = trim((string) ($student->fullname ?: 'Student'));
            $issueDate = $this->formatCardDate($student->issue_date, now()->format('d M Y'));
            $expiryDate = $this->expiryDateForProgramme(
                $student->issue_date,
                $programRecord?->duration,
                $student->expire_date
            );
            $qrData = implode("\n", [
                'ID number: '.$matric,
                'Name: '.$fullName,
                'Programme: '.$programTitle,
                'Level: '.($student->level ?? 'Not recorded'),
                'Status: Active',
            ]);

            $options = new Options();
            $options->set([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
                'chroot' => [public_path(), storage_path()],
                'tempDir' => storage_path('app/dompdf'),
                'fontCache' => storage_path('fonts'),
                'fontDir' => storage_path('fonts'),
            ]);
            $dompdf = new Dompdf($options);
            $html = View::make('pdf.student-id-card-reference', [
                'student' => $student,
                'facultyTitle' => $facultyTitle,
                'programTitle' => $programTitle,
                'matric' => $matric,
                'fullName' => $fullName,
                'issueDate' => \Carbon\Carbon::parse($issueDate)->format('d/m/Y'),
                'expiryDate' => \Carbon\Carbon::parse($expiryDate)->format('Y'),
                'frontCorner' => $this->toDataUri(public_path('card/ug-corner-front.svg')),
                'backCorner' => $this->toDataUri(public_path('card/ug-corner-back.svg')),
                'photo' => $this->cardImage($photoPath, 27, 27),
                'signature' => $this->cardImage($signaturePath, 20, 7),
                'registrarSignature' => $this->cardImage($registrarSignaturePath, 20, 7),
                'logo' => $this->cardImage($logoPath, 14, 15),
                'watermark' => $this->cardImage($logoPath, 36, 38),
                'qrData' => $this->makeQrDataUri($qrData, $logoPath),
                'nameText' => $this->fitCardText($dompdf, $fullName, 50.5, 2, 7.2, 5),
                'matricText' => $this->fitCardText($dompdf, $matric, 36, 1, 8, 5),
                'programText' => $this->fitCardText($dompdf, $programTitle, 36.5, 2, 6.1, 4),
                'facultyText' => $this->fitCardText($dompdf, $facultyTitle, 36.5, 2, 6.1, 4),
                'stateText' => $this->fitCardText($dompdf, $student->state_origin ?: 'Not recorded', 36.5, 1, 6.1, 4),
                'nationalityText' => $this->fitCardText($dompdf, $student->country ?: 'Not recorded', 36.5, 1, 6.1, 4),
                'kinText' => $this->fitCardText($dompdf, $student->kin_name ?: 'Not recorded', 30.5, 2, 6.4, 4.2),
                'kinPhoneText' => $this->fitCardText($dompdf, $student->kin_phone ?: 'Not recorded', 30.5, 1, 6.4, 4.2),
            ])->render();

            $dompdf->loadHtml($html, 'UTF-8');
            // ISO ID-1, portrait. Values are PDF points (72 points per inch).
            $dompdf->setPaper([0, 0, 153.014173, 242.645669], 'portrait');
            $dompdf->render();

            $safeName = Str::slug($matric ?: 'student');
            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="student-id-card-' . $safeName . '.pdf"',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            Log::error('Student ID card PDF generation failed', [
                'student_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'The student ID card could not be generated right now.');
        }
    }

    private function firstExistingPath(array $paths): string
    {
        foreach ($paths as $path) {
            if ($path && is_file($path) && is_readable($path) && @getimagesize($path)) {
                return $path;
            }
        }

        return '';
    }

    /** Explicit dimensions preserve image proportions in Dompdf (no object-fit). */
    private function cardImage(string $path, float $boxWidth, float $boxHeight): array
    {
        $size = $path !== '' ? @getimagesize($path) : false;
        if (!$size || !$size[0] || !$size[1]) {
            return ['src' => '', 'width' => 0, 'height' => 0, 'left' => 0, 'top' => 0];
        }

        $scale = min($boxWidth / $size[0], $boxHeight / $size[1]);
        $width = $size[0] * $scale;
        $height = $size[1] * $scale;

        return [
            'src' => $this->toDataUri($path),
            'width' => round($width, 3),
            'height' => round($height, 3),
            'left' => round(($boxWidth - $width) / 2, 3),
            'top' => round(($boxHeight - $height) / 2, 3),
        ];
    }

    /** Fit complete values to reserved lines using the actual PDF font metrics. */
    private function fitCardText(Dompdf $pdf, string $text, float $widthMm, int $maxLines, float $maximum, float $minimum): array
    {
        $text = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $text)));
        $metrics = $pdf->getFontMetrics();
        $font = $metrics->getFont('DejaVu Sans', 'bold');
        $width = $widthMm * 72 / 25.4;

        for ($size = $maximum; $size >= $minimum - 0.01; $size -= 0.2) {
            $lines = [];
            $line = '';
            foreach (explode(' ', $text) as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;
                if ($line !== '' && $metrics->getTextWidth($candidate, $font, $size) > $width) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $candidate;
                }
            }
            $lines[] = $line;
            $widest = max(array_map(fn ($value) => $metrics->getTextWidth($value, $font, $size), $lines));
            if (count($lines) <= $maxLines && $widest <= $width) {
                return ['text' => implode("\n", $lines), 'size' => round($size, 2)];
            }
        }

        // Do not silently clip or omit unusually long official record values.
        throw new \RuntimeException('An ID-card field is too long to print legibly. Please review the student record.');
    }

    private function toDataUri(string $path): string
    {
        if ($path === '' || !is_file($path)) {
            return '';
        }

        $mime = function_exists('mime_content_type') ? mime_content_type($path) : null;
        $mime = $mime ?: ('image/' . strtolower(pathinfo($path, PATHINFO_EXTENSION)));

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    private function makeQrDataUri(string $value, string $logoPath = ''): string
    {
        if ($value === '') {
            return '';
        }

        try {
            $matrix = \chillerlan\QRCode\Data\QRMatrix::class;
            // Deep university navy keeps strong print contrast and remains easy to scan.
            $blue = [15, 39, 79];
            $options = new \chillerlan\QRCode\QROptions([
                'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
                'eccLevel' => \chillerlan\QRCode\Common\EccLevel::H,
                'scale' => 20,
                'quietzoneSize' => 4,
                'drawCircularModules' => true,
                'circleRadius' => 0.42,
                'keepAsSquare' => [
                    $matrix::M_FINDER, $matrix::M_FINDER_DARK, $matrix::M_FINDER_DOT,
                    $matrix::M_SEPARATOR, $matrix::M_SEPARATOR_DARK,
                    $matrix::M_ALIGNMENT, $matrix::M_ALIGNMENT_DARK,
                ],
                'moduleValues' => [
                    $matrix::M_DARKMODULE => $blue,
                    $matrix::M_DATA_DARK => $blue,
                    $matrix::M_FINDER_DARK => $blue,
                    $matrix::M_SEPARATOR_DARK => $blue,
                    $matrix::M_ALIGNMENT_DARK => $blue,
                    $matrix::M_TIMING_DARK => $blue,
                    $matrix::M_FORMAT_DARK => $blue,
                    $matrix::M_VERSION_DARK => $blue,
                    $matrix::M_QUIETZONE_DARK => $blue,
                    $matrix::M_LOGO_DARK => $blue,
                    $matrix::M_FINDER_DOT => $blue,
                ],
                'addLogoSpace' => $logoPath !== '',
                'logoSpaceWidth' => 11,
            ]);

            $qrDataUri = (new \chillerlan\QRCode\QRCode($options))->render($value);
            $encoded = preg_replace('/^data:image\/png;base64,/', '', $qrDataUri);
            $qrBytes = base64_decode((string) $encoded, true);
            $qrImage = $qrBytes !== false ? @imagecreatefromstring($qrBytes) : false;
            if (!$qrImage) {
                return $qrDataUri;
            }

            try {
                if ($logoPath !== '' && is_file($logoPath) && is_readable($logoPath)) {
                    $logoBytes = @file_get_contents($logoPath);
                    $logoImage = $logoBytes !== false ? @imagecreatefromstring($logoBytes) : false;
                    if ($logoImage) {
                        $qrWidth = imagesx($qrImage);
                        $qrHeight = imagesy($qrImage);
                        $badgeSize = max(1, (int) floor(min($qrWidth, $qrHeight) * 0.27));
                        $badgeLeft = (int) floor(($qrWidth - $badgeSize) / 2);
                        $badgeTop = (int) floor(($qrHeight - $badgeSize) / 2);
                        $white = imagecolorallocate($qrImage, 255, 255, 255);
                        imagefilledrectangle($qrImage, $badgeLeft, $badgeTop, $badgeLeft + $badgeSize - 1, $badgeTop + $badgeSize - 1, $white);

                        $maxLogoSide = max(1, (int) floor($badgeSize * 0.68));
                        $logoScale = min($maxLogoSide / imagesx($logoImage), $maxLogoSide / imagesy($logoImage));
                        $logoWidth = max(1, (int) round(imagesx($logoImage) * $logoScale));
                        $logoHeight = max(1, (int) round(imagesy($logoImage) * $logoScale));
                        $logoLeft = (int) round(($qrWidth - $logoWidth) / 2);
                        $logoTop = (int) round(($qrHeight - $logoHeight) / 2);

                        imagealphablending($qrImage, true);
                        imagecopyresampled($qrImage, $logoImage, $logoLeft, $logoTop, 0, 0, $logoWidth, $logoHeight, imagesx($logoImage), imagesy($logoImage));
                        imagedestroy($logoImage);
                    }
                }

                ob_start();
                imagepng($qrImage);
                $composedPng = ob_get_clean();

                return $composedPng !== false
                    ? 'data:image/png;base64,' . base64_encode($composedPng)
                    : $qrDataUri;
            } finally {
                imagedestroy($qrImage);
            }
        } catch (\Throwable $e) {
            Log::warning('Student ID card QR generation failed', ['error' => $e->getMessage()]);
            return '';
        }
    }

    private function formatCardDate($value, string $fallback): string
    {
        if (!$value) {
            return $fallback;
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d M Y');
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /** Calculate an undergraduate card expiry from the programme duration. */
    private function expiryDateForProgramme($issueValue, $duration, $storedExpiry): string
    {
        $years = (int) $duration;
        if ($years <= 0 && is_string($duration) && preg_match('/\d+/', $duration, $matches)) {
            $years = (int) $matches[0];
        }

        if ($years > 0) {
            try {
                return \Carbon\Carbon::parse($issueValue ?: now())
                    ->addYears($years)
                    ->format('d M Y');
            } catch (\Throwable $e) {
                // Fall back to the stored date below when an old issue date is invalid.
            }
        }

        return $this->formatCardDate($storedExpiry, now()->copy()->addYears(5)->format('d M Y'));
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
        if(!session()->has('log')){return redirect('/');}
        $datas = $req->all();
        $id = $datas['id'];
        unset($datas['id']);
        unset($datas['_token']);
        $datas = array_map('strtoupper', $datas);
        DB::table($this->table)->where('id',$id)->update($datas);

        return redirect()->back()->with('success', 'Record Updated!!!');
    }

    public function delete(Request $req)
    {
        if(!session()->has('log')){return redirect('/');}
        $id = DB::table($this->table)->where('id',$req->id)->delete();

        return redirect()->back()->with('success', 'Record Delete!!!');
    }
}
