@php
    $labels = \App\Support\PaymentClaimProgress::LABELS;
    $steps = ['submitted', 'under_review', 'verified', 'approved'];
    $dashboard = $compact ?? false;
@endphp
<section id="reports" class="ps-box ps-stack" aria-label="Your payment reports" style="scroll-margin-top:105px">
    <div class="ps-row">
        <div><span class="ps-eyebrow">Payment support</span><h2>My payment reports</h2></div>
        @if ($dashboard)
            <a class="ps-btn" href="{{ route('payment-issues.index') }}#reports">View all reports &rarr;</a>
        @else
            <a class="ps-btn" href="#new-report">New report</a>
        @endif
    </div>
    @forelse ($reports as $report)
        @php
            $open = in_array($report->status, \App\Support\PaymentClaimProgress::OPEN, true);
            $ahead = (int) $report->ahead;
        @endphp
        <article class="ps-line ps-stack" id="report-{{ $report->id }}">
            <div class="ps-row">
                <div>
                    <h3>{{ $report->service_label }} &middot; {{ $report->session }}</h3>
                    <small>Report #{{ $report->id }} &middot; {{ $report->sponsor === 'NELFUND' ? 'NELFUND' : 'Remita' }} &middot; Updated {{ \Carbon\Carbon::parse($report->updated_at)->format('j M Y, g:i a') }}</small>
                </div>
                <span class="ps-pill ps-{{ $report->status }}">{{ $labels[$report->status] }}</span>
            </div>
            @if ($report->status !== 'rejected')
                <ol class="ps-steps" aria-label="Report progress">
                    @foreach ($steps as $step)
                        <li class="{{ $loop->index <= array_search($report->status, $steps) ? 'reached' : '' }}" @if ($step === $report->status) aria-current="step" @endif>{{ $labels[$step] }}</li>
                    @endforeach
                </ol>
            @endif
            <div class="ps-banner {{ $report->status === 'approved' ? 'ps-success' : ($report->status === 'rejected' ? 'ps-fail' : '') }}">
                @if ($open)
                    <strong>Queue position #{{ number_format($ahead + 1) }} &middot; {{ $ahead ? number_format($ahead).' '.Str::plural('report', $ahead).' ahead' : 'No reports ahead' }}</strong><br>
                @endif
                @if ($report->corrected_by_id)
                    You sent a correction. Follow report #{{ $report->corrected_by_id }} for updates.
                @else
                    {{ \App\Support\PaymentClaimProgress::GUIDANCE[$report->status] }}
                @endif
                @if ($report->status === 'rejected')
                    <div><strong>Reason:</strong> {{ $report->rejection_reason }}</div>
                @endif
            </div>
            @if (!$open && !$report->corrected_by_id)
                <div class="ps-actions">
                    @if ($report->status === 'approved')
                        <a class="ps-btn ps-main" href="{{ url('/payment') }}#payment-history">View payment history</a>
                    @elseif ($report->status === 'rejected')
                        <a class="ps-btn ps-main" href="{{ route('payment-issues.index', ['correct' => $report->id]) }}#new-report">Correct and resend</a>
                    @endif
                    @if ($dashboard)
                        <form method="post" action="{{ route('payment-issues.dismiss', $report->id) }}">
                            @csrf
                            <button type="submit" class="ps-btn" aria-label="Dismiss report #{{ $report->id }} from your dashboard">Dismiss</button>
                        </form>
                    @endif
                </div>
                @if ($dashboard)
                    <small>This notice disappears {{ $report->status === 'approved' ? '3 days after approval' : '7 days after rejection, or when you resend' }}. Dismissing it only hides it here. You can still find it in Payment support.</small>
                @endif
            @endif
            @if (!$dashboard)
                <details>
                    <summary>Payment details</summary>
                    <dl class="ps-facts">
                        <div class="ps-full"><dt>{{ $report->sponsor === 'NELFUND' ? 'Tracking ID' : 'RRR' }}</dt><dd class="ps-ref">{{ $report->reference }}</dd></div>
                        <div><dt>Level</dt><dd>{{ $report->level }}</dd></div>
                        <div><dt>Submitted</dt><dd>{{ \Carbon\Carbon::parse($report->created_at)->format('j M Y') }}</dd></div>
                        @if ($report->student_note)<div class="ps-full"><dt>Your message</dt><dd>{{ $report->student_note }}</dd></div>@endif
                    </dl>
                </details>
            @endif
        </article>
    @empty
        <p class="ps-muted">No reports yet. After you send a report, you can follow it here and on your dashboard.</p>
    @endforelse
    @if ($reports->whereIn('status', \App\Support\PaymentClaimProgress::OPEN)->isNotEmpty())
        <small>Your position counts earlier reports still open. We usually review the oldest first, but some checks take longer than others.</small>
    @endif
</section>
<style>
.ps-work .ps-steps{display:flex;list-style:none;margin:0;padding:0}
.ps-work .ps-steps li{flex:1;color:#5c7185;font-size:clamp(11px,1vw,14px);line-height:1.4;position:relative;text-align:center}
.ps-work .ps-steps li:before{content:"";display:block;width:14px;height:14px;border:3px solid #c8d8e5;border-radius:50%;background:#fff;margin:0 auto 7px}
.ps-work .ps-steps li:not(:first-child):after{content:"";position:absolute;right:calc(50% + 7px);top:6px;height:2px;width:calc(100% - 14px);background:#c8d8e5}
.ps-work .ps-steps li.reached{color:#075b91;font-weight:700}
.ps-work .ps-steps li.reached:before,.ps-work .ps-steps li.reached:after{background:#0c75bb;border-color:#0c75bb}
.ps-work .ps-steps li[aria-current]:before{box-shadow:0 0 0 4px #d9efff}
@media(max-width:430px){.ps-work .ps-steps{display:grid;grid-template-columns:1fr 1fr;gap:10px}.ps-work .ps-steps li{display:flex;align-items:center;text-align:left;gap:7px;font-size:13px}.ps-work .ps-steps li:before{margin:0;flex:none}.ps-work .ps-steps li:after{display:none}}
</style>
