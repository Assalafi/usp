@php
    $statistics = $statistics ?? [];
@endphp
<style>
    .recruitment-management .card { border-radius: 12px; }
    .management-toolbar { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; }
    .management-toolbar .form-control, .management-toolbar .custom-select { min-height: 38px; }
    .management-toolbar .toolbar-label { display:block; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color:#64748b; font-weight:700; margin-bottom:4px; }
    .table thead th { white-space: nowrap; }
    .table td { vertical-align: middle; }
    .job-title-cell { min-width: 220px; }
    .job-meta { font-size: .78rem; color:#64748b; line-height:1.4; }
    .management-empty { color:#64748b; padding:2.5rem 1rem !important; }
    .swal2-popup .job-editor { max-height: 68vh; overflow-y: auto; padding: 0 .25rem; }
    .swal2-popup .job-editor textarea { min-height: 82px; resize: vertical; }
    .swal2-popup .job-editor .editor-help { font-size:.75rem; color:#64748b; margin-top:-.35rem; margin-bottom:.6rem; }
    @media (max-width: 767.98px) {
        .management-toolbar .form-group { margin-bottom: .6rem; }
        .management-toolbar .btn { width:100%; margin: 0 0 .5rem !important; }
        .table-responsive { border:0; }
        .table { min-width: 760px; }
    }
    .switch { position: relative; display: inline-block; width: 44px; height: 24px; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .switch .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .3s; }
    .switch .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .3s; }
    .switch input:checked + .slider { background-color: #28a745; }
    .switch input:checked + .slider:before { transform: translateX(20px); }
    .switch .slider.round { border-radius: 24px; }
    .switch .slider.round:before { border-radius: 50%; }
</style>
<div class="pcoded-content recruitment-management">
    <div class="page-header">
        <div class="page-block">
            <div class="row align-items-center">
                <div class="col-md-12">
                    <div class="page-header-title">
                        <h5 class="m-b-10">Recruitment Portal Management</h5>
                    </div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/dashboard"><i class="feather icon-home"></i></a></li>
                        <li class="breadcrumb-item"><a href="/recruitment">Recruitment</a></li>
                        <li class="breadcrumb-item active">Portal Management</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="main-body">
        <div class="page-wrapper">
            <div class="row">
                <div class="col-sm-12">

                    {{-- ── Stats Cards ── --}}
                    <div class="row mb-3">
                        <div class="col-6 col-md-3">
                            <div class="card mb-0" style="border-left:4px solid #4680ff;">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="mr-3"><i class="fas fa-sitemap fa-2x" style="color:#4680ff;"></i></div>
                                    <div><h4 class="mb-0" id="statSections">{{ $statistics['sections_count'] ?? 0 }}</h4><small class="text-muted">Sections</small></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card mb-0" style="border-left:4px solid #28a745;">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="mr-3"><i class="fas fa-building fa-2x" style="color:#28a745;"></i></div>
                                    <div><h4 class="mb-0" id="statDepts">{{ $statistics['departments_count'] ?? 0 }}</h4><small class="text-muted">Departments</small></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card mb-0" style="border-left:4px solid #17a2b8;">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="mr-3"><i class="fas fa-briefcase fa-2x" style="color:#17a2b8;"></i></div>
                                    <div><h4 class="mb-0" id="statJobs">{{ $statistics['jobs_count'] ?? 0 }}</h4><small class="text-muted">Jobs ({{ $statistics['open_jobs_count'] ?? 0 }} Open)</small></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card mb-0" style="border-left:4px solid #ffa21d;">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="mr-3"><i class="fas fa-file-alt fa-2x" style="color:#ffa21d;"></i></div>
                                    <div><h4 class="mb-0" id="statApps">{{ $statistics['submitted_applications_count'] ?? 0 }}</h4><small class="text-muted">Submitted ({{ $statistics['applicants_count'] ?? 0 }} Applicants)</small></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ── Tabs Navigation ── --}}
                    <div class="card">
                        <div class="card-header py-2">
                            <ul class="nav nav-tabs card-header-tabs" id="mgmtTabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="tab-sections-link" href="javascript:void(0)" onclick="switchTab('tabSections')">
                                        <i class="fas fa-sitemap mr-1"></i>Sections
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tab-departments-link" href="javascript:void(0)" onclick="switchTab('tabDepartments')">
                                        <i class="fas fa-building mr-1"></i>Departments
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tab-jobs-link" href="javascript:void(0)" onclick="switchTab('tabJobs')">
                                        <i class="fas fa-briefcase mr-1"></i>Jobs / Positions
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tab-access-link" href="javascript:void(0)" onclick="switchTab('tabAccess')">
                                        <i class="fas fa-user-lock mr-1"></i>Access Control
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-block p-3">
                            {{-- ── Sections Tab ── --}}
                            <div class="mgmt-tab" id="tabSections">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-0 d-inline">Faculties / Schools / Sections</h6>
                                        <small class="text-muted ml-2" id="sectionsCount"></small>
                                    </div>
                                    <div>
                                        <button class="btn btn-outline-secondary btn-sm mr-1" onclick="loadSections()"><i class="fas fa-sync-alt"></i></button>
                                        <button class="btn btn-primary btn-sm" onclick="showAddSection()"><i class="fas fa-plus mr-1"></i>Add Section</button>
                                    </div>
                                </div>
                                <div class="management-toolbar row mb-3">
                                    <div class="col-md-5 form-group mb-md-0">
                                        <label class="toolbar-label" for="sectionSearch">Find a section</label>
                                        <input id="sectionSearch" class="form-control form-control-sm" placeholder="Search by name" oninput="renderSections()">
                                    </div>
                                    <div class="col-md-3 form-group mb-md-0">
                                        <label class="toolbar-label" for="sectionTypeFilter">Staff type</label>
                                        <select id="sectionTypeFilter" class="custom-select custom-select-sm" onchange="renderSections()">
                                            <option value="">All staff types</option>
                                            <option value="ACADEMIC">Academic</option>
                                            <option value="NON_ACADEMIC">Non-academic</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button class="btn btn-light btn-sm" onclick="clearSectionFilters()"><i class="fas fa-undo mr-1"></i>Clear filters</button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover table-striped" id="sectionsTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Name</th>
                                                <th>Staff Type</th>
                                                <th>Departments</th>
                                                <th width="130">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading sections...</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- ── Departments Tab ── --}}
                            <div class="mgmt-tab" id="tabDepartments" style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-0 d-inline">Departments</h6>
                                        <small class="text-muted ml-2" id="deptsCount"></small>
                                    </div>
                                    <div>
                                        <button class="btn btn-outline-secondary btn-sm mr-1" onclick="loadDepartments()"><i class="fas fa-sync-alt"></i></button>
                                        <button class="btn btn-primary btn-sm" onclick="showAddDepartment()"><i class="fas fa-plus mr-1"></i>Add Department</button>
                                    </div>
                                </div>
                                <div class="management-toolbar row mb-3">
                                    <div class="col-md-5 form-group mb-md-0">
                                        <label class="toolbar-label" for="deptSearch">Find a department</label>
                                        <input id="deptSearch" class="form-control form-control-sm" placeholder="Search by department or location" oninput="renderDepartments()">
                                    </div>
                                    <div class="col-md-4 form-group mb-md-0">
                                        <label class="toolbar-label" for="deptFilterSection">Section / faculty</label>
                                        <select class="custom-select custom-select-sm" id="deptFilterSection" onchange="renderDepartments()">
                                            <option value="">All Sections</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button class="btn btn-light btn-sm" onclick="clearDepartmentFilters()"><i class="fas fa-undo mr-1"></i>Clear filters</button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover table-striped" id="departmentsTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Department Name</th>
                                                <th>Section / Faculty</th>
                                                <th>Location</th>
                                                <th width="130">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading departments...</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- ── Jobs Tab ── --}}
                            <div class="mgmt-tab" id="tabJobs" style="display:none;">
                                {{-- ── Batch Rank Order Update ── --}}
                                <div class="alert alert-info mb-3" style="border-left:4px solid #17a2b8;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><i class="fas fa-layer-group mr-1"></i>Batch Rank Order Update</strong>
                                            <small class="text-muted ml-2">Update rank for all jobs with the same title</small>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <select class="form-control form-control-sm mr-2" id="batchJobTitle" style="width:250px;">
                                                <option value="">Select Job Title...</option>
                                            </select>
                                            <input type="number" class="form-control form-control-sm mr-2" id="batchRankOrder" min="1" max="99" placeholder="Rank (1=highest)" style="width:120px;">
                                            <button class="btn btn-primary btn-sm" onclick="batchUpdateRank()"><i class="fas fa-check mr-1"></i>Apply</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-0 d-inline">Jobs / Positions</h6>
                                        <small class="text-muted ml-2" id="jobsCount"></small>
                                    </div>
                                    <div>
                                        <button class="btn btn-light btn-sm mr-1" onclick="clearJobFilters()"><i class="fas fa-undo mr-1"></i>Clear</button>
                                        <select class="form-control form-control-sm d-inline-block mr-2" id="jobFilterStatus" style="width:130px;" onchange="renderJobs()">
                                            <option value="">All Status</option>
                                            <option value="OPEN">Open</option>
                                            <option value="CLOSED">Closed</option>
                                            <option value="DRAFT">Draft</option>
                                            <option value="SHORTLISTING">Shortlisting</option>
                                            <option value="INTERVIEWING">Interviewing</option>
                                            <option value="OFFER">Offer</option>
                                            <option value="FILLED">Filled</option>
                                            <option value="CANCELLED">Cancelled</option>
                                        </select>
                                        <button class="btn btn-outline-secondary btn-sm mr-1" onclick="loadJobs()"><i class="fas fa-sync-alt"></i></button>
                                        <button class="btn btn-primary btn-sm" onclick="showAddJob()"><i class="fas fa-plus mr-1"></i>Add Job</button>
                                    </div>
                                </div>
                                <div class="management-toolbar row mb-3">
                                    <div class="col-lg-4 col-md-6 form-group mb-lg-0">
                                        <label class="toolbar-label" for="jobSearch">Find a job</label>
                                        <input id="jobSearch" class="form-control form-control-sm" placeholder="Title, department or location" oninput="renderJobs()">
                                    </div>
                                    <div class="col-lg-2 col-md-3 form-group mb-lg-0">
                                        <label class="toolbar-label" for="jobFilterStaff">Staff type</label>
                                        <select id="jobFilterStaff" class="custom-select custom-select-sm" onchange="renderJobs()"><option value="">All</option><option value="ACADEMIC">Academic</option><option value="NON_ACADEMIC">Non-academic</option></select>
                                    </div>
                                    <div class="col-lg-2 col-md-3 form-group mb-lg-0">
                                        <label class="toolbar-label" for="jobFilterType">Job type</label>
                                        <select id="jobFilterType" class="custom-select custom-select-sm" onchange="renderJobs()"><option value="">All</option><option value="FULL_TIME">Full time</option><option value="PART_TIME">Part time</option><option value="CONTRACT">Contract</option><option value="TEMPORARY">Temporary</option></select>
                                    </div>
                                    <div class="col-lg-2 col-md-3 form-group mb-lg-0">
                                        <label class="toolbar-label" for="jobFilterExperience">Experience</label>
                                        <select id="jobFilterExperience" class="custom-select custom-select-sm" onchange="renderJobs()"><option value="">All</option><option value="ENTRY">Entry</option><option value="MID">Mid</option><option value="SENIOR">Senior</option><option value="EXECUTIVE">Executive</option></select>
                                    </div>
                                    <div class="col-lg-2 col-md-3 d-flex align-items-end">
                                        <small class="text-muted" id="jobsFilterSummary"></small>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover table-striped" id="jobsTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Title</th>
                                                <th>Department</th>
                                                <th>Staff Type</th>
                                                <th>Details</th>
                                                <th>Status</th>
                                                <th>Rank</th>
                                                <th width="160">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr><td colspan="8" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading jobs...</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            {{-- ── Access Control Tab ── --}}
                            <div class="mgmt-tab" id="tabAccess" style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-0 d-inline">Recruitment Access Control</h6>
                                        <small class="text-muted ml-2" id="accessCount"></small>
                                    </div>
                                    <div>
                                        <button class="btn btn-outline-secondary btn-sm mr-1" onclick="loadAccess()"><i class="fas fa-sync-alt"></i></button>
                                        <button class="btn btn-primary btn-sm" onclick="showAddAccess()"><i class="fas fa-plus mr-1"></i>Grant Access</button>
                                    </div>
                                </div>
                                <div class="alert alert-info mb-3" style="border-left:4px solid #17a2b8;">
                                    <small><i class="fas fa-info-circle mr-1"></i>Users with access can view the Recruitment page. Their visibility is limited to assigned <strong>Departments</strong> and <strong>Posts</strong>. Toggle below to control exporting and CV viewing.</small>
                                </div>
                                <div class="management-toolbar row mb-3">
                                    <div class="col-md-4 form-group mb-md-0">
                                        <label class="toolbar-label" for="accessSearch">Find a user</label>
                                        <input id="accessSearch" class="form-control form-control-sm" placeholder="Name or username" oninput="filterAccessTable()">
                                    </div>
                                    <div class="col-md-2 form-group mb-md-0">
                                        <label class="toolbar-label" for="accessStatusFilter">Access</label>
                                        <select id="accessStatusFilter" class="custom-select custom-select-sm" onchange="filterAccessTable()"><option value="">All</option><option value="allowed">Allowed</option><option value="blocked">Blocked</option></select>
                                    </div>
                                    <div class="col-md-2 form-group mb-md-0">
                                        <label class="toolbar-label" for="accessExportFilter">Export</label>
                                        <select id="accessExportFilter" class="custom-select custom-select-sm" onchange="filterAccessTable()"><option value="">All</option><option value="yes">Allowed</option><option value="no">Not allowed</option></select>
                                    </div>
                                    <div class="col-md-2 form-group mb-md-0">
                                        <label class="toolbar-label" for="accessCvFilter">CV access</label>
                                        <select id="accessCvFilter" class="custom-select custom-select-sm" onchange="filterAccessTable()"><option value="">All</option><option value="yes">Allowed</option><option value="no">Not allowed</option></select>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-light btn-sm" onclick="clearAccessFilters()"><i class="fas fa-undo mr-1"></i>Clear</button></div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover table-striped" id="accessTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>#</th>
                                                <th>User</th>
                                                <th>Access</th>
                                                <th>Departments</th>
                                                <th>Posts</th>
                                                <th>Export</th>
                                                <th>View CV</th>
                                                <th width="130">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($accessList ?? [] as $acc)
                                                <tr data-id="{{ $acc->id }}" data-depts="{{ $acc->departments ?? '[]' }}" data-posts="{{ $acc->posts ?? '[]' }}">
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        <strong>{{ $acc->name }}</strong>
                                                        <br><small class="text-muted">{{ $acc->username }}</small>
                                                    </td>
                                                    <td>
                                                        @if ($acc->can_access)
                                                            <span class="badge badge-success">Allowed</span>
                                                        @else
                                                            <span class="badge badge-secondary">Blocked</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @php $depts = json_decode($acc->departments ?? '[]', true) ?: []; @endphp
                                                        @if (count($depts) > 0)
                                                            <span class="badge badge-light">{{ count($depts) }}</span>
                                                            <small class="text-muted d-block" style="max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ implode(', ', array_slice($depts, 0, 2)) }}@if(count($depts) > 2)...@endif</small>
                                                        @else
                                                            <span class="badge badge-warning">All</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @php $posts = json_decode($acc->posts ?? '[]', true) ?: []; @endphp
                                                        @if (count($posts) > 0)
                                                            <span class="badge badge-light">{{ count($posts) }}</span>
                                                            <small class="text-muted d-block" style="max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ implode(', ', array_slice($posts, 0, 2)) }}@if(count($posts) > 2)...@endif</small>
                                                        @else
                                                            <span class="badge badge-warning">All</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($acc->can_export)
                                                            <span class="badge badge-success">Yes</span>
                                                        @else
                                                            <span class="badge badge-secondary">No</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($acc->can_view_cv)
                                                            <span class="badge badge-success">Yes</span>
                                                        @else
                                                            <span class="badge badge-secondary">No</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-outline-info btn-sm mr-1" onclick="editAccess('{{ $acc->id }}')" title="Edit"><i class="fas fa-edit"></i></button>
                                                        <button class="btn btn-outline-danger btn-sm" onclick="deleteAccess('{{ $acc->id }}')" title="Delete"><i class="fas fa-trash"></i></button>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="8" class="text-center text-muted py-4">No access rules yet. Click "Grant Access" to add a user.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const API_KEY = '{{ config("app.recruitment_api_key", env("RECRUITMENT_API_KEY")) }}';
