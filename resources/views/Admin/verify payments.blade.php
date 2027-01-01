@php
    $rows = $paymentComplaintRows;
    $filters = $paymentComplaintFilters;
    $counts = $paymentComplaintCounts;
    $stages = \App\Support\PaymentClaimProgress::LABELS;
    unset($stages['submitted']);
    $stages['verified'] = 'Ready to approve';
    $funding = ['Self Sponsor'=>'Remita','NELFUND'=>'NELFUND'];
    $bulk = \App\Support\PortalPermission::allows('/verify payments', 'bulk_approve');
    $selectable = $bulk && $rows->contains('status','verified');
    $index = route('verify-payments.index');
    $returnFilters = array_filter($filters, fn ($value) => $value !== '');
    if ($rows->currentPage() > 1) $returnFilters['page'] = $rows->currentPage();
    $scope = array_filter($filters, fn ($v,$key) => $key !== 'status' && $v !== '', ARRAY_FILTER_USE_BOTH);
    $icons = ['submitted'=>'inbox','under_review'=>'search','verified'=>'check-double','approved'=>'check-circle','rejected'=>'times-circle'];
@endphp
@include('payment-support.ui')
@include('payment-support.finance')
<div class="fr-app ps-work vp-admin vp-index">
    <style>
        .vp-source-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:-4px 0 18px;padding:5px;border:1px solid #dce6ef;border-radius:12px;background:#f6f9fc;width:max-content;max-width:100%}
        .vp-source-tabs a{display:inline-flex;align-items:center;gap:9px;padding:10px 15px;border-radius:9px;color:#37536e;text-decoration:none;font-weight:700}
        .vp-source-tabs a[aria-current=page]{background:#fff;color:#075ca6;box-shadow:0 2px 8px #183d630d}
        .vp-source-tabs a:hover{background:#eaf3fb;color:#075ca6}
        .vp-admin a[href^="https://pg.umstad.online/admin/payment-issues"]{display:none}
        @media(max-width:560px){.vp-source-tabs{width:100%;display:grid;grid-template-columns:1fr 1fr}.vp-source-tabs a{justify-content:center;padding:9px 6px}}
    </style>
    <header class="fr-header">
        <div>
            <span class="fr-eyebrow">Bursary <span>/</span> Fees collection</span>
            <h1>Verify Payments</h1>
        </div>
        <div class="fr-header-actions">
            <a class="fr-btn" href="https://pg.umstad.online/admin/payment-issues" title="Review postgraduate students’ former-fee reports in the PG payment ledger">
                <i class="fas fa-graduation-cap" aria-hidden="true"></i> PG outstanding reports
            </a>
            <label class="fr-session">
                <span>Academic session</span>
                <select name="session" form="vpSearch" aria-label="Academic session" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                    <option value="">All sessions</option>
                    @foreach ($paymentComplaintSessions as $term)
                        <option value="{{ $term }}" {{ $filters['session'] === $term ? 'selected' : '' }}>{{ $term }}</option>
                    @endforeach
                </select>
                <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </label>
            <a class="fr-btn" href="{{ request()->fullUrl() }}"><i class="fas fa-sync-alt" aria-hidden="true"></i> Refresh</a>
        </div>
    </header>
    <nav class="vp-source-tabs" aria-label="Payment report school">
        <a href="{{ route('verify-payments.index') }}" aria-current="page"><i class="fas fa-university" aria-hidden="true"></i> Undergraduate</a>
        <a href="{{ route('verify-payments.pg') }}"><i class="fas fa-graduation-cap" aria-hidden="true"></i> Postgraduate</a>
    </nav>
    @include('payment-support.messages')
    <nav class="vp-stages" aria-label="Filter payment reports by status">
        @foreach ($stages as $key => $label)
            <a class="fr-metric vp-{{ $key }}" href="{{ route('verify-payments.index', $scope + ['status'=>$key]) }}"
                @if ($filters['status'] === $key) aria-current="page" @endif>
                <span class="fr-metric-label"><i class="fas fa-{{ $icons[$key] }}" aria-hidden="true"></i>{{ $label }}</span>
                <strong>{{ number_format($counts[$key] ?? 0) }}</strong>
            </a>
        @endforeach
    </nav>
    <section class="fr-card fr-ledger">
        <div class="fr-ledger-head">
            <div>
                <h2>Payment reports <span class="vp-count">{{ number_format($rows->total()) }}</span></h2>
                <p>Open reports come first, starting with the oldest.</p>
            </div>
            <a class="fr-btn" href="{{ $index }}"><i class="fas fa-undo" aria-hidden="true"></i> Reset</a>
        </div>
        <form class="vp-filters" method="get" action="{{ $index }}" role="search" id="vpSearch">
            <label>Find a report
                <input type="search" name="search" value="{{ $filters['search'] }}" maxlength="120" placeholder="Name, student ID, RRR or Tracking ID" aria-label="Search by name, student ID, RRR, Tracking ID or Report #12">
            </label>
            <button type="button" class="fr-btn vp-more" aria-expanded="false" aria-controls="vpSponsor vpService vpStatus" id="vpToggle" hidden>
                <i class="fas fa-filter" aria-hidden="true"></i> <span>Filters</span>
            </button>
            <label class="vp-option" id="vpSponsor">Sponsor
                <select name="sponsor">
                    <option value="">All sponsors</option>
                    @foreach ($funding as $value => $label)
                        <option value="{{ $value }}" {{ $filters['sponsor'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="vp-option" id="vpService">Payment service
                <select name="service">
                    <option value="">All services</option>
                    @foreach ($paymentComplaintServices as $item)
                        <option value="{{ $item['key'] }}" {{ $filters['service'] === $item['key'] ? 'selected' : '' }}>{{ $item['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="vp-option" id="vpStatus">Status
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach ($stages as $key => $label)
                        <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="fr-btn fr-primary" type="submit"><i class="fas fa-search" aria-hidden="true"></i> Search</button>
        </form>
        <div class="vp-scope">
            <span><strong>{{ number_format($counts->sum()) }}</strong> {{ Str::plural('report', $counts->sum()) }} &middot; {{ $filters['session'] ?: 'All sessions' }} &middot; {{ $funding[$filters['sponsor']] ?? 'All sponsors' }}</span>
            @if ($filters['status'] !== '')
                <a href="{{ route('verify-payments.index', $scope) }}">Show all statuses &times;</a>
            @else
                <span>Choose a status above to filter the list.</span>
            @endif
        </div>
        @if ($rows->isEmpty())
            <div class="vp-empty">
                <i class="fas fa-inbox" aria-hidden="true"></i>
                <h2>{{ $scope || $filters['status'] ? 'No matching reports' : 'No payment reports yet' }}</h2>
                <p>{{ $scope || $filters['status'] ? 'Try another student ID or reference, or clear the filters.' : 'New reports from students will appear here.' }}</p>
                @if ($scope || $filters['status'])<a class="fr-btn" href="{{ $index }}">Clear filters</a>@endif
            </div>
        @else
            <form method="post" action="{{ route('verify-payments.bulk-approve') }}" id="reportBatch"
                  data-title="Approve these payments?" data-confirm="Check the names and amounts first.">
                @csrf
                @if ($selectable)
                    <div class="vp-batch">
                        <label><input type="checkbox" id="allReady"> Select all verified on this page</label>
                        <span id="picked" aria-live="polite">0 selected</span>
                        <button class="fr-btn fr-primary" type="submit" id="approveSelected" disabled>Approve selected</button>
                    </div>
                @endif
                <table class="vp-records" aria-label="Payment reports">
                    <thead><tr>
                        <th>Student</th><th>Payment</th><th>Reference</th><th>Amount</th><th>Status</th><th>Action</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        @php
                            $fund = $row->sponsor === 'NELFUND';
                            $stage = \App\Support\PaymentClaimProgress::stage($row->status);
                            $verified = $row->status === 'verified';
                            $confirmed = $verified || $row->status === 'approved';
                            $amount = $fund ? $row->amount_claimed : (json_decode((string) $row->gateway_response, true)['amount'] ?? null);
                            $displayAmount = $confirmed ? $amount : $row->amount_claimed;
                            $name = trim((string) $row->student_name) ?: 'Name unavailable';
                            $initials = collect(preg_split('/\s+/u', $name))->take(2)->map(fn ($part) => mb_substr($part,0,1))->implode('');
                        @endphp
                        <tr>
                            <td class="vp-person">
                                <div class="vp-identity">
                                    @if ($selectable && $verified)
                                        <label class="vp-select"><input type="checkbox" name="ids[]" value="{{ $row->id }}" data-amount="{{ $amount }}" aria-label="Select report #{{ $row->id }} for {{ $name }}"></label>
                                    @else
                                        <span class="vp-avatar" aria-hidden="true">{{ $initials }}</span>
                                    @endif
                                    <div>
                                        <strong>{{ $name }}</strong>
                                        <small>{{ $row->student_number ?: $row->user_id }}</small>
                                        <small>Report #{{ $row->id }} &middot; {{ \Carbon\Carbon::parse($row->created_at)->format('j M Y') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Payment"><strong>{{ $row->service_label }}</strong><small>{{ $row->session }} &middot; {{ $row->level }} level</small></td>
                            <td data-label="Reference">
                                <span class="vp-source {{ $fund ? 'vp-fund' : '' }}">{{ $fund ? 'NELFUND' : 'Remita RRR' }}</span>
                                <span class="vp-ref" id="ref-{{ $row->id }}" title="{{ $row->reference }}">{{ $row->reference }}</span>
                                <button type="button" class="vp-copy" data-copy="ref-{{ $row->id }}" aria-label="Copy reference for report #{{ $row->id }}">
                                    <i class="far fa-copy" aria-hidden="true"></i> <span aria-live="polite">Copy</span>
                                </button>
                            </td>
                            <td data-label="Amount" class="vp-money">
                                <strong>{{ is_numeric($displayAmount) ? '₦'.number_format((float) $displayAmount, 2) : '—' }}</strong>
                                <small>{{ !is_numeric($displayAmount) ? 'Not provided' : ($confirmed ? 'Verified' : 'Reported') }}</small>
                            </td>
                            <td data-label="Status">
                                <span class="ps-pill ps-{{ $stage }}">{{ $stages[$stage] }}</span>
                                @if (in_array($row->status, \App\Support\PaymentClaimProgress::OPEN, true))
                                    <small>Queue #{{ number_format($row->position) }}</small>
                                @endif
                            </td>
                            <td class="vp-review">
                                <a class="fr-btn" aria-label="Review report #{{ $row->id }}" href="{{ route('verify-payments.show', ['id'=>$row->id] + $returnFilters) }}">
                                    {{ in_array($row->status, ['approved','rejected'], true) ? 'View' : 'Review' }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </form>
            <footer class="vp-pages">
                <span>Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ number_format($rows->total()) }}</span>
                @if ($rows->hasPages())
                    <nav aria-label="Report pages">
                        @if ($rows->previousPageUrl())<a class="fr-btn" href="{{ $rows->previousPageUrl() }}">&larr; Previous</a>@endif
                        <span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
                        @if ($rows->nextPageUrl())<a class="fr-btn" href="{{ $rows->nextPageUrl() }}">Next &rarr;</a>@endif
                    </nav>
                @endif
            </footer>
        @endif
    </section>
</div>
<script>
(function(){
    const panel = document.getElementById('vpSearch');
    document.querySelectorAll('.vp-copy').forEach(button => {
        button.addEventListener('click', async () => {
            const ref = document.getElementById(button.dataset.copy);
            const feedback = button.querySelector('span');
            try {
                await navigator.clipboard.writeText(ref.textContent);
                feedback.textContent = 'Copied';
            } catch (error) {
                ref.classList.add('vp-show-ref');
                const range = document.createRange();
                range.selectNodeContents(ref);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                feedback.textContent = 'Select Copy';
            }
            setTimeout(() => feedback.textContent = 'Copy', 2200);
        });
    });
    const toggle = document.getElementById('vpToggle');
    const active = Array.from(panel.querySelectorAll('.vp-option select')).filter(el => el.value).length;
    function showFilters(open) {
        panel.classList.toggle('vp-folded', !open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.querySelector('span').textContent = open ? 'Hide filters' : (active ? 'Filters (' + active + ')' : 'Filters');
    }
    toggle.hidden = false;
    showFilters(false);
    toggle.addEventListener('click', () => showFilters(panel.classList.contains('vp-folded')));
    document.querySelectorAll('.vp-index a.fr-btn, .vp-index a.fr-metric, .vp-scope a').forEach(link => {
        link.addEventListener('click', e => {
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            if (link.hasAttribute('aria-busy')) { e.preventDefault(); return; }
            link.setAttribute('aria-busy','true');
            const loading = document.createElement('span');
            loading.className = 'vp-loader';
            loading.setAttribute('aria-label','Loading');
            loading.setAttribute('role','status');
            link.prepend(loading);
        });
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('.vp-index .vp-loader').forEach(node => {
            node.parentElement.removeAttribute('aria-busy');
            node.remove();
        });
    });
    const form = document.getElementById('reportBatch');
    if (!form || !document.getElementById('allReady')) return;
    const all = document.getElementById('allReady');
    const boxes = Array.from(form.querySelectorAll('[name="ids[]"]'));
    function sync(){
        const checked = boxes.filter(function (box) { return box.checked; });
        const total = checked.reduce(function (sum, box) { return sum + Math.round(Number(box.dataset.amount) * 100); }, 0);
        const amount = (total / 100).toLocaleString('en-NG',{style:'currency',currency:'NGN'});
        all.checked = checked.length === boxes.length;
        all.indeterminate = checked.length > 0 && !all.checked;
        document.getElementById('approveSelected').disabled = !checked.length;
        document.getElementById('picked').textContent = checked.length + ' selected · ' + amount;
        form.dataset.confirm = 'Add ' + checked.length + ' payment(s) totalling ' + amount + ' to the selected students’ payment histories?';
    }
    all.addEventListener('change',function(){ boxes.forEach(function(box){ box.checked = all.checked; }); sync(); });
    boxes.forEach(function(box){ box.addEventListener('change',sync); });
    window.addEventListener('pageshow',sync);
    sync();
})();
</script>
