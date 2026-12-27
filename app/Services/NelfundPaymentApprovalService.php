<?php

namespace App\Services;

use App\Support\NelfundActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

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
        return $this->queue('delete', 'delete', $invoiceId, ['invoice_id' => $invoiceId, 'reason' => $reason], $actorUsername, $actorId);
    }

    public function queueBulkDelete(array $invoiceIds, string $reason, string $actorUsername, $actorId = null): int
    {
        return $this->queue('delete', 'bulk_delete', null, ['invoice_ids' => array_values($invoiceIds), 'reason' => $reason], $actorUsername, $actorId);
    }

    public function approve(int $id, string $reviewerUsername, $reviewerId = null, ?string $note = null): array
    {
        return DB::transaction(function () use ($id, $reviewerUsername, $reviewerId, $note) {
            $request = $this->pending($id);
            $payload = $this->payload($request);
            $result = ['action' => $request->action, 'count' => 0];

            if ($request->action === 'create') {
                foreach ((array) ($payload['rows'] ?? []) as $row) {
                    $this->payments->post($row, 'admin_approval:' . (string) $request->source);
                    $result['count']++;
                }
            } elseif ($request->action === 'update') {
                $this->payments->update((int) ($payload['invoice_id'] ?? $request->invoice_id), (array) ($payload['data'] ?? []));
                $result['count'] = 1;
            } elseif ($request->action === 'delete') {
                if (!empty($payload['invoice_ids'])) {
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
        $id = DB::table('nelfund_payment_action_requests')->insertGetId([
            'action' => $action, 'source' => $source, 'invoice_id' => $invoiceId,
            'actor_id' => $actorId, 'actor_username' => $actorUsername, 'status' => 'pending',
            'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->activity('payment_action_submitted', null, [
            'request_id' => $id, 'action' => $action, 'source' => $source,
            'actor' => $actorUsername, 'count' => count((array) ($payload['rows'] ?? $payload['invoice_ids'] ?? [$payload])),
        ]);
        return (int) $id;
    }

    private function pending(int $id): object
    {
        $request = DB::table('nelfund_payment_action_requests')->where('id', $id)->lockForUpdate()->first();
        abort_unless($request && $request->status === 'pending', 422, 'This request has already been reviewed.');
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
        NelfundActivity::record($action, $request ? (int) ($request->invoice_id ?: 0) : null, $details);
    }
}
