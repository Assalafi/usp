<script>
(() => {
    const root = document.getElementById('cc-work');
    const list = root.querySelector('#cc-list');
    const selected = () => Array.from(list.querySelectorAll('[data-letter]:checked'));
    const dialog = document.createElement('dialog');
    root.appendChild(dialog);
    dialog.setAttribute('aria-labelledby','cc-title');
    dialog.innerHTML = `<form>
        <h2 id="cc-title">Download admission letters</h2>
        <p class="cc-muted" id="cc-summary"></p>
        <label>File format<select name="download_option" class="cc-control">
            <option value="combined">One PDF with all letters</option>
            <option value="separate">ZIP with separate PDFs</option>
        </select></label>
        <label hidden>File names<select name="naming_option" class="cc-control">
            <option value="appno">Application number</option><option value="student">Student name and number</option>
        </select></label>
        <label><input type="checkbox" name="track" checked> Record these downloads in the history</label>
        <div class="cc-tools"><button type="button" class="cc-button" data-cancel>Cancel</button>
            <button class="cc-button cc-primary">Download</button></div>
    </form>`;
    const form = dialog.querySelector('form');
    const choices = form.elements;
    choices.download_option.onchange = () => choices.naming_option.parentElement.hidden = choices.download_option.value !== 'separate';
    dialog.querySelector('[data-cancel]').onclick = () => dialog.close();
    list.addEventListener('change', event => {
        if (!event.target.matches('#cc-all,[data-letter]')) return;
        const all = list.querySelector('#cc-all');
        const rows = list.querySelectorAll('[data-letter]');
        if (event.target === all) rows.forEach(box=>box.checked=all.checked);
        const count = selected().length;
        all.checked = count === rows.length;
        all.indeterminate = count>0 && !all.checked;
        list.querySelector('#cc-selected').textContent = count ? ' · '+count+' selected' : '';
        list.querySelectorAll('[data-export],[data-letters]').forEach(button=>button.disabled=!count);
    });
    let ids = [];
    list.addEventListener('click', event => {
        const button = event.target.closest('[data-letters],[data-export]');
        if (!button || !selected().length) return;
        const items = selected();
        ids = items.map(box=>box.value);
        if (button.hasAttribute('data-export')) {
            const url = new URL(@json(route('change-of-course.export')));
            ids.forEach(id=>url.searchParams.append('ids[]',id));
            location.assign(url);
            return;
        }
        const repeats = items.filter(box=>Number(box.dataset.copies)>0).length;
        dialog.querySelector('#cc-summary').textContent = ids.length+' selected · '+repeats+' previously downloaded';
        dialog.showModal();
    });
    form.addEventListener('submit',async event=>{
        event.preventDefault();
        if (!ids.length || form.hasAttribute('aria-busy')) return;
        const button = form.querySelector('button:not([type])');
        form.setAttribute('aria-busy','true');
        dialog.oncancel = e=>e.preventDefault();
        button.disabled = true;
        button.textContent = 'Preparing letters…';
        const format = choices.download_option.value;
        try {
            const response = await fetch(@json(route('change-of-course.bulk-download')),{
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token()),'Accept':'application/json'},
                body:JSON.stringify({application_ids:ids,download_option:format,naming_option:choices.naming_option.value,mark_as_downloaded:choices.track.checked})
            });
            if (!response.ok || !/attachment/i.test(response.headers.get('Content-Disposition')||'')) {
                throw Error(response.status===409?'The selection changed. Refresh and try again.':'The letters could not be prepared. Try a smaller selection or sign in again.');
            }
            const url=URL.createObjectURL(await response.blob());
            const link=document.createElement('a');
            link.download='Admission-letters.'+(format==='combined'?'pdf':'zip');
            link.href=url;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(()=>URL.revokeObjectURL(url),60000);
            dialog.close();
            if (choices.track.checked) list.querySelector('[data-list][aria-current]').click();
        } catch(error) {
            dialog.querySelector('#cc-summary').textContent=error.message;
        } finally {
            dialog.oncancel=null;
            form.removeAttribute('aria-busy');
            button.disabled=false;
            button.textContent='Download';
        }
    });
})();
</script>
