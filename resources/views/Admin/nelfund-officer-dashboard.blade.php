@include('Admin.nelfund-workspace-style')
<link rel="stylesheet" href="{{ asset('css/nelfund-payments.css') }}?v={{ filemtime(public_path('css/nelfund-payments.css')) }}">
@php
    $selectedSession = $nelfundSelectedSession;
    $sessionParams = ['session' => $selectedSession];
    $money = fn ($value) => '₦' . number_format((float) $value, 2);
    $serviceLabel = fn ($value) => $value === \App\Services\NelfundPaymentService::DESCRIPTION ? 'School fees' : ($value === 'HOSTEL-MAINTENANCE/FEES' ? 'Hostel accommodation' : ($value ?: 'Other payment'));
    $can = fn ($action) => \App\Support\PortalPermission::allows('/nelfund-officer', $action);
    $canPrint = $can('getpdf'); $canExport = $can('export'); $canEdit = $can('update'); $canDelete = $can('delete'); $canBulkDelete = $can('bulk_delete');
    $canCreate = $can('create'); $canBulk = $can('bulk_create'); $canUpload = $can('upload');
    $advanced = collect(['faculty','department','program','level','service','date_from','date_to'])->contains(fn ($field) => request()->filled($field) && request($field) !== 'all');
@endphp
<main class="nf-workspace nfm" id="nelfundManagement" data-records-url="{{ route('nelfund-officer.records') }}" data-manage-url="{{ route('nelfund-officer.manage') }}" data-bulk-delete-url="{{ route('nelfund-officer.bulk-destroy') }}" data-current-session="{{ $nelfundCurrentSession }}">
    <header class="nfm-top">
        <div>
            <a class="nfm-back" id="nfmOverviewLink" href="{{ route('nelfund-officer.dashboard', $sessionParams) }}"><i class="fas fa-arrow-left"></i> NELFUND overview</a>
            <h1>NELFUND payments</h1>
            <p>Manage student loan funding and payment records.</p>
        </div>
        <div class="nfm-top-actions">
            <a class="nf-btn" id="nfmActivityLink" href="{{ route('nelfund-officer.activity', $sessionParams) }}"><i class="fas fa-history"></i> Activity history</a>
            @if($canExport)<a class="nf-btn" id="nfmExportLink" data-nfm-download href="{{ route('nelfund-officer.export', array_merge(request()->except(['page','category']), $sessionParams)) }}"><i class="fas fa-download"></i> Export</a>@endif
            @if($canPrint)<button type="button" class="nf-btn nf-primary" id="nfmReceiptsButton" data-url="{{ route('nelfund-officer.receipts.plan', array_merge(request()->only(['search','faculty','department','program','level','service','date_from','date_to']), $sessionParams)) }}"><i class="fas fa-file-pdf"></i> Download receipts</button>@endif
        </div>
    </header>
    @if(isset($nelfundPendingActions) && $nelfundPendingActions->isNotEmpty())
    <section class="nf-panel" style="margin:16px 0;border-left:4px solid #e3a21a" aria-labelledby="nfmApprovalNotice">
        <header class="nfm-list-head"><div><h2 id="nfmApprovalNotice"><i class="fas fa-hourglass-half"></i> Awaiting administrator approval</h2><p>Your submitted changes are safe and queued. They will update the ledger after an administrator reviews them.</p></div><span class="nf-pill">{{ $nelfundPendingActions->count() }} request{{ $nelfundPendingActions->count() === 1 ? '' : 's' }}</span></header>
        <div style="display:grid;gap:8px;padding:0 18px 18px">
            @foreach($nelfundPendingActions as $pending)
                <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:12px 14px;background:#fff9e9;border:1px solid #f1dfae;border-radius:10px">
                    <div><strong>{{ $pending->summary }}</strong><div class="nf-approval-muted" style="color:#7b6a43">{{ ucfirst($pending->source ?: 'request') }} · {{ \Illuminate\Support\Carbon::parse($pending->created_at)->format('d M Y, H:i') }}</div></div>
                    <span class="nf-pill" style="background:#fff1c9;color:#946300">Pending</span>
                </div>
            @endforeach
        </div>
    </section>
    @endif
    <section class="nfm-summary" aria-label="Filtered payment totals">
        <article class="nfm-stat nfm-stat-money"><div><span>Funding amount</span><span class="nf-icon"><i class="fas fa-wallet"></i></span></div><strong id="nfmSummaryAmount">{{ $money($nelfundSummary->amount) }}</strong><small id="nfmSummarySession">{{ $selectedSession === 'all' ? 'All academic sessions' : $selectedSession }}</small></article>
        <article class="nfm-stat"><div><span>Students funded</span><span class="nf-icon green"><i class="fas fa-user-graduate"></i></span></div><strong id="nfmSummaryStudents">{{ number_format($nelfundSummary->students) }}</strong><small>Unique student accounts</small></article>
        <article class="nfm-stat"><div><span>Payment records</span><span class="nf-icon purple"><i class="fas fa-file-invoice"></i></span></div><strong id="nfmSummaryRecords">{{ number_format($nelfundSummary->records) }}</strong><small>Matching your filters</small></article>
    </section>

    @if($canCreate || $canBulk || $canUpload)
    <section class="nfm-entry" aria-label="Record payments">
        <div><h2>Record NELFUND payments</h2><p>Choose a method to add recorded school-fee funding.</p></div>
        <div class="nfm-entry-actions">
            @if($canCreate)<button class="nfm-entry-button" type="button" data-nfm-new="single"><span class="nf-icon"><i class="fas fa-user-plus"></i></span><span><strong>Add payment</strong><small>One student</small></span><i class="fas fa-chevron-right"></i></button>@endif
            @if($canBulk)<button class="nfm-entry-button" type="button" data-nfm-new="bulk"><span class="nf-icon purple"><i class="fas fa-list-ol"></i></span><span><strong>Bulk entry</strong><small>Multiple students</small></span><i class="fas fa-chevron-right"></i></button>@endif
            @if($canUpload)<button class="nfm-entry-button nfm-entry-upload" type="button" data-nfm-new="upload"><span class="nf-icon green"><i class="fas fa-file-upload"></i></span><span><strong>Upload spreadsheet</strong><small>Excel or CSV</small></span><i class="fas fa-chevron-right"></i></button>@endif
        </div>
    </section>
    @endif

    <section class="nf-panel nfm-ledger" aria-labelledby="nfLedgerHeading">
        <header class="nfm-list-head"><div><h2 id="nfLedgerHeading">Payment ledger</h2><p>Search and manage NELFUND payment records.</p></div><span class="nf-pill" id="nfmRecordCount" aria-live="polite">{{ number_format($nelfundSummary->records) }} records</span></header>
        <form id="nfLedgerFilters" class="nf-filter-panel" action="{{ route('nelfund-officer.manage') }}" method="GET">
            <div class="nf-filter-primary">
                <div class="nf-field"><label for="nfSearch">Search student or reference</label><div class="nfm-search"><i class="fas fa-search"></i><input class="nf-input" type="search" id="nfSearch" name="search" value="{{ request('search') }}" placeholder="Name, student ID or reference" autocomplete="off"></div></div>
                <div class="nf-field"><label for="nfSession">Academic session</label><select class="nf-select" id="nfSession" name="session"><option value="all">All sessions</option>@foreach($nelfundSessions as $option)<option value="{{ $option }}" {{ $selectedSession === $option ? 'selected' : '' }}>{{ $option }}{{ $option === $nelfundCurrentSession ? ' · Fee session' : '' }}</option>@endforeach</select></div>
                <div class="nf-filter-actions"><button class="nf-btn nf-primary" type="submit"><i class="fas fa-filter"></i> Apply</button><a class="nf-btn" data-nfm-reset href="{{ route('nelfund-officer.manage') }}">Reset</a></div>
            </div>
            <details class="nf-more" {{ $advanced ? 'open' : '' }}>
                <summary><i class="fas fa-sliders-h"></i> Advanced filters</summary>
                <div class="nf-filter-extra">
                    <div class="nf-field"><label for="nfFaculty">Faculty / college</label><select class="nf-select" name="faculty" id="nfFaculty"><option value="">All faculties</option>@foreach($nelfundFaculties as $item)<option value="{{ $item->code }}" {{ request('faculty') === $item->code ? 'selected' : '' }}>{{ $item->title }}</option>@endforeach</select></div>
                    <div class="nf-field"><label for="nfDepartment">Department</label><select class="nf-select" name="department" id="nfDepartment"><option value="">All departments</option>@foreach($nelfundDepartments as $item)<option data-faculty="{{ $item->faculty }}" value="{{ $item->code }}" {{ request('department') === $item->code && (!request('faculty') || request('faculty') === $item->faculty) ? 'selected' : '' }}>{{ $item->title }}</option>@endforeach</select></div>
                    <div class="nf-field"><label for="nfProgramme">Programme</label><select class="nf-select" name="program" id="nfProgramme"><option value="">All programmes</option>@foreach($nelfundProgrammes as $item)<option data-faculty="{{ $item->faculty }}" data-department="{{ $item->department }}" value="{{ $item->code }}" {{ request('program') === $item->code && (!request('faculty') || request('faculty') === $item->faculty) && (!request('department') || request('department') === $item->department) ? 'selected' : '' }}>{{ $item->title }}</option>@endforeach</select></div>
                    <div class="nf-field"><label for="nfLevel">Level</label><select class="nf-select" name="level" id="nfLevel"><option value="">All levels</option>@foreach(range(100,700,100) as $level)<option value="{{ $level }}" {{ (string) request('level') === (string) $level ? 'selected' : '' }}>{{ $level }} level</option>@endforeach</select></div>
                    <div class="nf-field"><label for="nfService">Payment service</label><select class="nf-select" name="service" id="nfService"><option value="">All services</option>@foreach($nelfundServices as $item)<option value="{{ $item }}" {{ request('service') === $item ? 'selected' : '' }}>{{ $serviceLabel($item) }}</option>@endforeach</select></div>
                    <div class="nf-field"><label for="nfFrom">Updated from</label><input class="nf-input" type="date" id="nfFrom" name="date_from" value="{{ request('date_from') }}"></div>
                    <div class="nf-field"><label for="nfTo">Updated to</label><input class="nf-input" type="date" id="nfTo" name="date_to" value="{{ request('date_to') }}"></div>
                </div>
            </details>
            <div class="nfm-filter-footer"><span id="nfmMatchingCount" aria-live="polite">{{ $nelfundSummary->records ? number_format($nelfundSummary->records).' matching records' : 'No matching records' }}</span><label for="nfPerPage">Rows per page <select class="nf-select" name="per_page" id="nfPerPage">@foreach([25,50,100] as $size)<option value="{{ $size }}" {{ $nelfundRecords->perPage() === $size ? 'selected' : '' }}>{{ $size }}</option>@endforeach</select></label></div>
        </form>
        @if($canBulkDelete)
            <div class="nfm-selection-toolbar" id="nfmSelectionToolbar" hidden aria-live="polite">
                <span><strong id="nfmSelectedCount">0</strong> payments selected</span>
                <button type="button" class="nf-btn nfm-danger-outline" id="nfmBulkDelete"><i class="fas fa-trash-alt"></i> Remove selected</button>
            </div>
        @endif
        <div class="nfm-results-shell" id="nfmResultsShell" aria-busy="false">
            <div id="nfmLedgerLoading" class="nfm-loading" role="status" hidden><span class="nfm-spinner"></span><strong>Loading payment records…</strong></div>
            <div id="nfmLedgerError" class="nfm-load-error" role="alert" hidden><span id="nfmLedgerErrorText"></span><button type="button" id="nfmLedgerRetry" class="nf-btn nf-small">Retry</button></div>
            <div id="nfmLedgerResults">@include('Admin.nelfund-payment-results')</div>
        </div>
    </section>
    @include('Admin.nelfund-payment-editor')
    @if($canPrint)
        @include('Admin.nelfund-receipt-download')
    @endif
</main>
<script src="{{ asset('js/nelfund-async.js') }}?v={{ filemtime(public_path('js/nelfund-async.js')) }}" defer></script>
<script src="{{ asset('js/nelfund-payments.js') }}?v={{ filemtime(public_path('js/nelfund-payments.js')) }}" defer></script>
@if($canPrint)
    <script src="{{ asset('js/nelfund-receipts.js') }}?v={{ filemtime(public_path('js/nelfund-receipts.js')) }}" defer></script>
@endif
