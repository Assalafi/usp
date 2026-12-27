@php
    $claim = $paymentComplaint;
    $gateway = $paymentComplaintGateway;
    $labels = \App\Support\PaymentClaimProgress::LABELS;
    $officer = $officerReview ?? false;
    $routes = $officer ? 'nelfund-officer.reports.' : 'verify-payments.';
    $can = fn ($action) => $officer ? $action === 'verify' : \App\Support\PortalPermission::allows('/verify payments', $action);
    $fund = $claim->sponsor === 'NELFUND';
    $open = in_array($claim->status, \App\Support\PaymentClaimProgress::OPEN, true);
    $verified = $claim->status === 'verified';
    $amount = $fund ? $claim->amount_claimed : ($gateway['amount'] ?? null);
    $money = fn ($value) => is_numeric($value) ? '₦'.number_format((float) $value, 2) : 'Not provided';
    $listQuery = request()->only(['search','status','session','page']);
    if (!$officer) $listQuery += request()->only(['service','sponsor']);
    $backUrl = route($routes.'index', $listQuery);
    $state = $gateway['state'] ?? '';
    $results = ['paid'=>'Payment successful','pending'=>'Payment pending','review'=>'Check details','failed'=>'Payment not successful','unavailable'=>'Unable to check'];
@endphp
@unless ($officer)
    @include('payment-support.finance')
