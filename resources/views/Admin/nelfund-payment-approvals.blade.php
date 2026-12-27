@php
    $counts = $nelfundApprovalCounts ?? ['pending'=>0,'approved'=>0,'rejected'=>0,'all'=>0];
@endphp
<div class="nf-approval-page">
    <style>
        .nf-approval-page{max-width:1500px;margin:0 auto;padding:24px 18px 60px;color:#13345b}
        .nf-approval-hero{display:flex;justify-content:space-between;gap:24px;align-items:center;padding:30px;border-radius:22px;background:linear-gradient(120deg,#12396c,#168fbd);color:#fff;box-shadow:0 18px 40px rgba(11,53,99,.16)}
        .nf-approval-hero h1{margin:6px 0 8px;font-size:clamp(1.6rem,3vw,2.35rem);color:#fff}
        .nf-approval-hero p{margin:0;color:rgba(255,255,255,.85)}
        .nf-approval-kicker{font-size:.75rem;letter-spacing:.14em;text-transform:uppercase;font-weight:700;color:rgba(255,255,255,.72)}
        .nf-approval-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}
        .nf-approval-stat{background:#fff;border:1px solid #dce8f3;border-radius:16px;padding:18px;box-shadow:0 8px 22px rgba(17,52,91,.06)}
        .nf-approval-stat strong{display:block;font-size:1.7rem;color:#0b5d99}.nf-approval-stat span{font-size:.82rem;color:#6a829e}
        .nf-approval-stat.active{border-color:#f1bb4c;box-shadow:0 0 0 2px rgba(241,187,76,.16)}
        .nf-approval-toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:end;background:#fff;border:1px solid #dce8f3;border-radius:16px;padding:16px;margin-bottom:16px}
        .nf-approval-toolbar label{font-size:.75rem;font-weight:700;color:#59718d;display:block;margin-bottom:5px}
        .nf-approval-toolbar input,.nf-approval-toolbar select{height:42px;border:1px solid #cdddea;border-radius:10px;padding:0 12px;color:#173d65;background:#fff;min-width:180px}
        .nf-approval-toolbar button{height:42px;border:0;border-radius:10px;padding:0 16px;background:#0b82bc;color:#fff;font-weight:700;cursor:pointer}
        .nf-approval-table{background:#fff;border:1px solid #dce8f3;border-radius:16px;overflow:auto;box-shadow:0 8px 22px rgba(17,52,91,.06)}
        .nf-approval-table table{width:100%;border-collapse:collapse;min-width:850px}.nf-approval-table th{background:#f3f8fc;text-align:left;color:#55718e;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em}
        .nf-approval-table th,.nf-approval-table td{padding:15px 16px;border-bottom:1px solid #e7eff5;vertical-align:top}.nf-approval-table tr:last-child td{border-bottom:0}
        .nf-approval-badge{display:inline-flex;align-items:center;border-radius:99px;padding:5px 10px;font-size:.74rem;font-weight:700;background:#fff2d5;color:#9a6200}.nf-approval-badge.approved{background:#dcf7e8;color:#167442}.nf-approval-badge.rejected{background:#ffe2e3;color:#a72e38}
        .nf-approval-action{display:flex;gap:8px;flex-wrap:wrap}.nf-approval-action button{border:0;border-radius:8px;padding:8px 11px;font-weight:700;cursor:pointer}.nf-approve{background:#087f5b;color:#fff}.nf-reject{background:#fff0f0;color:#ba313d;border:1px solid #f1c4c7!important}
        .nf-approval-muted{color:#6a829e;font-size:.83rem}.nf-approval-empty{text-align:center;padding:45px;color:#6a829e}
        @media(max-width:760px){.nf-approval-page{padding:14px 10px 40px}.nf-approval-hero{padding:22px;display:block}.nf-approval-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.nf-approval-stat{padding:14px}.nf-approval-toolbar input,.nf-approval-toolbar select{width:100%;min-width:0}.nf-approval-toolbar>div{width:100%}}
    </style>
    <section class="nf-approval-hero">
        <div>
            <div class="nf-approval-kicker">Finance controls · NELFUND</div>
            <h1>Payment action approvals</h1>
            <p>Review every NELFUND Officer change before it reaches the payment ledger.</p>
        </div>
        <div style="font-size:2rem;opacity:.9" aria-hidden="true">✓</div>
    </section>

    <div class="nf-approval-stats">
        @foreach ([['pending','Awaiting review'],['approved','Applied'],['rejected','Rejected'],['all','All requests']] as $stat)
            <a class="nf-approval-stat {{ $nelfundApprovalStatus === $stat[0] ? 'active' : '' }}" href="{{ route('nelfund-approvals.index',['status'=>$stat[0]]) }}" style="text-decoration:none">
                <strong>{{ number_format($counts[$stat[0]] ?? 0) }}</strong><span>{{ $stat[1] }}</span>
            </a>
        @endforeach
    </div>

    <form class="nf-approval-toolbar" method="get" action="{{ route('nelfund-approvals.index') }}">
        <div><label for="nf-approval-status">View</label><select id="nf-approval-status" name="status">
            @foreach (['pending'=>'Awaiting review','approved'=>'Applied','rejected'=>'Rejected','all'=>'All requests'] as $key=>$label)<option value="{{ $key }}" @selected($nelfundApprovalStatus === $key)>{{ $label }}</option>@endforeach
        </select></div>
        <div style="flex:1"><label for="nf-approval-search">Search officer or action</label><input id="nf-approval-search" name="search" value="{{ $nelfundApprovalSearch }}" placeholder="e.g. SP12345, upload, delete"></div>
        <button type="submit">Apply filters</button>
    </form>

    <section class="nf-approval-table">
        @if (($nelfundApprovalRows ?? collect())->count())
            <table>
                <thead><tr><th>Submitted</th><th>Action</th><th>Officer</th><th>What will change</th><th>Status</th><th>Decision</th></tr></thead>
                <tbody>
                @foreach ($nelfundApprovalRows as $row)
                    <tr>
                        <td><strong>{{ IlluminateSupportCarbon::parse($row->created_at)->format('d M Y') }}</strong><br><span class="nf-approval-muted">{{ IlluminateSupportCarbon::parse($row->created_at)->format('H:i') }}</span></td>
                        <td><strong>{{ ucfirst($row->action) }}</strong><br><span class="nf-approval-muted">{{ str_replace('_',' ',ucfirst((string)$row->source)) }}</span></td>
                        <td><strong>{{ $row->actor_username ?: 'NELFUND Officer' }}</strong><br><span class="nf-approval-muted">{{ $row->item_count }} item{{ $row->item_count === 1 ? '' : 's' }}</span></td>
                        <td>{{ $row->preview }} @if($row->reason)<br><span class="nf-approval-muted">{{ $row->reason }}</span>@endif</td>
                        <td><span class="nf-approval-badge {{ $row->status }}">{{ ucfirst($row->status) }}</span></td>
                        <td>
                            @if($row->status === 'pending')
                                <div class="nf-approval-action">
                                    <form method="post" action="{{ route('nelfund-approvals.approve',$row->id) }}" data-approval-form data-kind="approve">@csrf<button class="nf-approve" type="submit">Approve & apply</button></form>
                                    <form method="post" action="{{ route('nelfund-approvals.reject',$row->id) }}" data-approval-form data-kind="reject">@csrf<button class="nf-reject" type="submit">Reject</button></form>
                                </div>
                            @else
                                <span class="nf-approval-muted">{{ $row->reviewed_username ?: 'Administrator' }}<br>{{ $row->reviewed_at ? IlluminateSupportCarbon::parse($row->reviewed_at)->format('d M Y H:i') : '' }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div style="padding:16px">{{ $nelfundApprovalRows->links() }}</div>
        @else
            <div class="nf-approval-empty">No NELFUND action requests match this view.</div>
        @endif
    </section>
</div>
<script>
document.querySelectorAll('[data-approval-form]').forEach(function(form){
  form.addEventListener('submit', function(event){
    var kind=form.dataset.kind;
    var message=kind==='approve'
      ? 'Apply this NELFUND change to the payment ledger?'
      : 'Reject this request? The payment ledger will remain unchanged.';
    if (window.Swal) {
      event.preventDefault();
      Swal.fire({title:kind==='approve'?'Approve request':'Reject request',text:message,icon:kind==='approve'?'question':'warning',showCancelButton:true,confirmButtonText:kind==='approve'?'Approve & apply':'Reject request'}).then(function(result){
        if(result.isConfirmed) form.submit();
      });
    } else if(!window.confirm(message)){ event.preventDefault(); }
  });
});
</script>
