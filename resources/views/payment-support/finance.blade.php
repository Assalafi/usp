<link rel="stylesheet" href="{{ asset('css/finance-react.css') }}?v={{ filemtime(public_path('css/finance-react.css')) }}">
<style>
.vp-admin.fr-app{--muted:#5c687f;--line:#e3e8f1;--blue:#5148df;--pad:clamp(15px,2vw,24px);margin:0 auto 28px;max-width:1750px;container-type:inline-size;color:#20293e;font-size:14px;line-height:1.5;background:#f6f7fb}
.vp-admin .fr-header,.vp-admin .ps-top{margin:0 0 22px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.vp-admin h1,.vp-admin h2,.vp-admin h3{color:#20293e;font-family:inherit;line-height:1.25}
.vp-admin h1{font-size:clamp(24px,2vw,29px);font-weight:730;letter-spacing:-.8px}
.vp-admin h2{font-size:17px;letter-spacing:-.3px}
.vp-admin .fr-eyebrow,.vp-admin .ps-eyebrow{font-size:10px;font-weight:750;letter-spacing:1.4px;text-transform:uppercase;color:#65738a;margin:0 0 7px}
.vp-admin .fr-session,.vp-admin .vp-filters label,.vp-admin .vp-batch label{margin:0;min-width:0}
.vp-admin .fr-session select{min-height:26px;max-width:100%;padding-right:4px;cursor:pointer}
.vp-admin .fr-session i{color:#59647b;font-size:10px;pointer-events:none}
.vp-admin .fr-btn,.vp-admin .ps-btn{border-radius:9px;min-height:42px;font-size:13px!important;font-weight:650!important;text-decoration:none;letter-spacing:0}
.vp-admin .fr-btn:focus-visible,.vp-admin .fr-metric:focus-visible,.vp-admin .ps-btn:focus-visible{outline:3px solid #998dff;outline-offset:2px}
.vp-admin .ps-main,.vp-admin .ps-main:visited,.vp-admin .fr-btn.fr-primary{color:#fff!important;background:#564de9;border-color:#564de9}
.vp-admin .ps-main:hover,.vp-admin .fr-btn.fr-primary:hover{background:#463fcc}
.vp-admin .ps-good,.vp-admin .ps-good:visited{color:#fff}
.vp-admin .ps-danger{color:#a7253f}
.vp-admin .ps-box,.vp-admin .fr-ledger{border:1px solid var(--border);border-radius:14px;background:white;box-shadow:0 3px 9px #242c4804}
.vp-admin .ps-banner{margin-bottom:12px}
.vp-admin .vp-stages{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:13px;margin:0 0 20px}
.vp-admin .vp-submitted{--tone:#534bd4;--tint:#eeedff}
.vp-admin .vp-under_review{--tone:#a25b08;--tint:#fff3d7}
.vp-admin .vp-verified{--tone:#1655b0;--tint:#e6f1ff}
.vp-admin .vp-approved{--tone:#097457;--tint:#ddf7ee}
.vp-admin .vp-rejected{--tone:#b33650;--tint:#ffedf0}
.vp-admin .fr-metric{display:flex;flex-direction:column;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px 18px;color:#1b2741;text-decoration:none;transition:border-color .15s,box-shadow .15s}
.vp-admin .fr-metric:hover,.vp-admin .fr-metric[aria-current]{border-color:var(--tone);box-shadow:0 3px 10px #2629530c}
.vp-admin .fr-metric[aria-current]{background:linear-gradient(130deg,#fff,var(--tint));box-shadow:inset 0 -3px var(--tone)}
.vp-admin .fr-metric-label{font-size:13px;line-height:1.32;color:#4c5870;font-weight:600}
.vp-admin .fr-metric-label i,.vp-admin .vp-avatar{background:var(--tint);color:var(--tone);border-radius:9px;display:inline-grid;place-items:center;width:31px;height:31px;flex:none;font-size:13px}
.vp-admin .fr-metric>strong{margin:0;font-size:27px;line-height:1.15}
.vp-admin .fr-ledger-head,.vp-admin .vp-pages,.vp-admin .vp-batch,.vp-admin .vp-scope,.vp-admin .vp-pages nav{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px}
.vp-admin .fr-ledger-head{padding:20px var(--pad) 0}
.vp-admin .fr-ledger-head h2{display:flex;align-items:center;gap:8px;font-size:18px}
.vp-admin .fr-ledger-head p{font-size:13px;color:var(--muted);margin-top:5px}
.vp-admin .vp-count{font-size:12px;border-radius:7px;font-weight:700;color:#5046c8;padding:3px 8px;background:#eeedff}
.vp-admin .vp-filters{padding:18px var(--pad);display:grid;align-items:end;gap:12px;grid-template-columns:minmax(200px,2fr) minmax(115px,1fr) minmax(130px,1.2fr) minmax(130px,1fr) auto}
.vp-admin .vp-filters label{display:block;font-size:12px;line-height:1.4;font-weight:650;color:#48566c}
.vp-admin .vp-filters input,.vp-admin .vp-filters select{display:block;margin:6px 0 0;width:100%;padding:9px 11px;font-size:14px;font-weight:400;color:#1f2d40;background:white;border:1px solid #d6dce6;border-radius:9px;min-height:42px;line-height:1.4;text-overflow:ellipsis}
.vp-admin .vp-filters :is(input,select):focus{border-color:var(--purple);outline:3px solid #635bff22}
.vp-admin .vp-scope,.vp-admin .vp-pages{color:#586680;font-size:13px;padding:13px var(--pad);gap:6px}
.vp-admin .vp-scope{border-top:1px solid var(--border)}
.vp-admin .vp-scope a{color:#5148cf;font-weight:650}
.vp-admin .vp-records{table-layout:fixed;border-spacing:0;width:100%;border-collapse:collapse;font-size:13px;line-height:1.5;color:var(--ink)}
.vp-admin .vp-records th,.vp-admin .vp-records td{padding:16px 11px;text-align:left;vertical-align:middle;border:0;border-bottom:1px solid var(--border);overflow-wrap:anywhere}
.vp-admin .vp-records th{padding-block:12px;background:#f6f8fc;color:#58647c;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.055em;border-top:1px solid var(--border)}
.vp-admin .vp-records :is(th,td):first-child{width:26%;padding-left:var(--pad)}
.vp-admin .vp-records th:nth-child(2){width:18%}
.vp-admin .vp-records th:nth-child(4){width:15%;text-align:right}
.vp-admin .vp-records th:nth-child(5){width:16%}
.vp-admin .vp-records :is(th,td):last-child{width:130px;text-align:right;padding-right:var(--pad)}
.vp-admin .vp-records td strong{display:block;font-size:13px;font-weight:650;color:#22314b}
.vp-admin .vp-records td small{display:block;font-size:12px;color:#5c6780;margin-top:3px}
.vp-admin .vp-records tbody tr:hover{background:#fafbff}
.vp-admin .vp-records tr:has(input:checked){background:#f4f3ff}
.vp-admin .vp-identity{display:flex;align-items:center;gap:10px}
.vp-admin .vp-avatar{background:#edeeff;color:#5148bb;font-size:12px;font-weight:bold;text-transform:uppercase;border-radius:50%}
.vp-admin .vp-source{font-size:12px;font-weight:650;color:#a84218}
.vp-admin .vp-fund{color:#036955}
.vp-admin .vp-ref{display:block;margin-top:4px;color:#253856;font:500 13px/1.45 ui-monospace,Consolas,monospace;overflow-wrap:anywhere}
.vp-admin .vp-records .vp-money{text-align:right;font-variant-numeric:tabular-nums}
.vp-admin .vp-records .ps-pill{white-space:normal;line-height:1.3;font-size:12px;gap:5px;padding:6px 9px}
.vp-admin .vp-records .ps-submitted{color:#5548be;background:#eeedff}
.vp-admin .vp-records .fr-btn{color:#4f46d3!important;border-color:#dad8ff;background:#f7f7ff;min-height:38px;padding:8px 12px}
.vp-admin .vp-records .fr-btn:hover{background:#eeedff}
.vp-admin .vp-records .fr-btn i{font-size:11px}
.vp-admin .vp-batch{background:#f3f3ff;border-top:1px solid #e2e1ff;padding:12px var(--pad);font-size:13px;color:#373075}
.vp-admin .vp-batch label,.vp-admin .vp-select{display:flex;align-items:center;gap:9px;font-weight:600;cursor:pointer}
.vp-admin .vp-batch input,.vp-admin .vp-select input{margin:0;accent-color:#554edb;width:19px;height:19px;flex-shrink:0}
.vp-admin .vp-select{justify-content:center;width:31px;min-height:40px;flex:none;margin:0}
.vp-admin .vp-empty{display:grid;justify-items:center;gap:10px;padding:48px 14px;text-align:center;border-top:1px solid var(--border)}
.vp-admin .vp-empty i{font-size:28px;color:#6256d5;margin-bottom:6px}
.vp-admin .vp-empty p{color:var(--muted)}
.vp-admin.vp-detail .ps-top{margin-bottom:2px}
.vp-admin.vp-detail .ps-review{border-top:3px solid var(--purple)}
.vp-admin.vp-detail .ps-top .ps-btn{background:#fff;color:#493fc0}
.vp-admin.vp-detail .ps-input:focus{border-color:var(--purple);box-shadow:0 0 0 3px #635bff1a}
.vp-admin.vp-detail .ps-facts dt{font-size:12px;letter-spacing:.015em;color:#61718a}
.vp-admin.vp-detail .ps-facts dd{font-size:15px;font-weight:600}
.vp-admin.vp-detail .ps-ref{font-size:16px;color:#483dc0}
.vp-admin.vp-detail .ps-stack .ps-banner{margin-bottom:0}
.vp-admin :is(a,button)[aria-busy=true]{pointer-events:none}
.vp-admin .vp-loader{display:inline-block;width:14px;height:14px;flex:none;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:ps-spin .65s linear infinite}
@media(prefers-reduced-motion:reduce){.vp-admin .vp-loader{animation:none}}
@container(max-width:1040px){
    .vp-admin .fr-metric{padding:13px}
    .vp-admin .fr-metric-label{flex-wrap:wrap;font-size:12px}
    .vp-admin .vp-filters{grid-template-columns:1fr 1fr}
    .vp-admin .vp-filters label:first-child{grid-column:1/-1}
    .vp-admin .vp-records,.vp-admin .vp-records tbody{display:block;width:100%}
    .vp-admin .vp-records thead{display:none}
    .vp-admin .vp-records tbody{display:grid;gap:13px;grid-template-columns:repeat(auto-fit,minmax(min(340px,100%),1fr));padding:0 var(--pad) 16px}
    .vp-admin .vp-records tr{display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr));border:1px solid var(--border);border-radius:13px;padding:16px;align-content:start}
    .vp-admin .vp-records tr td,.vp-admin .vp-records tr td:first-child,.vp-admin .vp-records tr td:last-child{display:block;border:0;width:auto;padding:0;text-align:left}
    .vp-admin .vp-records .vp-person,.vp-admin .vp-records .vp-review{grid-column:1/-1}
    .vp-admin .vp-records tr td.vp-person{border-bottom:1px solid var(--border);padding-bottom:12px}
    .vp-admin .vp-records td[data-label]:before{content:attr(data-label);display:block;font-size:11px;color:#59687d;margin-bottom:3px}
    .vp-admin .vp-records .fr-btn{width:100%;min-height:44px}
    .vp-admin.vp-detail .ps-split{grid-template-columns:minmax(0,1fr)}
    .vp-admin.vp-detail .ps-split>div:first-child{display:contents}
    .vp-admin.vp-detail .ps-log{order:3}
}
@container(max-width:760px){
    .vp-admin .vp-stages{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
    .vp-admin .fr-metric{gap:7px}
    .vp-admin .fr-metric:last-child{grid-column:1/-1;flex-direction:row;align-items:center}
    .vp-admin .fr-metric-label{font-size:13px;flex-wrap:nowrap}
    .vp-admin .fr-metric>strong{font-size:23px}
    .vp-admin .fr-header-actions{width:100%;flex-wrap:nowrap}
    .vp-admin .fr-session{flex:1;justify-content:space-between}
    .vp-admin .fr-session select{flex:1;font-size:16px}
    .vp-admin .vp-batch button{width:100%}
    .vp-admin .vp-filters select,.vp-admin .vp-filters input{font-size:16px;min-height:46px}
}
@container(max-width:460px){
    .vp-admin .vp-filters{grid-template-columns:minmax(0,1fr)}
    .vp-admin .vp-records tr{gap:12px 8px;padding:12px}
    .vp-admin .vp-records .vp-money{grid-column:1/-1}
    .vp-admin .fr-ledger-head{align-items:start}
    .vp-admin .vp-pages nav{width:100%;gap:5px}
    .vp-admin .vp-pages .fr-btn{padding:8px}
}
.vp-admin .vp-more{display:none}
.vp-admin .vp-copy{appearance:none;font-size:12px;font-weight:600;background:none;color:#5246cc;border:0;padding:3px 6px;margin:2px 0 -4px -6px;display:inline-flex;align-items:center;gap:6px;border-radius:5px}
.vp-admin .vp-copy:hover{background:#eeedff}
.vp-admin .vp-records .vp-show-ref{display:block;overflow:visible;user-select:all}
@media(pointer:coarse){.vp-admin .vp-copy{min-height:42px;padding-inline:12px}}
.vp-admin .fr-metric{position:relative}
.vp-admin .fr-metric .vp-loader{position:absolute;bottom:15px;right:15px;color:var(--tone)}
.vp-admin .vp-scope{overflow-wrap:anywhere}
.vp-admin .vp-ref{max-width:100%;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;line-clamp:2;overflow:hidden}
.vp-admin.vp-detail .vp-ref{display:block;overflow:visible}
.vp-admin .fr-header-actions{max-width:100%}
.vp-admin .fr-ledger-head>div{min-width:0;flex:1 1 160px}
.vp-admin .vp-review .fr-btn{max-width:100%}
.vp-admin :is(.vp-actions,.vp-person,.vp-identity)>div{min-width:0}
.vp-admin .vp-filters select{padding-right:24px}
.vp-admin .vp-stages a{cursor:pointer}
.vp-admin .fr-metric[aria-current=page] .fr-metric-label{color:var(--tone)}
.vp-admin .fr-metric:focus-visible{outline-offset:1px}
@container(max-width:1040px){
    .vp-admin .vp-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
    .vp-admin .vp-more{display:inline-flex}
    .vp-admin .vp-folded .vp-option{display:none}
    .vp-admin .vp-records .vp-ref{display:block;overflow:visible}
    .vp-admin .vp-filters .vp-more{order:1}
    .vp-admin .vp-filters button[type=submit]{order:2}
    .vp-admin .vp-option:last-of-type{grid-column:1/-1}
    .vp-admin .vp-records td[data-label="Reference"]{grid-column:1/-1}
    .vp-admin .vp-records .vp-ref{font-size:13px;margin-top:1px}
    .vp-admin .vp-records tr{gap:12px}
    .vp-admin .vp-records td[data-label="Reference"]::before{display:none}
    .vp-admin .vp-records .vp-review{align-self:end}
}
@container(max-width:760px){
    .vp-admin .vp-stages .fr-metric{align-items:center;flex-direction:row;gap:6px;padding:12px}
    .vp-admin .vp-stages .fr-metric-label{font-size:12px}
    .vp-admin .vp-stages .fr-metric-label i{width:25px;height:25px;font-size:11px}
    .vp-admin .vp-stages .fr-metric>strong{font-size:20px}
    .vp-admin .fr-metric .vp-loader{inset:auto 4px 4px auto;width:11px;height:11px}
    .vp-admin .vp-filters{padding-block:12px;gap:9px}
    .vp-admin .vp-filters .fr-btn{min-height:44px;padding:9px 5px}
    .vp-admin .fr-header-actions .fr-session{min-width:0}
    .vp-admin .vp-records .vp-money{grid-column:auto}
    .vp-admin .vp-records td[data-label="Payment"]{grid-column:1/-1}
}
@container(max-width:380px){
    .vp-admin .vp-stages .fr-metric-label i{display:none}
    .vp-admin .vp-stages .fr-metric{padding:10px}
    .vp-admin .vp-stages .fr-metric>strong{font-size:18px}
    .vp-admin .vp-filters .vp-option{grid-column:1/-1}
    .vp-admin .vp-records .vp-money{grid-column:1/-1}
}
</style>
