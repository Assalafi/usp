(() => {
    'use strict';
    const root = document.getElementById('college-results-app');
    if (!root) return;
    const form = root.querySelector('#cr-filter-form');
    const loading = root.querySelector('#cr-loading');
    const empty = root.querySelector('#cr-empty');
    const wrap = root.querySelector('#cr-table-wrap');
    const tbody = root.querySelector('#cr-rows');
    const pagination = root.querySelector('#cr-pagination');
    const alertBox = root.querySelector('#cr-alert');
    const defaults = JSON.parse(root.dataset.defaults || '{}');
    let state = { ...defaults };
    let busy = false;
    const esc = value => String(value ?? '').replace(/[&<>'"]/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#039;', '"':'&quot;' }[char]));
    const number = value => Number(value || 0).toLocaleString();
    const stageLabels = {};
    root.querySelectorAll('[data-stage]').forEach(card => stageLabels[card.dataset.stage] = card.querySelector('small').textContent);
    function queryString() { const params = new URLSearchParams(); Object.entries(state).forEach(([key, value]) => { if (value !== '' && value !== null && value !== undefined) params.set(key, value); }); return params; }
    function setAlert(message) { alertBox.textContent = message || ''; alertBox.hidden = !message; }
    function setLoading(value) { loading.hidden = !value; if (value) { empty.hidden = true; wrap.hidden = true; pagination.hidden = true; } }
    function syncControls() { Object.entries(state).forEach(([key, value]) => { const input = form.elements[key]; if (input) input.value = value; }); root.querySelector('#cr-session-label').textContent = state.session === 'all' ? 'All sessions' : state.session; }
    function renderSummary(summary) { root.querySelectorAll('[data-summary]').forEach(node => node.textContent = number(summary[node.dataset.summary])); }
    function renderRows(rows, page) {
        tbody.replaceChildren(...rows.map((row, index) => {
            const tr = document.createElement('tr');
            const lecturerId = row.lecturer && row.lecturer !== '—' ? `<small class="cr-person-id">${esc(row.lecturer)}</small>` : '';
            const lecturerName = row.lecturer_name && row.lecturer_name !== row.lecturer ? `<strong>${esc(row.lecturer_name)}</strong>` : `<strong>${esc(row.lecturer || '—')}</strong>`;
            tr.innerHTML = `<td>${((page.current_page - 1) * page.per_page) + index + 1}</td><td><span class="cr-code">${esc(row.code)}</span></td><td class="cr-title"><strong>${esc(row.title || row.code)}</strong><small>${esc(row.session || 'Not uploaded')} ${row.semester ? '· ' + esc(String(row.semester).toLowerCase()) : ''}<span class="cr-stage">${esc(row.status || stageLabels[row.approve] || 'Under review')}</span></small></td><td class="cr-person">${lecturerName}${lecturerId}</td><td>${esc(row.department || '—')}</td><td>${esc(row.faculty || '—')}</td>`;
            return tr;
        }));
        tbody.querySelectorAll('.cr-code').forEach((codeNode, index) => {
            const row = rows[index] || {};
            const sessionParts = String(row.session || '').split('/');
            if (sessionParts.length !== 2 || !sessionParts[0] || !sessionParts[1] || !row.semester || !row.approve || row.approve === 'yet_to_upload') return;
            const link = document.createElement('a');
            link.className = 'cr-result-link';
            link.target = '_blank';
            link.rel = 'noopener';
            link.title = `Open ${row.code || 'course'} result sheet`;
            link.href = `/print-result-pdf2/${encodeURIComponent(row.code)}/${encodeURIComponent(sessionParts[0])}/${encodeURIComponent(sessionParts[1])}/${encodeURIComponent(row.approve)}/${encodeURIComponent(row.semester)}`;
            link.innerHTML = '<i class="fas fa-file-pdf" aria-hidden="true"></i> View result';
            codeNode.insertAdjacentElement('afterend', link);
        });
    }
    function renderPagination(page) {
        root.querySelector('#cr-total').textContent = number(page.total);
        root.querySelector('#cr-page-copy').textContent = page.total ? `Showing ${number(page.from)}–${number(page.to)} of ${number(page.total)} course batches` : 'No results to display';
        pagination.hidden = !page.total;
        pagination.querySelector('[data-page="prev"]').disabled = page.current_page <= 1;
        pagination.querySelector('[data-page="next"]').disabled = page.current_page >= page.last_page;
        root.querySelector('#cr-caption').textContent = page.total ? `${state.status === 'all' ? 'All stages' : (stageLabels[state.status] || 'Selected stage')} · ${state.session === 'all' ? 'all academic sessions' : state.session}` : 'No records match the selected filters.';
    }
    async function load() {
        if (busy) return;
        busy = true; setAlert(''); setLoading(true);
        try {
            const response = await fetch(`${root.dataset.endpoint}?${queryString()}`, { credentials:'same-origin', cache:'no-store', headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} });
            const data = await response.json().catch(() => null);
            if (!response.ok || !data || data.status !== 'ok') throw new Error(data?.message || 'The results could not be loaded. Please try again.');
            renderSummary(data.summary || {}); renderRows(data.rows || [], data.pagination); renderPagination(data.pagination);
            const hasRows = (data.rows || []).length > 0; empty.hidden = hasRows; wrap.hidden = !hasRows; pagination.hidden = !hasRows;
            root.querySelectorAll('[data-stage]').forEach(card => card.setAttribute('aria-pressed', card.dataset.stage === state.status ? 'true' : 'false'));
        } catch (error) { setAlert(error.message || 'The results could not be loaded. Please try again.'); empty.hidden = true; wrap.hidden = true; pagination.hidden = true; }
        finally { setLoading(false); busy = false; }
    }
    form.addEventListener('submit', event => { event.preventDefault(); state = { ...state, search:form.elements.search.value.trim(), session:form.elements.session.value, semester:form.elements.semester.value, faculty:form.elements.faculty.value, department:form.elements.department.value, lecturer:form.elements.lecturer.value, status:form.elements.status.value, page:1 }; load(); });
    root.querySelector('#cr-reset').addEventListener('click', () => { state = { session: defaults.session || '', semester:'', faculty:'', department:'', lecturer:'', search:'', status:'all', page:1 }; syncControls(); load(); });
    root.querySelector('#cr-filter-toggle').addEventListener('click', event => { const hidden = form.hidden; form.hidden = !hidden; event.currentTarget.setAttribute('aria-expanded', String(hidden)); event.currentTarget.querySelector('span').textContent = hidden ? 'Hide filters' : 'Show filters'; });
    root.querySelectorAll('[data-stage]').forEach(card => card.addEventListener('click', () => { state.status = card.dataset.stage; state.page = 1; syncControls(); load(); }));
    pagination.addEventListener('click', event => { const button = event.target.closest('[data-page]'); if (!button || button.disabled) return; state.page = Math.max(1, Number(state.page || 1) + (button.dataset.page === 'next' ? 1 : -1)); load(); });
    const faculty = form.elements.faculty, department = form.elements.department;
    const departmentOptions = Array.from(department.options).map(option => option.cloneNode(true));
    function cascade() { const selected = department.value; department.replaceChildren(...departmentOptions.filter(option => !option.value || !faculty.value || option.dataset.faculty === faculty.value).map(option => option.cloneNode(true))); department.value = Array.from(department.options).some(option => option.value === selected) ? selected : ''; }
    faculty.addEventListener('change', cascade);
    syncControls(); cascade(); load();
})();
