(() => {
    const root = document.getElementById('nfBatch');
    if (!root) return;
    const get = id => root.querySelector('#nb' + id);
    const action = get('Action'), modal = root.querySelector('dialog'), form = get('Form');
    const money = new Intl.NumberFormat('en-NG',{style:'currency', currency:'NGN'});
    const num = value => Number(value).toLocaleString('en-NG');
    let page = 1, pages = 1, started = false, busy = false, running = false, pause = false, stats;
    const source = {upload:'Spreadsheet',single:'Single entry',bulk:'Bulk entry',edit:'Correction',delete:'Removal',bulk_delete:'Bulk removal'};
    const label = {failed:'Needs attention',waiting:'Waiting',approved:'Approved'};
    function element(tag, value) {
        const node = document.createElement(tag);
        node.textContent = value;
        return node;
    }
    async function call(path, body) {
        const options = {headers:{Accept:'application/json'}, cache:'no-store'};
        if (body) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-TOKEN'] = root.dataset.token;
            options.body = JSON.stringify(body);
        }
        const response = await fetch(root.dataset.url + '/' + path,options);
        if ([401,403,419].includes(response.status) || response.redirected) throw Error('Access expired or denied. Sign in again and reopen this batch.');
        const data = await response.json().catch(()=>null);
        if (!response.ok || !data) {
            const first = Object.values(data?.errors || {}).flat()[0];
            throw Error(first || ([409,422].includes(response.status) && data?.message) || 'Could not confirm progress. Refresh before resuming.');
        }
        return data;
    }
    function render(s) {
        stats = s;
        const done = Number(s.approved) + Number(s.failed);
        get('Bar').max = Number(s.requests);
        get('Bar').value = done;
        get('Title').textContent = running ? (pause ? 'Pausing after this request…' : 'Processing approvals…')
            : !started ? 'Review before approval' : Number(s.waiting) ? 'Paused' : Number(s.failed) ? 'Finished with exceptions' : 'Batch complete';
        get('Detail').textContent = num(done)+' of '+num(s.requests)+' requests processed · '+num(s.waiting)+' waiting · '+num(s.processed)+' payment records approved';
        for (const key of ['Payments','Applied','Approved','Failed']) get(key).textContent = num(s[key.toLowerCase()]);
        get('Amounts').textContent = 'Proposed payments: '+money.format(s.proposed)+' · Removals: '+money.format(s.removed);
        const alerts = [];
        if (+s.corrections) alerts.push(num(s.corrections)+' existing payments to update');
        if (+s.removals) alerts.push(num(s.removals)+' payments to remove');
        if (+s.warnings) alerts.push(num(s.warnings)+' upload warnings');
        if (+s.unknown) alerts.push(num(s.unknown)+' requests excluded from the amounts because totals are unavailable');
        get('Risk').textContent = alerts.join(' · ');
        action.hidden = !running && !Number(s.waiting);
        action.textContent = running ? (pause ? 'Pausing…' : 'Pause') : started ? 'Resume approval' : 'Review and approve';
        action.disabled = running ? pause : busy;
        action.setAttribute('aria-busy',String(running));
    }
    function row(item) {
        const card = document.createElement('article');
        const title = element('strong','#'+item.request_id+' · '+(source[item.source] || item.action));
        title.append(element('span',item.officer));
        const amount = element('strong',item.amount === null ? 'Amount unavailable' : money.format(item.amount));
        amount.append(element('span',num(item.payments)+' payment record(s)'));
        const state = element('b',label[item.state]);
        state.className = item.state;
        const tools = document.createElement('div');
        const link = element('a','View #'+item.request_id+' ↗');
        link.href = root.dataset.index+'?status=all&search=%23'+item.request_id;
        link.target = '_blank'; link.rel = 'noopener';
        tools.append(link);
        card.append(title,amount,state,tools);
        if (+item.warnings || +item.updates) card.append(element('p',num(item.warnings)+' warnings · '+num(item.updates)+' existing records'));
        if (item.state === 'failed') {
            card.append(element('p',item.message || 'Review this request before trying again.'));
            const retry = element('button','Retry #'+item.request_id);
            retry.className = 'nf-btn nf-small';
            retry.addEventListener('click',()=>confirmReview(item));
            tools.append(document.createElement('br'),retry);
        }
        if (item.state === 'approved' && !Number(item.applied)) card.append(element('span','Already removed · no changes'));
        return card;
    }
    async function load() {
        const data = await call('records?page='+page+'&state='+get('Filter').value);
        started = data.started;
        pages = data.pages;
        if (page > pages) { page = pages; return load(); }
        render(data.summary);
        get('Rows').replaceChildren(...data.rows.map(row));
        if (!data.rows.length) get('Rows').append(element('div','No requests in this view.'));
        get('Page').textContent = 'Page '+num(page)+' of '+num(pages);
    }
    function controls() {
        get('Prev').disabled = busy || page === 1;
        get('Next').disabled = busy || page >= pages;
        get('Filter').disabled = busy;
        get('Refresh').disabled = busy;
        root.querySelectorAll('article button').forEach(button=>button.disabled=busy);
        if (stats) render(stats);
    }
    async function work(fn) {
        if (busy) return;
        busy = true; get('Error').hidden = true;
        controls();
        try { await fn(); }
        catch (e) {
            get('Error').textContent = e instanceof TypeError ? 'Connection interrupted. Refresh to check the last request before resuming.' : e.message;
            get('Error').hidden = false;
            action.hidden = true;
            stats = null;
            get('Title').textContent = 'Refresh to check progress';
            get('Error').scrollIntoView({block:'nearest'});
        } finally {
            running = busy = pause = false;
            controls();
        }
    }
    function process(retry = null) {
        work(async () => {
            running = true;
            render(stats);
            do {
                const response = await call('step', {retry,expected:stats.next_id});
                render(response.summary);
                if (!response.id || retry || pause || !Number(response.summary.waiting)) break;
                if ((+response.summary.approved + +response.summary.failed) % 10 === 0) await load();
            } while (!pause);
            if (!Number(stats.waiting) && Number(stats.failed)) { get('Filter').value='failed'; page=1; }
            await load();
        });
    }
    let retryId = null;
    function confirmReview(item) {
        if (busy || !stats) return;
        retryId = item?.request_id || null;
        form.reset();
        form.querySelector('textarea').closest('label').hidden = !!item;
        get('Confirm').textContent = item ? 'Retry request #'+retryId+'?' : 'Approve '+num(stats.requests)+' requests?';
        get('Impact').textContent = item ? num(item.payments)+' payment records. The original approval note will be used.'
            : num(stats.payments)+' payment records. '+get('Amounts').textContent+'. '+get('Risk').textContent;
        form.querySelector('[type=submit]').textContent = item ? 'Retry request' : 'Approve and start';
        modal.showModal();
    }
    form.querySelector('[type=button]').onclick = ()=>modal.close();
    form.onsubmit = event => {
        event.preventDefault();
        modal.close();
        if (retryId) return process(retryId);
        const note = form.querySelector('textarea').value.trim();
        work(async () => {
            await call('start',{confirm:true,note});
            started = true;
        }).then(()=>{ if (started && stats) process(); });
    };
    action.onclick = () => {
        if (running) { pause = true; render(stats); }
        else if (started) process();
        else confirmReview();
    };
    get('Refresh').onclick = ()=>work(load);
    get('Filter').onchange = ()=>{page=1;work(load);};
    get('Prev').onclick = ()=>{page--;work(load);};
    get('Next').onclick = ()=>{page++;work(load);};
    window.addEventListener('beforeunload', e=>{if (running) {e.preventDefault();e.returnValue='';}});
    window.addEventListener('pageshow',e=>{if(e.persisted) work(load);});
    work(load);
})();
