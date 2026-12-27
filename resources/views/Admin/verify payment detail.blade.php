@php
    $claim = $paymentComplaint;
    $stageLabel = \App\Support\PaymentClaimProgress::stage($claim->status);
    $gateway = $paymentComplaintGateway;
    $labels = \App\Support\PaymentClaimProgress::LABELS;
    $officer = $officerReview ?? false;
    if ($officer) $labels['verified'] = 'Awaiting approval';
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
@include('payment-support.finance')
<div class="ps-work ps-stack fr-app vp-admin vp-detail {{ $officer ? 'nf-check' : '' }}">
    @include('payment-support.ui')
    @if ($officer)
        @include('Admin.nelfund-reports-style')
    @endif
    <header class="ps-top">
        <div><span class="ps-eyebrow">@if ($officer)<i class="fas fa-file-invoice" aria-hidden="true"></i>@endif {{ $officer ? 'NELFUND' : 'Verify Payments' }} / Report #{{ $claim->id }}</span><h1>{{ $claim->service_label }}</h1>
            <p>Sent {{ \Carbon\Carbon::parse($claim->created_at)->format('j M Y, g:i a') }} &middot; {{ $fund ? 'NELFUND' : 'Remita' }}</p></div>
        <a href="{{ $backUrl }}" class="ps-btn" id="psBack"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to reports</a>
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
            @if (!$officer && $studentProfile)
                <section class="ps-box ps-stack vp-student-profile">
                    <div class="ps-row"><h2><i class="fas fa-user-graduate" aria-hidden="true"></i> Student profile</h2><span class="ps-pill ps-approved">Account details</span></div>
                    <dl class="ps-facts">
                        <div><dt>Full name</dt><dd>{{ $studentProfile->fullname ?: ($studentProfile->account_name ?? 'Not provided') }}</dd></div>
                        <div><dt>Student ID</dt><dd>{{ $studentProfile->username ?: $claim->student_number ?: $claim->user_id }}</dd></div>
                        <div><dt>Portal account</dt><dd>{{ $studentProfile->user_id ?: 'Not provided' }}</dd></div>
                        <div><dt>Email</dt><dd>{{ $studentProfile->contact_email ?: ($studentProfile->home_email ?? 'Not provided') }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ $studentProfile->contact_phone ?: ($studentProfile->home_phone ?: ($studentProfile->account_phone ?? 'Not provided')) }}</dd></div>
                        <div><dt>Faculty / college</dt><dd>{{ $studentAcademicTitles['faculty'] ?: ($studentProfile->faculty ?? 'Not provided') }}</dd></div>
                        <div><dt>Department</dt><dd>{{ $studentAcademicTitles['department'] ?: ($studentProfile->department ?? 'Not provided') }}</dd></div>
                        <div><dt>Programme</dt><dd>{{ $studentAcademicTitles['program'] ?: ($studentProfile->program ?? 'Not provided') }}</dd></div>
                        <div><dt>Current level</dt><dd>{{ $studentProfile->level ?: 'Not provided' }}</dd></div>
                        <div><dt>Entry session</dt><dd>{{ $studentProfile->session_of_entry ?: 'Not provided' }}</dd></div>
                    </dl>
                </section>
            @endif
            <section class="ps-box ps-stack">
                <div class="ps-row"><h2>@if ($officer)<i class="fas fa-user-graduate" aria-hidden="true"></i>@endif {{ $claim->student_name ?: 'Student' }}</h2><span class="ps-pill ps-{{ $stageLabel }}">{{ $labels[$stageLabel] }}</span></div>
                <dl class="ps-facts">
                    <div><dt>Student ID</dt><dd>{{ $claim->student_number ?: $claim->user_id }}</dd></div>
                    <div><dt>Session and level</dt><dd>{{ $claim->session }} &middot; {{ $claim->level }} level</dd></div>
                    <div><dt>{{ $fund ? 'NELFUND Tracking ID' : 'Remita reference (RRR)' }}</dt><dd class="ps-ref" id="nfReference">{{ $claim->reference }}</dd>
                        @if ($officer)
                            <dd><button class="nf-copy" type="button" hidden><i class="far fa-copy" aria-hidden="true"></i><span aria-live="polite">Copy Tracking ID</span></button></dd>
                        @endif
                    </div>
                    <div><dt>{{ $fund && ($verified || $claim->invoice_id) ? 'Checked amount' : 'Amount reported' }}</dt><dd>{{ $money($claim->amount_claimed) }}</dd></div>
                    @if ($claim->student_note)<div class="ps-full"><dt>Student’s message</dt><dd style="white-space:pre-wrap">{{ $claim->student_note }}</dd></div>@endif
                </dl>
                @if ($claim->status === 'rejected')
                    <div class="ps-banner ps-fail"><strong>Reason shown to the student</strong><br>{{ $claim->rejection_reason }}</div>
                @endif
            </section>
            @if (!$officer)
                @php
                    $paymentCount = (int) ($studentPaymentSummary['records'] ?? 0);
                    $paymentMoney = fn ($row) => (float) (($row->base_amount ?? 0) ?: ($row->amount ?? 0));
                    $paymentStatusClass = fn ($status) => in_array(strtolower(trim((string) $status)), ['paid', 'successful', 'success'], true)
                        ? 'paid' : (in_array(strtolower(trim((string) $status)), ['pending', 'processing'], true) ? 'pending' : 'other');
                @endphp
                <section class="ps-box ps-stack vp-payment-history">
                    <div class="ps-row"><div><h2><i class="fas fa-receipt" aria-hidden="true"></i> All payment records</h2><p class="ps-muted">Every invoice linked to this student account, including pending and cancelled attempts.</p></div><span class="ps-pill ps-under_review">{{ $paymentCount }} record{{ $paymentCount === 1 ? '' : 's' }}</span></div>
                    <div class="vp-payment-summary" aria-label="Payment summary">
                        <div><span>Paid records</span><strong>{{ $studentPaymentSummary['paid_count'] ?? 0 }}</strong></div>
                        <div><span>Total paid</span><strong>{{ $money($studentPaymentSummary['paid_amount'] ?? 0) }}</strong></div>
                        <div><span>Pending records</span><strong>{{ $studentPaymentSummary['pending_count'] ?? 0 }}</strong></div>
                    </div>
                    @if ($paymentCount)
                        <div class="vp-payment-table-wrap">
                            <table class="vp-payment-table">
                                <caption class="sr-only">All payment records for {{ $studentProfile->fullname ?? $claim->student_name }}</caption>
                                <thead><tr><th>Date</th><th>Description</th><th>Session / level</th><th>Amount</th><th>Reference</th><th>Status</th><th>Admin action</th></tr></thead>
                                <tbody>
                                    @foreach ($studentPaymentRecords as $record)
                                        @php $recordStatus = trim((string) ($record->status ?? 'Unknown')); @endphp
                                        <tr>
                                            <td>{{ $record->created_at ? \Carbon\Carbon::parse($record->created_at)->format('j M Y, g:i a') : '—' }}</td>
                                            <td><strong>{{ $record->description ?: ($record->fees_type ?: 'Payment') }}</strong>@if ($record->payment_method)<small>{{ $record->payment_method }}</small>@endif</td>
                                            <td>{{ $record->session ?: '—' }}@if ($record->level)<small>{{ $record->level }} level</small>@endif</td>
                                            <td>{{ $money($paymentMoney($record)) }}</td>
                                            <td class="vp-reference">{{ $record->rrr ?: ($record->orderId ?: 'Not provided') }}</td>
                                            <td><span class="vp-status vp-status-{{ $paymentStatusClass($recordStatus) }}">{{ $recordStatus }}</span></td>
                                            <td>
                                                <details class="vp-edit-record">
                                                    <summary><i class="fas fa-pen" aria-hidden="true"></i> Edit academic details</summary>
                                                    <form method="post" action="{{ route('verify-payments.payment-academic', [$claim->id, $record->id]) }}" class="vp-edit-form" data-title="Update this payment record?" data-confirm="Change the academic session and level for this payment record?">
                                                        @csrf
                                                        <label>Academic session
                                                            <select name="session" class="ps-input" required>
                                                                @foreach ($paymentComplaintSessions ?? [] as $paymentSession)
                                                                    <option value="{{ $paymentSession }}" {{ $paymentSession === $record->session ? 'selected' : '' }}>{{ $paymentSession }}</option>
                                                                @endforeach
                                                                @if ($record->session && !in_array($record->session, $paymentComplaintSessions ?? [], true))
                                                                    <option value="{{ $record->session }}" selected>{{ $record->session }}</option>
                                                                @endif
                                                            </select>
                                                        </label>
                                                        <label>Level
                                                            @php $levels = array_values(array_unique(array_filter(array_merge(['100','200','300','400','500','600','700'], [$record->level])))); @endphp
                                                            <select name="level" class="ps-input" required>
                                                                @foreach ($levels as $paymentLevel)
                                                                    <option value="{{ $paymentLevel }}" {{ (string) $paymentLevel === (string) $record->level ? 'selected' : '' }}>{{ $paymentLevel }} level</option>
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                        <button type="submit" class="ps-btn ps-main"><i class="fas fa-save" aria-hidden="true"></i> Save</button>
                                                    </form>
                                                </details>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="ps-muted vp-empty">No payment records were found for this student account.</p>
                    @endif
                </section>
            @endif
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
                <h2>@if ($officer)<i class="fas fa-history" aria-hidden="true"></i>@endif Review history</h2>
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
            <h2>
                @if ($officer)
                    <i class="fas fa-clipboard-check" aria-hidden="true"></i>{{ $stageLabel === 'under_review' ? 'Verify payment' : 'Review outcome' }}
                @else
                    {{ $open ? 'Review payment' : 'Decision' }}
                @endif
            </h2>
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
                            @if ($officer)
                                <div class="ps-banner"><strong>Check the NELFUND record first</strong><br>Match the Tracking ID, student ID and academic session. Enter the amount shown in NELFUND. We will also test that the payment can be recorded without saving anything yet.</div>
                            @else
                                <div class="ps-banner">Compare the student ID, session and Tracking ID with your NELFUND records. The portal cannot check this ID for you.</div>
                            @endif
                            <label>Amount shown by NELFUND (₦)
                                <input type="number" class="ps-input" name="amount" value="{{ old('amount') }}" min="0.01" max="100000000" step="0.01" inputmode="decimal" required placeholder="Enter the confirmed amount">
                            </label>
                            <div class="ps-banner ps-warn" id="nfDifference" role="status" hidden></div>
                            <label class="ps-check"><input type="checkbox" name="checked_record" value="1" required>I checked the student, session, Tracking ID and amount.</label>
                        @else
                            <p>Check the RRR first. Compare the details from Remita with the student’s report before approval.</p>
                        @endif
                        <button type="submit" class="ps-btn ps-main">@if ($officer)<i class="fas fa-check-circle" aria-hidden="true"></i>@endif {{ $fund ? 'Mark as verified' : ($gateway ? 'Check RRR again' : 'Check RRR with Remita') }}</button>
                        @if ($officer)
                            <small>Verified reports go to the accounts team. The payment appears on the student’s account only after approval.</small>
                        @endif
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
            @if (!$correctionId && !$claim->invoice_id && $stageLabel !== 'under_review' && $can('status'))
                <details class="ps-line">
                    <summary>{{ $open ? 'Change review status' : 'Reopen report' }}</summary>
                    <form method="post" action="{{ route('verify-payments.status', $claim->id) }}" class="ps-stack"
                          data-title="Update this report?" data-confirm="The student will see the new status. If verified, the payment will need to be checked again.">
                        @csrf
                        <label>New status<select class="ps-input" name="status" required>
                            <option value="">Choose a status</option>
                            <option value="under_review">Under review</option>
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
.vp-student-profile .ps-facts dd,.vp-payment-history .ps-facts dd{overflow-wrap:anywhere}
.vp-payment-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.vp-payment-summary>div{border:1px solid #dce7f2;border-radius:12px;background:#f7fafd;padding:12px 14px;min-width:0}
.vp-payment-summary span{display:block;color:#647b94;font-size:12px;text-transform:uppercase;letter-spacing:.06em}
.vp-payment-summary strong{display:block;color:#12375b;font-size:20px;margin-top:5px;overflow-wrap:anywhere}
.vp-payment-table-wrap{overflow:auto;border:1px solid #dce7f2;border-radius:12px;background:#fff}
.vp-payment-table{width:100%;min-width:900px;border-collapse:collapse;font-size:13px}
.vp-payment-table th{background:#f3f7fb;color:#506a84;text-align:left;font-size:11px;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap}
.vp-payment-table th,.vp-payment-table td{padding:12px 13px;border-bottom:1px solid #e5edf4;vertical-align:top}
.vp-payment-table tbody tr:last-child td{border-bottom:0}
.vp-payment-table td strong,.vp-payment-table td small{display:block}
.vp-payment-table td small{color:#71869b;margin-top:3px}
.vp-reference{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;white-space:nowrap;color:#365878}
.vp-status{display:inline-flex;border-radius:999px;padding:5px 9px;font-weight:600;font-size:12px;white-space:nowrap}
.vp-status-paid{background:#dcf6e9;color:#13724b}.vp-status-pending{background:#fff1d4;color:#946000}.vp-status-other{background:#edf1f5;color:#5b6d7e}
.vp-edit-record{min-width:190px}.vp-edit-record summary{cursor:pointer;color:#0a71b8;font-weight:600;white-space:nowrap}.vp-edit-record summary i{margin-right:5px}.vp-edit-form{display:grid;gap:8px;margin-top:10px;padding:10px;border:1px solid #dce7f2;border-radius:10px;background:#f7fafd}.vp-edit-form label{display:grid;gap:4px;color:#536b83;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.04em}.vp-edit-form .ps-input{font-size:12px;padding:8px 9px}.vp-edit-form .ps-btn{font-size:12px;padding:8px 10px}
.vp-empty{padding:14px;border:1px dashed #cbd9e6;border-radius:10px;background:#f8fbfd}
@media(max-width:700px){.vp-payment-summary{grid-template-columns:1fr}.vp-payment-table{min-width:690px}.vp-student-profile .ps-row,.vp-payment-history .ps-row{align-items:flex-start;gap:10px}.vp-student-profile .ps-row .ps-pill,.vp-payment-history .ps-row .ps-pill{flex:none}}
@media(max-width:1079px){.ps-work .ps-split>div:first-child{display:contents}.ps-work .ps-log{order:3}}
</style>
<script>
(function(){
    const copy = document.querySelector('.nf-check .nf-copy');
    if (copy && navigator.clipboard && navigator.clipboard.writeText) {
        copy.hidden = false;
        const label = copy.querySelector('span');
        let timer;
        copy.addEventListener('click', async function () {
            const tracking = document.getElementById('nfReference');
            try {
                await navigator.clipboard.writeText(tracking.textContent);
                label.textContent = 'Copied';
            } catch {
                const range = document.createRange();
                range.selectNodeContents(tracking);
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
                label.textContent = 'ID selected. Copy manually.';
            }
            clearTimeout(timer);
            timer = setTimeout(() => label.textContent = 'Copy Tracking ID', 3000);
        });
    }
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
