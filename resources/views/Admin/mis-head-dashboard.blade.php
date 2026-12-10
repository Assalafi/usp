@php
    $summary = $misSummary ?? [];
    $cards = [
        ['Cards produced', 'produced', 'Students and staff', 'fa-id-card', 'blue'],
        ['Collected cards', 'collected', 'Handed to card holders', 'fa-hand-holding', 'green'],
        ['Awaiting collection', 'awaiting_collection', 'Ready for collection', 'fa-box-open', 'amber'],
        ['Awaiting production', 'awaiting_production', 'Eligible records in queue', 'fa-hourglass-half', 'purple'],
        ['Cards received', 'inventory_received', 'Stock received', 'fa-truck-ramp-box', 'teal'],
        ['Available stock', 'available_stock', 'Estimated usable cards', 'fa-layer-group', 'slate'],
        ['Damaged cards', 'damaged', 'Recorded as damaged', 'fa-triangle-exclamation', 'red'],
        ['MIS unit staff', null, $misUnitName ?? 'Unit 35', 'fa-users', 'indigo'],
    ];
@endphp
<div class="main-body mis-head-dashboard">
    <div class="mis-wrap">
        <section class="mis-hero">
            <div>
                <span class="mis-eyebrow"><i class="fas fa-chart-line"></i> Management information services</span>
                <h1>ID-card production overview</h1>
                <p>Monitor card production, collection and stock from one operational view.</p>
                <div class="mis-meta"><span><i class="fas fa-user-tie"></i> {{ $misHead->name ?? session('username') }}</span><span><i class="fas fa-building"></i> {{ $misUnitName ?? 'MIS unit' }}</span></div>
            </div>
            <div class="mis-hero-actions">
                <a class="btn btn-light" href="{{ url('/student id card') }}"><i class="fas fa-id-card me-1"></i> Card centre</a>
                <a class="btn btn-outline-light" href="{{ url('/mis-head/staff') }}"><i class="fas fa-users me-1"></i> Unit staff</a>
            </div>
        </section>

        <div class="mis-heading">
            <div><span class="mis-kicker">Live operations</span><h2>Production summary</h2></div>
            <span class="mis-updated"><i class="fas fa-clock me-1"></i>Live figures</span>
        </div>

        <section class="mis-grid">
            @foreach($cards as $card)
                @php $value = $card[1] === null ? ($misStaffCount ?? 0) : ($summary[$card[1]] ?? 0); @endphp
                <article class="mis-stat mis-{{ $card[4] }}">
                    <div class="mis-stat-head">

                        <small>{{ $card[0] }}</small>
                
                
                
            
            
                
                
                
            
        
                        <span class="mis-stat-icon" aria-hidden="true"><i class="fas {{ $card[3] }}"></i></span>
                    </div>
                    <strong>{{ number_format((int) $value) }}</strong>
                    <span class="mis-stat-note">{{ $card[2] }}</span>
                </article>
            @endforeach
        </section>
        <section class="mis-panels">
            <a href="{{ url('/student-id-card/summary') }}" class="mis-panel-link">
                <span class="mis-panel-icon"><i class="fas fa-chart-column"></i></span>
                <span><strong>Open full ID-card report</strong><small>Review filters, production history and inventory details.</small></span>
                <i class="fas fa-arrow-right"></i>
            </a>
            <a href="{{ url('/mis-head/staff') }}" class="mis-panel-link">
                <span class="mis-panel-icon"><i class="fas fa-people-group"></i></span>
                <span><strong>View staff in {{ $misUnitName ?? 'the MIS unit' }}</strong><small>See active staff assigned to unit 35.</small></span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </section>



































    
    
    


    
    
    
    
    
    
    
    
    
    
    
    
    
    
    


    </div>
