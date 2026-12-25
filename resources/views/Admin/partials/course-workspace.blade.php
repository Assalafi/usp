<style>
.cc-work{max-width:100%;scroll-margin-top:108px;--ink:#142f48;--muted:#506980;--edge:#dce5ed;--blue:#075eab;--accent:#007971;color:var(--ink);font-size:14px;line-height:1.5;min-width:0;container-type:inline-size}
.cc-work *{box-sizing:border-box}
.cc-work :is(h1,h2,h3,h4,h5,h6){color:var(--ink);font-weight:700;margin:0;line-height:1.3;letter-spacing:normal}
.cc-work :focus-visible{outline:3px solid #2782d7;outline-offset:3px}
.cc-work .cc-head,.cc-work .cc-row,.cc-work .cc-tools{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.cc-work .cc-head,.cc-work .cc-row{justify-content:space-between}
.cc-work .cc-head{margin:4px 0 22px;gap:16px}
.cc-work .cc-head h1{font-size:clamp(23px,3vw,31px);letter-spacing:-.035em;overflow-wrap:anywhere}
.cc-work .cc-kicker{display:block;text-transform:uppercase;font-size:11px;letter-spacing:.12em;font-weight:750;color:var(--accent);margin-bottom:5px}
.cc-work .cc-muted,.cc-work .cc-head p{color:var(--muted);margin:4px 0 0;font-size:13px}
.cc-work :is(.cc-button,.btn){display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;border-radius:9px;padding:9px 14px;font-size:14px;font-weight:600;line-height:1.35;white-space:normal;text-decoration:none;margin:0}
.cc-work .cc-button{background:#fff;border:1px solid #cad8e5;color:#164567}
.cc-work .cc-button:hover{background:#eef6ff;color:#064a88;border-color:#95bde1}
.cc-work :is(.cc-primary,.btn-primary,.btn-approve,.btn-provost){background:#075eab!important;color:white!important;border:1px solid transparent}
.cc-work :is(.cc-primary,.btn-primary,.btn-approve,.btn-provost):hover{background:#06477f!important}
.cc-work .cc-danger{color:#a02739;border-color:#ecc3ca}
.cc-work button:disabled{opacity:.55;cursor:not-allowed}
.cc-work .cc-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:18px}
.cc-work .cc-metric{display:grid;grid-template-columns:1fr auto;gap:8px;align-items:center;padding:14px;position:relative;text-decoration:none;color:var(--ink);border-radius:14px;background:white;border:1px solid var(--edge);box-shadow:0 2px 5px #142f4805}
.cc-work .cc-metric:hover,.cc-work .cc-metric[aria-current]{border-color:var(--blue);box-shadow:inset 0 0 0 1px var(--blue);background:#f5faff;color:var(--ink)}
.cc-work .cc-metric b{font-size:26px;line-height:1.15;font-variant-numeric:tabular-nums}
.cc-work .cc-metric span{font-size:13px;font-weight:600;grid-column:1/-1}
.cc-work .cc-metric svg{width:34px;height:34px;background:var(--tone);color:var(--shade);border-radius:10px;padding:7px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.cc-work :is(.cc-panel,.card){background:white;border:1px solid var(--edge);border-radius:15px;box-shadow:0 4px 14px #16344a05;margin-bottom:18px;min-width:0}
.cc-work .cc-pad,.cc-work .card-body{padding:18px}
.cc-work .cc-filters{display:grid;gap:12px;align-items:end}
.cc-work label{display:block;font-size:13px;font-weight:600;color:#284864;margin-bottom:6px}
.cc-work :is(.form-control,.cc-control){display:block;width:100%;min-width:0;min-height:44px;padding:9px 11px;font-size:14px;background:#fff;border:1px solid #c9d8e5;border-radius:8px;color:var(--ink);line-height:1.45;height:auto}
.cc-work input[readonly],.cc-work :disabled:not(button){background:#f4f7fa;color:#506980}
.cc-work .cc-table{width:100%;border-collapse:collapse;table-layout:fixed}
.cc-work .cc-table th{font-size:11px;text-transform:uppercase;letter-spacing:.06em;background:#f5f8fb;color:#48647c}
.cc-work .cc-table :is(th,td){text-align:left;padding:15px;white-space:normal;border-top:1px solid #e5ecf2;overflow-wrap:anywhere;vertical-align:middle}
.cc-work .cc-table tbody tr:hover{background:#f9fcff}
.cc-work .cc-table small{font-size:12px;color:var(--muted);display:block;margin-top:3px}
.cc-work .cc-table strong{display:block;font-size:14px;color:var(--ink)}
.cc-work .cc-table a:not(.cc-button){color:#065da7;font-weight:650}
.cc-work .cc-pill{display:inline-block;color:var(--shade,#125a9b);background:var(--tone,#eaf4ff);font-size:12px;font-weight:650;line-height:1.4;padding:5px 10px;border-radius:12px}
.cc-work .cc-pager{display:flex;gap:6px;flex-wrap:wrap}
.cc-work .cc-pager a{display:grid;place-items:center;min-width:38px;min-height:38px;border-radius:8px;border:1px solid var(--edge);color:var(--blue);text-decoration:none}
.cc-work .cc-pager a[aria-current]{background:var(--blue);color:#fff}
.cc-work .cc-empty{text-align:center;padding:52px 16px}
.cc-work .cc-empty p{color:var(--muted);margin:8px auto 18px}
.cc-work .cc-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.cc-work .cc-actions .cc-button{min-height:36px;font-size:13px;padding:8px 12px}
.cc-work .cc-bar{background:#f1f8ff;border-block:1px solid #dbe8f2;padding:12px 18px}
.cc-work input[type=checkbox]{accent-color:#075eab;width:18px;height:18px;vertical-align:middle;margin:0 6px 0 0}
.cc-work .cc-bar label{margin:0}
.cc-work dialog{color:var(--ink);border:0;padding:22px;width:min(460px,92vw);border-radius:16px;box-shadow:0 20px 60px #11223632}
.cc-work dialog::backdrop{background:#0f223970}
.cc-work dialog label{margin:16px 0}
.cc-work .cc-record .card-header{background:#f6f9fc!important;color:var(--ink)!important;border-radius:14px 14px 0 0;border:0;border-bottom:1px solid var(--edge);padding:15px 18px;flex-wrap:wrap;gap:6px;font-weight:650}
.cc-work .cc-record .card-header :is(h5,h6){font-size:16px;color:var(--ink)!important;letter-spacing:normal;text-transform:none}
.cc-work .cc-record .card-header:after{display:none}
.cc-work .cc-record .card-body{overflow-wrap:anywhere;min-width:0}
.cc-work .cc-record .table{margin-bottom:0}
.cc-work .cc-record .table :is(td,th){white-space:normal;overflow-wrap:anywhere;font-size:13px;padding:10px;color:var(--ink);border-color:var(--edge)}
.cc-work .cc-record .table th{background:#f6f9fc;color:#53697d}
.cc-work .cc-record .table-responsive{overflow:auto;max-height:460px}
.cc-work .cc-record .table-responsive .table :is(th,td){white-space:nowrap}
.cc-work .cc-record .table-responsive thead th{position:sticky;top:0;z-index:1}
.cc-work .approval-timeline{padding-left:36px;position:relative}
.cc-work .approval-timeline:before{content:'';position:absolute;left:14px;top:0;bottom:0;width:2px;background:var(--edge)}
.cc-work .approval-step{position:relative}
.cc-work .approval-step .step-icon{position:absolute;left:-36px;top:10px;width:30px;height:30px;display:grid;place-items:center;border-radius:50%;color:#52677e;background:#e9eff6}
.cc-work .approval-step .step-icon.active{background:#075eab;color:#fff}
.cc-work .approval-step .step-icon.done{background:#007971;color:white}
.cc-work .approval-step .step-icon.rejected{background:#ac3046;color:white}
.cc-work .approval-step .active-step{border-color:#529ade;box-shadow:0 0 0 3px #edf6ff}
.cc-work .approval-step .active-step .card-header{background:#e8f4ff!important;color:#104e88!important}
.cc-work .approval-step .card-header{display:flex;align-items:center}
.cc-work .status-pill{display:inline-flex;gap:5px;align-items:center;border-radius:12px;padding:4px 8px}
.cc-work .bg-purple{background:#6444a8}
.cc-work .cc-record .form-group{margin-bottom:14px}
.cc-work .cc-record .badge{white-space:normal;line-height:1.45}
.cc-work .cc-record h6+hr{margin:10px 0 16px;border-color:#ccdae8}
.cc-work .cc-record .card .card{box-shadow:none}
.cc-work .cc-record .cc-tools{margin-top:12px}
.cc-work [hidden]{display:none!important}
.cc-work [aria-busy=true]{opacity:.65;pointer-events:none}
@container (min-width:700px){
 .cc-work .cc-metrics{grid-template-columns:repeat(var(--count),minmax(0,1fr));gap:14px}
 .cc-work .cc-metric{padding:18px}
}
@container (max-width:899px){
 .cc-work .cc-table,.cc-work .cc-table tbody,.cc-work .cc-table tr,.cc-work .cc-table td{display:block;width:100%}
 .cc-work .cc-table thead{display:none}
 .cc-work .cc-table tr{padding:14px 16px;border-top:1px solid var(--edge)}
 .cc-work .cc-table td{padding:5px 0;border:0;display:grid;grid-template-columns:28% minmax(0,1fr);gap:8px}
 .cc-work .cc-table td:before{content:attr(data-label);font-weight:600;color:#546f88;font-size:12px}
 .cc-work .cc-table td:last-child{display:flex;margin-top:6px}
 .cc-work .cc-actions{width:100%}
 .cc-work .cc-actions>*{flex:1}
 .cc-work .cc-record .row>*{min-width:0}
}
@container (max-width:540px){
 .cc-work .cc-pad,.cc-work .card-body{padding:14px}
 .cc-work .cc-tools{width:100%}
 .cc-work .cc-tools>*{flex:1}
 .cc-work .cc-record .card-body{overflow-x:auto}
 .cc-work .cc-record .card-body>.table:not(.officer-info) tr:has(td:only-of-type){display:block;margin-bottom:10px}
 .cc-work .cc-record .card-body>.table:not(.officer-info) tr:has(td:only-of-type)>*{display:block;width:100%}
 .cc-work .cc-record .card-body>.table tr:has(td:only-of-type)>th:first-child:not(:only-of-type){display:none}
 .cc-work .approval-timeline{padding-left:0}
 .cc-work .approval-timeline:before,.cc-work .approval-step .step-icon{display:none}
 .cc-work .cc-record .form-control{font-size:16px}
}
@media print{.cc-work .cc-tools,.cc-work .cc-record button,.cc-work .cc-record .btn{display:none!important}.cc-work .cc-record .table-responsive{max-height:none;overflow:visible}}
.cc-work .cc-transfer{display:grid;grid-template-columns:1fr auto 1fr 1fr;align-items:center;gap:18px}
.cc-work .cc-transfer>span{font-size:23px;color:var(--accent)}
.cc-work .cc-transfer strong{display:block;overflow-wrap:anywhere;margin-top:5px}
.cc-work .cc-tools{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.cc-work .cc-muted{color:var(--muted);font-size:13px}
.cc-work .cc-head h1{color:var(--ink)!important}
.cc-work .cc-record :is(.form-control,textarea,select){max-width:100%}
.cc-work .cc-record textarea.form-control{min-height:92px;resize:vertical}
.cc-work .cc-record .card-header h5{color:var(--ink)!important}
.cc-work .cc-record .table-responsive .table{table-layout:auto}
.cc-work .cc-record .card-header .badge,.cc-work .cc-record .status-pill{white-space:normal;line-height:1.4;padding:5px 9px;border-radius:10px;display:inline-flex;align-items:center;gap:6px}
.cc-work .cc-record .approval-step .step-icon i{position:static;transform:none;line-height:1}
.cc-work .cc-record .approval-step .step-icon.active i{animation:none}
.cc-work .cc-record .approval-step:has(form) .card{border:1px solid #6ca8dc}
.cc-work .cc-record .approval-step:has(form) .card-header{background:#ebf5ff!important}
.cc-work .cc-record .approval-step .form-label{margin-top:8px}
.cc-work .cc-record .approval-step .btn{margin-top:10px}
.cc-work .cc-record :is(summary,h6){font-size:16px;color:var(--ink)!important;font-weight:650;line-height:1.45}
.cc-work summary{cursor:pointer;padding:8px 0}
.cc-work .cc-overrides{background:#f7fafc;border:1px solid var(--edge);padding:10px 14px;border-radius:12px;margin-bottom:20px}
.cc-work .cc-overrides .cc-muted{margin-bottom:12px}
.cc-work .cc-danger{color:#9f2036;background:#fff5f6;border:1px solid #edc7cf}
.cc-work .cc-danger:hover{background:#ffe7eb;color:#881227}
.cc-work dialog{margin:auto;position:fixed;width:min(460px,92vw);max-height:85vh;overflow:auto;border:none;border-radius:16px;background:white;color:var(--ink);padding:24px;box-shadow:0 20px 90px #101b3240}
.cc-work dialog::backdrop{background:#10233799}
.cc-work dialog .cc-tools{justify-content:flex-end;margin-top:20px}
.cc-work dialog label{margin-block:14px}
.cc-work dialog .cc-control{margin-top:6px}
.cc-work dialog p{margin:14px 0}
.cc-work .cc-button:disabled{cursor:not-allowed;opacity:.55}
.cc-work .cc-table :is(td,th){padding:13px 10px}
.cc-work .cc-table td:last-child{padding-right:14px}
.cc-work .cc-table .cc-actions{gap:6px}
.cc-work .cc-table .cc-actions a.cc-button{padding:8px 10px}
.cc-work .cc-table :is(td,th):first-child{padding-left:18px}
.cc-work .cc-table input[type=checkbox]{flex:none}
.cc-work .cc-filters>div{min-width:0}
.cc-work .cc-filters .cc-tools{flex-wrap:nowrap}
.cc-work .cc-filters select{appearance:auto;padding-right:6px}
.cc-work .cc-metric *{position:static!important;transform:none!important}
.cc-work .cc-metric svg{display:block;align-self:center;justify-self:end}
.cc-work .cc-metric[aria-current]:after{content:'';position:absolute;height:3px;background:#075eab;bottom:0;left:16px;right:16px;border-radius:6px}
.cc-work .cc-record [id],.cc-work #cc-changes{scroll-margin-top:110px}
.cc-work .cc-record .row>*{min-width:0}
@container (max-width:899px){
 .cc-work .cc-table tr td[data-label=""]{display:block}
 .cc-work .cc-table tr td[data-label=""]:before{display:none}
 .cc-work .cc-actions a{flex:1}
 .cc-work .cc-transfer{grid-template-columns:1fr 1fr;gap:12px}
 .cc-work .cc-transfer>span{display:none}
 .cc-work .cc-transfer>div:last-child{grid-column:1/-1}
}
@container (max-width:540px){
 .cc-work .cc-transfer{grid-template-columns:1fr}
 .cc-work .cc-metric{padding:12px;gap:6px}
 .cc-work .cc-metric b{font-size:22px}
 .cc-work .cc-metric svg{width:29px;height:29px}
 .cc-work .cc-metrics:has(a:nth-child(5)) a:first-child{grid-column:1/-1}
 .cc-work .cc-tools>.cc-button{min-height:44px;min-width:0;padding:10px}
 .cc-work .cc-record .approval-step .card-body{padding:12px!important}
 .cc-work .cc-control{font-size:16px}
 .cc-work .cc-head .cc-tools{display:grid;width:100%;grid-template-columns:repeat(auto-fit,minmax(110px,1fr))}
}
@media print{
 .cc-work .cc-record .approval-step form,.cc-work .cc-kicker,.cc-work .cc-tools{display:none!important}
 .cc-work .cc-record .card{break-inside:avoid}
}
.cc-work .cc-filters{grid-template-columns:minmax(0,1fr)}
.cc-work .cc-filters .cc-tools{grid-column:1/-1;justify-content:flex-end}
@container (min-width:540px){
 .cc-work .cc-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
 .cc-work .cc-filters:has(input[name="tab"])>div:first-child{grid-column:1/-1}
}
@container (min-width:930px){
 .cc-work .cc-filters{grid-template-columns:1.6fr 1fr 1.2fr 1fr}
 .cc-work .cc-filters:has(input[name="tab"]){grid-template-columns:1.6fr 1fr 1.2fr auto}
 .cc-work .cc-filters:has(input[name="tab"])>div:first-child{grid-column:auto}
 .cc-work .cc-filters:has(input[name="tab"]) .cc-tools{grid-column:auto}
}
@container (min-width:1170px){
 .cc-work .cc-filters:not(:has(input[name="tab"])){grid-template-columns:1.6fr 1fr 1.2fr 1.1fr auto}
 .cc-work .cc-filters .cc-tools{grid-column:auto}
}
@container (max-width:360px){
 .cc-work .cc-metric svg{display:none}
 .cc-work .cc-table tr td[data-label]{grid-template-columns:minmax(0,1fr)}
 .cc-work .cc-table tr td[data-label]:before{margin-bottom:2px}
}
.cc-work .cc-table :is(td,th){word-break:normal}
.cc-work .cc-record .card-header .badge{max-width:100%}
.cc-work>.cc-record>.row{margin-inline:0}
.cc-work>.cc-record>.row>[class*="col-"]:first-child{padding-left:0}
.cc-work>.cc-record>.row>[class*="col-"]:last-child{padding-right:0}
.cc-work .cc-record .approval-step .step-icon i{position:static!important;transform:none!important}
.cc-work .cc-record form label{line-height:1.45}
.cc-work .cc-record form :is(input,textarea,select):focus{border-color:#075eab;box-shadow:0 0 0 3px #e1effb}
@container (max-width:1000px){
 .cc-work>.cc-record>.row>[class*="col-lg-"]{flex:0 0 100%;max-width:100%;padding-inline:0}
}
@container (max-width:540px){
 .cc-work .cc-record .approval-step form .row>[class*="col-"]{width:100%;padding-inline:10px}
 .cc-work .cc-record .table:not(.officer-info):not(.table-sm) tr{display:block;border-bottom:1px solid var(--edge);padding:10px 0}
 .cc-work .cc-record .table:not(.officer-info):not(.table-sm) tr>*{display:block;width:100%;border:0;padding:4px 6px}
 .cc-work .cc-record .table:not(.officer-info):not(.table-sm) tr>th[width="5%"]{display:none}
 .cc-work .cc-record .approval-step button[type=submit]{width:100%}
}
</style>
