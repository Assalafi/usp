<dialog id="cc-confirm" aria-labelledby="cc-question" aria-describedby="cc-description">
    <h2 id="cc-question" style="font-size:21px"></h2>
    <p id="cc-description" style="white-space:pre-line;overflow-wrap:anywhere"></p>
    <div class="cc-tools">
        <button type="button" class="cc-button" data-cancel autofocus>Cancel</button>
        <button type="button" class="cc-button cc-primary" data-yes>Confirm</button>
    </div>
</dialog>
<script>
(() => {
    const root = document.getElementById('cc-record');
    const dialog = root.querySelector('#cc-confirm');
    const cancel = dialog.querySelector('[data-cancel]');
    const yes = dialog.querySelector('[data-yes]');
    const ask = (title, message, label, danger) => new Promise(resolve=>{
        dialog.querySelector('h2').textContent = title;
        dialog.querySelector('p').textContent = message;
        yes.textContent = label;
        yes.style.setProperty('background',danger?'#ac243b':'#075eab','important');
        cancel.hidden = !label;
        if (!label) yes.textContent='Close';
        dialog.returnValue = '';
        cancel.onclick = ()=>dialog.close('cancel');
        yes.onclick = ()=>dialog.close('yes');
        dialog.onclose = ()=>resolve(dialog.returnValue === 'yes');
        dialog.showModal();
    });
    root.addEventListener('submit',async event=>{
        const form = event.target;
        if (!form.matches('[data-post]')) return;
        event.preventDefault();
        if (root.dataset.saving || dialog.open) return;
        const reset = form.id === 'cc-reset';
        const edit = form.id === 'bulkEditForm';
        const choice = form.querySelector('[name="decision"]');
        const decision = choice?.selectedOptions[0]?.textContent.trim();
        const button = form.querySelector('[type=submit]');
        const level = form.querySelector('[name="recommended_level"], [name="new_hod_recommended_level"]');
        const summary = [@json($recordName),@json($application->application_no),@json($application->status)].join(' · ');
        const message = reset ? 'This deletes the existing application and all its approvals so the student can apply again. Unsaved edits will be lost. This cannot be undone.'
            : edit ? 'This will update the application and any officer decisions you changed. The changes will be logged.'
            : [decision, level?.value ? 'Level: '+level.value : '',form.querySelector('textarea')?.value].filter(Boolean).join('\n');
        if (!await ask(reset?'Delete this application?':edit?'Save changes?':'Submit this decision?',summary+'\n\n'+message,reset?'Delete application':edit?'Save changes':'Submit decision',reset || ['Rejected','No'].includes(choice?.value))) return;
        const body = new FormData(form);
        body.set('_token',@json(csrf_token()));
        const original = button.innerHTML;
        button.disabled = true;
        button.textContent = 'Saving…';
        root.dataset.saving = 'true';
        try {
            const response = await fetch(form.dataset.post,{method:'POST',body,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            const result = await response.json().catch(()=>null);
            if (!response.ok || !result?.success) {
                const errors = Object.values(result?.errors || {}).flat().join('\n');
                const fallback = [401,419].includes(response.status) ? 'Your session expired. Sign in again.' : 'Check the record before trying again.';
                throw Error(response.status>=500 ? fallback : errors || result?.error || result?.message || fallback);
            }
            await ask(reset?'Application removed':edit?'Application updated':'Decision recorded',result.message || summary);
            if (edit || reset) location.assign(reset ? @json($backUrl) : @json($recordUrl));
            else location.reload();
        } catch (error) {
            await ask('Could not confirm the change',error.message || 'Check your connection and refresh the record before retrying.');
            button.disabled=false;
            button.innerHTML=original;
            delete root.dataset.saving;
        }
    });
    document.addEventListener('DOMContentLoaded',()=>{
        root.querySelectorAll('.form-group,.approval-step form [class*="col-"]').forEach(group=>{
            const label=group.querySelector('label');
            const input=group.querySelector('input:not([type="hidden"]),select,textarea');
            if (!label || !input || label.htmlFor) return;
            input.id ||= 'cc-'+input.form?.id+'-'+input.name;
            label.htmlFor=input.id;
        });
    });
})();
</script>
