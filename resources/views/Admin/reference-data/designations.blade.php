<style>
    .designation-app{--da-ink:#16324a;--da-muted:#6e8297;--da-line:#e2eaf2;--da-blue:#0878b1;max-width:1450px;margin:0 auto;padding:12px 0 32px;color:var(--da-ink)}
    .da-hero{position:relative;overflow:hidden;display:flex;justify-content:space-between;align-items:center;gap:24px;padding:28px 32px;border-radius:20px;background:linear-gradient(115deg,#123b63,#087fab);color:#fff;box-shadow:0 16px 36px rgba(18,59,99,.18)}
    .da-hero:after{content:"";position:absolute;width:270px;height:270px;border:42px solid rgba(255,255,255,.07);border-radius:50%;right:-80px;top:-160px;pointer-events:none}
    .da-hero-copy,.da-hero-actions{position:relative;z-index:1}.da-eyebrow{font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#bfe5f4}.da-hero h1{font-size:clamp(1.5rem,2.6vw,2rem);font-weight:780;margin:7px 0;color:#fff}.da-hero p{margin:0;color:rgba(255,255,255,.82);max-width:650px}
    .da-hero-actions{display:flex;align-items:center;gap:10px;flex-shrink:0}.da-hero-actions .btn{border-radius:11px;padding:11px 15px;font-weight:700}.da-hero-actions .btn-primary{background:#fff;border-color:#fff;color:#124a70}.da-hero-actions .btn-outline-light{border-color:rgba(255,255,255,.65);color:#fff}
    .da-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:16px 0}.da-stat,.da-directory{background:#fff;border:1px solid var(--da-line);border-radius:16px;box-shadow:0 8px 24px rgba(32,65,94,.045)}.da-stat{padding:17px 20px;display:flex;align-items:center;gap:13px}.da-stat-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#eaf5fc;color:var(--da-blue);font-size:1rem;flex:0 0 42px}.da-stat small{display:block;font-weight:650;color:var(--da-muted)}.da-stat strong{display:block;font-size:1.45rem;line-height:1.2;margin-top:3px;color:var(--da-ink)}
    .da-directory{overflow:hidden}.da-directory-head{padding:19px 22px 16px;display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:1px solid var(--da-line)}.da-directory-head h2{font-size:1.08rem;font-weight:760;margin:0}.da-directory-head p{color:var(--da-muted);margin:5px 0 0;font-size:.9rem}.da-count-pill{white-space:nowrap;border-radius:999px;padding:6px 11px;background:#eef5fa;color:#526b82;font-size:.8rem;font-weight:750}
    .da-controls{display:grid;grid-template-columns:minmax(260px,1.2fr) minmax(155px,.55fr) minmax(175px,.65fr) auto;align-items:center;gap:11px;padding:14px 22px;background:#f8fbfd;border-bottom:1px solid var(--da-line)}.da-search{position:relative;display:block;width:100%;min-width:0;max-width:none}.da-search i{position:absolute;left:14px;top:14px;color:#8196a8;pointer-events:none;z-index:1}.da-search input{display:block;width:100%;min-width:0;height:44px;border-radius:11px;padding:0 12px 0 40px;border-color:#d8e3ed;box-sizing:border-box}.da-controls select{width:100%;min-width:0;height:44px;border-radius:11px;border-color:#d8e3ed;color:var(--da-ink)}.da-results-meta{justify-self:end;font-size:.84rem;color:var(--da-muted);white-space:nowrap}
    .da-list{padding:8px 16px}.da-record{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:18px;padding:15px 8px;border-bottom:1px solid #edf2f6}.da-record:last-child{border-bottom:0}.da-record-main{display:flex;align-items:center;gap:14px;min-width:0}.da-rank-icon{width:43px;height:43px;display:grid;place-items:center;border-radius:13px;background:#eef6fc;color:#1679ad;flex:0 0 43px}.da-rank-copy{min-width:0}.da-rank-name{font-weight:760;font-size:.98rem;color:var(--da-ink);overflow-wrap:anywhere}.da-rank-sub{font-size:.83rem;color:var(--da-muted);margin-top:3px}.da-record-meta{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-top:8px}.da-title-label{font-size:.72rem;color:#7b8fa2;text-transform:uppercase;letter-spacing:.055em;font-weight:750}.da-title-value{display:inline-flex;align-items:center;min-height:27px;padding:3px 9px;border-radius:999px;background:#e9f5fb;color:#0876a7;font-size:.8rem;font-weight:750}.da-title-fallback{background:#f1f4f7;color:#596f83}.da-status{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:5px 9px;font-size:.74rem;font-weight:750}.da-status.is-active{background:#e7f7ef;color:#13804b}.da-status.is-inactive{background:#f0f2f5;color:#64748b}.da-order{font-size:.76rem;color:#71859a}.da-record-actions{display:flex;align-items:center;gap:8px}.da-record-actions .btn{border-radius:9px;font-weight:700;min-height:37px}.da-record-actions .btn-danger{padding-left:11px;padding-right:11px}.da-empty{display:none;padding:52px 18px;text-align:center;color:var(--da-muted)}.da-empty i{color:#91a6b7}
    .da-modal-backdrop{position:fixed;inset:0;z-index:3000;background:rgba(10,28,45,.58);display:none;align-items:center;justify-content:center;padding:18px;backdrop-filter:blur(3px)}.da-modal-backdrop.is-open{display:flex}.da-modal{background:#fff;width:min(100%,590px);max-height:min(92vh,760px);overflow:auto;border-radius:18px;box-shadow:0 28px 80px rgba(5,23,40,.3);animation:da-enter .16s ease-out}.da-modal-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:22px 24px 17px;border-bottom:1px solid var(--da-line)}.da-modal-kicker{font-size:.69rem;letter-spacing:.12em;text-transform:uppercase;color:#1682b8;font-weight:800}.da-modal-head h2{font-size:1.23rem;margin:4px 0 0;font-weight:760}.da-close{border:1px solid #dce6ef;background:#f7fafc;color:#456077;border-radius:10px;width:38px;height:38px;font-size:1.2rem}.da-form{padding:21px 24px 24px}.da-field{margin-bottom:17px}.da-field label{font-size:.84rem;font-weight:750;color:#3b556e;margin-bottom:7px}.da-field .form-control{height:45px;border:1px solid #d8e3ed;border-radius:10px;color:#17364e}.da-field .form-control:focus{border-color:#53a6ce;box-shadow:0 0 0 3px rgba(8,120,177,.12)}.da-field small{display:block;color:#70869a;margin-top:6px;line-height:1.45}.da-form-grid{display:grid;grid-template-columns:1fr 160px;gap:14px}.da-modal-error{display:none;margin:0 0 16px;padding:11px 13px;border-radius:10px;background:#fff1f1;border:1px solid #f1caca;color:#a32727;font-size:.88rem}.da-modal-foot{display:flex;justify-content:flex-end;gap:9px;margin-top:22px}.da-modal-foot .btn{min-height:42px;border-radius:10px;font-weight:750;padding:9px 16px}.da-button-spinner{display:none}.is-saving .da-button-spinner{display:inline-block}.is-saving .da-button-icon{display:none}.da-toast{position:fixed;z-index:3200;right:22px;bottom:22px;max-width:min(440px,calc(100vw - 32px));padding:13px 17px;border-radius:12px;background:#153d5d;color:#fff;box-shadow:0 12px 30px rgba(12,37,58,.25);opacity:0;transform:translateY(10px);pointer-events:none;transition:.18s ease}.da-toast.show{opacity:1;transform:translateY(0)}.da-toast.error{background:#9c2c35}
    @keyframes da-enter{from{opacity:.5;transform:translateY(8px) scale(.99)}to{opacity:1;transform:none}}
    @media(max-width:767px){.designation-app{padding-top:0}.da-hero{align-items:flex-start;flex-direction:column;padding:22px 20px;border-radius:15px}.da-hero-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}.da-summary{grid-template-columns:1fr;gap:9px;margin:12px 0}.da-stat{padding:13px 15px}.da-directory-head{padding:16px;align-items:flex-start}.da-controls{padding:13px 16px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.da-search{grid-column:1/-1;max-width:none;width:100%}.da-controls select{min-width:0;width:100%}.da-results-meta{grid-column:1/-1;justify-self:start;margin:0}.da-list{padding:3px 13px}.da-record{grid-template-columns:1fr;gap:12px;padding:14px 3px}.da-record-main{align-items:flex-start}.da-record-actions{padding-left:57px}.da-record-actions .btn{flex:1}.da-modal-backdrop{align-items:flex-end;padding:0}.da-modal{border-radius:18px 18px 0 0;max-height:94dvh;width:100%;padding-bottom:env(safe-area-inset-bottom)}.da-modal-head,.da-form{padding-left:19px;padding-right:19px}.da-form-grid{grid-template-columns:1fr 120px}.da-toast{right:12px;bottom:12px}}
</style>

@if($type === 'designation')
<div class="container-fluid designation-app" id="designationApp"
     data-store-url="{{ url('/reference-data/designation/store') }}"
     data-update-base="{{ url('/reference-data/designation') }}"
     data-delete-base="{{ url('/reference-data/designation') }}"
     data-bulk-url="{{ url('/reference-data/designation/bulk-upload') }}"
     data-csrf="{{ csrf_token() }}">
    <section class="da-hero">
        <div class="da-hero-copy"><div class="da-eyebrow">Staff reference data</div><h1>Designations &amp; titles</h1><p>Manage staff ranks and the title that appears in the staff export. Updates are saved directly here.</p></div>
        <div class="da-hero-actions"><a class="btn btn-outline-light" href="{{ url('/reference-data/designation/bulk-upload') }}"><i class="fas fa-file-upload mr-1"></i> Bulk upload</a><button type="button" class="btn btn-primary" id="daAdd"><i class="fas fa-plus mr-1"></i> Add designation</button></div>
    </section>
    <section class="da-summary" aria-label="Designation summary">
        <div class="da-stat"><span class="da-stat-icon"><i class="fas fa-layer-group"></i></span><div><small>Total designations</small><strong id="daTotal">0</strong></div></div>
        <div class="da-stat"><span class="da-stat-icon" style="background:#e8f7ef;color:#13804b"><i class="fas fa-check-circle"></i></span><div><small>Active</small><strong id="daActive">0</strong></div></div>
        <div class="da-stat"><span class="da-stat-icon" style="background:#fff5df;color:#aa6c00"><i class="fas fa-id-badge"></i></span><div><small>Custom titles set</small><strong id="daTitles">0</strong></div></div>
    </section>
    <section class="da-directory">
        <header class="da-directory-head"><div><h2><i class="fas fa-address-book mr-2 text-primary"></i>Designation directory</h2><p>Title is used when set; otherwise the designation name appears in the staff export.</p></div><span class="da-count-pill" id="daCount">0 records</span></header>
        <div class="da-controls">
            <label class="da-search mb-0"><i class="fas fa-search"></i><input class="form-control" id="daSearch" type="search" placeholder="Search designation or title" autocomplete="off" aria-label="Search designations"></label>
            <select class="form-control" id="daStatus" aria-label="Filter by status"><option value="all">All statuses</option><option value="1">Active</option><option value="0">Inactive</option></select>
            <select class="form-control" id="daSort" aria-label="Sort designations"><option value="order">Default order</option><option value="name">Name A–Z</option><option value="title">Title A–Z</option></select>
            <span class="da-results-meta" id="daResultsMeta"></span>
        </div>
        <div class="da-list" id="daList" aria-live="polite"></div>
        <div class="da-empty" id="daEmpty"><i class="fas fa-search fa-2x mb-3"></i><h3 class="h5 font-weight-bold">No matching designations</h3><p class="mb-0">Try a different search or status filter.</p></div>
    </section>
</div>

<div class="da-modal-backdrop" id="daModalBackdrop" aria-hidden="true">
    <section class="da-modal" role="dialog" aria-modal="true" aria-labelledby="daModalTitle">
        <header class="da-modal-head"><div><div class="da-modal-kicker">Staff reference data</div><h2 id="daModalTitle">Add designation</h2></div><button type="button" class="da-close" id="daClose" aria-label="Close">&times;</button></header>
        <form class="da-form" id="daForm" novalidate>
            <div class="da-modal-error" id="daFormError" role="alert"></div>
            <div class="da-field"><label for="daName">Designation / rank <span class="text-danger">*</span></label><input class="form-control" id="daName" name="name" maxlength="255" required placeholder="e.g. READER"><small>The designation name is stored in uppercase to match existing staff records.</small></div>
            <div class="da-field"><label for="daTitle">Title <span class="text-muted font-weight-normal">(optional)</span></label><input class="form-control" id="daTitle" name="title" maxlength="100" placeholder="e.g. Dr., Prof., Reader"><small>Enter the exact display text. Letter case and punctuation are preserved. If blank, the designation name is used.</small></div>
            <div class="da-form-grid"><div class="da-field"><label for="daOrder">Display order</label><input class="form-control" id="daOrder" name="order" type="number" min="0" value="0"></div><div class="da-field"><label for="daActive">Status</label><select class="form-control" id="daActive" name="status"><option value="1">Active</option><option value="0">Inactive</option></select></div></div>
            <div class="da-modal-foot"><button type="button" class="btn btn-light" id="daCancel">Cancel</button><button type="submit" class="btn btn-primary" id="daSave"><span class="da-button-icon"><i class="fas fa-check mr-1"></i></span><span class="da-button-spinner"><i class="fas fa-circle-notch fa-spin mr-1"></i></span><span id="daSaveText">Save designation</span></button></div>
        </form>
    </section>
</div>
<div class="da-toast" id="daToast" role="status" aria-live="polite"></div>
<script type="application/json" id="daInitialData">{!! json_encode($data->map(function ($item) { return ['id' => $item->id, 'name' => $item->name, 'title' => $item->title ?? '', 'order' => (int) $item->order, 'status' => (string) $item->status]; })->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<script>
(function () {
    const app = document.getElementById('designationApp');
    if (!app || app.dataset.ready === '1') return;
    app.dataset.ready = '1';
    const list = document.getElementById('daList');
    const empty = document.getElementById('daEmpty');
    const search = document.getElementById('daSearch');
    const statusFilter = document.getElementById('daStatus');
    const sortFilter = document.getElementById('daSort');
    const backdrop = document.getElementById('daModalBackdrop');
    const form = document.getElementById('daForm');
    const formError = document.getElementById('daFormError');
    const saveButton = document.getElementById('daSave');
    const saveText = document.getElementById('daSaveText');
    const toast = document.getElementById('daToast');
    let rows = JSON.parse(document.getElementById('daInitialData')?.textContent || '[]');
    let editingId = null;
    let toastTimer = null;

    function notify(message, isError) {
        toast.textContent = message;
        toast.classList.toggle('error', !!isError);
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
    }
    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[character]));
    }
    function updateSummary() {
        document.getElementById('daTotal').textContent = rows.length;
        document.getElementById('daActive').textContent = rows.filter(row => String(row.status) === '1').length;
        document.getElementById('daTitles').textContent = rows.filter(row => String(row.title || '').trim() !== '').length;
        document.getElementById('daCount').textContent = rows.length + (rows.length === 1 ? ' record' : ' records');
    }
    function visibleRows() {
        const term = search.value.trim().toLocaleLowerCase();
        const status = statusFilter.value;
        const results = rows.filter(row => {
            const matchesText = (String(row.name || '') + ' ' + String(row.title || '')).toLocaleLowerCase().includes(term);
            return matchesText && (status === 'all' || String(row.status) === status);
        });
        if (sortFilter.value === 'name') results.sort((a,b) => String(a.name).localeCompare(String(b.name)));
        else if (sortFilter.value === 'title') results.sort((a,b) => String(a.title || a.name).localeCompare(String(b.title || b.name)));
        else results.sort((a,b) => Number(a.order || 0) - Number(b.order || 0) || Number(b.id) - Number(a.id));
        return results;
    }
    function render() {
        const visible = visibleRows();
        list.innerHTML = '';
        document.getElementById('daResultsMeta').textContent = visible.length + ' shown';
        empty.style.display = visible.length ? 'none' : 'block';
        visible.forEach(row => {
            const title = String(row.title || '').trim();
            const card = document.createElement('article');
            card.className = 'da-record';
            card.innerHTML = '<div class="da-record-main"><span class="da-rank-icon"><i class="fas fa-user-tie"></i></span><div class="da-rank-copy"><div class="da-rank-name">' + esc(row.name) + '</div><div class="da-record-meta"><span class="da-title-label">Title</span><span class="da-title-value ' + (title ? '' : 'da-title-fallback') + '">' + esc(title || row.name || '—') + '</span><span class="da-status ' + (String(row.status) === '1' ? 'is-active' : 'is-inactive') + '"><i class="fas ' + (String(row.status) === '1' ? 'fa-check-circle' : 'fa-pause-circle') + '"></i>' + (String(row.status) === '1' ? 'Active' : 'Inactive') + '</span><span class="da-order">Order ' + esc(row.order ?? 0) + '</span></div></div></div><div class="da-record-actions"><button type="button" class="btn btn-outline-primary btn-sm" data-edit="' + esc(row.id) + '"><i class="fas fa-pen mr-1"></i>Edit</button><button type="button" class="btn btn-outline-danger btn-sm" data-delete="' + esc(row.id) + '" aria-label="Delete ' + esc(row.name) + '" title="Delete"><i class="fas fa-trash"></i></button></div>';
            list.appendChild(card);
        });
        updateSummary();
    }
    function openModal(row) {
        editingId = row ? Number(row.id) : null;
        document.getElementById('daModalTitle').textContent = row ? 'Edit designation' : 'Add designation';
        document.getElementById('daSaveText').textContent = row ? 'Save changes' : 'Save designation';
        document.getElementById('daName').value = row?.name || '';
        document.getElementById('daTitle').value = row?.title || '';
        document.getElementById('daOrder').value = row?.order ?? 0;
        document.getElementById('daActive').value = String(row?.status ?? '1');
        formError.style.display = 'none';
        formError.textContent = '';
        backdrop.classList.add('is-open');
        backdrop.setAttribute('aria-hidden','false');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('daName').focus(), 30);
    }
    function closeModal() {
        if (saveButton.classList.contains('is-saving')) return;
        backdrop.classList.remove('is-open');
        backdrop.setAttribute('aria-hidden','true');
        document.body.style.overflow = '';
        editingId = null;
    }
    function setSaving(saving) {
        saveButton.disabled = saving;
        saveButton.classList.toggle('is-saving', saving);
        document.getElementById('daCancel').disabled = saving;
        document.getElementById('daClose').disabled = saving;
    }
    function responseMessage(data, fallback) {
        if (data?.message) return data.message;
        if (data?.errors) return Object.values(data.errors).flat()[0] || fallback;
        return fallback;
    }

    document.getElementById('daAdd').addEventListener('click', () => openModal(null));
    document.getElementById('daClose').addEventListener('click', closeModal);
    document.getElementById('daCancel').addEventListener('click', closeModal);
    backdrop.addEventListener('click', event => { if (event.target === backdrop) closeModal(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && backdrop.classList.contains('is-open')) closeModal(); });
    search.addEventListener('input', render);
    statusFilter.addEventListener('change', render);
    sortFilter.addEventListener('change', render);

    list.addEventListener('click', async event => {
        const editButton = event.target.closest('[data-edit]');
        if (editButton) {
            const row = rows.find(item => Number(item.id) === Number(editButton.dataset.edit));
            if (row) openModal(row);
            return;
        }
        const deleteButton = event.target.closest('[data-delete]');
        if (!deleteButton) return;
        const row = rows.find(item => Number(item.id) === Number(deleteButton.dataset.delete));
        if (!row) return;
        let confirmed = false;
        if (window.Swal?.fire) {
            const result = await window.Swal.fire({title:'Delete designation?',text:'“' + row.name + '” will be removed from the designation list.',icon:'warning',showCancelButton:true,reverseButtons:true,confirmButtonText:'Delete designation',cancelButtonText:'Keep it',confirmButtonColor:'#b42332'});
            confirmed = result.isConfirmed;
        } else if (window.swal) {
            confirmed = await window.swal({title:'Delete designation?',text:'“' + row.name + '” will be removed from the designation list.',icon:'warning',buttons:['Keep it','Delete designation'],dangerMode:true});
        } else confirmed = window.confirm('Delete ' + row.name + '?');
        if (!confirmed) return;
        deleteButton.disabled = true;
        try {
            const response = await fetch(app.dataset.deleteBase + '/' + row.id + '/delete', {method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':app.dataset.csrf}});
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(responseMessage(data,'This designation could not be deleted.'));
            rows = rows.filter(item => Number(item.id) !== Number(row.id));
            render();
            notify(data.message || 'Designation deleted.', false);
        } catch (error) {
            deleteButton.disabled = false;
            notify(error.message || 'Could not delete this designation. Try again.', true);
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        formError.style.display = 'none';
        const name = document.getElementById('daName').value.trim();
        if (!name) {
            formError.textContent = 'Enter a designation name to continue.';
            formError.style.display = 'block';
            document.getElementById('daName').focus();
            return;
        }
        const formData = new FormData(form);
        const url = editingId ? app.dataset.updateBase + '/' + editingId + '/update' : app.dataset.storeUrl;
        setSaving(true);
        try {
            const response = await fetch(url, {method:'POST',body:formData,headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':app.dataset.csrf}});
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(responseMessage(data,'The designation could not be saved. Please try again.'));
            const item = data.item;
            if (editingId) rows = rows.map(row => Number(row.id) === Number(item.id) ? item : row);
            else rows.push(item);
            render();
            setSaving(false);
            closeModal();
            notify(data.message || (editingId ? 'Designation updated.' : 'Designation added.'), false);
        } catch (error) {
            formError.textContent = error.message || 'The designation could not be saved. Please try again.';
            formError.style.display = 'block';
            formError.scrollIntoView({behavior:'smooth',block:'nearest'});
        } finally {
            setSaving(false);
        }
    });

    render();
})();
</script>
@else
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Manage {{ ucfirst($type) }}s</h5><div><a href="/reference-data/{{ $type }}/bulk-upload" class="btn btn-info btn-sm"><i class="fas fa-upload"></i> Bulk Upload</a> <a href="/reference-data/{{ $type }}/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add New</a></div></div>
        <div class="card-body"><div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th width="50">#</th><th>Name</th><th width="80">Order</th><th width="80">Status</th><th width="150">Actions</th></tr></thead><tbody>
            @foreach($data as $item)<tr><td>{{ $loop->iteration }}</td><td>{{ $item->name }}</td><td>{{ $item->order }}</td><td>@if($item->status == '1')<span class="badge badge-success">Active</span>@else<span class="badge badge-danger">Inactive</span>@endif</td><td><a href="/reference-data/{{ $type }}/{{ $item->id }}/edit" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a> <form action="/reference-data/{{ $type }}/{{ $item->id }}/delete" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?')">@csrf<button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button></form></td></tr>@endforeach
            @if($data->count() == 0)<tr><td colspan="5" class="text-center">No records found</td></tr>@endif
        </tbody></table></div></div>
    </div>
</div>
@endif
