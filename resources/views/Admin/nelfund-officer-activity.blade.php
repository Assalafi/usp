@include('Admin.nelfund-workspace-style')
@php
    $activityLabels = [
        'payment_imported' => 'NELFUND payment uploaded',
        'payment_created' => 'Payment recorded',
        'payment_updated' => 'Payment corrected',
        'payment_removed' => 'Payment removed',
        'receipt_requested' => 'NELFUND receipt opened',
        'receipts_bulk_downloaded' => 'Bulk receipts downloaded',
        'ledger_exported' => 'Payment records exported',
    ];
    $money = fn ($amount) => '₦' . number_format((float) $amount, 2);
    $selectedSession = request('session', 'all');
@endphp
<link rel="stylesheet" href="{{ asset('css/nelfund-payments.css') }}?v={{ filemtime(public_path('css/nelfund-payments.css')) }}">
<main class="nf-workspace nfm" id="nfActivity" data-url="{{ route('nelfund-officer.activity-data') }}" data-page-url="{{ route('nelfund-officer.activity') }}">
    <header class="nf-top">
        <div><span class="nf-kicker">Finance / NELFUND</span><h1>Activity history</h1><p>Track recorded NELFUND actions, the responsible staff member and date.</p></div>
        <div class="nf-toolbar"><a class="nf-btn" href="{{ route('nelfund-officer.dashboard', ['session' => $selectedSession]) }}"><i class="fas fa-arrow-left"></i> Overview</a><a class="nf-btn nf-primary" href="{{ route('nelfund-officer.manage', ['session' => $selectedSession]) }}"><i class="fas fa-list-alt"></i> Payment records</a></div>
    </header>
    <nav class="nf-nav" aria-label="NELFUND workspace">
        <a href="{{ route('nelfund-officer.dashboard', ['session' => $selectedSession]) }}"><i class="fas fa-chart-pie"></i> Overview</a>
        <a href="{{ route('nelfund-officer.manage', ['session' => $selectedSession]) }}"><i class="fas fa-list-alt"></i> Records</a>
        <a href="{{ route('nelfund-officer.activity', ['session' => $selectedSession]) }}" aria-current="page"><i class="fas fa-history"></i> Activity history</a>
    </nav>
    <section class="nf-panel">
        <header class="nf-panel-head"><div><h2>Recorded activity</h2><p id="nfActivityCount" aria-live="polite">{{ number_format($nelfundActivityRows->total()) }} matching events</p></div><span class="nf-icon purple"><i class="fas fa-history"></i></span></header>
        <form id="nfActivityFilters" class="nf-filter-panel" method="GET" action="{{ route('nelfund-officer.activity') }}">
            <div class="nf-filter-primary">
                <div class="nf-field"><label for="nfActivitySearch">Student, reference or staff ID</label><input class="nf-input" type="search" id="nfActivitySearch" name="search" value="{{ request('search') }}" placeholder="Search activity"></div>
                <div class="nf-field"><label for="nfActivitySession">Academic session</label><select class="nf-select" id="nfActivitySession" name="session"><option value="all">All sessions</option>@foreach($nelfundSessions as $option)<option value="{{ $option }}" {{ $selectedSession === $option ? 'selected' : '' }}>{{ $option }}</option>@endforeach</select></div>
                <div class="nf-filter-actions"><button class="nf-btn nf-primary" type="submit"><i class="fas fa-search"></i> Apply filters</button><a class="nf-btn" data-nfa-reset href="{{ route('nelfund-officer.activity') }}">Reset</a></div>
            </div>
            <details class="nf-more" {{ request()->filled('date_from') || request()->filled('date_to') || (request()->filled('action') && request('action') !== 'all') ? 'open' : '' }}>
                <summary><i class="fas fa-sliders-h"></i> More filters</summary>
                <div class="nf-filter-extra">
                    <div class="nf-field"><label for="nfAction">Activity</label><select class="nf-select" name="action" id="nfAction"><option value="all">All activity</option>@foreach($nelfundActivityActions as $action)<option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ $activityLabels[$action] ?? ucfirst(str_replace('_', ' ', $action)) }}</option>@endforeach</select></div>
                    <div class="nf-field"><label for="nfActivityFrom">From date</label><input class="nf-input" type="date" id="nfActivityFrom" name="date_from" value="{{ request('date_from') }}"></div>
                    <div class="nf-field"><label for="nfActivityTo">To date</label><input class="nf-input" type="date" id="nfActivityTo" name="date_to" value="{{ request('date_to') }}"></div>
                </div>
            </details>
        </form>
        <div id="nfActivityRegion" class="nfm-results-shell" aria-busy="false">
            <div id="nfActivityLoading" class="nfm-loading" role="status" hidden><span class="nfm-spinner"></span><strong>Loading activity…</strong></div>
            <div id="nfActivityError" class="nfm-load-error" role="alert" hidden><span id="nfActivityErrorText"></span><button type="button" id="nfActivityRetry" class="nf-btn nf-small">Retry</button></div>
            <div id="nfActivityResults">@include('Admin.nelfund-activity-results')</div>
        </div>
        <p class="nf-note nf-audit-note">Activity is recorded from the introduction of this workspace. Earlier payments remain in the payment records, but their upload history may not be available.</p>
    </section>
</main>
<script src="{{ asset('js/nelfund-async.js') }}?v={{ filemtime(public_path('js/nelfund-async.js')) }}" defer></script>
<script src="{{ asset('js/nelfund-activity.js') }}?v={{ filemtime(public_path('js/nelfund-activity.js')) }}" defer></script>
