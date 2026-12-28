<link rel="stylesheet" href="{{ asset('css/college-results.css') }}?v={{ filemtime(public_path('css/college-results.css')) }}">
<style>
    .cr-result-link{display:inline-flex;align-items:center;gap:5px;margin-top:7px;padding:4px 8px;border:1px solid #b7d9e9;border-radius:6px;background:#f4fbfe;color:#0a6f9e;font-size:10px;font-weight:800;text-decoration:none;white-space:nowrap}
    .cr-result-link:hover{background:#e4f4fa;border-color:#8cc6df;color:#07577e}
    .cr-result-link i{font-size:10px}
</style>
<section id="college-results-app" class="cr-page"
    data-endpoint="{{ url('/college-results/data') }}"
    data-csrf="{{ csrf_token() }}"
    data-defaults='@json($filters)'>
    <header class="cr-hero">
        <div>
            <div class="cr-eyebrow"><i class="fas fa-building-columns" aria-hidden="true"></i> Academic records</div>
            <h1>College Results</h1>
            <p>See every course batch across the university and follow its progress from upload to approval.</p>
        </div>
        <div class="cr-hero-meta"><i class="far fa-calendar-alt" aria-hidden="true"></i><span><small>Academic session</small><strong id="cr-session-label">{{ $filters['session'] }}</strong></span></div>
    </header>

    <div id="cr-alert" class="cr-alert" role="status" hidden></div>

    <section class="cr-summary" aria-label="Result progress summary">
        @foreach ($stageLabels as $stage => $label)
            <button type="button" class="cr-card cr-card-{{ $stage }}" data-stage="{{ $stage }}" aria-pressed="false">
                <span class="cr-card-icon" aria-hidden="true"><i class="fas {{ $stage === 'yet_to_upload' ? 'fa-cloud-arrow-up' : ($stage === 'vc' ? 'fa-circle-check' : 'fa-layer-group') }}"></i></span>
                <span class="cr-card-copy"><small>{{ $label }}</small><strong data-summary="{{ $stage }}">—</strong><em>{{ $stage === 'yet_to_upload' ? 'Courses still awaiting a result' : 'Course batches' }}</em></span>
                <i class="fas fa-arrow-up-right-from-square cr-card-arrow" aria-hidden="true"></i>
            </button>
        @endforeach
        <button type="button" class="cr-card cr-card-total" data-stage="all" aria-pressed="false">
            <span class="cr-card-icon" aria-hidden="true"><i class="fas fa-chart-pie"></i></span>
            <span class="cr-card-copy"><small>Total</small><strong data-summary="total">—</strong><em>All college course batches</em></span>
            <i class="fas fa-arrow-up-right-from-square cr-card-arrow" aria-hidden="true"></i>
        </button>
    </section>

    <section class="cr-toolbar cr-panel" aria-label="Report controls">
        <div class="cr-toolbar-heading"><div><span class="cr-overline">REPORT CONTROLS</span><h2>Find a result</h2></div><button type="button" id="cr-filter-toggle" class="cr-button cr-button-light" aria-expanded="true"><i class="fas fa-sliders" aria-hidden="true"></i><span>Hide filters</span></button></div>
        <form id="cr-filter-form" class="cr-filters">
            <label class="cr-search">Course code or title<input type="search" name="search" placeholder="Search a course" autocomplete="off"></label>
            <label>Academic session<select name="session"><option value="all">All sessions</option>@foreach ($academicSessions as $session)<option value="{{ $session }}">{{ $session }}</option>@endforeach</select></label>
            <label>Semester<select name="semester"><option value="">All semesters</option>@foreach (['FIRST','SECOND','THIRD','RESIT'] as $semester)<option value="{{ $semester }}">{{ ucfirst(strtolower($semester)) }}</option>@endforeach</select></label>
            <label>Faculty / college<select name="faculty" id="cr-faculty"><option value="">All faculties</option>@foreach ($faculties as $faculty)<option value="{{ $faculty->code }}">{{ $faculty->title }}</option>@endforeach</select></label>
            <label>Department<select name="department" id="cr-department"><option value="">All departments</option>@foreach ($departments as $department)<option data-faculty="{{ $department->faculty }}" value="{{ $department->code }}">{{ $department->title }}</option>@endforeach</select></label>
            <label>Lecturer<input type="search" name="lecturer" placeholder="Search lecturer username" autocomplete="off"></label>
            <label>Status<select name="status"><option value="all">All stages</option>@foreach ($stageLabels as $stage => $label)<option value="{{ $stage }}">{{ $label }}</option>@endforeach</select></label>
            <div class="cr-filter-actions"><button type="button" id="cr-reset" class="cr-button cr-button-light">Reset</button><button type="submit" class="cr-button cr-button-primary"><i class="fas fa-search" aria-hidden="true"></i> Apply filters</button></div>
        </form>
    </section>

    <section class="cr-panel cr-results-panel">
        <div class="cr-results-heading"><div><span class="cr-overline">COURSE BATCHES</span><h2>Result progress <span id="cr-total" class="cr-pill">—</span></h2><p id="cr-caption">Loading records…</p></div><div class="cr-live"><span></span> Live report</div></div>
        <div id="cr-loading" class="cr-loading"><span class="cr-spinner" aria-hidden="true"></span><strong>Loading results</strong><small>Preparing the college view…</small></div>
        <div id="cr-empty" class="cr-empty" hidden><span><i class="far fa-folder-open" aria-hidden="true"></i></span><h3>No records found</h3><p>Try another academic session or clear one of the filters.</p></div>
        <div id="cr-table-wrap" class="cr-table-wrap" hidden><table class="cr-table"><thead><tr><th>SN</th><th>Course code</th><th>Course title</th><th>Lecturer</th><th>Department</th><th>Faculty</th></tr></thead><tbody id="cr-rows"></tbody></table></div>
        <footer id="cr-pagination" class="cr-pagination" hidden><span id="cr-page-copy"></span><div class="cr-page-buttons"><button type="button" data-page="prev" class="cr-page-button"><i class="fas fa-chevron-left" aria-hidden="true"></i><span>Previous</span></button><button type="button" data-page="next" class="cr-page-button"><span>Next</span><i class="fas fa-chevron-right" aria-hidden="true"></i></button></div></footer>
    </section>
</section>
<script src="{{ asset('js/college-results.js') }}?v={{ filemtime(public_path('js/college-results.js')) }}" defer></script>
