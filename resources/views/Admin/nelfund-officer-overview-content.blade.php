@php
    $selectedSession = $nelfundSelectedSession;
    $sessionLabel = $selectedSession === 'all' ? 'All academic sessions' : $selectedSession;
    $summary = $nelfundSummary;
    $money = fn ($value) => '₦' . number_format((float) $value, 2);
    $serviceLabel = fn ($value) => $value === 'UNIVERSITY OF MAIDUGURI-1000127 FEES' ? 'School fees' : ($value === 'HOSTEL-MAINTENANCE/FEES' ? 'Hostel accommodation' : ($value ?: 'Other payments'));
    $manageUrl = route('nelfund-officer.manage', ['session' => $selectedSession]);
    $canExport = \App\Support\PortalPermission::allows('/nelfund-officer', 'export');
@endphp
<section aria-label="Funding summary">
    <div class="nf-top" style="margin-bottom:10px">
        <div><h2>Funding summary</h2><p>{{ $sessionLabel }}</p></div>
        <a class="nf-btn nf-small" href="{{ $manageUrl }}">View payment records <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="nf-metrics">
        <a class="nf-metric funding" href="{{ $manageUrl }}">
            <div class="nf-metric-head"><span>Total NELFUND funding</span><span class="nf-icon"><i class="fas fa-wallet"></i></span></div>
            <strong class="nf-metric-value">{{ $money($summary->amount) }}</strong>
            <small>Recorded student loan payments · {{ $sessionLabel }}</small>
        </a>
        <a class="nf-metric" href="{{ $manageUrl }}">
            <div class="nf-metric-head"><span>Students funded</span><span class="nf-icon green"><i class="fas fa-user-graduate"></i></span></div>
            <strong class="nf-metric-value">{{ number_format($summary->students) }}</strong>
            <small>Distinct student accounts</small>
        </a>
        <a class="nf-metric" href="{{ $manageUrl }}">
            <div class="nf-metric-head"><span>Payment records</span><span class="nf-icon purple"><i class="fas fa-file-invoice"></i></span></div>
            <strong class="nf-metric-value">{{ number_format($summary->records) }}</strong>
            <small>Includes split or multiple payments</small>
        </a>
    </div>
</section>

@if(($nelfundPendingActionCount ?? 0) > 0)
<section class="nf-panel" style="margin:16px 0;border-left:4px solid #e3a21a" aria-label="Awaiting administrator approval">
    <header class="nf-panel-head"><div><h2><i class="fas fa-hourglass-half"></i> Awaiting administrator approval</h2><p>{{ number_format($nelfundPendingActionCount) }} submitted change{{ $nelfundPendingActionCount === 1 ? '' : 's' }} will appear in the ledger after an administrator reviews them.</p></div><a class="nf-btn nf-small" href="{{ route('nelfund-officer.manage', ['session' => $selectedSession]) }}">View queue <i class="fas fa-arrow-right"></i></a></header>
</section>
@endif

@include('Admin.nelfund-report-summary', ['counts' => $nelfundReportCounts, 'term' => $selectedSession])

<section aria-label="Quick links">
    <h2 class="nf-section-title">Quick links</h2>
    <div class="nf-shortcuts">
        <a class="nf-shortcut" href="{{ $manageUrl }}"><span class="nf-icon"><i class="fas fa-list-alt"></i></span><div><strong>Payment records</strong><small>Find payments, print or download receipts</small></div><i class="fas fa-chevron-right"></i></a>
        <a class="nf-shortcut" href="{{ route('nelfund-officer.activity', ['session' => $selectedSession]) }}"><span class="nf-icon purple"><i class="fas fa-history"></i></span><div><strong>Activity history</strong><small>Uploads, exports and receipt history</small></div><i class="fas fa-chevron-right"></i></a>
        @if($canExport)
            <a class="nf-shortcut" data-nfm-download href="{{ route('nelfund-officer.export', ['session' => $selectedSession]) }}"><span class="nf-icon green"><i class="fas fa-file-export"></i></span><div><strong>Export payment records</strong><small>Download the selected session's records</small></div><i class="fas fa-chevron-right"></i></a>
        @endif
    </div>
</section>

<section class="nf-grid nf-funding-detail" aria-label="Funding breakdown">
    <article class="nf-panel">
        <header class="nf-panel-head"><div><h2>Funding by service</h2><p>Distribution of the selected session's funding</p></div><span class="nf-icon green"><i class="fas fa-chart-pie"></i></span></header>
        <div class="nf-panel-body">
            @forelse($nelfundServicesBreakdown as $service)
                @php $share = $summary->amount > 0 ? min(100, max(0, 100 * $service->amount / $summary->amount)) : 0; @endphp
                <a class="nf-service" href="{{ route('nelfund-officer.manage', ['session' => $selectedSession, 'service' => $service->description]) }}">
                    <div class="nf-service-top"><strong>{{ $serviceLabel($service->description) }}</strong><span>{{ $money($service->amount) }}</span></div>
                    <div class="nf-bar" role="progressbar" aria-label="{{ $serviceLabel($service->description) }}" aria-valuenow="{{ round($share, 1) }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $share }}%"></span></div>
                    <small>{{ number_format($service->records) }} records · {{ number_format($share, 1) }}%</small>
                </a>
            @empty
                <div class="nf-empty"><i class="fas fa-folder-open"></i><strong>No NELFUND payments in this session</strong>Choose another academic session to see funding.</div>
            @endforelse
        </div>
    </article>
<article class="nf-panel">
    <header class="nf-panel-head"><div><h2>Funding history by session</h2><p>Select a session to open its payment records.</p></div></header>
    <div class="nf-table-wrap">
        <table class="nf-table nf-session-table">
            <thead><tr><th>Academic session</th><th class="nf-num">Students</th><th class="nf-num nf-hide-mobile">Payment records</th><th class="nf-num">Amount funded</th><th><span class="sr-only">Open</span></th></tr></thead>
            <tbody>
                @forelse($nelfundSessionBreakdown as $row)
                    <tr><td class="nfm-session-name" data-label="Academic session"><a href="{{ route('nelfund-officer.manage', ['session' => $row->session ?: 'all']) }}"><strong>{{ $row->session ?: 'Not recorded' }}</strong></a>@if($row->session === $selectedSession)<small>Selected</small>@endif</td><td class="nf-num" data-label="Students funded">{{ number_format($row->students) }}</td><td class="nf-num nf-hide-mobile" data-label="Payment records">{{ number_format($row->records) }}</td><td class="nf-num" data-label="Amount funded"><strong>{{ $money($row->amount) }}</strong></td><td class="nfm-session-action"><a class="nf-btn nf-small" href="{{ route('nelfund-officer.manage', ['session' => $row->session ?: 'all']) }}" aria-label="Open {{ $row->session }} payments"><span>View</span><i class="fas fa-chevron-right"></i></a></td></tr>
                @empty<tr><td colspan="5" class="text-center">No funding records yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</article>
</section>
