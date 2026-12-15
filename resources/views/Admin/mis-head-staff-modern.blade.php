@php
    $staffList = collect($misStaff ?? []);
    $supportCount = (int) ($misSupportCount ?? $staffList->filter(fn ($member) => strtoupper(trim((string) ($member->appointment ?? ''))) === 'MIS SUPPORT')->count());
    $availableCount = (int) ($misAvailableCount ?? $staffList->filter(fn ($member) => in_array(strtoupper(trim((string) ($member->appointment ?? ''))), ['', 'STAFF'], true))->count());
@endphp

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<div class="main-body mis-staff-page" id="misSupportWorkspace">
    <div class="mis-staff-wrap">
        <header class="ms-hero">
            <div class="ms-hero-copy">
                <span class="ms-kicker"><i class="fas fa-users-cog"></i> Management Information Services</span>
                <h1>MIS unit staff</h1>
                <p>Review your unit staff and assign MIS Support responsibilities.</p>
                <div class="ms-hero-meta"><span><i class="fas fa-building"></i>{{ $misUnitName ?? 'MIS unit' }}</span><span><i class="fas fa-shield-alt"></i>MIS Head access</span></div>
            </div>
            <div class="ms-hero-actions">
                <a class="ms-btn ms-btn-light" href="{{ url('/dash') }}"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a class="ms-btn ms-btn-outline" href="{{ url('/student id card') }}"><i class="fas fa-id-card"></i> Card centre</a>
            </div>
        </header>

        @if (session('success'))
            <div class="ms-alert ms-alert-success"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
        @elseif (session('error'))
            <div class="ms-alert ms-alert-error"><i class="fas fa-exclamation-circle"></i><span>{{ session('error') }}</span></div>
        @endif

        <section class="ms-stats" aria-label="MIS Support summary">
            <article class="ms-stat ms-stat-blue"><span class="ms-stat-icon"><i class="fas fa-users"></i></span><div><strong id="msTotalCount">{{ $staffList->count() }}</strong><span>Active unit staff</span></div></article>
            <article class="ms-stat ms-stat-green"><span class="ms-stat-icon"><i class="fas fa-user-check"></i></span><div><strong id="msSupportCount">{{ $supportCount }}</strong><span>MIS Support assigned</span></div></article>
            <article class="ms-stat ms-stat-amber"><span class="ms-stat-icon"><i class="fas fa-user-plus"></i></span><div><strong id="msAvailableCount">{{ $availableCount }}</strong><span>Available to assign</span></div></article>
            <article class="ms-stat ms-stat-slate"><span class="ms-stat-icon"><i class="fas fa-layer-group"></i></span><div><strong id="msVisibleCount">{{ $staffList->count() }}</strong><span>Showing in this view</span></div></article>
        </section>

        <section class="ms-panel">
            <div class="ms-panel-head">
                <div><span class="ms-section-label">Staff directory</span><h2>Assign MIS Support</h2><p>Several staff members can hold MIS Support at the same time. Existing responsibilities remain protected.</p></div>
                <div class="ms-panel-tools"><button type="button" class="ms-filter-toggle" id="msToggleFilters" aria-expanded="false"><i class="fas fa-sliders-h"></i> Show filters</button><span class="ms-unit-chip"><i class="fas fa-building"></i> Unit 35</span></div>
            </div>

            <div class="ms-filter-box" id="msFilterBox" aria-label="Filter unit staff" hidden>
                <div class="ms-filter-title"><span><i class="fas fa-sliders-h"></i> Find a staff member</span><button type="button" class="ms-reset" id="msResetFilters">Reset filters</button></div>
                <div class="ms-filter-grid">
                    <label class="ms-field ms-field-search"><span>Search</span><div class="ms-input-wrap"><i class="fas fa-search"></i><input id="msSearch" type="search" placeholder="Name or staff number" autocomplete="off"></div></label>
                    <label class="ms-field"><span>Responsibility</span><select id="msResponsibility"><option value="all">All responsibilities</option><option value="available">Available to assign</option><option value="support">MIS Support</option><option value="other">Other responsibility</option></select></label>
                    <label class="ms-field"><span>Staff category</span><select id="msCategory"><option value="all">All categories</option>@foreach($staffList->pluck('staff_category')->filter()->map(fn ($value) => trim((string) $value))->unique()->sort() as $category)<option value="{{ strtolower($category) }}">{{ $category }}</option>@endforeach</select></label>
                </div>
            </div>

            <div class="ms-bulk-bar">
                <div><strong><span id="msSelectedCount">0</span> selected</strong><small>Select available staff for assignment or current MIS Support staff for removal.</small></div>
                <div class="ms-bulk-actions">
                    <form method="POST" action="{{ route('mis-head.staff.bulk-assign') }}" class="ms-bulk-form" data-bulk-kind="available" data-confirm="Assign all selected available staff as MIS Support?"><input type="hidden" name="_token" value="{{ csrf_token() }}"><div class="ms-bulk-inputs"></div><button type="submit" class="ms-btn ms-btn-bulk-assign" id="msBulkAssign" disabled><i class="fas fa-user-check"></i> Assign selected</button></form>
                    <form method="POST" action="{{ route('mis-head.staff.bulk-remove') }}" class="ms-bulk-form" data-bulk-kind="support" data-confirm="Remove MIS Support from all selected staff members?"><input type="hidden" name="_token" value="{{ csrf_token() }}"><div class="ms-bulk-inputs"></div><button type="submit" class="ms-btn ms-btn-bulk-remove" id="msBulkRemove" disabled><i class="fas fa-user-minus"></i> Remove selected</button></form>
                </div>
            </div>

            <div class="ms-table-head"><div><strong><span id="msResultLabel">{{ $staffList->count() }}</span> staff member(s)</strong><small>Only active staff in this MIS unit are shown.</small></div><span class="ms-live"><i class="fas fa-circle"></i> Live unit list</span></div>
            <div class="ms-table-wrap">
                <table class="ms-table">
                    <thead><tr><th class="ms-select-col"><input type="checkbox" id="msSelectAll" aria-label="Select eligible staff"></th><th>Staff member</th><th>Responsibility</th><th>Category</th><th>Contact</th><th class="ms-action-col">Action</th></tr></thead>
                    <tbody id="msRows">
                        @forelse($staffList as $staff)
                            @php
                                $appointment = strtoupper(trim((string) ($staff->appointment ?? '')));
                                $isSupport = $appointment === 'MIS SUPPORT';
                                $isAvailable = in_array($appointment, ['', 'STAFF'], true);
                                $category = trim((string) ($staff->staff_category ?? ''));
                                $searchText = strtolower(trim(($staff->name ?? '') . ' ' . ($staff->username ?? '') . ' ' . ($staff->designation ?? '') . ' ' . $category));
                            @endphp
                            <tr class="ms-row" data-search="{{ $searchText }}" data-responsibility="{{ $isSupport ? 'support' : ($isAvailable ? 'available' : 'other') }}" data-category="{{ strtolower($category) }}">
                                <td data-label="Select" class="ms-select-col">@if($isSupport || $isAvailable)<input type="checkbox" class="ms-row-check" value="{{ $staff->id }}" data-kind="{{ $isSupport ? 'support' : 'available' }}" aria-label="Select {{ $staff->name ?: $staff->username }}">@else<span class="ms-check-disabled"><i class="fas fa-lock"></i></span>@endif</td>
                                <td data-label="Staff member"><div class="ms-person"><span class="ms-avatar">@if (!empty($staff->picture))<img src="{{ asset('storage/picture/' . $staff->picture) }}" alt="">@else<i class="fas fa-user"></i>@endif</span><span><strong>{{ $staff->name ?: 'Unnamed staff member' }}</strong><small>{{ $staff->username ?: 'No staff number' }}@if($staff->designation)<em>{{ $staff->designation }}</em>@endif</small></span></div></td>
                                <td data-label="Responsibility">@if($isSupport)<span class="ms-status ms-status-support"><i class="fas fa-check"></i> MIS Support</span>@elseif($isAvailable)<span class="ms-status ms-status-available"><i class="fas fa-circle"></i> Available</span>@else<span class="ms-status ms-status-other"><i class="fas fa-lock"></i> {{ ucwords(strtolower((string) $staff->appointment)) }}</span>@endif</td>
                                <td data-label="Category" class="ms-muted">{{ $category ?: 'Not recorded' }}</td>
                                <td data-label="Contact" class="ms-contact"><span>{{ $staff->phone ?: 'No phone recorded' }}</span><small>{{ $staff->email ?: 'No email recorded' }}</small></td>
                                <td data-label="Action" class="ms-action-col">@if($isSupport)<form method="POST" action="{{ route('mis-head.staff.remove') }}" class="ms-action-form"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="staff_id" value="{{ $staff->id }}"><button type="submit" class="ms-btn ms-btn-remove" data-confirm="Remove MIS Support responsibility from this staff member?"><i class="fas fa-user-minus"></i> Remove</button></form>@elseif($isAvailable)<form method="POST" action="{{ route('mis-head.staff.assign') }}" class="ms-action-form"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="staff_id" value="{{ $staff->id }}"><button type="submit" class="ms-btn ms-btn-assign" data-confirm="Assign this staff member as MIS Support?"><i class="fas fa-user-check"></i> Assign</button></form>@else<span class="ms-no-action">Already assigned</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="ms-empty"><i class="fas fa-users-slash"></i><strong>No active staff found</strong><span>No active staff members are currently attached to unit 35.</span></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="ms-no-results" id="msNoResults" hidden><i class="fas fa-search"></i><strong>No staff match these filters</strong><span>Try a different name, responsibility or category.</span></div>
        </section>
    </div>
