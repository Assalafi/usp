@php
    $services = collect($paymentServices ?? []);
    $sessions = collect($paymentSessions ?? []);
    $futurePaymentSession = $futurePaymentSession ?? null;
    $paymentResult = session('adminPaymentResult');
    $currentPaymentSession = $paymentSession ?? session('system_session');
    $metrics = $paymentMetrics ?? [];
    $filters = $paymentFilters ?? [];
    // Keep the missing-payment workflow immediately visible on arrival.
    $reconciliationOpen = true;
    $currency = function ($value) {
        return '₦' . number_format((float) $value, 2);
    };
    $composerOpen = $errors->any() || is_array($paymentResult) || request()->boolean('create');
    $pendingPayments = isset($payments) && method_exists($payments, 'getCollection')
        ? $payments->getCollection()->filter(function ($payment) {
            return in_array(strtolower((string) ($payment->status ?? '')), ['pending', 'processing'], true)
                && trim((string) ($payment->rrr ?? '')) !== '';
        })
        : collect();
@endphp

<style>
    .admin-payment-page{--ap-ink:#17324d;--ap-muted:#6d7f91;--ap-line:#e3edf4;--ap-blue:#116eb5;min-height:calc(100vh - 80px);background:#f5f8fc;padding:18px 12px 42px}.admin-payment-wrap{max-width:1160px;margin:0 auto}.ap-hero{border-radius:22px;padding:27px 30px;color:#fff;background:linear-gradient(125deg,#0e477c,#1377bd 60%,#2ca9d2);box-shadow:0 16px 34px rgba(21,76,119,.16);position:relative;overflow:hidden}.ap-hero:after{content:"";position:absolute;width:280px;height:280px;right:-80px;top:-140px;border-radius:50%;background:rgba(255,255,255,.11)}.ap-hero>*{position:relative;z-index:1}.ap-kicker{font-size:.72rem;letter-spacing:.15em;text-transform:uppercase;font-weight:800;opacity:.82;margin:0 0 6px}.ap-hero h1{font-size:clamp(1.55rem,3vw,2.1rem);font-weight:800;margin:0}.ap-hero p{color:rgba(255,255,255,.84);max-width:680px;line-height:1.55;margin:8px 0 0}.ap-hero .btn{border-radius:10px;font-weight:700}.ap-layout{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(280px,.8fr);gap:16px;margin-top:16px}.ap-card{background:#fff;border:1px solid var(--ap-line);border-radius:17px;box-shadow:0 7px 18px rgba(30,67,98,.05);overflow:hidden}.ap-card-head{padding:18px 20px;border-bottom:1px solid #edf3f7}.ap-card-head h2{font-size:1.05rem;font-weight:800;color:var(--ap-ink);margin:0}.ap-card-head p{margin:5px 0 0;color:var(--ap-muted);font-size:.82rem}.ap-card-body{padding:20px}.ap-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.ap-field.full{grid-column:1/-1}.ap-label{display:block;color:#466278;font-size:.75rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;margin-bottom:6px}.ap-field .form-control,.ap-field .form-select{min-height:44px;border:1px solid #d8e4ed;border-radius:10px;color:#233e56}.ap-field textarea{min-height:92px;resize:vertical}.ap-help{font-size:.74rem;color:#7d8e9d;line-height:1.45;margin-top:5px}.ap-submit{margin-top:18px;min-height:48px;border-radius:10px;font-weight:800}.ap-summary{padding:20px;background:linear-gradient(145deg,#f3f8fd,#fff);border-bottom:1px solid var(--ap-line)}.ap-summary h3{font-weight:800;color:#174467;font-size:.98rem;margin:0 0 7px}.ap-summary p{font-size:.8rem;color:var(--ap-muted);line-height:1.55;margin:0}.ap-checklist{padding:18px 20px}.ap-checklist h3{font-size:.9rem;color:#294e69;font-weight:800;margin:0 0 12px}.ap-checklist div{display:flex;gap:9px;align-items:flex-start;font-size:.8rem;color:#60778a;margin:10px 0}.ap-checklist i{color:#1e8a61;margin-top:2px}.ap-result{margin-top:16px;border:1px solid #bce5d2;border-radius:16px;background:#f1fcf6;padding:18px}.ap-result h3{color:#147448;font-size:1rem;font-weight:800;margin:0}.ap-result p{font-size:.82rem;color:#4d6e5e;margin:5px 0 15px}.ap-result-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}.ap-result-item{background:#fff;border:1px solid #d9eee3;border-radius:10px;padding:11px}.ap-result-item small{display:block;color:#789184;font-size:.68rem;text-transform:uppercase;font-weight:800}.ap-result-item strong{display:block;color:#1d4839;font-size:.9rem;margin-top:3px;overflow-wrap:anywhere}.ap-pay{margin-top:14px}.ap-pay button{min-height:45px;border-radius:10px;font-weight:800}.ap-alert{border-radius:11px;font-size:.82rem}.ap-rules{font-size:.77rem;color:#738799;line-height:1.55}.ap-rules strong{color:#3c5d75}@media(max-width:820px){.ap-layout{grid-template-columns:1fr}.ap-summary{order:-1}}@media(max-width:575px){.admin-payment-page{padding:10px 8px 28px}.ap-hero{padding:21px 18px;border-radius:16px}.ap-hero .btn{width:100%;margin-top:15px}.ap-card-body{padding:15px}.ap-card-head{padding:15px}.ap-form-grid{grid-template-columns:1fr;gap:11px}.ap-field.full{grid-column:auto}.ap-result-grid{grid-template-columns:1fr 1fr}.ap-result-item:last-child{grid-column:1/-1}.ap-submit{width:100%}}
    .ap-metrics{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:15px 0}.ap-metric{background:#fff;border:1px solid var(--ap-line);border-radius:13px;padding:13px 14px;box-shadow:0 5px 14px rgba(30,67,98,.04)}.ap-metric small{display:block;color:var(--ap-muted);font-size:.67rem;text-transform:uppercase;letter-spacing:.04em;font-weight:800}.ap-metric strong{display:block;color:var(--ap-ink);font-size:1.08rem;margin-top:4px}.ap-metric.green strong{color:#16784a}.ap-metric.amber strong{color:#9b6505}.ap-metric.red strong{color:#b43d4b}.ap-metric span{display:block;color:#8a9aa8;font-size:.7rem;margin-top:3px}.ap-filter-head{align-items:center}.ap-filter-toggle{display:none}.ap-filter{display:grid;grid-template-columns:1.35fr .75fr .9fr 1.15fr .75fr .75fr auto;gap:8px;align-items:end;padding:16px 20px;border-bottom:1px solid #edf3f7}.ap-filter label{display:block;color:#6a7d8e;font-size:.65rem;text-transform:uppercase;letter-spacing:.04em;font-weight:800;margin-bottom:5px}.ap-filter .form-control,.ap-filter .form-select{min-height:39px;border:1px solid #d8e4ec;border-radius:8px;font-size:.78rem}.ap-filter-actions{display:flex;gap:5px}.ap-filter-actions .btn{min-height:39px;border-radius:8px;font-size:.76rem;font-weight:700;white-space:nowrap}.ap-table-wrap{overflow:auto}.ap-table{width:100%;border-collapse:separate;border-spacing:0;min-width:920px}.ap-table th{background:#f5f8fb;color:#607587;font-size:.66rem;text-transform:uppercase;letter-spacing:.05em;font-weight:800;padding:10px 13px;border-bottom:1px solid #dfe9f0;white-space:nowrap}.ap-table td{padding:11px 13px;border-bottom:1px solid #edf2f6;color:#314b60;font-size:.78rem;vertical-align:middle}.ap-table tbody tr:hover{background:#fbfdff}.ap-person{font-weight:800;color:#21445d;max-width:185px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ap-sub{display:block;color:#8a9aa8;font-size:.68rem;margin-top:2px;white-space:nowrap}.ap-description{max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ap-amount{font-weight:800;color:#183f5c;white-space:nowrap}.ap-status{display:inline-flex;border-radius:999px;padding:4px 8px;font-size:.65rem;font-weight:800;white-space:nowrap}.ap-status.paid{background:#e6f7ee;color:#177346}.ap-status.pending,.ap-status.processing{background:#fff5dd;color:#9b6505}.ap-status.failed,.ap-status.cancelled,.ap-status.rejected{background:#fdebed;color:#b43d4b}.ap-status.other{background:#edf2f6;color:#667888}.ap-empty{padding:35px 16px;text-align:center;color:#7b8e9e}.ap-empty i{display:block;font-size:2rem;color:#b2c3cf;margin-bottom:8px}.ap-pagination{padding:12px 18px;border-top:1px solid #edf3f7}.ap-pagination nav{display:flex;justify-content:center}.ap-pagination .pagination{margin:0;gap:4px}.ap-pagination .page-link{border-radius:7px;border:1px solid #d8e4ec;color:#37617e;font-size:.75rem}.ap-pagination .page-item.active .page-link{background:#116eb5;border-color:#116eb5;color:#fff}@media(max-width:1100px){.ap-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}.ap-filter{grid-template-columns:repeat(4,minmax(0,1fr))}.ap-filter-actions{grid-column:1/-1}}@media(max-width:820px){.ap-layout{grid-template-columns:1fr}.ap-summary{order:-1}.ap-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.ap-filter-toggle{display:inline-flex}.ap-filter{display:none;grid-template-columns:1fr 1fr}.ap-filter.is-open{display:grid}.ap-filter-actions{grid-column:1/-1}}@media(max-width:575px){.admin-payment-page{padding:10px 8px 28px}.ap-hero{padding:21px 18px;border-radius:16px}.ap-hero .btn{width:100%;margin-top:15px}.ap-card-body{padding:15px}.ap-card-head{padding:15px}.ap-form-grid{grid-template-columns:1fr;gap:11px}.ap-field.full{grid-column:auto}.ap-result-grid{grid-template-columns:1fr 1fr}.ap-result-item:last-child{grid-column:1/-1}.ap-submit{width:100%}.ap-filter{grid-template-columns:1fr}.ap-filter-actions{grid-column:auto}}
.ap-composer-head{align-items:center}.ap-composer-toggle{min-height:38px;border-radius:9px;font-size:.78rem;font-weight:800;white-space:nowrap}.ap-composer-note{background:#f3f8fd;border:1px solid #dcecf7;color:#527088;border-radius:9px;padding:10px 12px;font-size:.78rem;line-height:1.45;margin-bottom:16px}.ap-composer-note i{color:#147ab5}@media(max-width:575px){.ap-composer-head{align-items:flex-start}.ap-composer-toggle{margin-top:1px;padding:7px 10px}.ap-composer-toggle span{display:none}}
.ap-account-note{grid-column:1/-1;border:1px solid #f2d9a0;background:#fff9e9;color:#765b1d;border-radius:11px;padding:12px 14px;font-size:.78rem;line-height:1.5}.ap-account-note strong{color:#5d4510}.ap-account-note i{color:#b57b08;margin-right:5px}
.ap-recipient-panel{grid-column:1/-1;border:1px solid #cfe5f5;background:#f5fbff;border-radius:12px;padding:14px}.ap-recipient-panel h3{font-size:.86rem;color:#1d4f70;font-weight:800;margin:0 0 10px}.ap-recipient-grid{display:grid;grid-template-columns:minmax(170px,.6fr) minmax(220px,1fr) auto;gap:10px;align-items:end}.ap-recipient-status{grid-column:1/-1;display:none;padding:8px 10px;border-radius:8px;font-size:.75rem;line-height:1.4}.ap-recipient-status.is-visible{display:block}.ap-recipient-status.is-success{background:#e9f8f0;color:#1a724a}.ap-recipient-status.is-error{background:#fff0f1;color:#a53f4c}.ap-student-only{display:none}.ap-student-only.is-visible{display:block}@media(max-width:575px){.ap-recipient-grid{grid-template-columns:1fr}.ap-recipient-grid .ap-field{grid-column:auto}.ap-recipient-grid .btn{width:100%}}
.ap-school-fee-level{display:none}.ap-school-fee-level.is-visible{display:block}.ap-school-fee-note{display:none}.ap-school-fee-note.is-visible{display:block}
.ap-actions{display:flex;gap:5px;align-items:center;white-space:nowrap}.ap-action-form{display:inline-flex;margin:0}.ap-action-form .btn{min-height:31px;border-radius:7px;font-size:.68rem;font-weight:800}.ap-action-form .btn i{margin-right:3px}@media(max-width:575px){.ap-actions{flex-direction:column;align-items:stretch}.ap-action-form .btn{width:100%}}
.ap-pending-head{align-items:center}.ap-pending-list{display:grid;gap:8px;padding:0 20px 17px}.ap-pending-row{display:flex;align-items:center;justify-content:space-between;gap:12px;border:1px solid #e3edf4;border-radius:10px;padding:10px 12px;background:#fbfdff}.ap-pending-info{min-width:0}.ap-pending-info strong{display:block;color:#21445d;font-size:.82rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ap-pending-info small{display:block;color:#7b8e9e;font-size:.7rem;margin-top:2px}.ap-pending-actions{display:flex;gap:6px;align-items:center;flex-shrink:0}.ap-pending-actions .btn{min-height:32px;border-radius:7px;font-size:.68rem;font-weight:800}@media(max-width:575px){.ap-pending-list{padding:0 14px 14px}.ap-pending-row{align-items:flex-start;flex-direction:column}.ap-pending-actions{width:100%;display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}.ap-pending-actions .btn{width:100%;padding-left:5px;padding-right:5px}}
</style>

<style>
@media (max-width:700px){
    .ap-table-wrap{overflow:visible;padding:10px 9px}
    .ap-table{min-width:0;display:block}
    .ap-table thead{display:none}
    .ap-table tbody{display:grid;gap:10px}
    .ap-table tbody tr{display:grid;grid-template-columns:1fr 1fr;background:#fff;border:1px solid #e2ebf1;border-radius:12px;box-shadow:0 4px 12px rgba(30,67,98,.04);overflow:hidden}
    .ap-table tbody td{display:block;padding:10px 11px;border-bottom:1px solid #edf2f6;min-width:0}
    .ap-table tbody td::before{display:block;color:#8293a1;font-size:.61rem;letter-spacing:.05em;text-transform:uppercase;font-weight:800;margin-bottom:3px}
    .ap-table tbody td:nth-child(1)::before{content:'Date'}
    .ap-table tbody td:nth-child(2)::before{content:'Payer'}
    .ap-table tbody td:nth-child(3)::before{content:'Service'}
    .ap-table tbody td:nth-child(4)::before{content:'Session'}
    .ap-table tbody td:nth-child(5)::before{content:'Reference'}
    .ap-table tbody td:nth-child(6)::before{content:'Amount'}
    .ap-table tbody td:nth-child(7)::before{content:'Status'}
    .ap-table tbody td:nth-child(8){grid-column:1/-1;border-bottom:0;padding-top:8px}
    .ap-table tbody td:nth-child(8)::before{content:'Actions'}
    .ap-table tbody td[colspan]{grid-column:1/-1;border-bottom:0;text-align:center}
    .ap-table tbody td[colspan]::before{display:none}
    .ap-person,.ap-description{max-width:none}
    .ap-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;width:100%}
    .ap-actions .btn,.ap-actions .ap-action-form,.ap-actions .ap-action-form .btn{width:100%;min-width:0}
    .ap-actions .btn{padding-left:5px;padding-right:5px;font-size:.64rem}
}
.ap-reconcile-card{margin-top:16px;border:1px solid #cfe5f5;background:#fff}
.ap-reconcile-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
.ap-reconcile-toggle{min-height:38px;border-radius:9px;font-weight:800;white-space:nowrap}
.ap-reconcile-note{border:1px solid #cfe5f5;background:#f3faff;color:#527088;border-radius:10px;padding:11px 13px;font-size:.78rem;line-height:1.5;margin-bottom:16px}
.ap-reconcile-note i{color:#147ab5}
.ap-reconcile-body{display:none;padding:20px;border-top:1px solid #edf3f7}
.ap-reconcile-body.is-open{display:block}
.ap-reconcile-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.ap-reconcile-grid .full{grid-column:1/-1}
.ap-reconcile-lookup{display:flex;gap:8px;align-items:end}
.ap-reconcile-lookup .ap-field{flex:1}
.ap-reconcile-lookup .btn{min-height:44px;border-radius:9px;font-weight:800;white-space:nowrap}
.ap-reconcile-status{display:none;border-radius:9px;padding:10px 12px;font-size:.78rem;line-height:1.5}
.ap-reconcile-status.is-visible{display:block}
.ap-reconcile-status.is-success{background:#e9f8f0;color:#1a724a;border:1px solid #c6ead6}
.ap-reconcile-status.is-error{background:#fff0f1;color:#a53f4c;border:1px solid #f1ccd1}
.ap-reconcile-gateway{display:none;border:1px solid #bce5d2;background:#f1fcf6;border-radius:11px;padding:13px}
.ap-reconcile-gateway.is-visible{display:block}
.ap-reconcile-gateway h3{font-size:.85rem;color:#147448;font-weight:800;margin:0 0 9px}
.ap-reconcile-gateway-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.ap-reconcile-gateway-item{background:#fff;border:1px solid #d9eee3;border-radius:8px;padding:8px;min-width:0}
.ap-reconcile-gateway-item small{display:block;color:#789184;font-size:.62rem;text-transform:uppercase;font-weight:800}
.ap-reconcile-gateway-item strong{display:block;color:#1d4839;font-size:.8rem;margin-top:3px;overflow-wrap:anywhere}
.ap-reconcile-submit{min-height:45px;border-radius:9px;font-weight:800}
@media(max-width:820px){.ap-reconcile-gateway-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:575px){.ap-reconcile-head{align-items:flex-start;flex-direction:column}.ap-reconcile-toggle{width:100%}.ap-reconcile-body{padding:15px}.ap-reconcile-grid{grid-template-columns:1fr;gap:11px}.ap-reconcile-grid .full{grid-column:auto}.ap-reconcile-lookup{display:block}.ap-reconcile-lookup .btn{width:100%;margin-top:8px}.ap-reconcile-gateway-grid{grid-template-columns:1fr 1fr}.ap-reconcile-submit{width:100%}}
</style>

<div class="admin-payment-page">
    <div class="admin-payment-wrap">
        <section class="ap-hero">
            <p class="ap-kicker"><i class="fas fa-shield-alt mr-1"></i> Finance workspace</p>
            <div class="d-flex justify-content-between align-items-end flex-wrap" style="gap:14px">
                <div><h1>Admin payments</h1><p>Review invoices created by the administration team, follow their status, and create a secure Remita invoice from one workspace.</p></div>
                <div class="d-flex flex-wrap" style="gap:8px">
                    <a href="{{ route('admin.make-payment', ['reconcile' => 1]) }}#reconciliation" class="btn btn-warning"><i class="fas fa-link mr-1"></i> Record missing payment</a>
                    <a href="{{ url('/fees due') }}" class="btn btn-light"><i class="fas fa-arrow-left mr-1"></i> Back to fees</a>
                </div>
            </div>
        </section>

        @if(session('success'))<div class="alert alert-success ap-alert mt-3"><i class="fas fa-check-circle mr-1"></i>{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger ap-alert mt-3"><i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger ap-alert mt-3"><strong>Please review the payment details.</strong><ul class="mb-0 mt-1 pl-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section class="ap-metrics" aria-label="Payment summary">
            <div class="ap-metric"><small>Payments found</small><strong>{{ number_format((int) ($metrics['records'] ?? 0)) }}</strong><span>Current filters</span></div>
            <div class="ap-metric green"><small>Paid</small><strong>{{ number_format((int) ($metrics['paid_count'] ?? 0)) }}</strong><span>{{ $currency($metrics['paid_amount'] ?? 0) }}</span></div>
            <div class="ap-metric amber"><small>Awaiting payment</small><strong>{{ number_format((int) ($metrics['pending_count'] ?? 0)) }}</strong><span>{{ $currency($metrics['pending_amount'] ?? 0) }}</span></div>
            <div class="ap-metric red"><small>Unsuccessful</small><strong>{{ number_format((int) ($metrics['failed_count'] ?? 0)) }}</strong><span>Failed or cancelled</span></div>
            <div class="ap-metric"><small>Session view</small><strong>{{ $filters['payment_session'] ?: 'All sessions' }}</strong><span>Use filters below</span></div>
        </section>

        @if(false && $pendingPayments->isNotEmpty())
            <section class="ap-card mb-3">
                <div class="ap-card-head ap-pending-head"><div><h2><i class="fas fa-hourglass-half mr-1 text-warning"></i> Pending payments</h2><p>Open Remita, verify the result, or cancel an unpaid invoice.</p></div><span class="ap-status pending">{{ $pendingPayments->count() }} on this page</span></div>
                <div class="ap-pending-list">
                    @foreach($pendingPayments as $pendingPayment)
                        <div class="ap-pending-row"><div class="ap-pending-info"><strong>{{ $pendingPayment->name ?: 'Unnamed payer' }}</strong><small>{{ $pendingPayment->description ?: 'Payment' }} · {{ $pendingPayment->rrr }} · {{ $currency($pendingPayment->amount ?? 0) }}</small></div><div class="ap-pending-actions"><button class="btn btn-success js-pending-paynow" type="button" data-rrr="{{ $pendingPayment->rrr }}"><i class="fas fa-credit-card"></i> Pay now</button><form method="POST" action="{{ route('admin.make-payment.verify', $pendingPayment->id) }}" class="ap-action-form js-admin-action-form">@csrf<button class="btn btn-info text-white" type="submit" data-loading="Checking..."><i class="fas fa-shield-check"></i> Verify</button></form><form method="POST" action="{{ route('admin.make-payment.cancel', $pendingPayment->id) }}" class="ap-action-form js-admin-action-form" data-confirm="Cancel this pending payment? It will remain in the records as cancelled.">@csrf<button class="btn btn-outline-danger" type="submit" data-loading="Cancelling..."><i class="fas fa-ban"></i> Cancel</button></form></div></div>
                    @endforeach
                </div>
            </section>
        @endif

        @if(is_array($paymentResult))
            <section class="ap-result">
                <h3><i class="fas fa-file-invoice-dollar mr-1"></i> Invoice ready for payment</h3>
                <p>Give the payer the RRR below or open the secure PayNow widget on their behalf.</p>
                <div class="ap-result-grid">
                    <div class="ap-result-item"><small>Payer</small><strong>{{ $paymentResult['payer_name'] ?? '—' }}</strong></div>
                    <div class="ap-result-item"><small>Service</small><strong>{{ $paymentResult['service_label'] ?? '—' }}</strong></div>
                    <div class="ap-result-item"><small>Description</small><strong>{{ $paymentResult['description'] ?? '—' }}</strong></div>
                    <div class="ap-result-item"><small>RRR</small><strong>{{ $paymentResult['rrr'] ?? '—' }}</strong></div>
                    <div class="ap-result-item"><small>Total to pay</small><strong>₦{{ number_format((float) ($paymentResult['total_amount'] ?? 0), 2) }}</strong></div>
                    <div class="ap-result-item"><small>Order ID</small><strong>{{ $paymentResult['order_id'] ?? '—' }}</strong></div>
                </div>
                <div class="ap-pay"><button type="button" class="btn btn-success js-admin-paynow" data-rrr="{{ $paymentResult['rrr'] ?? '' }}"><i class="fas fa-credit-card mr-1"></i> Open Remita PayNow</button></div>
            </section>
        @endif

        <div class="ap-layout">
            <section class="ap-card">
                <div class="ap-card-head ap-composer-head"><div><h2><i class="fas fa-plus-circle mr-1 text-primary"></i> Create payment invoice</h2><p>Open this form only when you need to create a new Remita invoice.</p></div><button class="btn btn-primary ap-composer-toggle" type="button" aria-expanded="{{ $composerOpen ? 'true' : 'false' }}" aria-controls="adminPaymentComposer"><i class="fas fa-plus mr-1"></i> <span>{{ $composerOpen ? 'Hide form' : 'New payment' }}</span></button></div>
                <div class="ap-card-body collapse {{ $composerOpen ? 'show' : '' }}" id="adminPaymentComposer">
                    <div class="ap-composer-note"><i class="fas fa-circle-info mr-1"></i> Creating an invoice does not mark it as paid. The payment remains pending until Remita confirms it.</div>
                    <form method="POST" action="{{ route('admin.make-payment.create') }}" id="adminPaymentForm">
                        @csrf
                        <div class="ap-form-grid">
                            <div class="ap-recipient-panel">
                                <h3><i class="fas fa-user-check mr-1"></i> Who is this payment for?</h3>
                                <div class="ap-recipient-grid">
                                    <div class="ap-field">
                                        <label class="ap-label" for="recipient_type">Recipient <span class="text-danger">*</span></label>
                                        <select id="recipient_type" name="recipient_type" class="form-select" required>
                                            <option value="student" {{ old('recipient_type', 'student') === 'student' ? 'selected' : '' }}>Student</option>
                                            <option value="user" {{ old('recipient_type') === 'user' ? 'selected' : '' }}>Other portal user</option>
                                            <option value="other" {{ old('recipient_type') === 'other' ? 'selected' : '' }}>Other payer</option>
                                        </select>
                                    </div>
                                    <div class="ap-field ap-student-only" id="studentNumberField">
                                        <label class="ap-label" for="student_number">Student ID number <span class="text-danger">*</span></label>
                                        <input id="student_number" name="student_number" class="form-control" value="{{ old('student_number') }}" maxlength="80" placeholder="For example 22/08/08/0010" autocomplete="off">
                                        <div class="ap-help">Enter the student’s ID number to fill in the name and contact details.</div>
                                    </div>
                                    <div class="ap-field ap-student-only" id="portalUsernameField">
                                        <label class="ap-label" for="portal_username">Portal username or account ID <span class="text-danger">*</span></label>
                                        <input id="portal_username" name="portal_username" class="form-control" value="{{ old('portal_username') }}" maxlength="100" placeholder="Enter the user's login name" autocomplete="off">
                                        <div class="ap-help">Contact details can be reviewed or completed below.</div>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary" id="findStudentButton"><i class="fas fa-search mr-1"></i> Find student</button>
                                    <div class="ap-recipient-status" id="recipientStatus" role="status"></div>
                                </div>
                            </div>
                            <div class="ap-account-note"><i class="fas fa-shield-halved"></i><strong>Primary Remita account for this payment</strong><br>These details replace the configured primary account for this invoice only. Remita will accept only an account number that has been whitelisted for the university merchant profile. Use the exact account number and bank code supplied by the accounts office.</div>
                            <div class="ap-field"><label class="ap-label" for="primary_account_name">Account name <span class="text-danger">*</span></label><input id="primary_account_name" name="primary_account_name" class="form-control" value="{{ old('primary_account_name') }}" required maxlength="160" placeholder="Name registered with the bank"></div>
                            <div class="ap-field"><label class="ap-label" for="primary_account_number">Account number <span class="text-danger">*</span></label><input id="primary_account_number" name="primary_account_number" class="form-control" value="{{ old('primary_account_number') }}" required inputmode="numeric" autocomplete="off" maxlength="20" pattern="[0-9]{10,20}" placeholder="Whitelisted account number"><div class="ap-help">Only a Remita-whitelisted account will work.</div></div>
                            <div class="ap-field"><label class="ap-label" for="primary_bank_code">Bank code <span class="text-danger">*</span></label><input id="primary_bank_code" name="primary_bank_code" class="form-control" value="{{ old('primary_bank_code') }}" required inputmode="numeric" autocomplete="off" maxlength="12" pattern="[0-9]{3,12}" placeholder="CBN / bank routing code"></div>
                            <div class="ap-field"><label class="ap-label" for="payer_name">Payer name <span class="text-danger">*</span></label><input id="payer_name" name="payer_name" class="form-control" value="{{ old('payer_name') }}" required placeholder="Full name of the payer"></div>
                            <div class="ap-field"><label class="ap-label" for="service_type">Payment service <span class="text-danger">*</span></label><select id="service_type" name="service_type" class="form-select" required><option value="">Select service</option>@foreach($services as $service)<option value="{{ $service['key'] }}" data-amount="{{ $service['amount'] ?? 0 }}" data-description="{{ $service['label'] ?? $service['key'] }}" {{ old('service_type') === $service['key'] ? 'selected' : '' }}>{{ $service['label'] ?? $service['key'] }}@if((float) ($service['amount'] ?? 0) > 0) — ₦{{ number_format((float) $service['amount'], 2) }}@endif</option>@endforeach</select><div class="ap-help">The selected service determines how the payment is recorded.</div></div>
                            <div class="ap-field"><label class="ap-label" for="email">Email address <span class="text-danger">*</span></label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required placeholder="payer@example.com"></div>
                            <div class="ap-field"><label class="ap-label" for="phone">Phone number <span class="text-danger">*</span></label><input id="phone" name="phone" type="tel" class="form-control" value="{{ old('phone') }}" required placeholder="08012345678"></div>
                            <div class="ap-field ap-school-fee-level" id="schoolFeeLevelField"><label class="ap-label" for="school_fee_level">Level to pay for <span class="text-danger">*</span></label><select id="school_fee_level" name="level" class="form-select"><option value="">Find a student first</option></select><div class="ap-help">The amount is matched to the student’s programme and selected level.</div></div>
                            <div class="ap-field"><label class="ap-label" for="amount">Amount <span class="text-danger">*</span></label><input id="amount" name="amount" type="number" class="form-control" min="1" step="0.01" value="{{ old('amount') }}" required placeholder="0.00"><div class="ap-help" id="amountHelp">Enter the amount to collect.</div></div>
                            <div class="ap-field"><label class="ap-label" for="session">Academic session <span class="text-danger">*</span></label><select id="session" name="session" class="form-select" required>@foreach($sessions as $sessionRow)<option value="{{ $sessionRow->title }}" {{ old('session', $currentPaymentSession) === $sessionRow->title ? 'selected' : '' }}>{{ $sessionRow->title }}@if($sessionRow->title === $currentPaymentSession) — current @elseif($futurePaymentSession && $sessionRow->title === $futurePaymentSession) — next session @endif</option>@endforeach</select><div class="ap-help">You can record a payment for the current session or a future session. The session is saved on the invoice.</div></div>
                            <div class="ap-field full"><label class="ap-label" for="description">Payment description <span class="text-danger">*</span></label><textarea id="description" name="description" class="form-control" required maxlength="180" placeholder="What is this payment for?">{{ old('description') }}</textarea><div class="ap-help">This description appears on the invoice and in the payment records.</div></div>
                        </div>
                        <button type="submit" class="btn btn-primary ap-submit" id="adminPaymentSubmit"><i class="fas fa-file-invoice-dollar mr-1"></i> Create payment invoice</button>
                    </form>
                </div>
            </section>
            <aside class="ap-card">
                <div class="ap-summary"><h3><i class="fas fa-lock mr-1"></i> Secure collection</h3><p>This workflow uses the same Remita preparation and invoice transaction used by student payments.</p></div>
                <div class="ap-checklist"><h3>Before creating the invoice</h3><div><i class="fas fa-check-circle"></i><span>Confirm the payer’s email and phone number.</span></div><div><i class="fas fa-check-circle"></i><span>Select the service that matches the payment.</span></div><div><i class="fas fa-check-circle"></i><span>Enter the base amount to collect.</span></div><div><i class="fas fa-check-circle"></i><span>Review the description before submitting.</span></div><p class="ap-rules mt-3 mb-0"><strong>Important:</strong> Creating the invoice does not mark it as paid. It remains pending until Remita confirms payment.</p></div>
            </aside>
        </div>

        <section class="ap-card ap-reconcile-card" id="reconciliation">
            <div class="ap-card-head ap-reconcile-head">
                <div><h2><i class="fas fa-link mr-1 text-primary"></i> Record a successful payment</h2><p>Use this only when Remita confirms a payment but the portal has no invoice for its reference.</p></div>
                <button class="btn btn-outline-primary ap-reconcile-toggle" type="button" id="reconcileToggle" aria-expanded="{{ $reconciliationOpen ? 'true' : 'false' }}" aria-controls="reconcileBody"><i class="fas fa-{{ $reconciliationOpen ? 'chevron-up' : 'plus' }} mr-1"></i> {{ $reconciliationOpen ? 'Hide reconciliation' : 'Open reconciliation' }}</button>
            </div>
            <div class="ap-reconcile-body {{ $reconciliationOpen ? 'is-open' : '' }}" id="reconcileBody">
                <div class="ap-reconcile-note"><i class="fas fa-shield-halved mr-1"></i><strong>Safe matching:</strong> the RRR is checked again with Remita when you save. The confirmed gateway amount is used; it cannot be edited in the browser. Existing RRRs cannot be duplicated.</div>
                <form id="reconcileForm" novalidate>
                    @csrf
                    <div class="ap-reconcile-grid">
                        <div class="ap-reconcile-lookup full">
                            <div class="ap-field"><label class="ap-label" for="reconcile_rrr">Remita reference (RRR) <span class="text-danger">*</span></label><input id="reconcile_rrr" name="rrr" class="form-control" inputmode="numeric" maxlength="12" pattern="[0-9]{12}" placeholder="Enter the 12-digit RRR" autocomplete="off" required><div class="ap-help">Look up the reference before selecting the account and service.</div></div>
                            <button type="button" class="btn btn-primary" id="reconcileLookupButton"><i class="fas fa-search mr-1"></i> Check RRR</button>
                        </div>
                        <div class="ap-reconcile-status full" id="reconcileLookupStatus" role="status"></div>
                        <div class="ap-reconcile-gateway full" id="reconcileGatewaySummary">
                            <h3><i class="fas fa-circle-check mr-1"></i> Remita payment confirmed</h3>
                            <div class="ap-reconcile-gateway-grid">
                                <div class="ap-reconcile-gateway-item"><small>Amount</small><strong id="reconcileGatewayAmount">—</strong></div>
                                <div class="ap-reconcile-gateway-item"><small>Reference</small><strong id="reconcileGatewayRrr">—</strong></div>
                                <div class="ap-reconcile-gateway-item"><small>Service</small><strong id="reconcileGatewayService">—</strong></div>
                                <div class="ap-reconcile-gateway-item"><small>Gateway status</small><strong id="reconcileGatewayStatus">—</strong></div>
                            </div>
                        </div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_recipient_type">Who is this payment for? <span class="text-danger">*</span></label><select id="reconcile_recipient_type" name="recipient_type" class="form-select" required><option value="student">Student</option><option value="user">Other portal user</option><option value="other">Other payer</option></select></div>
                        <div class="ap-field" id="reconcileStudentField"><label class="ap-label" for="reconcile_student_number">Student ID number <span class="text-danger">*</span></label><div class="input-group"><input id="reconcile_student_number" name="student_number" class="form-control" maxlength="80" placeholder="For example 22/08/08/0010" autocomplete="off"><button type="button" class="btn btn-outline-primary" id="reconcileFindRecipient"><i class="fas fa-search"></i></button></div></div>
                        <div class="ap-field" id="reconcileUserField" style="display:none"><label class="ap-label" for="reconcile_portal_username">Portal username or account ID <span class="text-danger">*</span></label><div class="input-group"><input id="reconcile_portal_username" name="portal_username" class="form-control" maxlength="100" placeholder="Enter the portal account"><button type="button" class="btn btn-outline-primary" id="reconcileFindUser"><i class="fas fa-search"></i></button></div></div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_payer_name">Payer name <span class="text-danger">*</span></label><input id="reconcile_payer_name" name="payer_name" class="form-control" maxlength="160" placeholder="Full name"></div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_email">Email address</label><input id="reconcile_email" name="email" type="email" class="form-control" maxlength="160" placeholder="payer@example.com"></div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_phone">Phone number</label><input id="reconcile_phone" name="phone" type="tel" class="form-control" maxlength="30" placeholder="08012345678"></div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_service_type">Payment service <span class="text-danger">*</span></label><select id="reconcile_service_type" name="service_type" class="form-select" required><option value="">Select service</option>@foreach($services as $service)<option value="{{ $service['key'] ?? '' }}" data-service-type-id="{{ $service['service_type_id'] ?? '' }}">{{ $service['label'] ?? ($service['key'] ?? 'Service') }}</option>@endforeach</select></div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_session">Academic session <span class="text-danger">*</span></label><select id="reconcile_session" name="session" class="form-select" required>@foreach($sessions as $sessionRow)<option value="{{ $sessionRow->title }}" {{ $currentPaymentSession === $sessionRow->title ? 'selected' : '' }}>{{ $sessionRow->title }}@if($sessionRow->title === $currentPaymentSession) — current @elseif($futurePaymentSession && $sessionRow->title === $futurePaymentSession) — next session @endif</option>@endforeach</select></div>
                        <div class="ap-field"><label class="ap-label" for="reconcile_amount">Confirmed amount</label><input id="reconcile_amount" class="form-control bg-light" readonly placeholder="Check the RRR first"></div>
                        <div class="ap-field full"><label class="ap-label" for="reconcile_description">Payment description <span class="text-danger">*</span></label><textarea id="reconcile_description" name="description" class="form-control" maxlength="180" required placeholder="For example: School fees — external Remita payment"></textarea></div>
                        <div class="ap-reconcile-status full" id="reconcileFormStatus" role="status"></div>
                    </div>
                    <button type="submit" class="btn btn-success ap-reconcile-submit mt-3" id="reconcileSubmitButton" disabled><i class="fas fa-file-circle-check mr-1"></i> Save confirmed payment</button>
                </form>
            </div>
        </section>

        <section class="ap-card mt-3">
            <div class="ap-card-head ap-filter-head"><div><h2><i class="fas fa-list-ul mr-1 text-primary"></i> Admin payment transactions</h2><p>Invoices created through this admin payment desk, including paid, pending and unsuccessful payments.</p></div><button class="btn btn-outline-primary btn-sm ap-filter-toggle" type="button" id="paymentFilterToggle"><i class="fas fa-sliders-h mr-1"></i> Filters</button></div>
            <form method="GET" action="{{ route('admin.make-payment') }}" class="ap-filter" id="paymentFilterForm">
                <div><label for="payment_q">Search</label><input id="payment_q" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="Name, ID, RRR or description"></div>
                <div><label for="payment_status">Status</label><select id="payment_status" name="status" class="form-select"><option value="">All statuses</option>@foreach(['Paid','Pending','Processing','Failed','Cancelled','Rejected'] as $statusOption)<option value="{{ $statusOption }}" {{ ($filters['status'] ?? '') === $statusOption ? 'selected' : '' }}>{{ $statusOption }}</option>@endforeach</select></div>
                <div><label for="payment_session">Session</label><select id="payment_session" name="payment_session" class="form-select"><option value="">All sessions</option>@foreach($sessions as $sessionRow)<option value="{{ $sessionRow->title }}" {{ ($filters['payment_session'] ?? '') === $sessionRow->title ? 'selected' : '' }}>{{ $sessionRow->title }}</option>@endforeach</select></div>
                <div><label for="payment_description">Description</label><select id="payment_description" name="description" class="form-select"><option value="">All descriptions</option>@foreach(($paymentDescriptions ?? []) as $descriptionOption)<option value="{{ $descriptionOption }}" {{ ($filters['description'] ?? '') === $descriptionOption ? 'selected' : '' }}>{{ $descriptionOption }}</option>@endforeach</select></div>
                <div><label for="payment_from">From</label><input id="payment_from" type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></div>
                <div><label for="payment_to">To</label><input id="payment_to" type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></div>
                <div class="ap-filter-actions"><button class="btn btn-primary" type="submit"><i class="fas fa-search mr-1"></i> Apply</button><a class="btn btn-light" href="{{ route('admin.make-payment') }}">Clear</a></div>
            </form>
            <div class="ap-table-wrap"><table class="ap-table"><thead><tr><th>Date</th><th>Payer</th><th>Service / description</th><th>Session</th><th>Reference</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                @forelse(($payments ?? collect()) as $payment)
                    @php
                        $displayName = trim((string) ($payment->name ?? '')) ?: trim((string) ($payment->account_name ?? '')) ?: 'Unnamed payer';
                        $studentNumber = trim((string) ($payment->student_id ?? ''));
                        $statusClass = strtolower((string) ($payment->status ?? 'other'));
                        $statusClass = in_array($statusClass, ['paid','pending','processing','failed','cancelled','rejected'], true) ? $statusClass : 'other';
                        $displayAmount = $payment->amount ?? (($payment->base_amount ?? 0) + ($payment->surcharge_amount ?? 0));
                    @endphp
                    <tr><td><strong>{{ $payment->created_at ? \Carbon\Carbon::parse($payment->created_at)->format('d M Y') : '—' }}</strong><span class="ap-sub">{{ $payment->created_at ? \Carbon\Carbon::parse($payment->created_at)->format('h:i A') : '' }}</span></td><td><div class="ap-person" title="{{ $displayName }}">{{ $displayName }}</div><span class="ap-sub">{{ $studentNumber ?: ($payment->email ?: ($payment->phone ?: 'External payer')) }}</span></td><td><div class="ap-description" title="{{ $payment->description ?: 'Payment' }}">{{ $payment->description ?: 'Payment' }}</div><span class="ap-sub">{{ $payment->payment_method ?: 'Remita' }}</span></td><td>{{ $payment->session ?: '—' }}</td><td><strong>{{ $payment->rrr ?: '—' }}</strong><span class="ap-sub">{{ $payment->orderId ?: '' }}</span></td><td class="ap-amount">{{ $currency($displayAmount) }}</td><td><span class="ap-status {{ $statusClass }}">{{ $payment->status ?: 'Unknown' }}</span></td><td><div class="ap-actions">@if(in_array(strtolower((string) $payment->status), ['pending','processing'], true) && $payment->rrr)<form method="POST" action="{{ route('admin.make-payment.verify', $payment->id) }}" class="ap-action-form js-admin-action-form">@csrf<button class="btn btn-info text-white" type="submit" data-loading="Checking..."><i class="fas fa-shield-check"></i> Verify</button></form>@endif @if(in_array(strtolower((string) $payment->status), ['pending','processing'], true))<form method="POST" action="{{ route('admin.make-payment.cancel', $payment->id) }}" class="ap-action-form js-admin-action-form" data-confirm="Cancel this pending payment? It will remain in the records as cancelled.">@csrf<button class="btn btn-outline-danger" type="submit" data-loading="Cancelling..."><i class="fas fa-ban"></i> Cancel</button></form>@endif @if(!in_array(strtolower((string) $payment->status), ['pending','processing'], true))<span class="text-muted small">No action</span>@endif</div></td></tr>
                @empty
                    <tr><td colspan="8"><div class="ap-empty"><i class="fas fa-receipt"></i><strong>No payment transactions found</strong><div>Try clearing the filters or searching with another reference.</div></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if(isset($payments) && method_exists($payments, 'links'))<div class="ap-pagination">{{ $payments->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
        </section>
        <p class="ap-rules mt-3 mb-0"><strong>Payment status:</strong> A record is complete only after Remita confirms the payment. Pending invoices remain available for follow-up and do not count as paid collections.</p>
    </div>
</div>

<script src="{{ \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl() }}/payment/v1/remita-pay-inline.bundle.js"></script>
<script>
(function(){
    const service = document.getElementById('service_type');
    const amount = document.getElementById('amount');
    const description = document.getElementById('description');
    if(service){ service.addEventListener('change', function(){ const option=this.options[this.selectedIndex]; const configured=parseFloat(option?.dataset.amount || '0'); if(configured>0 && (!amount.value || Number(amount.value)===0)) amount.value=configured.toFixed(2); if(option?.dataset.description && !description.value) description.value=option.dataset.description; }); }
    const recipientType=document.getElementById('recipient_type');
    const studentNumberField=document.getElementById('studentNumberField');
    const studentNumber=document.getElementById('student_number');
    const portalUsernameField=document.getElementById('portalUsernameField');
    const portalUsername=document.getElementById('portal_username');
    const findStudentButton=document.getElementById('findStudentButton');
    const recipientStatus=document.getElementById('recipientStatus');
    const payerName=document.getElementById('payer_name');
    const payerEmail=document.getElementById('email');
    const payerPhone=document.getElementById('phone');
    const schoolFeeLevelField=document.getElementById('schoolFeeLevelField');
    const schoolFeeLevel=document.getElementById('school_fee_level');
    const paymentSession=document.getElementById('session');
    const amountHelp=document.getElementById('amountHelp');
    let matchedStudent=null;
    let matchedFeeLevels=[];
    const setRecipientStatus=function(message, type){ if(!recipientStatus)return; recipientStatus.textContent=message||''; recipientStatus.className='ap-recipient-status'+(message?' is-visible':'')+(type?' is-'+type:''); };
    const setRecipientMode=function(){ const mode=recipientType?.value||'student'; const isStudent=mode==='student'; const isUser=mode==='user'; if(studentNumberField) studentNumberField.classList.toggle('is-visible',isStudent); if(portalUsernameField) portalUsernameField.classList.toggle('is-visible',isUser); if(findStudentButton) findStudentButton.style.display=(isStudent||isUser)?'block':'none'; const studentLabel=document.querySelector('#studentNumberField .ap-label'); const userLabel=document.querySelector('#portalUsernameField .ap-label'); if(findStudentButton) findStudentButton.innerHTML='<i class="fas fa-search mr-1"></i> '+(isUser?'Find user':'Find student'); if(!isStudent&&!isUser) setRecipientStatus('', ''); };
    if(recipientType){ recipientType.addEventListener('change',setRecipientMode); setRecipientMode(); }
    const serviceSelectsSchoolFees=function(){return service?.value==='school_fees';};
    const updateSchoolFeeAmount=function(){ if(!serviceSelectsSchoolFees()||!schoolFeeLevel||!amount)return; const selected=schoolFeeLevel.value; const entrySession=(matchedStudent?.session_of_entry||'').trim(); const selectedSession=(paymentSession?.value||'').trim(); const targetType=entrySession!==''&&entrySession===selectedSession?'NEW':'RETURNING'; const fee=matchedFeeLevels.find(item=>item.level===selected&&item.type===targetType); amount.value=fee&&Number(fee.amount)>0?Number(fee.amount).toFixed(2):''; };
    const updateServiceAmountMode=function(){ const schoolFees=serviceSelectsSchoolFees(); if(schoolFeeLevelField) schoolFeeLevelField.classList.toggle('is-visible',schoolFees); if(schoolFeeLevel) schoolFeeLevel.required=schoolFees; if(amount){ amount.readOnly=schoolFees; amount.classList.toggle('bg-light',schoolFees); if(schoolFees) updateSchoolFeeAmount(); } if(amountHelp) amountHelp.textContent=schoolFees?'The amount is set from the student’s programme and selected level.':'Enter the amount to collect.'; };
    if(service){ service.addEventListener('change',function(){ const option=this.options[this.selectedIndex]; const configured=parseFloat(option?.dataset.amount||'0'); if(!serviceSelectsSchoolFees()&&configured>0&&(!amount.value||Number(amount.value)===0)) amount.value=configured.toFixed(2); if(option?.dataset.description&&!description.value) description.value=option.dataset.description; updateServiceAmountMode(); }); }
    if(schoolFeeLevel) schoolFeeLevel.addEventListener('change',updateSchoolFeeAmount);
    if(paymentSession) paymentSession.addEventListener('change',updateSchoolFeeAmount);
    [studentNumber,portalUsername].forEach(function(input){ if(input) input.addEventListener('input',function(){ matchedStudent=null; matchedFeeLevels=[]; if(schoolFeeLevel) schoolFeeLevel.innerHTML='<option value="">Find a student first</option>'; if(serviceSelectsSchoolFees()&&amount) amount.value=''; setRecipientStatus('Find the updated recipient before creating this invoice.',''); }); });
    if(findStudentButton){ findStudentButton.addEventListener('click', async function(){ const isUser=recipientType?.value==='user'; const input=isUser?portalUsername:studentNumber; const reference=(input?.value||'').trim(); if(!reference){ setRecipientStatus(isUser?'Enter a portal username or account ID first.':'Enter a student ID number first.','error'); input?.focus(); return; } const original=this.innerHTML; this.disabled=true; this.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Finding...'; setRecipientStatus('Searching the record…',''); try { const params=new URLSearchParams({student_number:reference,recipient_type:isUser?'user':'student'}); const response=await fetch('{{ route('admin.make-payment.recipient') }}?'+params.toString(),{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}); const data=await response.json().catch(()=>({})); if(!response.ok) throw new Error(data.message||'No matching record was found.'); const record=data.student||data.user||{}; if(payerName) payerName.value=record.name||''; if(payerEmail&&record.email) payerEmail.value=record.email; if(payerPhone) payerPhone.value=record.phone||''; matchedStudent=isUser?null:record; matchedFeeLevels=isUser?[]:(record.fee_levels||[]); if(schoolFeeLevel){ schoolFeeLevel.innerHTML='<option value="">Select level</option>'; const levels=[...new Set(matchedFeeLevels.map(item=>item.level).filter(Boolean))]; levels.forEach(level=>{ const option=document.createElement('option'); option.value=level; option.textContent=level+' level'; schoolFeeLevel.appendChild(option); }); if(record.current_level&&levels.includes(record.current_level)) schoolFeeLevel.value=record.current_level; else if(levels.length===1) schoolFeeLevel.value=levels[0]; } updateServiceAmountMode(); setRecipientStatus((record.name||'Account')+' is ready. Complete or review contact details before creating the invoice.','success'); } catch(error){ matchedStudent=null; matchedFeeLevels=[]; setRecipientStatus(error.message||'The record could not be found.','error'); } finally { this.disabled=false; this.innerHTML=isUser?'<i class="fas fa-search mr-1"></i> Find user':'<i class="fas fa-search mr-1"></i> Find student'; } }); }
    updateServiceAmountMode();
    const form=document.getElementById('adminPaymentForm'); const submit=document.getElementById('adminPaymentSubmit'); if(form&&submit){ form.addEventListener('submit', function(){ submit.disabled=true; submit.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Creating invoice...'; }); }
    document.querySelectorAll('.js-admin-action-form').forEach(function(actionForm){ actionForm.addEventListener('submit', function(event){ const message=this.dataset.confirm; if(message&&!window.confirm(message)){ event.preventDefault(); return; } const button=this.querySelector('button[type="submit"]'); if(button){ button.disabled=true; button.innerHTML='<i class="fas fa-spinner fa-spin"></i> '+(button.dataset.loading||'Processing...'); } }); });
    const composer=document.getElementById('adminPaymentComposer'); const composerToggle=document.querySelector('.ap-composer-toggle'); if(composer&&composerToggle){ const setComposer=function(open){ composer.classList.toggle('show',open); composer.style.display=open?'block':'none'; composerToggle.setAttribute('aria-expanded',open?'true':'false'); const label=composerToggle.querySelector('span'); if(label) label.textContent=open?'Hide form':'New payment'; }; setComposer({{ $composerOpen ? 'true' : 'false' }}); composerToggle.addEventListener('click',function(){ setComposer(!composer.classList.contains('show')); }); }
    const filterToggle=document.getElementById('paymentFilterToggle'); const paymentFilter=document.getElementById('paymentFilterForm'); if(filterToggle&&paymentFilter){ filterToggle.addEventListener('click', function(){ paymentFilter.classList.toggle('is-open'); }); }
    document.querySelectorAll('.ap-table tbody tr').forEach(function(row){ const cells=row.children; if(cells.length<8)return; const status=(cells[6].innerText||'').trim().toLowerCase(); const rrr=(cells[4].querySelector('strong')?.textContent||'').trim(); const actions=cells[7].querySelector('.ap-actions'); if(actions&&['pending','processing'].includes(status)&&rrr&&rrr!=='—'&&!actions.querySelector('.js-table-paynow')){ const button=document.createElement('button'); button.type='button'; button.className='btn btn-success js-table-paynow'; button.dataset.rrr=rrr; button.innerHTML='<i class="fas fa-credit-card"></i> Pay now'; actions.prepend(button); } });
    document.querySelectorAll('.js-pending-paynow,.js-table-paynow').forEach(function(payButton){ payButton.addEventListener('click', async function(){ const rrr=this.dataset.rrr; const original=this.innerHTML; this.disabled=true; this.innerHTML='<i class="fas fa-spinner fa-spin"></i> Opening...'; try{ const started=Date.now(); while(typeof window.RmPaymentEngine==='undefined' && Date.now()-started<15000){ await new Promise(resolve=>setTimeout(resolve,150)); } if(typeof window.RmPaymentEngine==='undefined') throw new Error('The Remita payment service is taking too long to load.'); const engine=window.RmPaymentEngine.init({key:@json(config('services.remita.public_key')),processRrr:true,channels:'card,bank,branch,ussd,qr,ibank,paywithremita,buyoncredit,wallet,phonenumber,transfer,enaira',transactionId:'UG-ADMIN-'+Date.now(),extendedData:{customFields:[{name:'rrr',value:rrr}]},onSuccess:function(){window.location.href='{{ url('/verify') }}?rrr='+encodeURIComponent(rrr);},onError:function(response){payButton.disabled=false;payButton.innerHTML=original;alert((response&&(response.message||response.error))||'Payment was not completed.');},onClose:function(){payButton.disabled=false;payButton.innerHTML=original;}}); engine.showPaymentWidget(); }catch(error){ this.disabled=false; this.innerHTML=original; alert(error.message||'The Remita payment service is unavailable.'); } }); });
    const payButton=document.querySelector('.js-admin-paynow'); if(payButton){ payButton.addEventListener('click', async function(){ const rrr=this.dataset.rrr; const original=this.innerHTML; this.disabled=true; this.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Opening Remita...'; try{ const started=Date.now(); while(typeof window.RmPaymentEngine==='undefined' && Date.now()-started<15000){ await new Promise(resolve=>setTimeout(resolve,150)); } if(typeof window.RmPaymentEngine==='undefined') throw new Error('The Remita payment service is taking too long to load.'); const engine=window.RmPaymentEngine.init({key:@json(config('services.remita.public_key')),processRrr:true,channels:'card,bank,branch,ussd,qr,ibank,paywithremita,buyoncredit,wallet,phonenumber,transfer,enaira',transactionId:'UG-ADMIN-'+Date.now(),extendedData:{customFields:[{name:'rrr',value:rrr}]},onSuccess:function(){window.location.href='{{ url('/verify') }}?rrr='+encodeURIComponent(rrr);},onError:function(response){payButton.disabled=false;payButton.innerHTML=original;alert((response&&(response.message||response.error))||'Payment was not completed.');},onClose:function(){payButton.disabled=false;payButton.innerHTML=original;}}); engine.showPaymentWidget(); }catch(error){ this.disabled=false; this.innerHTML=original; alert(error.message||'The Remita payment service is unavailable.'); } }); }

    const reconcileToggle=document.getElementById('reconcileToggle');
    const reconcileBody=document.getElementById('reconcileBody');
    if(new URLSearchParams(window.location.search).get('reconcile')==='1' || window.location.hash==='#reconciliation'){
        window.setTimeout(function(){ document.querySelector('.ap-reconcile-card')?.scrollIntoView({behavior:'auto',block:'start'}); },50);
    }
    const reconcileForm=document.getElementById('reconcileForm');
    const reconcileRrr=document.getElementById('reconcile_rrr');
    const reconcileLookupButton=document.getElementById('reconcileLookupButton');
    const reconcileLookupStatus=document.getElementById('reconcileLookupStatus');
    const reconcileFormStatus=document.getElementById('reconcileFormStatus');
    const reconcileGateway=document.getElementById('reconcileGatewaySummary');
    const reconcileSubmit=document.getElementById('reconcileSubmitButton');
    const reconcileRecipient=document.getElementById('reconcile_recipient_type');
    const reconcileStudentField=document.getElementById('reconcileStudentField');
    const reconcileUserField=document.getElementById('reconcileUserField');
    const reconcileStudent=document.getElementById('reconcile_student_number');
    const reconcileUser=document.getElementById('reconcile_portal_username');
    const reconcileFindRecipient=document.getElementById('reconcileFindRecipient');
    const reconcileFindUser=document.getElementById('reconcileFindUser');
    const reconcileService=document.getElementById('reconcile_service_type');
    const reconcilePayer=document.getElementById('reconcile_payer_name');
    const reconcileEmail=document.getElementById('reconcile_email');
    const reconcilePhone=document.getElementById('reconcile_phone');
    const reconcileDescription=document.getElementById('reconcile_description');
    const reconcileAmount=document.getElementById('reconcile_amount');
    const reconcileGatewayAmount=document.getElementById('reconcileGatewayAmount');
    const reconcileGatewayRrr=document.getElementById('reconcileGatewayRrr');
    const reconcileGatewayService=document.getElementById('reconcileGatewayService');
    const reconcileGatewayStatus=document.getElementById('reconcileGatewayStatus');
    const reconcileCsrf=document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    let reconcileGatewayData=null;
    const formatReconcileAmount=function(value){ const number=Number(value||0); return '₦'+number.toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2}); };
    const reconcileStatus=function(element,message,type){ if(!element)return; element.textContent=message||''; element.className='ap-reconcile-status'+(message?' is-visible':'')+(type?' is-'+type:''); };
    const clearReconcileResult=function(){ reconcileGatewayData=null; reconcileGateway?.classList.remove('is-visible'); if(reconcileSubmit)reconcileSubmit.disabled=true; reconcileStatus(reconcileLookupStatus,'',''); reconcileStatus(reconcileFormStatus,'',''); if(reconcileAmount)reconcileAmount.value=''; };
    const setReconcileRecipientMode=function(){ const mode=reconcileRecipient?.value||'student'; const isStudent=mode==='student'; const isUser=mode==='user'; if(reconcileStudentField)reconcileStudentField.style.display=isStudent?'block':'none'; if(reconcileUserField)reconcileUserField.style.display=isUser?'block':'none'; if(reconcileStudent)reconcileStudent.required=isStudent; if(reconcileUser)reconcileUser.required=isUser; };
    if(reconcileToggle&&reconcileBody){ reconcileToggle.addEventListener('click',function(){ const open=reconcileBody.classList.toggle('is-open'); reconcileToggle.setAttribute('aria-expanded',open?'true':'false'); reconcileToggle.innerHTML=open?'<i class="fas fa-chevron-up mr-1"></i> Hide reconciliation':'<i class="fas fa-plus mr-1"></i> Open reconciliation'; }); }
    if(reconcileRecipient){ reconcileRecipient.addEventListener('change',function(){ setReconcileRecipientMode(); clearReconcileResult(); }); setReconcileRecipientMode(); }
    if(reconcileRrr){ reconcileRrr.addEventListener('input',function(){ this.value=this.value.replace(/\D/g,'').slice(0,12); clearReconcileResult(); }); }
    const findReconcileRecipient=async function(button,input,type){ const reference=(input?.value||'').trim(); if(!reference){ reconcileStatus(reconcileFormStatus,type==='user'?'Enter the portal username or account ID first.':'Enter the student ID number first.','error'); input?.focus(); return; } const original=button.innerHTML; button.disabled=true; button.innerHTML='<i class="fas fa-spinner fa-spin"></i>'; reconcileStatus(reconcileFormStatus,'Looking up the account…',''); try{ const params=new URLSearchParams({student_number:reference,recipient_type:type}); const response=await fetch('{{ route('admin.make-payment.recipient') }}?'+params.toString(),{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}); const data=await response.json().catch(()=>({})); if(!response.ok)throw new Error(data.message||'No matching account was found.'); const record=data.student||data.user||{}; if(reconcilePayer)reconcilePayer.value=record.name||record.fullname||''; if(reconcileEmail)reconcileEmail.value=record.email||record.contact_email||record.home_email||''; if(reconcilePhone)reconcilePhone.value=record.phone||record.contact_phone||record.home_phone||''; reconcileStatus(reconcileFormStatus,(record.name||'Account')+' is ready. Review the payment details before saving.','success'); }catch(error){ reconcileStatus(reconcileFormStatus,error.message||'The account could not be found.','error'); }finally{ button.disabled=false; button.innerHTML=original; } };
    if(reconcileFindRecipient)reconcileFindRecipient.addEventListener('click',function(){findReconcileRecipient(this,reconcileStudent,'student');});
    if(reconcileFindUser)reconcileFindUser.addEventListener('click',function(){findReconcileRecipient(this,reconcileUser,'user');});
    if(reconcileLookupButton){ reconcileLookupButton.addEventListener('click',async function(){ const rrr=(reconcileRrr?.value||'').trim(); if(!/^\d{12}$/.test(rrr)){ reconcileStatus(reconcileLookupStatus,'Enter a valid 12-digit Remita reference.','error'); reconcileRrr?.focus(); return; } const original=this.innerHTML; this.disabled=true; this.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Checking…'; clearReconcileResult(); reconcileStatus(reconcileLookupStatus,'Checking the reference with Remita…',''); try{ const response=await fetch('{{ route('admin.make-payment.reconcile.lookup') }}',{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':reconcileCsrf,'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams({rrr}),credentials:'same-origin'}); const data=await response.json().catch(()=>({})); if(!response.ok)throw new Error(data.message||'The reference could not be confirmed.'); reconcileGatewayData=data.gateway||{}; if(reconcileGatewayAmount)reconcileGatewayAmount.textContent=formatReconcileAmount(reconcileGatewayData.amount); if(reconcileGatewayRrr)reconcileGatewayRrr.textContent=reconcileGatewayData.rrr||rrr; if(reconcileGatewayStatus)reconcileGatewayStatus.textContent=reconcileGatewayData.status||'Paid'; if(reconcileGatewayService)reconcileGatewayService.textContent=reconcileGatewayData.serviceTypeId||'Confirmed by Remita'; if(reconcileAmount)reconcileAmount.value=formatReconcileAmount(reconcileGatewayData.amount); if(reconcileService&&reconcileGatewayData.serviceTypeId){ const option=Array.from(reconcileService.options).find(item=>(item.dataset.serviceTypeId||'')===String(reconcileGatewayData.serviceTypeId)); if(option)reconcileService.value=option.value; } if(reconcileDescription&&!reconcileDescription.value)reconcileDescription.value='Remita payment — '+(reconcileService?.selectedOptions?.[0]?.textContent?.trim()||'confirmed payment'); reconcileGateway.classList.add('is-visible'); reconcileSubmit.disabled=false; reconcileStatus(reconcileLookupStatus,'Remita confirmed this payment. Complete the details below, then save it to the portal.','success'); }catch(error){ reconcileStatus(reconcileLookupStatus,error.message||'The reference could not be confirmed.','error'); }finally{ this.disabled=false; this.innerHTML=original; } }); }
    if(reconcileForm){ reconcileForm.addEventListener('submit',async function(event){ event.preventDefault(); if(!reconcileGatewayData){ reconcileStatus(reconcileFormStatus,'Check and confirm the RRR before saving it.','error'); return; } const original=reconcileSubmit.innerHTML; reconcileSubmit.disabled=true; reconcileSubmit.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Saving payment…'; reconcileStatus(reconcileFormStatus,'Saving the confirmed payment and applying it to the selected account…',''); try{ const response=await fetch('{{ route('admin.make-payment.reconcile') }}',{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':reconcileCsrf},body:new FormData(reconcileForm),credentials:'same-origin'}); const data=await response.json().catch(()=>({})); if(!response.ok)throw new Error(data.message||'The payment could not be saved.'); reconcileStatus(reconcileFormStatus,data.message||'The payment was added successfully.','success'); setTimeout(function(){window.location.reload();},900); }catch(error){ reconcileStatus(reconcileFormStatus,error.message||'The payment could not be saved.','error'); reconcileSubmit.disabled=false; reconcileSubmit.innerHTML=original; } }); }
})();
</script>
