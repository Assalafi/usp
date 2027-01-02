@php
    $case = (array) $pgPaymentCase;
    $items = $pgPaymentItems;
    $payments = $pgPaymentRecords;
    $events = $pgPaymentEvents;
    $status = $case['status'] ?? 'submitted';
    $reportLabels = [
        'submitted' => 'Awaiting review', 'under_review' => 'Awaiting review',
        'verified' => 'Verified', 'approved' => 'Approved', 'rejected' => 'Rejected',
        'partially_resolved' => 'Partially resolved',
    ];
    $name = trim(($case['first_name'] ?? '') . ' ' . ($case['middle_name'] ?? '') . ' ' . ($case['last_name'] ?? '')) ?: 'Student name unavailable';
    $id = $case['id'];
    $canVerify = \App\Support\PortalPermission::allows('/verify payments', 'verify')
        || (session('accType') === 'Staff' && \App\Support\PortalPermission::hasRole('BURSARY OFFICER'));
    $canApprove = \App\Support\PortalPermission::allows('/verify payments', 'approve');
    $canReject = \App\Support\PortalPermission::allows('/verify payments', 'reject');
    $sessionStatuses = $items->map(function ($item) use ($status) {
        return $item['status'] ?? (in_array($status, ['verified', 'approved', 'rejected'], true) ? $status : 'submitted');
    });
    $awaitingReview = $sessionStatuses->filter(fn ($value) => in_array($value, ['submitted', 'under_review'], true))->count();
    $readyForDecision = $sessionStatuses->filter(fn ($value) => $value === 'verified')->count();
    $resolvedSessions = $sessionStatuses->filter(fn ($value) => in_array($value, ['approved', 'rejected'], true))->count();