</div>

<style>
.mis-staff-page{background:#f3f7fc;min-height:calc(100vh - 70px);padding:22px 0 44px;color:#16304f}.mis-staff-wrap{max-width:1450px;margin:0 auto;padding:0 22px}.ms-hero{display:flex;justify-content:space-between;align-items:center;gap:24px;padding:30px 34px;border-radius:24px;background:linear-gradient(120deg,#142f60 0%,#176fae 55%,#159bc3 100%);color:#fff;box-shadow:0 18px 40px rgba(18,61,106,.2)}.ms-kicker,.ms-section-label{display:block;font-size:.71rem;text-transform:uppercase;letter-spacing:.15em;font-weight:800}.ms-kicker{color:#ccecff}.ms-hero h1{margin:9px 0 6px;font-size:2.05rem;line-height:1.1}.ms-hero p{margin:0;color:#e4f4ff;font-size:.98rem}.ms-hero-meta{display:flex;flex-wrap:wrap;gap:18px;margin-top:20px;color:#d7efff;font-size:.78rem}.ms-hero-meta i{margin-right:7px}.ms-hero-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end}.ms-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:11px;padding:10px 15px;font-size:.78rem;font-weight:800;line-height:1;text-decoration:none;cursor:pointer;transition:transform .15s ease,box-shadow .15s ease,background .15s ease}.ms-btn:hover{transform:translateY(-1px);text-decoration:none}.ms-btn-light{background:#fff;color:#145080}.ms-btn-outline{border:1px solid rgba(255,255,255,.6);color:#fff;background:rgba(255,255,255,.08)}.ms-btn-assign{background:#087ab6;color:#fff;padding:9px 12px}.ms-btn-remove{background:#fff0f1;color:#b72b43;padding:9px 12px}.ms-alert{display:flex;align-items:center;gap:10px;margin:16px 0 0;padding:12px 16px;border-radius:12px;font-size:.82rem;font-weight:700}.ms-alert-success{background:#eaf9f1;color:#167648;border:1px solid #bcebd1}.ms-alert-error{background:#fff0f1;color:#b72b43;border:1px solid #f2c4ca}.ms-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}.ms-stat{display:flex;align-items:center;gap:13px;background:#fff;border:1px solid #e0e9f3;border-left:4px solid;border-radius:16px;padding:16px 17px;box-shadow:0 8px 22px rgba(32,65,99,.05)}.ms-stat-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;font-size:1rem}.ms-stat strong{display:block;color:#132f53;font-size:1.55rem;line-height:1}.ms-stat span:not(.ms-stat-icon){display:block;color:#71839a;font-size:.73rem;margin-top:6px}.ms-stat-blue{border-left-color:#1689d0}.ms-stat-blue .ms-stat-icon{background:#e3f2ff;color:#1689d0}.ms-stat-green{border-left-color:#19a66e}.ms-stat-green .ms-stat-icon{background:#e2f8ed;color:#168c5c}.ms-stat-amber{border-left-color:#e2a026}.ms-stat-amber .ms-stat-icon{background:#fff5dd;color:#c88a17}.ms-stat-slate{border-left-color:#5a7190}.ms-stat-slate .ms-stat-icon{background:#eaf0f7;color:#5a7190}.ms-panel{background:#fff;border:1px solid #dfe8f2;border-radius:20px;box-shadow:0 12px 28px rgba(32,65,99,.07);overflow:hidden}.ms-panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:23px 25px;border-bottom:1px solid #e8eef5}.ms-section-label{color:#2384b9;margin-bottom:6px}.ms-panel-head h2{margin:0;color:#132f53;font-size:1.35rem}.ms-panel-head p{margin:5px 0 0;color:#71839a;font-size:.8rem}.ms-unit-chip{white-space:nowrap;border-radius:999px;background:#eaf5fc;color:#126d9d;padding:8px 12px;font-size:.72rem;font-weight:800}.ms-unit-chip i{margin-right:6px}.ms-filter-box{margin:20px 25px 0;padding:17px;border:1px solid #dce8f3;border-radius:15px;background:#f7faff}.ms-filter-title{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px;color:#294969;font-size:.8rem;font-weight:800}.ms-filter-title i{color:#1689d0;margin-right:6px}.ms-reset{border:0;background:transparent;color:#087ab6;font-size:.74rem;font-weight:800;cursor:pointer}.ms-filter-grid{display:grid;grid-template-columns:1.45fr 1fr 1fr;gap:12px}.ms-field{display:flex;flex-direction:column;gap:6px;margin:0;color:#60748c;font-size:.69rem;font-weight:800}.ms-field input,.ms-field select{height:40px;width:100%;border:1px solid #d6e2ee;border-radius:9px;background:#fff;color:#263f5d;padding:0 11px;font-size:.78rem;outline:none}.ms-field input:focus,.ms-field select:focus{border-color:#1689d0;box-shadow:0 0 0 3px rgba(22,137,208,.12)}.ms-input-wrap{position:relative}.ms-input-wrap i{position:absolute;left:12px;top:13px;color:#8aa0b7;font-size:.72rem}.ms-input-wrap input{padding-left:32px}.ms-table-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:20px 25px 12px}.ms-table-head strong{display:block;color:#173555;font-size:.87rem}.ms-table-head small{display:block;color:#8495a8;font-size:.72rem;margin-top:4px}.ms-live{color:#278e67;font-size:.71rem;font-weight:800}.ms-live i{font-size:.46rem;margin-right:6px;vertical-align:middle}.ms-table-wrap{overflow-x:auto}.ms-table{width:100%;border-collapse:collapse;min-width:900px}.ms-table th{background:#f5f8fc;color:#60748c;text-transform:uppercase;letter-spacing:.07em;font-size:.65rem;text-align:left;padding:12px 25px;white-space:nowrap}.ms-table td{border-top:1px solid #edf2f7;padding:14px 25px;color:#294969;font-size:.78rem;vertical-align:middle}.ms-table tbody tr:hover{background:#fbfdff}.ms-person{display:flex;align-items:center;gap:11px;min-width:220px}.ms-avatar{display:grid;place-items:center;width:40px;height:40px;flex:0 0 40px;overflow:hidden;border-radius:12px;background:#e8f3fb;color:#2384b9}.ms-avatar img{width:100%;height:100%;object-fit:cover}.ms-person strong{display:block;color:#183856;font-size:.8rem}.ms-person small,.ms-contact small{display:block;color:#8495a8;font-size:.68rem;margin-top:3px}.ms-person em{font-style:normal;margin-left:7px;color:#a0adbb}.ms-status{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;border-radius:999px;padding:6px 9px;font-size:.68rem;font-weight:800}.ms-status-support{color:#167648;background:#e8f8ef}.ms-status-available{color:#166da0;background:#e9f5fd}.ms-status-other{color:#66788d;background:#f0f3f6}.ms-status i{font-size:.52rem}.ms-muted{color:#71839a!important}.ms-contact span{display:block;color:#294969}.ms-action-col{width:145px;text-align:right!important}.ms-no-action{color:#9aa8b7;font-size:.7rem;font-weight:700}.ms-empty,.ms-no-results{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:180px;color:#8293a6;text-align:center}.ms-empty i,.ms-no-results i{font-size:1.7rem;color:#b4c3d2;margin-bottom:4px}.ms-empty strong,.ms-no-results strong{color:#526b85;font-size:.85rem}.ms-empty span,.ms-no-results span{font-size:.75rem}.ms-no-results{margin:0 25px 24px;border:1px dashed #d2deea;border-radius:13px}.ms-row.is-hidden{display:none}
@media(max-width:900px){.mis-staff-wrap{padding:0 14px}.ms-hero{align-items:flex-start;flex-direction:column;padding:24px}.ms-hero-actions{justify-content:flex-start}.ms-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ms-filter-grid{grid-template-columns:1fr 1fr}.ms-field-search{grid-column:1/-1}}
@media(max-width:600px){.mis-staff-page{padding:10px 0 28px}.ms-hero{border-radius:18px;padding:20px}.ms-hero h1{font-size:1.55rem}.ms-hero p{font-size:.82rem}.ms-hero-meta{gap:8px 14px;font-size:.69rem}.ms-hero-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}.ms-btn{font-size:.7rem;padding:10px 9px}.ms-stats{gap:9px;margin:12px 0}.ms-stat{padding:12px 10px;gap:8px}.ms-stat-icon{width:34px;height:34px;font-size:.8rem}.ms-stat strong{font-size:1.18rem}.ms-stat span:not(.ms-stat-icon){font-size:.62rem}.ms-panel-head{padding:17px 15px;flex-direction:column}.ms-panel-head h2{font-size:1.1rem}.ms-panel-head p{font-size:.72rem}.ms-unit-chip{font-size:.65rem}.ms-filter-box{margin:14px 15px 0;padding:13px}.ms-filter-grid{grid-template-columns:1fr}.ms-field-search{grid-column:auto}.ms-table-head{padding:17px 15px 11px}.ms-table th,.ms-table td{padding-left:15px;padding-right:15px}.ms-action-col{width:128px}.ms-table td[data-label="Action"]{text-align:left!important}.ms-btn-assign,.ms-btn-remove{width:100%;justify-content:center}.ms-no-action{white-space:normal}}
</style>
<style>
/* Keep the hero readable even when the portal theme applies broad heading rules. */
.mis-staff-page .ms-hero h1{color:#fff!important;text-shadow:0 1px 1px rgba(0,0,0,.12)}
.mis-staff-page .ms-hero p{color:#eaf7ff!important}
.mis-staff-page .ms-hero-meta,.mis-staff-page .ms-hero-meta span{color:#dff3ff!important}
.ms-panel-tools{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap}.ms-filter-toggle{border:1px solid #c9deed;background:#f5fbff;color:#126d9d;border-radius:9px;padding:8px 11px;font-size:.7rem;font-weight:800;cursor:pointer}.ms-filter-toggle:hover{background:#e8f5fc}
.ms-bulk-bar{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:16px 25px 0;padding:13px 15px;border:1px solid #dce8f3;border-radius:13px;background:#fbfdff}.ms-bulk-bar strong{display:block;color:#294969;font-size:.78rem}.ms-bulk-bar small{display:block;color:#8495a8;font-size:.68rem;margin-top:4px}.ms-bulk-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.ms-bulk-form{margin:0}.ms-bulk-inputs{display:none}.ms-btn-bulk-assign,.ms-btn-bulk-remove{padding:9px 11px;font-size:.7rem}.ms-btn-bulk-assign{background:#087ab6;color:#fff}.ms-btn-bulk-remove{background:#fff0f1;color:#b72b43}.ms-bulk-form button:disabled{opacity:.45;cursor:not-allowed;transform:none}.ms-select-col{width:42px!important;text-align:center!important}.ms-select-col input{width:16px;height:16px;accent-color:#087ab6;cursor:pointer}.ms-check-disabled{color:#b4c0cc;font-size:.65rem}
@media(max-width:600px){
    .mis-staff-wrap{padding:0 10px}
    .ms-panel-tools{width:100%;justify-content:space-between}
    .ms-hero{padding:20px 17px;gap:18px}
    .ms-hero h1{font-size:1.48rem;line-height:1.18}
    .ms-hero-actions{grid-template-columns:1fr;gap:8px}
    .ms-hero-actions .ms-btn{width:100%;min-height:40px}
    .ms-stats{grid-template-columns:1fr 1fr}
    .ms-panel{border-radius:16px}
    .ms-panel-head{padding:16px 14px}
    .ms-filter-title{align-items:flex-start;flex-direction:column;gap:7px}
    .ms-filter-title .ms-reset{padding:0}
    .ms-bulk-bar{margin:13px 14px 0;padding:12px;align-items:flex-start;flex-direction:column;gap:11px}
    .ms-bulk-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}
    .ms-bulk-form,.ms-bulk-form button{width:100%}
    .ms-table-wrap{overflow:visible}
    .ms-table{display:block;min-width:0}
    .ms-table thead{display:none}
    .ms-table tbody,.ms-table tr,.ms-table td{display:block;width:100%}
    .ms-table tr.ms-row{margin:0 12px 12px;border:1px solid #e2eaf2;border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 5px 14px rgba(32,65,99,.05)}
    .ms-table tr.ms-row:hover{background:#fff}
    .ms-table td{display:grid;grid-template-columns:92px minmax(0,1fr);gap:10px;align-items:center;padding:11px 13px;border-top:1px solid #edf2f7;font-size:.74rem}
    .ms-table td:first-child{border-top:0;display:block;padding:11px 13px 0}
    .ms-table td:before{content:attr(data-label);color:#8495a8;font-size:.63rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em}
    .ms-table td:first-child:before{display:none}
    .ms-table td.ms-select-col{display:block;padding:10px 13px 0;text-align:left!important}
    .ms-table td[data-label="Action"]{display:block;text-align:left!important}
    .ms-table td[data-label="Action"]:before{display:block;margin-bottom:8px}
    .ms-person{min-width:0}
    .ms-person strong{font-size:.77rem;overflow-wrap:anywhere}
    .ms-person small{overflow-wrap:anywhere}
    .ms-status{white-space:normal;justify-self:start}
    .ms-contact span,.ms-contact small{overflow-wrap:anywhere}
    .ms-action-col{width:auto}
    .ms-btn-assign,.ms-btn-remove{width:100%;min-height:38px}
    .ms-no-action{display:block}
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
    const rows = Array.from(document.querySelectorAll('#msRows .ms-row'));
    const search = document.getElementById('msSearch');
    const responsibility = document.getElementById('msResponsibility');
    const category = document.getElementById('msCategory');
    const visible = document.getElementById('msVisibleCount');
    const resultLabel = document.getElementById('msResultLabel');
    const noResults = document.getElementById('msNoResults');
    const reset = document.getElementById('msResetFilters');
    const filterBox = document.getElementById('msFilterBox');
    const filterToggle = document.getElementById('msToggleFilters');
    const checks = Array.from(document.querySelectorAll('.ms-row-check'));
    const selectAll = document.getElementById('msSelectAll');
    const selectedCount = document.getElementById('msSelectedCount');
    const bulkForms = Array.from(document.querySelectorAll('.ms-bulk-form'));

    function selectedChecks(kind) {
        return checks.filter(function (check) {
            return check.checked && (!kind || check.dataset.kind === kind);
        });
    }

    function syncBulkActions() {
        const selected = selectedChecks();
        const visibleEligible = checks.filter(function (check) {
            return !check.closest('.ms-row')?.classList.contains('is-hidden');
        });
        if (selectedCount) selectedCount.textContent = selected.length;
        bulkForms.forEach(function (form) {
            const matching = selectedChecks(form.dataset.bulkKind);
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = matching.length === 0;
        });
        if (selectAll) {
            selectAll.checked = visibleEligible.length > 0 && visibleEligible.every(function (check) { return check.checked; });
            selectAll.indeterminate = visibleEligible.some(function (check) { return check.checked; }) && !selectAll.checked;
        }
    }

    function applyFilters() {
        const query = (search?.value || '').trim().toLowerCase();
        const selectedResponsibility = responsibility?.value || 'all';
        const selectedCategory = category?.value || 'all';
        let count = 0;
        rows.forEach(function (row) {
            const show = (!query || (row.dataset.search || '').includes(query))
                && (selectedResponsibility === 'all' || row.dataset.responsibility === selectedResponsibility)
                && (selectedCategory === 'all' || row.dataset.category === selectedCategory);
            row.classList.toggle('is-hidden', !show);
            if (show) count++;
        });
        if (visible) visible.textContent = count;
        if (resultLabel) resultLabel.textContent = count;
        if (noResults) noResults.hidden = count !== 0 || rows.length === 0;
        syncBulkActions();
    }

    [search, responsibility, category].forEach(function (control) {
        control?.addEventListener(control.tagName === 'INPUT' ? 'input' : 'change', applyFilters);
    });
    reset?.addEventListener('click', function () {
        if (search) search.value = '';
        if (responsibility) responsibility.value = 'all';
        if (category) category.value = 'all';
        applyFilters();
    });
    filterToggle?.addEventListener('click', function () {
        const isHidden = filterBox?.hasAttribute('hidden');
        if (!filterBox) return;
        filterBox.toggleAttribute('hidden', !isHidden);
        filterToggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        filterToggle.innerHTML = isHidden ? '<i class="fas fa-chevron-up"></i> Hide filters' : '<i class="fas fa-sliders-h"></i> Show filters';
    });

    checks.forEach(function (check) { check.addEventListener('change', syncBulkActions); });
    selectAll?.addEventListener('change', function () {
        checks.forEach(function (check) {
            const row = check.closest('.ms-row');
            if (row && !row.classList.contains('is-hidden')) check.checked = selectAll.checked;
        });
        syncBulkActions();
    });

    document.querySelectorAll('.ms-action-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const button = form.querySelector('button[type="submit"]');
            const message = button?.dataset.confirm;
            const submit = function () {
                if (button) { button.disabled = true; button.classList.add('is-loading'); button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving'; }
                form.submit();
            };
            if (!message) return;
            event.preventDefault();
            if (window.Swal?.fire) {
                Swal.fire({ title: 'Please confirm', text: message, icon: 'question', showCancelButton: true, reverseButtons: true, focusCancel: true, confirmButtonText: 'Continue', cancelButtonText: 'Cancel', confirmButtonColor: '#087ab6', cancelButtonColor: '#64748b' }).then(function (result) { if (result.isConfirmed) submit(); });
            } else if (window.swal) {
                window.swal({ title: 'Please confirm', text: message, icon: 'warning', buttons: ['Cancel', 'Continue'], dangerMode: false }).then(function (confirmed) { if (confirmed) submit(); });
            }
        });
    });

    bulkForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const kind = form.dataset.bulkKind;
            const selected = selectedChecks(kind);
            const message = form.dataset.confirm;
            if (!selected.length) return;
            const submit = function () {
                const holder = form.querySelector('.ms-bulk-inputs');
                holder.innerHTML = '';
                selected.forEach(function (check) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'staff_ids[]';
                    input.value = check.value;
                    holder.appendChild(input);
                    check.checked = false;
                });
                const button = form.querySelector('button[type="submit"]');
                if (button) { button.disabled = true; button.classList.add('is-loading'); button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving'; }
                form.submit();
            };
            if (window.Swal?.fire) {
                Swal.fire({ title: 'Please confirm', text: message, icon: 'question', showCancelButton: true, reverseButtons: true, focusCancel: true, confirmButtonText: 'Continue', cancelButtonText: 'Cancel', confirmButtonColor: '#087ab6', cancelButtonColor: '#64748b' }).then(function (result) { if (result.isConfirmed) submit(); });
            } else if (window.swal) {
                window.swal({ title: 'Please confirm', text: message, icon: 'warning', buttons: ['Cancel', 'Continue'] }).then(function (confirmed) { if (confirmed) submit(); });
            }
        });
    });
    syncBulkActions();
})();
</script>
