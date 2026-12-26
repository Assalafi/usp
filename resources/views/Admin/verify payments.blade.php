@php
    $rows = $paymentComplaintRows;
    $filters = $paymentComplaintFilters;
    $stages = \App\Support\PaymentClaimProgress::LABELS;
    $counts = $paymentComplaintCounts;
    $bulk = \App\Support\PortalPermission::allows('/verify payments', 'bulk_approve');
    $selectable = $bulk && $rows->contains('status','verified');
    $index = route('verify-payments.index');
@endphp
<div class="ps-work ps-stack">
    @include('payment-support.ui')
    <header class="ps-top">
        <div><span class="ps-eyebrow">Fees / Payment reports</span><h1>Verify Payments</h1>
            <p>Check each payment separately. You can approve several verified reports together.</p>
        </div>
        <a class="ps-btn" href="{{ request()->fullUrl() }}">Refresh list</a>
    </header>
    @include('payment-support.messages')
    <nav class="ps-stats" aria-label="Reports across all sessions">
        @foreach ($stages as $key => $label)
            <a class="ps-stat" href="{{ route('verify-payments.index', ['status' => $key]) }}" @if($filters['status'] === $key) aria-current="page" @endif>
                <span>{{ $key === 'submitted' ? 'New reports' : ($key === 'verified' ? 'Ready to approve' : $label) }}</span>
                <strong>{{ number_format($counts[$key] ?? 0) }}</strong>
            </a>
        @endforeach
    </nav>
    <small>Totals include all sessions. Choose a total to see those reports.</small>
    <section class="ps-box ps-stack">
        <div class="ps-row">
            <div><h2>Payment reports ({{ number_format($rows->total()) }})</h2><p>Open reports appear first, oldest first. You can review any report.</p></div>
            <a class="ps-btn" href="{{ $index }}">Clear filters</a>
        </div>
        <form class="ps-filters" method="get" action="{{ $index }}" role="search">
            <label>Find a report<input class="ps-input" type="search" name="search" maxlength="120" value="{{ $filters['search'] }}" placeholder="Name, student ID, reference or Report #12" aria-label="Search by name, student ID, report number, RRR or Tracking ID"></label>
            <label>Status<select class="ps-input" name="status"><option value="">All statuses</option>
                @foreach ($stages as $key => $label)
                    <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Sponsor<select class="ps-input" name="sponsor"><option value="">All sponsors</option>
                @foreach (['Self Sponsor'=>'Remita','NELFUND'=>'NELFUND'] as $value => $label)
                    <option value="{{ $value }}" {{ $filters['sponsor'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Session<select class="ps-input" name="session"><option value="">All sessions</option>
                @foreach ($paymentComplaintSessions as $term)
                    <option value="{{ $term }}" {{ $filters['session'] === $term ? 'selected' : '' }}>{{ $term }}</option>
                @endforeach
            </select></label>
            <button class="ps-btn ps-main" type="submit">Apply filters</button>
        </form>
        @if ($rows->isEmpty())
            <div class="ps-banner">No reports found. Try a different reference or clear the filters.</div>
        @else
            <form class="ps-stack" method="post" action="{{ route('verify-payments.bulk-approve') }}" id="reportBatch"
                  data-title="Approve these payments?" data-confirm="This adds each selected payment to the student’s history. Check the names and amounts first.">
                @csrf
                @if ($selectable)
                    <div class="ps-row ps-banner">
                        <label class="ps-check"><input type="checkbox" id="allReady"> Select verified reports on this page</label>
                        <span id="picked" aria-live="polite">0 selected</span>
                        <button class="ps-btn ps-good" id="approveSelected" type="submit" disabled>Approve selected</button>
                    </div>
                @endif
                <table class="ps-table" aria-label="Student payment reports">
                    <thead><tr>
                        @if ($selectable)<th class="ps-checkcol"><span class="sr-only">Select</span></th>@endif
                        <th>Student</th><th>Payment</th><th>Reference</th><th class="ps-stagecol">Status</th><th class="ps-reviewcol">Action</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        @php
                            $fund = $row->sponsor === 'NELFUND';
                            $verified = $row->status === 'verified';
                            $amount = $fund ? $row->amount_claimed : (json_decode((string) $row->gateway_response, true)['amount'] ?? null);
                        @endphp
                        <tr>
                            @if ($selectable)
                                <td class="ps-full">@if ($verified)
                                    <label class="ps-check"><input type="checkbox" name="ids[]" value="{{ $row->id }}" data-amount="{{ $amount }}" aria-label="Approve report #{{ $row->id }} for {{ $row->student_name }}"><span class="ps-select-text">Select report #{{ $row->id }}</span></label>
                                @endif</td>
                            @endif
                            <td data-key="Student">
                                <small>Report #{{ $row->id }}</small>
                                <strong>{{ $row->student_name ?: 'Name unavailable' }}</strong><small>{{ $row->student_number ?: $row->user_id }}</small>
                                <small>{{ \Carbon\Carbon::parse($row->created_at)->format('j M Y, g:i a') }}</small>
                            </td>
                            <td data-key="Payment">
                                <strong>{{ $row->service_label }}</strong><small>{{ $row->session }} &middot; {{ $row->level }} level</small>
                                @if ($verified || $row->status === 'approved')<strong>₦{{ number_format((float) $amount, 2) }}</strong>@endif
                            </td>
                            <td data-key="{{ $fund ? 'Tracking ID' : 'Remita reference' }}"><small>{{ $fund ? 'NELFUND' : 'Remita RRR' }}</small><span class="ps-ref">{{ $row->reference }}</span></td>
                            <td><span class="ps-pill ps-{{ $row->status }}">{{ $stages[$row->status] }}</span>
                                @if (in_array($row->status, \App\Support\PaymentClaimProgress::OPEN, true))<small>Queue #{{ number_format($row->position) }}</small>@endif
                            </td>
                            <td class="ps-full"><a class="ps-btn" aria-label="Review report #{{ $row->id }}" href="{{ route('verify-payments.show', $row->id) }}">Review &rarr;</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </form>
            <div class="ps-row">
                <small>Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ number_format($rows->total()) }}</small>
                @if ($rows->hasPages())
                    <nav class="ps-actions" aria-label="Report pages">
                        @if ($rows->previousPageUrl())<a class="ps-btn" href="{{ $rows->previousPageUrl() }}">&larr; Previous</a>@endif
                        <span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                        @if ($rows->nextPageUrl())<a class="ps-btn" href="{{ $rows->nextPageUrl() }}">Next &rarr;</a>@endif
                    </nav>
                @endif
            </div>
        @endif
    </section>
</div>
<style>
@media(min-width:1151px){.ps-work .ps-select-text{display:none}}
</style>
@if ($selectable)
<script>
(function(){
    const form = document.getElementById('reportBatch');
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
@endif
