@php
    $activityLabels = [
        'payment_imported' => 'NELFUND payment uploaded',
        'payment_created' => 'Payment recorded',
        'payment_updated' => 'Payment corrected',
        'payment_removed' => 'Payment removed',
        'receipt_requested' => 'NELFUND receipt opened',
        'receipts_bulk_downloaded' => 'Bulk receipts downloaded',
        'ledger_exported' => 'Payment records exported',
        'payment_action_submitted' => 'Change submitted for administrator approval',
        'payment_action_approved' => 'Change approved and applied',
        'payment_action_rejected' => 'Change rejected by administrator',
    ];
    $money = fn ($amount) => '₦' . number_format((float) $amount, 2);
    $selectedSession = request('session', 'all');
@endphp
@if($nelfundActivityRows->count())
    <div class="nf-table-wrap">
        <table class="nf-table nf-responsive-table">
            <thead><tr><th>Activity</th><th>Performed by</th><th>Student / reference</th><th>Session</th><th class="nf-num">Amount</th><th>Date and time</th></tr></thead>
            <tbody>@foreach($nelfundActivityRows as $row)
                @php $event = json_decode($row->details ?? '{}', true) ?: []; @endphp
                <tr>
                    <td class="nf-person-col" data-label="Activity"><span class="nf-cell-name">{{ $activityLabels[$row->action] ?? ucfirst(str_replace('_', ' ', $row->action)) }}</span>@if(!empty($event['reason']))<small>{{ $event['reason'] }}</small>@endif @if($row->action === 'payment_updated' && isset($event['before']['amount']))<small>Previous amount: {{ $money($event['before']['amount']) }}</small>@endif @if($row->action === 'receipts_bulk_downloaded')<small>{{ number_format($event['record_count'] ?? 0) }} receipts · ZIP part {{ $event['part'] ?? 1 }}</small>@endif</td>
                    <td data-label="Performed by"><span>{{ $row->actor_display_name ?: ($row->actor_username ?: 'System') }}<small>{{ $row->actor_username }}</small></span></td>
                    <td data-label="Student / reference"><span>{{ $row->student_number ?: '—' }}<small>{{ $row->rrr ?: 'No reference' }}</small></span></td>
                    <td data-label="Session">{{ $row->session ?: '—' }}</td>
                    <td class="nf-num" data-label="Amount">{{ $row->amount !== null ? $money($row->amount) : '—' }}</td>
                    <td data-label="Date and time"><span>{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d M Y') }}<small>{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('g:i A') }}</small></span></td>
                </tr>
            @endforeach</tbody>
        </table>
    </div>
    <footer class="nf-pagination nfm-pagination"><span>Showing {{ number_format($nelfundActivityRows->firstItem()) }}–{{ number_format($nelfundActivityRows->lastItem()) }} of {{ number_format($nelfundActivityRows->total()) }} events</span>{{ $nelfundActivityRows->onEachSide(1)->links('pagination::bootstrap-4') }}</footer>
@else
    <div class="nf-empty"><i class="fas fa-history"></i><strong>No matching activity</strong>New payments, corrections, removals, uploads, exports and receipt requests will appear here.</div>
@endif
