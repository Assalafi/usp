<?php

namespace App\Http\Controllers;

use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PaymentComplaintController extends Controller
{
    private const STATUSES = ['submitted', 'under_review', 'verified', 'approved', 'rejected'];
    private const UNRESOLVED = ['submitted', 'under_review', 'verified'];

    private function requireStudent(): void
    {
        abort_unless(session()->has('log') && session('id'), 401);
        abort_unless(in_array(strtolower((string) session('accType')), ['student', 'alumni'], true), 403);
    }

    private function requireAdminAction(string $action = 'view'): void
    {
        abort_unless(session()->has('log'), 401);
        if (strtolower((string) session('accType')) === 'admin') return;
        abort_unless(PortalPermission::allows('/verify payments', $action), 403, 'You do not have permission to manage payment claims.');
    }

    private function profile(string $userId): ?object
    {
        $student = DB::table('students')
            ->leftJoin('users', 'users.id', '=', 'students.user_id')
            ->where('students.user_id', $userId)
            ->select([
                'students.user_id', 'students.username', 'students.fullname', 'students.contact_email',
                'students.home_email', 'students.contact_phone', 'students.home_phone', 'students.faculty',
                'students.department', 'students.program', 'students.level', 'students.session_of_entry',
                'users.name as account_name', 'users.phone as account_phone',
            ])->first();
        if ($student) return $student;

        return DB::table('users')->where('id', $userId)->select([
            'id as user_id', 'username', 'name as account_name', 'phone as account_phone',
        ])->first();
    }

    private function sessions(): array
    {
        $items = DB::table('session')->whereNotNull('title')->pluck('title')
            ->map(fn ($value) => trim((string) $value))->filter()->values()->all();
        $current = trim((string) SystemSettingsController::getSystemSession());
        if ($current !== '') array_unshift($items, $current);
        return array_values(array_unique($items));
    }

    private function services(): array
    {
        return collect(SystemSettingsController::getRemitaServiceCatalog())
            ->filter(fn (array $service) => !empty($service['active']) && trim((string) ($service['service_type_id'] ?? '')) !== '')
            ->values()->all();
    }

    private function recordEvent(object $complaint, string $action, ?string $from, ?string $to, ?string $note = null, array $metadata = []): void
    {
        if (!Schema::hasTable('payment_complaint_events')) return;
        DB::table('payment_complaint_events')->insert([
            'complaint_id' => $complaint->id,
            'actor_id' => (string) (session('id') ?? ''),
            'actor_name' => (string) (session('username') ?? session('name') ?? 'Portal user'),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'metadata' => $metadata ? json_encode($metadata, JSON_UNESCAPED_SLASHES) : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function service(string $key): ?array
    {
        return collect($this->services())->first(fn (array $item) => trim((string) ($item['key'] ?? '')) === $key);
    }

    private function queuePosition(object $complaint): int
    {
        return (int) DB::table('payment_complaints')
            ->whereIn('status', self::UNRESOLVED)
            ->where('id', '<=', $complaint->id)->count();
    }

    public function studentIndex(Request $request)
    {
        $this->requireStudent();
        $userId = (string) session('id');
        $profile = $this->profile($userId);
        $complaints = DB::table('payment_complaints')->where('user_id', $userId)->orderByDesc('id')->get();
        $unresolved = $complaints->whereIn('status', self::UNRESOLVED);
        $queue = $unresolved->mapWithKeys(fn ($item) => [$item->id => $this->queuePosition($item)]);

        return view('main', [
            'page' => 'payment issues', 'title' => 'Payment Issues',
            'paymentComplaintProfile' => $profile,
            'paymentComplaintServices' => $this->services(),
            'paymentComplaintSessions' => $this->sessions(),
            'paymentComplaints' => $complaints,
            'paymentComplaintQueue' => $queue,
        ]);
    }

    public function store(Request $request)
    {
        $this->requireStudent();
        $sponsor = strtoupper(trim((string) $request->input('sponsor')));
        $referenceRules = $sponsor === 'NELFUND'
            // NELFUND tracking IDs are not Remita RRRs and may be longer than
            // 20 characters. Accept the formats copied from the NELFUND portal.
            ? ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9#][A-Za-z0-9 ._\/:#\-]{2,119}$/']
            : ['required', 'regex:/^\d{12}$/'];
        $validated = $request->validate([
            'service_key' => ['required', 'string', 'max:80'],
            'sponsor' => ['required', 'in:SELF,NELFUND'],
            'session' => ['required', 'string', 'max:30'],
            'level' => ['required', 'regex:/^[1-7]00$/'],
            'reference' => $referenceRules,
            'amount_claimed' => ['nullable', 'numeric', 'min:0.01', 'max:100000000'],
            'student_note' => ['nullable', 'string', 'max:2000'],
            'agreement' => ['accepted'],
        ], [
            'agreement.accepted' => 'Confirm that this payment claim is genuine before submitting it.',
            'reference.regex' => $sponsor === 'NELFUND' ? 'Enter the Tracking ID exactly as shown in the NELFUND portal.' : 'Enter the 12-digit Remita RRR.',
        ]);

        $service = $this->service(trim((string) $validated['service_key']));
        abort_unless($service, 422, 'Select an active payment service.');
        abort_unless(in_array($validated['session'], $this->sessions(), true), 422, 'Choose a valid academic session.');
        $reference = trim((string) $validated['reference']);
        $existing = DB::table('payment_complaints')->whereRaw('LOWER(TRIM(reference)) = ?', [strtolower($reference)])
            ->whereIn('status', self::UNRESOLVED)->first();
        if ($existing) return back()->withInput()->withErrors(['reference' => 'This payment reference already has an unresolved claim.']);

        $profile = $this->profile((string) session('id'));
        $id = DB::table('payment_complaints')->insertGetId([
            'user_id' => (string) session('id'),
            'student_number' => $profile->username ?? session('username'),
            'student_name' => $profile->fullname ?? $profile->account_name ?? session('username'),
            'service_key' => $service['key'], 'service_label' => $service['label'] ?? $service['key'],
            'sponsor' => $sponsor === 'NELFUND' ? 'NELFUND' : 'Self Sponsor',
            'session' => trim((string) $validated['session']), 'level' => $validated['level'],
            'reference' => $reference, 'amount_claimed' => $validated['amount_claimed'] ?? null,
            'student_note' => trim((string) ($validated['student_note'] ?? '')) ?: null,
            'agreement_accepted' => true, 'status' => 'submitted',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        $this->recordEvent($complaint, 'submitted', null, 'submitted', 'Student submitted a payment claim.');
        return redirect()->route('payment-issues.index')->with('success', 'Your payment claim has been submitted. Keep this page to follow its progress.');
    }

    public function adminIndex(Request $request)
    {
        $this->requireAdminAction('view');
        $filters = [
            'status' => trim((string) $request->query('status', '')),
            'sponsor' => trim((string) $request->query('sponsor', '')),
            'session' => trim((string) $request->query('session', '')),
            'search' => trim((string) $request->query('search', '')),
        ];
        $query = DB::table('payment_complaints');
        $query->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']));
        $query->when($filters['sponsor'] !== '', fn ($q) => $q->where('sponsor', $filters['sponsor']));
        $query->when($filters['session'] !== '', fn ($q) => $q->where('session', $filters['session']));
        $query->when($filters['search'] !== '', function ($q) use ($filters) {
            $term = '%' . $filters['search'] . '%';
            $q->where(function ($inner) use ($term) {
                $inner->where('student_name', 'like', $term)->orWhere('student_number', 'like', $term)->orWhere('reference', 'like', $term);
            });
        });
        $counts = DB::table('payment_complaints')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
        return view('main', [
            'page' => 'verify payments', 'title' => 'Verify Payments',
            'paymentComplaintRows' => $query->orderByRaw("FIELD(status, 'submitted','under_review','verified','approved','rejected')")->orderBy('id')->paginate(25)->withQueryString(),
            'paymentComplaintFilters' => $filters, 'paymentComplaintCounts' => $counts,
            'paymentComplaintSessions' => $this->sessions(), 'paymentComplaintServices' => $this->services(),
        ]);
    }

    public function adminShow(Request $request, int $id)
    {
        $this->requireAdminAction('view');
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        $events = Schema::hasTable('payment_complaint_events') ? DB::table('payment_complaint_events')->where('complaint_id', $id)->orderBy('created_at')->get() : collect();
        $gateway = json_decode((string) ($complaint->gateway_response ?? ''), true) ?: [];
        return view('main', [
            'page' => 'verify payment detail', 'title' => 'Payment Claim Review',
            'paymentComplaint' => $complaint, 'paymentComplaintEvents' => $events,
            'paymentComplaintGateway' => $gateway, 'paymentComplaintServices' => $this->services(),
        ]);
    }

    public function verify(Request $request, int $id)
    {
        $this->requireAdminAction('verify');
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        if ($complaint->sponsor === 'NELFUND') {
            DB::table('payment_complaints')->where('id', $id)->update(['status' => 'verified', 'verified_by' => session('id'), 'verified_at' => now(), 'updated_at' => now(), 'admin_note' => trim((string) $request->input('note')) ?: null]);
            $this->recordEvent($complaint, 'verified', $complaint->status, 'verified', 'NELFUND Tracking ID reviewed manually; no gateway API is configured.');
            return back()->with('success', 'NELFUND claim marked verified for approval.');
        }
        try {
            $gateway = app(\App\Services\RemitaVerificationService::class)->lookupReference(
                trim((string) $complaint->reference), (string) SystemSettingsController::getRemitaBaseUrl(),
                (string) config('services.remita.merchant_id'), (string) config('services.remita.api_key')
            );
        } catch (\Throwable $exception) {
            Log::warning('Payment complaint Remita verification failed', ['complaint_id' => $id, 'type' => get_class($exception)]);
            return back()->with('error', 'Remita could not be reached. Please try again shortly.');
        }
        $state = (string) ($gateway['state'] ?? 'unavailable');
        $service = $this->service((string) $complaint->service_key);
        $gatewayService = trim((string) ($gateway['serviceTypeId'] ?? ''));
        $configuredService = trim((string) ($service['service_type_id'] ?? ''));
        $serviceMismatch = $state === 'paid' && $gatewayService !== '' && $configuredService !== '' && $gatewayService !== $configuredService;
        if ($serviceMismatch) {
            $state = 'review';
            $gateway['reason'] = 'service_mismatch';
        }
        DB::table('payment_complaints')->where('id', $id)->update([
            'gateway_response' => json_encode($gateway, JSON_UNESCAPED_SLASHES),
            'status' => $state === 'paid' ? 'verified' : 'under_review',
            'verified_by' => $state === 'paid' ? session('id') : null,
            'verified_at' => $state === 'paid' ? now() : null,
            'admin_note' => trim((string) ($request->input('note') ?: '')) ?: null,
            'updated_at' => now(),
        ]);
        $fresh = DB::table('payment_complaints')->where('id', $id)->first();
        $this->recordEvent($fresh, 'gateway_check', $complaint->status, $fresh->status, 'Remita check: ' . $state, $gateway);
        if ($serviceMismatch) return back()->with('error', 'Remita confirmed the reference, but it belongs to a different payment service. It remains under review.');
        if ($state === 'paid') return back()->with('success', 'Remita confirmed the RRR. The claim is ready for approval.');
        return back()->with('error', 'Remita did not confirm a successful payment. The claim remains under review.');
    }

    private function approveOne(object $complaint, ?float $amount = null, bool $allowUnverified = false): void
    {
        if (!in_array($complaint->status, $allowUnverified ? ['submitted', 'under_review', 'verified'] : ['verified'], true)) {
            throw new \RuntimeException('Only a verified claim can be approved.');
        }
        $service = $this->service((string) $complaint->service_key);
        if (!$service) throw new \RuntimeException('The payment service is no longer active.');
        $gateway = json_decode((string) ($complaint->gateway_response ?? ''), true) ?: [];
        $invoiceAmount = $amount ?: (float) ($complaint->amount_claimed ?: ($gateway['amount'] ?? 0));
        if ($invoiceAmount <= 0) throw new \RuntimeException('Enter the payment amount before approving this claim.');
        if (DB::table('invoices')->where('username', $complaint->user_id)->where('session', $complaint->session)->where('rrr', $complaint->reference)->exists()) {
            throw new \RuntimeException('This payment reference is already recorded for the selected student.');
        }
        $profile = $this->profile((string) $complaint->user_id);
        $description = $complaint->service_key === 'school_fees' ? 'UNIVERSITY OF MAIDUGURI-1000127 FEES' : ($complaint->service_label ?: 'Payment');
        $invoiceId = DB::table('invoices')->insertGetId([
            'username' => $complaint->user_id, 'name' => $profile->fullname ?? $complaint->student_name,
            'email' => $profile->contact_email ?? $profile->home_email ?? null,
            'phone' => $profile->contact_phone ?? $profile->home_phone ?? $profile->account_phone ?? null,
            'amount' => $invoiceAmount, 'base_amount' => $invoiceAmount, 'surcharge_amount' => 0,
            'rrr' => $complaint->reference, 'orderId' => $gateway['orderId'] ?? ('CLAIM-' . $complaint->id),
            'description' => $description, 'payment_method' => $complaint->sponsor === 'NELFUND' ? 'NELFUND' : 'Claim',
            'status' => 'Paid', 'rrr_status' => $complaint->sponsor === 'NELFUND' ? 'NELFUND_MANUAL' : '00',
            'serviceTypeId' => $gateway['serviceTypeId'] ?? ($service['service_type_id'] ?? null),
            'fees_type' => $complaint->sponsor === 'NELFUND' ? 'nelfund' : 'Self Sponsor',
            'amount_type' => $complaint->sponsor === 'NELFUND' ? 'nelfund' : 'Student',
            'session' => $complaint->session, 'faculty' => $profile->faculty ?? null,
            'department' => $profile->department ?? null, 'program' => $profile->program ?? null,
            'level' => $complaint->level ?: ($profile->level ?? null),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('payment_complaints')->where('id', $complaint->id)->update([
            'status' => 'approved', 'invoice_id' => $invoiceId, 'approved_by' => session('id'), 'approved_at' => now(),
            'updated_at' => now(), 'amount_claimed' => $invoiceAmount,
        ]);
        $fresh = DB::table('payment_complaints')->where('id', $complaint->id)->first();
        $this->recordEvent($fresh, 'approved', $complaint->status, 'approved', 'Paid invoice created from approved payment claim.', ['invoice_id' => $invoiceId, 'amount' => $invoiceAmount]);
    }

    public function approve(Request $request, int $id)
    {
        $this->requireAdminAction('approve');
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        try {
            $amount = $request->filled('amount') ? (float) $request->input('amount') : null;
            $this->approveOne($complaint, $amount, false);
            return back()->with('success', 'Claim approved and the paid payment record was created.');
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function reject(Request $request, int $id)
    {
        $this->requireAdminAction('reject');
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:2000']]);
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        DB::table('payment_complaints')->where('id', $id)->update(['status' => 'rejected', 'rejection_reason' => trim((string) $request->reason), 'rejected_by' => session('id'), 'rejected_at' => now(), 'updated_at' => now()]);
        $fresh = DB::table('payment_complaints')->where('id', $id)->first();
        $this->recordEvent($fresh, 'rejected', $complaint->status, 'rejected', trim((string) $request->reason));
        return back()->with('success', 'Payment claim rejected and the reason was sent to the student.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $this->requireAdminAction('status');
        $request->validate(['status' => ['required', 'in:' . implode(',', self::STATUSES)], 'note' => ['nullable', 'string', 'max:2000'], 'amount' => ['nullable', 'numeric', 'min:0.01', 'max:100000000']]);
        if ($request->status === 'rejected') return $this->reject($request->merge(['reason' => $request->input('note')]), $id);
        if ($request->status === 'approved') {
            $complaint = DB::table('payment_complaints')->where('id', $id)->first();
            abort_unless($complaint, 404);
            try {
                $this->approveOne($complaint, $request->filled('amount') ? (float) $request->input('amount') : null, true);
                return back()->with('success', 'Payment claim stage updated and the paid record was created.');
            } catch (\Throwable $exception) {
                return back()->withInput()->with('error', $exception->getMessage());
            }
        }
        $complaint = DB::table('payment_complaints')->where('id', $id)->first();
        abort_unless($complaint, 404);
        DB::table('payment_complaints')->where('id', $id)->update(['status' => $request->status, 'admin_note' => trim((string) $request->input('note')) ?: null, 'updated_at' => now()]);
        $fresh = DB::table('payment_complaints')->where('id', $id)->first();
        $this->recordEvent($fresh, 'status_changed', $complaint->status, $request->status, $request->input('note'));
        return back()->with('success', 'Payment claim status updated.');
    }

    public function bulkApprove(Request $request)
    {
        $this->requireAdminAction('bulk_approve');
        $ids = collect((array) $request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->values();
        abort_unless($ids->isNotEmpty(), 422, 'Select at least one verified claim.');
        $amounts = (array) $request->input('amounts', []);
        $approved = 0; $errors = [];
        foreach ($ids as $id) {
            $complaint = DB::table('payment_complaints')->where('id', $id)->first();
            if (!$complaint) continue;
            try {
                $this->approveOne($complaint, isset($amounts[$id]) && $amounts[$id] !== '' ? (float) $amounts[$id] : null, false);
                $approved++;
            } catch (\Throwable $exception) {
                $errors[] = ($complaint->student_number ?: ('Claim #' . $id)) . ': ' . $exception->getMessage();
            }
        }
        return back()->with($approved ? 'success' : 'error', $approved . ' claim(s) approved.' . ($errors ? ' ' . implode(' | ', array_slice($errors, 0, 3)) : ''));
    }
}
