@php
    $filters = $pgPaymentFilters;
    $counts = (array) $pgPaymentCounts;
    $reports = $pgPaymentReports;
    $pagination = $pgPaymentPagination;
    $labels = ['under_review'=>'Under review','verified'=>'Ready to approve','approved'=>'Approved','rejected'=>'Rejected'];
    $icons = ['under_review'=>'hourglass-half','verified'=>'check-double','approved'=>'check-circle','rejected'=>'times-circle'];
    $base = route('verify-payments.pg');
    $query = array_filter($filters, fn ($value) => $value !== '' && $value !== null);
    $total = array_sum($counts);
    $canBulk = \App\Support\PortalPermission::allows('/verify payments','bulk_approve');
    $hasVerified = $reports->contains(fn ($row) => ($row['status'] ?? '') === 'verified');
@endphp
@include('payment-support.ui')
<div class="ps-work vp-admin">
    <style>
        .pgv-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;padding:5px;border:1px solid #dce6ef;border-radius:12px;background:#f6f9fc;width:max-content;max-width:100%}
        .pgv-tabs a{display:inline-flex;align-items:center;gap:9px;padding:10px 15px;border-radius:9px;color:#37536e;text-decoration:none;font-weight:700}
        .pgv-tabs a[aria-current=page]{background:#fff;color:#075ca6;box-shadow:0 2px 8px #183d630d}
        .pgv-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;padding:24px;border-radius:16px;background:linear-gradient(120deg,#12395c,#116aa5);color:#fff;margin-bottom:18px}
        .pgv-hero h1{color:#fff}.pgv-hero p{color:#dceeff;margin-top:7px;max-width:680px}.pgv-hero small{color:#dceeff}
        .pgv-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:0 0 16px}
        .pgv-metric{display:block;padding:15px;border:1px solid #dce6ef;border-radius:13px;background:#fff;color:#173a58;text-decoration:none;box-shadow:0 3px 14px #133b5c08}
        .pgv-metric:hover,.pgv-metric[aria-current=page]{border-color:#2581bd;background:#f2f8fd;color:#075ca6}
        .pgv-metric span{display:flex;align-items:center;gap:8px;font-size:13px;color:#52697f}.pgv-metric strong{display:block;margin-top:5px;font-size:25px;line-height:1.1}
        .pgv-filter{display:grid;grid-template-columns:minmax(180px,2fr) minmax(150px,1fr) minmax(150px,1fr) auto auto;align-items:end;gap:12px;padding:16px;border:1px solid #dce6ef;border-radius:14px;background:#fff;margin:0 0 14px}
        .pgv-filter label{display:block}.pgv-filter .ps-input{margin-top:5px}.pgv-list{padding:0!important;overflow:hidden}.pgv-list-head{padding:18px 20px;border-bottom:1px solid #dce6ef;display:flex;justify-content:space-between;align-items:center;gap:12px}.pgv-table{width:100%;border-collapse:collapse}.pgv-table th,.pgv-table td{padding:13px 15px;border-bottom:1px solid #e4ebf2;text-align:left;vertical-align:middle}.pgv-table th{font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#52697f;background:#f6f9fc}.pgv-table tr:last-child td{border-bottom:0}.pgv-person strong,.pgv-person small{display:block}.pgv-ref{font-family:ui-monospace,monospace;overflow-wrap:anywhere;color:#16476c}.pgv-money{font-weight:700;white-space:nowrap}.pgv-open{font-size:13px;color:#52697f;margin-top:4px}.pgv-empty{text-align:center;padding:48px 18px}.pgv-empty i{font-size:30px;color:#6f8aa2}.pgv-empty h2{margin:10px 0 5px}.pgv-pages{padding:14px 18px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;border-top:1px solid #e4ebf2}
        @media(max-width:900px){.pgv-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.pgv-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.pgv-filter .ps-actions{grid-column:1/-1}}
        @media(max-width:600px){.pgv-tabs{width:100%;display:grid;grid-template-columns:1fr 1fr}.pgv-tabs a{justify-content:center;padding:9px 6px}.pgv-hero{padding:19px;display:block}.pgv-metrics{gap:8px}.pgv-metric{padding:12px}.pgv-metric strong{font-size:22px}.pgv-filter{grid-template-columns:1fr}.pgv-filter .ps-actions{grid-column:auto}.pgv-table,.pgv-table tbody,.pgv-table tr,.pgv-table td{display:block;width:100%}.pgv-table thead{display:none}.pgv-table tr{padding:13px;border-bottom:1px solid #dce6ef}.pgv-table td{display:grid;grid-template-columns:105px minmax(0,1fr);gap:8px;padding:8px 4px;border:0}.pgv-table td:before{content:attr(data-label);color:#52697f;font-size:12px;font-weight:700}.pgv-table td:last-child{display:block}.pgv-table td:last-child:before{content:none}.pgv-table .ps-btn{width:100%}}
    </style>
    <header class="pgv-hero">
        <div><span class="ps-eyebrow" style="color:#d9eeff">Bursary · Fees collection · Postgraduate</span><h1>Verify Payments</h1><p>Review postgraduate students’ missing-payment reports here. Evidence and decisions are securely read from the PG payment system.</p></div>
        <div class="ps-actions"><a class="ps-btn" href="{{ route('verify-payments.index') }}"><i class="fas fa-university"></i> Undergraduate queue</a><a class="ps-btn" href="{{ request()->fullUrl() }}"><i class="fas fa-sync-alt"></i> Refresh</a></div>
    </header>
    <nav class="pgv-tabs" aria-label="Payment report school"><a href="{{ route('verify-payments.index') }}"><i class="fas fa-university"></i> Undergraduate</a><a href="{{ route('verify-payments.pg') }}" aria-current="page"><i class="fas fa-graduation-cap"></i> Postgraduate</a></nav>
    @include('payment-support.messages')
    @if ($pgPaymentApiError)
        <div class="ps-box ps-banner ps-fail" role="alert"><strong>Postgraduate reports are temporarily unavailable.</strong><br>{{ $pgPaymentApiError }}<div class="ps-muted" style="margin-top:6px">No report was changed. Refresh this page to reconnect.</div></div>
    @else
        <section class="pgv-metrics" aria-label="Postgraduate report summary">
            @foreach ($labels as $key => $label)
                <a class="pgv-metric" href="{{ route('verify-payments.pg', array_filter($query + ['status'=>$key], fn($v)=>$v!=='' && $v!==null)) }}" @if($filters['status']===$key) aria-current="page" @endif>
                    <span><i class="fas fa-{{ $icons[$key] }}"></i>{{ $label }}</span><strong>{{ number_format((int)($counts[$key] ?? 0)) }}</strong>
                </a>
            @endforeach
        </section>
        <section class="ps-box">
            <form class="pgv-filter" method="get" action="{{ $base }}">
                <label>Find a report or student<input class="ps-input" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Name, PG number or report ID" maxlength="120"></label>
                <label>Academic session<select class="ps-input" name="session"><option value="">All sessions</option>@foreach($pgPaymentSessions as $term)<option value="{{ $term }}" @selected($filters['session']===$term)>{{ $term }}</option>@endforeach</select></label>
                <label>Review stage<select class="ps-input" name="status"><option value="">All stages</option>@foreach($labels as $key=>$label)<option value="{{ $key }}" @selected($filters['status']===$key)>{{ $label }}</option>@endforeach</select></label>
                <div class="ps-actions"><button class="ps-btn ps-main" type="submit"><i class="fas fa-search"></i> Apply</button><a class="ps-btn" href="{{ $base }}">Reset</a></div>
            </form>
            <div class="pgv-list-head"><div><h2>Postgraduate reports <span class="ps-pill">{{ number_format((int)($pagination['total'] ?? 0)) }}</span></h2><p class="ps-muted">Oldest open reports are shown first. Review each report before approving or rejecting it.</p></div><span class="ps-muted">{{ $filters['session'] ?: 'All sessions' }}</span></div>
            @if($reports->isEmpty())
                <div class="pgv-empty"><i class="fas fa-inbox" aria-hidden="true"></i><h2>No matching reports</h2><p class="ps-muted">Try another session, stage or search term. When the PG service is available, new student reports appear here.</p></div>
            @else
                @if($canBulk && $hasVerified)
                    <form method="post" action="{{ route('verify-payments.pg.bulk-approve') }}" id="pgReportBatch" data-title="Approve selected postgraduate reports?" data-confirm="Only reports already verified are selected. Their reported balances will be removed from the PG ledger, not entered as payments.">@csrf
                        <div class="ps-actions" style="padding:12px 16px;background:#f6f9fc;border-bottom:1px solid #dce6ef"><label class="ps-check"><input type="checkbox" id="pgSelectVerified"> Select verified reports on this page</label><span id="pgSelectedCount" class="ps-muted">0 selected</span><button class="ps-btn ps-good" type="submit" id="pgApproveSelected" disabled><i class="fas fa-check"></i> Approve selected</button></div>
                @endif
                <table class="pgv-table" aria-label="Postgraduate payment reports"><thead><tr>@if($canBulk && $hasVerified)<th>Select</th>@endif<th>Student</th><th>Session(s)</th><th>Reported amount</th><th>Submitted</th><th>Stage</th><th>Action</th></tr></thead><tbody>
                    @foreach($reports as $row)
                        @php $name=trim(($row['first_name']??'').' '.($row['middle_name']??'').' '.($row['last_name']??'')) ?: 'Student name unavailable'; $stage=$row['status']??'submitted'; @endphp
                        <tr>
                            @if($canBulk && $hasVerified)<td data-label="Select">@if($stage==='verified')<input type="checkbox" name="ids[]" value="{{ $row['id'] }}" class="pg-verified-check" aria-label="Select {{ $name }} for approval">@else<span aria-hidden="true">—</span>@endif</td>@endif
                            <td class="pgv-person" data-label="Student"><strong>{{ $name }}</strong><small>{{ $row['matric_number'] ?? 'PG ID unavailable' }}</small><small>Report {{ substr($row['id'],0,8) }}…</small></td>
                            <td data-label="Session(s)">{{ $row['sessions'] ?: 'Session unavailable' }}<div class="pgv-open">{{ (int)$row['item_count'] }} selected {{ \Illuminate\Support\Str::plural('balance',(int)$row['item_count']) }}</div></td>
                            <td class="pgv-money" data-label="Reported amount">₦{{ number_format((float)($row['reported_total']??0),2) }}</td>
                            <td data-label="Submitted">{{ \Carbon\Carbon::parse($row['created_at'])->format('j M Y, g:i a') }}</td>
                            <td data-label="Stage"><span class="ps-pill ps-{{ $stage==='submitted'?'under_review':$stage }}">{{ $labels[$stage==='submitted'?'under_review':$stage] ?? ucfirst(str_replace('_',' ',$stage)) }}</span>@if(in_array($stage,['submitted','under_review','verified']))<div class="pgv-open">Awaiting action</div>@endif</td>
                            <td><a class="ps-btn ps-main" href="{{ route('verify-payments.pg.show', array_merge(['id'=>$row['id']], $query)) }}"><i class="fas fa-eye"></i> {{ in_array($stage,['approved','rejected'])?'View report':'Review report' }}</a></td>
                        </tr>
                    @endforeach
                </tbody></table>
                @if($canBulk && $hasVerified)</form>@endif
                <footer class="pgv-pages"><span class="ps-muted">Page {{ $pagination['current_page'] }} of {{ max(1,(int)$pagination['last_page']) }} · {{ number_format((int)$pagination['total']) }} reports</span><div class="ps-actions">
                    @if($pagination['current_page']>1)<a class="ps-btn" href="{{ route('verify-payments.pg', $query + ['page'=>$pagination['current_page']-1]) }}">← Previous</a>@endif
                    @if($pagination['current_page']<$pagination['last_page'])<a class="ps-btn" href="{{ route('verify-payments.pg', $query + ['page'=>$pagination['current_page']+1]) }}">Next →</a>@endif
                </div></footer>
            @endif
        </section>
    @endif
</div>
@if($canBulk && $hasVerified)
<script>
(function(){
    const form=document.getElementById('pgReportBatch');
    if(!form)return;
    const all=document.getElementById('pgSelectVerified');
    const checks=Array.from(form.querySelectorAll('.pg-verified-check'));
    const count=document.getElementById('pgSelectedCount');
    const submit=document.getElementById('pgApproveSelected');
    function update(){const selected=checks.filter(c=>c.checked).length;count.textContent=selected+' selected';submit.disabled=selected===0;all.checked=checks.length>0&&selected===checks.length;all.indeterminate=selected>0&&selected<checks.length;}
    all.addEventListener('change',()=>{checks.forEach(c=>c.checked=all.checked);update();});
    checks.forEach(c=>c.addEventListener('change',update));
    update();
})();
</script>
@endif