const API_BASE = 'https://employee.umstad.online/api/management';

let sectionsCache = [];
let departmentsCache = [];
let jobsCache = [];

function escapeHtml(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function lineArray(value) {
    if (Array.isArray(value)) return value;
    return String(value || '').split(/\r?\n/).map(v => v.trim()).filter(Boolean);
}

// ── Tab Switching ──
function switchTab(tabId) {
    $('.mgmt-tab').hide();
    $('#' + tabId).show();
    $('#mgmtTabs .nav-link').removeClass('active');
    if (tabId === 'tabSections') $('#tab-sections-link').addClass('active');
    else if (tabId === 'tabDepartments') $('#tab-departments-link').addClass('active');
    else if (tabId === 'tabJobs') $('#tab-jobs-link').addClass('active');
    else if (tabId === 'tabAccess') $('#tab-access-link').addClass('active');
}

// ── API Helpers ──
function apiUrl(endpoint) {
    return API_BASE + '/' + endpoint + (endpoint.indexOf('?') !== -1 ? '&' : '?') + 'api_key=' + encodeURIComponent(API_KEY);
}
async function apiGet(endpoint) {
    try {
        const r = await fetch(apiUrl(endpoint), { headers: { 'X-API-Key': API_KEY, 'Accept': 'application/json' } });
        return await r.json();
    } catch(e) { console.error('API GET error:', e); return { success: false, message: 'Network error' }; }
}
async function apiPost(endpoint, data) {
    try {
        const r = await fetch(apiUrl(endpoint), { method: 'POST', headers: { 'X-API-Key': API_KEY, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
        return await r.json();
    } catch(e) { return { success: false, message: 'Network error' }; }
}
async function apiPut(endpoint, data) {
    try {
        const r = await fetch(apiUrl(endpoint), { method: 'PUT', headers: { 'X-API-Key': API_KEY, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
        return await r.json();
    } catch(e) { return { success: false, message: 'Network error' }; }
}
async function apiDelete(endpoint) {
    try {
        const r = await fetch(apiUrl(endpoint), { method: 'DELETE', headers: { 'X-API-Key': API_KEY, 'Accept': 'application/json' } });
        return await r.json();
    } catch(e) { return { success: false, message: 'Network error' }; }
}

// ══════════════════════════════════════════════
//                 SECTIONS
// ══════════════════════════════════════════════
async function loadSections() {
    $('#sectionsTable tbody').html('<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr>');
    const res = await apiGet('sections');
    if (!res.success) { $('#sectionsTable tbody').html('<tr><td colspan="5" class="text-center text-danger">Failed to load</td></tr>'); return; }
    sectionsCache = res.data;
    updateSectionFilter();
    renderSections();
}

function clearSectionFilters() {
    $('#sectionSearch').val('');
    $('#sectionTypeFilter').val('');
    renderSections();
}

function renderSections() {
    const search = ($('#sectionSearch').val() || '').toLowerCase().trim();
    const type = $('#sectionTypeFilter').val() || '';
    const records = sectionsCache.filter(s => {
        const matchesSearch = !search || String(s.name || '').toLowerCase().includes(search);
        const matchesType = !type || s.staff_type === type;
        return matchesSearch && matchesType;
    });
    $('#sectionsCount').text('(' + records.length + ' of ' + sectionsCache.length + ' records)');

    if (records.length === 0) {
        $('#sectionsTable tbody').html('<tr><td colspan="5" class="text-center text-muted py-4">No sections found. Click "Add Section" to create one.</td></tr>');
        return;
    }

    let html = '';
    records.forEach((s, i) => {
        const escapedName = escapeHtml(s.name).replace(/'/g, "\\'");
        html += '<tr>' +
            '<td>' + (i+1) + '</td>' +
            '<td><strong>' + escapeHtml(s.name) + '</strong></td>' +
            '<td><span class="badge badge-' + (s.staff_type==='ACADEMIC'?'primary':'info') + '">' + escapeHtml(s.staff_type.replace('_',' ')) + '</span></td>' +
            '<td><span class="badge badge-light">' + (s.departments_count || '-') + '</span></td>' +
            '<td>' +
                '<button class="btn btn-outline-info btn-sm mr-1" onclick="editSection(\'' + s.id + '\',\'' + escapedName + '\',\'' + s.staff_type + '\')" title="Edit"><i class="fas fa-edit"></i></button>' +
                '<button class="btn btn-outline-danger btn-sm" onclick="deleteSection(\'' + s.id + '\')" title="Delete"><i class="fas fa-trash"></i></button>' +
            '</td></tr>';
    });
    $('#sectionsTable tbody').html(html);
}

function updateSectionFilter() {
    let opts = '<option value="">All Sections</option>';
    sectionsCache.forEach(s => { opts += '<option value="' + escapeHtml(s.id) + '">' + escapeHtml(s.name) + '</option>'; });
    $('#deptFilterSection').html(opts);
}

function showAddSection() {
    Swal.fire({
        title: 'Add New Section',
        html: '<div class="text-left px-3">' +
            '<label class="small font-weight-bold">Section Name</label>' +
            '<input id="sName" class="form-control mb-3" placeholder="e.g. Faculty of Sciences">' +
            '<label class="small font-weight-bold">Staff Type</label>' +
            '<select id="sType" class="form-control"><option value="ACADEMIC">Academic</option><option value="NON_ACADEMIC">Non-Academic</option></select>' +
            '</div>',
        showCancelButton: true, confirmButtonText: '<i class="fas fa-plus mr-1"></i>Create', confirmButtonColor: '#4680ff',
        preConfirm: async () => {
            const name = document.getElementById('sName').value.trim();
            if (!name) { Swal.showValidationMessage('Section name is required'); return false; }
            const res = await apiPost('sections', { name, staff_type: document.getElementById('sType').value });
            if (!res.success) { Swal.showValidationMessage(res.message || 'Failed to create'); return false; }
            return res;
        }
    }).then(r => { if (r.isConfirmed) { loadSections(); Swal.fire({icon:'success',title:'Created!',text:'Section added successfully',timer:1500,showConfirmButton:false}); } });
}

function editSection(id, name, type) {
    Swal.fire({
        title: 'Edit Section',
        html: '<div class="text-left px-3">' +
            '<label class="small font-weight-bold">Section Name</label>' +
            '<input id="sName" class="form-control mb-3" value="' + name + '">' +
            '<label class="small font-weight-bold">Staff Type</label>' +
            '<select id="sType" class="form-control"><option value="ACADEMIC" ' + (type==='ACADEMIC'?'selected':'') + '>Academic</option><option value="NON_ACADEMIC" ' + (type==='NON_ACADEMIC'?'selected':'') + '>Non-Academic</option></select>' +
            '</div>',
        showCancelButton: true, confirmButtonText: '<i class="fas fa-save mr-1"></i>Update', confirmButtonColor: '#4680ff',
        preConfirm: async () => {
            const res = await apiPut('sections/' + id, { name: document.getElementById('sName').value.trim(), staff_type: document.getElementById('sType').value });
            if (!res.success) { Swal.showValidationMessage(res.message || 'Failed'); return false; }
            return res;
        }
    }).then(r => { if (r.isConfirmed) { loadSections(); Swal.fire({icon:'success',title:'Updated!',timer:1500,showConfirmButton:false}); } });
}

async function deleteSection(id) {
    const r = await Swal.fire({ title: 'Delete Section?', text: 'All departments under this section must be removed first.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: '<i class="fas fa-trash mr-1"></i>Delete' });
    if (r.isConfirmed) {
        const res = await apiDelete('sections/' + id);
        if (res.success) { loadSections(); Swal.fire({icon:'success',title:'Deleted!',timer:1500,showConfirmButton:false}); }
        else { Swal.fire('Cannot Delete', res.message || 'This section has departments. Remove them first.', 'error'); }
    }
}

// ══════════════════════════════════════════════
//                DEPARTMENTS
// ══════════════════════════════════════════════
async function loadDepartments() {
    $('#departmentsTable tbody').html('<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr>');
    const res = await apiGet('departments');
    if (!res.success) { $('#departmentsTable tbody').html('<tr><td colspan="5" class="text-center text-danger">Failed to load</td></tr>'); return; }
    departmentsCache = res.data;
    renderDepartments();
}

function clearDepartmentFilters() {
    $('#deptSearch').val('');
    $('#deptFilterSection').val('');
    renderDepartments();
}

function renderDepartments() {
    const search = ($('#deptSearch').val() || '').toLowerCase().trim();
    const sectionId = $('#deptFilterSection').val() || '';
    const records = departmentsCache.filter(d => {
        const sectionName = d.section ? d.section.name : '';
        const haystack = [d.name, d.location, sectionName].filter(Boolean).join(' ').toLowerCase();
        return (!search || haystack.includes(search)) && (!sectionId || d.section_id === sectionId);
    });
    $('#deptsCount').text('(' + records.length + ' of ' + departmentsCache.length + ' records)');

    if (records.length === 0) {
        $('#departmentsTable tbody').html('<tr><td colspan="5" class="text-center text-muted py-4">No departments found.</td></tr>');
        return;
    }

    let html = '';
    records.forEach((d, i) => {
        const sectionName = d.section ? d.section.name : 'N/A';
        const escapedName = escapeHtml(d.name).replace(/'/g, "\\'");
        const escapedLoc = escapeHtml(d.location).replace(/'/g, "\\'");
        html += '<tr>' +
            '<td>' + (i+1) + '</td>' +
            '<td><strong>' + escapeHtml(d.name) + '</strong></td>' +
            '<td><span class="text-muted">' + escapeHtml(sectionName) + '</span></td>' +
            '<td>' + escapeHtml(d.location) + '</td>' +
            '<td>' +
                '<button class="btn btn-outline-info btn-sm mr-1" onclick="editDepartment(\'' + d.id + '\',\'' + escapedName + '\',\'' + d.section_id + '\',\'' + escapedLoc + '\')" title="Edit"><i class="fas fa-edit"></i></button>' +
                '<button class="btn btn-outline-danger btn-sm" onclick="deleteDepartment(\'' + d.id + '\')" title="Delete"><i class="fas fa-trash"></i></button>' +
            '</td></tr>';
    });
    $('#departmentsTable tbody').html(html);
}

function getSectionOptions(selectedId) {
    return sectionsCache.map(function(s) {
        return '<option value="' + escapeHtml(s.id) + '" ' + (s.id===selectedId?'selected':'') + '>' + escapeHtml(s.name) + ' (' + escapeHtml(s.staff_type.replace('_',' ')) + ')</option>';
    }).join('');
}

function showAddDepartment() {
    Swal.fire({
        title: 'Add New Department',
        html: '<div class="text-left px-3">' +
            '<label class="small font-weight-bold">Department Name</label>' +
            '<input id="dName" class="form-control mb-3" placeholder="e.g. Computer Science">' +
            '<label class="small font-weight-bold">Section / Faculty</label>' +
            '<select id="dSection" class="form-control mb-3">' + getSectionOptions('') + '</select>' +
            '<label class="small font-weight-bold">Location</label>' +
            '<input id="dLocation" class="form-control" value="University of Maiduguri">' +
            '</div>',
        showCancelButton: true, confirmButtonText: '<i class="fas fa-plus mr-1"></i>Create', confirmButtonColor: '#4680ff',
        preConfirm: async () => {
            const name = document.getElementById('dName').value.trim();
            if (!name) { Swal.showValidationMessage('Department name is required'); return false; }
            const res = await apiPost('departments', { name, section_id: document.getElementById('dSection').value, location: document.getElementById('dLocation').value.trim() || 'University of Maiduguri' });
            if (!res.success) { Swal.showValidationMessage(res.message || 'Failed to create'); return false; }
            return res;
        }
    }).then(r => { if (r.isConfirmed) { loadDepartments(); Swal.fire({icon:'success',title:'Created!',text:'Department added',timer:1500,showConfirmButton:false}); } });
}

function editDepartment(id, name, sectionId, location) {
    Swal.fire({
        title: 'Edit Department',
        html: '<div class="text-left px-3">' +
            '<label class="small font-weight-bold">Department Name</label>' +
            '<input id="dName" class="form-control mb-3" value="' + name + '">' +
            '<label class="small font-weight-bold">Section / Faculty</label>' +
            '<select id="dSection" class="form-control mb-3">' + getSectionOptions(sectionId) + '</select>' +
            '<label class="small font-weight-bold">Location</label>' +
            '<input id="dLocation" class="form-control" value="' + location + '">' +
            '</div>',
        showCancelButton: true, confirmButtonText: '<i class="fas fa-save mr-1"></i>Update', confirmButtonColor: '#4680ff',
        preConfirm: async () => {
            const res = await apiPut('departments/' + id, { name: document.getElementById('dName').value.trim(), section_id: document.getElementById('dSection').value, location: document.getElementById('dLocation').value.trim() });
            if (!res.success) { Swal.showValidationMessage(res.message || 'Failed'); return false; }
            return res;
        }
    }).then(r => { if (r.isConfirmed) { loadDepartments(); Swal.fire({icon:'success',title:'Updated!',timer:1500,showConfirmButton:false}); } });
}

async function deleteDepartment(id) {
    const r = await Swal.fire({ title: 'Delete Department?', text: 'All jobs under this department must be removed first.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: '<i class="fas fa-trash mr-1"></i>Delete' });
    if (r.isConfirmed) {
        const res = await apiDelete('departments/' + id);
        if (res.success) { loadDepartments(); Swal.fire({icon:'success',title:'Deleted!',timer:1500,showConfirmButton:false}); }
        else { Swal.fire('Cannot Delete', res.message || 'This department has jobs. Remove them first.', 'error'); }
    }
}

// ══════════════════════════════════════════════
//                    JOBS
// ══════════════════════════════════════════════
async function loadJobs() {
    $('#jobsTable tbody').html('<tr><td colspan="8" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr>');
    const res = await apiGet('jobs');
    if (!res.success) { $('#jobsTable tbody').html('<tr><td colspan="8" class="text-center text-danger">Failed to load</td></tr>'); return; }
    jobsCache = res.data;
    populateBatchJobTitles();
    renderJobs();
}

function clearJobFilters() {
    $('#jobSearch, #jobFilterStatus, #jobFilterStaff, #jobFilterType, #jobFilterExperience').val('');
    renderJobs();
}

function renderJobs() {
    const search = ($('#jobSearch').val() || '').toLowerCase().trim();
    const status = $('#jobFilterStatus').val() || '';
    const staffType = $('#jobFilterStaff').val() || '';
    const jobType = $('#jobFilterType').val() || '';
    const experience = $('#jobFilterExperience').val() || '';
    const records = jobsCache.filter(j => {
        const dept = j.department ? j.department.name : '';
        const section = (j.department && j.department.section) ? j.department.section.name : '';
        const haystack = [j.title, dept, section, j.location, j.hiring_manager].filter(Boolean).join(' ').toLowerCase();
        return (!search || haystack.includes(search)) && (!status || j.status === status) &&
            (!staffType || j.staff_type === staffType) && (!jobType || j.job_type === jobType) &&
            (!experience || j.experience_level === experience);
    });
    $('#jobsCount').text('(' + records.length + ' of ' + jobsCache.length + ' records)');
    $('#jobsFilterSummary').text(records.length + ' matching ' + (records.length === 1 ? 'position' : 'positions'));

    if (records.length === 0) {
        $('#jobsTable tbody').html('<tr><td colspan="8" class="text-center text-muted management-empty">No jobs match these filters.</td></tr>');
        return;
    }

    const statusColors = { 'OPEN':'success','CLOSED':'danger','DRAFT':'secondary','FILLED':'primary','SHORTLISTING':'info','CANCELLED':'dark' };
    let html = '';
    records.forEach((j, i) => {
        const dept = j.department ? j.department.name : 'N/A';
        const section = (j.department && j.department.section) ? j.department.section.name : '';
        html += '<tr>' +
            '<td>' + (i+1) + '</td>' +
            '<td class="job-title-cell"><strong>' + escapeHtml(j.title) + '</strong><div class="job-meta">' + escapeHtml(j.location || '') + '</div></td>' +
            '<td>' + escapeHtml(dept) + (section ? '<br><small class="text-muted">' + escapeHtml(section) + '</small>' : '') + '</td>' +
            '<td><span class="badge badge-' + (j.staff_type==='ACADEMIC'?'primary':'info') + '">' + escapeHtml(String(j.staff_type || '').replace('_',' ')) + '</span></td>' +
            '<td><small class="text-muted">' + [j.job_type, j.experience_level].filter(Boolean).map(v => escapeHtml(String(v).replace('_',' '))).join(' · ') + '</small></td>' +
            '<td><span class="badge badge-' + (statusColors[j.status]||'secondary') + '">' + escapeHtml(j.status) + '</span></td>' +
            '<td><strong>' + j.rank_order + '</strong></td>' +
            '<td>' +
                '<button class="btn btn-outline-secondary btn-sm mr-1" onclick="showJobDetails(\'' + j.id + '\')" title="View details"><i class="fas fa-eye"></i></button>' +
                '<button class="btn btn-outline-info btn-sm mr-1" onclick="editJob(\'' + j.id + '\')" title="Edit"><i class="fas fa-edit"></i></button>' +
                '<button class="btn btn-outline-danger btn-sm" onclick="deleteJob(\'' + j.id + '\')" title="Delete"><i class="fas fa-trash"></i></button>' +
            '</td></tr>';
    });
    $('#jobsTable tbody').html(html);
}

function getDeptOptions(selectedId) {
    return departmentsCache.map(function(d) {
        const sec = d.section ? ' (' + d.section.name + ')' : '';
        return '<option value="' + escapeHtml(d.id) + '" ' + (d.id===selectedId?'selected':'') + '>' + escapeHtml(d.name + sec) + '</option>';
    }).join('');
}

function populateBatchJobTitles() {
    const titles = [...new Set(jobsCache.map(j => j.title))].sort();
    let opts = '<option value="">Select Job Title...</option>';
    titles.forEach(t => {
        const count = jobsCache.filter(j => j.title === t).length;
        opts += '<option value="' + t + '">' + t + ' (' + count + ' jobs)</option>';
    });
    $('#batchJobTitle').html(opts);
}

async function batchUpdateRank() {
    const title = $('#batchJobTitle').val();
    const rank = parseInt($('#batchRankOrder').val());

    if (!title) { Swal.fire('Error','Please select a job title','error'); return; }
    if (!rank || rank < 1 || rank > 99) { Swal.fire('Error','Please enter a valid rank (1-99)','error'); return; }

    const r = await Swal.fire({
        title: 'Batch Update Rank Order?',
        text: 'Update all ' + jobsCache.filter(j => j.title === title).length + ' jobs with title "' + title + '" to rank ' + rank,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#17a2b8',
        confirmButtonText: '<i class="fas fa-check mr-1"></i>Update All'
    });

    if (r.isConfirmed) {
        const res = await apiPost('jobs/batch-rank', { title, rank_order: rank });
        if (res.success) {
            loadJobs();
            Swal.fire({icon:'success',title:res.message,timer:2000,showConfirmButton:false});
            $('#batchJobTitle').val('');
            $('#batchRankOrder').val('');
        } else {
            Swal.fire('Error', res.message || 'Failed to update', 'error');
        }
    }
}

function jobDate(value) {
    return value ? String(value).slice(0, 10) : '';
}

function jobEditorHtml(job) {
    job = job || {};
    const option = (value, label) => '<option value="' + value + '" ' + (job[value === 'FULL_TIME' || value === 'PART_TIME' || value === 'CONTRACT' || value === 'TEMPORARY' ? 'job_type' : value === 'ENTRY' || value === 'MID' || value === 'SENIOR' || value === 'EXECUTIVE' ? 'experience_level' : value === 'ACADEMIC' || value === 'NON_ACADEMIC' ? 'staff_type' : 'status'] === value ? 'selected' : '') + '>' + label + '</option>';
    const statusOptions = ['DRAFT','OPEN','CLOSED','SHORTLISTING','INTERVIEWING','OFFER','FILLED','CANCELLED'].map(v => option(v, v.replace('_',' '))).join('');
    return '<div class="job-editor text-left">' +
        '<div class="alert alert-light border small mb-3"><i class="fas fa-circle-info mr-1"></i>Complete the public-facing information here. Use one item per line for lists.</div>' +
        '<div class="row"><div class="col-md-8"><label class="small font-weight-bold">Job title <span class="text-danger">*</span></label><input id="jTitle" class="form-control mb-3" value="' + escapeHtml(job.title || '') + '" placeholder="e.g. Assistant Lecturer"></div>' +
        '<div class="col-md-4"><label class="small font-weight-bold">Department <span class="text-danger">*</span></label><select id="jDept" class="form-control mb-3">' + getDeptOptions(job.department_id || '') + '</select></div></div>' +
        '<div class="row"><div class="col-md-4"><label class="small font-weight-bold">Staff type</label><select id="jStaff" class="form-control mb-3"><option value="ACADEMIC" ' + (job.staff_type === 'ACADEMIC' ? 'selected' : '') + '>Academic</option><option value="NON_ACADEMIC" ' + (job.staff_type === 'NON_ACADEMIC' ? 'selected' : '') + '>Non-academic</option></select></div>' +
        '<div class="col-md-4"><label class="small font-weight-bold">Job type</label><select id="jJobType" class="form-control mb-3">' + ['FULL_TIME','PART_TIME','CONTRACT','TEMPORARY'].map(v => '<option value="' + v + '" ' + (job.job_type === v ? 'selected' : '') + '>' + v.replace('_',' ') + '</option>').join('') + '</select></div>' +
        '<div class="col-md-4"><label class="small font-weight-bold">Experience level</label><select id="jExperience" class="form-control mb-3">' + ['ENTRY','MID','SENIOR','EXECUTIVE'].map(v => '<option value="' + v + '" ' + (job.experience_level === v ? 'selected' : '') + '>' + v + '</option>').join('') + '</select></div></div>' +
        '<div class="row"><div class="col-md-6"><label class="small font-weight-bold">Status</label><select id="jStatus" class="form-control mb-3">' + statusOptions + '</select></div>' +
        '<div class="col-md-3"><label class="small font-weight-bold">Rank order</label><input id="jRank" class="form-control mb-3" type="number" min="1" max="99" value="' + (job.rank_order || 99) + '"></div>' +
        '<div class="col-md-3"><label class="small font-weight-bold">Location</label><input id="jLocation" class="form-control mb-3" value="' + escapeHtml(job.location || 'University of Maiduguri') + '"></div></div>' +
        '<div class="row"><div class="col-md-6"><label class="small font-weight-bold d-block">Publishing flags</label><label class="mr-3"><input id="jRemote" type="checkbox" ' + (job.is_remote ? 'checked' : '') + '> Remote</label><label><input id="jUrgent" type="checkbox" ' + (job.is_urgent ? 'checked' : '') + '> Urgent</label></div><div class="col-md-6"><label class="small font-weight-bold">Tags</label><input id="jTags" class="form-control mb-3" value="' + escapeHtml(lineArray(job.tags).join(', ')) + '" placeholder="e.g. teaching, research"></div></div>' +
        '<label class="small font-weight-bold">Role overview</label><textarea id="jDescription" class="form-control mb-1" placeholder="Explain the opportunity to applicants">' + escapeHtml(job.description || '') + '</textarea><div class="editor-help">This is shown as the Role Overview on the application form.</div>' +
        '<div class="row"><div class="col-md-6"><label class="small font-weight-bold">Responsibilities</label><textarea id="jResponsibilities" class="form-control mb-1" placeholder="Teach assigned courses&#10;Supervise students">' + escapeHtml(lineArray(job.responsibilities).join('\n')) + '</textarea><div class="editor-help">One responsibility per line.</div></div>' +
        '<div class="col-md-6"><label class="small font-weight-bold">Requirements</label><textarea id="jRequirements" class="form-control mb-1" placeholder="Minimum academic qualification&#10;Relevant experience">' + escapeHtml(lineArray(job.requirements).join('\n')) + '</textarea><div class="editor-help">One requirement per line.</div></div></div>' +
        '<div class="row"><div class="col-md-6"><label class="small font-weight-bold">Qualifications</label><textarea id="jQualifications" class="form-control mb-1" placeholder="PhD in the relevant field">' + escapeHtml(lineArray(job.qualifications).join('\n')) + '</textarea><div class="editor-help">One qualification per line.</div></div>' +
        '<div class="col-md-6"><label class="small font-weight-bold">Benefits</label><textarea id="jBenefits" class="form-control mb-1" placeholder="Competitive salary&#10;Professional development">' + escapeHtml(lineArray(job.benefits).join('\n')) + '</textarea><div class="editor-help">One benefit per line.</div></div></div>' +
        '<div class="row"><div class="col-md-4"><label class="small font-weight-bold">Posted date</label><input id="jPostedDate" class="form-control mb-3" type="date" value="' + jobDate(job.posted_date) + '"></div>' +
        '<div class="col-md-4"><label class="small font-weight-bold">Application deadline</label><input id="jDeadline" class="form-control mb-3" type="date" value="' + jobDate(job.application_deadline) + '"></div>' +
        '<div class="col-md-4"><label class="small font-weight-bold">Closed date</label><input id="jClosedDate" class="form-control mb-3" type="date" value="' + jobDate(job.closed_date) + '"></div></div>' +
        '<div class="row"><div class="col-md-6"><label class="small font-weight-bold">Hiring manager</label><input id="jManager" class="form-control mb-3" value="' + escapeHtml(job.hiring_manager || '') + '"></div>' +
        '<div class="col-md-6"><label class="small font-weight-bold">Manager email</label><input id="jManagerEmail" class="form-control mb-3" type="email" value="' + escapeHtml(job.hiring_manager_email || '') + '"></div></div>' +
        '</div>';
}

function jobPayloadFromEditor() {
    const payload = {
        title: document.getElementById('jTitle').value.trim(),
        department_id: document.getElementById('jDept').value,
        staff_type: document.getElementById('jStaff').value,
        job_type: document.getElementById('jJobType').value,
        experience_level: document.getElementById('jExperience').value,
        status: document.getElementById('jStatus').value,
        location: document.getElementById('jLocation').value.trim() || 'University of Maiduguri',
        description: document.getElementById('jDescription').value.trim(),
        responsibilities: lineArray(document.getElementById('jResponsibilities').value),
        requirements: lineArray(document.getElementById('jRequirements').value),
        qualifications: lineArray(document.getElementById('jQualifications').value),
        benefits: lineArray(document.getElementById('jBenefits').value),
        rank_order: parseInt(document.getElementById('jRank').value, 10) || 99,
        is_remote: document.getElementById('jRemote').checked,
        is_urgent: document.getElementById('jUrgent').checked,
        tags: String(document.getElementById('jTags').value || '').split(',').map(v => v.trim()).filter(Boolean)
    };
    const manager = document.getElementById('jManager').value.trim();
    const managerEmail = document.getElementById('jManagerEmail').value.trim();
    payload.hiring_manager = manager || null;
    payload.hiring_manager_email = managerEmail || null;
    ['jPostedDate','jDeadline','jClosedDate'].forEach((id, index) => {
        const value = document.getElementById(id).value;
        payload[['posted_date','application_deadline','closed_date'][index]] = value || null;
    });
    return payload;
}

function openJobEditor(job, editingId) {
    const editing = Boolean(editingId);
    Swal.fire({
        title: editing ? 'Edit job / position' : 'Add job / position',
        width: '800px',
        html: jobEditorHtml(job),
        showCancelButton: true,
        confirmButtonText: editing ? '<i class="fas fa-save mr-1"></i>Save all changes' : '<i class="fas fa-plus mr-1"></i>Create position',
        confirmButtonColor: '#4680ff',
        focusConfirm: false,
        preConfirm: async () => {
            const payload = jobPayloadFromEditor();
            if (!payload.title) { Swal.showValidationMessage('Job title is required'); return false; }
            if (!payload.department_id) { Swal.showValidationMessage('Select a department'); return false; }
            const res = editing ? await apiPut('jobs/' + editingId, payload) : await apiPost('jobs', payload);
            if (!res.success) { Swal.showValidationMessage(res.message || 'Could not save this position'); return false; }
            return res;
        }
    }).then(r => {
        if (r.isConfirmed) {
            loadJobs();
            Swal.fire({icon:'success',title: editing ? 'Job updated' : 'Job created',text:'All public-facing details were saved.',timer:1800,showConfirmButton:false});
        }
    });
}

function showAddJob() { openJobEditor({}, null); }

async function editJob(id) {
    const job = jobsCache.find(j => j.id === id);
    if (!job) { Swal.fire('Error','Job not found','error'); return; }
    openJobEditor(job, id);
}

function showJobDetails(id) {
    const job = jobsCache.find(j => j.id === id);
    if (!job) return;
    const list = value => lineArray(value).length ? '<ul class="pl-3 mb-0">' + lineArray(value).map(v => '<li>' + escapeHtml(v) + '</li>').join('') + '</ul>' : '<span class="text-muted">Not specified</span>';
    const dept = job.department ? job.department.name : 'Not assigned';
    Swal.fire({
        titleText: job.title, width: '760px', confirmButtonText: 'Close', confirmButtonColor: '#4680ff',
        html: '<div class="text-left"><div class="row mb-3"><div class="col-md-6"><strong>Department</strong><br>' + escapeHtml(dept) + '</div><div class="col-md-3"><strong>Status</strong><br>' + escapeHtml(job.status || '') + '</div><div class="col-md-3"><strong>Rank</strong><br>' + escapeHtml(job.rank_order || '') + '</div></div>' +
            '<div class="row mb-3"><div class="col-md-3"><strong>Staff type</strong><br>' + escapeHtml((job.staff_type || '').replace('_',' ')) + '</div><div class="col-md-3"><strong>Job type</strong><br>' + escapeHtml((job.job_type || '').replace('_',' ')) + '</div><div class="col-md-3"><strong>Experience</strong><br>' + escapeHtml(job.experience_level || '') + '</div><div class="col-md-3"><strong>Flags</strong><br>' + (job.is_urgent ? '<span class="badge badge-warning">Urgent</span> ' : '') + (job.is_remote ? '<span class="badge badge-info">Remote</span>' : '<span class="text-muted">Standard</span>') + '</div></div>' +
            '<hr><strong>Role overview</strong><p>' + escapeHtml(job.description || 'Not specified') + '</p>' +
            '<div class="row"><div class="col-md-6"><strong>Responsibilities</strong>' + list(job.responsibilities) + '</div><div class="col-md-6"><strong>Requirements</strong>' + list(job.requirements) + '</div></div><hr>' +
            '<div class="row"><div class="col-md-6"><strong>Qualifications</strong>' + list(job.qualifications) + '</div><div class="col-md-6"><strong>Benefits</strong>' + list(job.benefits) + '</div></div>' +
            '<hr><div class="small text-muted">' + [job.location, job.hiring_manager, job.hiring_manager_email, job.application_deadline ? 'Deadline: ' + jobDate(job.application_deadline) : '', lineArray(job.tags).length ? 'Tags: ' + lineArray(job.tags).join(', ') : ''].filter(Boolean).map(escapeHtml).join(' / ') + '</div></div>'
    });
}

async function deleteJob(id) {
    const r = await Swal.fire({ title: 'Delete Job?', text: 'Jobs with existing applications cannot be deleted.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: '<i class="fas fa-trash mr-1"></i>Delete' });
    if (r.isConfirmed) {
        const res = await apiDelete('jobs/' + id);
        if (res.success) { loadJobs(); Swal.fire({icon:'success',title:'Deleted!',timer:1500,showConfirmButton:false}); }
        else { Swal.fire('Cannot Delete', res.message || 'This job has applications and cannot be removed.', 'error'); }
    }
}

// ══════════════════════════════════════════════
//                ACCESS CONTROL
// ══════════════════════════════════════════════
let accessDepts = [];
let accessPosts = [];

function loadAccess() {
    location.reload();
}

function clearAccessFilters() {
    $('#accessSearch, #accessStatusFilter, #accessExportFilter, #accessCvFilter').val('');
    filterAccessTable();
}

function filterAccessTable() {
    const search = ($('#accessSearch').val() || '').toLowerCase().trim();
    const access = $('#accessStatusFilter').val() || '';
    const exportValue = $('#accessExportFilter').val() || '';
    const cv = $('#accessCvFilter').val() || '';
    let visible = 0;
    $('#accessTable tbody tr[data-id]').each(function() {
        const $row = $(this);
        const text = $row.children().eq(1).text().toLowerCase();
        const accessAllowed = $row.children().eq(2).text().toLowerCase().includes('allowed');
        const exportAllowed = $row.children().eq(5).text().toLowerCase().includes('yes');
        const cvAllowed = $row.children().eq(6).text().toLowerCase().includes('yes');
        const matches = (!search || text.includes(search)) && (!access || (access === 'allowed' ? accessAllowed : !accessAllowed)) &&
            (!exportValue || (exportValue === 'yes' ? exportAllowed : !exportAllowed)) &&
            (!cv || (cv === 'yes' ? cvAllowed : !cvAllowed));
        $row.toggle(matches);
        if (matches) visible++;
    });
    const total = $('#accessTable tbody tr[data-id]').length;
    $('#accessNoMatch').remove();
    if (total > 0 && visible === 0) {
        $('#accessTable tbody').append('<tr id="accessNoMatch"><td colspan="8" class="text-center text-muted management-empty">No access rules match these filters.</td></tr>');
    }
    $('#accessCount').text('(' + visible + ' of ' + total + ' records)');
}

function accessToggleHtml(id, checked, label) {
    return '<label class="switch mb-0"><input type="checkbox" id="' + id + '"' + (checked ? ' checked' : '') + '><span class="slider round"></span></label>' +
           '<small class="text-muted ml-2">' + label + '</small>';
}

async function fetchJson(url, timeout = 15000) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeout);
    try {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' }, signal: controller.signal });
        return await res.json();
    } finally {
        clearTimeout(timer);
    }
}

async function loadAccessOptions() {
    try {
        const [dRes, pRes] = await Promise.all([
            fetchJson('{{ url("/recruitment/access/departments") }}'),
            fetchJson('{{ url("/recruitment/access/posts") }}')
        ]);
        accessDepts = (dRes.data || []);
        accessPosts = (pRes.data || []);
    } catch(e) {
        console.error('Failed to load depts/posts:', e);
        accessDepts = [];
        accessPosts = [];
    }
}

function accessDeptOptions(selected) {
    if (!accessDepts.length) return '<option value="">No departments loaded</option>';
    return accessDepts.map(d => {
        const sel = (selected || []).indexOf(d) !== -1 ? ' selected' : '';
        return '<option value="' + d.replace(/"/g, '&quot;') + '"' + sel + '>' + d + '</option>';
    }).join('');
}

function accessPostOptions(selected) {
    if (!accessPosts.length) return '<option value="">No posts loaded</option>';
    return accessPosts.map(p => {
        const sel = (selected || []).indexOf(p) !== -1 ? ' selected' : '';
        return '<option value="' + p.replace(/"/g, '&quot;') + '"' + sel + '>' + p + '</option>';
    }).join('');
}

function initAccessUserSelect($el, preselected) {
    if (typeof jQuery === 'undefined' || typeof $.fn.select2 === 'undefined') {
        return;
    }
    $el.select2({
        placeholder: 'Search by name or username...',
        allowClear: true,
        width: '100%',
        ajax: {
            url: '{{ url("/recruitment/access/users") }}',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return { q: params.term || '' };
            },
            processResults: function(data) {
                return {
                    results: (data.data || []).map(function(u) {
                        return { id: u.username, text: u.name + ' (' + u.username + ')' };
                    })
                };
            }
        }
    });
    if (preselected) {
        $el.append('<option value="' + preselected.username + '" selected>' + preselected.name + ' (' + preselected.username + ')</option>');
        $el.trigger('change');
    }
}

async function showAddAccess() {
    let deptsOptions = '<option value="">Loading...</option>';
    let postsOptions = '<option value="">Loading...</option>';

    // Open modal immediately, populate asynchronously
    Swal.fire({
        title: 'Grant Recruitment Access',
        width: '700px',
        html:
            '<div class="text-left px-2">' +
                '<label class="small font-weight-bold">Select User</label>' +
                '<select id="accUser" class="form-control mb-3"></select>' +
                '<label class="small font-weight-bold">Permissions</label>' +
                '<div class="border rounded p-3 mb-3">' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' + accessToggleHtml('accAccess', true, 'Can Access Recruitment Page') + '</div>' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' + accessToggleHtml('accExport', false, 'Can Export (PDF / CSV)') + '</div>' +
                    '<div class="d-flex justify-content-between align-items-center">' + accessToggleHtml('accCv', false, 'Can View Applicant CV') + '</div>' +
                '</div>' +
                '<div class="row">' +
                    '<div class="col-md-6">' +
                        '<label class="small font-weight-bold">Assigned Departments <small class="text-muted">(empty = all)</small></label>' +
                        '<select id="accDepts" class="form-control form-control-sm" multiple size="6">' + deptsOptions + '</select>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<label class="small font-weight-bold">Assigned Posts <small class="text-muted">(empty = all)</small></label>' +
                        '<select id="accPosts" class="form-control form-control-sm" multiple size="6">' + postsOptions + '</select>' +
                    '</div>' +
                '</div>' +
            '</div>',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-save mr-1"></i>Grant Access',
        confirmButtonColor: '#4680ff',
        didOpen: async () => {
            initAccessUserSelect($('#accUser'));
            try {
                await loadAccessOptions();
                const dSel = document.getElementById('accDepts');
                const pSel = document.getElementById('accPosts');
                if (dSel) dSel.innerHTML = accessDeptOptions([]);
                if (pSel) pSel.innerHTML = accessPostOptions([]);
            } catch (e) { console.error('Failed to load options:', e); }
        },
        preConfirm: async () => {
            const username = document.getElementById('accUser').value;
            if (!username) { Swal.showValidationMessage('Please select a user'); return false; }
            const depts = Array.from(document.getElementById('accDepts').selectedOptions).map(o => o.value);
            const posts = Array.from(document.getElementById('accPosts').selectedOptions).map(o => o.value);
            const res = await fetch('{{ url("/recruitment/access/store") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    username,
                    can_access: document.getElementById('accAccess').checked,
                    can_export: document.getElementById('accExport').checked,
                    can_view_cv: document.getElementById('accCv').checked,
                    departments: depts,
                    posts: posts
                })
            }).then(r => r.json());
            if (!res.success) { Swal.showValidationMessage(res.message || 'Failed to save'); return false; }
            return res;
        }
    }).then(r => { if (r.isConfirmed) { loadAccess(); Swal.fire({icon:'success',title:'Granted!',text:r.value.message,timer:1500,showConfirmButton:false}); } });
}

async function editAccess(id) {
    const row = document.querySelector('#accessTable tr[data-id="' + id + '"]');
    if (!row) return;
    const name = row.children[1].innerText.trim().split('\n')[0];
    const username = row.children[1].innerText.trim().split('\n')[1].trim();
    const depts = row.children[3].textContent.trim() === 'All' ? [] : (row.getAttribute('data-depts') ? JSON.parse(row.getAttribute('data-depts')) : []);
    const posts = row.children[4].textContent.trim() === 'All' ? [] : (row.getAttribute('data-posts') ? JSON.parse(row.getAttribute('data-posts')) : []);
    const canAccess = row.querySelector('.badge-success') && row.children[2].textContent.includes('Allowed');
    const canExport = row.children[5].textContent.includes('Yes');
    const canCv = row.children[6].textContent.includes('Yes');

    // Open modal immediately; refresh options in the background
    Swal.fire({
        title: 'Edit Access - ' + name,
        width: '700px',
        html:
            '<div class="text-left px-2">' +
                '<p class="mb-3"><strong>User:</strong> ' + name + ' (' + username + ')</p>' +
                '<div class="border rounded p-3 mb-3">' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' + accessToggleHtml('accAccess', canAccess, 'Can Access Recruitment Page') + '</div>' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' + accessToggleHtml('accExport', canExport, 'Can Export (PDF / CSV)') + '</div>' +
                    '<div class="d-flex justify-content-between align-items-center">' + accessToggleHtml('accCv', canCv, 'Can View Applicant CV') + '</div>' +
                '</div>' +
                '<div class="row">' +
                    '<div class="col-md-6">' +
                        '<label class="small font-weight-bold">Assigned Departments <small class="text-muted">(empty = all)</small></label>' +
                        '<select id="accDepts" class="form-control form-control-sm" multiple size="6"><option value="">Loading...</option></select>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<label class="small font-weight-bold">Assigned Posts <small class="text-muted">(empty = all)</small></label>' +
                        '<select id="accPosts" class="form-control form-control-sm" multiple size="6"><option value="">Loading...</option></select>' +
                    '</div>' +
                '</div>' +
            '</div>',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-save mr-1"></i>Update',
        confirmButtonColor: '#4680ff',
        didOpen: async () => {
            try {
                await loadAccessOptions();
                const dSel = document.getElementById('accDepts');
                const pSel = document.getElementById('accPosts');
                if (dSel) dSel.innerHTML = accessDeptOptions(depts);
                if (pSel) pSel.innerHTML = accessPostOptions(posts);
            } catch (e) { console.error('Failed to load depts/posts:', e); }
        },
        preConfirm: async () => {
            const deptsArr = Array.from(document.getElementById('accDepts').selectedOptions).map(o => o.value);
            const postsArr = Array.from(document.getElementById('accPosts').selectedOptions).map(o => o.value);
            const res = await fetch('{{ url("/recruitment/access/update") }}/' + id, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    can_access: document.getElementById('accAccess').checked,
                    can_export: document.getElementById('accExport').checked,
                    can_view_cv: document.getElementById('accCv').checked,
                    departments: deptsArr,
                    posts: postsArr
                })
            }).then(r => r.json());
            if (!res.success) { Swal.showValidationMessage(res.message || 'Failed to update'); return false; }
            return res;
        }
    }).then(r => { if (r.isConfirmed) { loadAccess(); Swal.fire({icon:'success',title:'Updated!',timer:1500,showConfirmButton:false}); } });
}

async function deleteAccess(id) {
    const r = await Swal.fire({ title: 'Remove Access?', text: 'This user will lose access to the recruitment page.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: '<i class="fas fa-trash mr-1"></i>Remove' });
    if (r.isConfirmed) {
        const res = await fetch('{{ url("/recruitment/access/delete") }}/' + id, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        }).then(r => r.json());
        if (res.success) { loadAccess(); Swal.fire({icon:'success',title:'Removed!',timer:1500,showConfirmButton:false}); }
        else { Swal.fire('Error', res.message || 'Failed to remove', 'error'); }
    }
}

// ══════════════════════════════════════════════
//                    INIT
// ══════════════════════════════════════════════
$(document).ready(function() {
    loadSections();
    loadDepartments();
    loadJobs();
    filterAccessTable();
});
</script>
