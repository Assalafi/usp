(() => {
    const dialog = document.getElementById('nqaReview');
    if (!dialog) return;
    const root = dialog.closest('.nqa');
    const form = dialog.querySelector('form');
    const input = form.querySelector('textarea');
    const submit = form.querySelector('[type="submit"]');
    const list = root.querySelector('#nqaSelection');
    const all = root.querySelector('#nqaAll');
    const boxes = Array.from(root.querySelectorAll('input[data-size]'));
    const selected = () => boxes.filter(box => box.checked);
    const total = items => items.reduce((sum,item) => sum + Number(item.dataset.size),0);
    function refresh() {
        const items = selected(), payments = total(items);
        all.checked = items.length === boxes.length;
        all.indeterminate = items.length > 0 && !all.checked;
        root.querySelector('#nqaCount').textContent = items.length+' selected · '+payments+' payments';
        root.querySelectorAll('.nqa-tools button').forEach(btn => {
            btn.disabled = !items.length;
        });
    }
    if (all) {
        all.addEventListener('change', () => { boxes.forEach(box => box.checked = all.checked); refresh(); });
        boxes.forEach(box => box.addEventListener('change',refresh));
        refresh();
    }
    const batch = root.querySelector('#nqaBatch');
    if (batch) {
        batch.addEventListener('submit', event => {
            if (batch.dataset.busy) { event.preventDefault(); return; }
            batch.dataset.busy = '1';
            const button = event.submitter;
            if (!button) return;
            button.dataset.label = button.textContent;
            button.textContent = 'Preparing review…';
            button.setAttribute('aria-busy','true');
        });
        window.addEventListener('pageshow', () => {
            delete batch.dataset.busy;
            if (all) refresh();
            root.querySelectorAll('button[data-label]').forEach(button => {
                button.textContent = button.dataset.label;
                button.removeAttribute('aria-busy');
            });
        });
    }
    root.querySelectorAll('[data-decision]').forEach(btn => btn.addEventListener('click', () => {
        const decision = btn.dataset.decision, approving = decision === 'approve';
        const items = btn.dataset.id ? [btn] : selected();
        if (!items.length) return;
        list.replaceChildren();
        items.forEach(item => {
            const id = item.dataset.id || item.value;
            const field = document.createElement('input');
            field.type='hidden'; field.name='ids[]'; field.value=id;
            const line = document.createElement('div');
            line.textContent = '#'+id+' · '+item.dataset.kind+' · '+item.dataset.size+' record(s)';
            list.append(field,line);
        });
        form.action = form.dataset[decision];
        const verb = approving ? 'Approve' : 'Reject';
        root.querySelector('#nqaTitle').textContent = verb+' '+items.length+' request'+(items.length===1?'':'s')+'?';
        root.querySelector('#nqaImpact').textContent = approving
            ? total(items)+' payment record(s) will change immediately. Check the amounts and any removals before continuing.'
            : 'No payments will change. The officer will see this reason on each selected request.';
        root.querySelector('#nqaLabel').textContent = approving ? 'Note to officer (optional)' : 'Reason for rejection (required)';
        input.value=''; input.name=approving?'note':'reason'; input.required=!approving; input.minLength=approving?0:5;
        submit.textContent=approving?'Approve and apply':'Reject request'+(items.length===1?'':'s');
        submit.className='nf-btn '+(approving?'nf-primary':'nq-rejected');
        dialog.showModal();
        (approving ? form.querySelector('[type="button"]') : input).focus();
    }));
    form.querySelector('[type="button"]').addEventListener('click',()=>dialog.close());
    form.addEventListener('submit',event=>{
        if (submit.disabled) {event.preventDefault();return;}
        submit.disabled=true;
        submit.textContent='Processing…';
    });
    window.addEventListener('pageshow',()=>{dialog.close();submit.disabled=false;if(all)refresh();});
})();
