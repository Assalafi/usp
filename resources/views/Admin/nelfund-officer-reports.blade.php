@php
    $labels = ['waiting' => 'To verify'] + \App\Support\PaymentClaimProgress::LABELS;
    $labels['verified'] = 'Awaiting approval';
    $term = $filters['session'] ?: 'all';
    $indexUrl = route('nelfund-officer.reports.index');
    $pending = ($counts['submitted'] ?? 0) + ($counts['under_review'] ?? 0);
    $selected = $filters['status'];
@endphp
<div class="ps-work ps-stack nf-queue">
    @include('payment-support.ui')
    <header class="ps-top">
        <div>
            <span class="ps-eyebrow">NELFUND / Verification</span>
            <h1>Student payment reports</h1>
            <p>Check each report against your NELFUND records. The accounts team approves verified payments.</p>
        </div>
        <a class="ps-btn" href="{{ route('nelfund-officer.dashboard', ['session'=>$term]) }}">&larr; Funding overview</a>
    </header>
    @include('payment-support.messages')
    <nav class="ps-stats" aria-label="NELFUND reports for {{ $filters['session'] ?: 'all sessions' }}">
        @foreach ([''=>'All reports', 'waiting'=>'To verify', 'verified'=>'Awaiting approval', 'approved'=>'Approved', 'rejected'=>'Rejected'] as $key => $label)
            <a class="ps-stat" href="{{ route('nelfund-officer.reports.index', array_filter(['session'=>$filters['session'],'status'=>$key])) }}"
               @if ($selected === $key) aria-current="page" @endif>
                <span>{{ $label }}</span>
                <strong>{{ number_format($key === '' ? $counts->sum() : ($key === 'waiting' ? $pending : ($counts[$key] ?? 0))) }}</strong>
            </a>
        @endforeach
    </nav>
    <small>Totals for {{ $filters['session'] ?: 'all sessions' }}. Choose a total to see that group. “To verify” includes new reports and those under review.</small>
    <section class="ps-box ps-stack">
        <div class="ps-row">
            <div>
                <h2>{{ $labels[$selected] ?? 'All reports' }} ({{ number_format($reports->total()) }})</h2>
                <p>Reports that need checking appear first, oldest first.</p>
            </div>
            <div class="ps-actions">
                <a class="ps-btn" href="{{ $indexUrl }}">Clear filters</a>
                <a class="ps-btn" href="{{ request()->fullUrl() }}">Refresh</a>
            </div>
        </div>
        <form class="ps-filters" method="get" action="{{ $indexUrl }}" role="search">
            <label>Find a report
                <input type="search" class="ps-input" name="search" maxlength="120" value="{{ $filters['search'] }}" placeholder="Name, student ID, Tracking ID or Report #12">
            </label>
            <label>Academic session
                <select name="session" class="ps-input">
                    <option value="">All sessions</option>
                    @foreach ($sessions->push($filters['session'])->filter()->unique()->sortDesc() as $sessionName)
                        <option value="{{ $sessionName }}" {{ $filters['session'] === $sessionName ? 'selected' : '' }}>{{ $sessionName }}</option>
                    @endforeach
                </select>
            </label>
            <label>Status
                <select name="status" class="ps-input">
                    <option value="">All statuses</option>
                    @foreach ($labels as $key => $label)
                        <option value="{{ $key }}" {{ $selected === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="ps-btn ps-main">Apply filters</button>
        </form>
        @if ($reports->isEmpty())
            <div class="ps-banner" role="status">
                @if ($selected === 'waiting' && !$pending)
                    No reports are waiting for verification in {{ $filters['session'] ?: 'any session' }}.
                @else
                    No NELFUND reports match these details. Check the Tracking ID or clear the filters.
                @endif
            </div>
        @else
            <table class="ps-table" aria-label="NELFUND payment reports">
                <thead><tr><th>Student</th><th>Payment</th><th>Tracking ID</th><th>Amount</th><th>Status</th><th class="ps-reviewcol">Action</th></tr></thead>
                <tbody>
                @foreach ($reports as $item)
                    @php $needsCheck = in_array($item->status, ['submitted','under_review'], true); @endphp
                    <tr>
                        <td data-key="Student">
                            <strong>{{ $item->student_name ?: 'Name unavailable' }}</strong>
                            <small>{{ $item->student_number ?: $item->user_id }}</small>
                            <small>Report #{{ $item->id }} &middot; {{ \Carbon\Carbon::parse($item->created_at)->format('j M Y') }}</small>
                        </td>
                        <td data-key="Payment"><strong>{{ $item->service_label }}</strong><small>{{ $item->session }} &middot; {{ $item->level }} level</small></td>
                        <td data-key="Tracking ID"><span class="ps-ref">{{ $item->reference }}</span></td>
                        <td data-key="Amount">
                            <strong>{{ is_numeric($item->amount_claimed) ? '₦'.number_format((float) $item->amount_claimed, 2) : 'Not provided' }}</strong>
                            @if ($item->amount_claimed)<small>{{ $item->verified_at ? 'Checked' : 'Student reported' }}</small>@endif
                        </td>
                        <td data-key="Status"><span class="ps-pill ps-{{ $item->status }}">{{ $labels[$item->status] }}</span>
                            @if ($needsCheck)<small>Queue #{{ number_format($item->position) }}</small>@endif
                        </td>
                        <td class="ps-full">
                            <a class="ps-btn {{ $needsCheck ? 'ps-main' : '' }}" aria-label="Open report #{{ $item->id }}" href="{{ route('nelfund-officer.reports.show', $item->id) }}">
                                {{ $needsCheck ? 'Review' : 'View' }} &rarr;
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="ps-row">
                <small>Showing {{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ number_format($reports->total()) }}</small>
                @if ($reports->hasPages())
                    <nav class="ps-actions" aria-label="Report pages">
                        @if ($reports->previousPageUrl())<a class="ps-btn" href="{{ $reports->previousPageUrl() }}">&larr; Previous</a>@endif
                        <span>Page {{ $reports->currentPage() }} of {{ $reports->lastPage() }}</span>
                        @if ($reports->nextPageUrl())<a class="ps-btn" href="{{ $reports->nextPageUrl() }}">Next &rarr;</a>@endif
                    </nav>
                @endif
            </div>
        @endif
    </section>
</div>
<style>
.nf-queue .ps-stat[aria-current="page"]{background:#ecf6ff;border-color:#1267b0;box-shadow:inset 0 -3px #1267b0}
.nf-queue .ps-ref{overflow-wrap:anywhere}
@media(min-width:1080px){.nf-queue .ps-filters{grid-template-columns:2fr 1fr 1fr auto}}
@media(max-width:1150px){.nf-queue .ps-table tr{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:559px){.nf-queue .ps-table tr{grid-template-columns:minmax(0,1fr)}}
</style>
