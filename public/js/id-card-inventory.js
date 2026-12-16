/* Inventory tab for the ID-card centre. All actions stay on the page. */
(() => {
    'use strict';
    const root = document.getElementById('idCardInventory');
    if (!root || root.dataset.initialized) return;
    root.dataset.initialized = '1';
    const $ = id => document.getElementById(id);
    const esc = value => String(value == null ? '' : value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const num = value => Number(value || 0).toLocaleString();
    const state = {itemPage:1, damagePage:1, perPage:25, view:'overview', controller:null};
    const formatDate = value => value ? new Date(String(value).replace(' ', 'T')).toLocaleDateString(undefined, {day:'2-digit', month:'short', year:'numeric'}) : '—';
    const category = value => ({student:'Student', staff:'Staff', both:'Student and staff'}[value] || value || '—');
    const csrf = () => root.dataset.csrf || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    function showToast(message, error) {
        let toast = document.getElementById('idcToast');
        if (!toast) { toast = document.createElement('div'); toast.id = 'idcToast'; toast.className = 'idc-toast'; document.body.appendChild(toast); }
        toast.textContent = message; toast.classList.toggle('error', !!error); toast.classList.add('show');
        clearTimeout(showToast.timer); showToast.timer = setTimeout(() => toast.classList.remove('show'), 4200);
    }
    async function jsonResponse(response) {
        const type = response.headers.get('Content-Type') || '';
        const data = type.includes('application/json') ? await response.json() : {};
        if (!response.ok) {
            if (response.status === 419) throw new Error('This page has expired. Refresh the page and try again.');
            if (response.status === 403) throw new Error(data.message || 'You do not have permission to use this inventory action.');
            throw new Error(data.message || 'The inventory request could not be completed.');
        }
        return data;
    }
    function filters() {
        return {search:$('idcInvSearch').value.trim(),category:$('idcInvCategory').value,date_from:$('idcInvFrom').value,date_to:$('idcInvTo').value,include_cancelled:$('idcInvIncludeCancelled').checked ? '1' : '0',per_page:state.perPage,item_page:state.itemPage,damage_page:state.damagePage};
    }
    function setSummary(summary) {
        summary = summary || {};
        $('idcInvReceived').textContent = num(summary.received_units); $('idcInvExpected').textContent = num(summary.expected_production);
        $('idcInvGenerated').textContent = num(summary.generated_cards); $('idcInvDamaged').textContent = num(summary.damaged_cards); $('idcInvAvailable').textContent = num(summary.available_capacity);
    }
    function pageButtons(target, pagination) {
        const page = Number(pagination.page || 1), last = Math.max(1, Number(pagination.last_page || 1)), buttons = [{label:'Previous',page:page - 1,disabled:page <= 1}];
        const start = Math.max(1, Math.min(page - 2, last - 4));
        for (let n = start; n <= Math.min(last, start + 4); n++) buttons.push({label:String(n),page:n,active:n === page});
        buttons.push({label:'Next',page:page + 1,disabled:page >= last});
        target.innerHTML = buttons.map(button => '<button type=\"button\" ' + (button.disabled ? 'disabled' : '') + ' class=\"' + (button.active ? 'active' : '') + '\" data-inv-page=\"' + button.page + '\">' + esc(button.label) + '</button>').join('');
    }
    function rangeText(pagination, noun) {
        const total = Number((pagination || {}).total || 0), page = Number((pagination || {}).page || 1), per = Number((pagination || {}).per_page || state.perPage);
        return 'Showing ' + num(total ? ((page - 1) * per) + 1 : 0) + '–' + num(Math.min(total, page * per)) + ' of ' + num(total) + ' ' + noun;
    }
    function renderItems(rows, pagination) {
        const body = $('idcInvItemsRows');
        body.innerHTML = rows && rows.length ? rows.map(row => '<tr><td><strong>' + esc(row.item_name) + '</strong>' + (row.reference ? '<div class=\"idc-sub\">' + esc(row.reference) + '</div>' : '') + (row.description ? '<div class=\"idc-sub\">' + esc(row.description) + '</div>' : '') + '</td><td>' + esc(category(row.category)) + '</td><td>' + num(row.quantity) + '</td><td>' + num(row.expected_production) + '</td><td>' + esc(formatDate(row.received_on)) + '</td><td><span class=\"inv-status ' + (row.status === 'active' ? 'active' : 'cancelled') + '\">' + (row.status === 'active' ? 'Active' : 'Cancelled') + '</span></td><td>' + (root.dataset.canCancel === '1' && row.status === 'active' ? '<button class=\"inv-btn danger\" type=\"button\" data-inv-cancel=\"item\" data-id=\"' + row.id + '\"><i class=\"fas fa-ban\"></i> Cancel</button>' : '—') + '</td></tr>').join('') : '<tr><td colspan=\"7\"><div class=\"inv-empty\"><i class=\"fas fa-box-open\"></i><strong>No inventory items found</strong><span>Use “Add item” to record the cards received.</span></div></td></tr>';
        $('idcInvItemsRange').textContent = rangeText(pagination, 'items'); pageButtons($('idcInvItemsPages'), pagination || {});
    }
    function renderDamage(rows, pagination) {
        const body = $('idcInvDamageRows');
        body.innerHTML = rows && rows.length ? rows.map(row => '<tr><td>' + esc(category(row.category)) + '</td><td>' + num(row.quantity) + '</td><td>' + esc(formatDate(row.date_from)) + ' – ' + esc(formatDate(row.date_to)) + '</td><td>' + esc(row.description) + '</td><td><span class=\"inv-status ' + (row.status === 'active' ? 'active' : 'cancelled') + '\">' + (row.status === 'active' ? 'Active' : 'Cancelled') + '</span></td><td>' + (root.dataset.canCancel === '1' && row.status === 'active' ? '<button class=\"inv-btn danger\" type=\"button\" data-inv-cancel=\"damage\" data-id=\"' + row.id + '\"><i class=\"fas fa-ban\"></i> Cancel</button>' : '—') + '</td></tr>').join('') : '<tr><td colspan=\"6\"><div class=\"inv-empty\"><i class=\"fas fa-shield-heart\"></i><strong>No damage records found</strong><span>Only cards that can no longer be issued should be recorded here.</span></div></td></tr>';
        $('idcInvDamageRange').textContent = rangeText(pagination, 'damage records'); pageButtons($('idcInvDamagePages'), pagination || {});
    }
    async function load() {
        if (state.controller) state.controller.abort();
        const controller = new AbortController(); state.controller = controller;
        const query = new URLSearchParams(filters());
        try {
            const response = await fetch(root.dataset.url + '?' + query.toString(), {signal:controller.signal,credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            const data = await jsonResponse(response); setSummary(data.summary); renderItems(data.items || [], (data.pagination || {}).items || {}); renderDamage(data.damage || [], (data.pagination || {}).damage || {});
        } catch (error) {
            if (error.name !== 'AbortError') {
                showToast(error.message || 'The inventory could not be loaded.', true);
                $('idcInvItemsRows').innerHTML = '<tr><td colspan=\"7\"><div class=\"inv-empty\"><i class=\"fas fa-triangle-exclamation\"></i><strong>Inventory could not be loaded</strong><span>Check your connection and try again.</span></div></td></tr>';
                $('idcInvDamageRows').innerHTML = '<tr><td colspan=\"6\"><div class=\"inv-empty\"><i class=\"fas fa-triangle-exclamation\"></i><strong>Damage records could not be loaded</strong><span>Check your connection and try again.</span></div></td></tr>';
            }
        } finally { if (state.controller === controller) state.controller = null; }
    }
    function openModal(id) { $(id)?.classList.add('open'); $(id)?.querySelector('input,select,textarea')?.focus(); }
    function closeModal(id) { $(id)?.classList.remove('open'); }
    function formError(id, message) { const el = $(id); el.textContent = message || ''; el.hidden = !message; }
    function saveState(button, busy, text) { if (busy) {button.disabled = true; button.dataset.original = button.innerHTML; button.innerHTML = '<span class=\"inv-loading\">' + esc(text) + '</span>';} else {button.disabled = false; button.innerHTML = button.dataset.original || button.innerHTML;} }
    async function saveForm(form, url, button, errorId, modalId, success) {
        formError(errorId); saveState(button, true, 'Saving…');
        try {
            const response = await fetch(url, {method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf()},body:new FormData(form)});
            const data = await jsonResponse(response); showToast(data.message || success); closeModal(modalId); form.reset(); state.itemPage = 1; state.damagePage = 1; await load();
        } catch (error) { formError(errorId, error.message || 'Please check the form and try again.'); } finally { saveState(button, false); }
    }
    async function cancelRecord(type, id, button) {
        let ok;
        if (button?.dataset.idcConfirmBypass === '1') { ok = true; delete button.dataset.idcConfirmBypass; }
        else if (window.Swal?.fire) ok = (await Swal.fire({title:'Cancel this record?',text:'It will no longer count in active inventory totals.',icon:'warning',showCancelButton:true,reverseButtons:true,focusCancel:true,confirmButtonText:'Cancel record',cancelButtonText:'Keep record',confirmButtonColor:'#b43c48',cancelButtonColor:'#64748b',customClass:{popup:'idc-swal-popup'}})).isConfirmed;
        else if (window.swal) ok = Boolean(await window.swal({title:'Cancel this record?',text:'It will no longer count in active inventory totals.',icon:'warning',buttons:{cancel:'Keep record',confirm:{text:'Cancel record',value:true}},dangerMode:true}));
        else ok = window.confirm('Cancel this record? It will no longer count in active inventory totals.');
        if (!ok) return;
        try {
            const response = await fetch(root.dataset.cancelUrl + '/' + type + '/' + id + '/cancel', {method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf()}});
            const data = await jsonResponse(response); showToast(data.message || 'The inventory record was cancelled.'); await load();
        } catch (error) { showToast(error.message || 'The record could not be cancelled.', true); }
    }
    function switchView(view) {
        state.view = view;
        document.querySelectorAll('#idCardInventory [data-inv-view]').forEach(button => button.classList.toggle('active', button.dataset.invView === view));
        $('idcInvItemsPanel').hidden = view === 'damage'; $('idcInvDamagePanel').hidden = view === 'items';
    }
    $('idcInvApply').addEventListener('click', () => {state.itemPage = 1; state.damagePage = 1; load();});
    $('idcInvReset').addEventListener('click', () => {$('idcInvSearch').value='';$('idcInvCategory').value='all';$('idcInvFrom').value='';$('idcInvTo').value='';$('idcInvIncludeCancelled').checked=false;state.itemPage=1;state.damagePage=1;load();});
    $('idcInvAddItem')?.addEventListener('click', () => openModal('idcInvItemModal'));
    $('idcInvAddDamage')?.addEventListener('click', () => openModal('idcInvDamageModal'));
    $('idcInvItemForm')?.addEventListener('submit', event => {event.preventDefault();saveForm(event.currentTarget,root.dataset.itemUrl,$('idcInvItemSave'),'idcInvItemError','idcInvItemModal','Inventory item saved.');});
    $('idcInvDamageForm')?.addEventListener('submit', event => {event.preventDefault();saveForm(event.currentTarget,root.dataset.damageUrl,$('idcInvDamageSave'),'idcInvDamageError','idcInvDamageModal','Damage record saved.');});
    root.addEventListener('click', event => {
        const close = event.target.closest('[data-inv-close]'); if (close) closeModal(close.dataset.invClose);
        const view = event.target.closest('[data-inv-view]'); if (view) switchView(view.dataset.invView);
        const cancel = event.target.closest('[data-inv-cancel]'); if (cancel) cancelRecord(cancel.dataset.invCancel, cancel.dataset.id, cancel);
        const page = event.target.closest('[data-inv-page]'); if (page && !page.disabled) {const value = Number(page.dataset.invPage); if (page.closest('#idcInvItemsPages')) state.itemPage = value; else state.damagePage = value; load();}
    });
    document.addEventListener('click', event => {
        const close = event.target.closest('[data-inv-close]');
        if (!close) return;
        event.preventDefault();
        closeModal(close.dataset.invClose);
    });
    document.querySelectorAll('.inv-modal-backdrop').forEach(backdrop => backdrop.addEventListener('click', event => {if (event.target === backdrop) closeModal(backdrop.id);}));
    document.addEventListener('id-card-type-changed', event => {if (event.detail === 'inventory') {switchView('overview'); load();}});
    switchView('overview');
    if (new URL(location.href).searchParams.get('card_type') === 'inventory') load();
})();