@endunless
<div class="ps-work ps-stack {{ $officer ? '' : 'fr-app vp-admin vp-detail' }}">
    @include('payment-support.ui')
    <header class="ps-top">
        <div><span class="ps-eyebrow">{{ $officer ? 'NELFUND' : 'Verify Payments' }} / Report #{{ $claim->id }}</span><h1>{{ $claim->service_label }}</h1>
            <p>Sent {{ \Carbon\Carbon::parse($claim->created_at)->format('j M Y, g:i a') }} &middot; {{ $fund ? 'NELFUND' : 'Remita' }}</p></div>
        <a href="{{ $backUrl }}" class="ps-btn" id="psBack">&larr; All reports</a>
    </header>
    @include('payment-support.messages')
    @if ($correctionId || $claim->resubmitted_from_id)
        <div class="ps-banner ps-row">
            @if ($correctionId)
                <strong>The student sent a corrected report. Review the new one instead.</strong>
                <a class="ps-btn" href="{{ route($routes.'show', $correctionId) }}">Review report #{{ $correctionId }} &rarr;</a>
            @else
                <strong>The student corrected an earlier report.</strong>
                <a class="ps-btn" href="{{ route($routes.'show', $claim->resubmitted_from_id) }}">Original report #{{ $claim->resubmitted_from_id }}</a>
            @endif
        </div>
    @endif
    <div class="ps-split">
        <div class="ps-stack">
            <section class="ps-box ps-stack">
                <div class="ps-row"><h2>{{ $claim->student_name ?: 'Student' }}</h2><span class="ps-pill ps-{{ $claim->status }}">{{ $labels[$claim->status] }}</span></div>
                <dl class="ps-facts">
                    <div><dt>Student ID</dt><dd>{{ $claim->student_number ?: $claim->user_id }}</dd></div>
                    <div><dt>Session and level</dt><dd>{{ $claim->session }} &middot; {{ $claim->level }} level</dd></div>
                    <div><dt>{{ $fund ? 'NELFUND Tracking ID' : 'Remita reference (RRR)' }}</dt><dd class="ps-ref">{{ $claim->reference }}</dd></div>
                    <div><dt>{{ $fund && ($verified || $claim->invoice_id) ? 'Checked amount' : 'Amount reported' }}</dt><dd>{{ $money($claim->amount_claimed) }}</dd></div>
                    @if ($claim->student_note)<div class="ps-full"><dt>Student’s message</dt><dd style="white-space:pre-wrap">{{ $claim->student_note }}</dd></div>@endif
                </dl>
                @if ($claim->status === 'rejected')
                    <div class="ps-banner ps-fail"><strong>Reason shown to the student</strong><br>{{ $claim->rejection_reason }}</div>
                @endif
            </section>
            @if (!$fund)
                <section class="ps-box ps-stack">
                    <div class="ps-row"><h2>Remita payment details</h2>
                        @if ($gateway)<span class="ps-pill {{ $state === 'paid' ? 'ps-approved' : 'ps-under_review' }}">{{ $results[$state] ?? 'Not confirmed' }}</span>@endif
                    </div>
                    @if ($gateway)
                        @if (($gateway['reason'] ?? '') === 'service_mismatch')
                            <div class="ps-banner ps-fail">The payment is for a different service. Do not approve this report.</div>
                        @elseif ($state !== 'paid')
                            <div class="ps-banner ps-warn">Remita has not confirmed this payment. Check the reference and try again later.</div>
                        @endif
                        <dl class="ps-facts">
                            <div><dt>Amount from Remita</dt><dd>{{ $money($gateway['amount'] ?? null) }}</dd></div>
                            @foreach (['rrr'=>'RRR','payerName'=>'Payer','paymentDate'=>'Payment date','paymentChannel'=>'Payment method','orderId'=>'Order number','serviceTypeId'=>'Service number','status'=>'Remita status code','payerEmail'=>'Payer email','payerPhone'=>'Payer phone'] as $key => $label)
                                <div><dt>{{ $label }}</dt><dd>{{ ($gateway[$key] ?? '') !== '' ? $gateway[$key] : 'Not provided' }}</dd></div>
                            @endforeach
                        </dl>
                    @else
                        <p class="ps-muted">Check the RRR to see the amount, payer and other details available from Remita.</p>
                    @endif
                </section>
            @endif
            <section class="ps-box ps-stack ps-log">
                <h2>Review history</h2>
                <ol class="ps-history">
                    @foreach ($paymentComplaintEvents as $event)
                        <li>
                            <strong>{{ $event->action === 'gateway_check' ? 'Remita check' : ($labels[$event->to_status] ?? 'Report updated') }}</strong>
                            <small>{{ $event->actor_name }} &middot; {{ \Carbon\Carbon::parse($event->created_at)->format('j M Y, g:i a') }}</small>
                            @if ($event->note)<p>{{ $event->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
        <aside class="ps-box ps-stack ps-review">
            <h2>{{ $open ? 'Review payment' : 'Decision' }}</h2>
            @if ($claim->invoice_id)
                <div class="ps-banner ps-success"><strong>Invoice #{{ $claim->invoice_id }} &middot; {{ $money($amount) }}</strong><br>This payment is in the student’s history.</div>
            @elseif ($open)
                @if ($officer && $verified)
                    <div class="ps-banner ps-success"><strong>{{ $money($amount) }} verified</strong><br>Waiting for approval from the accounts team. No further action is needed.</div>
                @elseif ($verified)
                    <div class="ps-banner"><small>Amount to record</small><strong style="font-size:24px">{{ $money($amount) }}</strong><br>Confirm the student, payment service and session before approval.</div>
                    @if ($can('approve'))
                        <form method="post" action="{{ route('verify-payments.approve', $claim->id) }}" data-title="Approve this payment?"
                              data-confirm="Add {{ $money($amount) }} to {{ $claim->student_number }} for {{ $claim->service_label }}, {{ $claim->session }}?">
                            @csrf
                            <button class="ps-btn ps-good" type="submit">Approve payment</button>
                        </form>
                    @else
                        <p>Waiting for an authorised officer to approve the payment.</p>
                    @endif
                @elseif ($can('verify'))
                    <form class="ps-stack" method="post" action="{{ route($routes.'verify', $claim->id) }}"
                          data-title="{{ $fund ? 'Confirm this payment?' : 'Check this RRR?' }}"
                          data-confirm="{{ $fund ? 'Confirm that the NELFUND record matches this student, session and amount.' : 'We’ll check this reference with Remita. No payment will be added until approval.' }}">
                        @csrf
                        @if ($fund)
                            <div class="ps-banner">Compare the student ID, session and Tracking ID with your NELFUND records. The portal cannot check this ID for you.</div>
                            @if ($officer)
                                <p>Verification sends this report to the accounts team. It does not add a payment to the student’s account.</p>
                            @endif
                            <label>Amount shown by NELFUND (₦)
                                <input type="number" class="ps-input" name="amount" value="{{ old('amount') }}" min="0.01" max="100000000" step="0.01" inputmode="decimal" required placeholder="Enter the confirmed amount">
                            </label>
                            <div class="ps-banner ps-warn" id="nfDifference" role="status" hidden></div>
                            <label class="ps-check"><input type="checkbox" name="checked_record" value="1" required>I checked the student, session, Tracking ID and amount.</label>
                        @else
                            <p>Check the RRR first. Compare the details from Remita with the student’s report before approval.</p>
                        @endif
                        <button type="submit" class="ps-btn ps-main">{{ $fund ? 'Mark as verified' : ($gateway ? 'Check RRR again' : 'Check RRR with Remita') }}</button>
                    </form>
                @else
                    <p>This report needs to be checked by a verification officer.</p>
                @endif
                @if ($can('reject'))
                    <details class="ps-line" @if ($errors->has('reason')) open @endif>
                        <summary style="color:#a0263d">Reject report</summary>
                        <form method="post" class="ps-stack" action="{{ route('verify-payments.reject', $claim->id) }}" data-danger="1"
                              data-title="Reject report #{{ $claim->id }}?" data-confirm="The student will see your reason on their dashboard.">
                            @csrf
                            <label>Reason for the student<textarea name="reason" class="ps-input" required minlength="3" maxlength="2000" rows="4" placeholder="Explain what is wrong and what to do next.">{{ old('reason') }}</textarea></label>
                            <button type="submit" class="ps-btn ps-danger">Reject report</button>
                        </form>
                    </details>
                @endif
            @else
                <p>{{ $officer ? 'This report is closed. Only the accounts team can change the decision.' : ($correctionId ? 'A new report replaces this one. The original decision stays here for reference.' : 'You can reopen this report if it needs another check.') }}</p>
            @endif
            @if (!$correctionId && !$claim->invoice_id && $can('status'))
                <details class="ps-line">
                    <summary>{{ $open ? 'Change review status' : 'Reopen report' }}</summary>
                    <form method="post" action="{{ route('verify-payments.status', $claim->id) }}" class="ps-stack"
                          data-title="Update this report?" data-confirm="The student will see the new status. If verified, the payment will need to be checked again.">
                        @csrf
                        <label>New status<select class="ps-input" name="status" required>
                            <option value="">Choose a status</option>
                            @foreach (['submitted','under_review'] as $stage)
                                @if ($claim->status !== $stage)<option value="{{ $stage }}">{{ $labels[$stage] }}</option>@endif
                            @endforeach
                        </select></label>
                        <label>Internal note (optional)<textarea class="ps-input" name="note" maxlength="2000" rows="2">{{ old('note') }}</textarea></label>
                        <button type="submit" class="ps-btn">Save status</button>
                    </form>
                </details>
            @endif
        </aside>
    </div>
</div>
<style>
.ps-work .ps-review .ps-btn{width:100%}
@media(max-width:1079px){.ps-work .ps-split>div:first-child{display:contents}.ps-work .ps-log{order:3}}
</style>
<script>
(function(){
    const input = document.querySelector('.ps-review input[name="amount"]');
    const warning = document.getElementById('nfDifference');
    if (input && warning) {
        const reported = @json($claim->amount_claimed);
        const money = new Intl.NumberFormat('en-NG', {style:'currency', currency:'NGN'});
        const form = input.form;
        const original = form.dataset.confirm;
        function compare() {
            const value = input.valueAsNumber;
            const valid = Number.isFinite(value) && input.validity.valid;
            warning.hidden = !valid || !reported || Math.round(value * 100) === Math.round(Number(reported) * 100);
            warning.textContent = warning.hidden ? '' : 'The student reported ' + money.format(reported) + '. Check the difference before you continue.';
            form.dataset.confirm = valid ? 'Verify ' + money.format(value) + ' for ' + @json($claim->student_number ?: $claim->user_id) + '? ' + original : original;
        }
        input.addEventListener('input', function () {
            form.elements.checked_record.checked = false;
            compare();
        });
        compare();
    }
    const link = document.getElementById('psBack');
    if (location.search || !document.referrer) return;
    const from = new URL(document.referrer);
    if (from.origin === location.origin && from.pathname === new URL(link.href).pathname) {
        link.href = from.href;
        sessionStorage.setItem('payment-list-' + location.pathname, from.href);
    } else {
        const previous = sessionStorage.getItem('payment-list-' + location.pathname);
        if (previous && new URL(previous).origin === location.origin && new URL(previous).pathname === new URL(link.href).pathname) link.href = previous;
    }
})();
</script>
