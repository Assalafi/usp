@php
    $statuses = ['NEW' => 'Submitted', 'DRAFT' => 'Draft', 'SCREENING' => 'Screening', 'SHORTLISTED' => 'Shortlisted', 'INTERVIEW_SCHEDULED' => 'Interview scheduled', 'INTERVIEWING' => 'Interviewing', 'INTERVIEW_COMPLETED' => 'Interview completed', 'OFFER_PENDING' => 'Offer pending', 'OFFER_SENT' => 'Offer sent', 'OFFER_ACCEPTED' => 'Offer accepted', 'OFFER_DECLINED' => 'Offer declined', 'HIRED' => 'Hired', 'REJECTED' => 'Rejected', 'WITHDRAWN' => 'Withdrawn'];
    $departmentGroups = [
        'College of Medical Sciences' => ['Nursing Science','Medical Laboratory Science','Radiography','Chemical Pathology','Medical Microbiology','Haematology','Pharmacology & Therapeutics','Anaesthesia','Ear, Nose and Throat (ENT)','Ophthalmology','Paediatrics','Community Medicine','Mental Health','Radiology','Obstetrics & Gynaecology (O&G)','Orthopaedics','Medicine','Surgery','Child Dental Health','Oral & Maxillofacial Surgery','Restorative Dentistry','Human Physiology','Nutrition and Dietetics','Human Anatomy','Medical Rehabilitation (Physiotherapy)'],
        'Faculty of Agriculture' => ['Animal Science','Soil Science','Crop Protection','Agric Extension','Agric Economics'],
        'Faculty of Arts' => ['Arabic Studies','English and Literary Studies','Islamic Studies','History and Strategic Studies','Languages and Linguistics'],
        'Faculty of Communication' => ['Broadcasting','Journalism','Mass Communication'],
        'Faculty of Education' => ['Arts Education','Continuing Education','Social Science Education','Science Education','Physical and Health Education','Library and Information Science'],
        'Faculty of Engineering' => ['Agricultural & Environmental Resources Engineering','Chemical Engineering','Civil and Water Resources Engineering','Electrical and Electronics Engineering','Food Science Technology','Mechanical Engineering','Petroleum and Gas Engineering','Computer Engineering'],
        'Faculty of Environmental Studies' => ['Architecture','Building','Geomatics/Survey','Industrial Design','Urban and Regional Planning'],
        'Faculty of Management Sciences' => ['Accounting','Banking and Finance','Business Administration','Marketing','Public Administration'],
        'Faculty of Pharmacy' => ['Pharmaceutical Microbiology and Biotechnology','Pharmacognosy','Pharmaceutics and Pharmaceutical Technology'],
        'Faculty of Physical Sciences' => ['Computer Science','Geology','Mathematics','Physics','Petroleum Chemistry','Statistics'],
        'Faculty of Life Sciences' => ['Botany','Biochemistry','Biology','Biotechnology','Microbiology','Zoology'],
        'Faculty of Law' => ['Private Law','Public Law','Sharia Law'],
        'Faculty of Social Sciences' => ['Economics','Geography','Political Science','Sociology and Anthropology'],
        'Faculty of Veterinary Medicine' => ['Veterinary Microbiology'],
        'Other units' => ['General Studies','Research Office','University Medical Centre','Registry','Bursary'],
    ];
    $postGroups = [
        'Academic' => ['SENIOR LECTURER','LECTURER I','LECTURER II','ASSISTANT LECTURER','GRADUATE ASSISTANT'],
        'Non-academic' => ['RESEARCH OFFICER II','MEDICAL LABORATORY TECHNICIAN','HEALTH INFORMATION MANAGEMENT TECHNICIAN','INSTRUCTOR','EDUCATION OFFICER II','PROCUREMENT OFFICER','ARCHIVIST II','ACCOUNTANT II','TECHNOLOGIST'],
    ];
    if (!empty($assignedDepartments)) $departmentGroups = ['Departments / units' => $assignedDepartments];
    if (!empty($assignedPosts)) $postGroups = ['Positions' => $assignedPosts];
    $raConfig = ['dataUrl'=>route('recruitment.data'),'pdfUrl'=>route('recruitment.export.pdf'),'excelUrl'=>route('recruitment.export.excel'),'csrf'=>csrf_token()];
