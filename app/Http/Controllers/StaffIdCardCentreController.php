<?php

namespace App\Http\Controllers;

use App\Services\ProfilePhotoProcessor;
use App\Support\PortalPermission;
use App\Support\IdCardAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffIdCardCentreController extends Controller
{
    private function authorizeAction(string $action = 'view'): void
    {
        $isMisHead = session('accType') === 'Staff'
            && PortalPermission::hasRole('MIS HEAD')
            && (int) DB::table('staff')->where('username', session('username'))->value('unit_id') === 35;
        abort_unless(session()->has('log') && (session('accType') === 'Admin'
            || ($isMisHead && $action === 'view')
            || (session('accType') === 'Staff' && PortalPermission::allows('/student id card', $action))), 403);
    }

    public function data(Request $request)
    {
        $this->authorizeAction();
        $filters = $request->validate([
            'search' => 'nullable|string|max:150',
            'category' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'unit' => 'nullable|integer|min:1',
            'status' => ['nullable', Rule::in(['all', 'awaiting', 'verified', 'approved', 'rejected', 'generated', 'collected', 'issues'])],
            'page' => 'nullable|integer|min:1',
            'per_page' => ['nullable', Rule::in([25, 50, 100])],
        ]);
        if (!Schema::hasTable('staff_id_card_generations')) {
            return response()->json(['message' => 'Staff card records are not ready yet. Please ask the administrator to complete the local setup.'], 503);
        }

        try {
            // Count before descriptive lookups: duplicate legacy department codes
            // must not inflate the queue or repeat a person.
            $paidStaffUserIds = DB::table('invoices')
                ->where('description', 'ID CARDS')
                ->where('status', 'Paid')
                ->whereNotNull('username')
                ->distinct()
                ->pluck('username')
                ->map(fn ($value) => is_numeric($value) ? (int) $value : null)
                ->filter(fn ($value) => $value !== null && $value > 0)
                ->unique()->values()->all();
            $base = DB::table('staff as s')
                ->leftJoin('staff_id_card_generations as g', 'g.staff_id', '=', 's.id');
            // A staff card may only enter this queue after a confirmed payment.
            // Resolve the paid account IDs once, then use an indexed integer
            // filter for the staff query and all of its counts.
            if ($paidStaffUserIds) {
                $base->whereIntegerInRaw('s.user_id', $paidStaffUserIds);
            } else {
                $base->whereRaw('1 = 0');
            }
            if (!empty($filters['search'])) {
                $term = '%' . trim($filters['search']) . '%';
                $base->where(function ($query) use ($term) {
                    $query->where('s.name', 'like', $term)->orWhere('s.username', 'like', $term);
                });
            }
            foreach (['category' => 'staff_category', 'department' => 'department', 'unit' => 'unit_id'] as $key => $column) {
                if (!empty($filters[$key])) $base->where('s.' . $column, $filters[$key]);
            }
            $incomplete = "(s.picture IS NULL OR TRIM(s.picture) = '' OR LOWER(s.picture) IN ('default.jpg', 'default.png', 'noimage.jpg', '0')
                OR s.signiture IS NULL OR TRIM(s.signiture) = ''
                OR s.name IS NULL OR TRIM(s.name) = '' OR s.username IS NULL OR TRIM(s.username) = '')";
            $summary = (clone $base)->selectRaw("COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN g.generated_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS generated_count,
                COALESCE(SUM(CASE WHEN g.verification_status = 'verified' THEN 1 ELSE 0 END), 0) AS verified_count,
                COALESCE(SUM(CASE WHEN g.approval_status = 'approved' THEN 1 ELSE 0 END), 0) AS approved_count,
                COALESCE(SUM(CASE WHEN g.verification_status = 'rejected' OR g.approval_status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected_count,
                COALESCE(SUM(CASE WHEN g.collected_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN {$incomplete} THEN 1 ELSE 0 END), 0) AS issues")->first();
            $summaryTotal = (int) $summary->total;
            $summaryGenerated = (int) $summary->generated_count;
            $summaryCollected = (int) $summary->collected;
            $summary = ['total' => $summaryTotal, 'generated' => $summaryGenerated,
                'collected' => $summaryCollected,
                'verified' => (int) $summary->verified_count,
                'approved' => (int) $summary->approved_count,
                'rejected' => (int) $summary->rejected_count,
                'ready_for_collection' => max(0, $summaryGenerated - $summaryCollected),
                'awaiting' => max(0, $summaryTotal - $summaryGenerated), 'issues' => (int) $summary->issues];
            $status = $filters['status'] ?? 'all';
            if ($status === 'generated') $base->whereNotNull('g.generated_at');
            if ($status === 'generated') $base->whereNull('g.collected_at');
            if ($status === 'collected') $base->whereNotNull('g.collected_at');
            if ($status === 'awaiting') $base->where(function ($query) { $query->whereNull('g.id')->orWhereNull('g.verification_status')->orWhere('g.verification_status', 'pending'); });
            if ($status === 'verified') $base->where('g.verification_status', 'verified')->where(function ($query) { $query->whereNull('g.approval_status')->orWhere('g.approval_status', 'pending'); });
            if ($status === 'approved') $base->where('g.approval_status', 'approved')->whereNull('g.generated_at');
            if ($status === 'rejected') $base->where(function ($query) { $query->where('g.verification_status', 'rejected')->orWhere('g.approval_status', 'rejected'); });
            if ($status === 'issues') $base->whereRaw($incomplete);
            $total = (clone $base)->count();
            $perPage = (int) ($filters['per_page'] ?? 25);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min((int) ($filters['page'] ?? 1), $lastPage);
            $base->orderByRaw("CASE WHEN s.name IS NULL OR TRIM(s.name) = '' THEN 1 ELSE 0 END");
            if ($status === 'generated') $base->orderByDesc('g.generated_at');
            $rows = $base->select('s.id', 's.username', 's.name', 's.staff_category', 's.department', 's.unit',
                's.unit_id', 's.current_rank', 's.designation_id', 's.picture', 's.phone', 's.state',
                's.nationality', 's.kin_name', 's.kin_phone', 's.signiture', 'g.generated_at', 'g.generated_by', 'g.collected_at', 'g.collected_by', 'g.verification_status', 'g.verification_comment', 'g.approval_status', 'g.approval_comment')
                ->orderBy('s.name')->orderBy('s.id')->forPage($page, $perPage)->get();
            $departments = DB::table('department')->whereIn('code', $rows->pluck('department')->filter()->unique())->pluck('title', 'code');
            $units = DB::table('units')->whereIn('id', $rows->pluck('unit_id')->filter()->unique())->pluck('name', 'id');
            $ranks = DB::table('designations')->whereIn('id', $rows->pluck('designation_id')->filter()->unique())->pluck('name', 'id');
            $canIssue = PortalPermission::allows('/student id card', 'idcard');
            $rows = $rows->map(function ($row) use ($departments, $units, $ranks, $canIssue) {
                $category = strtolower(trim((string) $row->staff_category));
                $unit = $units[$row->unit_id] ?? $row->unit;
                $department = $departments[$row->department] ?? $row->department;
                $academic = ((str_contains($category, 'teaching') || str_contains($category, 'academic')) && !str_contains($category, 'non'))
                    || ($department && !$unit);
                $row->department_title = $academic ? ($department ?: $unit) : ($unit ?: $department);
                $row->designation = $ranks[$row->designation_id] ?? $row->current_rank;
                $row->picture_url = $this->photoUrl($row->picture);
                $row->signature_url = $this->signatureUrl($row->signiture);
                $row->missing = [];
                if (!$row->picture_url) $row->missing[] = 'Passport photo';
                if (!$row->signature_url) $row->missing[] = 'Signature';
                if (!trim((string) $row->name)) $row->missing[] = 'Full name';
                if (!trim((string) $row->username)) $row->missing[] = 'Staff number';
                $row->can_generate = $canIssue && !$row->missing && !$row->generated_at && (string) ($row->approval_status ?? 'pending') === 'approved' && (string) ($row->verification_status ?? 'pending') === 'verified' && !(session('accType') === 'Staff' && strcasecmp((string) session('username'), (string) $row->username) === 0);
                $row->verification_status = (string) ($row->verification_status ?: 'pending');
                $row->approval_status = (string) ($row->approval_status ?: 'pending');
                $row->workflow_status = $this->workflowStatus($row);
                $row->can_verify = PortalPermission::allows('/student id card', 'verify') && !$row->generated_at && $row->verification_status === 'pending';
                $row->can_approve = PortalPermission::allows('/student id card', 'approve') && !$row->generated_at && $row->verification_status === 'verified' && $row->approval_status === 'pending';
                $row->collected = (bool) $row->collected_at;
                $row->can_collect = PortalPermission::allows('/student id card', 'collect')
                    && (bool) $row->generated_at && !$row->collected;
                unset($row->picture, $row->signiture, $row->unit_id, $row->designation_id);
                return $row;
            });
            return response()->json(['summary' => $summary, 'rows' => $rows, 'pagination' => [
                'page' => $page, 'last_page' => $lastPage, 'total' => $total, 'per_page' => $perPage,
            ]]);
        } catch (\Throwable $e) {
            Log::error('Staff ID-card list failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Staff records could not be loaded. Please try again. If this continues, contact the administrator.'], 500);
        }
    }

    public function options()
    {
        $this->authorizeAction();
        return response()->json([
            'categories' => DB::table('staff')->whereNotNull('staff_category')->where('staff_category', '<>', '')->distinct()->orderBy('staff_category')->pluck('staff_category'),
            'departments' => DB::table('department')->select('code', 'title')->distinct()->orderBy('title')->get(),
            'units' => DB::table('units')->select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    private function photoUrl(?string $picture): ?string
    {
        $picture = trim((string) $picture);
        if (!$picture || in_array(strtolower($picture), ['default.jpg', 'default.png', 'noimage.jpg', '0'], true)) return null;
        return asset('storage/picture/' . implode('/', array_map('rawurlencode', explode('/', str_replace('\\', '/', ltrim($picture, '/'))))));
    }

    private function signatureUrl(?string $signature): ?string
    {
        $signature = trim((string) $signature);
        if ($signature === '') return null;
        $relative = ltrim(str_replace('\\', '/', $signature), '/');
        if (!Storage::disk('public')->exists('signature/' . $relative)
            && !is_file(public_path('storage/signature/' . $relative))) return null;
        return asset('storage/signature/' . implode('/', array_map('rawurlencode', explode('/', $relative))));
    }

    /** Return the complete record used by the staff details editor. */
    public function preview($id)
    {
        $this->authorizeAction();
        $staff = DB::table('staff')->where('id', $id)->first();
        if (!$staff) return response()->json(['message' => 'Staff record was not found.'], 404);
        $department = $staff->department ? DB::table('department')->where('code', $staff->department)->value('title') : null;
        $unit = $staff->unit_id ? DB::table('units')->where('id', $staff->unit_id)->value('name') : ($staff->unit ?? null);
        $designation = $staff->designation_id ? DB::table('designations')->where('id', $staff->designation_id)->value('name') : ($staff->current_rank ?? null);
        $category = strtolower(trim((string) ($staff->staff_category ?? '')));
        $academic = ((str_contains($category, 'teaching') || str_contains($category, 'academic')) && !str_contains($category, 'non'))
            || ($department && !$unit);
        $media = [
            'picture_url' => $this->photoUrl($staff->picture),
            'signature_url' => $this->signatureUrl($staff->signiture),
        ];
        $missing = [];
        if (!$media['picture_url']) $missing[] = 'Passport photo';
        if (!$media['signature_url']) $missing[] = 'Signature';
        return response()->json(['staff' => [
            'id' => (int) $staff->id,
            'name' => $staff->name ?: 'Staff member',
            'username' => $staff->username ?: 'Not assigned',
            'staff_category' => $staff->staff_category ?: 'Not recorded',
            'designation' => $designation ?: 'Not recorded',
            'department_title' => (($academic ? ($department ?: $unit) : ($unit ?: $department)) ?: 'Not recorded'),
            'state' => $staff->state ?: 'Not recorded',
            'nationality' => $staff->nationality ?: 'Not recorded',
            'phone' => $staff->phone ?: 'Not recorded',
            'kin_name' => $staff->kin_name ?: 'Not recorded',
            'kin_phone' => $staff->kin_phone ?: 'Not recorded',
            'picture_url' => $media['picture_url'],
            'signature_url' => $media['signature_url'],
            'missing_media' => $missing,
            'media_ready' => !$missing,
        ]]);
    }

    /** Process a passport photograph and save a staff signature from the details modal. */
    public function media(Request $request, ProfilePhotoProcessor $photoProcessor)
    {
        $this->authorizeAction('media');
        if ($request->boolean('preview')) {
            $processExisting = $request->boolean('process_existing');
            $validator = Validator::make($request->all(), [
                'staff_id' => ['required', 'integer'],
                'picture' => [$processExisting ? 'nullable' : 'required', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            ]);
            if ($validator->fails()) return response()->json(['message' => $validator->errors()->first()], 422);
            $staffId = (int) $request->input('staff_id');
            $staff = DB::table('staff')->where('id', $staffId)->first();
            if (!$staff) return response()->json(['message' => 'Staff record was not found.'], 404);
            try {
                $disk = Storage::disk('public');
                $path = $processExisting
                    ? $photoProcessor->processStored($staff->picture, 'picture/previews')
                    : $photoProcessor->process($request->file('picture'), 'picture/previews');
                $preview = 'data:image/jpeg;base64,' . base64_encode($disk->get($path));
                $disk->delete($path);
                return response()->json(['preview' => $preview, 'message' => $processExisting
                    ? 'The current photo was prepared. Save the update to replace the stored photo.'
                    : 'Photo prepared successfully.']);
            } catch (\Throwable $e) {
                Log::error('Staff ID-card photo preview failed', ['staff_id' => $staffId, 'error' => $e->getMessage()]);
                return response()->json(['message' => 'The photo could not be prepared. Please choose a clear, front-facing photo and try again.'], 422);
            }
        }
        $validator = Validator::make($request->all(), [
            'staff_id' => ['required', 'integer'],
            'picture' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'signiture' => ['nullable', 'file', 'image', 'mimes:png,jpeg,jpg', 'max:2048'],
            'process_existing' => ['nullable', 'boolean'],
        ]);
        if ($validator->fails()) return response()->json(['message' => $validator->errors()->first()], 422);
        if (!$request->hasFile('picture') && !$request->hasFile('signiture') && !$request->boolean('process_existing')) return response()->json(['message' => 'Choose a photo, a signature, or both before saving.'], 422);
        $staff = DB::table('staff')->where('id', (int) $request->input('staff_id'))->first();
        if (!$staff) return response()->json(['message' => 'Staff record was not found.'], 404);
        try {
            DB::transaction(function () use ($request, $staff, $photoProcessor): void {
                $updates = ['updated_at' => now()];
                if ($request->hasFile('picture') || $request->boolean('process_existing')) {
                    $processedPath = $request->hasFile('picture')
                        ? $photoProcessor->process($request->file('picture'), 'picture/processed')
                        : $photoProcessor->processStored($staff->picture, 'picture/processed');
                    $updates['picture'] = preg_replace('/^picture\\//', '', $processedPath);
                }
                if ($request->hasFile('signiture')) {
                    $name = $staff->id . '_' . Str::uuid() . '.' . strtolower($request->file('signiture')->getClientOriginalExtension());
                    if (!$request->file('signiture')->storeAs('signature', $name, 'public')) throw new \RuntimeException('The staff signature could not be saved.');
                    $updates['signiture'] = $name;
                }
                DB::table('staff')->where('id', $staff->id)->update($updates);
                // Saving corrected documents is the staff-card resubmission
                // event. Reopen only rejected workflow rows; routine document
                // maintenance must not reset a card already moving forward.
                if (Schema::hasTable('staff_id_card_generations')) {
                    DB::table('staff_id_card_generations')->where('staff_id', $staff->id)
                        ->whereNull('generated_at')
                        ->where(function ($query): void {
                            $query->where('verification_status', 'rejected')->orWhere('approval_status', 'rejected');
                        })
                        ->update([
                            'verification_status' => 'pending', 'verification_comment' => null,
                            'verified_by' => null, 'verified_at' => null,
                            'approval_status' => 'pending', 'approval_comment' => null,
                            'approved_by' => null, 'approved_at' => null, 'updated_at' => now(),
                        ]);
                }
            });
            IdCardAudit::record('documents_updated', 'staff', (int) $staff->id, ['staff_number' => (string) $staff->username, 'photo_changed' => $request->hasFile('picture') || $request->boolean('process_existing'), 'signature_changed' => $request->hasFile('signiture')]);
            return response()->json(['message' => 'Staff card document(s) updated successfully.']);
        } catch (\Throwable $e) {
            Log::error('Staff ID-card media update failed', ['staff_id' => $staff->id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'The document update could not be saved. Please try again.'], 422);
        }
    }

    private function workflowStatus($row): string
    {
        if ($row->generated_at) return $row->collected_at ? 'collected' : 'ready';
        if (($row->verification_status ?? 'pending') === 'rejected' || ($row->approval_status ?? 'pending') === 'rejected') return 'rejected';
        if (($row->approval_status ?? 'pending') === 'approved') return 'approved';
        if (($row->verification_status ?? 'pending') === 'verified') return 'verified';
        return 'awaiting';
    }

    /** Verify or reject a paid staff card before production. */
    public function review(Request $request, string $stage)
    {
        $this->authorizeAction($stage === 'verify' ? 'verify' : 'approve');
        abort_unless(in_array($stage, ['verify', 'approve'], true), 404);
        $decisionRule = $stage === 'verify' ? 'verified,rejected' : 'approved,rejected';
        $validator = Validator::make($request->all(), [
            'staff_id' => ['required', 'integer'],
            'decision' => ['required', 'in:' . $decisionRule],
            'comment' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected'],
        ]);
        if ($validator->fails()) return response()->json(['message' => $validator->errors()->first()], 422);

        try {
            DB::transaction(function () use ($request, $stage): void {
                $staff = DB::table('staff')->where('id', (int) $request->staff_id)->lockForUpdate()->first();
                if (!$staff) throw new \RuntimeException('Staff record was not found.');
                $payment = DB::table('invoices')->whereRaw('CAST(username AS UNSIGNED) = ?', [(int) $staff->user_id])
                    ->where('description', 'ID CARDS')->where('status', 'Paid')->orderByDesc('updated_at')->orderByDesc('id')->first();
                if (!$payment) throw new \RuntimeException('A confirmed ID-card payment is required before review.');
                $existing = DB::table('staff_id_card_generations')->where('staff_id', $staff->id)->lockForUpdate()->first();
                if ($existing && $existing->generated_at) throw new \RuntimeException('This card has already been generated.');
                if ($stage === 'verify' && $existing && (string) ($existing->verification_status ?: 'pending') !== 'pending') throw new \RuntimeException('This card has already been reviewed. The staff member must submit the requested corrections before it can be reviewed again.');
                if ($stage === 'approve' && (!$existing || (string) $existing->verification_status !== 'verified')) throw new \RuntimeException('Verify the card documents before approving production.');
                if ($stage === 'approve' && (string) ($existing->approval_status ?: 'pending') !== 'pending') throw new \RuntimeException('This card has already been reviewed. The staff member must submit the requested corrections before it can be reviewed again.');
                $decision = (string) $request->decision;
                $values = [
                    'generated_by' => $existing->generated_by ?? null,
                    'generated_at' => $existing->generated_at ?? null,
                    'updated_at' => now(),
                ];
                if ($stage === 'verify') {
                    $values += ['verification_status' => $decision, 'verification_comment' => $decision === 'rejected' ? trim((string) $request->comment) : null, 'verified_by' => session('id'), 'verified_at' => now(), 'approval_status' => 'pending', 'approval_comment' => null, 'approved_by' => null, 'approved_at' => null];
                } else {
                    $values += ['approval_status' => $decision, 'approval_comment' => $decision === 'rejected' ? trim((string) $request->comment) : null, 'approved_by' => session('id'), 'approved_at' => now()];
                }
                DB::table('staff_id_card_generations')->updateOrInsert(
                    ['staff_id' => $staff->id],
                    $values + ['created_at' => $existing->created_at ?? now()]
                );
            });
            IdCardAudit::record($stage . '_' . (string) $request->decision, 'staff', (int) $request->staff_id, ['comment' => $request->input('comment')]);
            return response()->json(['message' => $request->decision === 'rejected' ? 'The staff card was returned with your correction note.' : ($stage === 'verify' ? 'The staff card documents were verified.' : 'The staff card was approved for production.')]);
        } catch (\Throwable $exception) {
            return response()->json(['message' => $exception->getMessage() ?: 'The staff card review could not be completed.'], 422);
        }
    }

    public function card($id, StaffController $staffController)
    {
        $this->authorizeAction('idcard');
        abort_unless(Schema::hasTable('staff_id_card_generations'), 503, 'Staff card records are not ready yet.');
        $staff = DB::table('staff')->where('id', $id)->first();
        abort_unless($staff, 404, 'This staff record could not be found.');
        abort_unless(DB::table('invoices')
            ->whereRaw('CAST(username AS UNSIGNED) = ?', [(int) $staff->user_id])
            ->where('description', 'ID CARDS')
            ->where('status', 'Paid')
            ->exists(), 422, 'This staff member must complete the ID-card payment before a card can be generated.');
        $workflow = DB::table('staff_id_card_generations')->where('staff_id', $id)->first();
        abort_unless($workflow && $workflow->verification_status === 'verified' && $workflow->approval_status === 'approved', 422, 'The card must be verified and approved before it can be generated.');
        abort_if(session('accType') === 'Staff' && strcasecmp((string) session('username'), (string) $staff->username) === 0,
            403, 'Please ask another authorised officer to prepare your card.');
        abort_unless($this->photoUrl($staff->picture) && $this->signatureUrl($staff->signiture) && trim((string) $staff->name) && trim((string) $staff->username),
            422, 'Add a passport photo, signature, full name and staff number to the staff record before generating this card.');
        $photo = str_replace('\\', '/', (string) $staff->picture);
        abort_unless(is_file(storage_path('app/public/picture/' . $photo)) || is_file(public_path('storage/picture/' . $photo)),
            422, 'The saved passport photo is unavailable. Please replace it on the staff record before generating this card.');
        $response = $staffController->downloadIdCard($id, true);
        if ($response->getStatusCode() !== 200 || !str_contains((string) $response->headers->get('Content-Type'), 'application/pdf')) {
            return response()->json(['message' => 'The card could not be prepared. Please try again or ask the administrator to check this staff record.'], 500);
        }
        // A reprint creates a fresh collection task while keeping one history
        // record per staff member.
        DB::table('staff_id_card_generations')->updateOrInsert(
            ['staff_id' => $id],
            ['generated_by' => session('username'), 'generated_at' => now(), 'collected_at' => null,
                'collected_by' => null, 'updated_at' => now(), 'created_at' => now()]
        );
        IdCardAudit::record('card_generated', 'staff', (int) $id, ['reprint' => (bool) $workflow->generated_at]);
        return $response;
    }

    /** Download a card that has already been generated without creating a new generation record. */
    public function downloadExisting($id, StaffController $staffController)
    {
        $this->authorizeAction('download');
        abort_unless(Schema::hasTable('staff_id_card_generations'), 503, 'Staff card records are not ready yet.');
        abort_unless(DB::table('staff')->where('id', $id)->exists(), 404, 'This staff record could not be found.');
        $generated = DB::table('staff_id_card_generations')
            ->where('staff_id', $id)
            ->whereNotNull('generated_at')
            ->exists();
        abort_unless($generated, 422, 'This card has not been generated yet.');

        return $staffController->downloadIdCard($id, true, true);
    }

    public function collect($id)
    {
        $this->authorizeAction('collect');
        abort_unless(Schema::hasTable('staff_id_card_generations'), 503, 'Staff card records are not ready yet.');

        $updated = DB::transaction(function () use ($id): int {
            $row = DB::table('staff_id_card_generations')
                ->where('staff_id', (int) $id)
                ->whereNotNull('generated_at')
                ->whereNull('collected_at')
                ->lockForUpdate()->first(['id']);
            if (!$row) return 0;
            return DB::table('staff_id_card_generations')->where('id', $row->id)->update([
                'collected_at' => now(),
                'collected_by' => (string) (session('username') ?: session('id')),
                'updated_at' => now(),
            ]);
        });

        if (!$updated) {
            return response()->json(['message' => 'This staff card is either not generated yet or has already been marked as collected.'], 422);
        }
        IdCardAudit::record('card_collected', 'staff', (int) $id);
        return response()->json(['message' => 'The staff card was marked as collected.']);
    }

    public function collectBulk(Request $request)
    {
        $this->authorizeAction('collect');
        abort_unless(Schema::hasTable('staff_id_card_generations'), 503, 'Staff card records are not ready yet.');
        $items = collect($request->input('items', []))->filter(fn ($id) => is_numeric($id))->take(200)->values();
        if ($items->isEmpty()) return response()->json(['message' => 'Select at least one generated staff card.'], 422);
        $done = 0;
        foreach ($items as $id) {
            $collected = (int) DB::transaction(function () use ($id): int {
                $row = DB::table('staff_id_card_generations')->where('staff_id', (int) $id)
                    ->whereNotNull('generated_at')->whereNull('collected_at')->lockForUpdate()->first(['id']);
                if (!$row) return 0;
                return DB::table('staff_id_card_generations')->where('id', $row->id)->update([
                    'collected_at' => now(), 'collected_by' => (string) (session('username') ?: session('id')), 'updated_at' => now(),
                ]);
            });
            $done += $collected;
            if ($collected > 0) IdCardAudit::record('card_collected', 'staff', (int) $id, ['bulk' => true]);
        }
        return response()->json(['message' => $done . ' staff card(s) marked as collected.', 'done' => $done]);
    }
}
