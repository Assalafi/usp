(() => {
    'use strict';
    const root = document.getElementById('rm-workspace');
    if (!root) return;
    const config = JSON.parse(document.getElementById('rm-config').textContent);
    const $ = id => document.getElementById('rm-' + id);
    const dialog = $('dialog');
    const body = $('dialog-body');
    const fmt = n => Number(n).toLocaleString();
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const label = value => String(value || '').toLowerCase().replace(/_/g, ' ').replace(/^\w/, c => c.toUpperCase());
    const lower = value => String(value ?? '').toLowerCase();
    const yes = value => value === true || value === 1 || value === '1';
    const list = value => {
        if (Array.isArray(value)) return value.map(String);
        if (!value) return [];
        try { const parsed = JSON.parse(value); if (Array.isArray(parsed)) return parsed.map(String); } catch (_) {}
        return String(value).split(/\r?\n/).map(v => v.trim()).filter(Boolean);
    };
    const options = values => values.map(v => ({ value:v, text:label(v) }));
    const staffTypes = options(['ACADEMIC','NON_ACADEMIC']);
    const statuses = options(['DRAFT','OPEN','CLOSED','SHORTLISTING','INTERVIEWING','OFFER','FILLED','CANCELLED']);
    const jobTypes = options(['FULL_TIME','PART_TIME','CONTRACT','TEMPORARY']);
    const experience = options(['ENTRY','MID','SENIOR','EXECUTIVE']);
    const yesNo = [{value:'yes',text:'Allowed'},{value:'no',text:'Not allowed'}];
    const kinds = {
        jobs: {title:'Job positions', description:'Manage vacancies and the information shown on the application form.', search:'Search title, department, requirements…', add:'Add position', singular:'position', headers:['No.','Position','Department / section','Employment','Status','Rank','Actions']},
        departments: {title:'Departments and units', description:'Organise the departments available for recruitment.', search:'Search department, section or location…', add:'Add department', singular:'department', headers:['No.','Department','Section / faculty','Location','Actions']},
        sections: {title:'Faculties and sections', description:'Manage the academic and non-academic divisions.', search:'Search by section name…', add:'Add section', singular:'section', headers:['No.','Section','Staff type','Departments','Actions']},
        access: {title:'Staff access', description:'Manage who can review applications, export records and view CVs.', search:'Search name, staff number, department or post…', add:'Grant access', singular:'access rule', headers:['No.','Staff member','Access','Departments','Posts','Additional access','Actions']}
    };
    const initialStats = config.statistics || {};
    const state = {};
    for (const key of Object.keys(kinds)) {
        state[key] = {rows:[], loaded:false, pending:null, error:'', filters:{}, search:'', expanded:false, page:1, size:25};
    }
    state.access.rows = Array.isArray(config.access) ? config.access : [];
    state.access.loaded = true;
    let active = 'jobs', modal = null, searchTimer, toastTimer;

    function errorMessage(data, fallback) {
        const errors = data && data.errors;
        if (errors && typeof errors === 'object') {
            const messages = Object.values(errors).flat().filter(v => typeof v === 'string');
            if (messages.length) return messages.join(' ');
        }
        return typeof data?.message === 'string' ? data.message : fallback;
    }
    async function request(url, method='GET', data, isApi=false) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 25000);
        const headers = {'Accept':'application/json'};
        if (isApi) headers['X-API-Key'] = config.apiKey || '';
        else headers['X-CSRF-TOKEN'] = config.csrf;
        if (data !== undefined) headers['Content-Type'] = 'application/json';
        try {
            const response = await fetch(url, {method, headers, signal:controller.signal, body:data === undefined ? undefined : JSON.stringify(data), credentials:isApi?'omit':'same-origin'});
            const result = await response.json().catch(() => null);
            if (!response.ok || !result || result.success !== true) {
                const fallback = response.status === 403 || response.status === 401 ? 'You do not have access to perform this action.' : 'The recruitment service could not complete this request. Please try again.';
                throw new Error(errorMessage(result, fallback));
            }
            return result;
        } catch (err) {
            if (err.name === 'AbortError') throw new Error('The request took too long. Please try again.');
            if (err instanceof TypeError) throw new Error('Could not connect to the recruitment service. Please try again.');
            throw err;
        } finally { clearTimeout(timer); }
    }
    const api = (path, method='GET', data) => request(config.apiBase + '/' + path, method, data, true);
    const accessApi = (path='', method='GET', data) => request(config.accessBase + (path ? '/' + path : ''), method, data);
    function setStat(key, value) {
        root.querySelectorAll('[data-stat="' + key + '"]').forEach(el => el.textContent = value == null ? '—' : fmt(value));
    }
    function updateCounts() {
        const statMap = {jobs:'jobs_count', departments:'departments_count', sections:'sections_count'};
        for (const key of Object.keys(kinds)) {
            const current = state[key];
            const n = current.loaded ? current.rows.length : initialStats[statMap[key]];
            root.querySelector('[data-tab-count="' + key + '"]').textContent = n == null ? '—' : fmt(n);
            if (current.loaded && statMap[key]) setStat(statMap[key], n);
        }
        if (state.jobs.loaded) setStat('open_jobs_count', state.jobs.rows.filter(j => j.status === 'OPEN').length);
    }
    async function loadStatistics() {
        try {
            const result = await api('statistics');
            Object.assign(initialStats,result.data || {});
            for (const [key,value] of Object.entries(initialStats)) {
                if (typeof value === 'number') setStat(key,value);
            }
            updateCounts();
        } catch (_) {
            // Independently loaded list totals remain available.
        }
    }
    async function load(kind, force=false) {
        const s = state[kind];
        if (s.pending) return s.pending;
        if (s.loaded && !force) return true;
        s.error = '';
        s.pending = (async () => {
            try {
                const result = kind === 'access' ? await accessApi() : await api(kind);
                if (!Array.isArray(result.data)) throw new Error('The records could not be read. Please try again.');
                s.rows = result.data;
                s.loaded = true;
                return true;
            } catch (err) {
                s.error = err.message;
                return false;
            } finally {
                s.pending = null;
                updateCounts();
                renderFilters();
                render();
            }
        })();
        render();
        return s.pending;
    }
    function choices(rows, name='name') {
        return rows.map(r => ({value:String(r.id), text:String(r[name] || 'Unnamed')})).sort((a,b) => a.text.localeCompare(b.text));
    }
    function uniqueChoices(values) {
        return [...new Set(values.filter(Boolean))].sort((a,b) => a.localeCompare(b)).map(v => ({value:v,text:v}));
    }
    function filterDefs(kind) {
        const f = state[kind].filters;
        const sections = choices(state.sections.rows);
        const depRows = state.departments.rows.filter(d => !f.section || String(d.section_id) === f.section);
        const yesNoStatus = [{value:'yes',text:'Yes'},{value:'no',text:'No'}];
        if (kind === 'jobs') return [
            {key:'status',title:'Status',all:'All statuses',opts:statuses,quick:true},
            {key:'section',title:'Section / faculty',all:'All sections',opts:sections},
            {key:'department',title:'Department / unit',all:'All departments',opts:choices(depRows)},
            {key:'staff',title:'Staff type',all:'All staff types',opts:staffTypes},
            {key:'employment',title:'Employment type',all:'All types',opts:jobTypes},
            {key:'experience',title:'Experience level',all:'All levels',opts:experience},
            {key:'content',title:'Applicant information',all:'Any completeness',opts:[{value:'complete',text:'Overview and requirements present'},{value:'incomplete',text:'Missing overview or requirements'}]},
            {key:'urgency',title:'Urgent vacancy',all:'All positions',opts:yesNoStatus}
        ];
        if (kind === 'sections') return [
            {key:'staff',title:'Staff type',all:'All staff types',opts:staffTypes,quick:true},
            {key:'departments',title:'Department assignment',all:'All sections',opts:[{value:'yes',text:'With departments'},{value:'no',text:'Without departments'}]}
        ];
        if (kind === 'departments') return [
            {key:'section',title:'Section / faculty',all:'All sections',opts:sections,quick:true},
            {key:'staff',title:'Staff type',all:'All staff types',opts:staffTypes},
            {key:'location',title:'Location',all:'All locations',opts:uniqueChoices(state.departments.rows.map(d => d.location))}
        ];
        return [
            {key:'access',title:'Access status',all:'All access statuses',opts:[{value:'yes',text:'Allowed'},{value:'no',text:'Blocked'}],quick:true},
            {key:'export',title:'Export records',all:'All export permissions',opts:yesNo},
            {key:'cv',title:'View CVs',all:'All CV permissions',opts:yesNo},
            {key:'department',title:'Department scope',all:'Any department scope',opts:[{value:'__all',text:'All departments'}, ...uniqueChoices(state.access.rows.flatMap(r => list(r.departments)))]},
            {key:'post',title:'Position scope',all:'Any position scope',opts:[{value:'__all',text:'All positions'}, ...uniqueChoices(state.access.rows.flatMap(r => list(r.posts)))]}
        ];
    }
    function optionHtml(opts, selected) {
        return opts.map(o => '<option value="' + esc(o.value) + '"' + (String(o.value) === String(selected ?? '') ? ' selected' : '') + '>' + esc(o.text) + '</option>').join('');
    }
    function filterSelect(def, current) {
        const selected = current.filters[def.key] || '';
        const opts = [{value:'',text:def.all}, ...def.opts];
        if (selected && !opts.some(o => String(o.value) === selected)) opts.push({value:selected,text:'Selected value'});
        const select = '<select data-filter="' + def.key + '" aria-label="' + esc(def.title) + '">' + optionHtml(opts, selected) + '</select>';
        return def.quick ? select : '<label class="rm-field"><span>' + esc(def.title) + '</span>' + select + '</label>';
    }
    function renderFilters() {
        const s = state[active], defs = filterDefs(active);
        const quick = defs.find(d => d.quick);
        $('quick-filter').innerHTML = quick ? filterSelect(quick, s) : '';
        $('advanced').innerHTML = defs.filter(d => !d.quick).map(d => filterSelect(d,s)).join('');
        $('advanced').hidden = !s.expanded;
        $('filter-toggle').setAttribute('aria-expanded', String(s.expanded));
    }
    function renderChips() {
        const s = state[active], defs = filterDefs(active);
        const filtered = defs.filter(d => s.filters[d.key]);
        $('filter-count').textContent = filtered.length;
        $('filter-count').hidden = !filtered.length;
        $('active-filters').innerHTML = filtered.map(d => {
            const value = s.filters[d.key];
            const name = d.opts.find(o => String(o.value) === value)?.text || value;
            return '<button type="button" class="rm-filter-chip" data-remove-filter="' + d.key + '" aria-label="Remove ' + esc(d.title) + ' filter">' + esc(name) + ' <i class="fas fa-times" aria-hidden="true"></i></button>';
        }).join('');
        $('reset').hidden = !filtered.length && !s.search;
    }
    function getFiltered(kind) {
        const s = state[kind], f = s.filters, query = lower(s.search).trim().split(/\s+/).filter(Boolean);
        const matches = (key,value) => !f[key] || String(value ?? '') === f[key];
        const boolMatch = (key,value) => matches(key, value?'yes':'no');
        return s.rows.filter(r => {
            let text = [];
            if (kind === 'jobs') {
                const d = r.department || state.departments.rows.find(d => String(d.id) === String(r.department_id)) || {};
                const section = d.section || state.sections.rows.find(s => String(s.id) === String(d.section_id)) || {};
                const complete = !!String(r.description || '').trim() && list(r.requirements).length > 0;
                if (!matches('status',r.status) || !matches('staff',r.staff_type) || !matches('employment',r.job_type) || !matches('experience',r.experience_level) || !matches('section',d.section_id || section.id) || !matches('department',r.department_id) || !matches('content',complete?'complete':'incomplete') || !boolMatch('urgency',yes(r.is_urgent))) return false;
                text = [r.title,d.name,section.name,r.location,r.description,...list(r.requirements),...list(r.tags),r.hiring_manager];
            } else if (kind === 'departments') {
                const section = r.section || state.sections.rows.find(s => String(s.id) === String(r.section_id)) || {};
                if (!matches('section',r.section_id) || !matches('staff',section.staff_type) || !matches('location',r.location)) return false;
                text = [r.name, section.name, r.location];
            } else if (kind === 'sections') {
                if (!matches('staff',r.staff_type) || !boolMatch('departments',Number(r.departments_count)>0)) return false;
                text = [r.name,label(r.staff_type)];
            } else {
                const departments = list(r.departments), posts = list(r.posts);
                const scopeMatch = (key,values) => !f[key] || (f[key] === '__all' ? !values.length : values.includes(f[key]));
                if (!boolMatch('access',yes(r.can_access)) || !boolMatch('export',yes(r.can_export)) || !boolMatch('cv',yes(r.can_view_cv)) || !scopeMatch('department',departments) || !scopeMatch('post',posts)) return false;
                text = [r.name,r.username,...departments,...posts];
            }
            const haystack = lower(text.join(' '));
            return query.every(word => haystack.includes(word));
        });
    }
    const pill = (value, tone='') => '<span class="rm-pill ' + esc(tone) + '">' + esc(value) + '</span>';
    const sub = value => value ? '<span class="rm-cell-sub">' + esc(value) + '</span>' : '';
    const title = value => '<strong class="rm-cell-title">' + esc(value || 'Not specified') + '</strong>';
    const td = (name, content, cls='') => '<td data-label="' + esc(name) + '" class="' + cls + '">' + content + '</td>';
    const action = (type,id,labelText,icon,primary=false) => '<button type="button" class="rm-button ' + (primary?'rm-primary':'rm-secondary') + '" data-action="' + type + '" data-id="' + esc(id) + '"><i class="fas ' + icon + '" aria-hidden="true"></i>' + esc(labelText) + '</button>';
    function rowActions(kind,id) {
        return '<div class="rm-row-actions">' + (kind === 'jobs' || kind === 'access' ? action('view',id,'Details','fa-eye') : '') + action('edit',id,'Edit','fa-pen') + '<button type="button" class="rm-icon-button" data-action="delete" data-id="' + esc(id) + '" title="' + (kind==='access'?'Remove access':'Delete record') + '" aria-label="' + (kind==='access'?'Remove access':'Delete record') + '"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></div>';
    }
    function scopeCell(values, noun) {
        const items = list(values);
        return items.length ? title(fmt(items.length) + ' selected') + sub(items.slice(0,2).join(', ') + (items.length>2?' +' + (items.length-2):'')) : pill('All ' + noun,'rm-info');
    }
    function rowHtml(kind,r,index) {
        let cells = td('No.', '<span class="rm-cell-number">' + fmt(index) + '</span>', 'rm-index');
        if (kind === 'jobs') {
            const d = r.department || {};
            const staff = label(r.staff_type);
            const contentHint = !String(r.description || '').trim() || !list(r.requirements).length ? 'Overview or requirements missing' : '';
            const tone = ['OPEN','FILLED'].includes(r.status)?'rm-good':['CANCELLED','CLOSED'].includes(r.status)?'rm-bad':r.status==='DRAFT'?'rm-warn':'rm-info';
            cells += td('Position','<button class="rm-title-button" type="button" data-action="view" data-id="' + esc(r.id) + '">' + esc(r.title) + '</button>' + sub(staff) + (contentHint?sub(contentHint):''),'rm-main-cell');
            cells += td('Department / section', title(d.name || 'Not assigned') + sub(d.section?.name));
            cells += td('Employment', title(label(r.job_type)) + sub(label(r.experience_level)));
            cells += td('Status', pill(label(r.status),tone) + sub(r.application_deadline ? 'Deadline: ' + String(r.application_deadline).slice(0,10) : ''));
            cells += td('Rank',title(r.rank_order ?? '—'));
        } else if (kind === 'departments') {
            cells += td('Department', title(r.name),'rm-main-cell');
            cells += td('Section / faculty',title(r.section?.name || 'Not assigned') + sub(label(r.section?.staff_type)));
            cells += td('Location',esc(r.location || 'Not specified'));
        } else if (kind === 'sections') {
            cells += td('Section',title(r.name),'rm-main-cell');
            cells += td('Staff type',pill(label(r.staff_type),'rm-info'));
            cells += td('Departments',title(fmt(r.departments_count ?? 0)));
        } else {
            cells += td('Staff member',title(r.name) + sub(r.username),'rm-main-cell');
            cells += td('Access',yes(r.can_access)?pill('Allowed','rm-good'):pill('Blocked','rm-bad'));
            cells += td('Departments',scopeCell(r.departments,'departments'));
            cells += td('Posts',scopeCell(r.posts,'positions'));
            cells += td('Additional access',pill(yes(r.can_export)?'Export allowed':'No export',yes(r.can_export)?'rm-good':'') + '<div style="height:4px"></div>' + pill(yes(r.can_view_cv)?'CV allowed':'No CV access',yes(r.can_view_cv)?'rm-good':''));
        }
        return '<tr>' + cells + td('Actions',rowActions(kind,r.id),'rm-action-cell') + '</tr>';
    }
    function showState(icon,heading,description,button='') {
        $('state').hidden = false;
        $('table-wrap').hidden = true;
        $('pagination').hidden = true;
        $('state').innerHTML = (icon==='spinner'?'<span class="rm-spinner" aria-hidden="true"></span>':'<span class="rm-state-icon"><i class="fas ' + icon + '" aria-hidden="true"></i></span>') + '<strong>' + esc(heading) + '</strong><p>' + esc(description) + '</p>' + button;
    }
    function render() {
        const s = state[active], kind = kinds[active];
        $('refresh').disabled = !!s.pending;
        $('refresh').querySelector('span').textContent = s.pending?'Refreshing…':'Refresh';
        $('add').disabled = !!s.pending && !s.loaded;
        $('batch').hidden = active !== 'jobs';
        $('batch').disabled = !state.jobs.loaded || !state.jobs.rows.length;
        $('message').hidden = !(s.error && s.loaded);
        $('message').textContent = s.error && s.loaded ? 'Could not refresh. Showing the last loaded records. ' + s.error : '';
        renderChips();
        if (!s.loaded) {
            $('result-count').textContent = s.error?'Records unavailable':'Loading records…';
            showState(s.error?'fa-exclamation-circle':'spinner',s.error?'Could not load records':'Loading ' + kind.title.toLowerCase(),s.error || 'Please wait a moment.',s.error?'<button type="button" class="rm-button rm-secondary" data-retry>Try again</button>':'');
            return;
        }
        const rows = getFiltered(active), total = s.rows.length, pages = Math.max(1,Math.ceil(rows.length/s.size));
        s.page = Math.min(Math.max(s.page,1),pages);
        $('result-count').textContent = fmt(rows.length) + ' of ' + fmt(total) + ' ' + (total===1?kind.singular:kind.singular+'s');
        if (!rows.length) {
            showState('fa-search',total?'No matching records':'No records yet',total?'Try another search or clear the filters.':'Use the ' + kind.add.toLowerCase() + ' button to get started.',total?'<button type="button" class="rm-button rm-secondary" data-clear>Clear filters</button>':'');
            return;
        }
        const start = (s.page-1)*s.size, end = Math.min(start+s.size,rows.length);
        $('state').hidden = true;
        $('table-wrap').hidden = false;
        $('pagination').hidden = false;
        $('thead').innerHTML = '<tr>' + kind.headers.map(h => '<th scope="col">' + esc(h) + '</th>').join('') + '</tr>';
        $('tbody').innerHTML = rows.slice(start,end).map((r,i) => rowHtml(active,r,start+i+1)).join('');
        $('page-size').value = String(s.size);
        $('page-range').textContent = 'Showing ' + fmt(start+1) + '–' + fmt(end) + ' of ' + fmt(rows.length);
        $('page-number').textContent = 'Page ' + fmt(s.page) + ' of ' + fmt(pages);
        $('prev').disabled = s.page===1;
        $('next').disabled = s.page===pages;
    }
    function switchTab(kind, writeHash=true) {
        if (!kinds[kind]) return;
        clearTimeout(searchTimer);
        active = kind;
        const s = state[kind], def = kinds[kind];
        root.querySelectorAll('[data-tab]').forEach(el => {
            const selected = el.dataset.tab === kind;
            el.setAttribute('aria-selected',String(selected)); el.tabIndex = selected?0:-1;
        });
        $('records').setAttribute('aria-labelledby','rm-tab-' + kind);
        $('list-title').textContent = def.title;
        $('list-description').textContent = def.description;
        $('add').querySelector('span').textContent = def.add;
        $('search').placeholder = def.search;
        $('search').value = s.search;
        if (writeHash) history.replaceState(null,'',location.pathname + location.search + '#' + kind);
        renderFilters();
        render();
        if (!s.loaded && !s.pending) load(kind);
    }
    function clearFilters() {
        const s = state[active];
        s.search = ''; s.filters = {}; s.page = 1;
        $('search').value = '';
        renderFilters(); render();
    }
    function changeFilter(key,value) {
        const s = state[active];
        if (value) s.filters[key] = value; else delete s.filters[key];
        if (active==='jobs' && key==='section') delete s.filters.department;
        s.page=1;
        renderFilters(); render();
    }
    function toast(message) {
        clearTimeout(toastTimer);
        $('toast').textContent = message;
        $('toast').hidden = false;
        toastTimer = setTimeout(() => $('toast').hidden=true,4200);
    }

    function openDialog(settings) {
        modal = {...settings, busy:false, dirty:false};
        dialog.classList.toggle('rm-compact',!!settings.compact);
        $('dialog-kicker').textContent = settings.kicker || 'Recruitment management';
        $('dialog-title').textContent = settings.title;
        $('dialog-subtitle').textContent = settings.subtitle || '';
        body.innerHTML = settings.html;
        $('dialog-feedback').hidden = true;
        $('dialog-cancel').textContent = settings.save?'Cancel':'Close';
        $('dialog-save').hidden = !settings.save;
        $('dialog-save').className = 'rm-button ' + (settings.danger?'rm-danger':'rm-primary');
        $('dialog-save').textContent = settings.saveText || 'Save changes';
        $('dialog-save').disabled = false;
        $('dialog-x').disabled = false;
        $('dialog-cancel').disabled = false;
        if (!dialog.open) dialog.showModal();
        body.scrollTop = 0;
        $('dialog-x').focus({preventScroll:true});
    }
    function closeDialog(force=false) {
        if (modal?.busy) return;
        if (!force && modal?.dirty && !window.confirm('Discard your unsaved changes?')) return;
        dialog.close();
        modal=null;
    }
    function feedback(message) {
        $('dialog-feedback').textContent = message;
        $('dialog-feedback').hidden = !message;
    }
    function control(name) { return body.querySelector('[name="' + name + '"]'); }
    function value(name) { return control(name)?.value.trim() || ''; }
    function field(name,caption,html,extra='',help='') {
        return '<label class="rm-field ' + extra + '"><span>' + esc(caption) + '</span>' + html + (help?'<small>' + esc(help) + '</small>':'') + '</label>';
    }
    function input(name,caption,val='',cfg={}) {
        return field(name,caption,'<input name="' + name + '" type="' + (cfg.type || 'text') + '" value="' + esc(val ?? '') + '"' + (cfg.placeholder?' placeholder="' + esc(cfg.placeholder) + '"':'') + (cfg.required?' required':'') + (cfg.type==='number'?' min="1" max="99" step="1"':'') + (cfg.max?' maxlength="' + cfg.max + '"':'') + '>',cfg.full?'rm-full':'',cfg.help);
    }
    function select(name,caption,opts,selected,cfg={}) {
        return field(name,caption,'<select name="' + name + '"' + (cfg.required?' required':'') + '>' + optionHtml(cfg.placeholder?[{value:'',text:cfg.placeholder},...opts]:opts,selected) + '</select>',cfg.full?'rm-full':'',cfg.help);
    }
    function textarea(name,caption,val='',cfg={}) {
        return field(name,caption,'<textarea name="' + name + '" class="' + (cfg.overview?'rm-overview':'') + '" placeholder="' + esc(cfg.placeholder || '') + '">' + esc(val) + '</textarea>',cfg.full?'rm-full':'',cfg.help);
    }
    function check(name,caption,checked,description='') {
        return '<label class="rm-check"><input type="checkbox" name="' + name + '"' + (checked?' checked':'') + '><span><strong>' + esc(caption) + '</strong>' + (description?'<small>' + esc(description) + '</small>':'') + '</span></label>';
    }
    function find(kind,id) { return state[kind].rows.find(r=>String(r.id)===String(id)); }
    function assert(condition,message,fieldName) {
        if (condition) return;
        const el = fieldName && control(fieldName);
        if (el) {
            const panel = el.closest('[data-editor-panel]');
            if (panel) editorTab(panel.dataset.editorPanel);
            el.focus({preventScroll:true}); el.scrollIntoView({block:'nearest'});
        }
        throw new Error(message);
    }
    async function refreshAfter(kind) {
        if (kind==='sections') await Promise.all(['sections','departments','jobs'].map(k=>load(k,true)));
        else if (kind==='departments') await Promise.all(['sections','departments','jobs'].map(k=>load(k,true)));
        else await load(kind,true);
    }
    async function openSmallEditor(kind, record=null) {
        const editing = !!record, r = record || {};
        if (kind==='departments' && !state.sections.loaded) {
            if (!await load('sections')) { toast('Sections could not be loaded. Please try again.'); return; }
        }
        const section = kind==='sections';
        if (!section && !state.sections.rows.length) { toast('Create a section before adding a department.'); return; }
        const name = section?'section':'department';
        const html = '<div class="rm-form-grid">' +
            input('name',section?'Section name *':'Department / unit name *',r.name,{required:true,full:true,max:255,placeholder:section?'e.g. Faculty of Sciences':'e.g. Computer Science'}) +
            (section?select('staff_type','Staff type *',staffTypes,r.staff_type || 'ACADEMIC',{full:true,required:true}):
                select('section_id','Section / faculty *',choices(state.sections.rows),r.section_id || '',{required:true,full:true,placeholder:'Choose a section'}) +
                input('location','Location',r.location || 'University of Maiduguri',{full:true,max:255})) + '</div>';
        openDialog({title:editing?'Edit ' + name:'Add ' + name,subtitle:editing?r.name:'Complete the details below.',compact:true,html,saveText:editing?'Save changes':'Create ' + name,
            save:async () => {
                assert(value('name'),'Enter the ' + name + ' name.','name');
                if (!section) assert(value('section_id'),'Choose a section.','section_id');
                const data = section?{name:value('name'),staff_type:value('staff_type')}:{name:value('name'),section_id:value('section_id'),location:value('location') || 'University of Maiduguri'};
                await api(kind + (editing?'/' + encodeURIComponent(r.id):''),editing?'PUT':'POST',data);
                return {message:editing?'Changes saved.':label(name) + ' created.',refresh:kind};
            }
        });
    }
    function editorTab(key) {
        body.querySelectorAll('[data-editor-tab]').forEach(el=>{
            const on = el.dataset.editorTab===key;
            el.setAttribute('aria-selected',String(on));
        });
        body.querySelectorAll('[data-editor-panel]').forEach(el=>el.hidden=el.dataset.editorPanel!==key);
    }
    function dateValue(v) { return v?String(v).slice(0,10):''; }
    function editorPanel(key,heading,description,fields,visible=false) {
        return '<section class="rm-editor-panel" data-editor-panel="' + key + '"' + (visible?'':' hidden') + '><h3>' + esc(heading) + '</h3><p>' + esc(description) + '</p><div class="rm-form-grid">' + fields + '</div></section>';
    }
    async function openJobEditor(record=null) {
        if (!state.departments.loaded && !await load('departments')) { toast('Departments could not be loaded. Please try again.'); return; }
        if (!state.departments.rows.length) { toast('Create a department before adding a position.'); return; }
        const j = record || {}, editing = !!record;
        const departments = state.departments.rows.map(d=>({value:String(d.id),text:d.name + (d.section?.name?' — ' + d.section.name:'')})).sort((a,b)=>a.text.localeCompare(b.text));
        const nav = '<div class="rm-editor-nav" role="tablist" aria-label="Position details">' + [['basic','Position details'],['content','Application content'],['publishing','Publishing']].map((v,i)=>'<button type="button" role="tab" data-editor-tab="' + v[0] + '" aria-selected="' + (i===0?'true':'false') + '">' + v[1] + '</button>').join('') + '</div>';
        const basic = input('title','Position title *',j.title,{full:true,required:true,max:255,placeholder:'e.g. Assistant Lecturer'}) +
            select('department_id','Department / unit *',departments,j.department_id || '',{full:true,required:true,placeholder:'Choose a department'}) +
            select('staff_type','Staff type',staffTypes,j.staff_type || 'ACADEMIC') +
            select('job_type','Employment type',jobTypes,j.job_type || 'FULL_TIME') +
            select('experience_level','Experience level',experience,j.experience_level || 'ENTRY') +
            input('location','Location',j.location || 'University of Maiduguri',{max:255}) +
            input('hiring_manager','Hiring manager',j.hiring_manager,{max:255}) +
            input('hiring_manager_email','Hiring manager email',j.hiring_manager_email,{type:'email',max:255});
        const content = textarea('description','Role overview',j.description,{overview:true,full:true,placeholder:'Describe the position and the role of the successful applicant.',help:'Shown under Role Overview when an applicant selects this position.'}) +
            textarea('requirements','Requirements',list(j.requirements).join('\n'),{full:true,placeholder:'Enter one requirement per line',help:'Shown under Requirements on the applicant form. Enter one requirement per line.'}) +
            textarea('responsibilities','Responsibilities',list(j.responsibilities).join('\n'),{placeholder:'One responsibility per line',help:'One item per line.'}) +
            textarea('qualifications','Qualifications',list(j.qualifications).join('\n'),{placeholder:'One qualification per line',help:'One item per line.'}) +
            textarea('benefits','Benefits',list(j.benefits).join('\n'),{placeholder:'One benefit per line',help:'One item per line.'}) +
            input('tags','Tags',list(j.tags).join(', '),{help:'Separate tags with commas.'});
        const publishing = select('status','Recruitment status',statuses,j.status || 'DRAFT',{help:'An open position can be selected by applicants while its deadline has not passed.'}) +
            input('rank_order','Rank order',j.rank_order ?? 99,{type:'number',help:'1 is the highest priority.'}) +
            input('posted_date','Posted date',dateValue(j.posted_date),{type:'date'}) +
            input('application_deadline','Application deadline',dateValue(j.application_deadline),{type:'date'}) +
            input('closed_date','Closed date',dateValue(j.closed_date),{type:'date'}) +
            '<div class="rm-full rm-check-row">' + check('is_remote','Remote position',yes(j.is_remote)) + check('is_urgent','Urgent vacancy',yes(j.is_urgent)) + '</div>';
        openDialog({
            title:editing?'Edit position':'Create a position', subtitle:editing?j.title:'Provide the vacancy details, applicant content and publishing settings.', kicker:'Job positions',
            html: nav + editorPanel('basic','Position details','Identify the role and where it belongs.',basic,true) +
                editorPanel('content','Application content','Edit the information used by the recruitment portal.',content) +
                editorPanel('publishing','Publishing settings','Control visibility, dates and position priority.',publishing),
            saveText:editing?'Save position':'Create position',
            save:async () => {
                assert(value('title'),'Enter the position title.','title');
                assert(value('department_id'),'Choose a department.','department_id');
                assert(!value('hiring_manager_email') || control('hiring_manager_email').validity.valid,'Enter a valid hiring manager email.','hiring_manager_email');
                const rank=Number(value('rank_order'));
                assert(Number.isInteger(rank) && rank>=1 && rank<=99,'Rank must be a whole number from 1 to 99.','rank_order');
                const data = {
                    title:value('title'), department_id:value('department_id'), staff_type:value('staff_type'),
                    job_type:value('job_type'), experience_level:value('experience_level'), status:value('status'),
                    location:value('location') || 'University of Maiduguri', description:value('description'),
                    requirements:list(value('requirements')), responsibilities:list(value('responsibilities')),
                    qualifications:list(value('qualifications')), benefits:list(value('benefits')),
                    tags:value('tags').split(',').map(s=>s.trim()).filter(Boolean),
                    rank_order:rank, hiring_manager:value('hiring_manager') || null, hiring_manager_email:value('hiring_manager_email') || null,
                    posted_date:value('posted_date') || null, application_deadline:value('application_deadline') || null, closed_date:value('closed_date') || null,
                    is_remote:control('is_remote').checked, is_urgent:control('is_urgent').checked
                };
                await api('jobs' + (editing?'/' + encodeURIComponent(j.id):''),editing?'PUT':'POST',data);
                return {message:editing?'Position updated.':'Position created.',refresh:'jobs'};
            }
        });
    }
    function previewMeta(labelText,content) {
        return '<div><small>' + esc(labelText) + '</small><strong>' + esc(content || 'Not specified') + '</strong></div>';
    }
    function previewSection(heading,content,isList=false) {
        const items = isList?list(content):[];
        const text = isList && items.length?'<ul>' + items.map(item=>'<li>' + esc(item) + '</li>').join('') + '</ul>':'<p>' + esc(isList?'Not specified':content || 'Not specified') + '</p>';
        return '<section class="rm-preview-section"><h3>' + esc(heading) + '</h3>' + text + '</section>';
    }
    function jobPreview(j) {
        const meta = [['Department',j.department?.name],['Section',j.department?.section?.name],['Staff type',label(j.staff_type)],['Employment',label(j.job_type)],['Experience',label(j.experience_level)],['Status',label(j.status)],['Rank',String(j.rank_order ?? '—')],['Location',j.location],['Application deadline',dateValue(j.application_deadline)],['Posted date',dateValue(j.posted_date)],['Closed date',dateValue(j.closed_date)],['Hiring manager',j.hiring_manager],['Manager email',j.hiring_manager_email],['Flags',[yes(j.is_urgent)?'Urgent':'',yes(j.is_remote)?'Remote':''].filter(Boolean).join(', ') || 'Standard'],['Tags',list(j.tags).join(', ')]];
        openDialog({title:j.title,kicker:'Position details',subtitle:'Review the vacancy before making changes.',html:'<div class="rm-preview-meta">' + meta.map(v=>previewMeta(v[0],v[1])).join('') + '</div>' +
            previewSection('Role overview',j.description) + previewSection('Requirements',j.requirements,true) + previewSection('Responsibilities',j.responsibilities,true) + previewSection('Qualifications',j.qualifications,true) + previewSection('Benefits',j.benefits,true),
            saveText:'Edit position',save:async()=>{ await openJobEditor(j); return {stay:true}; }
        });
    }
    function accessPreview(r) {
        openDialog({title:r.name,kicker:'Staff access',subtitle:r.username,html:'<div class="rm-preview-meta">' + previewMeta('Recruitment access',yes(r.can_access)?'Allowed':'Blocked') + previewMeta('Export',yes(r.can_export)?'Allowed':'Not allowed') + previewMeta('View CVs',yes(r.can_view_cv)?'Allowed':'Not allowed') + '</div>' +
            previewSection('Departments',list(r.departments).length?r.departments:['All departments'],true) + previewSection('Positions',list(r.posts).length?r.posts:['All positions'],true),
            saveText:'Edit access',save:async()=>{ await openAccessEditor(r); return {stay:true}; }
        });
    }
    function scopeMarkup(key,caption,items,selected) {
        const values = [...new Set([...items,...selected])].sort((a,b)=>a.localeCompare(b));
        return '<section class="rm-scope" data-scope="' + key + '"><div class="rm-scope-header"><strong>' + esc(caption) + '</strong><button type="button" class="rm-text-button" data-scope-clear>Clear</button></div><input type="search" aria-label="Search ' + esc(caption.toLowerCase()) + '" placeholder="Find ' + esc(caption.toLowerCase()) + '" data-scope-search><div class="rm-scope-list">' +
            values.map(v=>'<label><input type="checkbox" data-scope-value value="' + esc(v) + '"' + (selected.includes(v)?' checked':'') + '><span>' + esc(v) + '</span></label>').join('') +
            '</div><span class="rm-scope-note" data-scope-note></span></section>';
    }
    function scopeLabels() {
        body.querySelectorAll('[data-scope]').forEach(el=>{
            const count=el.querySelectorAll('[data-scope-value]:checked').length;
            el.querySelector('[data-scope-note]').textContent = count?fmt(count) + ' selected':'No selection — all allowed';
        });
    }
    let userTimer, userSequence=0;
    async function searchUsers(query, box) {
        const seq=++userSequence;
        if (query.length<2) { box.innerHTML='<span class="rm-cell-sub">Type at least two characters.</span>'; return; }
        box.innerHTML='<span class="rm-cell-sub">Searching staff…</span>';
        try {
            const result=await accessApi('users?q=' + encodeURIComponent(query));
            if (seq!==userSequence || !box.isConnected) return;
            const rows=Array.isArray(result.data)?result.data:[];
            box.innerHTML=rows.length?rows.map(r=>'<button type="button" data-user="' + esc(r.username) + '" data-user-name="' + esc(r.name) + '" class="rm-user-result">' + esc(r.name) + '<small>' + esc(r.username) + '</small></button>').join(''):'<span class="rm-cell-sub">No matching staff members.</span>';
        } catch(err) { if(seq===userSequence && box.isConnected) box.textContent=err.message; }
    }
    async function openAccessEditor(record=null) {
        const editing=!!record, r=record || {};
        openDialog({title:editing?'Edit staff access':'Grant staff access',kicker:'Staff access',subtitle:editing?r.name + ' · ' + r.username:'Choose a staff member, then set the access they need.',html:'<div class="rm-state"><span class="rm-spinner"></span><strong>Loading available departments and positions</strong></div>'});
        const current=modal;
        try {
            const [depts,posts]=await Promise.all([accessApi('departments'),accessApi('posts')]);
            if(modal!==current || !dialog.open) return;
            if(!Array.isArray(depts.data) || !Array.isArray(posts.data) || !depts.data.length || !posts.data.length) throw new Error('Department or position options are unavailable. Access has not been changed. Please try again.');
            const user = editing?'<div class="rm-selected-user"><strong>' + esc(r.name) + '</strong>' + sub(r.username) + '</div>':
                '<div class="rm-form-section"><h3>Staff member</h3><label class="rm-field"><span>Find a staff member *</span><input type="search" id="rm-user-search" placeholder="Search name or staff number" autocomplete="off"></label><input type="hidden" name="username"><div id="rm-user-results" class="rm-user-results" aria-live="polite"><span class="rm-cell-sub">Type at least two characters.</span></div><div id="rm-user-selected" class="rm-selected-user" hidden></div></div>';
            const permissions='<section class="rm-form-section"><h3>Access options</h3><p>Choose what this staff member can do.</p><div class="rm-form-grid">' +
                check('can_access','Review applications',editing?yes(r.can_access):true,'Open the recruitment page.') +
                check('can_export','Export records',yes(r.can_export),'Download applicant reports.') +
                check('can_view_cv','View CVs',yes(r.can_view_cv),'Read applicant CVs.') + '</div></section>';
            const scopes='<section class="rm-form-section"><h3>Assigned departments and positions</h3><p>Select individual entries to limit access. Leaving a list empty means all entries in that list are allowed.</p><div class="rm-form-grid">' +
                scopeMarkup('departments','Departments',depts.data.map(String),list(r.departments)) +
                scopeMarkup('posts','Positions',posts.data.map(String),list(r.posts)) + '</div></section>';
            openDialog({title:editing?'Edit staff access':'Grant staff access',kicker:'Staff access',subtitle:editing?r.name + ' · ' + r.username:'Choose a staff member, then set the access they need.',
                html:user + permissions + scopes,saveText:editing?'Save access':'Grant access',
                save:async()=>{
                    const username=editing?r.username:value('username');
                    assert(username,'Select a staff member from the search results.');
                    const assigned=key=>Array.from(body.querySelectorAll('[data-scope="' + key + '"] [data-scope-value]:checked')).map(el=>el.value);
                    const data={username,can_access:control('can_access').checked,can_export:control('can_export').checked,can_view_cv:control('can_view_cv').checked,departments:assigned('departments'),posts:assigned('posts')};
                    await accessApi(editing?'update/' + encodeURIComponent(r.id):'store','POST',data);
                    return {message:'Staff access saved.',refresh:'access'};
                }
            });
            scopeLabels();
        } catch(err) {
            if(modal!==current || !dialog.open) return;
            body.innerHTML='<div class="rm-confirm-note"><strong>Access options could not be loaded</strong>' + esc(err.message) + '</div>';
        }
    }
    function openDelete(kind,r) {
        const isAccess=kind==='access', name=kind==='jobs'?r.title:r.name;
        const notes={jobs:'A position with existing applications cannot be deleted.',departments:'A department with existing positions cannot be deleted.',sections:'A section with existing departments cannot be deleted.',access:'This staff member will lose their recruitment access rule.'};
        openDialog({title:isAccess?'Remove staff access?':'Delete ' + kinds[kind].singular + '?',compact:true,danger:true,kicker:'Confirm action',subtitle:'Review this action before continuing.',html:'<div class="rm-confirm-note"><strong>' + esc(name) + '</strong>' + esc(notes[kind]) + '</div>',saveText:isAccess?'Remove access':'Delete record',
            save:async()=>{
                if(isAccess) await accessApi('delete/' + encodeURIComponent(r.id),'POST');
                else await api(kind + '/' + encodeURIComponent(r.id),'DELETE');
                return {message:isAccess?'Access removed.':'Record deleted.',refresh:kind};
            }
        });
    }
    function openBatch() {
        const titles=uniqueChoices(state.jobs.rows.map(j=>j.title));
        openDialog({title:'Update position ranks',compact:true,kicker:'Bulk rank update',subtitle:'Change the rank for every position with the same title, across all departments.',html:'<div class="rm-form-grid">' +
            select('title','Position title *',titles,'',{full:true,placeholder:'Choose a position',required:true}) +
            input('rank_order','New rank *','',{full:true,type:'number',required:true,help:'Use a number from 1 to 99. 1 is highest.'}) +
            '<div class="rm-full rm-selected-user" id="rm-batch-preview">Select a position to see how many records will be updated.</div></div>',saveText:'Update all matching positions',
            save:async()=>{
                const title=value('title'), rank=Number(value('rank_order'));
                assert(title,'Choose a position title.','title');
                assert(Number.isInteger(rank) && rank>=1 && rank<=99,'Enter a whole number from 1 to 99.','rank_order');
                await api('jobs/batch-rank','POST',{title,rank_order:rank});
                return {message:'Ranks updated for matching positions.',refresh:'jobs'};
            }
        });
    }
    function addRecord() {
        if(active==='jobs') openJobEditor();
        else if(active==='access') openAccessEditor();
        else openSmallEditor(active);
    }
    function rowAction(button) {
        const r=find(active,button.dataset.id);
        if(!r) return;
        const type=button.dataset.action;
        if(type==='delete') openDelete(active,r);
        else if(type==='view') active==='jobs'?jobPreview(r):accessPreview(r);
        else if(active==='jobs') openJobEditor(r);
        else if(active==='access') openAccessEditor(r);
        else openSmallEditor(active,r);
    }
    root.addEventListener('click',event=>{
        const btn=event.target.closest('button');
        if(!btn || btn.disabled) return;
        if(btn.dataset.summaryTab) {
            const kind=btn.dataset.summaryTab, s=state[kind];
            s.filters={};s.search='';s.page=1;
            if(btn.dataset.summaryStatus) s.filters.status=btn.dataset.summaryStatus;
            switchTab(kind);
            $('records').scrollIntoView({block:'nearest',behavior:'smooth'});
        } else if(btn.dataset.tab) switchTab(btn.dataset.tab);
        else if(btn.dataset.action) rowAction(btn);
        else if(btn.dataset.removeFilter) changeFilter(btn.dataset.removeFilter,'');
        else if(btn.hasAttribute('data-clear') || btn.id==='rm-reset') clearFilters();
        else if(btn.hasAttribute('data-retry') || btn.id==='rm-refresh') { load(active,true); loadStatistics(); }
        else if(btn.id==='rm-add') addRecord();
        else if(btn.id==='rm-batch') openBatch();
        else if(btn.id==='rm-filter-toggle') { state[active].expanded=!state[active].expanded; renderFilters(); }
        else if(btn.id==='rm-prev' || btn.id==='rm-next') {
            state[active].page += btn.id==='rm-prev'?-1:1; render();
            $('table-wrap').scrollIntoView({block:'nearest'});
        }
    });
    root.addEventListener('change',event=>{
        if(event.target.dataset.filter) changeFilter(event.target.dataset.filter,event.target.value);
        if(event.target.id==='rm-page-size') { state[active].size=Number(event.target.value);state[active].page=1;render(); }
    });
    $('search').addEventListener('input',event=>{
        const s=state[active];s.search=event.target.value;s.page=1;clearTimeout(searchTimer);searchTimer=setTimeout(render,120);
    });
    root.querySelector('.rm-tabs').addEventListener('keydown',event=>{
        const tabs=Array.from(root.querySelectorAll('[data-tab]'));
        if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
        event.preventDefault();
        const i=tabs.findIndex(el=>el.dataset.tab===active);
        const next=event.key==='Home'?0:event.key==='End'?tabs.length-1:(i+(event.key==='ArrowRight'?1:-1)+tabs.length)%tabs.length;
        switchTab(tabs[next].dataset.tab);tabs[next].focus();
    });
    $('dialog-x').addEventListener('click',()=>closeDialog());
    $('dialog-cancel').addEventListener('click',()=>closeDialog());
    dialog.addEventListener('cancel',event=>{event.preventDefault();closeDialog();});
    body.addEventListener('click',event=>{
        const el=event.target.closest('button');
        if(!el || modal?.busy) return;
        if(el.dataset.editorTab) editorTab(el.dataset.editorTab);
        if(el.hasAttribute('data-scope-clear')) {
            el.closest('[data-scope]').querySelectorAll('[data-scope-value]').forEach(c=>c.checked=false);
            modal.dirty=true;scopeLabels();
        }
        if(el.dataset.user) {
            control('username').value=el.dataset.user;
            $('user-selected').textContent=(el.dataset.userName || '') + ' (' + el.dataset.user + ')';
            $('user-selected').hidden=false;
            $('user-results').innerHTML='';
            $('user-search').value='';
            userSequence++;modal.dirty=true;
        }
    });
    body.addEventListener('input',event=>{
        if(!modal || modal.busy) return;
        const el=event.target;
        if(el.id==='rm-user-search') {
            clearTimeout(userTimer);userSequence++;control('username').value='';$('user-selected').hidden=true;
            const box=$('user-results'), query=el.value.trim();
            userTimer=setTimeout(()=>searchUsers(query,box),250);
            return;
        }
        if(el.hasAttribute('data-scope-search')) {
            const q=lower(el.value);
            el.closest('[data-scope]').querySelectorAll('.rm-scope-list label').forEach(l=>l.hidden=!lower(l.textContent).includes(q));
            return;
        }
        modal.dirty=true;
        if(el.hasAttribute('data-scope-value')) scopeLabels();
        if($('batch-preview')) {
            const n=state.jobs.rows.filter(j=>j.title===value('title')).length;
            $('batch-preview').textContent=value('title')?fmt(n) + ' matching positions will be updated.':'Select a position to see how many records will be updated.';
        }
    });
    $('dialog-form').addEventListener('submit',async event=>{
        event.preventDefault();
        if(!modal?.save || modal.busy) return;
        const current=modal;
        current.busy=true;
        $('dialog-save').disabled=true;$('dialog-x').disabled=true;$('dialog-cancel').disabled=true;
        $('dialog-save').innerHTML='<span class="rm-spinner" aria-hidden="true"></span> Please wait…';
        feedback('');
        try {
            const result=await current.save();
            if(modal!==current) return;
            current.busy=false;
            if(result?.stay) return;
            closeDialog(true);
            if(result?.message) toast(result.message);
            if(result?.refresh) refreshAfter(result.refresh);
        } catch(err) {
            if(modal===current) feedback(err.message || 'Could not complete the action. Please try again.');
        } finally {
            if(modal===current) {
                current.busy=false;
                $('dialog-save').disabled=false;$('dialog-x').disabled=false;$('dialog-cancel').disabled=false;
                $('dialog-save').textContent=current.saveText || 'Save changes';
            }
        }
    });
    updateCounts();
    const initial=location.hash.slice(1);
    switchTab(kinds[initial]?initial:'jobs',false);
    loadStatistics();
    // Load the small reference lists in parallel so dependent filters and editors are ready.
    for(const kind of ['jobs','departments','sections']) if(!state[kind].loaded && !state[kind].pending) load(kind);
})();
