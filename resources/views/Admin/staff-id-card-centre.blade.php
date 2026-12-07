<section id="staffCardCentre" class="sic" hidden data-data-url="{{ route('staff-id-card.data', [], false) }}" data-options-url="{{ route('staff-id-card.options', [], false) }}" data-generate-url="{{ url('/student-id-card/staff/generate') }}" data-collect-url="{{ url('/student-id-card/staff/collect') }}" data-collect-bulk-url="{{ route('staff-id-card.collect-bulk', [], false) }}" data-csrf="{{ csrf_token() }}" data-can-issue="{{ $canIssueIdCards ? '1' : '0' }}" data-can-collect="{{ \App\Support\PortalPermission::allows('/student id card', 'collect') ? '1' : '0' }}">
    <div class="sic-intro"><div><h2>Staff cards</h2><p>Teaching and non-teaching staff. No payment is required.</p></div><button class="sic-button" id="sicRefresh" type="button"><i class="fas fa-sync-alt"></i> Refresh</button></div>
    <div class="sic-metrics" aria-label="Staff card summary">
        <article><span class="sic-metric-icon"><i class="fas fa-users"></i></span><div><span>Staff records</span><strong data-sic-count="total">—</strong><small>Matching your filters</small></div></article>
        <article><span class="sic-metric-icon amber"><i class="far fa-clock"></i></span><div><span>Awaiting generation</span><strong data-sic-count="awaiting">—</strong><small>No card generated here yet</small></div></article>
        <article><span class="sic-metric-icon green"><i class="fas fa-check"></i></span><div><span>Generated</span><strong data-sic-count="generated">—</strong><small>First generation recorded here</small></div></article>
        <article><span class="sic-metric-icon red"><i class="fas fa-exclamation"></i></span><div><span>Incomplete records</span><strong data-sic-count="issues">—</strong><small>Missing photo, name or number</small></div></article>
        <article><span class="sic-metric-icon teal"><i class="fas fa-hand-holding-heart"></i></span><div><span>Collected</span><strong data-sic-count="collected">-</strong><small>Cards handed to staff</small></div></article>
    </div>
    <form id="sicFilters" class="sic-filters">
        <div class="sic-filter-heading"><h3>Find staff</h3><span id="sicFilterNote"></span><button type="button" class="sic-button sic-mobile-filters" id="sicMoreFilters" aria-expanded="false" aria-controls="sicAdvancedFields"><i class="fas fa-sliders-h"></i> Filters</button></div>
        <div class="sic-filter-grid">
            <label class="sic-search">Name or staff number<input name="search" type="search" placeholder="e.g. SP13991 or a name" maxlength="150" autocomplete="off"></label>
            <div class="sic-advanced-fields" id="sicAdvancedFields">
                <label>Staff category<select name="category" id="sicCategory"><option value="">All categories</option></select></label>
                <label>Department<select name="department" id="sicDepartment"><option value="">All departments</option></select></label>
                <label>Unit<select name="unit" id="sicUnit"><option value="">All units</option></select></label>
            </div>
        </div>
        <div class="sic-filter-actions"><span>Use department for teaching staff or unit for non-teaching staff.</span><div><button class="sic-button" type="reset">Clear</button><button class="sic-button primary" type="submit" id="sicApply"><i class="fas fa-search"></i> Find staff</button></div></div>
        <p id="sicOptionsError" class="sic-error" role="alert" hidden></p>
    </form>
    <section class="sic-records">
        <nav class="sic-tabs" aria-label="Staff card records">
            <button type="button" data-sic-tab="all" class="active" aria-pressed="true">All staff <b data-sic-count="total">—</b></button>
            <button type="button" data-sic-tab="awaiting" aria-pressed="false">Awaiting generation <b data-sic-count="awaiting">—</b></button>
            <button type="button" data-sic-tab="generated" aria-pressed="false">Generation history <b data-sic-count="generated">—</b></button>
            <button type="button" data-sic-tab="issues" aria-pressed="false">Needs attention <b data-sic-count="issues">—</b></button>
            <button type="button" data-sic-tab="collected" aria-pressed="false">Collected <b data-sic-count="collected">-</b></button>
        </nav>
        <div class="sic-list-heading"><div><h3 id="sicListTitle">All staff</h3><p id="sicListDescription">Review a staff member's details before preparing their card.</p></div><label class="sic-page-size">Show<select id="sicPerPage" aria-label="Staff records per page"><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></label></div>
        @if($canIssueIdCards || \App\Support\PortalPermission::allows('/student id card', 'collect'))
        <div class="sic-selection" id="sicSelection" hidden><span id="sicSelectedCount"></span><button type="button" class="sic-button primary" id="sicBulk">Generate selected</button><button type="button" class="sic-button" id="sicBulkCollect">Mark selected collected</button><button type="button" class="sic-button" id="sicDeselect">Clear selection</button></div>
        @endif
        <div id="sicListError" class="sic-error" role="alert" hidden></div>
        <div class="sic-table-wrap" id="sicTableRegion" aria-busy="false"><div class="sic-loading" id="sicLoading" role="status" hidden><span class="sic-spinner"></span><strong>Loading staff records…</strong></div>
            <table class="sic-table"><thead><tr><th class="sic-select">@if($canIssueIdCards || \App\Support\PortalPermission::allows('/student id card', 'collect'))<input type="checkbox" id="sicSelectAll" aria-label="Select staff on this page">@endif</th><th>Staff member</th><th>Department / unit</th><th>Card record</th><th class="sic-action">Action</th></tr></thead><tbody id="sicRows"></tbody></table>
        </div>
        <footer class="sic-list-footer"><span id="sicRange" role="status">Choose Staff to load records</span><nav id="sicPages" class="sic-pagination" aria-label="Staff records pages"></nav></footer>
    </section>
