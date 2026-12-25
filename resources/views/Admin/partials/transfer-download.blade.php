<dialog id="transfer-export" aria-labelledby="transfer-title">
    <h2 id="transfer-title">Download letters</h2>
    <p role="status"></p>
    <div class="cc-tools">
        <button type="button" class="cc-button" data-close autofocus>Cancel</button>
        <button type="button" class="cc-button cc-primary" data-save>Download</button>
    </div>
</dialog>
<script>
(() => {
    const list = document.querySelector('#cc-list');
    const prompt = document.querySelector('#transfer-export');
    const save = prompt.querySelector('[data-save]');
    const cancel = prompt.querySelector('[data-close]');
    const notice = prompt.querySelector('p');
    const marked = () => Array.from(list.querySelectorAll('[data-letter]:checked'));
    let format, ids;
    cancel.onclick = () => prompt.close();
    list.addEventListener('change', event => {
        if (!event.target.matches('#cc-all,[data-letter]')) return;
        const all = list.querySelector('#cc-all');
        const boxes = list.querySelectorAll('[data-letter]');
        if (event.target === all) boxes.forEach(box=>box.checked=all.checked);
        const count = marked().length;
        all.checked = count===boxes.length;
        all.indeterminate = count>0 && !all.checked;
        list.querySelector('#cc-selected').textContent = count ? ' · '+count+' selected' : '';
        list.querySelectorAll('[data-format]').forEach(button=>button.disabled=!count);
    });
    list.addEventListener('click', event=>{
        const button = event.target.closest('[data-format]');
        if (!button || !marked().length) return;
        ids = marked().map(box=>box.value);
        format = button.dataset.format;
        prompt.querySelector('h2').textContent = format==='zip'?'Download admission letters?':'Export application data?';
        notice.textContent = ids.length+' selected · '+(format==='zip'?'One PDF per applicant in a ZIP file.':'CSV with student and transfer details.');
        save.textContent = format==='zip'?'Download ZIP':'Export CSV';
        prompt.showModal();
    });
    save.onclick = async () => {
        if (save.disabled || !ids.length) return;
        const label = save.textContent;
        save.disabled = cancel.disabled = true;
        prompt.oncancel = e=>e.preventDefault();
        save.textContent = 'Preparing…';
        try {
            const response = await fetch(@json(route('inter-transfer.letters')), {
                method:'POST',
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token())},
                body:JSON.stringify({ids,format})
            });
            if (!response.ok || !/attachment/i.test(response.headers.get('Content-Disposition') || '')) {
                throw Error(response.status===409 ? 'A record changed. Refresh the selection and try again.' :
                    'The download could not be prepared. Try fewer records or sign in again.');
            }
            const link = document.createElement('a');
            link.href = URL.createObjectURL(await response.blob());
            link.download = format==='zip'?'Transfer-letters.zip':'Approved-transfers.csv';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(()=>URL.revokeObjectURL(link.href),60000);
            prompt.close();
        } catch(error) {
            notice.textContent = error.message;
        } finally {
            prompt.oncancel = null;
            save.disabled = cancel.disabled = false;
            save.textContent = label;
        }
    };
})();
</script>
