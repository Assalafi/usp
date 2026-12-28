<?php

namespace App\Http\Controllers;

use App\Services\NelfundPaymentApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class NelfundPaymentApprovalController extends Controller
{
    protected function admin(): void
    {
        abort_unless(session()->has('log') && session('accType') === 'Admin' && trim((string) session('username')) !== '', 403);
    }

    public function index(Request $request)
    {
        $this->admin();
        return $this->listing($request);
    }

    public function officer(Request $request, NelfundOfficerController $workspace)
    {
        return $this->listing($request, $workspace->officer());
    }

    protected function matching(Request $request, ?object $staff = null)
    {
        $filters = $request->validate([
            'status'=>'nullable|in:pending,approved,rejected,all',
            'source'=>'nullable|in:single,bulk,upload,edit,delete,bulk_delete',
            'search'=>'nullable|string|max:80',
        ]);
        $status = $filters['status'] ?? 'pending';
        $search = trim($filters['search'] ?? '');
        $source = $filters['source'] ?? '';
        $query = DB::table('nelfund_payment_action_requests');
        if ($staff) $query->where('actor_username', $staff->username);
        if ($source !== '') $query->where('source', $source);
        if (preg_match('/^#([1-9][0-9]*)$/D', $search, $match)) {
            $query->where('id',$match[1]);
        } elseif ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($search, $like) {
                if (ctype_digit(ltrim($search, '#'))) $q->where('id', ltrim($search, '#'));
                $q->orWhere('actor_username', 'like', $like)->orWhere('reviewed_username', 'like', $like)
                    ->orWhere('reviewed_reason', 'like', $like)->orWhere('payload', 'like', $like);
            });
        }

        return [$query, $status, $search, $source];
    }

    private function listing(Request $request, ?object $staff = null)
    {
        [$query, $status, $search, $source] = $this->matching($request, $staff);
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts['all'] = $counts->sum();
        if ($status !== 'all') $query->where('status', $status);
        $rows = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $targets = [];
        foreach ($rows as $row) {
            $payload = json_decode($row->payload ?? '', true) ?: [];
            $row->before = $payload['before'] ?? [];
            $row->items = $payload['rows'] ?? array_map(fn ($id) => ['existing_id'=>$id] + ($payload['data'] ?? []),
                $payload['invoice_ids'] ?? [$row->invoice_id]);
            $row->reason = $payload['data']['reason'] ?? $payload['reason'] ?? $row->reason;
            foreach ($row->items as $item) {
                if (!empty($item['existing_id']) && !isset($row->before[$item['existing_id']])) $targets[] = $item['existing_id'];
            }
        }
        $invoices = collect();
        foreach (array_chunk(array_unique($targets), 500) as $ids) {
            $invoices = $invoices->union(DB::table('invoices')->whereIn('id', $ids)->where('fees_type','nelfund')
                ->where('description', \App\Services\NelfundPaymentService::DESCRIPTION)
                ->get(['id','name','rrr','session','level','amount','base_amount','status'])->keyBy('id'));
        }
        return view('main', [
            'page'=>$staff ? 'nelfund officer approvals' : 'nelfund approvals',
            'title'=>'NELFUND APPROVALS', 'nelfundOfficer'=>$staff,
            'isReviewer'=>!$staff, 'rows'=>$rows, 'counts'=>$counts, 'status'=>$status,
            'search'=>$search, 'source'=>$source, 'invoices'=>$invoices,
            'recentBatches'=>!$staff && \Illuminate\Support\Facades\Schema::hasTable('nelfund_review_batches')
                ? NelfundReviewBatchController::recent() : collect(),
        ]);
    }

    public function approve(Request $request, int $id, NelfundPaymentApprovalService $approval)
    {
        return $this->decide($request, [$id], 'approve', $approval);
    }

    public function reject(Request $request, int $id, NelfundPaymentApprovalService $approval)
    {
        return $this->decide($request, [$id], 'reject', $approval);
    }

    public function bulk(Request $request, string $decision, NelfundPaymentApprovalService $approval)
    {
        $this->admin();
        $data = $request->validate(['ids'=>'required|array|min:1|max:15', 'ids.*'=>'required|integer|min:1|distinct']);
        return $this->decide($request, $data['ids'], $decision, $approval);
    }

    private function decide(Request $request, array $ids, string $decision, NelfundPaymentApprovalService $approval)
    {
        $this->admin();
        $data = $request->validate(['note'=>'nullable|string|max:500','reason'=>'nullable|string|max:500']);
        if ($decision === 'reject') $request->validate(['reason'=>'required|string|min:5|max:500']);
        try {
            $count = $approval->review($ids, $decision, (string) session('username'), session('id'),
                $decision === 'reject' ? trim($data['reason']) : ($data['note'] ?? null));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if (!$e instanceof HttpExceptionInterface) report($e);
            $message = $e instanceof HttpExceptionInterface && in_array($e->getStatusCode(), [404,422], true)
                ? $e->getMessage() : 'Check the selected requests and try again.';
            throw ValidationException::withMessages(['request'=>'No changes applied. '.$message]);
        }
        return back()->with('success', count($ids).' request(s) '.($decision === 'approve'
            ? 'approved. '.$count.' payment record(s) applied.' : 'rejected. No payments changed.'));
    }
}
