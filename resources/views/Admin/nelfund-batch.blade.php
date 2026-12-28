@include('Admin.nelfund-workspace-style')
<link rel="stylesheet" href="{{ asset('css/nelfund-batch.css') }}?v={{ filemtime(public_path('css/nelfund-batch.css')) }}">
<main class="nf-workspace nb" id="nfBatch" data-url="{{ route('nelfund-batches.show',$review->id) }}"
    data-index="{{ route('nelfund-approvals.index') }}" data-token="{{ csrf_token() }}">
    <header class="nf-top">
        <div><span class="nf-kicker">NELFUND / Approvals · {{ strtoupper(substr($review->id,0,6)) }}</span>
            <h1>Batch review</h1>
            <p>{{ ['selected'=>'Selected requests','all'=>'All matching pending requests','clean'=>'New entries without upload warnings or existing invoices'][$review->scope] }} · {{ $review->created_at }}</p>
            @if($filters['source'] || $filters['search'])<p>Type: {{ $filters['source'] ?: 'All' }} · Search: {{ $filters['search'] ?: 'Any' }}</p>@endif
            @if($filters['excluded'])<p>{{ number_format($filters['excluded']) }} excluded by eligibility checks, including any of your own requests.</p>@endif
        </div>
        <a href="{{ route('nelfund-approvals.index') }}" class="nf-btn">← Back to approvals</a>
    </header>
    <noscript>Enable JavaScript to review and process this selection.</noscript>
    <div id="nbError" role="alert" class="alert alert-danger" hidden></div>
    <section class="nf-panel nb-progress">
        <div class="nf-top">
            <div><h2 id="nbTitle" role="status">Loading requests…</h2><p id="nbDetail"></p></div>
            <div class="nf-toolbar">
                <button class="nf-btn" id="nbRefresh">Refresh</button>
                <button class="nf-btn nf-primary" id="nbAction" hidden>Review and approve</button>
            </div>
        </div>
        <progress id="nbBar" max="100" aria-label="Requests processed"></progress>
        <div class="nb-totals">
            <div>Payment records<strong id="nbPayments">—</strong></div>
            <div>Changes applied<strong id="nbApplied">—</strong></div>
            <div>Approved requests<strong id="nbApproved">—</strong></div>
            <div>Needs attention<strong id="nbFailed">—</strong></div>
        </div>
        <div id="nbAmounts"></div>
        <p id="nbRisk"></p>
        @if(!$review->started_at)
            <p>Check the request details below. The list is fixed and the preview expires in 24 hours. Each request is checked again before posting.</p>
        @endif
        <p>Each request is saved separately. Keep this page open while processing. You can pause after the current request and resume from Recent approval batches.</p>
    </section>
    <section class="nf-panel">
        <div class="nf-panel-head">
            <h2>Request details</h2>
            <select class="nf-select" id="nbFilter" aria-label="Filter requests">
                <option value="">All requests</option><option value="waiting">Waiting</option>
                <option value="approved">Approved</option><option value="failed">Needs attention</option>
            </select>
        </div>
        <div id="nbRows"></div>
        <footer class="nf-pagination"><button class="nf-btn" id="nbPrev">Previous</button>
            <span id="nbPage"></span><button class="nf-btn" id="nbNext">Next</button>
        </footer>
    </section>
    <dialog aria-labelledby="nbConfirm">
        <form id="nbForm">
            <h2 id="nbConfirm">Approve this batch?</h2>
            <p id="nbImpact"></p>
            <p>Successful requests change student balances immediately. A failed request stays unapproved by this batch. Earlier approvals will not be reversed.</p>
            <label>Note to officer (optional)<textarea class="nf-input" maxlength="500" rows="2"></textarea></label>
            <label><input type="checkbox" required> I reviewed the requests, including any corrections and removals.</label>
            <div class="nf-toolbar"><button type="button" class="nf-btn" autofocus>Cancel</button>
                <button type="submit" class="nf-btn nf-primary">Approve and start</button></div>
        </form>
    </dialog>
</main>
<script src="{{ asset('js/nelfund-batch.js') }}?v={{ filemtime(public_path('js/nelfund-batch.js')) }}" defer></script>
