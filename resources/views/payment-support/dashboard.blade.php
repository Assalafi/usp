<section class="ps-box ps-summary" aria-label="Payment reports">
    <div class="ps-row">
        <h2>Payment reports</h2>
        <a class="ps-btn" href="{{ route('payment-issues.index') }}#reports">View all &rarr;</a>
    </div>
    @foreach ($reports as $report)
        <article class="ps-row ps-line">
            <div class="ps-summary-text">
                <strong>{{ $report->service_label }}</strong> &middot; {{ $report->session }}
                @if (in_array($report->status, \App\Support\PaymentClaimProgress::OPEN, true))
                    <small>Queue #{{ number_format($report->ahead + 1) }}</small>
                @elseif ($report->status === 'rejected')
                    <small>{{ Str::limit($report->rejection_reason, 80) }}</small>
                @endif
            </div>
            @php $stage = \App\Support\PaymentClaimProgress::stage($report->status); @endphp
            <span class="ps-pill ps-{{ $stage }}">{{ \App\Support\PaymentClaimProgress::LABELS[$stage] }}</span>
            @if ($report->status === 'approved' || $report->status === 'rejected')
                <div class="ps-actions">
                    @if ($report->status === 'approved')
                        <a class="ps-btn" href="{{ ($onPayments ?? false) ? '' : url('/payment') }}#payment-history">Payment history</a>
                    @else
                        <a class="ps-btn ps-main" href="{{ route('payment-issues.index', ['correct' => $report->id]) }}#new-report">Correct and resend</a>
                    @endif
                    <form method="post" action="{{ route('payment-issues.dismiss', $report->id) }}">
                        @csrf
                        @if ($onPayments ?? false)
                            <input type="hidden" name="from" value="payment">
                        @endif
                        <button type="submit" class="ps-btn" aria-label="Dismiss report #{{ $report->id }} from Payments and your dashboard">Dismiss</button>
                    </form>
                </div>
            @endif
        </article>
    @endforeach
</section>
<style>
.ps-work .ps-summary{padding:10px 16px}
.ps-work .ps-summary h2{font-size:17px}
.ps-work .ps-summary .ps-line{padding:10px 0;margin-top:6px;gap:8px}
.ps-work .ps-summary .ps-summary-text{flex:1 1 160px}
.ps-work .ps-summary .ps-btn{padding:7px 11px;min-height:40px}
@media(max-width:559px){
    .ps-work .ps-summary .ps-btn{min-height:44px;flex:0 1 auto}
    .ps-work .ps-summary .ps-actions{gap:6px}
    .ps-work .ps-summary .ps-actions a{flex:1 1 auto}
}
</style>
