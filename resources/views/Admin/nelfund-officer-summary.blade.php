@include('Admin.nelfund-workspace-style')
<link rel="stylesheet" href="{{ asset('css/nelfund-payments.css') }}?v={{ filemtime(public_path('css/nelfund-payments.css')) }}">
@php
    $selectedSession = $nelfundSelectedSession;
    $sessionLabel = $selectedSession === 'all' ? 'All academic sessions' : $selectedSession;
    $summary = $nelfundSummary;
    $money = fn ($value) => '₦' . number_format((float) $value, 2);
    $serviceLabel = fn ($value) => $value === 'UNIVERSITY OF MAIDUGURI-1000127 FEES' ? 'School fees' : ($value === 'HOSTEL-MAINTENANCE/FEES' ? 'Hostel accommodation' : ($value ?: 'Other payments'));
    $manageUrl = route('nelfund-officer.manage', ['session' => $selectedSession]);
    $canExport = \App\Support\PortalPermission::allows('/nelfund-officer', 'export');
@endphp
<main class="nf-workspace nfm nfm-overview" id="nfDashboard" data-overview-url="{{ route('nelfund-officer.overview-data') }}" data-dashboard-url="{{ route('nelfund-officer.dashboard') }}" data-current-session="{{ $nelfundCurrentSession }}">
    <header class="nf-top">
        <div>
            <span class="nf-kicker">Finance / NELFUND</span>
            <h1>NELFUND overview</h1>
            <p>Student loan funding across academic sessions.</p>
        </div>
        <form class="nf-session-picker" id="nfDashboardFilter" method="GET" action="{{ route('nelfund-officer.dashboard') }}">
            <label for="nfDashboardSession">Academic session</label>
            <select class="nf-select" name="session" id="nfDashboardSession">
                <option value="all" {{ $selectedSession === 'all' ? 'selected' : '' }}>All sessions</option>
                @foreach($nelfundSessions as $option)
                    <option value="{{ $option }}" {{ $selectedSession === $option ? 'selected' : '' }}>{{ $option }}{{ $option === $nelfundCurrentSession ? ' · Fee session' : '' }}</option>
                @endforeach
            </select>
            <button class="nf-btn nf-primary" type="submit" aria-label="Refresh funding overview"><i class="fas fa-sync-alt"></i> Refresh</button>
        </form>
    </header>

    <div id="nfDashboardContent" class="nfm-overview-content" aria-busy="false">
        <div id="nfDashboardLoading" class="nfm-loading" role="status" hidden><span class="nfm-spinner"></span><strong>Updating funding overview…</strong></div>
        <div id="nfDashboardError" class="nfm-load-error" role="alert" hidden><span id="nfDashboardErrorText"></span><button class="nf-btn nf-small" type="button" id="nfDashboardRetry">Retry</button></div>
        <div id="nfDashboardResults" class="nfm-overview-results">@include('Admin.nelfund-officer-overview-content')</div>
    </div>
</main>
<script src="{{ asset('js/nelfund-async.js') }}?v={{ filemtime(public_path('js/nelfund-async.js')) }}" defer></script>
<script src="{{ asset('js/nelfund-overview.js') }}?v={{ filemtime(public_path('js/nelfund-overview.js')) }}" defer></script>
