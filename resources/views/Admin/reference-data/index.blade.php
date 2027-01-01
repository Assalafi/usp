<style>
    .reference-shell{max-width:1440px;margin:0 auto;padding:12px 0 28px;color:#18324b}
    .reference-hero{display:flex;justify-content:space-between;align-items:center;gap:20px;padding:26px 30px;border-radius:18px;background:linear-gradient(120deg,#123e68,#087cad);color:#fff;box-shadow:0 12px 30px rgba(18,62,104,.14)}
    .reference-hero h2{margin:4px 0 6px;font-size:1.65rem;font-weight:750;color:#fff}.reference-hero p{margin:0;color:rgba(255,255,255,.84)}
    .reference-eyebrow{text-transform:uppercase;letter-spacing:.12em;font-size:.72rem;font-weight:750;color:rgba(255,255,255,.72)}
    .reference-hero .btn{border-radius:10px;font-weight:650;padding:10px 14px}
    .reference-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:16px 0}
    .reference-stat,.reference-panel{background:#fff;border:1px solid #dce7f1;border-radius:15px;box-shadow:0 7px 22px rgba(27,57,85,.05)}
    .reference-stat{padding:16px 19px}.reference-stat small{display:block;color:#667f97;font-weight:650}.reference-stat strong{display:block;margin-top:5px;font-size:1.5rem;color:#163c5d}
    .reference-panel{overflow:hidden}.reference-panel-head{padding:18px 20px;border-bottom:1px solid #e5edf4;display:flex;justify-content:space-between;align-items:center;gap:16px}
    .reference-panel-head h3{font-size:1.05rem;font-weight:750;margin:0;color:#173b5b}.reference-panel-head p{margin:4px 0 0;color:#71869a;font-size:.9rem}
    .reference-tools{padding:14px 20px;background:#f8fbfe;border-bottom:1px solid #e5edf4;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap}
    .reference-search{max-width:420px;min-width:min(100%,260px);position:relative;flex:1}.reference-search input{padding-left:38px;border-radius:10px;min-height:42px}.reference-search i{position:absolute;left:13px;top:14px;color:#8094a8}
    .reference-table{margin:0}.reference-table th{background:#f4f8fc;color:#5c748c;text-transform:uppercase;letter-spacing:.04em;font-size:.72rem;border-top:0;padding:13px 16px;white-space:nowrap}
    .reference-table td{padding:13px 16px;vertical-align:middle;border-color:#edf2f7}.reference-title-chip{display:inline-flex;align-items:center;padding:5px 9px;border-radius:999px;background:#e9f5fb;color:#0876a7;font-weight:700;font-size:.82rem;min-height:28px}
    .reference-empty{padding:40px 16px;text-align:center;color:#74899c}.reference-action{display:inline-flex;align-items:center;gap:7px;border-radius:9px;font-weight:650}
    @media(max-width:767.98px){.reference-shell{padding-top:0}.reference-hero{padding:20px;border-radius:14px;align-items:flex-start;flex-direction:column}.reference-hero-actions{display:flex;width:100%;gap:8px}.reference-hero-actions .btn{flex:1}.reference-stats{grid-template-columns:1fr}.reference-panel-head{align-items:flex-start;flex-direction:column}.reference-tools{align-items:stretch}.reference-search{max-width:none}.reference-table td,.reference-table th{padding:11px 12px}}
</style>
<div class="container-fluid reference-shell">
    <section class="reference-hero">
        <div><div class="reference-eyebrow">Staff reference data</div><h2>{{ $type === 'designation' ? 'Designations & titles' : 'Manage ' . ucfirst($type) . 's' }}</h2><p>{{ $type === 'designation' ? 'Maintain each staff rank and the title used in staff exports.' : 'Manage the reference values used across staff records.' }}</p></div>
        <div class="reference-hero-actions">
            <a href="/reference-data/{{ $type }}/bulk-upload" class="btn btn-light"><i class="fas fa-upload mr-1"></i> Bulk upload</a>
            <a href="/reference-data/{{ $type }}/create" class="btn btn-warning"><i class="fas fa-plus mr-1"></i> Add {{ $type === 'designation' ? 'designation' : ucfirst($type) }}</a>
        </div>
    </section>
    <div class="reference-stats">
        <div class="reference-stat"><small>Total {{ $type }} records</small><strong>{{ $data->count() }}</strong></div>
        <div class="reference-stat"><small>Active</small><strong>{{ $data->where('status', '1')->count() }}</strong></div>
        <div class="reference-stat"><small>{{ $type === 'designation' ? 'With title configured' : 'Inactive' }}</small><strong>{{ $type === 'designation' ? $data->filter(function($item){ return trim((string)($item->title ?? '')) !== ''; })->count() : $data->where('status', '!=', '1')->count() }}</strong></div>
    </div>
    <section class="reference-panel">
        <div class="reference-panel-head"><div><h3><i class="fas fa-list-ul mr-2 text-primary"></i>{{ $type === 'designation' ? 'Designation directory' : ucfirst($type) . ' directory' }}</h3><p>{{ $type === 'designation' ? 'The title saved here is used by the staff export through the assigned designation.' : 'Search, review, and update the available reference records.' }}</p></div><span class="badge badge-light px-3 py-2">{{ $data->count() }} records</span></div>
        <div class="reference-tools"><label class="reference-search mb-0"><i class="fas fa-search"></i><input id="referenceSearch" type="search" class="form-control" placeholder="Search name{{ $type === 'designation' ? ' or title' : '' }}…" autocomplete="off"></label><small class="text-muted">Results update as you type</small></div>
        <div class="table-responsive"><table class="table reference-table"><thead><tr><th style="width:60px">#</th><th>Name / Rank</th>@if($type === 'designation')<th>Title used in export</th>@endif<th style="width:90px">Order</th><th style="width:110px">Status</th><th style="width:160px">Actions</th></tr></thead><tbody id="referenceRows">
            @forelse($data as $item)
            <tr data-reference-row data-search="{{ strtolower($item->name . ' ' . ($item->title ?? '')) }}"><td class="text-muted">{{ $loop->iteration }}</td><td><strong>{{ $item->name }}</strong></td>@if($type === 'designation')<td>@if(trim((string)($item->title ?? '')) !== '')<span class="reference-title-chip">{{ $item->title }}</span>@else<span class="text-muted">Not set</span>@endif</td>@endif<td>{{ $item->order }}</td><td>@if($item->status == '1')<span class="badge badge-success px-2 py-1">Active</span>@else<span class="badge badge-secondary px-2 py-1">Inactive</span>@endif</td><td><div class="d-flex align-items-center" style="gap:7px"><a href="/reference-data/{{ $type }}/{{ $item->id }}/edit" class="btn btn-outline-primary btn-sm reference-action"><i class="fas fa-pen"></i> Edit</a><form action="/reference-data/{{ $type }}/{{ $item->id }}/delete" method="POST" class="m-0" onsubmit="return confirm('Delete this {{ $type }} record?')">@csrf<button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Delete {{ $item->name }}" title="Delete"><i class="fas fa-trash"></i></button></form></div></td></tr>
            @empty<tr><td colspan="{{ $type === 'designation' ? 6 : 5 }}" class="reference-empty"><i class="fas fa-inbox fa-2x d-block mb-2"></i>No records have been added yet.</td></tr>@endforelse
        </tbody></table></div>
        <div id="referenceNoMatch" class="reference-empty d-none"><i class="fas fa-search fa-2x d-block mb-2"></i>No matching records. Try another search.</div>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('referenceSearch');
    if (!search) return;
    const rows = Array.from(document.querySelectorAll('[data-reference-row]'));
    const empty = document.getElementById('referenceNoMatch');
    search.addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach(row => { const show = row.dataset.search.includes(term); row.classList.toggle('d-none', !show); if (show) visible++; });
        empty.classList.toggle('d-none', visible > 0 || rows.length === 0);
    });
});
</script>
