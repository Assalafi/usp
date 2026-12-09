@php
    $summarySessions = $idCardSummarySessions ?? collect();
    $summaryFaculties = $idCardSummaryFaculties ?? collect();
    $summaryDepartments = $idCardSummaryDepartments ?? collect();
    $summaryPrograms = $idCardSummaryPrograms ?? collect();
@endphp

<div class="idc-report" id="idCardReport">
    <div class="idc-report-shell">
        <section class="idc-filter-card">
            <div class="idc-filter-head">
                <div><span class="idc-section-kicker"><i class="fas fa-chart-line"></i> ID-card production summary</span><h1 class="idc-page-title">Production, collection and stock</h1><p>Review the university’s ID-card activity and inventory at a glance.</p></div>
                <div class="idc-filter-head-actions"><button type="button" class="idc-btn idc-btn-muted idc-head-action" id="idcRefresh"><i class="fas fa-rotate"></i><span>Refresh</span></button><a class="idc-btn idc-btn-primary idc-head-action" id="idcExport" href="#"><i class="fas fa-file-arrow-down"></i><span>Export</span></a><button type="button" class="idc-collapse" id="idcFilterToggle" aria-expanded="false" aria-controls="idcFilters"><i class="fas fa-sliders"></i><span>Show filters</span><i class="fas fa-chevron-down"></i></button></div>
            </div>
            <form id="idcFilters" class="idc-filter-grid">
                <label><span>Card type</span><select name="card_type"><option value="all">Students and staff</option><option value="student">Students only</option><option value="staff">Staff only</option></select></label>
                <label><span>Record status</span><select name="status"><option value="all">All card activity</option><option value="produced">Produced</option><option value="collected">Collected</option><option value="awaiting">Awaiting collection</option></select></label>
                <label><span>Academic session</span><select name="session"><option value="all">All sessions</option>@foreach($summarySessions as $session)<option value="{{ $session->title }}" {{ $session->title === ($idCardSummaryCurrentSession ?? null) ? 'selected' : '' }}>{{ $session->title }}</option>@endforeach</select></label>
                <label><span>Faculty / college</span><select name="faculty" id="idcFaculty"><option value="all">All faculties</option>@foreach($summaryFaculties as $faculty)<option value="{{ $faculty->code }}">{{ $faculty->title }}</option>@endforeach</select></label>
                <label><span>Department</span><select name="department" id="idcDepartment"><option value="all">All departments</option>@foreach($summaryDepartments as $department)<option value="{{ $department->code }}" data-faculty="{{ $department->faculty ?? '' }}">{{ $department->title }}</option>@endforeach</select></label>
                <label><span>Programme</span><select name="program" id="idcProgram"><option value="all">All programmes</option>@foreach($summaryPrograms as $program)<option value="{{ $program->code }}" data-faculty="{{ $program->faculty ?? '' }}" data-department="{{ $program->department ?? '' }}">{{ $program->title }}</option>@endforeach</select></label>
                <label><span>Level</span><select name="level"><option value="all">All levels</option>@foreach([100,200,300,400,500,600,700,800] as $level)<option value="{{ $level }}">{{ $level }} level</option>@endforeach</select></label>
                <label class="idc-search-field"><span>Search a name or ID</span><input name="search" type="search" placeholder="Student or staff number"></label>
                <label><span>From date</span><input name="date_from" type="date"></label>
                <label><span>To date</span><input name="date_to" type="date"></label>
                <div class="idc-filter-actions"><button type="button" class="idc-btn idc-btn-muted" id="idcReset">Reset</button><button type="submit" class="idc-btn idc-btn-primary" id="idcApply"><i class="fas fa-check"></i> Apply filters</button></div>
            </form>
        </section>

        <div class="idc-loading" id="idcLoading" hidden><span class="idc-spinner"></span><span>Preparing the latest report…</span></div>
        <div class="idc-alert" id="idcAlert" hidden></div>

        <section class="idc-kpi-grid" aria-label="ID-card summary">
            <article class="idc-kpi idc-kpi-cyan"><span class="idc-kpi-icon"><i class="fas fa-hourglass-half"></i></span><div><small>Awaiting production</small><strong data-value="awaiting_production">0</strong><em><b data-value="student_awaiting_production">0</b> students · <b data-value="staff_awaiting_production">0</b> staff</em></div></article>
            <article class="idc-kpi idc-kpi-blue"><span class="idc-kpi-icon"><i class="fas fa-print"></i></span><div><small>Cards produced</small><strong data-value="produced">—</strong><em><b data-value="student_produced">—</b> students · <b data-value="staff_produced">—</b> staff</em></div></article>
            <article class="idc-kpi idc-kpi-green"><span class="idc-kpi-icon"><i class="fas fa-hand-holding-heart"></i></span><div><small>Cards collected</small><strong data-value="collected">—</strong><em><b data-value="student_collected">—</b> students · <b data-value="staff_collected">—</b> staff</em></div></article>
            <article class="idc-kpi idc-kpi-amber"><span class="idc-kpi-icon"><i class="fas fa-clock"></i></span><div><small>Awaiting collection</small><strong data-value="awaiting_collection">—</strong><em>Produced but not yet collected</em></div></article>
            <article class="idc-kpi idc-kpi-indigo"><span class="idc-kpi-icon"><i class="fas fa-boxes-stacked"></i></span><div><small>Card stock received</small><strong data-value="items_received">—</strong><em><b data-value="inventory_batches">—</b> active inventory batch(es)</em></div></article>
            <article class="idc-kpi idc-kpi-red"><span class="idc-kpi-icon"><i class="fas fa-triangle-exclamation"></i></span><div><small>Cards damaged</small><strong data-value="damaged">—</strong><em><b data-value="damage_records">—</b> damage record(s)</em></div></article>
            <article class="idc-kpi idc-kpi-teal"><span class="idc-kpi-icon"><i class="fas fa-layer-group"></i></span><div><small>Available production stock</small><strong data-value="available_stock">—</strong><em>Expected production less produced and damaged</em></div></article>
        </section>

        <section class="idc-content-grid">
            <article class="idc-panel idc-panel-wide">
                <div class="idc-panel-head"><div><span class="idc-section-kicker">Activity overview</span><h2>Production and collection</h2><p>Cards produced and collected in the selected view.</p></div><span class="idc-updated" id="idcUpdated">Not loaded</span></div>
                <div class="idc-period-list" id="idcPeriods"><div class="idc-empty">Apply a filter to view activity.</div></div>
            </article>
            <article class="idc-panel">
                <div class="idc-panel-head"><div><span class="idc-section-kicker">Capacity</span><h2>Stock position</h2></div><i class="fas fa-chart-pie idc-panel-icon"></i></div>
                <div class="idc-capacity"><div class="idc-capacity-ring" id="idcCapacityRing"><strong id="idcCapacityPercent">0%</strong><small>available</small></div><div class="idc-capacity-copy"><div><span>Planned production</span><b data-value="planned_production">—</b></div><div><span>Available stock</span><b data-value="available_stock">—</b></div><div><span>Damage recorded</span><b data-value="damaged">—</b></div></div></div>
            </article>
        </section>

        <section class="idc-panel idc-inventory-panel">
            <div class="idc-panel-head"><div><span class="idc-section-kicker">Inventory register</span><h2>Items received and damaged cards</h2><p>Active records within the selected date and card-type filters.</p></div><span class="idc-inventory-badge"><i class="fas fa-shield-halved"></i> Audit ready</span></div>
            <div class="idc-tables-grid"><div><h3><i class="fas fa-box-open"></i> Items received</h3><div class="idc-table-wrap"><table><thead><tr><th>Item</th><th>Category</th><th>Quantity</th><th>Planned</th><th>Received</th></tr></thead><tbody id="idcItems"><tr><td colspan="5" class="idc-empty">No inventory records loaded.</td></tr></tbody></table></div></div><div><h3><i class="fas fa-triangle-exclamation"></i> Damage register</h3><div class="idc-table-wrap"><table><thead><tr><th>Category</th><th>Quantity</th><th>Period</th><th>Description</th></tr></thead><tbody id="idcDamage"><tr><td colspan="4" class="idc-empty">No damage records loaded.</td></tr></tbody></table></div></div></div>
        </section>
    </div>
