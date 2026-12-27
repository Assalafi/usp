@php
    $labels = \App\Support\PaymentClaimProgress::LABELS;
    unset($labels['submitted']);
    $labels['verified'] = 'Awaiting approval';
    $term = $filters['session'] ?: 'all';
    $indexUrl = route('nelfund-officer.reports.index');
    $selected = $filters['status'];
    $scope = array_filter(['search'=>$filters['search'],'session'=>$filters['session']], fn ($v) => filled($v));
    $returnTo = $scope + ['status'=>$selected, 'page'=>$reports->currentPage()];
@endphp
<div class="ps-work fr-app vp-admin nf-queue">
    @include('payment-support.ui')
    @include('payment-support.finance')
    @include('Admin.nelfund-reports-style')
    <header class="fr-header">
        <div>
            <div class="fr-eyebrow"><i class="fas fa-university" aria-hidden="true"></i> NELFUND / Verification</div>
            <h1>Student payment reports</h1>
            <p>Check each report against NELFUND records before sending it to Accounts for approval.</p>
        </div>
        <a class="fr-btn ps-btn" href="{{ route('nelfund-officer.dashboard', ['session'=>$term]) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Funding overview</a>
    </header>
    @include('payment-support.messages')
    <div class="nf-caption">
        <span><i class="fas fa-calendar-alt" aria-hidden="true"></i> {{ $filters['session'] ?: 'All sessions' }}</span>
        <a href="{{ route('nelfund-officer.reports.index', $scope) }}" @if ($selected === '') aria-current="page" @endif>All reports <strong>{{ number_format($counts->sum()) }}</strong></a>
    </div>
    @include('Admin.nelfund-report-stages', ['activeStage'=>$selected])
    <section class="fr-card fr-ledger">
        <div class="fr-ledger-head">
            <div>
                <h2>{{ $labels[$selected] ?? 'All reports' }} <span class="vp-count">{{ number_format($reports->total()) }}</span></h2>
                <p>{{ !$selected || $selected === 'under_review' ? 'Reports needing verification appear first, starting with the oldest.' : 'Open a report to see the payment details and review history.' }}</p>
            </div>
            <div class="ps-actions">
                <a class="ps-btn fr-btn" href="{{ $indexUrl }}"><i class="fas fa-undo" aria-hidden="true"></i> Reset</a>
                <a class="ps-btn fr-btn" href="{{ request()->fullUrl() }}"><i class="fas fa-sync-alt" aria-hidden="true"></i> Refresh</a>
            </div>
        </div>
        <form class="vp-filters" method="get" action="{{ $indexUrl }}" role="search">
            <label>Find a report
                <input type="search" name="search" maxlength="120" value="{{ $filters['search'] }}" placeholder="Name, student ID, Tracking ID or Report #12">
            </label>
            <label>Academic session
                <select name="session">
                    <option value="">All sessions</option>
                    @foreach ($sessions->concat([$filters['session']])->filter()->unique()->sortDesc() as $sessionName)
                        <option value="{{ $sessionName }}" {{ $filters['session'] === $sessionName ? 'selected' : '' }}>{{ $sessionName }}</option>
                    @endforeach
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach ($labels as $key => $label)
                        <option value="{{ $key }}" {{ $selected === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="fr-btn fr-primary"><i class="fas fa-search" aria-hidden="true"></i> Search</button>
        </form>
        @if ($reports->isEmpty())
            <div class="vp-empty" role="status">
                <i class="fas fa-inbox" aria-hidden="true"></i>
                @if ($selected === 'under_review' && blank($filters['search']))
                    <h2>Nothing waiting for verification</h2>
                    <p>There are no reports to check for {{ $filters['session'] ?: 'any session' }}.</p>
                @else
                    <h2>No matching reports</h2>
                    <p>Try another student number or Tracking ID.</p>
                @endif
                <a class="fr-btn ps-btn" href="{{ $indexUrl }}">Show all reports</a>
            </div>
        @else
            <table class="vp-records" aria-label="NELFUND payment reports">
                <thead><tr>
                    <th scope="col">Student</th><th scope="col">Payment</th><th scope="col">Tracking ID</th>
                    <th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Action</th>
                </tr></thead>
                <tbody>
                @foreach ($reports as $item)
                    @php
                        $stage = \App\Support\PaymentClaimProgress::stage($item->status);
                        $needsCheck = $stage === 'under_review';
                    @endphp
                    <tr>
                        <td class="vp-person">
                            <div class="vp-identity">
                                <span class="vp-avatar" aria-hidden="true">{{ mb_substr(trim($item->student_name ?: '–'), 0, 1) }}</span>
                                <div>
                                    <strong>{{ $item->student_name ?: 'Name unavailable' }}</strong>
                                    <small>{{ $item->student_number ?: $item->user_id }}</small>
                                    <small>Report #{{ $item->id }} &middot; {{ \Carbon\Carbon::parse($item->created_at)->format('j M Y') }}</small>
                                </div>
                            </div>
                        </td>
                        <td data-label="Payment"><strong>{{ $item->service_label }}</strong><small>{{ $item->session }} &middot; {{ $item->level }} level</small></td>
                        <td data-label="Reference"><span class="vp-source vp-fund nf-mobile-label">Tracking ID</span><span class="vp-ref">{{ $item->reference }}</span></td>
                        <td class="vp-money" data-label="Amount">
                                <strong>{{ is_numeric($item->amount_claimed) ? '₦'.number_format((float) $item->amount_claimed, 2) : 'Not provided' }}</strong>
                            @if ($item->amount_claimed)<small>{{ $item->verified_at ? 'Checked' : 'Reported' }}</small>@endif
                        </td>
                        <td data-label="Status"><span class="ps-pill ps-{{ $stage }}">{{ $labels[$stage] }}</span>
                            @if ($needsCheck)<small>Queue #{{ number_format($item->position) }}</small>@endif
                        </td>
                        <td class="vp-review">
                            <a class="fr-btn ps-btn {{ $needsCheck ? 'ps-main' : '' }}" aria-label="Open report #{{ $item->id }}" href="{{ route('nelfund-officer.reports.show', ['id'=>$item->id] + $returnTo) }}">
                                {{ $needsCheck ? 'Review' : 'View' }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="vp-pages">
                <small>Showing {{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ number_format($reports->total()) }}</small>
                @if ($reports->hasPages())
                    <nav aria-label="Report pages">
                        @if ($reports->previousPageUrl())<a class="ps-btn" href="{{ $reports->previousPageUrl() }}">&larr; Previous</a>@endif
                        <span>Page {{ $reports->currentPage() }} of {{ $reports->lastPage() }}</span>
                        @if ($reports->nextPageUrl())<a class="ps-btn" href="{{ $reports->nextPageUrl() }}">Next &rarr;</a>@endif
                    </nav>
                @endif
            </div>
        @endif
    </section>
</div>
