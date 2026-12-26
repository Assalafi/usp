<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class PaymentClaimProgress
{
    public const OPEN = ['submitted', 'under_review', 'verified'];
    public const LABELS = [
        'submitted' => 'Submitted', 'under_review' => 'Under review',
        'verified' => 'Verified', 'approved' => 'Approved', 'rejected' => 'Rejected',
    ];
    public const GUIDANCE = [
        'submitted' => 'We received your report. You don’t need to send it again.',
        'under_review' => 'The accounts team is checking your payment. No action is needed now.',
        'verified' => 'Your payment has been checked and is waiting for approval.',
        'approved' => 'Your payment has been added to your payment history.',
        'rejected' => 'Read the reason below before sending a corrected report.',
    ];

    public static function forStudent(string $id, bool $dashboard = false)
    {
        $query = DB::table('payment_complaints as mine')
            ->where('mine.user_id', $id)
            ->select('mine.*')
            ->selectSub(DB::table('payment_complaints as earlier')
                ->whereIn('earlier.status', self::OPEN)
                ->whereColumn('earlier.id', '<', 'mine.id')->selectRaw('COUNT(*)'), 'ahead');
        if ($dashboard) {
            // Show every open report and the most recent decision, even if another report is still open.
            $query->where(function ($q) use ($id) {
                $q->whereIn('mine.status', self::OPEN)->orWhere('mine.id', '=', function ($latest) use ($id) {
                    $latest->from('payment_complaints')->where('user_id', $id)
                        ->whereNotIn('status', self::OPEN)->selectRaw('MAX(id)');
                });
            });
        }
        return $query->orderByDesc('mine.updated_at')->orderByDesc('mine.id')->get();
    }
}