</div>

<style>
    .idc-report{min-height:calc(100vh - 70px);padding:20px 0 44px;background:#f4f7fb;color:#17263f}
    .idc-report-shell{max-width:1480px;margin:0 auto;padding:0 22px}
    .idc-report-hero{display:flex;align-items:center;justify-content:space-between;gap:22px;padding:28px 32px;border-radius:22px;background:linear-gradient(120deg,#0f477d,#166fa9 60%,#1a8ebd);color:#fff;box-shadow:0 14px 34px rgba(15,71,125,.2)}
    .idc-eyebrow,.idc-section-kicker{font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.12em}
    .idc-eyebrow{color:#d8f2ff!important}.idc-report-hero h1{margin:8px 0 5px;color:#fff!important;font-size:clamp(1.55rem,3vw,2.25rem);font-weight:800;line-height:1.15}.idc-report-hero p{margin:0;color:#e3f4ff!important;font-size:.88rem}.idc-hero-note{display:inline-flex;gap:6px;align-items:center;margin-top:14px;color:#d5effc;font-size:.72rem}.idc-hero-actions{display:flex;gap:9px;flex-wrap:wrap}.idc-btn{border:0;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 15px;font-size:.77rem;font-weight:800;text-decoration:none;cursor:pointer;transition:.2s ease}.idc-btn:hover{transform:translateY(-1px);text-decoration:none}.idc-btn:disabled{opacity:.58;cursor:not-allowed;transform:none}.idc-btn-primary{background:#0a7dbb;color:#fff!important;box-shadow:0 7px 15px rgba(5,76,128,.2)}.idc-btn-light{background:#fff;color:#145b88!important}.idc-btn-muted{background:#eef3f8;color:#42617c!important}
    .idc-filter-card,.idc-panel{margin-top:18px;border:1px solid #e1e9f3;border-radius:18px;background:#fff;box-shadow:0 7px 22px rgba(21,51,88,.06)}.idc-filter-card{padding:20px 22px}.idc-filter-head,.idc-panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px}.idc-section-kicker{color:#6e8499}.idc-filter-head h2,.idc-panel-head h2{margin:4px 0 3px;color:#162b46!important;font-size:1.06rem;line-height:1.25}.idc-filter-head p,.idc-panel-head p{margin:0;color:#71869b;font-size:.73rem}.idc-collapse{display:inline-flex;align-items:center;gap:8px;border:1px solid #d9e5f0;border-radius:9px;background:#f8fbfe;color:#25658e;padding:9px 11px;font-weight:800;font-size:.72rem;cursor:pointer;white-space:nowrap}.idc-collapse:hover{background:#eaf5fb}.idc-collapse i:last-child{transition:transform .2s}.idc-collapse[aria-expanded="true"] i:last-child{transform:rotate(180deg)}
    .idc-filter-grid{display:none;grid-template-columns:repeat(5,minmax(0,1fr));gap:13px;margin-top:18px}.idc-filter-grid.is-open{display:grid}.idc-filter-grid label{display:flex;flex-direction:column;gap:5px;min-width:0}.idc-filter-grid label>span{font-size:.68rem;font-weight:800;color:#55718b}.idc-filter-grid input,.idc-filter-grid select{width:100%;height:39px;padding:0 10px;border:1px solid #dce6ef;border-radius:8px;background:#fbfdff;color:#243e58;font-size:.75rem;outline:none}.idc-filter-grid input:focus,.idc-filter-grid select:focus{border-color:#3c9bd1;box-shadow:0 0 0 3px rgba(60,155,209,.12)}.idc-search-field{grid-column:span 2}.idc-filter-actions{display:flex;align-items:end;gap:8px}.idc-loading{display:flex;align-items:center;gap:9px;margin:17px 0;padding:12px 15px;border-radius:10px;background:#eaf6fd;color:#176992;font-size:.75rem;font-weight:700}.idc-spinner{width:16px;height:16px;border:2px solid #9fd6ef;border-top-color:#117bb2;border-radius:50%;animation:idcspin .7s linear infinite}@keyframes idcspin{to{transform:rotate(360deg)}}.idc-alert{margin-top:16px;padding:12px 15px;border-radius:10px;background:#fff0f0;color:#a23543;border:1px solid #f2c9ce;font-size:.75rem;font-weight:700}
    .idc-kpi-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:18px}.idc-kpi{display:flex;align-items:flex-start;gap:11px;min-width:0;min-height:112px;padding:17px 15px;border:1px solid #e2eaf2;border-left:4px solid transparent;border-radius:14px;background:#fff;box-shadow:0 5px 16px rgba(21,51,88,.05)}.idc-kpi>div{min-width:0}.idc-kpi-icon{display:grid;place-items:center;flex:0 0 auto;width:35px;height:35px;border-radius:9px;color:#fff;font-size:.86rem}.idc-kpi small,.idc-kpi em{display:block}.idc-kpi small{color:#667f98;font-size:.66rem;font-weight:700}.idc-kpi strong{display:block;margin:4px 0;font-size:1.32rem;line-height:1.1;color:#152d49}.idc-kpi em{color:#8699ab;font-size:.6rem;font-style:normal;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.idc-kpi em b{color:#5e7890}.idc-kpi-blue{border-left-color:#1788c5}.idc-kpi-blue .idc-kpi-icon{background:#1788c5}.idc-kpi-green{border-left-color:#1eab72}.idc-kpi-green .idc-kpi-icon{background:#1eab72}.idc-kpi-amber{border-left-color:#df9d2a}.idc-kpi-amber .idc-kpi-icon{background:#df9d2a}.idc-kpi-indigo{border-left-color:#6e63cf}.idc-kpi-indigo .idc-kpi-icon{background:#6e63cf}.idc-kpi-red{border-left-color:#d95b68}.idc-kpi-red .idc-kpi-icon{background:#d95b68}.idc-kpi-teal{border-left-color:#159c9c}.idc-kpi-teal .idc-kpi-icon{background:#159c9c}
    .idc-content-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(320px,.8fr);gap:18px}.idc-panel{padding:21px}.idc-panel-wide{min-width:0}.idc-updated{padding:6px 9px;border-radius:999px;background:#f1f6fb;color:#7289a0;font-size:.63rem;white-space:nowrap}.idc-period-list{display:flex;flex-direction:column;gap:10px;margin-top:17px}.idc-period-row{display:grid;grid-template-columns:minmax(120px,1fr) minmax(110px,.8fr) 90px 90px 120px;align-items:center;gap:11px;padding:11px 12px;border:1px solid #e5edf4;border-radius:11px;background:#fbfdff}.idc-period-row strong{font-size:.73rem;color:#223b57}.idc-period-type{color:#70859a;font-size:.67rem}.idc-period-number{text-align:right;font-size:.78rem;font-weight:800;color:#1e557d}.idc-bar{height:7px;overflow:hidden;border-radius:99px;background:#e7eff6}.idc-bar i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#35a6d8,#176fa9)}.idc-empty{text-align:center;color:#90a0b0;font-size:.72rem;padding:25px 10px!important}.idc-panel-icon{color:#7395ae;font-size:1.2rem}.idc-capacity{display:flex;align-items:center;gap:22px;margin-top:19px}.idc-capacity-ring{width:132px;height:132px;display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:50%;background:conic-gradient(#1699ad 0deg,#1699ad 0deg,#e6f1f4 0deg);position:relative;flex:0 0 auto}.idc-capacity-ring:after{content:"";position:absolute;inset:10px;border-radius:50%;background:#fff}.idc-capacity-ring strong,.idc-capacity-ring small{position:relative;z-index:1}.idc-capacity-ring strong{font-size:1.45rem;color:#173c57}.idc-capacity-ring small{font-size:.65rem;color:#7890a3}.idc-capacity-copy{display:flex;flex-direction:column;gap:13px;min-width:0}.idc-capacity-copy div{display:flex;flex-direction:column;gap:2px}.idc-capacity-copy span{font-size:.67rem;color:#7d91a6}.idc-capacity-copy b{font-size:.88rem;color:#1c4663}.idc-inventory-panel{padding-bottom:24px}.idc-inventory-badge{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border-radius:8px;background:#eef9f4;color:#1d8a65;font-size:.66rem;font-weight:800}.idc-tables-grid{display:grid;grid-template-columns:1fr 1fr;gap:19px;margin-top:20px}.idc-tables-grid h3{margin:0 0 9px;color:#274762;font-size:.78rem}.idc-tables-grid h3 i{margin-right:5px;color:#4c95bb}.idc-table-wrap{overflow:auto;border:1px solid #e3ebf2;border-radius:10px}.idc-table-wrap table{width:100%;border-collapse:collapse;min-width:490px}.idc-table-wrap th,.idc-table-wrap td{padding:10px 11px;border-bottom:1px solid #edf1f5;text-align:left;font-size:.68rem;vertical-align:top}.idc-table-wrap th{background:#f2f7fb;color:#5b748c;font-size:.62rem;text-transform:uppercase;letter-spacing:.04em}.idc-table-wrap td{color:#37536b}.idc-table-wrap tr:last-child td{border-bottom:0}.idc-table-wrap td:nth-child(3){font-weight:800;color:#1a5f85}
    @media(max-width:1200px){.idc-filter-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
    @media(max-width:850px){.idc-report-shell{padding:0 12px}.idc-report-hero{padding:21px 19px;align-items:flex-start;flex-direction:column}.idc-hero-actions{width:100%}.idc-hero-actions .idc-btn{flex:1}.idc-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.idc-search-field{grid-column:span 2}.idc-content-grid{grid-template-columns:1fr}.idc-tables-grid{grid-template-columns:1fr}.idc-period-row{grid-template-columns:minmax(110px,1fr) 90px 75px 75px}.idc-period-row .idc-bar{grid-column:1/-1;grid-row:2}}
    @media(max-width:540px){.idc-report{padding-top:10px}.idc-filter-card,.idc-panel{padding:16px 13px;border-radius:14px}.idc-filter-head h2,.idc-panel-head h2{font-size:.96rem}.idc-filter-grid{grid-template-columns:1fr}.idc-search-field{grid-column:auto}.idc-filter-actions{justify-content:stretch}.idc-filter-actions .idc-btn{flex:1}.idc-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.idc-kpi{min-height:104px;padding:12px 10px;gap:7px;border-left-width:3px}.idc-kpi-icon{width:28px;height:28px;font-size:.7rem}.idc-kpi small{font-size:.6rem}.idc-kpi strong{font-size:1.03rem}.idc-kpi em{font-size:.56rem}.idc-period-row{grid-template-columns:1fr 1fr;gap:6px}.idc-period-number{text-align:left}.idc-capacity{justify-content:center;flex-direction:column;gap:16px}.idc-capacity-copy{width:100%;display:grid;grid-template-columns:1fr 1fr;gap:10px}.idc-inventory-badge{font-size:.58rem}.idc-updated{font-size:.56rem}.idc-panel-head p{font-size:.66rem}}
</style>
<style>.idc-cell-note{display:block;margin-top:3px;color:#8aa0b3;font-size:.6rem}</style>
<style>
    .idc-kpi-cyan{border-left-color:#159bb8}.idc-kpi-cyan .idc-kpi-icon{background:#159bb8}
    @media(min-width:1201px){.idc-kpi-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
    @media(max-width:1200px){.idc-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
<style>
    .idc-page-title{margin:5px 0 4px;color:#162b46!important;font-size:clamp(1.2rem,2.4vw,1.7rem);font-weight:800;line-height:1.2}
    .idc-filter-head-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap}
    .idc-head-action{padding:9px 12px;font-size:.7rem}
    @media(max-width:650px){.idc-filter-head{align-items:stretch;flex-direction:column}.idc-filter-head-actions{justify-content:stretch}.idc-head-action,.idc-collapse{flex:1}.idc-page-title{font-size:1.25rem}}
</style>

<script>
(function () {
    const form = document.getElementById('idcFilters');
    if (!form) return;
    const loading = document.getElementById('idcLoading');
    const alertBox = document.getElementById('idcAlert');
    const exportLink = document.getElementById('idcExport');
    const values = document.querySelectorAll('[data-value]');
    const fmt = value => new Intl.NumberFormat().format(Number(value || 0));
    const queryString = () => new URLSearchParams(new FormData(form)).toString();
    const apiUrl = () => '{{ url('/student-id-card/summary/data') }}?' + queryString();
    const toggleLoading = state => { loading.hidden = !state; document.getElementById('idcApply').disabled = state; document.getElementById('idcRefresh').disabled = state; };
    const setAlert = message => { alertBox.textContent = message || ''; alertBox.hidden = !message; };
    function updateExport() { exportLink.href = '{{ url('/student-id-card/summary/export') }}?' + queryString(); }
    function paintSummary(summary) {
        values.forEach(el => { const key = el.dataset.value; el.textContent = fmt(summary[key]); });
        const planned = Number(summary.planned_production || 0), available = Number(summary.available_stock || 0);
        const percent = planned ? Math.max(0, Math.min(100, Math.round((available / planned) * 100))) : 0;
        document.getElementById('idcCapacityPercent').textContent = percent + '%';
        document.getElementById('idcCapacityRing').style.background = `conic-gradient(#1699ad ${percent * 3.6}deg,#e6f1f4 ${percent * 3.6}deg)`;
    }
    function paintPeriods(rows) {
        const box = document.getElementById('idcPeriods');
        if (!rows || !rows.length) { box.innerHTML = '<div class="idc-empty">No production records match these filters.</div>'; return; }
        const max = Math.max(...rows.map(r => Number(r.produced || 0)), 1);
        box.innerHTML = rows.map(row => `<div class="idc-period-row"><strong>${escapeHtml(row.period)}</strong><span class="idc-period-type">${escapeHtml(row.card_type)}</span><span class="idc-period-number">${fmt(row.produced)} produced</span><span class="idc-period-number">${fmt(row.collected)} collected</span><div class="idc-bar" title="${fmt(row.produced)} produced"><i style="width:${Math.max(4, Math.round((Number(row.produced || 0) / max) * 100))}%"></i></div></div>`).join('');
    }
    function paintItems(rows) {
        const box = document.getElementById('idcItems');
        box.innerHTML = rows && rows.length ? rows.map(r => `<tr><td><strong>${escapeHtml(r.item_name || 'Card batch')}</strong>${r.reference ? `<small class="idc-cell-note">${escapeHtml(r.reference)}</small>` : ''}</td><td>${escapeHtml(r.category || 'both')}</td><td>${fmt(r.quantity)}</td><td>${fmt(r.expected_production)}</td><td>${escapeHtml(r.received_on || '—')}</td></tr>`).join('') : '<tr><td colspan="5" class="idc-empty">No active inventory batches match these filters.</td></tr>';
    }
    function paintDamage(rows) {
        const box = document.getElementById('idcDamage');
        box.innerHTML = rows && rows.length ? rows.map(r => `<tr><td>${escapeHtml(r.category || 'both')}</td><td>${fmt(r.quantity)}</td><td>${escapeHtml((r.date_from || '—') + ' – ' + (r.date_to || '—'))}</td><td>${escapeHtml(r.description || 'No description')}</td></tr>`).join('') : '<tr><td colspan="4" class="idc-empty">No active damage records match these filters.</td></tr>';
    }
    function escapeHtml(value) { return String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char])); }
    function cascadeAcademicFilters() {
        const faculty = document.getElementById('idcFaculty').value;
        const department = document.getElementById('idcDepartment').value;
        document.querySelectorAll('#idcDepartment option[data-faculty], #idcProgram option[data-faculty]').forEach(option => {
            const matchesFaculty = faculty === 'all' || !option.dataset.faculty || option.dataset.faculty === faculty;
            option.hidden = !matchesFaculty;
            if (!matchesFaculty && option.selected) option.selected = false;
        });
        document.querySelectorAll('#idcProgram option[data-department]').forEach(option => {
            const matchesFaculty = faculty === 'all' || !option.dataset.faculty || option.dataset.faculty === faculty;
            const matchesDepartment = department === 'all' || !option.dataset.department || option.dataset.department === department;
            option.hidden = !(matchesFaculty && matchesDepartment);
            if (option.hidden && option.selected) option.selected = false;
        });
    }
    async function load() {
        toggleLoading(true); setAlert(''); updateExport();
        try {
            const response = await fetch(apiUrl(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'The report could not be loaded.');
            paintSummary(payload.summary || {}); paintPeriods(payload.production_by_period || []); paintItems(payload.items || []); paintDamage(payload.damage || []);
            document.getElementById('idcUpdated').textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        } catch (error) { setAlert(error.message || 'The report could not be loaded. Please try again.'); }
        finally { toggleLoading(false); }
    }
    document.getElementById('idcApply').addEventListener('click', load);
    form.addEventListener('submit', event => { event.preventDefault(); load(); });
    document.getElementById('idcRefresh').addEventListener('click', load);
    document.getElementById('idcReset').addEventListener('click', () => { form.reset(); form.querySelector('[name="session"]').value = 'all'; updateExport(); load(); });
    const filterToggle = document.getElementById('idcFilterToggle');
    const filterGrid = document.getElementById('idcFilters');
    const setFilterState = open => {
        filterToggle.setAttribute('aria-expanded', String(open));
        filterGrid.classList.toggle('is-open', open);
        const label = filterToggle.querySelector('span');
        const icon = filterToggle.querySelector('i:last-child');
        if (label) label.textContent = open ? 'Hide filters' : 'Show filters';
        if (icon) icon.className = open ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
    };
    setFilterState(false);
    filterToggle.addEventListener('click', function () { setFilterState(this.getAttribute('aria-expanded') !== 'true'); });
    document.getElementById('idcFaculty').addEventListener('change', cascadeAcademicFilters);
    document.getElementById('idcDepartment').addEventListener('change', cascadeAcademicFilters);
    ['change', 'input'].forEach(eventName => form.addEventListener(eventName, updateExport));
    cascadeAcademicFilters();
    load();
})();
</script>
