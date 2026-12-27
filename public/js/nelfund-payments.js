(() => {
    'use strict';
    const $ = id => document.getElementById(id);
    const root = $('nelfundManagement');
    const dialog = $('nfmDialog');
    const asyncTools = window.NelfundAsync;
    if (!root || !dialog || !asyncTools) return;
    const {money,format} = asyncTools;
    const el = (tag, value, className) => { const node = document.createElement(tag); if (value !== undefined) node.textContent = value; if (className) node.className = className; return node; };
    const state = {mode:null, step:'form', record:null, preview:null, busy:false, dirty:false, approvalQueued:false, selected:null, errors:[], offset:0};
    const lookupBindings = new Set();
    let lookupIndex = 0;
    const next = $('nfmNext');
    const error = $('nfmError');
    const show = (id, visible) => { $(id).hidden = !visible; };
    const message = text => { error.textContent = text || ''; error.hidden = !text; if (text) error.scrollIntoView({block:'nearest'}); };
    function busy(active, label) {
        state.busy = active;
        for (const button of dialog.querySelectorAll('button[data-nfm-close],#nfmBack,#nfmNext')) button.disabled = active;
        if (active) { next.replaceChildren(el('i', undefined, 'fas fa-spinner fa-spin'), document.createTextNode(' '+label)); }
        else next.textContent = label || 'Review records';
    }
    async function request(url, method='GET', data=null, signal) {
        const headers = {'X-CSRF-TOKEN':dialog.dataset.csrf};
        const options = {method, headers, signal};
        if (data instanceof FormData) options.body = data;
        else if (data !== null) { headers['Content-Type']='application/json'; options.body=JSON.stringify(data); }
        return asyncTools.json(url,options);
    }

    /** Shared keyboard-accessible autocomplete for single and bulk rows. */
    function bindStudentLookup(input, results, mode, onSelect, onClear) {
        if (!results.id) results.id='nfmLookup'+(++lookupIndex);
        input.setAttribute('role','combobox');input.setAttribute('aria-autocomplete','list');input.setAttribute('aria-controls',results.id);input.setAttribute('aria-expanded','false');input.autocomplete='off';
        results.setAttribute('role','listbox');results.setAttribute('aria-label','Matching students');
        let timer,controller,index=-1,options=[],generation=0,selected=false;
        const binding={cancel,dispose};lookupBindings.add(binding);
        const events=new AbortController();
        function visible(show){results.hidden=!show;input.setAttribute('aria-expanded',String(show));if(!show)input.removeAttribute('aria-activedescendant');}
        function cancel(){clearTimeout(timer);if(controller)controller.abort();generation++;visible(false);}
        function dispose(){cancel();events.abort();lookupBindings.delete(binding);}
        function selectStudent(student){selected=true;input.value=student.username;cancel();onSelect(student);}
        function highlight(nextIndex){if(!options.length)return;index=(nextIndex+options.length)%options.length;options.forEach((option,i)=>{option.classList.toggle('is-active',i===index);option.setAttribute('aria-selected',String(i===index));});input.setAttribute('aria-activedescendant',options[index].id);options[index].scrollIntoView({block:'nearest'});}
        function status(text,loading=false){results.replaceChildren();const line=el('div',undefined,'nfm-lookup-status');line.setAttribute('role','status');if(loading)line.append(el('span',undefined,'nfm-spinner nfm-spinner-small'));line.append(document.createTextNode(text));results.append(line);options=[];index=-1;input.removeAttribute('aria-activedescendant');visible(true);}
        function search(){
            cancel();const term=input.value.trim();if(term.length<2){results.replaceChildren();return;}
            const sequence=++generation;status('Finding students…',true);
            timer=setTimeout(async()=>{
                controller=new AbortController();const current=controller;
                const params=new URLSearchParams({search:term,session:$('nfmSession').value});
                try{
                    const url=asyncTools.withQuery(mode==='bulk'?dialog.dataset.bulkStudents:dialog.dataset.students,params);
                    const data=await request(url,'GET',null,current.signal);
                    if(sequence!==generation||input.value.trim()!==term||!input.isConnected)return;
                    results.replaceChildren();options=[];index=-1;
                    if(!data.students.length){status('No matching students. Try another name or ID.');return;}
                    data.students.forEach((student,i)=>{
                        const option=el('button',undefined,'nfm-student-option');option.type='button';option.tabIndex=-1;option.id=results.id+'-option-'+i;option.setAttribute('role','option');option.setAttribute('aria-selected','false');
                        const icon=el('span',undefined,'nfm-student-avatar');icon.append(el('i',undefined,'fas fa-user-graduate'));
                        const info=el('span',undefined,'nfm-student-option-info');info.append(el('strong',student.fullname),el('small',student.username+' · '+(student.program_title||student.program||'Programme not recorded')));
                        if(student.session_level)info.append(el('small',student.session_level+' level for selected session','nfm-session-level'));
                        option.append(icon,info,el('i',undefined,'fas fa-chevron-right'));option.addEventListener('mousedown',event=>event.preventDefault());option.addEventListener('click',()=>selectStudent(student));results.append(option);options.push(option);
                    });visible(true);
                }catch(e){if(e.name!=='AbortError'&&sequence===generation)status(e.message);}
            },250);
        }
        input.addEventListener('input',()=>{selected=false;onClear();search();},{signal:events.signal});
        input.addEventListener('focus',()=>{if(!selected&&input.value.trim().length>=2)search();},{signal:events.signal});
        input.addEventListener('blur',()=>{setTimeout(()=>{if(!results.contains(document.activeElement)&&document.activeElement!==input)cancel();},150);},{signal:events.signal});
        input.addEventListener('keydown',event=>{
            if(event.key==='Escape'&&!results.hidden){event.preventDefault();event.stopPropagation();cancel();}
            else if(event.key==='ArrowDown'&&!results.hidden&&options.length){event.preventDefault();highlight(index+1);}
            else if(event.key==='ArrowUp'&&!results.hidden&&options.length){event.preventDefault();highlight(index<0?options.length-1:index-1);}
            else if(event.key==='Enter'&&!results.hidden){event.preventDefault();if(index>=0)options[index].click();else if(options.length===1)options[0].click();else if(options.length)highlight(0);}
        },{signal:events.signal});
        return {cancel,dispose,reset(){selected=false;cancel();}};
    }

    const singleLookup=bindStudentLookup($('nfmStudentSearch'),$('nfmStudentResults'),'single',student=>{
        state.selected=student;const selected=$('nfmStudentSelected');
        selected.replaceChildren(el('strong',student.fullname),el('small',student.username+' · '+(student.program_title||student.program||'Programme not recorded')));
        if(student.session_level)selected.append(el('small',student.session_level+' level for selected academic session','nfm-session-level'));
        selected.hidden=false;$('nfmSingleLevel').value='';
    },()=>{state.selected=null;show('nfmStudentSelected',false);});
    function renderStep(step) {
        state.step = step; message('');
        ['nfmCreateForm','nfmPreview','nfmProgress','nfmEditForm','nfmDeleteForm'].forEach(id=>show(id,false));
        show('nfmBack', step === 'preview'); show('nfmCancel',step !== 'done');
        next.disabled=false; next.classList.toggle('nfm-danger',step==='delete');
        if (step==='form') { show('nfmCreateForm',true); next.textContent='Review records'; $('nfmFooterHint').textContent='Step 1 of 2 · Prepare payments'; }
        if (step==='preview') { show('nfmPreview',true); next.textContent='Submit '+format(state.preview.valid)+' payment'+(state.preview.valid===1?'':'s'); next.disabled=!state.preview.valid; $('nfmFooterHint').textContent='Step 2 of 2 · Review and submit'; }
        if (step==='posting') { show('nfmProgress',true); next.textContent='Submitting…'; $('nfmFooterHint').textContent='Keep this window open'; }
        if (step==='done') { show('nfmProgress',true); next.textContent='Return to records'; $('nfmFooterHint').textContent=state.approvalQueued?'Submitted for administrator approval':'Processing finished'; }
        if (step==='edit') { show('nfmEditForm',true); next.textContent='Submit correction'; $('nfmFooterHint').textContent='Payment corrections are recorded in activity history'; }
        if (step==='delete') { show('nfmDeleteForm',true); next.textContent='Request removal'; $('nfmFooterHint').textContent='The original record will be retained'; }
        dialog.querySelector('.nfm-dialog-content').scrollTop=0;
    }
    function updateAmountFields() {
        const full=$('nfmType').value==='full';
        $('nfmAmountHint').textContent=full?'The full amount is calculated using the student’s programme, academic session and level. Leave spreadsheet amounts blank or zero.':'Enter the amount shown in the NELFUND funding document.';
        dialog.querySelectorAll('[data-nfm-amount-field]').forEach(node=>node.hidden=full);
    }
    function addRow(values={}) {
        const container=$('nfmBulkRows');
        if(container.children.length>=250) return;
        const row=el('div',undefined,'nfm-bulk-row');
        let studentLookup;
        function field(title,name,type,value,max) {
            const wrap=el('div',undefined,'nfm-bulk-field');wrap.dataset.fieldName=name;const label=el('label',title);const inputId='nfmBulkField'+(++lookupIndex);label.htmlFor=inputId;wrap.append(label);
            const input=name==='level' ? el('select',undefined,'nf-select') : el('input',undefined,'nf-input');
            input.dataset.field=name; input.value=value||'';
            input.id=inputId;
            if(name==='level'){
                const useSession=el('option','Use session record'); useSession.value=''; input.append(useSession);
                [100,200,300,400,500,600,700].forEach(level=>{const option=el('option',level+' level'); option.value=String(level); option.selected=String(value||'')===String(level); input.append(option);});
            } else {
                input.type=type; if(max) input.maxLength=max; if(type==='number'){input.min='0';input.step='0.01';}
            }
            if(name==='amount') wrap.dataset.nfmAmountField='1'; wrap.append(input); row.append(wrap);
            if(name==='student'){
                wrap.classList.add('nfm-bulk-student');input.placeholder='Name or ID';
                const results=el('div',undefined,'nfm-search-results');results.hidden=true;const picked=el('small',undefined,'nfm-bulk-selected');picked.hidden=true;wrap.append(results,picked);
                studentLookup=bindStudentLookup(input,results,'bulk',student=>{picked.textContent=student.fullname+(student.session_level?' · '+student.session_level+' level':'');picked.hidden=false;row.querySelector('[data-field="level"]').value='';},()=>{picked.hidden=true;});row._studentLookup=studentLookup;
            }
        }
        const id=el('span',container.children.length+1,'nfm-row-number'); row.append(id);
        field('Find student','student','text',values.student,100);field('Level','level','text',values.level,10);field('Amount (₦)','amount','number',values.amount);field('Reference','reference','text',values.reference,20);
        const remove=el('button',undefined,'nfm-close nfm-row-remove'); remove.type='button';remove.setAttribute('aria-label','Remove row');remove.append(el('i',undefined,'fas fa-times'));remove.addEventListener('click',()=>{studentLookup?.dispose();row.remove();if(!container.children.length)addRow();renumber();});row.append(remove);container.append(row);updateAmountFields();
    }
    function renumber(){Array.from($('nfmBulkRows').children).forEach((row,index)=>row.querySelector('.nfm-row-number').textContent=index+1);}
    function open(mode, record=null) {
        Object.assign(state,{mode,record,preview:null,busy:false,dirty:false,approvalQueued:false,selected:null,errors:[],offset:0});
        lookupBindings.forEach(binding=>binding.cancel());singleLookup.reset();
        $('nfmDialogTitle').textContent={single:'Add a payment',bulk:'Record multiple payments',upload:'Upload payment records',edit:'Edit payment',delete:'Remove payment'}[mode];
        $('nfmDialogSubtitle').textContent={single:'Find the student and enter the funding details.',bulk:'Prepare several student payments in one batch.',upload:'Review your spreadsheet before recording payments.',edit:'Correct a recorded school-fee credit.',delete:'Remove an incorrectly recorded school-fee credit.'}[mode];
        if(['single','bulk','upload'].includes(mode)){
            $('nfmCreateForm').reset();$('nfmSession').value=$('nfSession').value==='all'?root.dataset.currentSession:$('nfSession').value;$('nfmType').value='part';Array.from($('nfmBulkRows').children).forEach(row=>row._studentLookup?.dispose());$('nfmBulkRows').replaceChildren();
            if(mode==='bulk')addRow();
            show('nfmSingleFields',mode==='single');show('nfmUploadFields',mode==='upload');show('nfmBulkFields',mode==='bulk');show('nfmStudentSelected',false);show('nfmStudentResults',false);
            $('nfmFileLabel').textContent='Choose your payment spreadsheet';updateAmountFields(); renderStep('form');
        }else{
            const card=$(mode==='edit'?'nfmEditStudent':'nfmDeleteStudent');card.replaceChildren(el('strong',record.name),el('small',record.student+' · '+record.session+' · '+money(record.amount)+' · '+record.reference));
            if(mode==='edit'){$('nfmEditForm').reset();$('nfmEditSession').value=record.session;$('nfmEditLevel').value=record.level;$('nfmEditAmount').value=record.amount;$('nfmEditReference').value=record.reference;}
            else $('nfmDeleteForm').reset();renderStep(mode);
        }
        dialog.showModal();document.body.classList.add('nfm-dialog-open');
        requestAnimationFrame(()=>{
            if(mode==='single')$('nfmStudentSearch').focus();
            else if(mode==='bulk')$('nfmBulkRows').querySelector('[data-field="student"]')?.focus();
        });
    }
    function close() { if(state.busy)return;const refresh=state.dirty,queued=state.approvalQueued;state.dirty=false;lookupBindings.forEach(binding=>binding.cancel());dialog.close();if(refresh){if(queued)location.reload();else loadLedger(appliedUrl,'replace');} }
    dialog.addEventListener('close',()=>document.body.classList.remove('nfm-dialog-open'));
    dialog.addEventListener('cancel',event=>{event.preventDefault();close();});
    root.querySelectorAll('[data-nfm-new]').forEach(button=>button.addEventListener('click',()=>open(button.dataset.nfmNew)));
    root.addEventListener('click',event=>{const button=event.target.closest('[data-nfm-action]');if(button)open(button.dataset.nfmAction,{...button.closest('.nfm-row-actions').dataset});});
    dialog.querySelectorAll('[data-nfm-close]').forEach(button=>button.addEventListener('click',close));
    $('nfmBack').addEventListener('click',()=>renderStep('form'));
    $('nfmType').addEventListener('change',updateAmountFields);
    $('nfmSession').addEventListener('change',()=>{lookupBindings.forEach(binding=>binding.cancel());if(state.selected){const selected=$('nfmStudentSelected');selected.replaceChildren(el('strong',state.selected.fullname),el('small',state.selected.username+' · level will be checked for the selected session'));}dialog.querySelectorAll('.nfm-bulk-selected').forEach(node=>node.hidden=true);});
    $('nfmAddRow').addEventListener('click',()=>addRow());
    $('nfmPaste').addEventListener('click',()=>{
        const lines=$('nfmPasteText').value.trim().split(/\r?\n/).filter(line=>line.trim());
        if(!lines.length){message('Paste the spreadsheet rows first.');return;}
        if(lines.length+$('nfmBulkRows').children.length>250){message('A bulk entry can contain at most 250 students.');return;}
        if(lines.some(line=>line.split('\t').length!==4)){message('Paste exactly four spreadsheet columns separated by tabs: Student ID, Level, Amount, Reference.');return;}
        const first=$('nfmBulkRows').firstElementChild;
        if($('nfmBulkRows').children.length===1&&Array.from(first.querySelectorAll('input')).every(i=>!i.value)){first._studentLookup?.dispose();first.remove();}
        lines.forEach(line=>{const [student,level,amount,reference]=line.split('\t');addRow({student:student.trim(),level:level.trim(),amount:amount.trim().replace(/,/g,''),reference:reference.trim()});});$('nfmPasteText').value='';message('');renumber();
    });
    $('nfmChooseFile').addEventListener('click',()=>$('nfmFile').click());
    $('nfmFile').addEventListener('change',()=>{$('nfmFileLabel').textContent=$('nfmFile').files[0]?.name||'Choose your payment spreadsheet';});
    ['dragover','dragleave','drop'].forEach(eventName=>$('nfmDrop').addEventListener(eventName,event=>{event.preventDefault();$('nfmDrop').classList.toggle('dragging',eventName==='dragover');if(eventName==='drop'&&event.dataTransfer.files.length){$('nfmFile').files=event.dataTransfer.files;$('nfmFile').dispatchEvent(new Event('change'));}}));
    function manualRows(){
        const full=$('nfmType').value==='full';
        if(state.mode==='single'){return [{student:state.selected?.username||$('nfmStudentSearch').value.trim(),level:$('nfmSingleLevel').value,amount:full?'':$('nfmSingleAmount').value,reference:$('nfmSingleReference').value.trim()}];}
        return Array.from($('nfmBulkRows').children).map(row=>Object.fromEntries(Array.from(row.querySelectorAll('[data-field]')).map(input=>[input.dataset.field,full&&input.dataset.field==='amount'?'':input.value.trim()]))).filter(row=>Object.values(row).some(value=>value!==''));
    }
    function renderPreview(data){
        state.preview=data;state.errors=data.issues;state.warnings=data.rows.filter(row=>row.warning).map(row=>({row:row.row,student:row.student,reference:row.reference,message:row.warning}));
        $('nfmValid').textContent=format(data.valid);$('nfmInvalid').textContent=format(data.invalid);$('nfmTotal').textContent=money(data.amount);
        const body=$('nfmPreviewRows');body.replaceChildren();data.rows.slice(0,50).forEach(row=>{const tr=el('tr');const person=el('td');person.append(el('strong',row.name),el('small',row.student+' · row '+row.row));tr.append(person,el('td',row.reference),el('td',row.level),el('td',money(row.amount),'nf-num'),el('td',row.warning||'Ready'));body.append(tr);});
        $('nfmPreviewMore').textContent=data.valid>50?'Showing 50 of '+format(data.valid)+' valid records. All valid records will be included.':'';
        $('nfmWarningCount').textContent=format(state.warnings.length);$('nfmWarnings').hidden=!state.warnings.length;$('nfmWarnings').open=!!state.warnings.length;$('nfmWarningRows').replaceChildren();state.warnings.slice(0,100).forEach(row=>$('nfmWarningRows').append(el('div','Row '+row.row+' · '+row.student+': '+row.message,'nfm-issue')));if(state.warnings.length>100)$('nfmWarningRows').append(el('p','Download the review list to see every warning.','nfm-hint'));
        $('nfmIssueCount').textContent=format(data.invalid);$('nfmIssues').hidden=!data.invalid;$('nfmIssues').open=!!data.invalid;$('nfmIssueRows').replaceChildren();data.issues.slice(0,100).forEach(row=>$('nfmIssueRows').append(el('div','Row '+row.row+' · '+row.student+': '+row.message,'nfm-issue')));if(data.invalid>100)$('nfmIssueRows').append(el('p','Download the issue list to view all errors.','nfm-hint'));
        renderStep('preview');
    }
    function downloadRows(rows,filename){
        const safe=value=>'"'+String(value??'').replace(/^[=+\-@]/,"'$&").replace(/"/g,'""')+'"';
        const csv='\ufeffRow,Student,Reference,Issue\n'+rows.map(row=>[row.row,row.student,row.reference,row.message].map(safe).join(',')).join('\n');
        const url=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));const link=el('a');link.href=url;link.download=filename;link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
    }
    const downloadIssues=()=>downloadRows(state.errors,'nelfund-payment-issues.csv');
    $('nfmDownloadWarnings').addEventListener('click',()=>downloadRows(state.warnings,'nelfund-payment-review.csv'));
    $('nfmDownloadIssues').addEventListener('click',downloadIssues);$('nfmDownloadResults').addEventListener('click',downloadIssues);
    async function prepare(){
        const session=$('nfmSession').value,type=$('nfmType').value;if(!session)throw new Error('Select an academic session.');
        let data;
        if(state.mode==='upload'){const file=$('nfmFile').files[0];if(!file)throw new Error('Select the payment spreadsheet.');data=new FormData();data.append('session',session);data.append('type',type);data.append('file',file);}
        else{const rows=manualRows();if(!rows.length)throw new Error('Enter at least one payment.');data={session,type,rows};}
        busy(true,'Checking records…');try{const payload=await request(dialog.dataset.preview.replace('__MODE__',state.mode),'POST',data);busy(false);renderPreview(payload);}catch(e){busy(false,'Review records');throw e;}
    }
    async function post(){
        if(!state.preview?.token)return;
        renderStep('posting');busy(true,'Submitting for approval');$('nfmProgressTitle').textContent='Submitting payments for administrator approval';$('nfmCommitErrors').replaceChildren();show('nfmDownloadResults',false);
        function progress(processed,total,posted,failed){const percent=Math.round(processed/Math.max(1,total)*100);$('nfmProgressBar').style.width=percent+'%';$('nfmProgressBar').setAttribute('aria-valuenow',percent);$('nfmProgressText').textContent=format(processed)+' of '+format(total)+' records processed';$('nfmPosted').textContent=format(posted);$('nfmFailed').textContent=format(failed+state.preview.invalid);}
        progress(state.offset,state.preview.valid,0,0);
        try{
            while(state.offset<state.preview.valid){const result=await request(dialog.dataset.commit.replace('__MODE__',state.mode),'POST',{token:state.preview.token,offset:state.offset});state.offset=result.processed;state.dirty=true;state.approvalQueued=state.approvalQueued||result.submitted>0;state.errors.push(...result.errors);result.errors.forEach(row=>$('nfmCommitErrors').append(el('div','Row '+row.row+' · '+row.student+': '+row.message,'nfm-issue')));progress(result.processed,result.total,result.posted,result.failed);if(result.done)break;}
            busy(false);renderStep('done');$('nfmProgressTitle').textContent='Payment batch submitted for review';$('nfmProgressText').textContent='Only submitted records are awaiting approval. The ledger has not changed.';show('nfmDownloadResults',state.errors.length>0);
        }catch(e){busy(false,'Retry remaining payments');state.step='retry';show('nfmProgress',true);message(e.message);show('nfmDownloadResults',state.errors.length>0);}
    }
    async function mutate(){
        const editing=state.step==='edit',form=$(editing?'nfmEditForm':'nfmDeleteForm');if(!form.reportValidity())return;
        const data=editing?{session:$('nfmEditSession').value,level:$('nfmEditLevel').value,reference:$('nfmEditReference').value.trim(),amount:$('nfmEditAmount').value,reason:$('nfmEditReason').value.trim()}:{reason:$('nfmDeleteReason').value.trim()};
        busy(true,editing?'Submitting correction':'Submitting removal');try{const result=await request(dialog.dataset.paymentUrl+'/'+encodeURIComponent(state.record.id),editing?'PATCH':'DELETE',data);state.dirty=true;state.approvalQueued=true;busy(false);renderStep('done');$('nfmProgressTitle').textContent=result.message;$('nfmProgressText').textContent='An administrator must approve this request before the ledger changes.';$('nfmProgressBar').style.width='100%';$('nfmPosted').textContent='1';$('nfmFailed').textContent='0';$('nfmCommitErrors').replaceChildren();show('nfmDownloadResults',false);}catch(e){busy(false,editing?'Submit correction':'Submit removal');throw e;}
    }
    next.addEventListener('click',async()=>{if(state.busy)return;message('');try{if(state.step==='form')await prepare();else if(state.step==='preview'||state.step==='retry')await post();else if(state.step==='edit'||state.step==='delete')await mutate();else if(state.step==='done')close();}catch(e){message(e.message);}});
    dialog.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{event.preventDefault();next.click();}));
    // Filter and paginate the server-backed ledger without leaving the workspace.
    const filterForm=$('nfLedgerFilters'),results=$('nfmLedgerResults'),shell=$('nfmResultsShell');
    let appliedUrl=location.href, retryUrl=appliedUrl, ledgerRequest=null, filterTimer;
    const faculty=$('nfFaculty'),department=$('nfDepartment'),program=$('nfProgramme');
    const selectedIds=new Set(), bulkDialog=$('nfmBulkDeleteDialog');
    function updateSelectionUi(){
        root.querySelectorAll('[data-nfm-select]').forEach(box=>{box.checked=selectedIds.has(String(box.value));});
        const available=Array.from(root.querySelectorAll('[data-nfm-select]:not(:disabled)'));
        const selectAll=root.querySelector('[data-nfm-select-all]');
        if(selectAll){selectAll.checked=available.length>0&&available.every(box=>box.checked);selectAll.indeterminate=available.some(box=>box.checked)&&!selectAll.checked;}
        if($('nfmSelectionToolbar'))$('nfmSelectionToolbar').hidden=!selectedIds.size;
        if($('nfmSelectedCount'))$('nfmSelectedCount').textContent=format(selectedIds.size);
        if($('nfmBulkDeleteCount'))$('nfmBulkDeleteCount').textContent=format(selectedIds.size);
    }
    function clearSelection(){selectedIds.clear();updateSelectionUi();}
    function openBulkDelete(){
        if(!bulkDialog||!selectedIds.size)return;
        $('nfmBulkDeleteReason').value='';$('nfmBulkDeleteError').hidden=true;updateSelectionUi();
        bulkDialog.showModal();document.body.classList.add('nfm-dialog-open');
        requestAnimationFrame(()=>$('nfmBulkDeleteReason')?.focus());
    }
    function closeBulkDelete(){if(bulkDialog?.open)bulkDialog.close();}
    async function submitBulkDelete(){
        const reason=$('nfmBulkDeleteReason')?.value.trim()||'';
        const errorBox=$('nfmBulkDeleteError');
        if(reason.length<5){errorBox.textContent='Enter a reason of at least 5 characters.';errorBox.hidden=false;$('nfmBulkDeleteReason').focus();return;}
        const button=$('nfmBulkDeleteConfirm');button.disabled=true;button.classList.add('nfm-downloading');
        try{
            const result=await request(root.dataset.bulkDeleteUrl,'DELETE',{ids:Array.from(selectedIds).map(Number),reason});
            clearSelection();closeBulkDelete();ledgerError('');await loadLedger(appliedUrl,'replace');
            if(window.Swal)await Swal.fire({icon:'success',title:'Awaiting admin approval',text:result.message,confirmButtonColor:'#0874a4'});else window.alert(result.message);location.reload();
        }catch(e){errorBox.textContent=e.message||'The selected payments could not be removed.';errorBox.hidden=false;}
        finally{button.disabled=false;button.classList.remove('nfm-downloading');}
    }
    if(bulkDialog){
        bulkDialog.addEventListener('close',()=>{if(!dialog.open)document.body.classList.remove('nfm-dialog-open');});
        bulkDialog.addEventListener('cancel',event=>{event.preventDefault();closeBulkDelete();});
        bulkDialog.querySelectorAll('[data-nfm-bulk-close]').forEach(button=>button.addEventListener('click',closeBulkDelete));
        $('nfmBulkDeleteConfirm').addEventListener('click',submitBulkDelete);
    }
    root.addEventListener('change',event=>{
        if(event.target.matches('[data-nfm-select]')){const id=String(event.target.value);if(event.target.checked)selectedIds.add(id);else selectedIds.delete(id);updateSelectionUi();}
        if(event.target.matches('[data-nfm-select-all]')){root.querySelectorAll('[data-nfm-select]:not(:disabled)').forEach(box=>{box.checked=event.target.checked;const id=String(box.value);if(event.target.checked)selectedIds.add(id);else selectedIds.delete(id);});updateSelectionUi();}
    });
    root.addEventListener('click',event=>{if(event.target.closest('#nfmBulkDelete')){event.preventDefault();openBulkDelete();}});
    function restrict(select,allowed){Array.from(select.options).forEach(option=>{const visible=!option.value||allowed(option);option.hidden=!visible;option.disabled=!visible;});if(select.selectedOptions[0]?.disabled)select.value='';}
    function cascade(){restrict(department,option=>!faculty.value||option.dataset.faculty===faculty.value);restrict(program,option=>(!faculty.value||option.dataset.faculty===faculty.value)&&(!department.value||option.dataset.department===department.value));}
    if(faculty&&department&&program){faculty.addEventListener('change',()=>{department.value='';program.value='';cascade();});department.addEventListener('change',()=>{program.value='';cascade();});cascade();}
    function filterUrl(){
        const params=new URLSearchParams(new FormData(filterForm));
        Array.from(params.entries()).forEach(([key,value])=>{if(!String(value).trim())params.delete(key);});
        return asyncTools.withQuery(root.dataset.manageUrl,params).href;
    }
    function syncFilters(url){
        const params=new URL(url,location.href).searchParams;
        for(const field of filterForm.querySelectorAll('[name]')){
            const fallback=field.name==='session'?(root.dataset.currentSession||'all'):field.name==='per_page'?'25':'';
            field.value=params.get(field.name)??fallback;
        }
        if(faculty&&department&&program)cascade();
        if(['faculty','department','program','level','service','date_from','date_to'].some(key=>params.get(key)&&params.get(key)!=='all'))filterForm.querySelector('details').open=true;
    }
    function ledgerError(message){$('nfmLedgerErrorText').textContent=message||'';show('nfmLedgerError',!!message);}
    function ledgerBusy(active){shell.setAttribute('aria-busy',String(active));show('nfmLedgerLoading',active);filterForm.querySelector('button[type="submit"]').disabled=active;if($('nfmReceiptsButton'))$('nfmReceiptsButton').disabled=active;}
    async function loadLedger(url,historyMode='push',scroll=false){
        clearTimeout(filterTimer);retryUrl=url;if(ledgerRequest)ledgerRequest.abort();const controller=new AbortController();ledgerRequest=controller;
        ledgerError('');ledgerBusy(true);
        const endpoint=asyncTools.withQuery(root.dataset.recordsUrl,new URL(url,location.href).searchParams);
        try{
            const data=await request(endpoint,'GET',null,controller.signal);if(ledgerRequest!==controller)return;
            results.innerHTML=data.html;clearSelection();
            $('nfmSummaryAmount').textContent=money(data.summary.amount);$('nfmSummaryStudents').textContent=format(data.summary.students);$('nfmSummaryRecords').textContent=format(data.summary.records);
            $('nfmSummarySession').textContent=data.session==='all'?'All academic sessions':data.session;$('nfmRecordCount').textContent=format(data.summary.records)+' records';$('nfmMatchingCount').textContent=data.summary.records?format(data.summary.records)+' matching records':'No matching records';
            if($('nfmExportLink'))$('nfmExportLink').href=data.export_url;$('nfmOverviewLink').href=data.overview_url;$('nfmActivityLink').href=data.activity_url;
            if($('nfmReceiptsButton'))$('nfmReceiptsButton').dataset.url=data.receipt_plan_url;
            dialog.dataset.session=data.session==='all'?root.dataset.currentSession:data.session;
            appliedUrl=data.url;asyncTools.updateHistory(data.url,historyMode);
            if(scroll)root.querySelector('.nfm-ledger').scrollIntoView({behavior:'smooth',block:'start'});
        }catch(e){if(e.name!=='AbortError'&&ledgerRequest===controller)ledgerError(e.message);}
        finally{if(ledgerRequest===controller){ledgerRequest=null;ledgerBusy(false);}}
    }
    filterForm.addEventListener('submit',event=>{event.preventDefault();loadLedger(filterUrl());});
    filterForm.addEventListener('change',event=>{if(event.target.matches('select,input[type="date"]'))loadLedger(filterUrl());});
    $('nfSearch').addEventListener('input',()=>{clearTimeout(filterTimer);const search=$('nfSearch').value.trim();if(ledgerRequest)ledgerRequest.abort();if(search.length===1)return;filterTimer=setTimeout(()=>loadLedger(filterUrl(),'replace'),420);});
    root.addEventListener('click',event=>{
        const reset=event.target.closest('a[data-nfm-reset]'),page=event.target.closest('#nfmLedgerResults a.page-link');
        if((!reset&&!page)||asyncTools.modified(event))return;event.preventDefault();const url=(reset||page).href;if(reset)syncFilters(url);if(page){page.classList.add('nfm-page-pending');page.setAttribute('aria-busy','true');}loadLedger(url,'push',!!page).finally(()=>{if(page?.isConnected){page.classList.remove('nfm-page-pending');page.removeAttribute('aria-busy');}});
    });
    $('nfmLedgerRetry').addEventListener('click',()=>loadLedger(retryUrl,'replace'));
    window.addEventListener('popstate',()=>{if(new URL(location.href).pathname===new URL(root.dataset.manageUrl).pathname){syncFilters(location.href);loadLedger(location.href,'replace');}});
    asyncTools.bindDownloads(root, text=>dialog.open?message(text):ledgerError(text));
})();
