<div class="payment-help-row mb-4 {{ $reports->isNotEmpty() ? 'with-reports' : '' }}">
    <a class="payment-action-card payment-complaint-action" href="{{ route('payment-issues.index') }}">
        <span class="action-icon"><i class="fas fa-life-ring" aria-hidden="true"></i></span>
        <span><strong>Missing a payment?</strong><small>Report a missing payment or check an earlier report</small></span>
        <i class="fas fa-chevron-right action-chevron" aria-hidden="true"></i>
    </a>
    @if ($reports->isNotEmpty())
        <div class="ps-work">
            @include('payment-support.ui')
            @include('payment-support.dashboard', ['reports' => $reports, 'onPayments' => true])
        </div>
    @endif
</div>
<style>
    .payment-help-row{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;margin-top:16px;align-items:start}
    .payment-help-row .payment-complaint-action{color:#172033;text-decoration:none;border-left:4px solid #1565b5}
    .payment-help-row .payment-complaint-action .action-icon{background:#eaf4ff;color:#1261a7}
    .payment-help-row .payment-complaint-action small{color:#52647a}
    .payment-help-row .ps-work{margin:0;min-width:0;max-width:none;container-type:inline-size}
    .payment-help-row .ps-summary{border-radius:14px;box-shadow:none}
    @media(min-width:993px){
        .payment-help-row.with-reports{grid-template-columns:repeat(3,minmax(0,1fr))}
        .payment-help-row .ps-work{grid-column:span 2}
    }
    @container(max-width:560px){
        .payment-help-row .ps-summary .ps-actions{width:100%}
        .payment-help-row .ps-summary .ps-actions a{flex:1 1 auto}
    }
    @media(max-width:575px){.payment-help-row{margin-top:9px;gap:9px;margin-bottom:14px!important}}
</style>
