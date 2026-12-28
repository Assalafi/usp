<?php

namespace App\Services;

use App\Support\NelfundActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Illuminate\Validation\ValidationException;

/**
 * Holds every NELFUND Officer mutation until an administrator approves it.
 */
final class NelfundPaymentApprovalService
{
    public function __construct(private NelfundPaymentService $payments)
    {
    }

    public function queueCreate(array $rows, string $source, string $actorUsername, $actorId = null): int
    {
        return $this->queue('create', $source, null, ['rows' => array_values($rows)], $actorUsername, $actorId);
    }

    public function queueUpdate(int $invoiceId, array $data, string $actorUsername, $actorId = null): int
    {
        return $this->queue('update', 'edit', $invoiceId, ['invoice_id' => $invoiceId, 'data' => $data], $actorUsername, $actorId);
    }

    public function queueDelete(int $invoiceId, string $reason, string $actorUsername, $actorId = null): int
    {
        $this->assertNoPendingDelete([$invoiceId], $actorUsername);
        return $this->queue('delete', 'delete', $invoiceId, ['invoice_id' => $invoiceId, 'reason' => $reason], $actorUsername, $actorId);
    }

    public function queueBulkDelete(array $invoiceIds, string $reason, string $actorUsername, $actorId = null): int
    {
        $this->assertNoPendingDelete($invoiceIds, $actorUsername);
        return $this->queue('delete', 'bulk_delete', null, ['invoice_ids' => array_values($invoiceIds), 'reason' => $reason], $actorUsername, $actorId);
    }

    private function assertNoPendingDelete(array $ids, string $actorUsername): void
    {
        if (!Schema::hasTable('nelfund_payment_action_requests')) return;
        $wanted = array_flip(array_filter(array_map('intval', $ids), fn ($id) => $id > 0));
        if (!$wanted) return;

        foreach (DB::table('nelfund_payment_action_requests')->where('status', 'pending')->where('action', 'delete')->where('actor_username', $actorUsername)->pluck('payload') as $raw) {
            $payload = json_decode((string) $raw, true) ?: [];
            $existing = !empty($payload['invoice_ids']) ? (array) $payload['invoice_ids']
                : [$payload['invoice_id'] ?? null];
            foreach ($existing as $id) {
                if (isset($wanted[(int) $id])) {
                    throw ValidationException::withMessages(['payment' => 'A removal request for one of these payments is already awaiting administrator approval.']);
                }
            }
        }
    }

