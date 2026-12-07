<?php

namespace App\Http\Controllers;

use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StaffIdCardCentreController extends Controller
{
    private function authorizeAction(string $action = 'view'): void
    {
        abort_unless(session()->has('log') && (session('accType') === 'Admin'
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
            'status' => ['nullable', Rule::in(['all', 'awaiting', 'generated', 'collected', 'issues'])],
            'page' => 'nullable|integer|min:1',
            'per_page' => ['nullable', Rule::in([25, 50, 100])],
        ]);
        if (!Schema::hasTable('staff_id_card_generations')) {
            return response()->json(['message' => 'Staff card records are not ready yet. Please ask the administrator to complete the local setup.'], 503);
        }

        try {
            // Count before descriptive lookups: duplicate legacy department codes
            // must not inflate the queue or repeat a person.
            $base = DB::table('staff as s')
                ->leftJoin('staff_id_card_generations as g', 'g.staff_id', '=', 's.id');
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
                OR s.name IS NULL OR TRIM(s.name) = '' OR s.username IS NULL OR TRIM(s.username) = '')";
            $summary = (clone $base)->selectRaw("COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN g.id IS NOT NULL THEN 1 ELSE 0 END), 0) AS generated_count,
                COALESCE(SUM(CASE WHEN g.collected_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN {$incomplete} THEN 1 ELSE 0 END), 0) AS issues")->first();
            $summaryTotal = (int) $summary->total;
            $summaryGenerated = (int) $summary->generated_count;
            $summaryCollected = (int) $summary->collected;
            $summary = ['total' => $summaryTotal, 'generated' => $summaryGenerated,
                'collected' => $summaryCollected,
                'ready_for_collection' => max(0, $summaryGenerated - $summaryCollected),
                'awaiting' => max(0, $summaryTotal - $summaryGenerated), 'issues' => (int) $summary->issues];
            $status = $filters['status'] ?? 'all';
            if ($status === 'generated') $base->whereNotNull('g.id');
            if ($status === 'generated') $base->whereNull('g.collected_at');
            if ($status === 'collected') $base->whereNotNull('g.collected_at');
            if ($status === 'awaiting') $base->whereNull('g.id');
            if ($status === 'issues') $base->whereRaw($incomplete);
            $total = (clone $base)->count();
            $perPage = (int) ($filters['per_page'] ?? 25);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min((int) ($filters['page'] ?? 1), $lastPage);
            $base->orderByRaw("CASE WHEN s.name IS NULL OR TRIM(s.name) = '' THEN 1 ELSE 0 END");
            if ($status === 'generated') $base->orderByDesc('g.generated_at');
            $rows = $base->select('s.id', 's.username', 's.name', 's.staff_category', 's.department', 's.unit',
                's.unit_id', 's.current_rank', 's.designation_id', 's.picture', 's.phone', 's.state',
                's.nationality', 's.kin_name', 's.kin_phone', 'g.generated_at', 'g.generated_by', 'g.collected_at', 'g.collected_by')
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
                $row->missing = [];
                if (!$row->picture_url) $row->missing[] = 'Passport photo';
                if (!trim((string) $row->name)) $row->missing[] = 'Full name';
                if (!trim((string) $row->username)) $row->missing[] = 'Staff number';
                $row->can_generate = $canIssue && !$row->missing && !(session('accType') === 'Staff' && strcasecmp((string) session('username'), (string) $row->username) === 0);
                $row->collected = (bool) $row->collected_at;
                $row->can_collect = PortalPermission::allows('/student id card', 'collect')
                    && (bool) $row->generated_at && !$row->collected;
                unset($row->picture, $row->unit_id, $row->designation_id);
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

    public function card($id, StaffController $staffController)
    {
        $this->authorizeAction('idcard');
        abort_unless(Schema::hasTable('staff_id_card_generations'), 503, 'Staff card records are not ready yet.');
        $staff = DB::table('staff')->where('id', $id)->first();
        abort_unless($staff, 404, 'This staff record could not be found.');
        abort_if(session('accType') === 'Staff' && strcasecmp((string) session('username'), (string) $staff->username) === 0,
            403, 'Please ask another authorised officer to prepare your card.');
        abort_unless($this->photoUrl($staff->picture) && trim((string) $staff->name) && trim((string) $staff->username),
            422, 'Add a passport photo, full name and staff number to the staff record before generating this card.');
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
        return $response;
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
            $done += (int) DB::transaction(function () use ($id): int {
                $row = DB::table('staff_id_card_generations')->where('staff_id', (int) $id)
                    ->whereNotNull('generated_at')->whereNull('collected_at')->lockForUpdate()->first(['id']);
                if (!$row) return 0;
                return DB::table('staff_id_card_generations')->where('id', $row->id)->update([
                    'collected_at' => now(), 'collected_by' => (string) (session('username') ?: session('id')), 'updated_at' => now(),
                ]);
            });
        }
        return response()->json(['message' => $done . ' staff card(s) marked as collected.', 'done' => $done]);
    }
}
