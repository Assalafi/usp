@php
    $statistics = $statistics ?? [];
    $accessRows = collect($accessList ?? [])->map(function ($row) {
        return [
            'id' => $row->id, 'name' => $row->name, 'username' => $row->username,
            'can_access' => (bool) $row->can_access, 'can_export' => (bool) $row->can_export,
            'can_view_cv' => (bool) $row->can_view_cv,
            'departments' => json_decode($row->departments ?? '[]', true) ?: [],
            'posts' => json_decode($row->posts ?? '[]', true) ?: [],
        ];
    })->values();
    $recruitmentConfig = [
        'apiBase' => 'https://employee.umstad.online/api/management',
        'apiKey' => config('app.recruitment_api_key', env('RECRUITMENT_API_KEY')),
        'accessBase' => url('/recruitment/access'),
        'csrf' => csrf_token(),
        'statistics' => $statistics,
        'access' => $accessRows,
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/recruitment-management.css') }}?v={{ filemtime(public_path('css/recruitment-management.css')) }}">

<section id="rm-workspace" class="rm-workspace" aria-label="Recruitment management">
    <header class="rm-header">
        <div>
            <div class="rm-eyebrow">Human resources <span>/</span> Recruitment</div>
            <h1>Recruitment management</h1>
            <p>Manage vacancies, academic units and the staff reviewing applications.</p>
        </div>
        <a class="rm-button rm-secondary rm-applicants-link" href="{{ url('/recruitment') }}"><i class="fas fa-users" aria-hidden="true"></i> View applicants <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    </header>

    <section class="rm-summary" aria-label="Recruitment overview">
        <button type="button" class="rm-stat" data-summary-tab="jobs" data-summary-status="">
            <span class="rm-icon rm-blue"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
            <span class="rm-stat-copy"><span>All positions</span><strong data-stat="jobs_count">{{ isset($statistics['jobs_count']) ? number_format($statistics['jobs_count']) : '—' }}</strong><small>Vacancies in the catalogue</small></span>
            <i class="fas fa-chevron-right rm-stat-arrow" aria-hidden="true"></i>
        </button>
        <button type="button" class="rm-stat" data-summary-tab="jobs" data-summary-status="OPEN">
            <span class="rm-icon rm-green"><i class="fas fa-door-open" aria-hidden="true"></i></span>
            <span class="rm-stat-copy"><span>Open positions</span><strong data-stat="open_jobs_count">{{ isset($statistics['open_jobs_count']) ? number_format($statistics['open_jobs_count']) : '—' }}</strong><small>Open recruitment status</small></span>
            <i class="fas fa-chevron-right rm-stat-arrow" aria-hidden="true"></i>
        </button>
        <button type="button" class="rm-stat" data-summary-tab="departments">
            <span class="rm-icon rm-purple"><i class="fas fa-sitemap" aria-hidden="true"></i></span>
            <span class="rm-stat-copy"><span>Departments / units</span><strong data-stat="departments_count">{{ isset($statistics['departments_count']) ? number_format($statistics['departments_count']) : '—' }}</strong><small><span data-stat="sections_count">{{ isset($statistics['sections_count']) ? number_format($statistics['sections_count']) : '—' }}</span> faculties / sections</small></span>
            <i class="fas fa-chevron-right rm-stat-arrow" aria-hidden="true"></i>
        </button>
        <a class="rm-stat" href="{{ url('/recruitment') }}">
            <span class="rm-icon rm-amber"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
            <span class="rm-stat-copy"><span>Submitted applications</span><strong data-stat="submitted_applications_count">{{ isset($statistics['submitted_applications_count']) ? number_format($statistics['submitted_applications_count']) : '—' }}</strong><small><span data-stat="applicants_count">{{ isset($statistics['applicants_count']) ? number_format($statistics['applicants_count']) : '—' }}</span> applicant accounts</small></span>
            <i class="fas fa-chevron-right rm-stat-arrow" aria-hidden="true"></i>
        </a>
    </section>

    <section class="rm-panel" aria-label="Manage recruitment records">
        <nav class="rm-tabs" role="tablist" aria-label="Recruitment records">
            <button type="button" id="rm-tab-jobs" class="rm-tab" data-tab="jobs" role="tab" aria-controls="rm-records" aria-selected="true"><i class="fas fa-briefcase" aria-hidden="true"></i><span>Positions</span><span class="rm-tab-count" data-tab-count="jobs">—</span></button>
            <button type="button" id="rm-tab-departments" class="rm-tab" data-tab="departments" role="tab" aria-controls="rm-records" aria-selected="false" tabindex="-1"><i class="fas fa-building" aria-hidden="true"></i><span>Departments</span><span class="rm-tab-count" data-tab-count="departments">—</span></button>
            <button type="button" id="rm-tab-sections" class="rm-tab" data-tab="sections" role="tab" aria-controls="rm-records" aria-selected="false" tabindex="-1"><i class="fas fa-sitemap" aria-hidden="true"></i><span>Sections</span><span class="rm-tab-count" data-tab-count="sections">—</span></button>
            <button type="button" id="rm-tab-access" class="rm-tab" data-tab="access" role="tab" aria-controls="rm-records" aria-selected="false" tabindex="-1"><i class="fas fa-user-shield" aria-hidden="true"></i><span>Staff access</span><span class="rm-tab-count" data-tab-count="access">{{ $accessRows->count() }}</span></button>
        </nav>

        <div id="rm-records" role="tabpanel" aria-labelledby="rm-tab-jobs">
            <div class="rm-panel-heading">
                <div class="rm-heading-copy"><h2 id="rm-list-title">Job positions</h2><p id="rm-list-description">Manage the information displayed to applicants.</p></div>
                <div class="rm-actions">
                    <button type="button" class="rm-button rm-secondary" id="rm-refresh" title="Refresh records"><i class="fas fa-sync-alt" aria-hidden="true"></i><span>Refresh</span></button>
                    <button type="button" class="rm-button rm-secondary" id="rm-batch" hidden><i class="fas fa-layer-group" aria-hidden="true"></i> <span>Update ranks</span></button>
                    <button type="button" class="rm-button rm-primary" id="rm-add"><i class="fas fa-plus" aria-hidden="true"></i><span>Add position</span></button>
                </div>
            </div>

            <div class="rm-filter-area">
                <div class="rm-filter-main">
                    <label class="rm-search"><i class="fas fa-search" aria-hidden="true"></i><input id="rm-search" type="search" placeholder="Search positions" aria-label="Search records" autocomplete="off"></label>
                    <div id="rm-quick-filter" class="rm-quick-filter"></div>
                    <button type="button" class="rm-button rm-secondary" id="rm-filter-toggle" aria-expanded="false" aria-controls="rm-advanced"><i class="fas fa-filter" aria-hidden="true"></i><span>Filters</span><span id="rm-filter-count" class="rm-filter-count" hidden>0</span><i class="fas fa-chevron-down rm-filter-chevron" aria-hidden="true"></i></button>
                </div>
                <div class="rm-advanced" id="rm-advanced" hidden></div>
                <div class="rm-list-meta"><span id="rm-result-count" role="status" aria-live="polite">Loading records…</span><div class="rm-active-filters" id="rm-active-filters"></div><button type="button" class="rm-text-button" id="rm-reset" hidden>Clear filters</button></div>
            </div>

            <div id="rm-message" class="rm-message" hidden role="status"></div>
            <div class="rm-table-wrap" id="rm-table-wrap" hidden>
                <table class="rm-table" id="rm-table"><thead id="rm-thead"></thead><tbody id="rm-tbody"></tbody></table>
            </div>
            <div class="rm-state" id="rm-state" role="status" aria-live="polite"><span class="rm-spinner"></span><strong>Loading positions</strong><p>Please wait a moment.</p></div>
            <footer class="rm-pagination" id="rm-pagination" hidden>
                <label class="rm-page-size">Rows per page <select id="rm-page-size"><option>15</option><option selected>25</option><option>50</option><option>100</option></select></label>
                <span id="rm-page-range"></span>
                <div class="rm-page-controls"><button type="button" class="rm-button rm-secondary" id="rm-prev" aria-label="Previous page"><i class="fas fa-chevron-left" aria-hidden="true"></i></button><span id="rm-page-number"></span><button type="button" class="rm-button rm-secondary" id="rm-next" aria-label="Next page"><i class="fas fa-chevron-right" aria-hidden="true"></i></button></div>
            </footer>
        </div>
    </section>

    <div id="rm-toast" class="rm-toast" role="status" aria-live="polite" hidden></div>
</section>

<dialog id="rm-dialog" class="rm-dialog" aria-labelledby="rm-dialog-title">
    <form id="rm-dialog-form" class="rm-dialog-form" novalidate>
        <header class="rm-dialog-header"><div><div id="rm-dialog-kicker" class="rm-eyebrow">Recruitment management</div><h2 id="rm-dialog-title"></h2><p id="rm-dialog-subtitle"></p></div><button type="button" id="rm-dialog-x" class="rm-close" aria-label="Close dialog"><i class="fas fa-times" aria-hidden="true"></i></button></header>
        <div id="rm-dialog-body" class="rm-dialog-body"></div>
        <div id="rm-dialog-feedback" class="rm-dialog-feedback" role="alert" hidden></div>
        <footer class="rm-dialog-footer"><button type="button" class="rm-button rm-secondary" id="rm-dialog-cancel">Cancel</button><button type="submit" class="rm-button rm-primary" id="rm-dialog-save">Save changes</button></footer>
    </form>
</dialog>

<script type="application/json" id="rm-config">@json($recruitmentConfig)</script>
<script src="{{ asset('js/recruitment-management.js') }}?v={{ filemtime(public_path('js/recruitment-management.js')) }}" defer></script>
