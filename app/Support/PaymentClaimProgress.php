<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class PaymentClaimProgress
{
    public const REVIEW = ['submitted', 'under_review'];
    public const OPEN = ['submitted', 'under_review', 'verified'];
    public const LABELS = [
        'submitted' => 'Submitted', 'under_review' => 'Under review',
        'verified' => 'Verified', 'approved' => 'Approved', 'rejected' => 'Rejected',
    ];
    // Keep the original submission event for the audit trail. In the queue,
    // both newly submitted and previously checked reports need verification.
    public static function stage(string $status): string
    {
        return $status === 'submitted' ? 'under_review' : $status;
    }

    public const GUIDANCE = [
        'submitted' => 'We received your report. You don’t need to send it again.',
        'under_review' => 'The accounts team is checking your payment. No action is needed now.',
        'verified' => 'Your payment has been checked and is waiting for approval.',
        'approved' => 'Your payment has been added to your payment history.',
        'rejected' => 'Read the reason below before sending a corrected report.',
    ];

    public static function nelfundReports(?string $session = null)
    {
        return DB::table('payment_complaints')->where('sponsor', 'NELFUND')
            ->when($session && strtolower($session) !== 'all', fn ($query) => $query->where('session', $session));
    }

    public static function nelfundCounts(?string $session = null)
    {
        return self::nelfundReports($session)->select('status')->selectRaw('COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
    }

    public static function forStudent(string $id, bool $dashboard = false)
    {
        $query = DB::table('payment_complaints as mine')
            ->where('mine.user_id', $id)
            ->leftJoin('payment_complaints as correction', function ($join) {
                $join->on('correction.resubmitted_from_id', '=', 'mine.id')
                    ->on('correction.user_id', '=', 'mine.user_id');
            })
            ->select([
                'mine.id', 'mine.status', 'mine.service_label', 'mine.session', 'mine.sponsor', 'mine.resubmitted_from_id',
                'mine.rejection_reason', 'mine.created_at', 'mine.updated_at', 'correction.id as corrected_by_id',
            ])
            ->selectSub(DB::table('payment_complaints as earlier')
                ->whereIn('earlier.status', self::OPEN)
                ->whereColumn('earlier.id', '<', 'mine.id')->selectRaw('COUNT(*)'), 'ahead');
        if (!$dashboard) {
            $query->addSelect([
                'mine.service_key', 'mine.level', 'mine.reference', 'mine.amount_claimed',
                'mine.student_note', 'mine.invoice_id',
            ]);
        } else {
            $now = now();
            $query->where(function ($q) use ($now) {
                $q->whereIn('mine.status', self::OPEN)->orWhere(function ($closed) use ($now) {
                    $closed->whereNull('mine.dashboard_dismissed_at')
                        ->whereNull('correction.id')
                        ->where(function ($recent) use ($now) {
                            $recent->where(function ($approved) use ($now) {
                                $approved->where('mine.status', 'approved')
                                    ->where('mine.approved_at', '>', $now->copy()->subDays(3));
                            })->orWhere(function ($rejected) use ($now) {
                                $rejected->where('mine.status', 'rejected')
                                    ->where('mine.rejected_at', '>', $now->copy()->subDays(7));
                            });
                        });
                });
            });
        }
        return $query->orderByDesc('mine.updated_at')->orderByDesc('mine.id')->get();
    }
}
