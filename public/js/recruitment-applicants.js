(() => {
    'use strict';
    const root = document.getElementById('ra-workspace');
    if (!root) return;
    const $ = id => document.getElementById(id);
    const cfg = JSON.parse($('ra-config').textContent);
    const form = $('ra-filters');
    const fields = ['search', 'status', 'department', 'post', 'staff_type', 'gender', 'state', 'lga'];
    const labels = {search:'Search', status:'Status', department:'Department', post:'Position', staff_type:'Category', gender:'Gender', state:'State', lga:'LGA'};
    const columns = [['row_number','S/N'],['applicant','Applicant'],['contact','Contact'],['position','Position / department'],['location','State / LGA'],['gender','Gender'],['status','Status'],['actions','Actions']];
    const number = n => Number(n).toLocaleString('en-NG');
    const pageSize = $('ra-page-size');
    const advanced = $('ra-advanced');
    const stateField = form.elements.state, lgaField = form.elements.lga;
    const locationData = typeof nigeriaLGAs !== 'undefined' ? nigeriaLGAs : {};
    let page = 1, total = 0, applied = {}, requestId = 0, pendingRequest, summaryRequest, searchTimer, loading = false;
    const exportOpen = $('ra-export-open');
    const exportDialog = $('ra-export-dialog');
    let exporting = false;

    Object.keys(locationData).sort().forEach(state => stateField.add(new Option(state, state)));
    function updateLgas(selected = '') {
        const list = locationData[stateField.value] || [];
        lgaField.replaceChildren(new Option(list.length ? 'All local governments' : 'Select state first', ''));
        list.forEach(lga => lgaField.add(new Option(lga, lga)));
        lgaField.disabled = !list.length;
        lgaField.value = list.includes(selected) ? selected : '';
    }
    stateField.addEventListener('change', () => updateLgas());
    function setFilters(filters) {
        fields.filter(key => key !== 'lga').forEach(key => { form.elements[key].value = filters[key] || ''; });
        updateLgas(filters.lga || '');
    }
    function readFilters() {
        return Object.fromEntries(fields.map(key => [key, form.elements[key].value.trim()]).filter(([,value]) => value !== ''));
    }
    function displayValue(key,value) {
        const field = form.elements[key];
        return field.tagName === 'SELECT' ? Array.from(field.options).find(option => option.value === value)?.textContent || value : value;
    }
    function persist() {
        try { history.replaceState({...history.state, recruitmentApplications: {filters: applied, page, size: pageSize.value}}, ''); } catch (_) { /* Browsing still works without history state. */ }
    }
    const saved = history.state?.recruitmentApplications;
    if (saved) {
        setFilters(saved.filters || {});
        if (['25','50','100','200'].includes(String(saved.size))) pageSize.value = String(saved.size);
        page = Math.max(1, Math.floor(Number(saved.page) || 1));
    }
    applied = readFilters();
    function renderChips(target, removable) {
        target.replaceChildren();
        Object.entries(applied).forEach(([key,value]) => {
            const chip = document.createElement(removable ? 'button' : 'span');
            chip.className = 'ra-chip';
            chip.textContent = labels[key] + ': ' + displayValue(key,value);
            if (removable) {
                chip.type = 'button';
                chip.setAttribute('aria-label','Remove '+labels[key]+' filter');
                const cross = document.createElement('i'); cross.className = 'fas fa-times'; cross.setAttribute('aria-hidden','true'); chip.append(cross);
                chip.addEventListener('click', () => {
                    const next = {...applied}; delete next[key]; if (key === 'state') delete next.lga;
                    setFilters(next); applyFilters();
                });
            }
            target.append(chip);
        });
    }
    function refreshFilterDisplay() {
        renderChips($('ra-filter-chips'),true);
        $('ra-reset').hidden = !Object.keys(applied).length;
        const count = Object.keys(applied).filter(k => k !== 'search' && k !== 'status').length;
        $('ra-filter-count').textContent = count;
        $('ra-filter-count').hidden = !count;
        root.querySelectorAll('[data-summary-status]').forEach(button => button.setAttribute('aria-pressed',String(button.dataset.summaryStatus === (applied.status || ''))));
    }
    function toggleFilters(open) {
        advanced.hidden = !open;
        $('ra-filter-toggle').setAttribute('aria-expanded',String(open));
    }
    $('ra-filter-toggle').addEventListener('click', () => toggleFilters(advanced.hidden));
    function applyFilters() {
        clearTimeout(searchTimer);
        applied = readFilters(); page = 1;
        refreshFilterDisplay(); load();
    }
    function applyQuickFilters() {
        clearTimeout(searchTimer);
        const next = {...applied};
        ['search','status'].forEach(key => { const value = form.elements[key].value.trim(); if (value) next[key] = value; else delete next[key]; });
        applied=next; page=1; refreshFilterDisplay(); load();
    }
    form.addEventListener('submit', event => { event.preventDefault(); toggleFilters(false); applyFilters(); });
    form.elements.search.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(applyQuickFilters, 400); });
    form.elements.status.addEventListener('change', applyQuickFilters);
    function reset() { setFilters({}); toggleFilters(false); applyFilters(); }
    $('ra-reset').addEventListener('click',reset);
    $('ra-reset-advanced').addEventListener('click', () => { setFilters({search:form.elements.search.value,status:form.elements.status.value}); applyFilters(); });
    root.querySelectorAll('[data-summary-status]').forEach(button => button.addEventListener('click', () => {
        setFilters({...applied,status:button.dataset.summaryStatus}); applyFilters();
    }));

    function endpoint(params) {
        const url = new URL(cfg.dataUrl,location.href);
        Object.entries(params).forEach(([key,value]) => url.searchParams.set(key,value));
        return url;
    }
    async function getJson(url,signal) {
        const response = await fetch(url,{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},signal,credentials:'same-origin',cache:'no-store'});
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload || payload.error) throw new Error(payload?.error || 'Applications could not be loaded. Please try again.');
        return payload;
    }
    async function loadSummary() {
        summaryRequest?.abort();
        const controller = new AbortController(); summaryRequest = controller;
        await Promise.all([['total',''],['submitted','NEW'],['draft','DRAFT']].map(async ([key,status]) => {
            const el = root.querySelector(`[data-count="${key}"]`);
            el.textContent = '…'; el.removeAttribute('title');
            try {
                const result = await getJson(endpoint({count_only:1,length:1,start:0,status}),controller.signal);
                if (!controller.signal.aborted && Number.isFinite(Number(result.count))) el.textContent = number(result.count);
            } catch (error) {
                if (!controller.signal.aborted) { el.textContent = '—'; el.title = 'Count unavailable; use Refresh to try again.'; }
            }
        }));
    }
    function showState(kind,title,message,action) {
        const container = $('ra-list-state'); container.hidden = false; container.replaceChildren();
        const icon = document.createElement('span'); icon.setAttribute('aria-hidden','true');
        if (kind === 'loading') icon.className = 'ra-spinner';
        else { icon.className = 'ra-state-icon'; const i = document.createElement('i'); i.className = kind === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-search'; icon.append(i); }
        const heading = document.createElement('strong'); heading.textContent = title;
        const sub = document.createElement('p'); sub.textContent = message; container.append(icon,heading,sub);
        if (action) { const button = document.createElement('button'); button.type='button'; button.className='ra-button ra-secondary'; button.textContent=action.label; button.addEventListener('click',action.run); container.append(button); }
    }
    function renderRows(records) {
        const fragment = document.createDocumentFragment();
        records.forEach(record => {
            const row = document.createElement('tr');
            columns.forEach(([key,label]) => {
                const cell = document.createElement('td'); cell.dataset.label = label;
                // The existing controller returns escaped HTML for the display cells and permission-checked action links.
                if (key === 'row_number') cell.textContent = record[key] ?? '';
                else cell.innerHTML = record[key] || '—';
                row.append(cell);
            });
            fragment.append(row);
        });
        $('ra-rows').replaceChildren(fragment);
    }
    function updatePagination(records) {
        const size = Number(pageSize.value), pages = Math.max(1,Math.ceil(total / size));
        $('ra-pagination').hidden = total === 0;
        $('ra-page-range').textContent = `Showing ${number((page-1)*size+1)}–${number((page-1)*size+records.length)} of ${number(total)}`;
        $('ra-page-number').textContent = `Page ${number(page)} of ${number(pages)}`;
        $('ra-prev').disabled = page <= 1;
        $('ra-next').disabled = page >= pages;
    }
    async function load(scrollToList = false) {
        pendingRequest?.abort();
        const controller = new AbortController(); pendingRequest = controller;
        const id = ++requestId; const size = Number(pageSize.value);
        loading = true; persist();
        $('ra-table-wrap').hidden = true; $('ra-pagination').hidden = true;
        $('ra-result-count').textContent = 'Loading applications…';
        if (exportOpen) exportOpen.disabled = true;
        $('ra-refresh').disabled = true;
        root.setAttribute('aria-busy','true');
        showState('loading','Loading applications','Please wait a moment.');
        try {
            const result = await getJson(endpoint({...applied,draw:id,start:(page-1)*size,length:size}),controller.signal);
            if (id !== requestId) return;
            if (!Array.isArray(result.data) || !Number.isFinite(Number(result.recordsFiltered))) throw new Error('Applications could not be loaded. Please try again.');
            total = Number(result.recordsFiltered);
            if (page > Math.max(1,Math.ceil(total/size))) { page = Math.max(1,Math.ceil(total/size)); return load(); }
            $('ra-result-count').textContent = `${number(total)} ${total === 1 ? 'application' : 'applications'} found`;
            if (result.data.length) {
                renderRows(result.data); $('ra-table-wrap').hidden = false; $('ra-list-state').hidden = true; updatePagination(result.data);
                if (scrollToList) $('ra-table-wrap').scrollIntoView({block:'start',behavior:'instant'});
                if (exportOpen) exportOpen.disabled = false;
            } else {
                $('ra-rows').replaceChildren();
                showState('empty','No applications found','Try changing your search or filters.',Object.keys(applied).length ? {label:'Clear filters',run:reset}:null);
            }
        } catch (error) {
            if (id !== requestId || controller.signal.aborted) return;
            total = 0; $('ra-rows').replaceChildren(); $('ra-result-count').textContent = 'Applications unavailable';
            showState('error','Could not load applications',error.message,{label:'Try again',run:load});
        } finally {
            if (id === requestId) { loading = false; $('ra-refresh').disabled = false; root.removeAttribute('aria-busy'); }
        }
    }
    $('ra-refresh').addEventListener('click', () => { loadSummary(); load(); });
    pageSize.addEventListener('change', () => { page=1; load(); });
    $('ra-prev').addEventListener('click', () => { if (!loading && page>1) { page--; load(true); } });
    $('ra-next').addEventListener('click', () => { if (!loading && page<Math.ceil(total/Number(pageSize.value))) { page++; load(true); } });

    if (exportDialog) {
        const submit = $('ra-export-submit'), message = $('ra-export-message'), exportForm = $('ra-export-form');
        let exportFilters = {};
        exportOpen.addEventListener('click', () => {
            exportFilters = {...applied}; $('ra-export-count').textContent = number(total); renderChips($('ra-export-filters'),false);
            if (!Object.keys(applied).length) $('ra-export-filters').textContent='All current application records';
            message.hidden = total <= 10000; message.textContent = 'Please narrow the filters to 10,000 applications or fewer before exporting.';
            submit.disabled = total > 10000 || total === 0;
            exportDialog.showModal();
        });
        exportDialog.querySelectorAll('[data-close-export]').forEach(button => button.addEventListener('click', () => { if (!exporting) exportDialog.close(); }));
        exportDialog.addEventListener('cancel', event => { if (exporting) event.preventDefault(); });
        exportForm.addEventListener('submit', async event => {
            event.preventDefault(); if (exporting || submit.disabled) return;
            exporting=true; submit.disabled=true; message.hidden=true;
            const original=submit.innerHTML; submit.innerHTML='<span class="ra-spinner" aria-hidden="true" style="width:15px;height:15px;border-width:2px;border-top-color:white"></span> Preparing report…';
            exportDialog.querySelectorAll('[data-close-export]').forEach(button => button.disabled=true);
            try {
                const fmt=exportForm.elements.format.value;
                const body=new FormData(); body.set('_token',cfg.csrf);
                Object.entries(exportFilters).forEach(([key,value])=>body.set(key==='post'?'post_applied':key,value));
                const response=await fetch(fmt==='pdf'?cfg.pdfUrl:cfg.excelUrl,{method:'POST',body,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest',Accept:'application/json, application/pdf, text/csv'}});
                const type=response.headers.get('Content-Type')||'';
                if (!response.ok || (fmt==='pdf'?!type.includes('application/pdf'):!type.includes('text/csv'))) throw new Error('The report could not be prepared. Please try again or narrow your filters.');
                const blob=await response.blob(); if (!blob.size) throw new Error('The report is empty. Please refresh and try again.');
                const disposition=response.headers.get('Content-Disposition')||'';
                const fileName=(/filename="?([^";]+)"?/i.exec(disposition)||[])[1]||`recruitment-applications.${fmt==='pdf'?'pdf':'csv'}`;
                const link=document.createElement('a'); const objectUrl=URL.createObjectURL(blob); link.href=objectUrl; link.download=fileName;
                document.body.append(link); link.click(); link.remove(); setTimeout(()=>URL.revokeObjectURL(objectUrl),30000); exportDialog.close();
            } catch (error) { message.textContent=error.message; message.hidden=false; }
            finally { exporting=false; submit.disabled=false; submit.innerHTML=original; exportDialog.querySelectorAll('[data-close-export]').forEach(button=>button.disabled=false); }
        });
    }
    refreshFilterDisplay(); loadSummary(); load();
})();
