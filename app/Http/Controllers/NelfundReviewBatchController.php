<?php

namespace App\Http\Controllers;

use App\Services\NelfundPaymentApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class NelfundReviewBatchController extends NelfundPaymentApprovalController
{
    private const REQUESTS = 'nelfund_payment_action_requests';

    private static function owner(): string
    {
        return hash('sha256', json_encode([trim(session('username')), (string) session('id')]));
    }

    public static function recent()
    {
        return DB::table('nelfund_review_batches')->where('owner', self::owner())
            ->where('filters','!=','{}')
            ->where(function ($q) {
                $q->whereNotNull('started_at')->orWhere('created_at','>=',now()->subDay());
            })->orderByDesc('updated_at')->limit(10)->get();
    }

    private function batch(string $id, bool $lock = false): object
    {
        $this->admin();
        abort_unless(Str::isUuid($id), 404);
        $query = DB::table('nelfund_review_batches')->where('id', $id)->where('owner', self::owner());
        $batch = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($batch, 404);
        return $batch;
    }

    private function items(string $batch)
    {
        return DB::table('nelfund_review_items')->where('batch_id', $batch);
    }

    private function fingerprint(object $row): string
    {
        return hash('sha256', serialize([$row->actor_username, $row->actor_id, $row->action,
            $row->source, $row->invoice_id, $row->payload, $row->reason]));
    }

    private function describe(object $row): array
    {
        $data = json_decode($row->payload, true) ?: [];
        $records = $data['rows'] ?? array_map(fn($id) => ['existing_id'=>$id] + ($data['data'] ?? []),
            $data['invoice_ids'] ?? [$row->invoice_id]);
        $warnings = 0;
        $amount = 0;
        $updates = 0;
        foreach ($records as $record) {
            if (!empty($record['warning'])) $warnings++;
            if ($row->action !== 'delete' && !empty($record['existing_id'])) $updates++;
            $before = $data['before'][$record['existing_id'] ?? 0] ?? [];
            $value = $record['amount'] ?? (($before['base_amount'] ?? 0) ?: ($before['amount'] ?? null));
            if (!is_numeric($value)) $amount = null;
            if ($amount !== null) $amount += (int) round($value * 100);
        }
        return [
            'request_id'=>$row->id, 'fingerprint'=>$this->fingerprint($row),
            'officer'=>(string) $row->actor_username, 'source'=>(string) $row->source,
            'action'=>$row->action, 'payments'=>count($records), 'warnings'=>$warnings,
            'updates'=>$updates, 'amount'=>$amount === null ? null : $amount / 100,
        ];
    }

    public function prepare(Request $request)
    {
        $this->admin();
        $input = $request->validate([
            'scope'=>'required|in:selected,all,clean',
            'ids'=>'required_if:scope,selected|array|min:1',
            'ids.*'=>'integer|min:1|distinct',
        ]);
        [$query, $status, $search, $source] = $this->matching($request);
        abort_unless(in_array($status, ['pending','all'], true), 422);
        $scope = $input['scope'];
        $query->where('status', 'pending');
        if ($scope === 'selected') $query->whereIntegerInRaw('id', $input['ids']);
        $id = (string) Str::uuid();
        $excluded = 0;
        $size = 0;
        // Freeze membership now, not while posting. New arrivals never enter a confirmed run.
        $last = (clone $query)->max('id');
        if ($last) {
            $saveChunk = function ($rows) use ($scope, $id, &$excluded, &$size) {
                $items = [];
                foreach ($rows as $row) {
                    $item = $this->describe($row);
                    if (NelfundPaymentApprovalService::ownRequest($row) || !$item['payments']
                        || ($scope === 'clean' && ($row->action !== 'create' || $item['updates'] || $item['warnings'] || !$item['amount']))) {
                        $excluded++;
                        continue;
                    }
                    $items[] = ['batch_id'=>$id] + $item;
                }
                if (!$items) return;
                if (!$size) {
                    DB::table('nelfund_review_batches')->insert([
                        'id'=>$id, 'owner'=>self::owner(), 'scope'=>$scope, 'filters'=>'{}',
                        'created_at'=>now(), 'updated_at'=>now(),
                    ]);
                }
                $this->items($id)->insert($items);
                $size += count($items);
            };
            DB::transaction(function () use ($query, $last, $saveChunk) {
                $query->where('id','<=',$last)->chunkById(100, $saveChunk);
            });
        }
        if (!$size) return back()->withErrors(['batch'=>'No eligible pending requests. Check the filters and selection. You cannot approve your own requests.']);
        if ($scope === 'selected' && $size !== count($input['ids'])) {
            DB::table('nelfund_review_batches')->where('id',$id)->delete();
            return back()->withErrors(['batch'=>'Some requests were reviewed or are not eligible. Refresh and select again.']);
        }
        DB::table('nelfund_review_batches')->where('id',$id)->update([
            'filters'=>json_encode(compact('source','search','excluded'), JSON_THROW_ON_ERROR),
        ]);
        return redirect()->route('nelfund-batches.show', $id);
    }

    public function show(string $batch)
    {
        $review = $this->batch($batch);
        abort_if($review->filters === '{}', 409, 'This selection is not ready. Return to approvals and select again.');
        return view('main', ['page'=>'nelfund batch','title'=>'NELFUND BATCH REVIEW',
            'review'=>$review,'filters'=>json_decode($review->filters, true)]);
    }

    private function summary(string $batch)
    {
        return $this->items($batch)->selectRaw("COUNT(*) AS requests, SUM(payments) AS payments,
            MIN(CASE WHEN state='waiting' THEN request_id END) AS next_id,
            SUM(CASE WHEN state='approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN state='failed' THEN 1 ELSE 0 END) AS failed,
            SUM(CASE WHEN state='waiting' THEN 1 ELSE 0 END) AS waiting,
            SUM(CASE WHEN state='approved' THEN payments ELSE 0 END) AS processed,
            SUM(applied) AS applied, SUM(warnings) AS warnings,
            SUM(CASE WHEN action='delete' THEN payments ELSE 0 END) AS removals,
            SUM(updates) AS corrections, SUM(CASE WHEN amount IS NULL THEN 1 ELSE 0 END) AS unknown,
            SUM(CASE WHEN action='delete' THEN amount ELSE 0 END) AS removed,
            SUM(CASE WHEN action!='delete' THEN amount ELSE 0 END) AS proposed")->first();
    }

    public function records(Request $request, string $batch)
    {
        $review = $this->batch($batch);
        $data = $request->validate(['state'=>'nullable|in:failed,waiting,approved','page'=>'integer|min:1']);
        $rows = $this->items($batch)->when($data['state'] ?? null, fn($q,$state)=>$q->where('state',$state))
            ->orderBy('request_id')->paginate(20, ['request_id','officer','source','action','payments','amount',
                'state','message','applied','warnings','updates'], 'page', $data['page'] ?? 1);
        return response()->json(['started'=>(bool)$review->started_at,'summary'=>$this->summary($batch),
            'rows'=>$rows->items(),'pages'=>$rows->lastPage()])->header('Cache-Control','private, no-store');
    }

    public function start(Request $request, string $batch)
    {
        $this->admin();
        $input = $request->validate(['confirm'=>'accepted','note'=>'nullable|string|max:500']);
        return DB::transaction(function () use ($batch,$input) {
            $review = $this->batch($batch,true);
            abort_if($review->filters === '{}' || $review->started_at,409,'Reload this batch to see its current progress.');
            abort_if(now()->subDay()->gt($review->created_at),409,'This preview has expired. Select the requests again.');
            DB::table('nelfund_review_batches')->where('id',$batch)->update([
                'started_at'=>now(),'updated_at'=>now(),'note'=>$input['note'] ?? null,
            ]);
            return response()->json(['started'=>true]);
        });
    }

    public function step(Request $request, string $batch, NelfundPaymentApprovalService $service)
    {
        $this->admin();
        $input = $request->validate(['retry'=>'nullable|integer|min:1','expected'=>'required_without:retry|nullable|integer|min:1']);
        $retry = $input['retry'] ?? null;
        $expected = $input['expected'] ?? null;
        $id = null;
        try {
            // One whole officer submission per call. Commit its progress and ledger changes together.
            $id = DB::transaction(function () use ($batch,$service,$retry,$expected,&$id) {
                $review = $this->batch($batch,true);
                abort_unless($review->started_at,409,'Confirm this selection first.');
                $item = $this->items($batch)->where('state',$retry ? 'failed' : 'waiting')
                    ->when($retry,fn($q)=>$q->where('request_id',$retry))->orderBy('request_id')->lockForUpdate()->first();
                if (!$item) return null;
                // Never let a retransmission or second tab advance to a different request.
                if (!$retry && (int)$expected !== (int)$item->request_id) return null;
                $id = $item->request_id;
                $row = DB::table(self::REQUESTS)->where('id',$id)->lockForUpdate()->first();
                abort_unless($row && $row->status === 'pending',422,'Already reviewed or unavailable. No changes made here.');
                abort_unless(hash_equals($item->fingerprint,$this->fingerprint($row)),422,'Request changed. Review it again from the list.');
                $result = $service->approve($id, session('username'), session('id'), $review->note);
                $this->items($batch)->where('request_id',$id)->update([
                    'state'=>'approved','applied'=>$result['count'],'message'=>null,
                ]);
                DB::table('nelfund_review_batches')->where('id',$batch)->update(['updated_at'=>now()]);
                return $id;
            });
        } catch (\Throwable $e) {
            if (!$id) throw $e;
            if ($e instanceof ValidationException) $message = collect($e->errors())->flatten()->first();
            elseif ($e instanceof HttpExceptionInterface && in_array($e->getStatusCode(), [403,404,422])) $message = $e->getMessage();
            else {
                report($e);
                abort(503,'Processing stopped. Refresh the batch to check progress before resuming.');
            }
            $this->items($batch)->where('request_id',$id)->where('state','waiting')->update(['state'=>'failed','message'=>$message]);
            if ($retry) $this->items($batch)->where('request_id',$id)->where('state','failed')->update(['message'=>$message]);
        }
        return response()->json(['id'=>$id,'summary'=>$this->summary($batch)]);
    }
}
