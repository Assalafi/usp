<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HostelApiController extends Controller
{
    /**
     * Shared hostel allocation types.
     *
     * UG uses 0–2, SBRS uses 3, and PG has three independent categories:
     * 4 (online), 5 (reserved), and 6 (new student). PG self-service uses
     * the online category (4); administrator-assigned reservations can use
     * 5 or 6 and remain readable through the PG registration number.
     */
    private const REMEDIAL_BED_TYPE = 3;
    private const PG_ONLINE_BED_TYPE = 4;
    private const PG_RESERVED_BED_TYPE = 5;
    private const PG_NEW_STUDENT_BED_TYPE = 6;

    /**
     * The PG administration portal uses the shared UG inventory and can view
     * all PG categories (online, reserved, and new-student). Allocation is
     * still restricted to the reserved category in the allocation endpoint.
     */
    private function requirePgAdminRequest(Request $request): void
    {
        abort_unless(strtolower(trim((string) $request->input('school', ''))) === 'pg', 403,
            'This hostel workspace is reserved for postgraduate allocations.');
    }

    private function pgPermitSignatory(): ?array
    {
        $profileUrl = rtrim((string) config('app.pg_profile_api_url', env('PG_PROFILE_API_URL', 'https://pg.umstad.online/internal/hostel/student')), '/');
        $url = preg_replace('~/student$~i', '/permit-signatory', $profileUrl);
        if (!is_string($url) || $url === $profileUrl) return null;

        $key = (string) config('app.pg_profile_api_key', env('PG_PROFILE_API_KEY', env('HOSTEL_API_KEY', '')));
        if ($key === '') return null;
        try {
            $response = \Illuminate\Support\Facades\Http::acceptJson()
                ->withHeaders(['X-API-Key' => $key])->timeout(10)->get($url);
            $signatory = $response->json('data');
            return $response->successful() && is_array($signatory) ? $signatory : null;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    private function pgStudentIsNew(string $entrySession): bool
    {
        $current = trim((string) \App\Http\Controllers\SystemSettingsController::getPostUtmeSession());
        return $current !== '' && trim($entrySession) !== '' && trim($entrySession) === $current;
    }

    private function hasHostelPin(string $registrationNumber, ?string $school = null): bool
    {
        $registrationNumber = trim($registrationNumber);
        if ($registrationNumber === '') return false;
        $normalizedSchool = strtolower(trim((string) $school));
        // PG access is payment-only. Legacy Student Affairs PIN rows belong to
        // the UG workflow and must not unlock a postgraduate reservation.
        if ($normalizedSchool !== 'pg' && DB::table('hostel_pin')->where('username', $registrationNumber)->exists()) return true;
        if (!\Illuminate\Support\Facades\Schema::hasTable('hostel_pin_payments')) return false;

        return DB::table('hostel_pin_payments')
            ->where('registration_number', $registrationNumber)
            ->where('status', 'paid')
            ->when($normalizedSchool !== '', fn ($query) => $query->where('school', $normalizedSchool))
            ->exists();
    }

    /** PG reserved inventory for the postgraduate administration portal. */
    public function pgAdminSpaces(Request $request)
    {
        $this->requirePgAdminRequest($request);

        $validated = Validator::make($request->all(), [
            'hall' => 'nullable|string|max:120',
            'block' => 'nullable|string|max:120',
            'room' => 'nullable|integer|min:1',
            'bed_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:all,available,occupied',
            'search' => 'nullable|string|max:100',
            'space_type' => 'nullable|in:all,online,reserved,new',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:10|max:100',
        ]);
        if ($validated->fails()) {
            return response()->json(['success' => false, 'message' => $validated->errors()->first()], 422);
        }

        $input = $validated->validated();
        $perPage = (int) ($input['per_page'] ?? 50);
        $spaceType = strtolower(trim((string) ($input['space_type'] ?? 'all')));
        $bedTypes = match ($spaceType) {
            'online' => [self::PG_ONLINE_BED_TYPE],
            'reserved' => [self::PG_RESERVED_BED_TYPE],
            'new' => [self::PG_NEW_STUDENT_BED_TYPE],
            default => [self::PG_ONLINE_BED_TYPE, self::PG_RESERVED_BED_TYPE, self::PG_NEW_STUDENT_BED_TYPE],
        };
        $query = DB::table('hostel as h')
            ->leftJoin('students as s', 's.username', '=', 'h.occupant')
            ->whereIn('h.bed_type', $bedTypes)
            ->select([
                'h.id', 'h.hall', 'h.block', 'h.room', 'h.bed', 'h.gender',
                'h.category', 'h.bed_type', 'h.amount', 'h.hostel_amount', 'h.status',
                'h.hostel_payment', 'h.payment_method', 'h.occupant',
                's.fullname as ug_name', 's.faculty as ug_faculty',
                's.department as ug_department', 's.program as ug_program',
                's.level as ug_level', 's.session_of_entry as ug_entry_session',
            ])
            ->when(!empty($input['hall']), fn ($q) => $q->where('h.hall', $input['hall']))
            ->when(!empty($input['block']), fn ($q) => $q->where('h.block', $input['block']))
            ->when(isset($input['room']), fn ($q) => $q->where('h.room', (int) $input['room']))
            ->when(isset($input['bed_id']), fn ($q) => $q->where('h.id', (int) $input['bed_id']))
            ->when(($input['status'] ?? 'all') === 'available', fn ($q) => $q->where('h.status', 0))
            ->when(($input['status'] ?? 'all') === 'occupied', fn ($q) => $q->where('h.status', 1))
            ->when(!empty($input['search']), function ($q) use ($input) {
                $like = '%' . addcslashes($input['search'], '%_') . '%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('h.hall', 'like', $like)
                        ->orWhere('h.block', 'like', $like)
                        ->orWhere('h.occupant', 'like', $like)
                        ->orWhere('s.fullname', 'like', $like);
                });
            });

        $total = (clone $query)->count('h.id');
        $available = (clone $query)->reorder()->where('h.status', 0)->count('h.id');
        $occupied = (clone $query)->reorder()->where('h.status', 1)->count('h.id');
        $page = max(1, (int) ($input['page'] ?? 1));
        $currentSession = trim((string) \App\Http\Controllers\SystemSettingsController::getPostUtmeSession());
        $rows = $query->orderBy('h.hall')->orderBy('h.block')->orderBy('h.room')->orderBy('h.bed')
            ->forPage($page, $perPage)->get()
            ->map(function ($row) use ($currentSession) {
                $occupant = trim((string) ($row->occupant ?? ''));
                $isPg = str_starts_with(strtoupper($occupant), 'PGA/');
                return [
                    'id' => (int) $row->id,
                    'hall' => (string) $row->hall,
                    'block' => (string) $row->block,
                    'room' => (int) $row->room,
                    'bed' => (int) $row->bed,
                    'gender' => (string) $row->gender,
                    'category' => (string) ($row->category ?? ''),
                    'bed_type' => (int) $row->bed_type,
                    'space_type' => match ((int) $row->bed_type) {
                        self::PG_ONLINE_BED_TYPE => 'Online allocation',
                        self::PG_RESERVED_BED_TYPE => 'Reserved for PG',
                        self::PG_NEW_STUDENT_BED_TYPE => 'New-student allocation',
                        default => 'PG space',
                    },
                    'amount' => (float) ($row->amount ?? $row->hostel_amount ?? 0),
                    'status' => (int) $row->status === 1 ? 'occupied' : 'available',
                    'occupant' => $occupant !== '' ? $occupant : null,
                    'recipient_source' => $occupant === '' ? null : ($isPg ? 'pg' : 'ug'),
                    'recipient_name' => $occupant === '' ? null : ($isPg ? null : ($row->ug_name ?: 'UG student')),
                    'faculty' => $isPg ? null : (string) ($row->ug_faculty ?? ''),
                    'department' => $isPg ? null : (string) ($row->ug_department ?? ''),
                    'programme' => $isPg ? null : (string) ($row->ug_program ?? ''),
                    'level' => $isPg ? null : (string) ($row->ug_level ?? ''),
                    'new_student' => !$isPg && $occupant !== '' && $currentSession !== '' && trim((string) ($row->ug_entry_session ?? '')) === $currentSession,
                    'payment_status' => $occupant === '' ? null : ((int) $row->hostel_payment === 1 ? 'confirmed' : 'pending'),
                    'payment_method' => $row->payment_method,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'rows' => $rows,
                'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => (int) $total, 'last_page' => max(1, (int) ceil($total / $perPage))],
                'summary' => ['total' => (int) $total, 'available' => (int) $available, 'occupied' => (int) $occupied],
                'filters' => [
                    'halls' => DB::table('hostel')->whereIn('bed_type', $bedTypes)->whereNotNull('hall')->distinct()->orderBy('hall')->pluck('hall')->values(),
                    'blocks' => DB::table('hostel')->whereIn('bed_type', $bedTypes)->whereNotNull('block')->distinct()->orderBy('block')->pluck('block')->values(),
                ],
            ],
        ]);
    }

    /**
     * Stream the standard University hostel permit for a paid PG-space
     * allocation. Both portals use the same PDF renderer and branding.
     */
    public function pgAdminPermit(Request $request)
    {
        $this->requirePgAdminRequest($request);
        $validator = Validator::make($request->all(), ['bed_id' => 'required|integer|min:1']);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $bed = DB::table('hostel')->where('id', (int) $request->input('bed_id'))
            ->whereIn('bed_type', [self::PG_ONLINE_BED_TYPE, self::PG_RESERVED_BED_TYPE, self::PG_NEW_STUDENT_BED_TYPE])
            ->where('status', 1)->first();
        if (!$bed || trim((string) ($bed->occupant ?? '')) === '') {
            return response()->json(['success' => false, 'message' => 'A permit is available only for an occupied PG hostel space.'], 404);
        }

        if ((int) ($bed->hostel_payment ?? 0) !== 1) {
            $paidInvoice = DB::table('invoices')
                ->where('hostel_id', $bed->id)
                ->where('description', 'HOSTEL-MAINTENANCE/FEES')
                ->whereRaw('LOWER(status) = ?', ['paid'])
                ->where('session', \App\Http\Controllers\SystemSettingsController::getHostelFeesSession())
                ->exists();
            if ($paidInvoice) {
                DB::table('hostel')->where('id', $bed->id)->update(['hostel_payment' => 1]);
                $bed->hostel_payment = 1;
            }
        }
        if ((int) ($bed->hostel_payment ?? 0) !== 1) {
            return response()->json(['success' => false, 'message' => 'The permit is available after hostel payment is confirmed.'], 409);
        }

        $registrationNumber = trim((string) $bed->occupant);
        if (!$this->hasHostelPin($registrationNumber, 'pg')) {
            return response()->json(['success' => false, 'message' => 'The student’s PG hostel PIN payment is not confirmed.'], 409);
        }

        $permitStudent = null;
        if (str_starts_with(strtoupper($registrationNumber), 'PGA/')) {
            $permitStudent = app(\App\Http\Controllers\HostelController::class)
                ->lookupExternalPermitProfile('pg', $registrationNumber);
            if (!$permitStudent) {
                return response()->json(['success' => false, 'message' => 'The PG student profile could not be loaded for this permit.'], 404);
            }
        }

        $permitSignatory = $this->pgPermitSignatory();
        if (!$permitSignatory) {
            return response()->json(['success' => false, 'message' => 'The PG admission-letter signatory details could not be loaded. Please try again shortly.'], 503);
        }

        return view('pdf/permit-photo', [
            'id' => (int) $bed->id,
            'permitStudent' => $permitStudent,
            'permitSchool' => 'PG',
            'permitSignatory' => $permitSignatory,
        ]);
    }

    /** Look up UG students for the PG allocation form. PG records are resolved by the PG portal. */
    public function pgAdminUgLookup(Request $request)
    {
        $this->requirePgAdminRequest($request);
        $search = trim((string) $request->input('search', ''));
        if (mb_strlen($search) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $like = '%' . addcslashes($search, '%_') . '%';
        $currentSession = trim((string) \App\Http\Controllers\SystemSettingsController::getPostUtmeSession());
        $rows = DB::table('students as s')
            ->where('s.status', 1)
            ->where(function ($q) use ($like) {
                $q->where('s.username', 'like', $like)->orWhere('s.fullname', 'like', $like);
            })
            ->select('s.username', 's.fullname', 's.gender', 's.faculty', 's.department', 's.program', 's.level', 's.session_of_entry')
            ->orderBy('s.username')->limit(20)->get()
            ->map(fn ($row) => [
                'registration_number' => (string) $row->username,
                'name' => trim((string) $row->fullname) ?: 'UG student',
                'gender' => strtoupper((string) $row->gender),
                'faculty' => (string) ($row->faculty ?? ''),
                'department' => (string) ($row->department ?? ''),
                'programme' => (string) ($row->program ?? ''),
                'level' => (string) ($row->level ?? ''),
                'entry_session' => (string) ($row->session_of_entry ?? ''),
                'new_student' => $currentSession !== '' && trim((string) $row->session_of_entry) === $currentSession,
            ]);

        $rows = $rows->map(function (array $row) {
            $row['pin_validated'] = $this->hasHostelPin($row['registration_number'], preg_match('/^PGA\//i', $row['registration_number']) ? 'pg' : 'ug');
            return $row;
        });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /** Return only whether a PG or UG student has already validated a hostel PIN. */
    public function pgAdminPinStatus(Request $request)
    {
        $this->requirePgAdminRequest($request);
        $validator = Validator::make($request->all(), ['registration_number' => 'required|string|max:50']);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $registration = trim((string) $request->input('registration_number'));
        return response()->json([
            'success' => true,
            'data' => ['validated' => $this->hasHostelPin($registration, preg_match('/^PGA\//i', $registration) ? 'pg' : 'ug')],
        ]);
    }

    /** Allocate one PG-reserved bed to a verified PG or UG student. */
    public function pgAdminAllocate(Request $request)
    {
        $this->requirePgAdminRequest($request);
        $validator = Validator::make($request->all(), [
            'bed_id' => 'required|integer|min:1',
            'registration_number' => 'required|string|max:50',
            'recipient_source' => 'required|in:pg,ug',
            'recipient_name' => 'required|string|max:255',
            'recipient_gender' => 'required|string|max:20',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $data = $validator->validated();
        $registration = trim($data['registration_number']);
        $gender = $this->normalizeGender($data['recipient_gender']);
        if ($data['recipient_source'] === 'pg' && !preg_match('/^PGA\//i', $registration)) {
            return response()->json(['success' => false, 'message' => 'Enter a valid postgraduate student ID.'], 422);
        }
        if ($data['recipient_source'] === 'ug' && preg_match('/^PGA\//i', $registration)) {
            return response()->json(['success' => false, 'message' => 'Select Postgraduate for this student ID.'], 422);
        }

        try {
            return DB::transaction(function () use ($data, $registration, $gender) {
                $bed = DB::table('hostel')->where('id', (int) $data['bed_id'])->lockForUpdate()->first();
                if (!$bed || (int) $bed->bed_type !== self::PG_RESERVED_BED_TYPE) {
                    return response()->json(['success' => false, 'message' => 'This space is not in the PG reserved inventory. Refresh and try again.'], 422);
                }
                if ((int) $bed->status === 1 || trim((string) ($bed->occupant ?? '')) !== '') {
                    return response()->json(['success' => false, 'message' => 'This bed has just been allocated. Please select another available space.'], 409);
                }
                if ($this->normalizeGender($bed->gender) !== $gender) {
                    return response()->json(['success' => false, 'message' => 'The student’s gender does not match this bed space.'], 422);
                }

                // PG students must have paid the PG PIN before receiving an
                // allocation. UG students may be assigned a PG-reserved space
                // by PG administration first; their own portal remains locked
                // until the PG PIN payment is confirmed.
                if ($data['recipient_source'] === 'pg' && !$this->hasHostelPin($registration, 'pg')) {
                    return response()->json(['success' => false, 'message' => 'This postgraduate student must complete the PG hostel PIN payment before a bed can be allocated.'], 422);
                }

                $existing = DB::table('hostel')->where('occupant', $registration)->where('status', 1)->lockForUpdate()->first();
                if ($existing) {
                    return response()->json(['success' => false, 'message' => 'This student already has an active bed assignment.'], 409);
                }

                DB::table('hostel')->where('id', $bed->id)->update([
                    'occupant' => $registration,
                    'status' => 1,
                    'hostel_payment' => 0,
                    'payment_method' => null,
                    'updated_at' => now(),
                ]);

                return response()->json(['success' => true, 'message' => 'The PG reserved space was allocated successfully.', 'data' => [
                    'id' => (int) $bed->id, 'hall' => $bed->hall, 'block' => $bed->block, 'room' => (int) $bed->room, 'bed' => (int) $bed->bed,
                    'occupant' => $registration, 'recipient_name' => $data['recipient_name'], 'status' => 'occupied',
                    'pin_validated' => $data['recipient_source'] === 'pg' ? true : $this->hasHostelPin($registration, 'pg'),
                ]]);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'The allocation could not be completed right now. Please try again.'], 500);
        }
    }

    /** Release one PG-reserved allocation without changing its PG category. */
    public function pgAdminRelease(Request $request)
    {
        $this->requirePgAdminRequest($request);
        $validator = Validator::make($request->all(), ['bed_id' => 'required|integer|min:1']);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                $bed = DB::table('hostel')->where('id', (int) $request->input('bed_id'))->lockForUpdate()->first();
                if (!$bed || (int) $bed->bed_type !== self::PG_RESERVED_BED_TYPE) {
                    return response()->json(['success' => false, 'message' => 'This space is not in the PG reserved inventory.'], 422);
                }
                if ((int) $bed->status !== 1 || trim((string) ($bed->occupant ?? '')) === '') {
                    return response()->json(['success' => false, 'message' => 'This space is already available. Refresh the list.'], 409);
                }
                if ((int) ($bed->hostel_payment ?? 0) === 1) {
                    return response()->json(['success' => false, 'message' => 'A paid allocation cannot be released here. Confirm the refund or correction with Hostel Management first.'], 409);
                }

                DB::table('hostel')->where('id', $bed->id)->update([
                    'occupant' => '', 'status' => 0, 'hostel_payment' => 0,
                    'payment_method' => null, 'updated_at' => now(),
                ]);
                return response()->json(['success' => true, 'message' => 'The allocation was released and the PG reserved space is available again.']);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'The allocation could not be released right now. Please try again.'], 500);
        }
    }

    /**
     * The UG hostel database is shared by SBRS and PG.  The caller declares
     * its school in every request; the signed API middleware protects this
     * value from being changed in transit.
     */
    private function bedType(Request $request): int
    {
        if (strtolower(trim((string) $request->input('school', 'sbrs'))) !== 'pg') {
            return self::REMEDIAL_BED_TYPE;
        }

        // Only the signed PG server may choose the self-service category.
        // Type 5 is intentionally excluded; it is admin-assigned inventory.
        $requested = (int) $request->input('bed_type', self::PG_ONLINE_BED_TYPE);
        abort_unless(in_array($requested, [self::PG_ONLINE_BED_TYPE, self::PG_NEW_STUDENT_BED_TYPE], true), 422,
            'Choose a valid PG self-service bed category.');

        return $requested;
    }

    /**
     * UG records commonly store gender as M/F while hostel spaces use
     * MALE/FEMALE. Compare canonical values so cross-school allocations do
     * not reject a correctly matched student.
     */
    private function normalizeGender($gender): string
    {
        $value = strtoupper(trim((string) $gender));

        return match ($value) {
            'M', 'MALE' => 'MALE',
            'F', 'FEMALE' => 'FEMALE',
            default => $value,
        };
    }

    /**
     * An SBRS student may be assigned a bed by Hostel Management from the
     * Undergraduate portal. Those assignments can be made on a bed that was
     * not originally marked as the remedial bed type, so the student's
     * registration prefix is also a trusted SBRS marker for read/confirm
     * operations. Self-service availability and reservation remain limited to
     * bed_type = 3 below.
     */
    private function externalOccupantQuery($query, string $registrationNumber, int $bedType)
    {
        $prefix = in_array($bedType, [self::PG_ONLINE_BED_TYPE, self::PG_RESERVED_BED_TYPE, self::PG_NEW_STUDENT_BED_TYPE], true)
            ? 'PGA/%'
            : 'SBRS/%';

        return $query->where(function ($q) use ($registrationNumber, $bedType, $prefix) {
            $q->where('bed_type', $bedType)
                ->orWhere(function ($external) use ($registrationNumber, $prefix) {
                    $external->where('occupant', $registrationNumber)
                        ->whereRaw('UPPER(occupant) LIKE ?', [$prefix]);
                });
        });
    }

    /**
     * Summary and available halls for an external school (SBRS or PG).
     */
    public function overview(Request $request)
    {
        $bedType = $this->bedType($request);
        $gender = $this->normalizeGender($request->input('gender', ''));

        $halls = DB::table('hostel')
            ->select('hall')
            ->where('bed_type', $bedType)
            ->where('status', 0)
            ->where('flag', 0)
            ->when($gender !== '', fn ($q) => $q->where('gender', $gender))
            ->groupBy('hall')
            ->orderBy('hall', 'asc')
            ->get()
            ->map(fn ($row) => $row->hall);

        $availableBeds = DB::table('hostel')
            ->where('bed_type', $bedType)
            ->where('status', 0)
            ->where('flag', 0)
            ->when($gender !== '', fn ($q) => $q->where('gender', $gender))
            ->count();

        $reservedBeds = DB::table('hostel')
            ->where('bed_type', $bedType)
            ->where('status', 1)
            ->where('flag', 0)
            ->when($gender !== '', fn ($q) => $q->where('gender', $gender))
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'gender' => $gender !== '' ? $gender : null,
                'available_beds' => $availableBeds,
                'reserved_beds' => $reservedBeds,
                'halls' => $halls,
            ],
        ]);
    }

    /**
     * Available blocks within a hall.
     */
    public function blocks(Request $request)
    {
        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'hall' => 'required|string',
            'gender' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $gender = $this->normalizeGender($request->input('gender', ''));

        $blocks = DB::table('hostel')
            ->select('block')
            ->where('hall', $request->hall)
            ->where('bed_type', $bedType)
            ->where('status', 0)
            ->where('flag', 0)
            ->when($gender !== '', fn ($q) => $q->where('gender', $gender))
            ->groupBy('block')
            ->orderBy('block', 'asc')
            ->get()
            ->map(fn ($row) => $row->block);

        return response()->json(['success' => true, 'data' => $blocks]);
    }

    /**
     * Available rooms within a hall + block.
     */
    public function rooms(Request $request)
    {
        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'hall' => 'required|string',
            'block' => 'required|string',
            'gender' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $gender = $this->normalizeGender($request->input('gender', ''));

        $rooms = DB::table('hostel')
            ->select('room')
            ->where('hall', $request->hall)
            ->where('block', $request->block)
            ->where('bed_type', $bedType)
            ->where('status', 0)
            ->where('flag', 0)
            ->when($gender !== '', fn ($q) => $q->where('gender', $gender))
            ->groupBy('room')
            ->orderBy('room', 'asc')
            ->get()
            ->map(fn ($row) => (int) $row->room);

        return response()->json(['success' => true, 'data' => $rooms]);
    }

    /**
     * Available beds within a hall + block + room.
     */
    public function beds(Request $request)
    {
        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'hall' => 'required|string',
            'block' => 'required|string',
            'room' => 'required|integer',
            'gender' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $gender = $this->normalizeGender($request->input('gender', ''));

        $beds = DB::table('hostel')
            ->select('id', 'bed', 'amount', 'hostel_amount', 'category')
            ->where('hall', $request->hall)
            ->where('block', $request->block)
            ->where('room', $request->room)
            ->where('bed_type', $bedType)
            ->where('status', 0)
            ->where('flag', 0)
            ->when($gender !== '', fn ($q) => $q->where('gender', $gender))
            ->orderBy('bed', 'asc')
            ->get();

        return response()->json(['success' => true, 'data' => $beds]);
    }

    /**
     * Check whether Student Affairs has assigned a hostel PIN to this
     * registration number. The PIN itself is never returned over the API.
     */
    public function pinStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:50',
            // PG sends its configured fee over the signed server-to-server
            // request. UG continues to use the central hostel setting.
            'pin_fee' => 'nullable|numeric|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $school = strtolower(trim((string) $request->input('school', 'ug')));
        $validated = $this->hasHostelPin(trim((string) $request->registration_number), $school);
        $configuredFee = (float) \App\Http\Controllers\SystemSettingsController::get('hostel_pin_fee', 0);
        $fee = $school === 'pg' && $request->filled('pin_fee')
            ? (float) $request->input('pin_fee')
            : $configuredFee;

        return response()->json([
            'success' => true,
            'data' => [
                'validated' => $validated,
                'payment_required' => !$validated,
                'fee' => $fee,
            ],
        ]);
    }

    /**
     * Assign an unused Student Affairs PIN to an SBRS registration number.
     * This mirrors the UG validation flow while keeping the SBRS account out
     * of the UG users table.
     */
    public function validatePin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:50',
            'pin' => 'required|string|max:64',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $registrationNumber = trim((string) $request->registration_number);
        $pinValue = trim((string) $request->pin);

        try {
            return DB::transaction(function () use ($registrationNumber, $pinValue) {
                $existing = DB::table('hostel_pin')
                    ->where('username', $registrationNumber)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if (hash_equals((string) ($existing->pin ?? ''), $pinValue)) {
                        return response()->json([
                            'success' => true,
                            'message' => 'Hostel PIN already validated for this student.',
                            'data' => ['validated' => true],
                        ]);
                    }

                    return response()->json([
                        'success' => false,
                        'message' => 'A hostel PIN is already linked to this student. Contact Student Affairs if you need help.',
                    ], 409);
                }

                $pin = DB::table('hostel_pin')
                    ->where('pin', $pinValue)
                    ->lockForUpdate()
                    ->first();

                if (!$pin) {
                    return response()->json(['success' => false, 'message' => 'Invalid hostel PIN.'], 422);
                }

                if (strtolower(trim((string) ($pin->username ?? ''))) !== 'awaiting') {
                    return response()->json(['success' => false, 'message' => 'This hostel PIN has already been used.'], 409);
                }

                DB::table('hostel_pin')->where('id', $pin->id)->update([
                    'username' => $registrationNumber,
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Hostel PIN validated successfully.',
                    'data' => ['validated' => true],
                ]);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'The hostel PIN could not be validated right now. Please try again.'], 500);
        }
    }

    /**
     * Reserve a bed for an external-school student (SBRS or PG).
     */
    public function reserve(Request $request)
    {
        if (strtolower(trim((string) $request->input('school', ''))) === 'pg' && !$request->filled('bed_type')) {
            return response()->json(['success' => false, 'message' => 'Your PG student category could not be confirmed. Refresh the page and try again.'], 422);
        }

        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:50',
            'hall' => 'required|string',
            'block' => 'required|string',
            'room' => 'required|integer',
            'bed' => 'required|integer',
            'gender' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $registrationNumber = trim($request->registration_number);
        $gender = $this->normalizeGender($request->gender);

        // Reject empty registration numbers
        if ($registrationNumber === '' || $registrationNumber === 'vacant') {
            return response()->json(['success' => false, 'message' => 'Invalid registration number.'], 422);
        }

        try {
            return DB::transaction(function () use ($request, $registrationNumber, $gender, $bedType) {
                // A PIN must be assigned before an external-school reservation
                // can be created. This check is server-side and cannot be
                // bypassed by calling the API directly.
                $hasPin = $this->hasHostelPin($registrationNumber, $request->input('school'));

                if (!$hasPin) {
                    return response()->json(['success' => false, 'message' => 'Complete the hostel PIN payment before reserving a bed space.'], 422);
                }

                // Lock both the student's existing allocation and the target
                // bed. This prevents two concurrent requests from assigning
                // the same bed or giving one student multiple allocations.
                $existingQuery = DB::table('hostel')
                    ->where('occupant', $registrationNumber)
                    ->lockForUpdate();
                // External students may have been assigned by an administrator
                // before the bed was reclassified as SBRS/PG. Match the
                // registration prefix as well, so self-service cannot create a
                // second allocation for that student.
                $existing = $this->externalOccupantQuery($existingQuery, $registrationNumber, $bedType)->first();

                if ($existing) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You already have a reserved bed: ' . $existing->hall . ' | ' . $existing->block . ' | ' . $existing->room . ' | ' . $existing->bed,
                    ], 409);
                }

                $bed = DB::table('hostel')
                    ->where('hall', $request->hall)
                    ->where('block', $request->block)
                    ->where('room', $request->room)
                    ->where('bed', $request->bed)
                    ->where('bed_type', $bedType)
                    ->where('status', 0)
                    ->where('flag', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$bed) {
                    return response()->json(['success' => false, 'message' => 'Bed space is no longer available. Please select another.'], 409);
                }

                if ($this->normalizeGender($bed->gender) !== $gender) {
                    return response()->json(['success' => false, 'message' => 'Gender mismatch for this bed space.'], 422);
                }

                $updated = DB::table('hostel')
                    ->where('id', $bed->id)
                    ->where('status', 0)
                    ->update([
                        'occupant' => $registrationNumber,
                        'status' => 1,
                        'updated_at' => now(),
                    ]);

                if ($updated !== 1) {
                    return response()->json(['success' => false, 'message' => 'Bed space is no longer available. Please select another.'], 409);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Bed reserved successfully.',
                    'data' => [
                        'hall' => $bed->hall,
                        'block' => $bed->block,
                        'room' => $bed->room,
                        'bed' => $bed->bed,
                        'amount' => $bed->amount,
                        'hostel_amount' => $bed->hostel_amount,
                        'category' => $bed->category,
                        'occupant' => $registrationNumber,
                        'status' => 1,
                    ],
                ]);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'Failed to reserve bed. Please try again.'], 500);
        }
    }

    /**
     * Get the current reservation status for an external-school student.
     */
    public function status(Request $request)
    {
        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:50',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $registrationNumber = trim((string) $request->registration_number);
        $reservationQuery = DB::table('hostel')
            ->select('id', 'hall', 'block', 'room', 'bed', 'occupant', 'amount', 'hostel_amount', 'category', 'hostel_payment', 'payment_method', 'status')
            ->where('occupant', $registrationNumber);
        $reservation = $this->externalOccupantQuery($reservationQuery, $registrationNumber, $bedType)->first();

        if (!$reservation) {
            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'No reservation found for this student.',
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'hall' => $reservation->hall,
                'block' => $reservation->block,
                'room' => $reservation->room,
                'bed' => $reservation->bed,
                'occupant' => $reservation->occupant,
                'amount' => $reservation->amount,
                'hostel_amount' => $reservation->hostel_amount,
                'category' => $reservation->category,
                'hostel_payment' => $reservation->hostel_payment,
                'payment_method' => $reservation->payment_method,
                'status' => $reservation->status,
            ],
        ]);
    }

    /**
     * Release a reserved bed (cancellation).
     */
    public function release(Request $request)
    {
        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:50',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            return DB::transaction(function () use ($request, $bedType) {
                $registrationNumber = trim((string) $request->registration_number);
                $reservationQuery = DB::table('hostel')
                    ->where('occupant', $registrationNumber)
                    ->lockForUpdate();
                $reservation = $this->externalOccupantQuery($reservationQuery, $registrationNumber, $bedType)->first();

                if (!$reservation) {
                    return response()->json(['success' => false, 'message' => 'No reservation found to release.'], 404);
                }

                if ((string) $reservation->hostel_payment === '1') {
                    return response()->json(['success' => false, 'message' => 'A paid reservation cannot be released here. Contact Student Affairs for a refund or correction.'], 409);
                }

                DB::table('hostel')
                    ->where('id', $reservation->id)
                    ->update([
                        'occupant' => '',
                        'status' => 0,
                        'hostel_payment' => '0',
                        'payment_method' => null,
                        'updated_at' => now(),
                    ]);

                return response()->json(['success' => true, 'message' => 'Reservation released successfully.']);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'The reservation could not be released right now.'], 500);
        }
    }

    /**
     * Confirm that the student has paid for the hostel after successful
     * Remita payment verification (called by SBRS or PG).
     */
    public function confirmPayment(Request $request)
    {
        $bedType = $this->bedType($request);
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:50',
            'rrr' => 'required|string|max:64',
            'amount' => 'required|numeric|min:0.01',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            return DB::transaction(function () use ($request, $bedType) {
                $registrationNumber = trim((string) $request->registration_number);
                $reservationQuery = DB::table('hostel')
                    ->where('occupant', $registrationNumber)
                    ->lockForUpdate();
                $reservation = $this->externalOccupantQuery($reservationQuery, $registrationNumber, $bedType)->first();

                if (!$reservation) {
                    return response()->json(['success' => false, 'message' => 'No reservation found for this student.'], 404);
                }

                $expected = round((float) $reservation->amount, 2);
                $received = round((float) $request->amount, 2);
                if (abs($expected - $received) > 0.009) {
                    return response()->json(['success' => false, 'message' => 'The payment amount does not match the hostel fee.'], 422);
                }

                if ((string) $reservation->hostel_payment === '1') {
                    return response()->json([
                        'success' => true,
                        'message' => 'Hostel payment was already confirmed.',
                        'data' => ['hostel_payment' => '1'],
                    ]);
                }

                DB::table('hostel')
                    ->where('id', $reservation->id)
                    ->update([
                        'hostel_payment' => '1',
                        'payment_method' => 'Online',
                        'updated_at' => now(),
                    ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Hostel payment confirmed.',
                    'data' => [
                        'hall' => $reservation->hall,
                        'block' => $reservation->block,
                        'room' => $reservation->room,
                        'bed' => $reservation->bed,
                        'hostel_payment' => '1',
                    ],
                ]);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'The hostel payment could not be confirmed right now.'], 500);
        }
    }

    public function confirmPinPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:60',
            'school' => 'required|in:ug,pg',
            'rrr' => 'required|string|max:64',
            'amount' => 'required|numeric|min:0.01',
            'pin_fee' => 'nullable|numeric|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('hostel_pin_payments')) {
            return response()->json(['success' => false, 'message' => 'Hostel PIN payments are not configured yet.'], 503);
        }

        $data = $validator->validated();
        $registration = trim((string) $data['registration_number']);
        $school = strtolower(trim((string) $data['school']));
        $configuredFee = (float) \App\Http\Controllers\SystemSettingsController::get('hostel_pin_fee', 0);
        $fee = $school === 'pg' && array_key_exists('pin_fee', $data)
            ? (float) $data['pin_fee']
            : $configuredFee;
        if ($fee > 0 && abs($fee - (float) $data['amount']) > 0.009) {
            return response()->json(['success' => false, 'message' => 'The PIN payment amount does not match the configured hostel PIN fee.'], 422);
        }

        DB::table('hostel_pin_payments')->updateOrInsert(
            ['school' => $school, 'rrr' => trim((string) $data['rrr'])],
            [
                'registration_number' => $registration,
                'amount' => (float) $data['amount'],
                'status' => 'paid',
                'payment_source' => $school,
                'paid_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['success' => true, 'message' => 'Hostel PIN payment confirmed.', 'data' => ['validated' => true]]);
    }
}