</section>
<div class="sic-dialog-layer" id="sicDetails" hidden role="dialog" aria-modal="true" aria-labelledby="sicDetailTitle">
    <section class="sic-dialog"><header><div><small>STAFF RECORD</small><h2 id="sicDetailTitle">Review details</h2></div><button class="sic-close" type="button" data-sic-close aria-label="Close staff details">&times;</button></header><div class="sic-dialog-body" id="sicDetailBody"></div><footer><p id="sicGenerateHelp"></p><div><button type="button" class="sic-button" data-sic-close>Back to list</button><button type="button" class="sic-button" id="sicCollect"><i class="fas fa-hand-holding-heart"></i> Mark collected</button><button type="button" class="sic-button primary" id="sicGenerate"><i class="fas fa-print"></i> Generate ID card</button></div></footer></section>
</div>
<div class="sic-dialog-layer" id="sicPdf" hidden role="dialog" aria-modal="true" aria-labelledby="sicPdfTitle">
    <section class="sic-dialog sic-pdf-dialog"><header><div><small id="sicPdfKicker">PREPARING CARDS</small><h2 id="sicPdfTitle">Staff ID card</h2></div><button class="sic-close" type="button" data-sic-close aria-label="Close generated cards">&times;</button></header>
    <div class="sic-dialog-body"><div class="sic-pdf-progress" id="sicPdfProgress" role="status"><span class="sic-spinner"></span><span id="sicPdfMessage">Preparing the card…</span></div><div class="sic-error" id="sicPdfError" role="alert" hidden></div><iframe title="Generated staff ID card" id="sicFrame" hidden></iframe></div>
    <footer><div class="sic-pdf-navigation"><button type="button" class="sic-button" id="sicPdfPrev" aria-label="Previous card">&lsaquo;</button><span id="sicPdfCount"></span><button type="button" class="sic-button" id="sicPdfNext" aria-label="Next card">&rsaquo;</button></div><div><a class="sic-button" target="_blank" rel="noopener" id="sicPdfOpen" hidden>Open PDF</a><a class="sic-button" id="sicPdfDownload" hidden>Download</a><button type="button" class="sic-button primary" data-sic-close>Continue to list</button></div></footer></section>
</div>
<script src="{{ asset('js/staff-id-card-centre.js') }}?v={{ filemtime(public_path('js/staff-id-card-centre.js')) }}" defer></script>