</div>
<style>
.mis-head-dashboard{background:#f4f7fb;min-height:calc(100vh - 70px);padding:18px 0 36px}
.mis-wrap{max-width:1440px;margin:auto;padding:0 18px}

/* ---------- Hero ---------- */
.mis-hero{display:flex;justify-content:space-between;align-items:center;gap:24px;padding:30px;border-radius:22px;background:linear-gradient(120deg,#132b56,#1f64ad 68%,#2b92d1);color:#fff;box-shadow:0 14px 30px rgba(23,66,117,.2)}
.mis-eyebrow,.mis-kicker{font-size:.72rem;letter-spacing:.1em;text-transform:uppercase;font-weight:800;opacity:.8}
.mis-hero h1{margin:8px 0 5px;font-size:clamp(1.55rem,3vw,2.3rem);color:#fff}
.mis-hero p{margin:0;color:#dceeff}
.mis-meta{display:flex;gap:18px;flex-wrap:wrap;margin-top:16px;color:#d9efff;font-size:.78rem}
.mis-hero-actions{display:flex;gap:9px;flex-wrap:wrap}
.mis-hero-actions .btn{border-radius:10px;font-weight:700}

/* ---------- Section heading ---------- */
.mis-heading{display:flex;justify-content:space-between;align-items:end;margin:24px 2px 12px}
.mis-heading h2{margin:4px 0 0;color:#16263f;font-size:1.18rem}
.mis-kicker{color:#718198;opacity:1}
.mis-updated{color:#6d7f98;font-size:.72rem}

/* ---------- Metric grid ---------- */
.mis-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.mis-stat{display:flex;flex-direction:column;min-width:0;min-height:132px;padding:17px 18px;border:1px solid #e2e9f2;border-left:3px solid transparent;border-radius:17px;background:#fff;box-shadow:0 6px 20px rgba(26,51,86,.06);transition:transform .18s ease,box-shadow .18s ease}
.mis-stat:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(26,51,86,.12)}

.mis-stat-head{display:flex;align-items:center;justify-content:space-between;gap:10px;min-width:0}
.mis-stat-head small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.76rem;font-weight:700;color:#526b87}

.mis-stat-icon{display:grid;place-items:center;flex:0 0 auto;width:40px;height:40px;border-radius:11px;color:#fff;box-shadow:0 5px 12px rgba(25,53,88,.14)}
.mis-stat-icon i{font-size:1rem;line-height:1;color:#fff}

.mis-stat strong{display:block;margin:12px 0 4px;font-size:1.7rem;line-height:1;color:#102b4a;font-weight:700}
.mis-stat-note{display:block;color:#7a8da5;font-size:.7rem;line-height:1.35}

/* Accent colors: left border + matching icon tile */
.mis-blue{border-left-color:#277fd1}.mis-blue .mis-stat-icon{background:#277fd1}
.mis-green{border-left-color:#1fa66d}.mis-green .mis-stat-icon{background:#1fa66d}
.mis-amber{border-left-color:#d99b2b}.mis-amber .mis-stat-icon{background:#d99b2b}
.mis-purple{border-left-color:#7557d7}.mis-purple .mis-stat-icon{background:#7557d7}
.mis-teal{border-left-color:#099ba8}.mis-teal .mis-stat-icon{background:#099ba8}
.mis-slate{border-left-color:#536b88}.mis-slate .mis-stat-icon{background:#536b88}
.mis-red{border-left-color:#d84e5e}.mis-red .mis-stat-icon{background:#d84e5e}
.mis-indigo{border-left-color:#4256bd}.mis-indigo .mis-stat-icon{background:#4256bd}

/* ---------- Quick links ---------- */
.mis-panels{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:18px}
.mis-panel-link{display:flex;align-items:center;gap:12px;padding:17px;border:1px solid #e1e8f1;border-radius:16px;background:#fff;color:#203452;text-decoration:none;box-shadow:0 5px 18px rgba(26,51,86,.05);transition:border-color .18s ease,transform .18s ease,box-shadow .18s ease}
.mis-panel-link:hover{border-color:#9fc7e7;color:#135c96;transform:translateY(-2px);box-shadow:0 12px 26px rgba(26,51,86,.1)}
.mis-panel-link>span:nth-child(2){display:flex;flex-direction:column;gap:3px;min-width:0}
.mis-panel-link strong{font-size:.86rem}
.mis-panel-link small{color:#7f8fa4;font-size:.7rem}
.mis-panel-link>i{margin-left:auto;color:#9aa9bb;transition:transform .18s ease,color .18s ease}
.mis-panel-link:hover>i{color:#197bc1;transform:translateX(3px)}
.mis-panel-icon{display:grid;place-items:center;flex:0 0 auto;width:36px;height:36px;border-radius:10px;background:#e9f4ff;color:#197bc1}

/* ---------- Responsive ---------- */
@media(max-width:1000px){
    .mis-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .mis-hero{align-items:flex-start;flex-direction:column}
    .mis-hero-actions{width:100%}
}
@media(max-width:600px){
    .mis-head-dashboard{padding:10px 0 28px}
    .mis-wrap{padding:0 11px}
    .mis-hero{padding:20px 17px;border-radius:17px}
    .mis-hero h1{font-size:1.38rem;line-height:1.2}
    .mis-hero p{font-size:.75rem;line-height:1.4}
    .mis-meta{font-size:.68rem;gap:8px;flex-direction:column}
    .mis-hero-actions{display:grid;grid-template-columns:1fr 1fr}
    .mis-hero-actions .btn{font-size:.72rem;padding:9px 7px}
    .mis-heading{margin:17px 2px 10px}
    .mis-heading h2{font-size:1rem}
    .mis-grid{gap:9px}
    .mis-stat{min-height:112px;padding:13px 12px;border-radius:13px}
    .mis-stat-head small{font-size:.64rem}
    .mis-stat-icon{width:32px;height:32px;border-radius:9px}
    .mis-stat-icon i{font-size:.78rem}
    .mis-stat strong{margin:9px 0 3px;font-size:1.25rem}
    .mis-stat-note{font-size:.61rem}
    .mis-panels{grid-template-columns:1fr;gap:9px}
    .mis-panel-link{padding:13px 11px}
    .mis-panel-link strong{font-size:.75rem}
    .mis-panel-link small{font-size:.63rem}
}
@media(prefers-reduced-motion:reduce){
    .mis-stat,.mis-panel-link,.mis-panel-link>i{transition:none}
}
</style>
