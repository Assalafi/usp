<?php

namespace App\Http\Controllers;

use App\Services\NelfundPaymentApprovalService;
use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class NelfundPaymentApprovalController extends Controller
{
    private function authorizeAdmin(string $action = 'view'): void
    {
        abort_unless(session()->has('log') && in_array((string) session('accType'), ['Admin', 'Staff'], true), 403);
        if (session('accType') !== 'Admin') {
            abort_if(PortalPermission::hasRole('NELFUND OFFICER'), 403);
            abort_unless(PortalPermission::allows('/nelfund approvals', $action), 403);
        }
        abort_unless(Schema::hasTable('nelfund_payment_action_requests'), 503, 'NELFUND approval storage is not available.');
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin('view');
        $status = strtolower(trim((string) $request->input('status', 'pending')));
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) $status = 'pending';
        $query = DB::table('nelfund_payment_action_requests');
        if ($status !== 'all') $query->where('status', $status);
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('actor_username', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhere('source', 'like', $like)
                    ->orWhere('reason', 'like', $like)
                    ->orWhere('reviewed_reason', 'like', $like);
            });
        }
        $rows = $query->orderByDesc('created_at')->paginate(30)->withQueryString();
        $rows->getCollection()->transform(function ($row) {
            $payload = json_decode((string) $row->payload, true);
            $row->item_count = count((array) ($payload['rows'] ?? $payload['invoice_ids'] ?? [$payload]));
            $row->preview = $this->preview($row, $payload);
            return $row;
        });
        $counts = [
            'pending' => DB::table('nelfund_payment_action_requests')->where('status', 'pending')->count(),
            'approved' => DB::table('nelfund_payment_action_requests')->where('status', 'approved')->count(),
            'rejected' => DB::table('nelfund_payment_action_requests')->where('status', 'rejected')->count(),
            'all' => DB::table('nelfund_payment_action_requests')->count(),
        ];
        return view('main', [
            'page' => 'nelfund approvals',
            'title' => 'NELFUND APPROVALS',
            'nelfundApprovalRows' => $rows,
            'nelfundApprovalCounts' => $counts,
            'nelfundApprovalStatus' => $status,
            'nelfundApprovalSearch' => $search,
        ]);
    }

    public function approve(Request $request, int $id, NelfundPaymentApprovalService $approval)
    {
        $this->authorizeAdmin('approve');
        $data = $request->validate(['note' => 'nullable|string|max:500']);
        try {
            $result = $approval->approve($id, (string) session('username'), session('id'), $data['note'] ?? null);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['request' => 'This request could not be applied. Review the current payment record and try again.']);
        }
        return redirect()->back()->with('success', $result['count'].' NELFUND action'.($result['count'] === 1 ? '' : 's').' approved and applied.');
    }

    public function reject(Request $request, int $id, NelfundPaymentApprovalService $approval)
    {
        $this->authorizeAdmin('reject');
        $data = $request->validate(['reason' => 'required|string|min:5|max:500']);
        $approval->reject($id, (string) session('username'), session('id'), $data['reason']);
        return redirect()->back()->with('success', 'NELFUND action rejected. No payment record was changed.');
    }

    private function preview(object $request, array $payload): string
    {
        if ($request->action === 'create') {
            $rows = array_values((array) ($payload['rows'] ?? []));
            $first = $rows[0] ?? [];
            return count($rows).' payment'.(count($rows) === 1 ? '' : 's').' • '.($first['session'] ?? 'session').' • '.($first['type'] ?? 'funding');
        }
        if ($request->action === 'update') {
            $data = (array) ($payload['data'] ?? []);
            return 'Invoice #'.($payload['invoice_id'] ?? $request->invoice_id).' • new RRR '.($data['reference'] ?? '—').' • '.($data['session'] ?? 'session');
        }
        $ids = (array) ($payload['invoice_ids'] ?? []);
        return $request->source === 'bulk_delete'
            ? count($ids).' selected payment'.(count($ids) === 1 ? '' : 's').' • '.($payload['reason'] ?? 'Removal')
            : 'Invoice #'.($payload['invoice_id'] ?? $request->invoice_id).' • '.($payload['reason'] ?? 'Removal');
    }
}