@endphp
<link rel="stylesheet" href="{{ asset('css/recruitment-applicants.css') }}?v={{ filemtime(public_path('css/recruitment-applicants.css')) }}">
<section class="ra-workspace" id="ra-workspace" aria-label="Recruitment applications">
    <header class="ra-header">
        <div>
            <div class="ra-eyebrow">Human resources <span>/</span> Recruitment</div>
            <h1>Recruitment applications</h1>
            <p>Review applications for academic and non-academic positions.</p>
        </div>
        @if($canManageRecruitment ?? false)
            <a href="{{ route('recruitment.management') }}" class="ra-button ra-secondary"><i class="fas fa-cog" aria-hidden="true"></i> Manage recruitment <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        @endif
    </header>

    @if(session('error') || isset($error))
        <div class="ra-notice" role="alert">{{ session('error') ?: 'Some recruitment information could not be loaded. Please try again.' }}</div>
    @endif

    <div class="ra-overview-heading"><h2>Application overview</h2><span>All applications in your view</span></div>
    <section class="ra-summary" aria-label="Application overview">
        @foreach([
            ['status'=>'','key'=>'total','label'=>'Total applications','description'=>'Across every recruitment stage','icon'=>'fa-users','tone'=>'blue'],
            ['status'=>'NEW','key'=>'submitted','label'=>'Submitted','description'=>'Applications received','icon'=>'fa-check-circle','tone'=>'green'],
            ['status'=>'DRAFT','key'=>'draft','label'=>'Draft applications','description'=>'Not yet submitted','icon'=>'fa-edit','tone'=>'amber'],
        ] as $card)
            <button type="button" class="ra-stat" data-summary-status="{{ $card['status'] }}" aria-pressed="{{ $card['status'] === '' ? 'true' : 'false' }}">
                <span class="ra-icon ra-{{ $card['tone'] }}"><i class="fas {{ $card['icon'] }}" aria-hidden="true"></i></span>
                <span class="ra-stat-copy"><span>{{ $card['label'] }}</span><strong data-count="{{ $card['key'] }}">—</strong><small>{{ $card['description'] }}</small></span>
                <i class="fas fa-chevron-right ra-stat-arrow" aria-hidden="true"></i>
            </button>
        @endforeach
    </section>

    <section class="ra-panel" aria-label="Applicant directory">
        <div class="ra-panel-heading">
            <div><h2>Applicant directory</h2><p>Find an application, review its details or download a CV.</p></div>
            <div class="ra-toolbar">
                <button type="button" id="ra-refresh" class="ra-button ra-secondary"><i class="fas fa-sync-alt" aria-hidden="true"></i> Refresh</button>
                @if($canExport ?? false)
                    <button type="button" id="ra-export-open" class="ra-button ra-primary" disabled><i class="fas fa-download" aria-hidden="true"></i> Export</button>
                @endif
            </div>
        </div>
        <form id="ra-filters" class="ra-filters">
            <div class="ra-filter-main">
                <label class="ra-search"><i class="fas fa-search" aria-hidden="true"></i><input type="search" name="search" aria-label="Search by name, application number, phone or email" autocomplete="off" placeholder="Name, application no., phone or email"></label>
                <label class="ra-status-select"><span class="ra-sr-only">Application status</span><select name="status"><option value="">All statuses</option>@foreach($statuses as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                <button type="button" class="ra-button ra-secondary" id="ra-filter-toggle" aria-expanded="false" aria-controls="ra-advanced"><i class="fas fa-filter" aria-hidden="true"></i> Filters <span id="ra-filter-count" class="ra-filter-count" hidden></span><i class="fas fa-chevron-down ra-chevron" aria-hidden="true"></i></button>
            </div>
            <div class="ra-advanced" id="ra-advanced" hidden>
                <div class="ra-fields">
                    <label>Department / unit<select name="department"><option value="">All departments</option>@foreach($departmentGroups as $group=>$options)<optgroup label="{{ $group }}">@foreach($options as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</optgroup>@endforeach</select></label>
                    <label>Position<select name="post"><option value="">All positions</option>@foreach($postGroups as $group=>$options)<optgroup label="{{ $group }}">@foreach($options as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</optgroup>@endforeach</select></label>
                    <label>Staff category<select name="staff_type"><option value="">All categories</option><option value="ACADEMIC">Academic</option><option value="NON_ACADEMIC">Non-academic</option></select></label>
                    <label>Gender<select name="gender"><option value="">All genders</option><option value="MALE">Male</option><option value="FEMALE">Female</option></select></label>
                    <label>State of origin<select name="state" id="ra-state"><option value="">All states</option></select></label>
                    <label>Local government<select name="lga" id="ra-lga" disabled><option value="">Select state first</option></select></label>
                </div>
                <div class="ra-filter-actions"><button type="button" id="ra-reset-advanced" class="ra-button ra-secondary">Reset filters</button><button type="submit" class="ra-button ra-primary"><i class="fas fa-search" aria-hidden="true"></i> Apply filters</button></div>
            </div>
            <div class="ra-filter-meta"><span id="ra-result-count" role="status" aria-live="polite">Loading applications…</span><div id="ra-filter-chips" class="ra-chips"></div><button type="button" id="ra-reset" class="ra-text-button" hidden>Clear filters</button></div>
        </form>

        <div id="ra-list-state" class="ra-list-state" role="status" aria-live="polite"><span class="ra-spinner" aria-hidden="true"></span><strong>Loading applications</strong><p>Please wait a moment.</p></div>
        <div id="ra-table-wrap" class="ra-table-wrap" hidden>
            <table class="ra-table" aria-label="Recruitment applicants"><thead><tr><th scope="col">S/N</th><th scope="col">Applicant</th><th scope="col">Contact</th><th scope="col">Position / department</th><th scope="col">State / LGA</th><th scope="col">Gender</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody id="ra-rows"></tbody></table>
        </div>
        <footer class="ra-pagination" id="ra-pagination" hidden>
            <label>Rows per page <select id="ra-page-size"><option selected>25</option><option>50</option><option>100</option><option>200</option></select></label>
            <span id="ra-page-range"></span>
            <nav class="ra-page-controls" aria-label="Application pages"><button class="ra-button ra-secondary" type="button" id="ra-prev" aria-label="Previous page"><i class="fas fa-chevron-left" aria-hidden="true"></i></button><span id="ra-page-number"></span><button class="ra-button ra-secondary" type="button" id="ra-next" aria-label="Next page"><i class="fas fa-chevron-right" aria-hidden="true"></i></button></nav>
        </footer>
    </section>
    <noscript><div class="ra-notice">Enable JavaScript to load and review applications.</div></noscript>
</section>

@if($canExport ?? false)
<dialog class="ra-dialog" id="ra-export-dialog" aria-labelledby="ra-export-title">
    <form id="ra-export-form">
        <header class="ra-dialog-header"><div><div class="ra-eyebrow">Recruitment / Reports</div><h2 id="ra-export-title">Export applications</h2><p>Download the records matching your current filters.</p></div><button type="button" class="ra-button ra-secondary" data-close-export aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button></header>
        <div class="ra-dialog-body">
            <div class="ra-export-summary"><span>Applications included</span><strong id="ra-export-count">—</strong><div id="ra-export-filters" class="ra-chips"></div></div>
            <fieldset class="ra-format"><legend>File format</legend><label><input type="radio" name="format" value="pdf" checked><i class="fas fa-file-pdf" aria-hidden="true"></i><span><strong>PDF report</strong><small>For review and printing</small></span></label><label><input type="radio" name="format" value="excel"><i class="fas fa-file-excel" aria-hidden="true"></i><span><strong>Spreadsheet (CSV)</strong><small>Open in Excel or WPS</small></span></label></fieldset>
            <div class="ra-notice" id="ra-export-message" role="alert" hidden></div>
        </div>
        <footer class="ra-dialog-footer"><button type="button" class="ra-button ra-secondary" data-close-export>Cancel</button><button type="submit" id="ra-export-submit" class="ra-button ra-primary"><i class="fas fa-download" aria-hidden="true"></i> Download report</button></footer>
    </form>
</dialog>
@endif
<script>
    @include('includes.nigeria-states-lgas')
</script>
<script type="application/json" id="ra-config">@json($raConfig)</script>
<script src="{{ asset('js/recruitment-applicants.js') }}?v={{ filemtime(public_path('js/recruitment-applicants.js')) }}" defer></script>
