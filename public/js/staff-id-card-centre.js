/* Staff card centre. Deliberately independent of the student queue controls. */
(() => {
    'use strict';
    const root = document.getElementById('staffCardCentre');
    if (!root || root.dataset.initialized) return;
    root.dataset.initialized = 'true';
    document.body.classList.add('id-card-centre-page');
    const $ = id => document.getElementById(id);
    const form = $('sicFilters');
    const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const number = value => Number(value || 0).toLocaleString();
    const display = value => escape(value || 'Not recorded');
    const state = {page:1, status:'all', perPage:25, rows:[], filters:{}, selected:new Set(), loaded:false, optionsLoaded:false, request:0, controller:null, generating:false, cards:[], cardIndex:0, current:null};
    let returnFocus, previousOverflow;
    const headings = {all:'All staff', awaiting:'Awaiting verification', verified:'Verified cards', approved:'Approved for production', rejected:'Rejected cards', generated:'Ready for collection', collected:'Collected cards', issues:'Needs attention'};

    function switchType(type) {
        const staff = type === 'staff';
        const inventory = type === 'inventory';
        const student = $('studentIdCardApp');
        const inventoryPanel = $('idCardInventory');
        if (student) student.style.display = (staff || inventory) ? 'none' : '';
        root.hidden = !staff;
        if (inventoryPanel) inventoryPanel.hidden = !inventory;
        ['Students', 'Staff', 'Inventory'].forEach(name => {
            const active = name.toLowerCase() === type;
            const button = $('idcShow' + name);
            if (!button) return;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
        });
        const url = new URL(location.href);
        url.searchParams.set('card_type', type);
        history.replaceState(null, '', url);
        document.dispatchEvent(new CustomEvent('id-card-type-changed', {detail:type}));
        if (staff) {
            if (!state.loaded) load();
            if (!state.optionsLoaded) loadOptions();
        }
    }
    $('idcShowStudents').addEventListener('click', () => switchType('students'));
    $('idcShowStaff').addEventListener('click', () => switchType('staff'));
    $('idcShowInventory')?.addEventListener('click', () => switchType('inventory'));
    document.querySelector('.icc-switch').addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        const current = new URL(location.href).searchParams.get('card_type') || 'students';
        const available = ['students', 'staff'];
        if ($('idcShowInventory')) available.push('inventory');
        const index = available.indexOf(current);
        const next = available[(index + (event.key === 'ArrowRight' ? 1 : available.length - 1)) % available.length];
        switchType(next);
        $('idcShow' + next.charAt(0).toUpperCase() + next.slice(1))?.focus();
    });

    async function readResponse(response) {
        if (response.redirected || response.status === 401) throw Error('Your sign-in has expired. Please sign in again to continue.');
        const json = (response.headers.get('Content-Type') || '').includes('application/json');
        const data = json ? await response.json() : null;
        if (!response.ok) {
            if (response.status === 403) throw Error(data?.message || 'You do not have access to this action. Please contact the administrator.');
            if (response.status === 419) throw Error('Your page has expired. Refresh this page and try again.');
            throw Error(data?.message || 'The request could not be completed. Please try again.');
        }
        if (!data) throw Error('The staff list could not be opened. Refresh this page and sign in again if asked.');
        return data;
    }

    async function loadOptions() {
        try {
            const response = await fetch(root.dataset.optionsUrl, {credentials:'same-origin', headers:{Accept:'application/json'}});
            const data = await readResponse(response);
            const fill = (id, rows, value, title) => {
                const select = $(id), selected = select.value;
                select.replaceChildren(select.options[0]);
                rows.forEach(row => select.add(new Option(title(row), value(row))));
                select.value = selected;
            };
            fill('sicCategory', data.categories, row => row, row => row);
            fill('sicDepartment', data.departments, row => row.code, row => row.title);
            fill('sicUnit', data.units, row => row.id, row => row.name);
            state.optionsLoaded = true;
            $('sicOptionsError').hidden = true;
        } catch (error) {
            $('sicOptionsError').textContent = 'Filter choices could not be loaded. You can still search by name or staff number. Use Refresh to try again.';
            $('sicOptionsError').hidden = false;
        }
    }

    function busy(value) {
        $('sicLoading').hidden = !value;
        $('sicTableRegion').setAttribute('aria-busy', String(value));
        $('sicApply').disabled = value;
        $('sicApply').innerHTML = value ? '<span class="sic-spinner small"></span> Finding staff…' : '<i class="fas fa-search"></i> Find staff';
        $('sicRefresh').disabled = value;
        $('sicPerPage').disabled = value;
        $('sicPages').querySelectorAll('button').forEach(button => button.disabled = value || button.dataset.unavailable === 'true');
    }
    async function load() {
        state.controller?.abort();
        const controller = new AbortController();
        state.controller = controller;
        const sequence = ++state.request;
        const timeout = setTimeout(() => controller.abort(), 30000);
        busy(true);
        $('sicListError').hidden = true;
        try {
            const query = new URLSearchParams({...state.filters, status:state.status, page:state.page, per_page:state.perPage});
            const response = await fetch(root.dataset.dataUrl + '?' + query, {signal:controller.signal, credentials:'same-origin', headers:{Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}});
            const data = await readResponse(response);
            if (sequence !== state.request) return;
            state.rows = data.rows;
            state.page = data.pagination.page;
            state.selected.clear();
            state.loaded = true;
            root.querySelectorAll('[data-sic-count]').forEach(el => el.textContent = number(data.summary[el.dataset.sicCount]));
            renderRows();
            renderPages(data.pagination);
            $('sicListTitle').textContent = headings[state.status];
            $('sicListDescription').textContent = state.status === 'issues' ? 'Update the missing details on the staff record before generating a card.' : state.status === 'generated' ? 'Cards printed and waiting to be handed to staff.' : state.status === 'collected' ? 'Cards already handed to staff. Keep this list as your collection record.' : 'Review a staff member’s details before preparing their card.';
            $('sicFilterNote').textContent = number(data.summary.total) + ' matching staff';
        } catch (error) {
            if (sequence !== state.request) return;
            const message = error.name === 'AbortError' ? 'Loading is taking longer than expected. Please try again.' : error.message;
            $('sicListError').innerHTML = escape(message) + ' <button type="button" class="sic-button" data-sic-retry>Try again</button>';
            $('sicListError').hidden = false;
            $('sicRange').textContent = state.loaded ? 'Showing the previous records. The latest request did not finish.' : 'Staff records have not loaded.';
        } finally {
            clearTimeout(timeout);
            if (sequence === state.request) busy(false);
        }
    }
    const avatar = row => row.picture_url ? `<img src="${escape(row.picture_url)}" alt="" loading="lazy" data-sic-photo><i class="fas fa-user" hidden></i>` : '<i class="fas fa-user"></i>';
    function renderRows() {
        $('sicRows').innerHTML = state.rows.length ? state.rows.map(row => `<tr>
            <td class="sic-select">${root.dataset.canIssue === '1' && row.can_generate ? `<input type="checkbox" data-sic-select="${row.id}" aria-label="Select ${escape(row.name)}">` : ''}</td>
            <td><div class="sic-person"><div class="sic-avatar">${avatar(row)}</div><div><strong>${display(row.name)}</strong><span>${display(row.username)}</span><small>${display(row.designation)}</small></div></div></td>
            <td data-label="Department / unit"><div class="sic-cell"><strong>${display(row.department_title)}</strong><small>${display(row.staff_category)}</small></div></td>
            <td data-label="Card record"><div class="sic-cell"><span class="sic-badge ${row.generated_at ? 'green' : 'amber'}">${row.generated_at ? 'Generated' : 'Awaiting generation'}</span>${row.missing.length ? `<small class="sic-missing">Missing: ${escape(row.missing.join(', '))}</small>` : ''}${row.generated_at ? `<small>${escape(row.generated_at)}</small>` : ''}</div></td>
            <td class="sic-action"><button type="button" class="sic-button" data-sic-view="${row.id}">View details <i class="fas fa-arrow-right"></i></button></td></tr>`).join('') : '<tr><td colspan="5"><div class="sic-empty"><i class="far fa-id-card"></i><h3>No staff match this view</h3><p>Try another name, category or department, or clear the filters.</p><button type="button" class="sic-button" data-sic-clear>Clear filters</button></div></td></tr>';
        updateSelection();
    }
    function enhanceReviewRows() {
        const label={awaiting:'Awaiting verification',verified:'Verified',approved:'Approved for production',rejected:'Rejected',ready:'Ready for collection',collected:'Collected'};
        root.querySelectorAll('#sicRows tr').forEach((tr,index)=>{const row=state.rows[index];if(!row||!tr.children[3])return;const cell=tr.children[3];cell.querySelector('.sic-badge')?.remove();const badge=document.createElement('span');badge.className='sic-badge '+(row.workflow_status==='rejected'?'red':row.workflow_status==='approved'||row.workflow_status==='ready'?'green':row.workflow_status==='verified'?'blue':'amber');badge.textContent=label[row.workflow_status]||'Awaiting verification';cell.insertBefore(badge,cell.firstChild);if(row.verification_comment||row.approval_comment){const note=document.createElement('small');note.className='sic-missing';note.textContent=row.verification_comment||row.approval_comment;cell.appendChild(note);}});
    }
    const reviewRowsObserver=new MutationObserver(()=>setTimeout(enhanceReviewRows,0));
    reviewRowsObserver.observe($('sicRows'),{childList:true});
    document.addEventListener('error', event => {
        if (!event.target.matches?.('[data-sic-photo]')) return;
        event.target.hidden = true;
        if (event.target.nextElementSibling) event.target.nextElementSibling.hidden = false;
    }, true);
    function renderPages(p) {
        const first = p.total ? (p.page - 1) * p.per_page + 1 : 0;
        $('sicRange').textContent = `Showing ${number(first)}–${number(Math.min(p.total, p.page * p.per_page))} of ${number(p.total)} staff`;
        const buttons = [{page:p.page-1, label:'Previous', disabled:p.page<=1}];
        const start = Math.max(1, Math.min(p.page-2, p.last_page-4));
        for (let i=start; i<=Math.min(p.last_page,start+4); i++) buttons.push({page:i, label:i});
        buttons.push({page:p.page+1, label:'Next', disabled:p.page>=p.last_page});
        $('sicPages').innerHTML = buttons.map(b => `<button type="button" class="${b.page === p.page ? 'active' : ''}" data-sic-page="${b.page}" data-unavailable="${!!b.disabled}" ${b.disabled ? 'disabled' : ''} ${b.page===p.page?'aria-current="page"':''}>${b.label}</button>`).join('');
    }
    function updateSelection() {
        if (!$('sicSelection')) return;
        $('sicSelection').hidden = !state.selected.size;
        $('sicSelectedCount').textContent = state.selected.size + ' staff selected';
        const eligible = state.rows.filter(row => row.can_generate);
        $('sicSelectAll').checked = eligible.length > 0 && state.selected.size === eligible.length;
        $('sicSelectAll').indeterminate = state.selected.size > 0 && state.selected.size < eligible.length;
        $('sicSelectAll').disabled = !eligible.length;
    }
    function bindSummaryCards() {
        root.querySelectorAll('[data-sic-summary-status]').forEach(card => {
            if (card.dataset.sicSummaryBound) return;
            card.dataset.sicSummaryBound='1';
            const activate=()=>selectTab(card.dataset.sicSummaryStatus);
            card.addEventListener('click',activate);
            card.addEventListener('keydown',event=>{
                if (event.key!=='Enter' && event.key!==' ') return;
                event.preventDefault();
                activate();
            });
        });
    }
    function selectTab(status) {
        state.status = status;
        state.page = 1;
        root.querySelectorAll('[data-sic-tab]').forEach(tab => {
            tab.classList.toggle('active', tab.dataset.sicTab === status);
            tab.setAttribute('aria-pressed', String(tab.dataset.sicTab === status));
        });
        return load();
    }
    bindSummaryCards();
    form.addEventListener('submit', event => {event.preventDefault(); state.filters=Object.fromEntries([...new FormData(form)].filter(([,value])=>value)); state.page=1; load();});
    form.addEventListener('reset', () => {state.filters={}; state.page=1; setTimeout(load,0);});
    $('sicPerPage').addEventListener('change', event => {state.perPage=Number(event.target.value);state.page=1;load();});
    $('sicRefresh').addEventListener('click', () => {load();if(!state.optionsLoaded)loadOptions();});
    $('sicMoreFilters').addEventListener('click', event => {
        const open = form.classList.toggle('show-all-filters');
        event.currentTarget.setAttribute('aria-expanded', String(open));
    });
    root.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.sicTab) selectTab(button.dataset.sicTab);
        if (button.dataset.sicPage) {state.page=Number(button.dataset.sicPage);load();}
        if (button.dataset.sicView) showDetails(state.rows.find(row=>String(row.id)===button.dataset.sicView));
        if (button.dataset.sicReview) { const tr=button.closest('tr'); const username=tr?.querySelector('.sic-person span')?.textContent?.trim(); const row=state.rows.find(item=>String(item.username)===String(username)); if(row) reviewStaff(row,button.dataset.sicReview,button.dataset.decision,button); }
        if (button.hasAttribute('data-sic-retry')) load();
        if (button.hasAttribute('data-sic-clear')) {form.reset();selectTab('all');}
    });
    root.addEventListener('change', event => {
        if (event.target.dataset.sicSelect) {
            const id=Number(event.target.dataset.sicSelect);
            event.target.checked ? state.selected.add(id) : state.selected.delete(id);
            updateSelection();
        }
    });
    $('sicSelectAll')?.addEventListener('change', event => {
        state.selected = new Set(event.target.checked ? state.rows.filter(row=>row.can_generate).map(row=>row.id) : []);
        root.querySelectorAll('[data-sic-select]').forEach(el=>el.checked=state.selected.has(Number(el.dataset.sicSelect)));
        updateSelection();
    });
    $('sicDeselect')?.addEventListener('click', () => {state.selected.clear();renderRows();});

    function openDialog(id) {
        if (!$('sicDetails').hidden || !$('sicPdf').hidden) {
            $('sicDetails').hidden=true; $('sicPdf').hidden=true;
        } else {returnFocus=document.activeElement;previousOverflow=document.body.style.overflow;}
        document.body.style.overflow='hidden';
        $(id).hidden=false;
        $(id).querySelector('button').focus();
    }
    function closeDialog() {
        if (state.generating) return;
        $('sicDetails').hidden=true; $('sicPdf').hidden=true;
        if ($('sicMediaPanel')) $('sicMediaPanel').hidden=true;
        document.body.style.overflow=previousOverflow || '';
        returnFocus?.focus();
    }
    function mediaStatus(message, type='') {
        const el=$('sicMediaStatus'); if (!el) return;
        if (!message) {el.hidden=true;el.textContent='';el.className='sic-media-status';return;}
        el.hidden=false; el.className='sic-media-status '+type;
        el.innerHTML=type==='working'?'<span class="sic-spinner small"></span> '+escape(message):escape(message);
    }
    function setPreview(el,url) { if (el) el.innerHTML=url?`<img src="${escape(url)}" alt="">`:'<i class="fas fa-user"></i>'; }
    function drawSignatureImage(url) {
        const canvas=$('sicStaffSignatureCanvas'); if (!canvas) return;
        const ctx=canvas.getContext('2d'); ctx.clearRect(0,0,canvas.width,canvas.height);
        $('sicStaffSignaturePlaceholder').hidden=!!url;
        if (!url) return;
        const img=new Image(); img.onload=()=>{const scale=Math.min((canvas.width-30)/img.width,(canvas.height-30)/img.height,1);const w=img.width*scale,h=img.height*scale;ctx.drawImage(img,(canvas.width-w)/2,(canvas.height-h)/2,w,h);}; img.src=url;
    }
    function resetMediaEditor(row) {
        $('sicMediaForm')?.reset(); $('sicMediaStaffId').value=row?.id||''; state.mediaSignatureFile=null;
        setPreview($('sicStaffPhotoPreview'),row?.picture_url); drawSignatureImage(row?.signature_url);
        if ($('sicStaffPictureNote')) $('sicStaffPictureNote').textContent=row?.picture_url?'Current photo is shown. Choose a new one only if it needs replacing.':'A passport photo is required before the card can be generated.';
        mediaStatus('');
    }
    function renderDetails(row) {
        state.current=row;
        const cardStage=row.collected_at?'Collected':row.generated_at?'Ready for collection':row.approval_status==='approved'?'Approved · ready for production':row.verification_status==='verified'?'Verified · awaiting approval':row.verification_status==='rejected'||row.approval_status==='rejected'?'Returned for correction':'Awaiting verification';
        const fields=[['Staff number',row.username],['Designation',row.designation],['Department / unit',row.department_title],['Staff category',row.staff_category],['State of origin',row.state],['Nationality',row.nationality],['Phone number',row.phone],['Emergency contact',row.kin_name],['Emergency phone',row.kin_phone]];
        const signature=row.signature_url?`<img src="${escape(row.signature_url)}" alt="Signature">`:'<i class="fas fa-pen-nib"></i>';
        $('sicDetailBody').innerHTML=`<div class="sic-profile"><div class="sic-profile-photo">${row.picture_url?`<img src="${escape(row.picture_url)}" alt="">`:'<i class="fas fa-user"></i>'}</div><div><h3>${display(row.name)}</h3><p>${display(row.username)}</p><span class="sic-badge ${row.collected_at?'green':row.generated_at||row.approval_status==='approved'?'green':row.verification_status==='verified'?'blue':row.verification_status==='rejected'||row.approval_status==='rejected'?'red':'amber'}">${escape(cardStage)}</span></div><div class="sic-profile-signature">${signature}<small>Signature</small></div></div>${row.verification_comment||row.approval_comment?`<div class="sic-error"><i class="fas fa-comment-dots"></i> Correction requested: ${escape(row.verification_comment||row.approval_comment)}</div>`:''}${(row.missing||[]).length?`<div class="sic-error"><i class="fas fa-info-circle"></i> Before a card can be generated, add: ${escape(row.missing.join(', '))}.</div>`:''}<h4>Details for the identity card</h4><dl class="sic-details-grid">${fields.map(([label,value])=>`<div><dt>${label}</dt><dd>${display(value)}</dd></div>`).join('')}</dl>${row.generated_at?`<div class="sic-history-note"><i class="far fa-clock"></i> First generated ${escape(row.generated_at)}${row.generated_by?' by '+escape(row.generated_by):''}</div>`:''}`;
        $('sicGenerate').hidden=root.dataset.canIssue!=='1'; $('sicGenerate').disabled=!row.can_generate;
        $('sicGenerate').innerHTML='<i class="fas fa-print"></i> '+(row.generated_at?'Generate again':'Generate ID card');
        const collectAction=$('sicCollect');
        if(collectAction){collectAction.hidden=root.dataset.canCollect!=='1'||!row.can_collect;collectAction.disabled=false;collectAction.innerHTML='<i class="fas fa-hand-holding-heart"></i> Mark collected';}
        let download=$('sicDownload');
        if (!download) {
            download=document.createElement('a');
            download.id='sicDownload';
            download.className='sic-button soft';
            download.target='_blank';
            download.rel='noopener';
            download.innerHTML='<i class="fas fa-download"></i> Download card';
            $('sicGenerate')?.parentElement?.insertBefore(download,$('sicGenerate'));
        }
        const canDownload=root.dataset.canDownload==='1' && !!row.generated_at && !!root.dataset.downloadUrl;
        download.hidden=!canDownload;
        if (canDownload) {
            download.href=root.dataset.downloadUrl.replace('__ID__',encodeURIComponent(row.id));
            download.download='staff-id-card-'+String(row.username||row.id).replace(/[^a-z0-9_-]/gi,'_')+'.pdf';
        } else {
            download.removeAttribute('href');
            download.removeAttribute('download');
        }
        $('sicGenerateHelp').textContent=row.can_generate?'Check the photo and details before generating.':(row.missing||[]).length?'Complete the missing details using Update photo & signature first.':root.dataset.canIssue==='1'?'Ask another authorised officer to prepare your own card.':'You can review this record. Card generation is not available to your account.';
        $('sicMediaToggle').hidden=root.dataset.canMedia!=='1'; resetMediaEditor(row);
    }
    function reviewComment(title) {
        if (window.Swal?.fire) return window.Swal.fire({title, input:'textarea', inputLabel:'Comment for the staff member', inputPlaceholder:'Explain what needs to be corrected…', inputAttributes:{maxlength:2000}, showCancelButton:true, confirmButtonText:'Continue', inputValidator:value=>!String(value||'').trim()?'A comment is required.':undefined}).then(result=>result.isConfirmed?String(result.value||'').trim():null);
        const value=window.prompt(title+'\\n\\nEnter the comment that will be shown to the staff member:'); return Promise.resolve(value&&value.trim()?value.trim():null);
    }
    async function reviewStaff(row, stage, decision, button) {
        let comment=null; if(decision==='rejected'){comment=await reviewComment(stage==='verify'?'Reject document verification':'Reject production approval');if(!comment)return;}
        else if(window.Swal?.fire){const result=await window.Swal.fire({title:stage==='verify'?'Verify this card?':'Approve this card for production?',text:stage==='verify'?'The submitted photo and signature will move to the approval stage.':'This card will become eligible for generation.',icon:'question',showCancelButton:true,reverseButtons:true,focusCancel:true,confirmButtonText:stage==='verify'?'Verify card':'Approve card',cancelButtonText:'Cancel',confirmButtonColor:'#0879b4',cancelButtonColor:'#64748b'});if(!result.isConfirmed)return;}
        else if(!window.confirm(stage==='verify'?'Verify this card and send it to approval?':'Approve this card for production?'))return;
        const original=button.innerHTML;button.disabled=true;button.innerHTML='<span class="sic-spinner small"></span> Saving…';
        try {
            const response=await fetch(root.dataset[stage+'Url'],{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':root.dataset.csrf},body:JSON.stringify({staff_id:row.id,decision,comment})});
            const data=await readResponse(response);
            // The item leaves its old queue as soon as a stage is completed.
            // Load its new queue before rendering the still-open details modal,
            // so Verify becomes Approve and the next valid action is visible.
            const nextStatus=decision==='rejected'?'rejected':(stage==='verify'?'verified':'approved');
            const updated={...row,verification_status:stage==='verify'?decision:row.verification_status,approval_status:stage==='approve'?decision:(stage==='verify'?'pending':row.approval_status),workflow_status:nextStatus,verification_comment:stage==='verify'&&decision==='rejected'?comment:null,approval_comment:stage==='approve'&&decision==='rejected'?comment:null,can_verify:false,can_approve:decision!=='rejected'&&stage==='verify'&&root.dataset.canApprove==='1',can_generate:decision==='approved'&&root.dataset.canIssue==='1'&&!(row.missing||[]).length};
            state.current=updated;
            toast(data.message||'The review was saved.');
            // Rebuild the modal immediately from the successful response. The
            // old button is detached before a background queue refresh begins.
            showDetails(updated);
            selectTab(nextStatus).then(()=>{
                const fresh=state.rows.find(item=>String(item.id)===String(row.id));
                if(fresh) showDetails(fresh);
            }).catch(error=>mediaStatus('Review saved. The next stage could not refresh yet: '+error.message,'error'));
        } catch(error) {
            if(window.Swal?.fire) await window.Swal.fire({icon:'error',title:'Could not save review',text:error.message,confirmButtonColor:'#0879b4'});
            else window.alert(error.message);
        } finally { button.disabled=false; button.innerHTML=original; }
    }
    function attachReviewActions(row) {
        const footer=document.querySelector('#sicDetails footer > div:last-child'); if(!footer)return;
        footer.querySelectorAll('.sic-review-actions').forEach(el=>el.remove());
        const wrap=document.createElement('span');wrap.className='sic-review-actions';
        const add=(id,label,icon,stage,decision,kind)=>{const button=document.createElement('button');button.type='button';button.id=id;button.className='sic-button '+kind;button.innerHTML='<i class="fas '+icon+'"></i> '+label;button.addEventListener('click',()=>reviewStaff(row,stage,decision,button));wrap.appendChild(button);};
        if(root.dataset.canVerify==='1'&&row.can_verify){add('sicVerify','Verify','fa-check','verify','verified','primary');add('sicRejectVerify','Reject','fa-xmark','verify','rejected','danger');}
        if(root.dataset.canApprove==='1'&&row.can_approve){add('sicApprove','Approve production','fa-stamp','approve','approved','primary');add('sicRejectApprove','Reject','fa-xmark','approve','rejected','danger');}
        if(wrap.children.length)footer.insertBefore(wrap,footer.firstChild);
    }
    async function showDetails(row) {
        if (!row) return;
        renderDetails(row); attachReviewActions(row); openDialog('sicDetails');
        try {
            const response=await fetch(root.dataset.previewUrl.replace('__ID__',encodeURIComponent(row.id)),{credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            const payload=await readResponse(response); const detail=payload.staff||{};
            const merged={...row,...detail,missing:detail.missing_media||row.missing||[]};
            merged.can_generate=row.can_generate && merged.missing.length===0;
            renderDetails(merged); attachReviewActions(merged);
        } catch(error) { mediaStatus('The latest staff details could not be loaded. The list values are still shown.','error'); }
    }
    function setupMediaEditor() {
        const canvas=$('sicStaffSignatureCanvas'), ctx=canvas?.getContext('2d'); let drawing=false;
        const point=e=>{const r=canvas.getBoundingClientRect();return{x:(e.clientX-r.left)*canvas.width/r.width,y:(e.clientY-r.top)*canvas.height/r.height};};
        const finish=()=>{if(!drawing)return;drawing=false;$('sicStaffSignaturePlaceholder').hidden=true;canvas.toBlob(blob=>{if(blob)state.mediaSignatureFile=new File([blob],'staff-signature.png',{type:'image/png'});},'image/png');};
        canvas?.addEventListener('pointerdown',e=>{drawing=true;canvas.setPointerCapture?.(e.pointerId);const p=point(e);ctx.beginPath();ctx.moveTo(p.x,p.y);});
        canvas?.addEventListener('pointermove',e=>{if(!drawing)return;const p=point(e);ctx.lineWidth=4;ctx.lineCap='round';ctx.strokeStyle='#173b57';ctx.lineTo(p.x,p.y);ctx.stroke();});
        canvas?.addEventListener('pointerup',finish); canvas?.addEventListener('pointercancel',finish);
        $('sicStaffPictureChoose')?.addEventListener('click',()=>$('sicStaffPicture').click());
        $('sicStaffPictureCamera')?.addEventListener('click',()=>{$('sicStaffPicture').setAttribute('capture','environment');$('sicStaffPicture').click();});
        $('sicStaffPicture')?.addEventListener('change',async e=>{const file=e.target.files?.[0];if(!file)return;setPreview($('sicStaffPhotoPreview'),URL.createObjectURL(file));mediaStatus('Preparing the photo…','working');const fd=new FormData();fd.append('staff_id',state.current?.id||'');fd.append('picture',file);fd.append('preview','1');try{const response=await fetch(root.dataset.mediaUrl,{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':root.dataset.csrf},body:fd});const payload=await readResponse(response);if(payload.preview)setPreview($('sicStaffPhotoPreview'),payload.preview);$('sicStaffPictureNote').textContent=payload.message||'Photo prepared and ready to save.';mediaStatus(payload.message||'Photo prepared successfully.','success');}catch(error){mediaStatus(error.message,'error');}});
        $('sicStaffSignatureUpload')?.addEventListener('click',()=>$('sicStaffSignatureFile').click());
        $('sicStaffSignatureFile')?.addEventListener('change',e=>{const file=e.target.files?.[0];if(!file)return;state.mediaSignatureFile=file;const reader=new FileReader();reader.onload=()=>drawSignatureImage(reader.result);reader.readAsDataURL(file);mediaStatus('Signature selected. Save the documents to apply it.','success');});
        $('sicStaffSignatureClear')?.addEventListener('click',()=>{ctx?.clearRect(0,0,canvas.width,canvas.height);state.mediaSignatureFile=null;$('sicStaffSignatureFile').value='';$('sicStaffSignaturePlaceholder').hidden=false;});
        $('sicMediaToggle')?.addEventListener('click',()=>{$('sicMediaPanel').hidden=!$('sicMediaPanel').hidden;if(!$('sicMediaPanel').hidden)$('sicMediaPanel').scrollIntoView({block:'nearest'});});
        $('sicMediaForm')?.addEventListener('submit',async e=>{e.preventDefault();if(!state.current||state.mediaSaving)return;state.mediaSaving=true;const button=$('sicMediaSave');button.disabled=true;button.innerHTML='<span class="sic-spinner small"></span> Saving…';mediaStatus('Saving the staff documents…','working');const fd=new FormData(e.currentTarget);if(state.mediaSignatureFile&&!fd.get('signiture')?.name)fd.set('signiture',state.mediaSignatureFile);try{const response=await fetch(root.dataset.mediaUrl,{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':root.dataset.csrf},body:fd});const payload=await readResponse(response);mediaStatus(payload.message||'Staff card documents updated successfully.','success');$('sicMediaPanel').hidden=true;await load();const fresh=state.rows.find(item=>String(item.id)===String(state.current.id))||state.current;await showDetails(fresh);}catch(error){mediaStatus(error.message,'error');}finally{state.mediaSaving=false;button.disabled=false;button.innerHTML='<i class="fas fa-save"></i> Save card documents';}});
    }
    function setupExistingStaffPhoto() {
        const form = $('sicMediaForm'), card = $('sicStaffPhotoPreview')?.closest('.sic-media-card');
        if (!form || !card || $('sicStaffPictureProcessCurrent')) return;
        const button = document.createElement('button');
        button.type = 'button'; button.id = 'sicStaffPictureProcessCurrent';
        button.className = 'sic-button soft';
        button.innerHTML = '<i class="fas fa-wand-magic-sparkles"></i> Process current photo';
        $('sicStaffPictureCamera')?.after(button);
        let processingExisting = false;
        const setStatus = (message, type = 'working') => mediaStatus(message, type);
        button.addEventListener('click', async () => {
            if (!state.current?.picture_url) { setStatus('There is no saved photo on this record. Choose a new photo instead.', 'error'); return; }
            button.disabled = true; setStatus('Preparing the current photo…', 'working');
            const body = new FormData(); body.append('staff_id', state.current.id); body.append('preview', '1'); body.append('process_existing', '1');
            try {
                const response = await fetch(root.dataset.mediaUrl, {method:'POST', credentials:'same-origin', headers:{Accept:'application/json','X-CSRF-TOKEN':root.dataset.csrf}, body});
                const payload = await readResponse(response);
                if (!response.ok) throw new Error(payload.message || 'The current photo could not be prepared.');
                if (payload.preview) setPreview($('sicStaffPhotoPreview'), payload.preview);
                $('sicStaffPictureNote').textContent = 'Current photo prepared. Save the update to apply it.';
                processingExisting = true; setStatus('Current photo prepared. Save the update to apply it.', 'success');
            } catch (error) { processingExisting = false; setStatus(error.message, 'error'); }
            finally { button.disabled = false; }
        });
        form.addEventListener('submit', async event => {
            if (!processingExisting) return;
            event.preventDefault(); event.stopImmediatePropagation();
            const save = $('sicMediaSave');
            if (state.mediaSignatureFile && !form.signiture.files.length) form.signiture.files = (() => { const transfer = new DataTransfer(); transfer.items.add(state.mediaSignatureFile); return transfer.files; })();
            save.disabled = true; save.innerHTML = '<span class="sic-spinner small"></span> Saving…'; setStatus('Saving the prepared photo…', 'working');
            const body = new FormData(form); body.set('process_existing', '1');
            try {
                const response = await fetch(root.dataset.mediaUrl, {method:'POST', credentials:'same-origin', headers:{Accept:'application/json','X-CSRF-TOKEN':root.dataset.csrf}, body});
                const payload = await readResponse(response);
                if (!response.ok) throw new Error(payload.message || 'The prepared photo could not be saved.');
                processingExisting = false; form.reset(); state.mediaSignatureFile = null;
                setStatus(payload.message || 'The prepared photo was saved successfully.', 'success');
                await load(); const fresh = state.rows.find(item => String(item.id) === String(state.current.id)) || state.current; await showDetails(fresh);
            } catch (error) { setStatus(error.message, 'error'); }
            finally { save.disabled = false; save.innerHTML = '<i class="fas fa-save"></i> Save card documents'; }
        }, true);
    }
    function setupStaffCameraCapture() {
        const input = $('sicStaffPicture');
        const originalButton = $('sicStaffPictureCamera');
        if (!input || !originalButton || $('sicStaffCameraOverlay')) return;

        // Replace the old file-input-only handler so staff get the same live
        // camera experience as students on both desktop and mobile.
        const cameraButton = originalButton.cloneNode(true);
        cameraButton.innerHTML = '<i class="fas fa-camera"></i> Take photo with camera';
        originalButton.replaceWith(cameraButton);
        $('sicStaffPictureChoose').innerHTML = '<i class="fas fa-upload"></i> Choose a photo';

        const overlay = document.createElement('div');
        overlay.id = 'sicStaffCameraOverlay';
        overlay.className = 'idc-camera-overlay';
        overlay.innerHTML = '<div class="idc-camera-dialog" role="dialog" aria-modal="true" aria-label="Take a staff photo"><header class="idc-camera-head"><div><strong>Take a photo</strong><small>Position the staff member in the frame, then capture.</small></div><button type="button" class="idc-close" data-sic-camera-close aria-label="Close camera"><i class="fas fa-times"></i></button></header><div class="idc-camera-stage"><video class="idc-camera-video" autoplay playsinline muted></video></div><footer class="idc-camera-actions"><button type="button" class="idc-btn" data-sic-camera-close>Cancel</button><button type="button" class="idc-btn soft" data-sic-camera-switch><i class="fas fa-camera-rotate"></i> Switch camera</button><button type="button" class="idc-btn primary" data-sic-camera-capture><i class="fas fa-camera"></i> Capture photo</button></footer></div>';
        document.body.appendChild(overlay);

        const video = overlay.querySelector('.idc-camera-video');
        const capture = overlay.querySelector('[data-sic-camera-capture]');
        const switchCamera = overlay.querySelector('[data-sic-camera-switch]');
        let stream = null;
        let facingMode = 'user';
        const close = () => {
            stream?.getTracks().forEach(track => track.stop());
            stream = null;
            if (video) video.srcObject = null;
            overlay.classList.remove('open');
        };
        const start = async () => {
            stream?.getTracks().forEach(track => track.stop());
            stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: facingMode}}, audio: false});
            video.srcObject = stream;
            overlay.classList.add('open');
        };
        const useFile = file => {
            if (!file) return;
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', {bubbles: true}));
        };

        overlay.querySelectorAll('[data-sic-camera-close]').forEach(button => button.addEventListener('click', close));
        cameraButton.addEventListener('click', async () => {
            if (!navigator.mediaDevices?.getUserMedia) {
                input.setAttribute('capture', 'user');
                input.click();
                return;
            }
            try { await start(); }
            catch (_) {
                mediaStatus('Camera access is not available. You can choose a photo from the device instead.', 'error');
                input.setAttribute('capture', 'user');
                input.click();
            }
        });
        switchCamera?.addEventListener('click', async () => {
            facingMode = facingMode === 'user' ? 'environment' : 'user';
            try { await start(); }
            catch (_) {
                facingMode = facingMode === 'user' ? 'environment' : 'user';
                mediaStatus('That camera is not available. Try switching back or choose a photo from the device.', 'error');
            }
        });
        capture?.addEventListener('click', () => {
            if (!video?.videoWidth || !video?.videoHeight) {
                mediaStatus('The camera is still starting. Please try again in a moment.', 'error');
                return;
            }
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(blob => {
                if (!blob) {
                    mediaStatus('The photo could not be captured. Please try again.', 'error');
                    return;
                }
                useFile(new File([blob], 'camera-photo.jpg', {type: 'image/jpeg'}));
                close();
            }, 'image/jpeg', .92);
        });

        // Match the student drop-to-upload convenience for desktop users.
        const photoCard = $('sicStaffPhotoPreview')?.closest('.sic-media-card');
        if (photoCard) {
            ['dragenter', 'dragover'].forEach(type => photoCard.addEventListener(type, event => {
                event.preventDefault();
                photoCard.classList.add('is-dragging');
            }));
            ['dragleave', 'drop'].forEach(type => photoCard.addEventListener(type, event => {
                event.preventDefault();
                photoCard.classList.remove('is-dragging');
            }));
            photoCard.addEventListener('drop', event => useFile(event.dataTransfer?.files?.[0]));
        }
    }

    setupMediaEditor();
    setupStaffCameraCapture();
    setupExistingStaffPhoto();
    document.querySelectorAll('.sic-dialog-layer [data-sic-close]').forEach(button=>button.addEventListener('click',closeDialog));
    document.querySelectorAll('.sic-dialog-layer').forEach(layer=>layer.addEventListener('click',event=>{if(event.target===layer)closeDialog();}));
    document.addEventListener('keydown', event => {
        const dialog = !$('sicPdf').hidden ? $('sicPdf') : !$('sicDetails').hidden ? $('sicDetails') : null;
        if (!dialog) return;
        if (event.key==='Escape') closeDialog();
        if (event.key==='Tab') {
            const focusable=[...dialog.querySelectorAll('button:not(:disabled), a[href], iframe')].filter(el=>!el.hidden && !el.closest('[hidden]'));
            const first=focusable[0], last=focusable[focusable.length-1];
            if (event.shiftKey && document.activeElement===first) {event.preventDefault();last?.focus();}
            if (!event.shiftKey && document.activeElement===last) {event.preventDefault();first?.focus();}
        }
    });
    function showCard() {
        const card=state.cards[state.cardIndex];
        if (!card) return;
        $('sicFrame').src=card.url; $('sicFrame').hidden=false;
        $('sicPdfTitle').textContent=card.name;
        $('sicPdfCount').textContent=`Card ${state.cardIndex+1} of ${state.cards.length}`;
        $('sicPdfPrev').disabled=state.cardIndex===0;
        $('sicPdfNext').disabled=state.cardIndex===state.cards.length-1;
        ['sicPdfOpen','sicPdfDownload'].forEach(id=>{$(id).href=card.url;$(id).hidden=false;});
        $('sicPdfDownload').download=card.filename;
    }
    async function generate(rows) {
        if (state.generating || !rows.length) return;
        state.generating=true;
        state.cards.forEach(card=>URL.revokeObjectURL(card.url));state.cards=[];state.cardIndex=0;
        $('sicFrame').hidden=true;$('sicFrame').src='about:blank';
        ['sicPdfOpen','sicPdfDownload','sicPdfError'].forEach(id=>$(id).hidden=true);
        $('sicPdfPrev').disabled=true;$('sicPdfNext').disabled=true;
        $('sicPdfCount').textContent='';$('sicPdfTitle').textContent='Preparing ID cards';$('sicPdfKicker').textContent='PLEASE WAIT';
        $('sicPdfProgress').hidden=false;
        openDialog('sicPdf');
        $('sicPdf').querySelectorAll('[data-sic-close]').forEach(el=>el.disabled=true);
        const errors=[];
        for (const [index,row] of rows.entries()) {
            $('sicPdfMessage').textContent=`Preparing ${index+1} of ${rows.length}: ${row.name}`;
            const controller=new AbortController();const timer=setTimeout(()=>controller.abort(),90000);
            try {
                const response=await fetch(root.dataset.generateUrl+'/'+row.id,{method:'POST',credentials:'same-origin',signal:controller.signal,headers:{Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || root.dataset.csrf}});
                if (!response.ok || response.redirected || !(response.headers.get('Content-Type')||'').includes('application/pdf')) {await readResponse(response);throw Error('No card was returned. Please try again.');}
                const blob=await response.blob();
                state.cards.push({name:row.name,url:URL.createObjectURL(blob),filename:'staff-id-card-'+String(row.username).replace(/[^a-z0-9_-]/gi,'_')+'.pdf'});
            } catch(error) {
                errors.push(row.name+': '+(error.name==='AbortError'?'The card is taking too long. Please try this card again.':error.message));
                if (rows.length>1 && /sign.in|expired|access/.test(error.message)) {errors.push('The remaining cards were not processed.');break;}
            } finally {clearTimeout(timer);}
        }
        state.generating=false;
        $('sicPdf').querySelectorAll('[data-sic-close]').forEach(el=>el.disabled=false);
        $('sicPdfProgress').hidden=true;
        $('sicPdfKicker').textContent=state.cards.length?'GENERATION COMPLETE':'CARD NOT GENERATED';
        if (errors.length) {$('sicPdfError').textContent=errors.join('\n');$('sicPdfError').hidden=false;}
        if (state.cards.length) showCard(); else $('sicPdfTitle').textContent='Please review the details';
        load();
    }
    $('sicGenerate').addEventListener('click',()=>{if(state.current?.can_generate)generate([state.current]);});
    $('sicCollect')?.addEventListener('click', async event => {
        const button=event.currentTarget, row=state.current;
        if(!row?.can_collect || root.dataset.canCollect!=='1') return;
        if(window.Swal?.fire){const answer=await window.Swal.fire({title:'Mark this card as collected?',text:'This records that the printed card has been handed to the staff member.',icon:'question',showCancelButton:true,reverseButtons:true,focusCancel:true,confirmButtonText:'Mark collected',cancelButtonText:'Cancel',confirmButtonColor:'#0879b4',cancelButtonColor:'#64748b'});if(!answer.isConfirmed)return;}
        else if(!window.confirm('Mark this card as collected?')) return;
        const original=button.innerHTML;button.disabled=true;button.innerHTML='<span class="sic-spinner small"></span> Saving…';
        try{
            const response=await originalFetch(root.dataset.collectUrl+'/'+encodeURIComponent(row.id),{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf()}});
            const payload=await readResponse(response);
            await selectTab('collected');
            const fresh=state.rows.find(item=>String(item.id)===String(row.id));
            if(fresh) await showDetails(fresh);
            else {state.current={...row,can_collect:false,collected_at:new Date().toISOString()};renderDetails(state.current);attachReviewActions(state.current);}
            if(window.Swal?.fire) await window.Swal.fire({icon:'success',title:'Collection recorded',text:payload.message||'The card was marked as collected.',timer:1500,showConfirmButton:false});
            else window.alert(payload.message||'The card was marked as collected.');
        }catch(error){if(window.Swal?.fire)await window.Swal.fire({icon:'error',title:'Could not record collection',text:error.message});else window.alert(error.message);}
        finally{button.disabled=false;button.innerHTML=original;}
    });
    $('sicBulk')?.addEventListener('click',()=>generate(state.rows.filter(row=>state.selected.has(row.id) && row.can_generate)));
    $('sicPdfPrev').addEventListener('click',()=>{if(state.cardIndex>0){state.cardIndex--;showCard();}});
    $('sicPdfNext').addEventListener('click',()=>{if(state.cardIndex<state.cards.length-1){state.cardIndex++;showCard();}});
    // Keep fixed dialogs outside portal wrappers which establish transform contexts.
    document.body.append($('sicDetails'),$('sicPdf'));
    const initialType = new URL(location.href).searchParams.get('card_type');
    if (initialType === 'staff' || initialType === 'inventory') switchType(initialType);
})();

/* Collection controls are kept in a small enhancement layer so the core
 * generation workflow remains easy to audit. */
(() => {
    'use strict';
    const root = document.getElementById('staffCardCentre');
    if (!root || root.dataset.collectionReady) return;
    root.dataset.collectionReady = 'true';
    const $ = id => document.getElementById(id);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || root.dataset.csrf || '';
    const rows = () => root._staffRows || [];
    const toast = (message, error = false) => {
        let el = $('sicCollectionToast');
        if (!el) { el = document.createElement('div'); el.id = 'sicCollectionToast'; el.className = 'sic-toast'; document.body.appendChild(el); }
        el.textContent = message; el.className = 'sic-toast show' + (error ? ' error' : '');
        clearTimeout(el._timer); el._timer = setTimeout(() => el.className = 'sic-toast', 4200);
    };
    const updateSelectionButtons = () => {
        const selected = [...root.querySelectorAll('[data-sic-select]:checked')];
        const collectable = selected.some(input => rows().find(row => String(row.id) === String(input.dataset.sicSelect))?.can_collect);
        const button = $('sicBulkCollect');
        if (button) { button.hidden = root.dataset.canCollect !== '1'; button.disabled = !collectable; }
    };
    $('sicBulk')?.toggleAttribute('hidden', root.dataset.canIssue !== '1');
    const augmentRows = () => {
        const current = rows();
        root.querySelectorAll('#sicRows tr').forEach((tr, index) => {
            const row = current[index]; if (!row) return;
            const cell = tr.querySelector('td.sic-action');
            const statusCell = tr.querySelector('td[data-label="Card record"]');
            if (row.collected) {
                const badge = statusCell?.querySelector('.sic-badge');
                if (badge) { badge.classList.add('teal'); if (badge.textContent.trim() !== 'Collected') badge.textContent = 'Collected'; }
                if (statusCell && !statusCell.querySelector('[data-sic-collected-note]')) {
                    const note = document.createElement('small'); note.dataset.sicCollectedNote = '1';
                    note.textContent = row.collected_at ? 'Collected ' + row.collected_at : 'Collected'; statusCell.appendChild(note);
                }
            } else if (row.can_collect && root.dataset.canCollect === '1' && cell && !cell.querySelector('[data-sic-collect]')) {
                const button = document.createElement('button'); button.type = 'button'; button.className = 'sic-button';
                button.dataset.sicCollect = row.id; button.innerHTML = '<i class="fas fa-hand-holding-heart"></i> Mark collected'; cell.appendChild(button);
            }
        });
        root.querySelectorAll('[data-sic-select]').forEach(input => {
            const row = current.find(item => String(item.id) === String(input.dataset.sicSelect));
            input.disabled = !row || (!row.can_generate && !row.can_collect);
        });
        updateSelectionButtons();
    };
    const originalFetch = window.fetch;
    window.fetch = async (...args) => {
        const response = await originalFetch(...args);
        const requestUrl = String(args[0]?.url || args[0] || '');
        if (requestUrl.includes('/student-id-card/staff/data')) {
            response.clone().json().then(payload => { root._staffRows = payload.rows || []; root._staffSummary = payload.summary || {}; const readyTab = root.querySelector('[data-sic-tab="generated"] [data-sic-count]'); if (readyTab) readyTab.textContent = payload.summary?.ready_for_collection ?? payload.summary?.generated ?? 0; augmentRows(); }).catch(() => {});
        }
        return response;
    };
    const collect = async (id, button) => {
        const original = button.innerHTML; button.disabled = true; button.innerHTML = '<span class="sic-spinner small"></span> Saving…';
        try {
            const response = await originalFetch(root.dataset.collectUrl + '/' + encodeURIComponent(id), {method:'POST', credentials:'same-origin', headers:{Accept:'application/json', 'X-CSRF-TOKEN':csrf()}});
            const payload = await response.json(); if (!response.ok) throw Error(payload.message || 'The collection could not be recorded.');
            toast(payload.message || 'The card was marked as collected.');
            $('sicRefresh')?.click();
        } catch (error) { toast(error.message, true); button.disabled = false; button.innerHTML = original; }
    };
    const collectBulk = async () => {
        const ids = [...root.querySelectorAll('[data-sic-select]:checked')].map(input => Number(input.dataset.sicSelect)).filter(Boolean).filter(id => rows().find(row => Number(row.id) === id)?.can_collect);
        if (!ids.length) { toast('Select at least one generated card that is ready for collection.', true); return; }
        const button = $('sicBulkCollect'); if (!button) return; button.disabled = true; button.innerHTML = '<span class="sic-spinner small"></span> Saving…';
        try {
            const response = await originalFetch(root.dataset.collectBulkUrl, {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrf()}, body:JSON.stringify({items:ids})});
            const payload = await response.json(); if (!response.ok) throw Error(payload.message || 'The collection could not be recorded.');
            toast(payload.message || 'Selected cards were marked as collected.'); $('sicRefresh')?.click();
        } catch (error) { toast(error.message, true); }
        finally { button.innerHTML = '<i class="fas fa-hand-holding-heart"></i> Mark selected collected'; updateSelectionButtons(); }
    };
    root.addEventListener('click', event => {
        const collectButton = event.target.closest('[data-sic-collect]');
        if (collectButton) { event.preventDefault(); collect(collectButton.dataset.sicCollect, collectButton); return; }
        const viewButton = event.target.closest('[data-sic-view]');
        if (viewButton) {
            setTimeout(() => {
                const row = rows().find(item => String(item.id) === String(viewButton.dataset.sicView));
                const collectButton = $('sicCollect');
                if (!collectButton) return;
                collectButton.hidden = root.dataset.canCollect !== '1' || !row?.can_collect;
                collectButton.disabled = false;
            }, 60);
        }
        if (event.target.closest('[data-sic-tab="collected"]')) {
            setTimeout(() => { $('sicListTitle').textContent = 'Collected cards'; $('sicListDescription').textContent = 'Cards already handed to staff. Keep this list as your collection record.'; }, 60);
        }
    });
    root.addEventListener('change', event => { if (event.target.matches('[data-sic-select], #sicSelectAll')) updateSelectionButtons(); });
    $('sicBulkCollect')?.addEventListener('click', collectBulk);
    new MutationObserver(augmentRows).observe($('sicRows'), {childList:true, subtree:true});
    setTimeout(augmentRows, 400);
})();