@endphp
@include('payment-support.ui')
<div class="ps-work pg-review">
    <style>
        .pg-review .pg-review-nav{margin-bottom:14px}
        .pg-review .pg-review-header{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:14px;padding:22px 24px;border:1px solid #dce6ef;border-radius:15px;background:#fff}
        .pg-review .pg-review-header p{margin-top:5px;color:#52697f}
        .pg-review .pg-review-number{font-size:13px;color:#52697f;margin-top:6px}
        .pg-review .pg-review-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 14px}
        .pg-review .pg-review-stat{display:flex;align-items:center;gap:12px;padding:13px 15px;border:1px solid #dce6ef;border-radius:12px;background:#fff}
        .pg-review .pg-review-stat-icon{display:grid;place-items:center;width:38px;height:38px;flex:none;border-radius:10px;background:#eaf3fb;color:#17649c}
        .pg-review .pg-review-stat strong{display:block;font-size:20px;line-height:1.15;color:#142f49}
        .pg-review .pg-review-stat span{font-size:12px;color:#52697f}
        .pg-review .pg-review-identity{display:flex;align-items:center;gap:12px;margin-bottom:13px;padding-bottom:13px;border-bottom:1px solid #e3ebf2}
        .pg-review .pg-review-identity-icon{display:grid;place-items:center;width:44px;height:44px;flex:none;border-radius:12px;background:#eaf3fb;color:#17649c;font-size:18px}
        .pg-review .pg-review-identity p{margin-top:3px;color:#52697f;font-size:14px}
        .pg-review .pg-review-overview{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:15px}
        .pg-review .pg-review-fact{padding:11px 13px;border:1px solid #e1eaf2;border-radius:10px;background:#f8fbfd}
        .pg-review .pg-review-fact span{display:block;font-size:12px;color:#637b91;margin-bottom:3px}
        .pg-review .pg-review-fact strong{display:block;overflow-wrap:anywhere;font-size:14px}
        .pg-review .pg-review-section{margin-top:14px}
        .pg-review .pg-review-section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:10px}
        .pg-review .pg-review-session{padding:17px;margin-top:11px;border:1px solid #dce6ef;border-left:4px solid #78a9cf;border-radius:13px;background:#fff}
        .pg-review .pg-review-session.is-awaiting{border-left-color:#d88a12}.pg-review .pg-review-session.is-verified{border-left-color:#1768bb}.pg-review .pg-review-session.is-approved{border-left-color:#09805a}.pg-review .pg-review-session.is-rejected{border-left-color:#bd3249}
        .pg-review .pg-review-session-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
        .pg-review .pg-review-session-head p{margin-top:4px;color:#52697f;font-size:14px}
        .pg-review .pg-review-money{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-top:13px}
        .pg-review .pg-review-money div{padding:10px 12px;background:#f5f8fb;border-radius:9px}
        .pg-review .pg-review-money span{display:block;font-size:12px;color:#60778c}
        .pg-review .pg-review-money strong{display:block;margin-top:2px;font-size:16px;color:#142f49}
        .pg-review .pg-review-explanation{padding:12px 13px;margin-top:12px;border-left:3px solid #6b9ec8;border-radius:0 9px 9px 0;background:#f4f8fc;white-space:pre-line}
        .pg-review .pg-review-evidence{display:grid;gap:8px;margin-top:11px}
        .pg-review .pg-review-file{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 12px;border:1px solid #e1eaf2;border-radius:9px}
        .pg-review .pg-review-file p{margin-top:2px;font-size:13px;color:#60778c}
        .pg-review .pg-review-decision{margin-top:14px;padding:13px;border:1px solid #dbe7f1;border-radius:10px;background:#f8fbfe}
        .pg-review .pg-review-decision-head{display:flex;justify-content:space-between;gap:10px;align-items:baseline;margin-bottom:10px}
        .pg-review .pg-review-decision-head span{font-size:13px;color:#60778c}
        .pg-review .pg-review-action-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:10px;align-items:end}
        .pg-review .pg-review-action-grid form{display:grid;gap:8px;align-content:end}
        .pg-review .pg-review-action-grid .ps-btn{width:100%}
        .pg-review .pg-review-action-grid textarea.ps-input{min-height:78px}
        .pg-review .pg-review-reject{border:1px solid #edc4ca;border-radius:9px;background:#fff;overflow:hidden}
        .pg-review .pg-review-reject summary{padding:10px 12px;color:#a5233a;font-weight:700}
        .pg-review .pg-review-reject form{padding:0 12px 12px}
        .pg-review .pg-review-status-note{margin-top:10px;font-size:13px;color:#52697f}
        .pg-review .pg-review-optional{margin-top:13px;border:1px solid #dce6ef;border-radius:11px;background:#fff}
        .pg-review .pg-review-optional summary{padding:13px 15px;color:#174d78}
        .pg-review .pg-review-optional-body{padding:0 15px 14px}
        .pg-review .pg-review-table{width:100%;border-collapse:collapse;font-size:14px}
        .pg-review .pg-review-table th,.pg-review .pg-review-table td{padding:10px 8px;border-bottom:1px solid #e1eaf2;text-align:left;vertical-align:top}
        .pg-review .pg-review-table th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#52697f;background:#f5f8fb}
        .pg-review .pg-review-history{list-style:none;margin:0;padding:0}
        .pg-review .pg-review-history li{padding:10px 0;border-bottom:1px solid #e6edf3}
        .pg-review .pg-review-history li:last-child{border:0}
        @media(max-width:700px){.pg-review .pg-review-header{display:block;padding:18px}.pg-review .pg-review-header .ps-pill{margin-top:10px}.pg-review .pg-review-overview{grid-template-columns:repeat(2,minmax(0,1fr))}.pg-review .pg-review-section-head{display:block}.pg-review .pg-review-file{display:block}.pg-review .pg-review-file .ps-btn{margin-top:8px;width:100%}.pg-review .pg-review-stats{gap:7px}.pg-review .pg-review-stat{align-items:flex-start;padding:11px 9px;gap:8px}.pg-review .pg-review-stat-icon{width:32px;height:32px}}
        @media(max-width:460px){.pg-review .pg-review-overview,.pg-review .pg-review-money{grid-template-columns:1fr}.pg-review .pg-review-session-head{display:block}.pg-review .pg-review-session-head .ps-pill{margin-top:8px}.pg-review .pg-review-stats{grid-template-columns:1fr}.pg-review .pg-review-stat{align-items:center}.pg-review .pg-review-stat strong{font-size:18px}}
    </style>

    <div class="pg-review-nav">
        <a class="ps-btn" href="{{ route('verify-payments.pg', request()->query()) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to postgraduate reports</a>
    </div>

    <header class="pg-review-header">
        <div>
            <span class="ps-eyebrow">Postgraduate payment report</span>
            <h1>Review payment report</h1>
            <p>Make a separate decision for each academic session.</p>
            <div class="pg-review-number">Report {{ strtoupper(substr($id, 0, 8)) }} · Submitted {{ \Carbon\Carbon::parse($case['created_at'])->format('j M Y, g:i a') }}</div>
        </div>
        <span class="ps-pill ps-{{ $status === 'submitted' ? 'under_review' : $status }}">{{ $reportLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}</span>
    </header>

    @include('payment-support.messages')

    <section class="pg-review-stats" aria-label="Session review summary">
        <div class="pg-review-stat"><span class="pg-review-stat-icon"><i class="fas fa-hourglass-half" aria-hidden="true"></i></span><div><strong>{{ $awaitingReview }}</strong><span>Awaiting review</span></div></div>
        <div class="pg-review-stat"><span class="pg-review-stat-icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span><div><strong>{{ $readyForDecision }}</strong><span>Ready for decision</span></div></div>
        <div class="pg-review-stat"><span class="pg-review-stat-icon"><i class="fas fa-check-double" aria-hidden="true"></i></span><div><strong>{{ $resolvedSessions }}</strong><span>Completed sessions</span></div></div>
    </section>

    <section class="ps-box" aria-labelledby="pg-review-student-heading">
        <div class="pg-review-identity"><span class="pg-review-identity-icon"><i class="fas fa-user-graduate" aria-hidden="true"></i></span><div><span class="ps-eyebrow">Student record</span><h2 id="pg-review-student-heading">{{ $name }}</h2><p>{{ $case['matric_number'] ?: 'Student number unavailable' }}</p></div></div>
        <div class="pg-review-overview">
            <div class="pg-review-fact"><span>Student number</span><strong>{{ $case['matric_number'] ?: 'Not available' }}</strong></div>
            <div class="pg-review-fact"><span>Faculty / college</span><strong>{{ $case['faculty_name'] ?: 'Not provided' }}</strong></div>
            <div class="pg-review-fact"><span>Department / programme</span><strong>{{ trim(($case['department_name'] ?? '') . ' / ' . ($case['program_name'] ?? ''), ' /') ?: 'Not provided' }}</strong></div>
            <div class="pg-review-fact"><span>Current level</span><strong>{{ $case['current_level'] ? $case['current_level'] . ' level' : 'Not provided' }}</strong></div>
            <div class="pg-review-fact"><span>Email</span><strong>{{ $case['email'] ?: 'Not provided' }}</strong></div>
            <div class="pg-review-fact"><span>Phone</span><strong>{{ $case['phone'] ?: 'Not provided' }}</strong></div>
        </div>
        @if(!empty($case['student_message']))
            <div class="pg-review-explanation"><strong>Student’s message</strong><br>{{ $case['student_message'] }}</div>
        @endif
    </section>

    <section class="ps-box pg-review-section" aria-labelledby="pg-review-sessions-heading">
        <div class="pg-review-section-head">
            <div><span class="ps-eyebrow">Independent decisions</span><h2 id="pg-review-sessions-heading">Sessions in this report</h2><p>{{ $items->count() }} session(s) · Review or decide on each one below.</p></div>
        </div>

        @forelse($items as $item)
            @php
                $itemStatus = $item['status'] ?? (in_array($status, ['verified', 'approved', 'rejected'], true) ? $status : 'submitted');
                $itemLabel = ['submitted' => 'Awaiting review', 'under_review' => 'Awaiting review', 'verified' => 'Verified · awaiting approval', 'approved' => 'Approved', 'rejected' => 'Rejected'][$itemStatus] ?? ucfirst(str_replace('_', ' ', $itemStatus));
            @endphp
            <article class="pg-review-session is-{{ in_array($itemStatus, ['submitted', 'under_review'], true) ? 'awaiting' : $itemStatus }}" aria-labelledby="pg-session-{{ $item['id'] }}">
                <div class="pg-review-session-head">
                    <div><h3 id="pg-session-{{ $item['id'] }}">{{ $item['session_name'] }}</h3><p>Check the student’s explanation and attached evidence for this session.</p></div>
                    <span class="ps-pill ps-{{ $itemStatus === 'submitted' ? 'under_review' : $itemStatus }}">{{ $itemLabel }}</span>
                </div>

                <div class="pg-review-money">
                    <div><span>Balance when reported</span><strong>₦{{ number_format((float) $item['reported_balance'], 2) }}</strong></div>
                    <div><span>Current outstanding</span><strong>₦{{ number_format((float) $item['balance_amount'], 2) }}</strong></div>
                </div>

                @if(!empty($item['student_explanation']))
                    <div class="pg-review-explanation"><strong>Student’s explanation</strong><br>{{ $item['student_explanation'] }}</div>
                @endif

                @if(!empty($item['attachments']))
                    <div class="pg-review-evidence" aria-label="Evidence for {{ $item['session_name'] }}">
                        @foreach($item['attachments'] as $attachment)
                            <div class="pg-review-file">
                                <div><strong><i class="fas fa-paperclip" aria-hidden="true"></i> {{ $attachment['original_name'] }}</strong><p>{{ $attachment['description'] ?: 'No description provided' }} · {{ number_format(((int) $attachment['size_bytes']) / 1024, 0) }} KB</p></div>
                                <a class="ps-btn" target="_blank" rel="noopener noreferrer" href="{{ route('verify-payments.pg.attachment', $attachment['id']) }}"><i class="fas fa-external-link-alt" aria-hidden="true"></i> Open file</a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="pg-review-status-note">No supporting files were attached to this session.</div>
                @endif

                @if(!empty($item['review_note']))<div class="pg-review-explanation"><strong>Review note</strong><br>{{ $item['review_note'] }}</div>@endif
                @if(!empty($item['rejection_reason']))<div class="ps-banner ps-fail" style="margin-top:10px"><strong>Rejection reason shared with the student</strong><br>{{ $item['rejection_reason'] }}</div>@endif

                @if(in_array($itemStatus, ['submitted', 'under_review', 'verified'], true))
                    <div class="pg-review-decision">
                        <div class="pg-review-decision-head"><strong>Decision for {{ $item['session_name'] }}</strong><span>Other sessions will stay unchanged.</span></div>
                        <div class="pg-review-action-grid">
                            @if(in_array($itemStatus, ['submitted', 'under_review'], true) && $canVerify)
                                <form method="post" action="{{ route('verify-payments.pg.item-action', array_merge(['id' => $id, 'item' => $item['id'], 'action' => 'verify'], request()->query())) }}" data-title="Verify {{ $item['session_name'] }}?" data-confirm="Confirm that you reviewed the evidence for this session. This will not change other sessions.">
                                    @csrf
                                    <label>Review note <span class="text-muted fw-normal">(optional)</span><input class="ps-input" name="note" maxlength="2000" placeholder="Add a short note if needed"></label>
                                    <button class="ps-btn ps-main" type="submit"><i class="fas fa-check" aria-hidden="true"></i> Verify session</button>
                                </form>
                            @endif
                            @if($itemStatus === 'verified' && $canApprove)
                                <form method="post" action="{{ route('verify-payments.pg.item-action', array_merge(['id' => $id, 'item' => $item['id'], 'action' => 'approve'], request()->query())) }}" data-title="Approve {{ $item['session_name'] }}?" data-confirm="This removes the reported outstanding balance for this session only. It does not create a payment record.">
                                    @csrf<button class="ps-btn ps-good" type="submit"><i class="fas fa-check-circle" aria-hidden="true"></i> Approve session</button>
                                </form>
                            @endif
                            @if($canReject)
                                <details class="pg-review-reject">
                                    <summary>Reject this session</summary>
                                    <form method="post" action="{{ route('verify-payments.pg.item-action', array_merge(['id' => $id, 'item' => $item['id'], 'action' => 'reject'], request()->query())) }}" data-title="Reject {{ $item['session_name'] }}?" data-confirm="The student will see this reason. Other sessions will not be changed." data-danger="1">
                                        @csrf
                                        <label>Reason for rejection<textarea class="ps-input" name="reason" required minlength="10" maxlength="2000" rows="3" placeholder="Explain what needs correction (at least 10 characters)"></textarea></label>
                                        <button class="ps-btn ps-danger" type="submit"><i class="fas fa-times-circle" aria-hidden="true"></i> Confirm rejection</button>
                                    </form>
                                </details>
                            @endif
                            @if(!$canVerify && $itemStatus !== 'verified' && !$canReject)<p class="ps-review-no-access">Your access allows you to view this session, but not review it.</p>@endif
                            @if($itemStatus === 'verified' && !$canApprove && !$canReject)<p class="ps-review-no-access">This session is verified. An authorised officer must approve it.</p>@endif
                        </div>
                    </div>
                @endif
            </article>
        @empty
            <div class="ps-banner ps-warn">This report does not contain any session balances to review.</div>
        @endforelse
    </section>

    <details class="pg-review-optional">
        <summary>Student payment history ({{ $payments->count() }})</summary>
        <div class="pg-review-optional-body">
            @if($payments->isEmpty())<p class="ps-muted">No payment records were found for this student.</p>@else
                <div style="overflow:auto"><table class="pg-review-table"><thead><tr><th>Payment</th><th>Session</th><th>RRR / reference</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
                    @foreach($payments as $payment)
                        <tr><td><strong>{{ ucwords(str_replace('_', ' ', (string) ($payment['payment_type'] ?? 'Payment'))) }}</strong><small>{{ $payment['description'] ?: ($payment['payment_method'] ?: 'Not provided') }}</small></td><td>{{ $payment['session_name'] ?: 'Not assigned' }}</td><td>{{ $payment['rrr'] ?: $payment['transaction_id'] ?: 'Not available' }}</td><td>₦{{ number_format((float) $payment['amount'], 2) }}</td><td>{{ ucfirst($payment['status']) }}</td><td>{{ $payment['paid_at'] ? \Carbon\Carbon::parse($payment['paid_at'])->format('j M Y') : \Carbon\Carbon::parse($payment['created_at'])->format('j M Y') }}</td></tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </div>
    </details>

    <details class="pg-review-optional">
        <summary>Review activity ({{ $events->count() }})</summary>
        <div class="pg-review-optional-body">
            @if($events->isEmpty())<p class="ps-muted">No review actions have been recorded yet.</p>@else
                <ul class="pg-review-history">@foreach($events as $event)<li><strong>{{ ucfirst(str_replace('_', ' ', $event['action'])) }}</strong><div class="ps-muted">{{ $event['actor_name'] ?: 'Portal user' }} · {{ \Carbon\Carbon::parse($event['created_at'])->format('j M Y, g:i a') }}</div>@if($event['note'])<div class="ps-muted">{{ $event['note'] }}</div>@endif</li>@endforeach</ul>
            @endif
        </div>
    </details>
</div>