    /** Lock in ID order; a conflict rolls back every decision in this selection. */
    public function review(array $ids, string $decision, string $username, $userId, ?string $note): int
    {
        abort_unless(in_array($decision, ['approve','reject'], true) && count($ids) >= 1 && count($ids) <= 15, 422);
        abort_if($decision === 'reject' && mb_strlen(trim((string) $note)) < 5, 422, 'Enter a reason for rejection.');
        sort($ids, SORT_NUMERIC);
        return DB::transaction(function () use ($ids, $decision, $username, $userId, $note) {
            $count = 0;
            foreach ($ids as $id) {
                $request = $this->pending((int) $id);
                $payload = $this->payload($request);
                $count += count($payload['rows'] ?? $payload['invoice_ids'] ?? [$payload]);
            }
            abort_if($decision === 'approve' && $count > 250, 422, 'Select at most 250 payment records at once.');
            foreach ($ids as $id) {
                try {
                    if ($decision === 'approve') $this->approve((int) $id, $username, $userId, $note);
                    else $this->reject((int) $id, $username, $userId, (string) $note);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['request'=>"No changes applied. Request #$id: ".collect($e->errors())->flatten()->first()]);
                }
            }
            return $count;
        }, 3);
    }

    public function approve(int $id, string $reviewerUsername, $reviewerId = null, ?string $note = null): array
    {
        return DB::transaction(function () use ($id, $reviewerUsername, $reviewerId, $note) {
            $request = $this->pending($id);
            $payload = $this->payload($request);
            $deleteIds = $request->action === 'delete' ? $this->deleteIds($payload, $request) : [];
            // Two officer clicks (or two older requests) can target the same
            // payment. Once the first request has cancelled it, approving the
            // duplicate should be harmless and auditable, not an error.
            $alreadyRemoved = $deleteIds && $this->allAlreadyRemoved($deleteIds);
            if (!$alreadyRemoved && isset($payload['before']) && $payload['before'] != $this->snapshot($payload, true)) {
                abort(422, "Payment details changed after request #$id was submitted. Reject it and request a fresh submission.");
            }
            $result = ['action' => $request->action, 'count' => 0];

            if ($request->action === 'create') {
                abort_if(empty($payload['rows']), 422, 'No payments found in this request.');
                foreach ((array) ($payload['rows'] ?? []) as $row) {
                    $this->payments->post($row, 'admin_approval:' . (string) $request->source);
                    $result['count']++;
                }
            } elseif ($request->action === 'update') {
                $this->payments->update((int) ($payload['invoice_id'] ?? $request->invoice_id), (array) ($payload['data'] ?? []));
                $result['count'] = 1;
            } elseif ($request->action === 'delete') {
                if ($alreadyRemoved) {
                    $result['count'] = 0;
                    $note = trim((string) $note) !== '' ? $note : 'Already removed by an earlier approved request.';
                } elseif (!empty($payload['invoice_ids'])) {
                    $result['count'] = $this->payments->removeMany((array) $payload['invoice_ids'], (string) ($payload['reason'] ?? 'Approved by administrator'));
                } else {
                    $this->payments->remove((int) ($payload['invoice_id'] ?? $request->invoice_id), (string) ($payload['reason'] ?? 'Approved by administrator'));
                    $result['count'] = 1;
                }
            } else {
                throw new RuntimeException('Unknown NELFUND action request.');
            }

            DB::table('nelfund_payment_action_requests')->where('id', $id)->update([
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_username' => $reviewerUsername,
                'reviewed_reason' => $note,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            $this->activity('payment_action_approved', $request, [
                'reviewer' => $reviewerUsername, 'note' => $note, 'count' => $result['count'],
            ]);
            return $result;
        }, 3);
    }

    private function deleteIds(array $payload, object $request): array
    {
        $ids = !empty($payload['invoice_ids']) ? (array) $payload['invoice_ids']
            : [$payload['invoice_id'] ?? $request->invoice_id];
        return array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
    }

    private function allAlreadyRemoved(array $ids): bool
    {
        $records = DB::table('invoices')
            ->whereIn('id', $ids)
            ->whereRaw('LOWER(TRIM(COALESCE(fees_type, ""))) = ?', ['nelfund'])
            ->whereRaw('TRIM(COALESCE(description, "")) = ?', [NelfundPaymentService::DESCRIPTION])
            ->get(['id', 'status']);

        if ($records->count() !== count($ids)) return false;
        return $records->every(fn ($record) => strtolower(trim((string) $record->status)) === 'cancelled');
    }

    public function reject(int $id, string $reviewerUsername, $reviewerId = null, string $reason = ''): void
    {
        DB::transaction(function () use ($id, $reviewerUsername, $reviewerId, $reason) {
            $request = $this->pending($id);
            DB::table('nelfund_payment_action_requests')->where('id', $id)->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewerId,
                'reviewed_username' => $reviewerUsername,
                'reviewed_reason' => $reason,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            $this->activity('payment_action_rejected', $request, [
                'reviewer' => $reviewerUsername, 'reason' => $reason,
            ]);
        }, 3);
    }

    private function queue(string $action, string $source, ?int $invoiceId, array $payload, string $actorUsername, $actorId): int
    {
        if (!Schema::hasTable('nelfund_payment_action_requests')) {
            throw new RuntimeException('NELFUND approval storage is not available. Run the latest migrations.');
        }
        $payload['before'] = $this->snapshot($payload, false);
        return DB::transaction(function () use ($payload, $action, $source, $invoiceId, $actorId, $actorUsername) {
            $id = DB::table('nelfund_payment_action_requests')->insertGetId([
                'action' => $action, 'source' => $source, 'invoice_id' => $invoiceId,
                'actor_id' => $actorId, 'actor_username' => $actorUsername, 'status' => 'pending',
                'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->activity('payment_action_submitted', null, [
                'request_id' => $id, 'action' => $action, 'source' => $source,
                'actor' => $actorUsername, 'count' => count($payload['rows'] ?? $payload['invoice_ids'] ?? [$payload]),
            ]);
            return (int) $id;
        });
    }

    private function snapshot(array $payload, bool $lock): array
    {
        $ids = $payload['invoice_ids'] ?? (isset($payload['invoice_id']) ? [$payload['invoice_id']]
            : array_filter(array_column($payload['rows'] ?? [], 'existing_id')));
        if (!$ids) return [];
        $query = DB::table('invoices')
            ->whereRaw('LOWER(TRIM(COALESCE(fees_type, ""))) = ?', ['nelfund'])
            ->whereRaw('TRIM(COALESCE(description, "")) = ?', [NelfundPaymentService::DESCRIPTION])
            ->whereIn('id', $ids)->orderBy('id');
        if ($lock) $query->lockForUpdate();
        if (!isset($payload['rows'])) {
            $query->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('paid','successful','success')");
        }
        $records = $query->get(['id','username','name','rrr','session','level','amount','base_amount','status','updated_at']);
        abort_unless($records->count() === count(array_unique($ids)), 422, 'A selected payment is no longer available.');
        return $records->keyBy('id')->map(fn ($record) => (array) $record)->all();
    }

    public static function ownRequest(object $request): bool
    {
        return strcasecmp(trim((string) $request->actor_username), trim((string) session('username'))) === 0
            || ($request->actor_id && (string) $request->actor_id === (string) session('id'));
    }

    private function pending(int $id): object
    {
        $request = DB::table('nelfund_payment_action_requests')->where('id', $id)->lockForUpdate()->first();
        abort_unless($request && $request->status === 'pending', 422, 'This request has already been reviewed.');
        abort_if(self::ownRequest($request), 403, 'You cannot review your own request.');
        return $request;
    }

    private function payload(object $request): array
    {
        $payload = json_decode((string) $request->payload, true);
        abort_unless(is_array($payload), 422, 'The approval request payload is invalid.');
        return $payload;
    }

    private function activity(string $action, ?object $request, array $details): void
    {
        if (!Schema::hasTable('nelfund_activity_events')) return;
        if ($request) $details += ['request_id'=>$request->id, 'officer'=>$request->actor_username, 'action'=>$request->action];
        NelfundActivity::record($action, $request ? (int) ($request->invoice_id ?: 0) : null, $details);
    }
}
