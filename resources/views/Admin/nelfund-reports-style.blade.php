<style>
.nf-queue.vp-admin,.nf-check.vp-admin{--blue:#075ca6;--purple:#0968af;--border:#dce6ef;--ink:#18334b;background:transparent;margin-top:12px}
.vp-admin .fr-eyebrow i,.nf-check .ps-eyebrow i,.nf-queue .nf-caption i{color:#1268a5;margin-right:6px}
.nf-queue .fr-header p,.nf-check .ps-top p{color:#52677e;margin-top:6px;max-width:68ch}
.nf-queue .nf-caption{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;font-weight:600;color:#536681;margin-bottom:10px;font-size:13px}
.nf-queue .nf-caption a{display:inline-flex;align-items:center;gap:7px;color:#065b9c;text-decoration:none;padding:6px 10px;border-radius:8px}
.nf-queue .nf-caption a:hover,.nf-queue .nf-caption a[aria-current]{background:#deeeff}
.nf-queue .fr-ledger{margin-top:20px}
.nf-queue .vp-count{color:#06589b;background:#e7f3ff}
.nf-queue .vp-avatar{color:#0a619d;background:#e8f4ff}
.nf-queue .nf-mobile-label{display:none}
.nf-queue .vp-records .vp-ref{display:block;overflow:visible;user-select:all}
.nf-queue .vp-records .fr-btn,.nf-queue .vp-records .fr-btn:visited{background:#f4f9ff;border-color:#c8def2;color:#095b9b!important}
.nf-queue .vp-records .fr-btn:hover{background:#e5f1ff}
.nf-queue .vp-records .ps-main,.nf-queue .vp-records .ps-main:visited,.nf-queue .fr-btn.fr-primary,.nf-check .ps-review .ps-main{background:#0866a9;color:white!important;border-color:#0866a9}
.nf-queue .vp-records .ps-main:hover,.nf-queue .fr-btn.fr-primary:hover,.nf-check .ps-review .ps-main:hover{background:#074d84}
.nf-queue .vp-pages,.nf-queue .vp-pages nav{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.nf-queue .vp-pages{padding:14px var(--pad);font-size:13px}
.nf-queue .vp-pages small{font-size:13px}
.nf-queue .vp-records .ps-pill,.nf-check .ps-pill{white-space:normal}
.nf-queue .vp-records .ps-pill:before,.nf-check .ps-pill:before{flex:none}
.nf-queue .vp-records .vp-money strong{font-variant-numeric:tabular-nums}
.nf-check .ps-review{border-top:4px solid #0a73b8}
.nf-check h2 i{color:#0968af;margin-right:7px;font-size:15px}
.nf-check .ps-review .ps-check{background:#f4f8fc;padding:14px;border:1px solid #dce6ef;border-radius:10px;line-height:1.5;cursor:pointer}
.nf-check .ps-review .ps-check:has(:checked){background:#ebfaf3;border-color:#acdcca}
.nf-check .ps-review .ps-main{min-height:48px}
.nf-check .ps-review .ps-input{font-size:18px;font-variant-numeric:tabular-nums}
.nf-check .ps-facts>div{padding:13px;background:#f6f9fc;border-radius:10px}
.nf-check .ps-facts dd{margin-bottom:0;overflow-wrap:anywhere}
.nf-check .ps-facts .ps-ref{user-select:all;white-space:pre-wrap;color:#075c9e}
.nf-check .nf-copy{background:white;border:1px solid #ccdeed;padding:7px 12px;margin-top:9px;border-radius:8px;color:#075c9e;font-size:13px;font-weight:600;line-height:1.4;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.nf-check .nf-copy:hover{background:#ecf5ff}
.nf-check .ps-history small{font-size:13px;margin-top:3px}
.nf-check .ps-history li p{margin-top:5px;color:#445972}
.nf-check .ps-log{overflow-wrap:anywhere}
@container(min-width:1041px){
    .nf-queue .vp-filters{grid-template-columns:minmax(200px,2fr) minmax(145px,1fr) minmax(160px,1fr) auto}
    .nf-queue .vp-records th:nth-child(5){width:17%}
    .nf-check .ps-split{grid-template-columns:minmax(0,1.35fr) minmax(350px,1fr)}
}
@container(max-width:1040px){
    .nf-queue .vp-records .nf-mobile-label{display:block;color:#59687d;font-size:11px}
    .nf-queue .vp-filters button[type=submit]{width:100%}
    .nf-queue .vp-review .ps-btn{width:100%}
    .nf-queue .vp-records td.vp-money{grid-column:auto}
    .nf-queue .vp-records .ps-btn{min-height:44px}
}
@container(max-width:740px){
    .nf-queue .fr-header>div,.nf-check .ps-top>div{width:100%}
    .nf-queue .vp-pages nav{width:100%}
    .nf-queue .vp-pages nav .ps-btn{padding-inline:10px;min-height:44px}
    .nf-queue .vp-pages nav span{order:-1;width:100%}
    .nf-queue .vp-filters input,.nf-queue .vp-filters select{font-size:16px}
    .nf-queue .vp-filters .fr-btn{min-height:45px}
}
@container(max-width:500px){
    .nf-check .ps-facts,.nf-queue .vp-filters{grid-template-columns:minmax(0,1fr);gap:10px}
    .nf-queue .vp-records .vp-money,.nf-queue .vp-records td[data-label="Status"]{grid-column:1/-1}
    .nf-queue .vp-records .vp-money small,.nf-queue .vp-records td[data-label="Status"] small{display:inline-block;margin-left:6px}
    .nf-queue .vp-records .vp-money strong{display:inline-block}
    .nf-queue .ps-actions{width:100%}
    .nf-queue .ps-actions a{flex:1}
    .nf-check .ps-top{flex-direction:column-reverse;align-items:flex-start}
    .nf-check .nf-copy{min-height:42px}
}
</style>
