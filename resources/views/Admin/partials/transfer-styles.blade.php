<style>
.cc-work .transfer-filters.cc-filters{grid-template-columns:minmax(0,1fr)}
.cc-work .transfer-filters>div:first-child{grid-column:1/-1}
.cc-work .transfer-filters .cc-tools{grid-column:1/-1;justify-content:flex-end}
.cc-work .cc-transfer strong{display:block;overflow-wrap:anywhere}
.cc-work .cc-table td{font-size:13px;overflow-wrap:anywhere}
.cc-work .cc-table :is(td,th){padding-inline:12px}
.cc-work .cc-table small{display:block;line-height:1.45;margin-top:5px;overflow-wrap:anywhere}
.cc-work .cc-table [data-letter]{flex:none}
.cc-work .cc-table .cc-actions{display:flex;flex-wrap:wrap;gap:6px}
.cc-work .cc-table .cc-actions .cc-button{min-height:36px;padding:8px 10px}
.cc-work .cc-review{position:sticky;top:104px;overflow-wrap:anywhere}
.cc-work .cc-review h2{font-size:20px;margin-block:6px}
.cc-work .cc-review p{line-height:1.6;color:#3c556e}
.cc-work .cc-record .card-header{display:flex;align-items:center;color:#163952!important;border-radius:13px 13px 0 0;gap:8px;flex-wrap:wrap}
.cc-work .cc-record .card-header :is(h5,h6){color:#173755!important}
.cc-work .cc-record .card-header>i{color:#145894!important}
.cc-work .cc-record .card-header .badge{padding:5px 10px;white-space:normal;font-size:12px}
.cc-work .cc-record .card-body{overflow-wrap:anywhere}
.cc-work .cc-record .approval-step .card{margin-bottom:14px}
.cc-work .cc-record .approval-step form{max-width:100%}
.cc-work .cc-record .approval-step form button{font-weight:600;border-radius:9px}
.cc-work .cc-record .approval-step .card-header span{white-space:normal;line-height:1.45}
.cc-work .cc-record .officer-info{table-layout:fixed}
.cc-work .cc-record .officer-info :is(th,td){overflow-wrap:anywhere;white-space:normal}
.cc-work .cc-record .officer-info th{width:37%;font-weight:600}
.cc-work .cc-record .cc-qualifications{table-layout:fixed}
.cc-work .cc-record .cc-qualifications :is(th,td){white-space:normal;overflow-wrap:anywhere}
.cc-work .cc-record .doc-card{padding:15px 8px;text-align:center;border:1px dashed #bccddd;border-radius:12px;height:100%;background:#f7faff}
.cc-work .cc-record .doc-card.uploaded{border-style:solid;background:#f4faf9}
.cc-work .cc-record .doc-card .btn{color:#05655c;background:white;border:1px solid #c0ded9}
.cc-work .cc-record .doc-card .btn:hover{color:#fff;background:#06665b}
.cc-work .cc-record .doc-card p{margin:8px 0!important}
.cc-work .cc-record .form-group label{margin-top:7px}
.cc-work .cc-record .form-control:disabled{background:#f3f7fa;color:#45627b}
.cc-work .cc-record :is(.row,.form-group) select{appearance:auto}
.cc-work .cc-overrides{padding:16px 18px;border:1px solid #ead3c9;background:#fffaf5;border-radius:14px;margin-bottom:18px}
.cc-work .cc-overrides summary{cursor:pointer;font-size:16px;color:#8b411d;font-weight:650}
.cc-work .cc-overrides p{margin:10px 0 14px}
.cc-work #cc-changes{scroll-margin:110px}
.cc-work dialog[open]{overflow:auto;max-height:85vh}
.cc-work dialog[open] h2{font-size:20px}
.cc-work .cc-head .cc-tools{max-width:100%}
.cc-work .cc-record .btn-outline-success{color:#007462}
.cc-work .cc-record .approval-timeline .step-icon :is(i,svg){margin:0;position:static;transform:none!important}
.cc-work .cc-control:focus-visible{outline:2px solid #1274be;outline-offset:2px}
@container (min-width:580px){
 .cc-work .transfer-filters.cc-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container (min-width:870px){
 .cc-work .transfer-filters.cc-filters{grid-template-columns:1.5fr 1fr 1fr}
 .cc-work .transfer-filters>div:first-child{grid-column:auto}
 .cc-work .transfer-filters:has(input[name="letters"]) .cc-tools{grid-column:auto}
}
@container (min-width:1240px){
 .cc-work .transfer-filters.cc-filters{grid-template-columns:1.6fr 1fr 1.25fr 1.1fr}
 .cc-work .transfer-filters.cc-filters .cc-tools{grid-column:3/-1}
}
@container (max-width:899px){
 .cc-work .cc-review{position:static}
 .cc-work .cc-record .row>[class*="col-lg-"]{flex:0 0 100%;width:100%;max-width:100%}
 .cc-work .cc-table .cc-actions .cc-button{flex:1;min-height:42px}
 .cc-work .cc-record .doc-card .btn{width:100%}
}
@container (max-width:600px){
 .cc-work .cc-record .card-body .row>[class*="col-md-"],.cc-work #bulkEditForm .row>[class*="col-md-"]{flex:0 0 100%;width:100%;max-width:100%}
 .cc-work .cc-record .form-control{font-size:16px;min-height:44px}
 .cc-work .cc-record .table-responsive{overflow:auto}
 .cc-work .cc-record .cc-qualifications{min-width:540px}
 .cc-work .cc-record .officer-info tr{display:block;margin-bottom:8px}
 .cc-work .cc-record .card-body table.officer-info tr>*{display:block;width:100%;border:none;padding:4px 6px}
 .cc-work .cc-record .approval-step form button{width:100%}
 .cc-work .cc-tools .cc-button{min-height:44px;white-space:normal}
}
@media print{
 .cc-work .cc-review,.cc-work .cc-tools,.cc-work .cc-record .doc-card a{display:none!important}
 .cc-work .cc-record .card{box-shadow:none}
}
.cc-work .cc-record .approval-timeline{position:relative;padding-left:36px}
.cc-work .cc-record .approval-timeline:before{position:absolute;content:'';top:0;bottom:0;left:14px;width:2px;background:var(--edge)}
.cc-work .cc-record .approval-step{position:relative}
.cc-work .cc-record .approval-step .step-icon{display:grid;place-items:center;position:absolute;left:-36px;top:10px;width:30px;height:30px;border-radius:50%;color:#46617b;background:#e9eff6}
.cc-work .cc-record .approval-step .step-icon.active{background:#075eab;color:#fff}
.cc-work .cc-record .approval-step .step-icon.done{background:#007971;color:#fff}
.cc-work .cc-record .approval-step .step-icon.rejected{background:#ac3046;color:#fff}
.cc-work .cc-record .approval-step form{scroll-margin-top:180px}
.cc-work .cc-record .approval-step form:target{outline:3px solid #bfdefc;outline-offset:7px}
@container (max-width:540px){
 .cc-work .cc-record .approval-timeline{padding-left:0}
 .cc-work .cc-record .approval-timeline:before,.cc-work .cc-record .approval-step .step-icon{display:none}
}
@media print{.cc-work #cc-next{display:none}}
</style>
