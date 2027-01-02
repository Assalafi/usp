@include('Admin.verify pg payment detail professional')
@php return; @endphp
@php
    $case = (array) $pgPaymentCase;
    $items = $pgPaymentItems;
    $payments = $pgPaymentRecords;
    $events = $pgPaymentEvents;
    $status = $case['status'] ?? 'submitted';
    $labels = ['submitted'=>'Awaiting review','under_review'=>'Awaiting review','verified'=>'Verified · ready to approve','approved'=>'Approved','rejected'=>'Rejected','partially_resolved'=>'Partially resolved'];
    $name = trim(($case['first_name']??'').' '.($case['middle_name']??'').' '.($case['last_name']??'')) ?: 'Student name unavailable';
    $id = $case['id'];
    $canVerify = \App\Support\PortalPermission::allows('/verify payments','verify');
    $canApprove = \App\Support\PortalPermission::allows('/verify payments','approve');
    $canReject = \App\Support\PortalPermission::allows('/verify payments','reject');
    $open = in_array($status,['submitted','under_review','verified'],true);
@endphp
@include('payment-support.ui')
<div class="ps-work vp-admin">
    <style>
        .pgd-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;padding:24px;border-radius:16px;background:linear-gradient(120deg,#12395c,#116aa5);color:#fff;margin-bottom:16px}.pgd-hero h1{color:#fff}.pgd-hero p{color:#dceeff;margin-top:6px}.pgd-hero .ps-eyebrow{color:#d9eeff}
        .pgd-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,.65fr);gap:14px;align-items:start}.pgd-title{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.pgd-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:16px}.pgd-fact{padding:12px;border:1px solid #e1eaf2;border-radius:10px;background:#f8fbfd}.pgd-fact span{display:block;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#60778c}.pgd-fact strong{display:block;margin-top:3px;overflow-wrap:anywhere}.pgd-balance{border:1px solid #dce6ef;border-radius:12px;padding:15px;margin-top:12px;background:#fff}.pgd-balance:first-of-type{margin-top:14px}.pgd-balance-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.pgd-attachment{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:12px;border:1px solid #e0e9f1;border-radius:10px;background:#f8fbfd;margin-top:9px}.pgd-attachment p{margin-top:3px;color:#52697f;font-size:14px}.pgd-timeline{list-style:none;padding:0;margin:12px 0 0}.pgd-timeline li{padding:13px 0 13px 18px;border-left:2px solid #d8e6f5;position:relative}.pgd-timeline li:before{content:"";position:absolute;left:-6px;top:18px;width:10px;height:10px;border-radius:50%;background:#1871bb}.pgd-timeline li:last-child{border-left-color:transparent}.pgd-side-actions{display:grid;gap:10px}.pgd-side-actions .ps-btn{width:100%}.pgd-side-actions textarea{min-height:90px}.pgd-back{margin-bottom:12px;display:inline-flex}.pgd-note{padding:12px;border-radius:10px;background:#f3f7fb;color:#3e5b75;white-space:pre-line;margin-top:13px}.pgd-closed{margin-top:14px}
        .pgd-grid{grid-template-columns:minmax(0,1fr)}.pgd-side{display:none}.pgd-item-status{display:inline-flex;align-items:center;gap:8px;margin-top:12px;padding:7px 11px;border-radius:9px;background:#f1f6fb;color:#48627b;font-size:13px}.pgd-item-status strong{color:#12395c}.pgd-item-actions{margin-top:14px;padding:14px;border:1px solid #d7e5f1;border-radius:12px;background:#f7fbfe}.pgd-item-actions-title{display:flex;justify-content:space-between;gap:10px;align-items:center;margin-bottom:12px}.pgd-item-actions-title span{font-size:13px;color:#60778c}.pgd-action-forms{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr));gap:12px;align-items:end}.pgd-action-forms form{display:grid;gap:9px;align-content:end}.pgd-action-forms .ps-btn{justify-content:center}.pgd-action-note{display:grid;gap:5px;font-size:13px;font-weight:600;color:#304b65}.pgd-action-note span{font-weight:400;color:#6b7e90}.pgd-action-note .ps-input{min-height:42px}.pgd-action-note textarea.ps-input{min-height:90px}
        .pgv-table{width:100%;border-collapse:collapse}.pgv-table th,.pgv-table td{padding:12px;border-bottom:1px solid #e4ebf2;text-align:left;vertical-align:middle}.pgv-table th{background:#f6f9fc;color:#52697f;font-size:12px;text-transform:uppercase;letter-spacing:.04em}.pgv-table td small{display:block}.pgv-table .pgv-money{white-space:nowrap}
        @media(max-width:800px){.pgd-grid{grid-template-columns:1fr}.pgd-side{order:-1}.pgd-hero{display:block;padding:19px}.pgd-hero .ps-actions{margin-top:14px}}
        @media(max-width:520px){.pgd-facts{grid-template-columns:1fr}.pgd-title{display:block}.pgd-title .ps-pill{margin-top:8px}.pgd-attachment{display:block}.pgd-attachment .ps-btn{margin-top:8px;width:100%}}
    </style>
    <a class="ps-btn pgd-back" href="{{ route('verify-payments.pg', request()->query()) }}"><i class="fas fa-arrow-left"></i> Back to postgraduate queue</a>
    <header class="pgd-hero">
        <div><span class="ps-eyebrow">Bursary · Fees collection · Postgraduate report</span><h1>Review payment report</h1><p>Check the student’s claim and evidence, then verify, approve or reject it.</p></div>
        <div class="ps-actions"><a class="ps-btn" href="{{ route('verify-payments.index') }}"><i class="fas fa-university"></i> Undergraduate queue</a></div>
    </header>
    @include('payment-support.messages')
    <div class="pgd-grid">
        <main>
            <section class="ps-box">
                <div class="pgd-title"><div><span class="ps-eyebrow">Student report · {{ substr($id,0,8) }}</span><h2>{{ $name }}</h2><p class="ps-muted">{{ $case['matric_number'] ?: 'PG student number unavailable' }} · Sent {{ \Carbon\Carbon::parse($case['created_at'])->format('j M Y, g:i a') }}</p></div><span class="ps-pill ps-{{ $status==='submitted'?'under_review':$status }}">{{ $labels[$status] ?? ucfirst(str_replace('_',' ',$status)) }}</span></div>
                <div class="pgd-facts">
                    <div class="pgd-fact"><span>Email</span><strong>{{ $case['email'] ?: 'Not provided' }}</strong></div>
                    <div class="pgd-fact"><span>Phone</span><strong>{{ $case['phone'] ?: 'Not provided' }}</strong></div>
                    <div class="pgd-fact"><span>Faculty / college</span><strong>{{ $case['faculty_name'] ?: 'Not provided' }}</strong></div>
                    <div class="pgd-fact"><span>Department / programme</span><strong>{{ trim(($case['department_name']??'').' / '.($case['program_name']??''),' /') ?: 'Not provided' }}</strong></div>
                    <div class="pgd-fact"><span>Current level</span><strong>{{ $case['current_level'] ? $case['current_level'].' level' : 'Not provided' }}</strong></div>
                </div>
                @if(!empty($case['student_message']))<div class="pgd-note"><strong>Student’s explanation</strong><br>{{ $case['student_message'] }}</div>@endif
                @if(!empty($case['review_note']))<div class="pgd-note"><strong>Review note</strong><br>{{ $case['review_note'] }}</div>@endif
                @if(!empty($case['rejection_reason']))<div class="ps-banner ps-fail" style="margin-top:12px"><strong>Reason sent to the student</strong><br>{{ $case['rejection_reason'] }}</div>@endif
            </section>
            <section class="ps-box" style="margin-top:14px">
                <span class="ps-eyebrow">Selected balances</span><h2>Sessions and evidence</h2>
                @foreach($items as $item)
                    @php($itemStatus = $item['status'] ?? (in_array($status, ['verified','approved','rejected'], true) ? $status : 'submitted'))
                    <article class="pgd-balance">
                        <div class="pgd-balance-head"><div><h3>{{ $item['session_name'] }}</h3><p class="ps-muted">Balance when reported: ₦{{ number_format((float)$item['reported_balance'],2) }} · Current balance: ₦{{ number_format((float)$item['balance_amount'],2) }}</p></div><span class="ps-pill">{{ ucfirst(str_replace('_',' ',$item['obligation_status'])) }}</span></div>
                        @if(!empty($item['student_explanation']))<div class="pgd-note"><strong>Student’s explanation for {{ $item['session_name'] }}</strong><br>{{ $item['student_explanation'] }}</div>@endif
                        @foreach(($item['attachments']??[]) as $attachment)
                            <div class="pgd-attachment"><div><strong><i class="fas fa-paperclip" aria-hidden="true"></i> {{ $attachment['original_name'] }}</strong><p>{{ $attachment['description'] }} · {{ number_format(((int)$attachment['size_bytes'])/1024,0) }} KB</p></div><a class="ps-btn" target="_blank" rel="noopener noreferrer" href="{{ route('verify-payments.pg.attachment',$attachment['id']) }}"><i class="fas fa-external-link-alt" aria-hidden="true"></i> Open evidence</a></div>
                        @endforeach
                        <div class="pgd-item-status"><span>Review status</span><strong>{{ $labels[$itemStatus] ?? ucfirst(str_replace('_',' ',$itemStatus)) }}</strong></div>
                        @if(!empty($item['review_note']))<div class="pgd-note"><strong>Review note</strong><br>{{ $item['review_note'] }}</div>@endif
                        @if(!empty($item['rejection_reason']))<div class="ps-banner ps-fail" style="margin-top:10px"><strong>Reason shared with the student</strong><br>{{ $item['rejection_reason'] }}</div>@endif
                        @if(in_array($itemStatus, ['submitted','under_review','verified'], true))
                            <div class="pgd-item-actions">
                                <div class="pgd-item-actions-title"><strong>Decision for {{ $item['session_name'] }}</strong><span>Changes here affect this session only.</span></div>
                                <div class="pgd-action-forms">
                                    @if(in_array($itemStatus, ['submitted','under_review'], true) && $canVerify)
                                        <form method="post" action="{{ route('verify-payments.pg.item-action', array_merge(['id'=>$id,'item'=>$item['id'],'action'=>'verify'], request()->query())) }}" data-title="Verify {{ $item['session_name'] }}?" data-confirm="Confirm you checked the evidence for this session. Other sessions will stay unchanged.">@csrf<label class="pgd-action-note">Review note <span>(optional)</span><input class="ps-input" name="note" maxlength="2000" placeholder="What did you check?"></label><button class="ps-btn ps-main" type="submit"><i class="fas fa-check"></i> Verify session</button></form>
                                    @endif
                                    @if($itemStatus==='verified' && $canApprove)
                                        <form method="post" action="{{ route('verify-payments.pg.item-action', array_merge(['id'=>$id,'item'=>$item['id'],'action'=>'approve'], request()->query())) }}" data-title="Approve {{ $item['session_name'] }}?" data-confirm="This removes the reported outstanding balance for {{ $item['session_name'] }} only. It does not create a payment record.">@csrf<button class="ps-btn ps-good" type="submit"><i class="fas fa-check-circle"></i> Approve session</button></form>
                                    @endif
                                    @if($canReject)
                                        <form method="post" action="{{ route('verify-payments.pg.item-action', array_merge(['id'=>$id,'item'=>$item['id'],'action'=>'reject'], request()->query())) }}" data-title="Reject {{ $item['session_name'] }}?" data-confirm="The student will see the reason. Other sessions will not be changed." data-danger="1">@csrf<label class="pgd-action-note">Reason for rejection<textarea class="ps-input" name="reason" required minlength="10" maxlength="2000" rows="3" placeholder="Explain what needs correction (at least 10 characters)"></textarea></label><button class="ps-btn ps-danger" type="submit"><i class="fas fa-times-circle"></i> Reject session</button></form>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </section>
            <section class="ps-box" style="margin-top:14px"><span class="ps-eyebrow">Student payment history</span><h2>Payments on the PG account <span class="ps-pill">{{ number_format($payments->count()) }}</span></h2><p class="ps-muted" style="margin-top:5px">Use this history to check whether the reported payment is already recorded.</p>
                @if($payments->isEmpty())<p class="ps-muted" style="margin-top:14px">No payment records were found for this student.</p>@else
                    <div style="overflow:auto;margin-top:12px"><table class="pgv-table" aria-label="Postgraduate student payment history"><thead><tr><th>Payment</th><th>Session</th><th>RRR / reference</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
                        @foreach($payments as $payment)
                            <tr><td data-label="Payment"><strong>{{ ucwords(str_replace('_', ' ', (string) ($payment['payment_type'] ?? 'Payment'))) }}</strong><small>{{ $payment['description'] ?: ($payment['payment_method'] ?: '—') }}</small></td><td data-label="Session">{{ $payment['session_name'] ?: 'Not assigned' }}</td><td data-label="RRR / reference"><span class="pgv-ref">{{ $payment['rrr'] ?: $payment['transaction_id'] ?: 'Not available' }}</span></td><td class="pgv-money" data-label="Amount">₦{{ number_format((float)$payment['amount'],2) }}</td><td data-label="Status"><span class="ps-pill ps-{{ strtolower($payment['status'])==='successful'?'approved':'under_review' }}">{{ ucfirst($payment['status']) }}</span></td><td data-label="Date">{{ $payment['paid_at'] ? \Carbon\Carbon::parse($payment['paid_at'])->format('j M Y') : \Carbon\Carbon::parse($payment['created_at'])->format('j M Y') }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                @endif
            </section>
            <section class="ps-box" style="margin-top:14px"><span class="ps-eyebrow">Audit trail</span><h2>Review history</h2>
                @if($events->isEmpty())<p class="ps-muted" style="margin-top:10px">No review actions have been recorded yet.</p>@else
                    <ul class="pgd-timeline">@foreach($events as $event)<li><strong>{{ ucfirst(str_replace('_',' ',$event['action'])) }}</strong><div class="ps-muted">{{ $event['actor_name'] ?: 'Portal user' }} · {{ \Carbon\Carbon::parse($event['created_at'])->format('j M Y, g:i a') }}</div>@if($event['note'])<div class="ps-muted" style="margin-top:4px">{{ $event['note'] }}</div>@endif</li>@endforeach</ul>
                @endif
            </section>
        </main>
        <aside class="pgd-side"><section class="ps-box"><span class="ps-eyebrow">Decision centre</span><h2>Report actions</h2><p class="ps-muted" style="margin-top:5px">Each action is recorded under your staff account and shared with the PG student.</p>
            @if($open)
                <div class="pgd-side-actions" style="margin-top:15px">
                    @if($status!=='verified' && $canVerify)
                        <form method="post" action="{{ route('verify-payments.pg.action', array_merge([$id,'verify'], request()->query())) }}" data-title="Verify this postgraduate report?" data-confirm="Confirm that you reviewed the student, selected sessions and attached evidence.">@csrf<label>Review note (optional)<textarea class="ps-input" name="note" maxlength="2000" placeholder="Briefly note what you checked"></textarea></label><button class="ps-btn ps-main" type="submit"><i class="fas fa-check"></i> Verify evidence</button></form>
                    @endif
                    @if($status==='verified' && $canApprove)
                        <form method="post" action="{{ route('verify-payments.pg.action', array_merge([$id,'approve'], request()->query())) }}" data-title="Approve and remove these outstanding balances?" data-confirm="Approval removes the selected PG outstanding balances from the student’s payable record. It does not create or claim a payment.">@csrf<button class="ps-btn ps-good" type="submit"><i class="fas fa-check-circle"></i> Approve report</button></form>
                    @endif
                    @if($canReject)
                        <form method="post" action="{{ route('verify-payments.pg.action', array_merge([$id,'reject'], request()->query())) }}" data-title="Reject this postgraduate report?" data-confirm="The student will see the reason you enter below." data-danger="1">@csrf<label>Reason for rejection<textarea class="ps-input" name="reason" required minlength="10" maxlength="2000" placeholder="Explain what the student needs to correct"></textarea></label><button class="ps-btn ps-danger" type="submit"><i class="fas fa-times-circle"></i> Reject report</button></form>
                    @endif
                    @if(!$canVerify && $status!=='verified' && !$canReject)<div class="ps-banner">You can view this report, but your current access does not include a review action.</div>@endif
                    @if($status==='verified' && !$canApprove && !$canReject)<div class="ps-banner">Evidence is verified. An officer with approval access must make the final decision.</div>@endif
                </div>
            @else
                <div class="ps-banner {{ $status==='approved'?'ps-success':'ps-fail' }} pgd-closed">This report is {{ $labels[$status] ?? $status }} and is closed. The student can see the final decision.</div>
            @endif
        </section></aside>
    </div>
</div>
