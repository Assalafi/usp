<style>
    .idc-page{--idc-ink:#14213d;--idc-muted:#718096;--idc-line:#e5ebf3;--idc-blue:#1769aa;--idc-deep:#123b67;--idc-green:#159570;--idc-amber:#c78419;background:#f5f8fc;margin:-8px -8px 24px;min-height:calc(100vh - 70px);padding:18px 0 34px;color:var(--idc-ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}.idc-page *{box-sizing:border-box}.idc-shell{max-width:1500px;margin:auto;padding:0 18px}.idc-hero{border-radius:22px;background:linear-gradient(130deg,var(--idc-deep),var(--idc-blue) 64%,#2ba7c6);color:#fff;padding:25px 28px;position:relative;overflow:hidden;box-shadow:0 16px 35px rgba(20,66,108,.18)}.idc-hero:after{content:"";position:absolute;right:-90px;top:-150px;width:340px;height:340px;border-radius:50%;background:rgba(255,255,255,.1)}.idc-hero-main{position:relative;z-index:1;display:flex;justify-content:space-between;gap:20px;align-items:flex-start}.idc-eyebrow{text-transform:uppercase;letter-spacing:.15em;font-size:.68rem;font-weight:800;color:rgba(255,255,255,.73)}.idc-hero h1{font-size:clamp(1.45rem,3vw,2.15rem);line-height:1.1;margin:8px 0 6px;font-weight:850;letter-spacing:-.035em}.idc-hero p{margin:0;max-width:760px;color:rgba(255,255,255,.83);font-size:.84rem;line-height:1.5}.idc-live{display:inline-flex;align-items:center;gap:7px;border-radius:999px;background:rgba(255,255,255,.16);padding:8px 12px;font-size:.7rem;font-weight:800;white-space:nowrap}.idc-live i{width:8px;height:8px;border-radius:50%;background:#90f5d0;box-shadow:0 0 0 5px rgba(144,245,208,.14);animation:idcPulse 1.6s infinite}@keyframes idcPulse{50%{opacity:.35;transform:scale(.75)}}.idc-card{background:#fff;border:1px solid var(--idc-line);border-radius:16px;box-shadow:0 7px 22px rgba(24,49,80,.055)}.idc-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin:16px 0}.idc-kpi{padding:15px 17px;min-width:0;border-top:4px solid var(--idc-blue)}.idc-kpi.green{border-top-color:var(--idc-green)}.idc-kpi.amber{border-top-color:var(--idc-amber)}.idc-kpi.purple{border-top-color:#7357cc}.idc-kpi.slate{border-top-color:#65758b}.idc-kpi span{display:block;color:var(--idc-muted);font-size:.7rem;font-weight:750;text-transform:uppercase;letter-spacing:.04em}.idc-kpi strong{display:block;color:var(--idc-ink);font-size:1.45rem;line-height:1.1;margin-top:7px}.idc-kpi small{display:block;color:#93a0b3;font-size:.68rem;margin-top:5px}.idc-filters{padding:16px;margin-bottom:15px}.idc-filter-grid{display:grid;grid-template-columns:1.25fr repeat(5,minmax(0,1fr));gap:10px;align-items:end}.idc-field label{display:block;color:#607089;text-transform:uppercase;letter-spacing:.045em;font-size:.65rem;font-weight:800;margin:0 0 5px}.idc-field input,.idc-field select{width:100%;min-height:42px;border:1px solid #dce5ef;border-radius:10px;background:#fff;padding:8px 10px;color:#253853;font-size:.78rem;outline:none}.idc-field input:focus,.idc-field select:focus{border-color:#5aa4df;box-shadow:0 0 0 3px rgba(23,105,170,.11)}.idc-filter-actions{display:flex;gap:8px;align-items:center;margin-top:11px;flex-wrap:wrap}.idc-btn{border:1px solid #d6e1ed;border-radius:10px;background:#fff;color:#244361;padding:9px 13px;font-size:.74rem;font-weight:800;cursor:pointer;min-height:39px}.idc-btn.primary{border-color:var(--idc-blue);background:var(--idc-blue);color:#fff}.idc-btn.soft{background:#edf6ff;color:#1769aa;border-color:#d4e9fb}.idc-btn.danger{color:#b6424a;background:#fff5f5;border-color:#f2d4d7}.idc-btn:disabled{opacity:.5;cursor:not-allowed}.idc-tabs{display:flex;gap:7px;align-items:center;overflow:auto;padding:5px;background:#eaf1f8;border:1px solid #dbe5ef;border-radius:14px;margin-bottom:14px}.idc-tab{border:0;background:transparent;color:#5c6c82;border-radius:10px;padding:11px 15px;font-size:.76rem;font-weight:800;white-space:nowrap;cursor:pointer;display:flex;gap:8px;align-items:center}.idc-tab.active{background:#fff;color:#1769aa;box-shadow:0 4px 12px rgba(23,105,170,.12)}.idc-tab .badge{border-radius:99px;padding:2px 7px;background:#e5eef8;color:#47627e;font-size:.64rem}.idc-tab.active .badge{background:#e1f0ff;color:#1769aa}.idc-table-card{overflow:hidden}.idc-table-head{padding:15px 17px;display:flex;justify-content:space-between;gap:12px;align-items:center;border-bottom:1px solid var(--idc-line)}.idc-table-head h2{font-size:1rem;margin:0;font-weight:850}.idc-table-head p{font-size:.72rem;color:var(--idc-muted);margin:4px 0 0}.idc-table-wrap{overflow:auto}.idc-table{width:100%;border-collapse:collapse;min-width:990px}.idc-table th{background:#f7f9fc;color:#64758a;text-transform:uppercase;letter-spacing:.045em;font-size:.63rem;font-weight:850;padding:11px 13px;text-align:left;white-space:nowrap;border-bottom:1px solid var(--idc-line)}.idc-table td{padding:12px 13px;border-bottom:1px solid #edf1f6;color:#30435e;font-size:.76rem;vertical-align:middle}.idc-table tbody tr:hover{background:#fbfdff}.idc-name{font-weight:800;color:#1a2e4d}.idc-sub{color:#8a98aa;font-size:.68rem;margin-top:3px}.idc-status{display:inline-flex;align-items:center;gap:5px;border-radius:99px;padding:5px 8px;font-size:.64rem;font-weight:800;white-space:nowrap}.idc-status.awaiting{background:#fff6e6;color:#a36c0f}.idc-status.generated{background:#e6f8f0;color:#147a5d}.idc-status.covered{background:#edf5ff;color:#2367a8}.idc-action-group{display:flex;gap:6px;flex-wrap:wrap}.idc-empty{padding:45px 20px;text-align:center;color:#8391a4}.idc-empty i{font-size:1.6rem;color:#a9b6c5;display:block;margin-bottom:8px}.idc-empty strong{display:block;color:#53647d;font-size:.84rem}.idc-empty span{font-size:.72rem;display:block;margin-top:4px}.idc-footer{padding:12px 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid var(--idc-line);flex-wrap:wrap}.idc-footer small{color:#7b8aa0;font-size:.7rem}.idc-pages{display:flex;gap:5px;align-items:center}.idc-pages button{min-width:31px;height:31px;border:1px solid #dce5ef;background:#fff;color:#49617b;border-radius:8px;font-size:.7rem;font-weight:800;cursor:pointer}.idc-pages button.active{background:var(--idc-blue);border-color:var(--idc-blue);color:#fff}.idc-pages button:disabled{opacity:.4;cursor:not-allowed}.idc-overlay{position:fixed;inset:0;background:rgba(10,25,45,.55);z-index:1050;display:none;align-items:center;justify-content:center;padding:18px}.idc-overlay.open{display:flex}.idc-modal{width:min(1120px,100%);max-height:calc(100vh - 36px);overflow:hidden;background:#fff;border-radius:18px;box-shadow:0 22px 60px rgba(0,0,0,.25);display:grid;grid-template-columns:minmax(240px,.75fr) minmax(420px,1.25fr)}.idc-modal-head{padding:17px 18px;border-bottom:1px solid var(--idc-line);display:flex;align-items:center;justify-content:space-between;gap:10px}.idc-modal-head h3{font-size:1rem;margin:0}.idc-close{border:0;background:#f1f5f9;color:#52637a;border-radius:8px;width:33px;height:33px;cursor:pointer}.idc-modal-side{overflow:auto;border-right:1px solid var(--idc-line)}.idc-preview-info{padding:17px 18px}.idc-info-row{display:flex;justify-content:space-between;gap:15px;border-bottom:1px dashed #e8edf3;padding:10px 0;font-size:.75rem}.idc-info-row span{color:#7f8da2}.idc-info-row strong{text-align:right;color:#293c57;max-width:65%;overflow-wrap:anywhere}.idc-frame-wrap{min-height:560px;background:#eff4f9;display:flex;align-items:center;justify-content:center;padding:14px}.idc-frame-wrap iframe{border:0;width:100%;height:calc(100vh - 150px);min-height:530px;background:#fff;border-radius:10px}.idc-toast{position:fixed;right:20px;bottom:20px;z-index:1200;display:none;max-width:360px;padding:12px 15px;border-radius:10px;background:#18324f;color:#fff;font-size:.75rem;box-shadow:0 10px 25px rgba(0,0,0,.16)}.idc-toast.show{display:block}.idc-toast.error{background:#b5424e}.idc-loader{display:inline-flex;align-items:center;gap:7px}.idc-loader:before{content:"";width:13px;height:13px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:idcSpin .7s linear infinite}@keyframes idcSpin{to{transform:rotate(360deg)}}@media(max-width:1100px){.idc-summary{grid-template-columns:repeat(3,1fr)}.idc-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:680px){.idc-page{margin:-4px -4px 18px;padding-top:9px}.idc-shell{padding:0 10px}.idc-hero{padding:19px 17px;border-radius:17px}.idc-hero-main{display:block}.idc-hero h1{font-size:1.35rem}.idc-live{margin-top:14px}.idc-summary{grid-template-columns:repeat(2,1fr);gap:8px}.idc-kpi{padding:12px}.idc-kpi strong{font-size:1.2rem}.idc-filter-grid{grid-template-columns:1fr 1fr}.idc-filter-grid .wide{grid-column:span 2}.idc-tabs{margin-left:-2px;margin-right:-2px}.idc-table-head{display:block}.idc-table-head .idc-filter-actions{margin-top:10px}.idc-modal{display:block;max-height:calc(100vh - 20px);overflow:auto}.idc-modal-side{border-right:0;border-bottom:1px solid var(--idc-line);max-height:320px}.idc-frame-wrap{min-height:430px;padding:10px}.idc-frame-wrap iframe{height:520px;min-height:420px}.idc-footer{align-items:flex-start;flex-direction:column}.idc-action-group .idc-btn{min-height:35px;padding:7px 9px;font-size:.67rem}}
    /* Keep the hero readable against portal-wide heading and button rules. */
    .idc-hero{color:#fff!important;background:linear-gradient(135deg,#0b365f 0%,#126fa8 58%,#168eae 100%);border:1px solid rgba(255,255,255,.14);isolation:isolate}
    .idc-editor-panel{margin:0 18px 16px;border:1px solid #dce8f2;border-radius:13px;background:#f8fbfe;padding:13px}.idc-editor-help{margin:7px 0 11px;color:#71869a;font-size:.72rem;line-height:1.45}.idc-editor-panel form{display:grid;gap:9px}.idc-editor-panel label{display:grid;gap:5px;color:#58708a;font-size:.68rem;font-weight:800}.idc-editor-panel input[type=file],.idc-editor-panel textarea{width:100%;border:1px solid #d8e4ee;border-radius:9px;background:#fff;padding:8px;color:#314a65;font-size:.76rem}.idc-editor-panel textarea{resize:vertical;min-height:76px}.idc-editor-panel .idc-btn{justify-self:start}.idc-media-warning{display:flex;align-items:flex-start;gap:7px;margin:0 0 12px;padding:9px 10px;border-radius:9px;background:#fff7e6;color:#9b6814;font-size:.7rem;line-height:1.4}.idc-media-ready{background:#eaf8f1;color:#177856}.idc-issue-note{margin:0 0 12px;padding:10px;border-radius:9px;background:#fff0f0;color:#a03f47;font-size:.7rem;line-height:1.45}.idc-btn.disabled-action{opacity:.56;cursor:not-allowed}.idc-issue-description{max-width:340px;white-space:normal;line-height:1.35}
    .idc-hero h1{color:#fff!important}
    .idc-hero p{color:#e7f6ff!important}
    .idc-eyebrow{color:#d9f2ff!important}
    .idc-live{color:#fff!important;background:rgba(4,31,59,.32);border:1px solid rgba(255,255,255,.28)}
    .idc-table-wrap{position:relative;min-height:180px}
    .idc-table-busy{position:absolute;inset:0;z-index:3;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:6px;background:rgba(255,255,255,.78);backdrop-filter:blur(2px);color:#2a5276;text-align:center}
    .idc-table-busy[hidden]{display:none}
    .idc-table-busy strong{font-size:.8rem}.idc-table-busy small{font-size:.68rem;color:#8292a5}
    .idc-upload-panel{padding:0;overflow:hidden;background:#f8fbfe;border-color:#cfe0ee;box-shadow:0 10px 24px rgba(28,75,115,.08)}
    .idc-upload-panel .idc-detail-section-title{display:flex;align-items:center;gap:8px;padding:13px 16px;margin:0;background:linear-gradient(110deg,#123b67,#1769aa);color:#fff;font-size:.78rem}
    .idc-upload-panel .idc-detail-section-title i{display:grid;place-items:center;width:27px;height:27px;border-radius:8px;background:rgba(255,255,255,.16);color:#dff4ff}
    .idc-upload-panel .idc-panel-badge{margin-left:auto;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.12);color:#fff}
    .idc-upload-panel .idc-editor-help{margin:13px 16px 11px;color:#607991}
    .idc-upload-panel form{padding:0 16px 16px}
    .idc-upload-panel .idc-upload-note{background:#fff;border-color:#d8e7f1}
    .idc-media-toggle-bottom{width:calc(100% - 36px);justify-content:center;margin:0 18px 16px;box-shadow:0 5px 12px rgba(23,105,170,.1)}
    .idc-media-status{display:flex;align-items:flex-start;gap:8px;margin:0 16px 12px;padding:10px 12px;border:1px solid #d8e7f1;border-radius:10px;background:#fff;color:#58708a;font-size:.7rem;line-height:1.4}.idc-media-status i{margin-top:2px;color:#2478ad}.idc-media-status.working{background:#eef7ff;color:#21658f}.idc-media-status.success{background:#edf9f3;border-color:#cdebdc;color:#167153}.idc-media-status.error{background:#fff2f2;border-color:#f0d2d5;color:#a33e47}
    .idc-camera-action{width:100%;justify-content:center;margin-top:8px;min-height:40px}.idc-camera-action i{color:#1769aa}
    .idc-upload-save{display:none!important}
    .idc-camera-overlay{position:fixed;inset:0;z-index:1300;display:none;align-items:center;justify-content:center;padding:14px;background:rgba(8,24,42,.72)}.idc-camera-overlay.open{display:flex}.idc-camera-dialog{width:min(520px,100%);overflow:hidden;border-radius:18px;background:#fff;box-shadow:0 24px 70px rgba(0,0,0,.35)}.idc-camera-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-bottom:1px solid #e2ebf3}.idc-camera-head strong{color:#1c3b59;font-size:.88rem}.idc-camera-head small{display:block;margin-top:3px;color:#7c8ea0;font-size:.68rem}.idc-camera-stage{padding:12px;background:#0d2033}.idc-camera-video{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:11px;background:#061421}.idc-camera-actions{display:flex;gap:8px;padding:12px 14px}.idc-camera-actions .idc-btn{flex:1;justify-content:center}
    .idc-camera-actions .idc-btn.primary{background:#1769aa!important;color:#fff!important;border-color:#1769aa!important;text-shadow:none}.idc-camera-actions .idc-btn.primary:hover{background:#125887!important;border-color:#125887!important;color:#fff!important}
    .idc-camera-actions .idc-btn{min-width:0}
    @media(max-width:680px){.idc-camera-actions{flex-wrap:wrap}.idc-camera-actions .idc-btn.primary{flex-basis:100%}}
    @media(max-width:680px){
        .idc-page{overflow-x:hidden}.idc-shell{padding:0 9px}.idc-hero{padding:17px 15px}.idc-summary{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.idc-filter-grid{grid-template-columns:1fr}.idc-filter-grid .wide{grid-column:auto}.idc-filter-actions{display:grid;grid-template-columns:1fr 1fr}.idc-filter-actions .idc-btn{width:100%;justify-content:center}.idc-tabs{padding:4px}.idc-tab{flex:1;justify-content:center;padding:10px 8px;font-size:.7rem}.idc-modal{width:100%;max-height:calc(100dvh - 16px);border-radius:14px}.idc-details-modal .idc-modal-side{max-height:calc(100dvh - 16px);overflow-y:auto}.idc-modal-head{padding:12px 13px;position:sticky;top:0;z-index:2;background:#fff}.idc-modal-head h3{font-size:.92rem}.idc-preview-info{padding:12px}.idc-editor-panel{margin:0 8px 10px;border-radius:12px}.idc-upload-panel .idc-detail-section-title{padding:12px;align-items:flex-start;flex-wrap:wrap}.idc-upload-panel .idc-panel-badge{width:100%;margin:2px 0 0 35px;text-align:left}.idc-upload-panel .idc-editor-help{margin:11px 12px}.idc-upload-panel form{padding:0 10px 12px}.idc-upload-grid{grid-template-columns:1fr}.idc-upload-card{padding:10px}.idc-dropzone{min-height:128px}.idc-signature-canvas{min-height:150px}.idc-media-status{margin:0 10px 10px;font-size:.68rem}.idc-media-toggle-bottom{width:calc(100% - 16px);margin:0 8px 12px;min-height:44px}.idc-modal-footer{padding:10px 12px}.idc-modal-footer .idc-btn{width:100%;justify-content:center}.idc-frame-wrap{min-height:360px}.idc-frame-wrap iframe{height:58dvh;min-height:330px}.idc-table-wrap{-webkit-overflow-scrolling:touch}.idc-table{min-width:760px}}
    @media(max-width:680px){.idc-table-wrap{overflow:visible}.idc-table{display:block;min-width:0}.idc-table thead{display:none}.idc-table tbody{display:grid;gap:10px}.idc-table tbody tr{display:grid;grid-template-columns:1fr;background:#fff;border:1px solid #dce8f1;border-radius:13px;overflow:hidden;box-shadow:0 5px 15px rgba(28,75,115,.06)}.idc-table tbody td{display:grid;grid-template-columns:88px minmax(0,1fr);gap:8px;align-items:start;padding:10px 12px;border-bottom:1px solid #edf2f6}.idc-table tbody td::before{color:#8292a5;font-size:.61rem;font-weight:850;text-transform:uppercase;letter-spacing:.04em}.idc-table tbody td:nth-child(2)::before{content:'Student'}.idc-table tbody td:nth-child(3)::before{content:'Academic'}.idc-table tbody td:nth-child(4)::before{content:'Session'}.idc-table tbody td:nth-child(5)::before{content:'Eligibility'}.idc-table tbody td:nth-child(6)::before{content:'Status'}.idc-table tbody td:first-child{display:none}.idc-table tbody td:last-child{display:block;border-bottom:0}.idc-table tbody td:last-child::before{content:'Actions';display:block;margin-bottom:7px}.idc-table tbody td[colspan]{display:block;padding:22px 12px}.idc-action-group{display:grid;grid-template-columns:1fr 1fr}.idc-action-group .idc-btn{width:100%;justify-content:center}.idc-camera-dialog{border-radius:14px}.idc-camera-actions{padding:10px}.idc-camera-actions .idc-btn{min-height:44px}}
    @media(max-width:390px){.idc-summary{grid-template-columns:1fr}.idc-kpi{display:flex;align-items:center;justify-content:space-between;gap:10px}.idc-kpi strong{margin-top:0}.idc-filter-actions{grid-template-columns:1fr}.idc-hero h1{font-size:1.22rem}.idc-hero p{font-size:.76rem}}
    .idc-busy-spinner{width:28px;height:28px;border:3px solid #d5e5f3;border-top-color:var(--idc-blue);border-radius:50%;animation:idcSpin .7s linear infinite}
    .idc-tabs.is-loading{pointer-events:none;opacity:.72}.idc-tab.is-loading{color:var(--idc-blue)}.idc-tab.is-loading:after{content:"";width:12px;height:12px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:idcSpin .7s linear infinite}
    .idc-modal-kicker{display:block;color:#71869a;font-size:.62rem;font-weight:850;letter-spacing:.1em;text-transform:uppercase;margin-bottom:4px}.idc-modal-footer{display:flex;justify-content:flex-end;padding:0 18px 17px}.idc-details-modal{width:min(620px,100%);display:block}.idc-details-modal .idc-modal-side{border:0}.idc-details-modal .idc-preview-info{padding-top:5px}.idc-details-modal .idc-info-row{padding:12px 0}
    .idc-profile-hero{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px;border:1px solid #dce8f2;border-radius:14px;background:linear-gradient(135deg,#f6fbff,#eef6fc);margin-bottom:16px}.idc-profile-identity{display:flex;align-items:center;gap:13px;min-width:0}.idc-profile-avatar{width:76px;height:92px;object-fit:cover;border-radius:12px;border:3px solid #fff;box-shadow:0 5px 15px rgba(28,75,115,.16);background:#e6eef5}.idc-profile-identity h4{margin:2px 0 3px;color:#173b5d;font-size:1rem;line-height:1.2;overflow-wrap:anywhere}.idc-profile-identity p{margin:0 0 8px;color:#58728b;font-size:.73rem;font-weight:800;letter-spacing:.04em}.idc-profile-status{display:inline-flex;align-items:center;gap:5px;color:#147a5d;background:#e5f7ef;border-radius:999px;padding:5px 8px;font-size:.62rem;font-weight:800;white-space:nowrap}.idc-signature-box{width:150px;min-height:74px;padding:9px 10px;border:1px solid #d9e4ed;border-radius:10px;background:#fff;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:5px}.idc-signature-box>span{align-self:flex-start;color:#8191a1;text-transform:uppercase;letter-spacing:.08em;font-size:.58rem;font-weight:850}.idc-signature-image{max-width:128px;max-height:42px;object-fit:contain}.idc-signature-missing{color:#a3afbb;font-size:.68rem;font-weight:700}.idc-detail-section{border:1px solid #e4ebf2;border-radius:13px;overflow:hidden;background:#fff}.idc-detail-section-title{display:flex;align-items:center;gap:8px;padding:11px 13px;background:#f7fafc;border-bottom:1px solid #e4ebf2;color:#49657e;font-size:.68rem;font-weight:850;text-transform:uppercase;letter-spacing:.06em}.idc-detail-section-title i{color:var(--idc-blue)}.idc-detail-grid{padding:0 13px}.idc-detail-grid .idc-info-row{padding:11px 0}.idc-generated-modal{width:min(920px,100%);max-height:calc(100vh - 36px);display:flex;flex-direction:column}.idc-generated-body{min-height:0;overflow:auto;padding:12px 16px 0;background:#f3f7fb}.idc-generated-note{margin:0 0 10px;padding:10px 12px;border:1px solid #d8e8f4;border-radius:10px;background:#fff;color:#49627b;font-size:.74rem;line-height:1.45}.idc-generated-body .idc-frame-wrap{height:min(68vh,700px);min-height:430px;padding:12px;border:1px solid #dce7f1;border-radius:12px;position:relative}.idc-generated-body .idc-frame-wrap iframe{height:100%;min-height:400px}.idc-card-loading{position:absolute;inset:12px;z-index:2;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:8px;background:#f8fbfe;color:#45627f;font-size:.74rem}.idc-card-loading[hidden]{display:none}.idc-generated-footer{align-items:center;justify-content:space-between;gap:10px;padding-top:14px}.idc-generated-footer .idc-btn{display:inline-flex;align-items:center;text-decoration:none}.idc-generated-footer #idcGeneratedOpen{background:#edf6ff!important;color:#1769aa!important;border-color:#d4e9fb!important}.idc-generated-footer #idcGeneratedContinue{background:var(--idc-blue)!important;color:#fff!important;border-color:var(--idc-blue)!important}.idc-generated-modal .idc-close{background:#eef4f9!important;color:#244361!important;border-color:#d7e4ef!important}.idc-generated-nav,.idc-generated-actions{display:flex;align-items:center;gap:8px}.idc-generated-nav span{min-width:82px;text-align:center;color:#60758b;font-size:.72rem;font-weight:800}.idc-generated-nav .idc-btn{min-width:34px;padding:8px 10px}
    @media(max-width:680px){.idc-details-modal{width:100%}.idc-table-busy{position:fixed;inset:0;z-index:1060}}
    @media(max-width:680px){.idc-profile-hero{align-items:stretch;flex-direction:column;padding:13px;gap:11px}.idc-profile-identity{align-items:flex-start}.idc-profile-avatar{width:66px;height:82px}.idc-signature-box{width:100%;min-height:68px;align-items:flex-start}.idc-signature-image{align-self:center}.idc-generated-modal{max-height:calc(100vh - 20px)}.idc-generated-body{padding:10px 10px 0}.idc-generated-body .idc-frame-wrap{height:62vh;min-height:360px;padding:7px}.idc-generated-body .idc-frame-wrap iframe{min-height:340px}.idc-generated-footer{align-items:stretch;flex-direction:column}.idc-generated-nav,.idc-generated-actions{width:100%;justify-content:center}.idc-generated-actions .idc-btn{justify-content:center;flex:1}.idc-generated-footer .idc-btn{width:auto}}
    /* Keep details scrolling inside the dialog and prevent the page behind it from moving. */
    .idc-modal-open{overflow:hidden!important;overscroll-behavior:none}
    .idc-overlay.open{overflow:hidden;overscroll-behavior:contain;touch-action:none}
    .idc-details-modal{max-height:calc(100vh - 36px);overflow:hidden}
    .idc-details-modal .idc-modal-side{min-height:0;max-height:calc(100vh - 36px);overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;touch-action:pan-y}
    @media(max-width:680px){.idc-details-modal{max-height:calc(100vh - 20px);overflow:hidden}.idc-details-modal .idc-modal-side{max-height:calc(100vh - 20px);overflow-y:auto}}
    /* Modern document upload cards */
    .idc-upload-panel{background:linear-gradient(145deg,#f8fbff,#f2f7fc);border-color:#d6e5f1;padding:16px}
    .idc-upload-panel .idc-detail-section-title{background:transparent;border:0;padding:0;color:#183f61;font-size:.74rem;letter-spacing:.035em}
    .idc-panel-badge{margin-left:auto;border-radius:999px;padding:5px 8px;background:#e6f5ee;color:#167b5d;font-size:.58rem;letter-spacing:.02em;text-transform:none;white-space:nowrap}
    .idc-upload-panel .idc-editor-help{margin:8px 0 14px;color:#607b93}
    .idc-upload-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
    .idc-upload-card{min-width:0;padding:11px;border:1px solid #dbe7f0;border-radius:13px;background:#fff;box-shadow:0 4px 13px rgba(28,75,115,.045)}
    .idc-upload-card-head{display:flex;align-items:center;gap:8px;margin-bottom:9px}.idc-upload-card-head strong{display:block;color:#294863;font-size:.72rem}.idc-upload-card-head small{display:block;color:#8a9aaa;font-size:.61rem;margin-top:2px}
    .idc-upload-icon{width:29px;height:29px;display:inline-flex;align-items:center;justify-content:center;border-radius:9px;background:#e6f3ff;color:#1975b5;font-size:.75rem;flex:0 0 auto}.idc-upload-icon.signature{background:#f0ebff;color:#7156be}
    .idc-dropzone{width:100%;min-height:134px;padding:11px 8px;border:1.5px dashed #b9d2e5;border-radius:11px;background:#f8fbfe;color:#52708a;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:4px;cursor:pointer;transition:border-color .18s,background .18s,transform .18s;appearance:none}.idc-dropzone:hover,.idc-dropzone:focus-visible,.idc-dropzone.is-dragging{border-color:#2589c7;background:#eef8ff;outline:0;transform:translateY(-1px)}
    .idc-upload-preview{width:54px;height:54px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#e8f3fa;color:#3986b3;font-size:1.15rem;overflow:hidden;margin-bottom:2px}.idc-upload-preview.signature{background:#f1edfc;color:#806bc1}.idc-upload-preview img{width:100%;height:100%;object-fit:cover}.idc-drop-title{font-size:.7rem;font-weight:850;color:#2c5a78}.idc-drop-hint{font-size:.62rem;color:#8a9baa}.idc-file-name{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#6f8598;font-size:.59rem;margin-top:3px}
    .idc-upload-note{display:flex;align-items:flex-start;gap:7px;margin:11px 0 12px;padding:9px 10px;border:1px solid #dbe8f2;border-radius:9px;background:#edf7fd;color:#5c7890;font-size:.64rem;line-height:1.4}.idc-upload-note i{color:#3988b4;margin-top:1px}.idc-upload-save{display:inline-flex;align-items:center;gap:7px}
    .idc-signature-canvas-wrap{position:relative;border:1.5px dashed #b9d2e5;border-radius:11px;background:linear-gradient(180deg,#fff,#f8fbfe);overflow:hidden}.idc-signature-canvas{display:block;width:100%;height:auto;min-height:126px;touch-action:none;cursor:crosshair}.idc-signature-toolbar{display:flex;justify-content:flex-end;gap:6px;padding:7px 8px;border-top:1px solid #e1ebf3;background:#f8fbfe}.idc-photo-processing{margin-top:7px;display:flex;align-items:center;gap:6px;color:#2478ad;font-size:.62rem}.idc-photo-processing.error{color:#b5424e}.idc-photo-processing.success{color:#167b5d}.idc-media-preview-image{width:100%;height:100%;object-fit:cover}.idc-media-toggle-bottom{display:flex;margin:0 18px 16px}
    @media(max-width:680px){.idc-upload-grid{grid-template-columns:1fr}.idc-panel-badge{font-size:.55rem}.idc-upload-card{padding:10px}.idc-dropzone{min-height:116px}}
</style>

@php
    $isIdCardAdmin = strtoupper((string) session('accType')) === 'ADMIN';
    $canIssueIdCards = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'idcard');
    $canCollectIdCards = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'collect');
    $canResetIdCards = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'update');
    $canViewInventory = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'inventory');
    $canCreateInventoryItem = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'inventory_item_create');
    $canCreateInventoryDamage = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'inventory_damage_create');
    $canCancelInventory = $isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'inventory_cancel');
@endphp
<link rel="stylesheet" href="{{ asset('css/id-card-centre.css') }}?v={{ filemtime(public_path('css/id-card-centre.css')) }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<header class="icc-heading">
    <div><span class="icc-eyebrow">UNIVERSITY OF MAIDUGURI</span><h1>ID card centre</h1><p>Review records, prepare identity cards and keep track of cards generated.</p></div>
    <div class="icc-heading-icon" aria-hidden="true"><i class="fas fa-id-card"></i></div>
</header>
<nav class="icc-switch" role="tablist" aria-label="Choose ID card type">
    <button class="active" type="button" role="tab" aria-selected="true" aria-controls="studentIdCardApp" id="idcShowStudents"><span class="icc-tab-icon"><i class="fas fa-user-graduate"></i></span><span class="icc-tab-copy"><strong>Students</strong><small>Student identity cards</small></span><span class="icc-tab-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span></button>
    <button type="button" role="tab" aria-selected="false" aria-controls="staffCardCentre" id="idcShowStaff"><span class="icc-tab-icon"><i class="fas fa-user-tie"></i></span><span class="icc-tab-copy"><strong>Staff</strong><small>Staff identity cards</small></span><span class="icc-tab-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span></button>
    @if ($canViewInventory)<button type="button" role="tab" aria-selected="false" aria-controls="idCardInventory" id="idcShowInventory"><span class="icc-tab-icon"><i class="fas fa-boxes-stacked"></i></span><span class="icc-tab-copy"><strong>Inventory</strong><small>Card stock and damage</small></span><span class="icc-tab-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span></button>@endif
</nav>
<div class="idc-page" id="studentIdCardApp" data-csrf-token="{{ csrf_token() }}" data-can-issue="{{ $canIssueIdCards ? '1' : '0' }}" data-can-collect="{{ $canCollectIdCards ? '1' : '0' }}" data-can-reset="{{ $canResetIdCards ? '1' : '0' }}" data-can-verify="{{ \App\Support\PortalPermission::allows('/student id card', 'verify') ? '1' : '0' }}" data-can-approve="{{ \App\Support\PortalPermission::allows('/student id card', 'approve') ? '1' : '0' }}" data-can-media="{{ ($isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'media')) ? '1' : '0' }}" data-can-mark-issue="{{ ($isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'issue')) ? '1' : '0' }}" data-can-resolve-issue="{{ ($isIdCardAdmin || \App\Support\PortalPermission::allows('/student id card', 'resolve_issue')) ? '1' : '0' }}" data-data-url="{{ route('student-id-card.data') }}" data-options-url="{{ route('student-id-card.options') }}" data-preview-url="{{ url('/student-id-card/preview') }}" data-media-url="{{ route('student-id-card.media') }}" data-media-preview-url="{{ route('student-id-card.media') }}" data-issue-url="{{ route('student-id-card.issue') }}" data-issues-url="{{ route('student-id-card.issues') }}" data-resolve-issue-url="{{ route('student-id-card.issue.resolve') }}" data-generate-url="{{ route('student-id-card.generate') }}" data-bulk-url="{{ route('student-id-card.generate-bulk') }}" data-collect-url="{{ route('student-id-card.collect') }}" data-collect-bulk-url="{{ route('student-id-card.collect-bulk') }}" data-reset-url="{{ route('student-id-card.reset') }}" data-verify-url="{{ url('/student-id-card/review/verify') }}" data-approve-url="{{ url('/student-id-card/review/approve') }}">
    <div class="idc-shell">
        <section class="idc-hero">
            <div class="idc-hero-main">
                <div>
                    <h2>Student cards</h2>
                    <p>Paid ID cards and new students covered by current-session school fees.</p>
                </div>
                <span class="idc-live"><i></i><span id="idcLiveText">Ready</span></span>
            </div>
        </section>

        <section class="idc-summary" aria-label="ID card summary">
            <article class="idc-card idc-kpi" role="button" tabindex="0" data-idc-summary-status="all"><span class="idc-kpi-icon"><i class="fas fa-users"></i></span><div class="idc-kpi-content"><span>Eligible records</span><strong id="idcTotal">—</strong><small>Paid records and current-session coverage</small></div></article>
            <article class="idc-card idc-kpi green" role="button" tabindex="0" data-idc-summary-status="generated"><span class="idc-kpi-icon"><i class="fas fa-id-card"></i></span><div class="idc-kpi-content"><span>Generated</span><strong id="idcGenerated">—</strong><small>Cards marked as issued</small></div></article>
            <article class="idc-card idc-kpi amber" role="button" tabindex="0" data-idc-summary-status="awaiting"><span class="idc-kpi-icon"><i class="far fa-clock"></i></span><div class="idc-kpi-content"><span>Awaiting generation</span><strong id="idcAwaiting">—</strong><small>Ready for review and issue</small></div></article>
            <article class="idc-card idc-kpi purple" role="button" tabindex="0" data-idc-summary-status="all"><span class="idc-kpi-icon"><i class="fas fa-receipt"></i></span><div class="idc-kpi-content"><span>Paid ID cards</span><strong id="idcPaid">—</strong><small>Confirmed ID-card payments</small></div></article>
            <article class="idc-card idc-kpi slate" role="button" tabindex="0" data-idc-summary-status="all"><span class="idc-kpi-icon"><i class="fas fa-graduation-cap"></i></span><div class="idc-kpi-content"><span>Current-session coverage</span><strong id="idcCovered">—</strong><small>New students covered by school fees</small></div></article>
            <article class="idc-card idc-kpi blue" role="button" tabindex="0" data-idc-summary-status="verified"><span class="idc-kpi-icon"><i class="fas fa-check-double"></i></span><div class="idc-kpi-content"><span>Verified</span><strong id="idcVerifiedSummary">—</strong><small>Documents checked</small></div></article>
            <article class="idc-card idc-kpi green" role="button" tabindex="0" data-idc-summary-status="approved"><span class="idc-kpi-icon"><i class="fas fa-stamp"></i></span><div class="idc-kpi-content"><span>Approved</span><strong id="idcApprovedSummary">—</strong><small>Ready for production</small></div></article>
            <article class="idc-card idc-kpi red" role="button" tabindex="0" data-idc-summary-status="rejected"><span class="idc-kpi-icon"><i class="fas fa-rotate-left"></i></span><div class="idc-kpi-content"><span>Returned</span><strong id="idcRejectedSummary">—</strong><small>Needs correction</small></div></article>
        </section>

        <section class="idc-card idc-filters">
            <div class="idc-filter-grid">
                <div class="idc-field wide"><label for="idcSearch">Search student</label><input id="idcSearch" type="search" placeholder="Name or ID number"></div>
                <div class="idc-field"><label for="idcSession">Academic session</label><select id="idcSession"><option value="all">All sessions</option>@foreach($idCardSessions as $s)<option value="{{ $s->title }}" {{ $s->title === $idCardCurrentSession ? 'selected' : '' }}>{{ $s->title }}{{ (string)$s->status === '1' ? ' — current' : '' }}</option>@endforeach</select></div>
                <div class="idc-field"><label for="idcFaculty">Faculty / college</label><select id="idcFaculty"><option value="all">All faculties</option>@foreach($idCardFaculties as $f)<option value="{{ $f->code }}">{{ $f->title }}</option>@endforeach</select></div>
                <div class="idc-field"><label for="idcDepartment">Department</label><select id="idcDepartment"><option value="all">All departments</option></select></div>
                <div class="idc-field"><label for="idcProgram">Programme</label><select id="idcProgram"><option value="all">All programmes</option></select></div>
                <div class="idc-field"><label for="idcLevel">Level</label><select id="idcLevel"><option value="all">All levels</option>@foreach([100,200,300,400,500,600,700,800] as $level)<option value="{{ $level }}">{{ $level }}</option>@endforeach</select></div>
            </div>
            <div class="idc-filter-actions"><button class="idc-btn primary" type="button" id="idcApply"><i class="fas fa-filter mr-1"></i> Apply filters</button><button class="idc-btn" type="button" id="idcClear">Clear</button><span id="idcFilterMessage" style="color:#76869b;font-size:.7rem"></span></div>
        </section>

        <nav class="idc-tabs" aria-label="ID card records">
            <button class="idc-tab" type="button" data-status="verified"><i class="fas fa-clipboard-check"></i><span>Verified</span><b class="badge" id="idcVerifiedTab">0</b></button>
            <button class="idc-tab" type="button" data-status="approved"><i class="fas fa-stamp"></i><span>Approved</span><b class="badge" id="idcApprovedTab">0</b></button>
            <button class="idc-tab" type="button" data-status="rejected"><i class="fas fa-rotate-left"></i><span>Rejected</span><b class="badge" id="idcRejectedTab">0</b></button>
            <button class="idc-tab active" type="button" data-status="awaiting"><i class="fas fa-hourglass-half"></i><span>Awaiting verification</span><b class="badge" id="idcAwaitingTab">—</b></button>
            <button class="idc-tab" type="button" data-status="all"><i class="fas fa-layer-group"></i><span>All eligible</span><b class="badge" id="idcAllTab">—</b></button>
            <button class="idc-tab" type="button" data-status="generated"><i class="fas fa-check-circle"></i><span>Generation history</span><b class="badge" id="idcGeneratedTab">—</b></button>
            <button class="idc-tab" type="button" data-status="issues"><i class="fas fa-triangle-exclamation"></i><span>Needs attention</span><b class="badge" id="idcIssuesTab">—</b></button>
            <button class="idc-tab" type="button" data-status="collected"><i class="fas fa-hand-holding-heart"></i><span>Collected</span><b class="badge" id="idcCollectedTab">-</b></button>
        </nav>

        <section class="idc-card idc-table-card">
            <header class="idc-table-head"><div><h2 id="idcTableTitle">Awaiting generation</h2><p id="idcTableSubtitle">Students with a confirmed payment or current-session school-fee coverage.</p></div><div class="idc-filter-actions" style="margin:0"><button type="button" class="idc-btn soft" id="idcBulkGenerate" @if (!$canIssueIdCards) style="display:none" @endif disabled><i class="fas fa-print mr-1"></i> Mark selected generated</button><select class="idc-field" id="idcPerPage" style="min-height:37px;width:auto;padding:5px 9px"><option value="25">25 rows</option><option value="50">50 rows</option><option value="100">100 rows</option></select></div></header>
            <div class="idc-table-wrap"><div class="idc-table-busy" id="idcTableBusy" hidden aria-live="polite"><span class="idc-busy-spinner"></span><strong>Updating records</strong><small>Keeping your current view ready</small></div><table class="idc-table" id="idcTable"><thead><tr><th><input type="checkbox" id="idcSelectAll" aria-label="Select all visible awaiting cards"></th><th>Student</th><th>Academic record</th><th>Session</th><th>Eligibility</th><th>Status</th><th>Actions</th></tr></thead><tbody id="idcRows"><tr><td colspan="7"><div class="idc-empty"><i class="fas fa-spinner fa-spin"></i><strong>Loading ID-card records…</strong></div></td></tr></tbody></table></div>
            <footer class="idc-footer"><small id="idcRange">Loading…</small><div class="idc-pages" id="idcPages"></div></footer>
        </section>
    </div>
</div>

@include('Admin.staff-id-card-centre')
@if ($canViewInventory)
    @include('Admin.id-card-inventory')
@endif

<div class="idc-overlay" id="idcOverlay" role="dialog" aria-modal="true" aria-labelledby="idcModalTitle">
    <div class="idc-modal idc-details-modal"><section class="idc-modal-side"><header class="idc-modal-head"><div><span class="idc-modal-kicker">Student record</span><h3 id="idcModalTitle">Student details</h3></div><button type="button" class="idc-close" id="idcClose" aria-label="Close student details"><i class="fas fa-times"></i></button></header><div class="idc-preview-info" id="idcPreviewInfo"></div><div class="idc-editor-panel idc-upload-panel" id="idcMediaPanel" hidden><div class="idc-detail-section-title"><i class="fas fa-pen-to-square"></i><span>Update card documents</span><span class="idc-panel-badge">Required for printing</span></div><p class="idc-editor-help">Add a clear passport photo and handwritten signature. You can replace either document without changing the other.</p><form id="idcMediaForm" enctype="multipart/form-data"><input type="hidden" name="student_id" id="idcMediaStudent"><div class="idc-upload-grid"><div class="idc-upload-card" data-upload-card="picture"><div class="idc-upload-card-head"><span class="idc-upload-icon"><i class="fas fa-camera"></i></span><span><strong>Profile photo</strong><small>Processed like profile editing</small></span></div><button type="button" class="idc-dropzone" id="idcPictureDrop"><span class="idc-upload-preview" id="idcPicturePreview"><i class="fas fa-cloud-arrow-up"></i></span><span class="idc-drop-title">Choose a photo</span><span class="idc-drop-hint">It will be cleaned and prepared automatically</span><span class="idc-file-name" id="idcPictureName">No file selected</span></button><div class="idc-photo-processing" id="idcPictureStatus" role="status"></div><input type="file" name="picture" id="idcPictureInput" accept="image/jpeg,image/png" hidden></div><div class="idc-upload-card" data-upload-card="signature"><div class="idc-upload-card-head"><span class="idc-upload-icon signature"><i class="fas fa-signature"></i></span><span><strong>Student signature</strong><small>Sign inside the box with a finger or mouse</small></span></div><div class="idc-signature-canvas-wrap"><canvas id="idcSignatureCanvas" class="idc-signature-canvas" width="800" height="300" aria-label="Signature drawing area"></canvas><div class="idc-signature-toolbar"><button type="button" class="idc-btn" id="idcSignatureClear"><i class="fas fa-eraser"></i> Clear</button></div></div><label class="idc-upload-note" style="margin:9px 0 0;cursor:pointer" for="idcSignatureInput"><i class="fas fa-file-arrow-up"></i><span>Or upload a signature image</span></label><input type="file" name="signiture" id="idcSignatureInput" accept="image/jpeg,image/png" hidden><span class="idc-file-name" id="idcSignatureName">Draw a signature or choose an image</span></div></div><div class="idc-upload-note"><i class="fas fa-circle-info"></i><span>Use images under 5 MB. The existing document remains unchanged when its replacement is left empty.</span></div><button class="idc-btn primary idc-upload-save" type="submit" id="idcMediaSave"><i class="fas fa-cloud-arrow-up"></i> Save card documents</button></form></div><div class="idc-editor-panel" id="idcIssuePanel" hidden><div class="idc-detail-section-title"><i class="fas fa-triangle-exclamation"></i><span>Record an ID-card issue</span></div><p class="idc-editor-help">Describe the correction needed. Generation stays blocked until the issue is resolved.</p><form id="idcIssueForm"><input type="hidden" name="student_id" id="idcIssueStudent"><input type="hidden" name="session" id="idcIssueSession"><textarea name="description" id="idcIssueDescription" rows="3" maxlength="2000" placeholder="Example: Replace the photo; it is not clear enough for printing." required></textarea><button class="idc-btn danger" type="submit" id="idcIssueSave"><i class="fas fa-flag"></i> Mark as issue</button></form><button type="button" class="idc-btn soft" id="idcIssueResolve" hidden><i class="fas fa-check"></i> Resolve current issue</button></div><footer class="idc-modal-footer"><button type="button" class="idc-btn primary" data-close-idc><i class="fas fa-check mr-1"></i> Done</button></footer></section></div>
</div>
<div class="idc-overlay" id="idcGeneratedOverlay" role="dialog" aria-modal="true" aria-labelledby="idcGeneratedTitle">
    <div class="idc-modal idc-generated-modal">
        <header class="idc-modal-head"><div><span class="idc-modal-kicker">Generation complete</span><h3 id="idcGeneratedTitle">ID card ready</h3></div><button type="button" class="idc-close" id="idcGeneratedClose" aria-label="Close generated card"><i class="fas fa-times"></i></button></header>
        <div class="idc-generated-body"><div class="idc-generated-note" id="idcGeneratedNote">The card has been generated successfully.</div><div class="idc-frame-wrap"><div class="idc-card-loading" id="idcGeneratedLoading"><span class="idc-busy-spinner"></span><strong>Preparing the generated card…</strong></div><iframe id="idcGeneratedFrame" title="Generated student ID card"></iframe></div></div>
        <footer class="idc-modal-footer idc-generated-footer"><div class="idc-generated-nav"><button type="button" class="idc-btn" id="idcGeneratedPrev" aria-label="Previous generated card"><i class="fas fa-chevron-left"></i></button><span id="idcGeneratedCount">Card 1 of 1</span><button type="button" class="idc-btn" id="idcGeneratedNext" aria-label="Next generated card"><i class="fas fa-chevron-right"></i></button></div><div class="idc-generated-actions"><a class="idc-btn soft" id="idcGeneratedOpen" href="#" target="_blank" rel="noopener"><i class="fas fa-external-link-alt mr-1"></i> Open in new tab</a><button type="button" class="idc-btn primary" id="idcGeneratedContinue"><i class="fas fa-list mr-1"></i> Continue to list</button></div></footer>
    </div>
</div>
<div class="idc-toast" id="idcToast" role="status"></div>

<script>
(() => {
    const app = document.getElementById('studentIdCardApp');
    if (!app) return;
    app.dataset.collectUrl = '{{ route('student-id-card.collect') }}';
    app.dataset.collectBulkUrl = '{{ route('student-id-card.collect-bulk') }}';
    const $ = id => document.getElementById(id);
    const state = {status:'awaiting', page:1, perPage:25, loading:false, rows:[], lastPage:1, request:0, controller:null};
    const esc = value => String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));
    const params = () => { const p = new URLSearchParams({status:state.status,page:state.page,per_page:state.perPage}); ['search','session','faculty','department','program','level'].forEach(k => { const el = $(k === 'search' ? 'idcSearch' : 'idc'+k.charAt(0).toUpperCase()+k.slice(1)); if (el && el.value && el.value !== 'all') p.set(k,el.value); }); return p; };
    const toast = (message, error=false) => { const el=$('idcToast'); el.textContent=message; el.className='idc-toast show'+(error?' error':''); clearTimeout(toast.timer); toast.timer=setTimeout(()=>el.className='idc-toast',4200); };
    const confirmAction = async (title, text, confirmButtonText = 'Continue') => {
        if (window.Swal?.fire) {
            const result = await window.Swal.fire({title, text, icon:'question', showCancelButton:true, reverseButtons:true, focusCancel:true, confirmButtonText, cancelButtonText:'Cancel', confirmButtonColor:'#0879b4', cancelButtonColor:'#64748b', customClass:{popup:'idc-swal-popup'}});
            return result.isConfirmed;
        }
        if (window.swal) return Boolean(await window.swal({title, text, icon:'warning', buttons:{cancel:'Cancel',confirm:{text:confirmButtonText, value:true}}, dangerMode:true}));
        return window.confirm(text || title);
    };
    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || app.dataset.csrfToken || '';
    const setLoading = value => { state.loading=value; $('idcLiveText').textContent=value?'Updating records…':'Updated just now'; $('idcApply').disabled=value; $('idcClear').disabled=value; $('idcPerPage').disabled=value; $('idcBulkGenerate').disabled=value; $('idcSelectAll').disabled=value; $('idcTableBusy').hidden=!value; $('idcTable').setAttribute('aria-busy',value?'true':'false'); if(value)$('idcRange').textContent='Loading the selected records…'; app.querySelector('.idc-tabs')?.classList.toggle('is-loading',value); app.querySelectorAll('.idc-tab[data-status]').forEach(tab=>tab.classList.toggle('is-loading',value&&tab.classList.contains('active'))); document.querySelectorAll('#idcPages button').forEach(button=>button.disabled=value); };
    const updateSummary = summary => { $('idcTotal').textContent=summary.total ?? 0; $('idcGenerated').textContent=summary.generated ?? 0; $('idcAwaiting').textContent=summary.awaiting ?? 0; $('idcPaid').textContent=summary.paid ?? 0; $('idcCovered').textContent=summary.school_fee_covered ?? 0; $('idcAwaitingTab').textContent=summary.verification_pending ?? 0; $('idcAllTab').textContent=summary.total ?? 0; $('idcGeneratedTab').textContent=summary.ready_for_collection ?? summary.generated ?? 0; $('idcIssuesTab').textContent=summary.issues ?? 0; if($('idcCollectedTab'))$('idcCollectedTab').textContent=summary.collected ?? 0; if($('idcCollected'))$('idcCollected').textContent=summary.collected ?? 0; ['verified','approved','rejected'].forEach(stage => { const target=$('idc'+stage.charAt(0).toUpperCase()+stage.slice(1)+'Tab'); if(target)target.textContent=summary[stage] ?? 0; }); };
    const renderRows = rows => { state.rows=rows||[]; app.idCardRows=state.rows; const body=$('idcRows'); if(!state.rows.length){body.innerHTML='<tr><td colspan="7"><div class="idc-empty"><i class="fas fa-id-card"></i><strong>No matching records</strong><span>Try a different session, filter, or search term.</span></div></td></tr>'; $('idcBulkGenerate').disabled=true; return;} body.innerHTML=state.rows.map((r,i)=>`<tr><td><input type="checkbox" class="idc-row-check" data-student="${r.student_id}" data-session="${esc(r.session)}" ${r.generated?'disabled':''} aria-label="Select ${esc(r.fullname)}"></td><td><div class="idc-name">${esc(r.fullname)}</div><div class="idc-sub">${esc(r.username)} · ${esc(r.phone)}</div></td><td><div>${esc(r.program)}</div><div class="idc-sub">${esc(r.department)} · ${esc(r.faculty)} · Level ${esc(r.level)}</div></td><td>${esc(r.session)}</td><td><span class="idc-status ${r.source_key==='school_fee'?'covered':'generated'}"><i class="fas ${r.source_key==='school_fee'?'fa-graduation-cap':'fa-receipt'}"></i>${esc(r.source)}</span><div class="idc-sub">${r.paid_at?'Paid '+esc(r.paid_at):'Entry-session coverage'}</div></td><td><span class="idc-status ${r.generated?'generated':'awaiting'}"><i class="fas ${r.generated?'fa-check':'fa-hourglass-half'}"></i>${r.generated?'Generated':'Awaiting'}</span>${r.generated_at?`<div class="idc-sub">${esc(r.generated_at)}</div>`:''}</td><td><div class="idc-action-group"><button type="button" class="idc-btn soft idc-preview" data-id="${r.student_id}" data-session="${esc(r.session)}"><i class="fas fa-eye"></i> View details</button>${!r.generated?`<button type="button" class="idc-btn primary idc-generate" data-id="${r.student_id}" data-session="${esc(r.session)}"><i class="fas fa-print"></i> Generate</button>`:`<a class="idc-btn" href="${esc(r.card_url)}" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> Open card</a>`}</div></td></tr>`).join(''); if(app.dataset.canIssue!=='1')body.querySelectorAll('.idc-generate,.idc-action-group a').forEach(x=>x.remove()); $('idcBulkGenerate').style.display=app.dataset.canIssue==='1'?'':'none'; $('idcBulkGenerate').disabled=app.dataset.canIssue!=='1'||!state.rows.some(r=>!r.generated); $('idcSelectAll').checked=false; };
    const renderPages = pagination => { state.lastPage=pagination.last_page||1; const pages=$('idcPages'); pages.innerHTML=''; const prev=document.createElement('button'); prev.innerHTML='<i class="fas fa-chevron-left"></i>'; prev.disabled=state.page<=1; prev.onclick=()=>{state.page--;load();}; pages.appendChild(prev); const start=Math.max(1,state.page-2),end=Math.min(state.lastPage,start+4); for(let n=start;n<=end;n++){const b=document.createElement('button');b.textContent=n;b.className=n===state.page?'active':'';b.onclick=()=>{state.page=n;load();};pages.appendChild(b);} const next=document.createElement('button');next.innerHTML='<i class="fas fa-chevron-right"></i>';next.disabled=state.page>=state.lastPage;next.onclick=()=>{state.page++;load();};pages.appendChild(next); const from=pagination.total?((state.page-1)*state.perPage)+1:0; const to=Math.min(pagination.total,state.page*state.perPage); $('idcRange').textContent=`Showing ${from}–${to} of ${pagination.total||0} record(s)`; };
    const load = async () => { state.controller?.abort(); const controller=new AbortController(); state.controller=controller; const request=++state.request; const timeout=setTimeout(()=>controller.abort(),30000); setLoading(true); try { const res=await fetch(app.dataset.dataUrl+'?'+params().toString(),{signal:controller.signal,credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}}); const json=await res.json(); if(request!==state.request)return; if(!res.ok)throw new Error(json.message||'Unable to load records.'); if(state.status==='collected'){const count=json.summary?.collected??json.pagination?.total??0;$('idcCollectedTab').textContent=count;if($('idcCollected'))$('idcCollected').textContent=count;}else{updateSummary(json.summary||{});} renderRows(json.rows||[]); renderPages(json.pagination||{}); $('idcTableTitle').textContent=state.status==='awaiting'?'Awaiting generation':state.status==='generated'?'Ready for collection':state.status==='collected'?'Collected cards':state.status==='issues'?'Needs attention':'All eligible records'; $('idcTableSubtitle').textContent=state.status==='awaiting'?'Students ready for review and issue.':state.status==='generated'?'Cards printed and waiting to be handed to students.':state.status==='collected'?'Cards already handed to students. Keep this list as your collection record.':state.status==='issues'?'Resolve the listed record issue before preparing a card.':'Every eligible paid or covered record matching the filters.'; } catch(e){if(request!==state.request)return;const message=e.name==='AbortError'?'This list is taking longer than expected. Please try again.':e.message;$('idcRange').textContent=message;toast(message,true);} finally{clearTimeout(timeout);if(request===state.request){state.controller=null;setLoading(false);}} };
    const populateOptions = async () => { try { const p=new URLSearchParams({faculty:$('idcFaculty').value,department:$('idcDepartment').value}); const res=await fetch(app.dataset.optionsUrl+'?'+p.toString(),{headers:{Accept:'application/json'}}); const json=await res.json(); $('idcDepartment').innerHTML='<option value="all">All departments</option>'+(json.departments||[]).map(x=>`<option value="${esc(x.code)}">${esc(x.title)}</option>`).join(''); $('idcProgram').innerHTML='<option value="all">All programmes</option>'+(json.programs||[]).map(x=>`<option value="${esc(x.code)}">${esc(x.title)}</option>`).join(''); } catch(e){toast('Academic filters could not be refreshed.',true);} };
    const openPreview = async id => { $('idcOverlay').classList.add('open'); $('idcModalTitle').textContent='Student details'; $('idcPreviewInfo').innerHTML='<div class="idc-empty"><i class="fas fa-spinner fa-spin"></i><strong>Loading student details…</strong><span>Please wait while the record is prepared.</span></div>'; try { const res=await fetch(app.dataset.previewUrl+'/'+id,{headers:{Accept:'application/json'}}); const json=await res.json(); if(!res.ok)throw new Error(json.message||'Student details unavailable.'); const s=json.student; const rows=[['Phone',s.phone],['Faculty / college',s.faculty],['Department',s.department],['Programme',s.program],['Level',s.level],['State of origin',s.state],['Nationality',s.nationality],['Emergency contact',s.emergency_contact],['Emergency phone',s.emergency_phone]]; $('idcModalTitle').textContent='Student details'; $('idcPreviewInfo').innerHTML=`<div class="idc-profile-hero"><div class="idc-profile-identity"><img class="idc-profile-avatar" src="${esc(s.picture_url)}" data-default="${esc(s.default_picture_url)}" alt="${esc(s.name)}"><div><span class="idc-modal-kicker">Official student record</span><h4>${esc(s.name)}</h4><p>${esc(s.username)}</p><span class="idc-profile-status"><i class="fas fa-circle-check"></i> Ready for ID-card issue</span></div></div><div class="idc-signature-box"><span>Signature</span>${s.signature_url?`<img class="idc-signature-image" src="${esc(s.signature_url)}" data-signature alt="Student signature">`:'<strong class="idc-signature-missing">Not provided</strong>'}</div></div><section class="idc-detail-section"><div class="idc-detail-section-title"><i class="fas fa-graduation-cap"></i><span>Academic and contact details</span></div><div class="idc-detail-grid">${rows.map(x=>`<div class="idc-info-row"><span>${esc(x[0])}</span><strong>${esc(x[1])}</strong></div>`).join('')}</div></section>`; const avatar=$('idcPreviewInfo').querySelector('.idc-profile-avatar'); avatar?.addEventListener('error',()=>{avatar.src=avatar.dataset.default;avatar.removeAttribute('data-default');}); const signature=$('idcPreviewInfo').querySelector('[data-signature]'); signature?.addEventListener('error',()=>{signature.outerHTML='<strong class="idc-signature-missing">Not available</strong>';}); } catch(e){$('idcPreviewInfo').innerHTML='<div class="idc-empty"><i class="fas fa-triangle-exclamation"></i><strong>'+esc(e.message)+'</strong><span>Close this panel and try again.</span></div>';toast(e.message,true);} };
    const closePreview=()=>{$('idcOverlay').classList.remove('open');};
    const generatedState={results:[],index:0,message:''};
    const closeGeneratedCard=()=>{ $('idcGeneratedOverlay').classList.remove('open'); };
    const renderGeneratedCard=()=>{ const result=generatedState.results[generatedState.index]; if(!result?.card_url){toast('The generated card document could not be opened.',true);return;} const total=generatedState.results.length; const identity=[result.student_name,result.username].filter(Boolean).join(' · '); $('idcGeneratedTitle').textContent=identity||(total>1?`Generated ID card ${generatedState.index+1} of ${total}`:'Generated ID card'); $('idcGeneratedNote').textContent=generatedState.message||'The ID card is ready. Review it here, then continue to the list when you are done.'; $('idcGeneratedCount').textContent=`Card ${generatedState.index+1} of ${total}`; $('idcGeneratedPrev').disabled=generatedState.index===0; $('idcGeneratedNext').disabled=generatedState.index===total-1; $('idcGeneratedLoading').hidden=false; $('idcGeneratedFrame').src=result.card_url; $('idcGeneratedOpen').href=result.card_url; };
    const openGeneratedCard=(results,message)=>{ const list=(Array.isArray(results)?results:[results]).filter(result=>result?.card_url); if(!list.length){toast('The card was generated, but its document could not be opened.',true);return;} generatedState.results=list; generatedState.index=0; generatedState.message=message||''; renderGeneratedCard(); $('idcGeneratedOverlay').classList.add('open'); };
    const generateOne = async (student,session,button) => { const original=button.innerHTML; button.disabled=true;button.innerHTML='<span class="idc-loader">Saving…</span>'; try { const res=await fetch(app.dataset.generateUrl,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrfToken()},body:JSON.stringify({student_id:student,session})}); const json=await res.json();if(!res.ok)throw new Error(json.message||'The card could not be marked as generated.');openGeneratedCard(json.result);toast(json.message||'The card was generated and moved to Generation history.');await load(); }catch(e){toast(e.message,true);button.disabled=false;button.innerHTML=original;} };
    const resetOne = async (student,session,button) => { const original=button.innerHTML; button.disabled=true;button.innerHTML='<span class="idc-loader">Updating…</span>'; try { const res=await fetch(app.dataset.resetUrl,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrfToken()},body:JSON.stringify({student_id:student,session})}); const json=await res.json();if(!res.ok)throw new Error(json.message||'The card could not be returned to awaiting.');toast(json.message||'Card returned to awaiting.');await load(); }catch(e){toast(e.message,true);button.disabled=false;button.innerHTML=original;} };
    $('idcRows').addEventListener('click',e=>{const preview=e.target.closest('.idc-preview');if(preview){$('idcMediaStudent').value=preview.dataset.id;$('idcIssueStudent').value=preview.dataset.id;$('idcIssueSession').value=preview.dataset.session||'';openPreview(preview.dataset.id);}const gen=e.target.closest('.idc-generate');if(gen)generateOne(gen.dataset.id,gen.dataset.session,gen);const reset=e.target.closest('.idc-reset');if(reset)resetOne(reset.dataset.id,reset.dataset.session,reset);}); $('idcGeneratedFrame').addEventListener('load',()=>{$('idcGeneratedLoading').hidden=true;});
    $('idcApply').onclick=()=>{state.page=1;load();}; $('idcClear').onclick=()=>{['idcSearch','idcDepartment','idcProgram','idcLevel'].forEach(id=>$(id).value=id==='idcSearch'?'':'all');$('idcSession').value='{{ $idCardCurrentSession }}';$('idcFaculty').value='all';populateOptions();state.page=1;load();}; $('idcFaculty').onchange=()=>{populateOptions();}; $('idcDepartment').onchange=()=>{populateOptions();}; $('idcPerPage').onchange=e=>{state.perPage=Number(e.target.value)||25;state.page=1;load();}; $('idcSelectAll').onchange=e=>document.querySelectorAll('.idc-row-check:not(:disabled)').forEach(x=>x.checked=e.target.checked); app.querySelectorAll('.idc-tab[data-status]').forEach(tab=>tab.onclick=()=>{app.querySelectorAll('.idc-tab[data-status]').forEach(x=>x.classList.remove('active'));tab.classList.add('active');state.status=tab.dataset.status;state.page=1;load();}); $('idcClose').onclick=closePreview; $('idcOverlay').onclick=e=>{if(e.target.id==='idcOverlay')closePreview();}; $('idcGeneratedClose').onclick=closeGeneratedCard; $('idcGeneratedContinue').onclick=closeGeneratedCard; $('idcGeneratedPrev').onclick=()=>{if(generatedState.index>0){generatedState.index--;renderGeneratedCard();}}; $('idcGeneratedNext').onclick=()=>{if(generatedState.index<generatedState.results.length-1){generatedState.index++;renderGeneratedCard();}}; $('idcGeneratedOverlay').onclick=e=>{if(e.target.id==='idcGeneratedOverlay')closeGeneratedCard();}; $('idcBulkGenerate').onclick=async()=>{const items=[...document.querySelectorAll('.idc-row-check:checked')].map(x=>({student_id:x.dataset.student,session:x.dataset.session}));if(!items.length){toast('Select at least one awaiting card.',true);return;}const btn=$('idcBulkGenerate');btn.disabled=true;btn.innerHTML='<span class="idc-loader">Processing…</span>';try{const res=await fetch(app.dataset.bulkUrl,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrfToken()},body:JSON.stringify({items})});const json=await res.json();if(!res.ok)throw new Error(json.message||'Bulk generation failed.');if(json.results?.length)openGeneratedCard(json.results,`${json.done||json.results.length} card(s) generated. Use the arrows to review every generated card.`);toast(json.message||'Selected cards were generated and moved to Generation history.');await load();}catch(e){toast(e.message,true);}finally{btn.innerHTML='<i class="fas fa-print mr-1"></i> Mark selected generated';btn.disabled=false;}};
    // Keep academic selections when the dependent lists refresh. This avoids
    // silently resetting a chosen department or programme before Apply.
    $('idcFaculty').onchange=()=>{$('idcDepartment').value='all';$('idcProgram').value='all';populateOptions();};
    $('idcDepartment').onchange=()=>{const department=$('idcDepartment').value;const program=$('idcProgram').value;populateOptions().then(()=>{if([...$('idcDepartment').options].some(x=>x.value===department))$('idcDepartment').value=department;if([...$('idcProgram').options].some(x=>x.value===program))$('idcProgram').value=program;});};
    document.querySelector('[data-close-idc]')?.addEventListener('click',closePreview);

    // Generated records can be returned to the awaiting queue without a full
    // page reload. The observer adds the action after each table render and
    // delegates the click to the existing reset handler above.
    const addGeneratedResetActions=()=>{if(app.dataset.canReset!=='1')return;state.rows.forEach((row,index)=>{if(!row.generated)return;const tableRow=$('idcRows').children[index];const group=tableRow?.querySelector('.idc-action-group');if(!group||group.querySelector('.idc-reset'))return;const button=document.createElement('button');button.type='button';button.className='idc-btn danger idc-reset';button.dataset.id=row.student_id;button.dataset.session=row.session;button.innerHTML='<i class="fas fa-rotate-left"></i> Return to awaiting';group.appendChild(button);});};
    new MutationObserver(addGeneratedResetActions).observe($('idcRows'),{childList:true});
    // Start the student queue only when it is visible. Staff work must not
    // wait behind an unused payment-backed student search.
    let studentStarted = false;
    const startStudents = () => {
        if (studentStarted) return;
        studentStarted = true;
        populateOptions(); load();
    };
    document.addEventListener('id-card-type-changed', event => {
        if (event.detail === 'students') startStudents();
    });
    const initialCardType = new URL(location.href).searchParams.get('card_type');
    if (initialCardType !== 'staff' && initialCardType !== 'inventory') startStudents();
})();
</script>

<script>
/* One confirmation surface for every state-changing card-centre action. The
   listener runs in capture phase so it also covers buttons created after an
   AJAX refresh, without duplicating handlers in each table renderer. */
(() => {
    if (window.__idCardConfirmationLayer) return;
    window.__idCardConfirmationLayer = true;
    const ask = async (title, text, confirmText = 'Continue', danger = false) => {
        if (window.Swal?.fire) {
            const result = await window.Swal.fire({
                title, text, icon: danger ? 'warning' : 'question',
                showCancelButton: true, reverseButtons: true, focusCancel: true,
                confirmButtonText: confirmText, cancelButtonText: 'Cancel',
                confirmButtonColor: danger ? '#b43c48' : '#0879b4',
                cancelButtonColor: '#64748b',
                customClass: { popup: 'idc-swal-popup' }
            });
            return result.isConfirmed;
        }
        if (window.swal) return Boolean(await window.swal({title, text, icon: danger ? 'warning' : 'info', buttons: {cancel:'Cancel', confirm:{text:confirmText, value:true}}, dangerMode:danger}));
        return window.confirm(text || title);
    };
    const action = button => {
        const student = button.closest('#studentIdCardApp');
        const staff = button.closest('#staffCardCentre');
        const inventory = button.closest('#idCardInventory');
        if (button.matches('[data-review]') && student) return null; // student review has its own comment-aware flow
        if (button.matches('[data-review][data-decision="rejected"]')) return null; // rejection reason must be collected by the review flow
        if (button.matches('.idc-generate, #idcBulkGenerate, #sicGenerate, #sicBulk')) {
            const bulk = button.matches('#idcBulkGenerate, #sicBulk');
            return ['Generate ID card' + (bulk ? 's' : '') + '?', bulk ? 'The selected records will be marked as produced and moved to the collection queue.' : 'This card will be marked as produced and moved to the collection queue.', bulk ? 'Generate selected' : 'Generate card', false];
        }
        if (button.matches('.idc-reset')) return ['Return this card to review?', 'It will leave the collection queue and require review again before production.', 'Return to review', true];
        if (button.matches('.idc-collect, [data-sic-collect], #sicCollect, #idcBulkCollect, #sicBulkCollect')) {
            const bulk = button.matches('#idcBulkCollect, #sicBulkCollect');
            return ['Record collection' + (bulk ? 's' : '') + '?', bulk ? 'The selected cards will be marked as handed to their holders.' : 'This card will be marked as handed to its holder.', bulk ? 'Mark selected collected' : 'Mark collected', false];
        }
        if (button.matches('[data-sic-review][data-decision="verified"], [data-sic-review][data-decision="approved"]')) {
            return [button.dataset.decision === 'verified' ? 'Verify this card?' : 'Approve this card for production?', button.dataset.decision === 'verified' ? 'The submitted photo and signature will move to the approval stage.' : 'This card will become eligible for generation.', button.dataset.decision === 'verified' ? 'Verify card' : 'Approve card', false];
        }
        if (button.matches('#idcMediaSave, #sicMediaSave')) return ['Save these card documents?', 'The prepared photo or signature will replace the selected record documents.', 'Save documents', false];
        if (button.matches('#idcIssueSave')) return ['Record this card issue?', 'The student will be asked to correct the issue before the card can be produced.', 'Record issue', true];
        if (button.matches('#idcIssueResolve')) return ['Resolve this card issue?', 'The record will return to the review queue for the next step.', 'Resolve issue', false];
        if (button.matches('[data-inv-cancel]')) return ['Cancel this inventory record?', 'It will no longer count in active inventory totals.', 'Cancel record', true];
        if (button.matches('#idcInvItemSave, #idcInvDamageSave')) return [button.id === 'idcInvDamageSave' ? 'Save this damage record?' : 'Save this stock item?', button.id === 'idcInvDamageSave' ? 'The quantity will be removed from available card stock.' : 'This batch will be added to the card inventory.', button.id === 'idcInvDamageSave' ? 'Save damage record' : 'Save item', false];
        return null;
    };
    document.addEventListener('click', event => {
        const button = event.target.closest('button, input[type="submit"]');
        if (!button || button.dataset.idcConfirmBypass === '1') return;
        const config = action(button);
        if (!config) return;
        if (button.form && !button.form.reportValidity()) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        ask(...config).then(confirmed => {
            if (!confirmed) return;
            button.dataset.idcConfirmBypass = '1';
            button.click();
            setTimeout(() => delete button.dataset.idcConfirmBypass, 0);
        });
    }, true);
})();
</script>

<script>
// Review workflow controls. The main queue remains unchanged, while this
// layer adds verification, approval and rejection actions to each live row.
(() => {
    const app = document.getElementById('studentIdCardApp');
    if (!app) return;
    const esc = value => String(value ?? '').replace(/[&<>\"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c]));
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || app.dataset.csrfToken || '';
    const statusText = row => ({awaiting:'Awaiting verification', verified:'Verified', approved:'Approved for production', rejected:'Rejected', ready:'Ready for collection', collected:'Collected'})[row.workflow_status] || 'Awaiting verification';
    const askComment = async title => {
        if (window.Swal?.fire) {
            const result = await window.Swal.fire({title, input:'textarea', inputLabel:'Comment for the student', inputPlaceholder:'Explain what needs to be corrected…', inputAttributes:{maxlength:2000}, showCancelButton:true, reverseButtons:true, focusCancel:true, confirmButtonText:'Continue', cancelButtonText:'Cancel', confirmButtonColor:'#0879b4', cancelButtonColor:'#64748b', customClass:{popup:'idc-swal-popup'}, inputValidator:value => !String(value || '').trim() ? 'A comment is required.' : undefined});
            return result.isConfirmed ? String(result.value || '').trim() : null;
        }
        const value = window.prompt(title + '\\n\\nEnter the comment that will be shown to the student:');
        return value && value.trim() ? value.trim() : null;
    };
    const confirmAction = async (title, text, confirmButtonText = 'Continue') => {
        if (window.Swal?.fire) {
            const result = await window.Swal.fire({title, text, icon:'question', showCancelButton:true, reverseButtons:true, focusCancel:true, confirmButtonText, cancelButtonText:'Cancel', confirmButtonColor:'#0879b4', cancelButtonColor:'#64748b', customClass:{popup:'idc-swal-popup'}});
            return result.isConfirmed;
        }
        if (window.swal) return Boolean(await window.swal({title, text, icon:'warning', buttons:{cancel:'Cancel',confirm:{text:confirmButtonText, value:true}}, dangerMode:true}));
        return window.confirm(text || title);
    };
    const feedback = (icon, title, text) => {
        if (window.Swal?.fire) return window.Swal.fire({icon, title, text, customClass:{popup:'idc-swal-popup'}});
        if (window.swal) return window.swal({title, text, icon});
        return window.alert(text || title);
    };
    const notice = (message, error = false) => {
        const toast = document.getElementById('idcToast');
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'idc-toast show' + (error ? ' error' : '');
        clearTimeout(notice.timer);
        notice.timer = setTimeout(() => { toast.className = 'idc-toast'; }, 4200);
    };
    const review = async (row, stage, decision, button) => {
        let comment = null;
        if (decision === 'rejected') {
            comment = await askComment(stage === 'verify' ? 'Reject document verification' : 'Reject production approval');
            if (!comment) return;
        } else {
            const confirmed = await confirmAction(stage === 'verify' ? 'Verify this card?' : 'Approve this card for production?', stage === 'verify' ? 'The submitted photo and signature will move to the approval stage.' : 'This card will become eligible for generation.', stage === 'verify' ? 'Verify card' : 'Approve card');
            if (!confirmed) return;
        }
        const original = button.innerHTML;
        button.disabled = true; button.innerHTML = '<span class="idc-loader"></span> Saving…';
        try {
            const response = await fetch(app.dataset[stage + 'Url'], {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf()}, body:JSON.stringify({student_id:row.student_id, session:row.session, decision, comment})});
            const json = await response.json();
            if (!response.ok) throw new Error(json.message || 'The review could not be saved.');
            // Update the open record immediately. The following list request is
            // allowed to move it into another tab, but must not strand this modal
            // with an old row (or a permanently spinning action button).
            const nextStatus = decision === 'rejected' ? 'rejected' : (stage === 'verify' ? 'verified' : 'approved');
            const updated = {...row, workflow_status:nextStatus, verification_status:stage === 'verify' ? decision : row.verification_status, approval_status:stage === 'approve' ? decision : (stage === 'verify' ? 'pending' : row.approval_status), verification_comment:stage === 'verify' ? (decision === 'rejected' ? comment : null) : row.verification_comment, approval_comment:stage === 'approve' ? (decision === 'rejected' ? comment : null) : row.approval_comment, can_verify:false, can_approve:decision !== 'rejected' && stage === 'verify' && app.dataset.canApprove === '1', can_generate:decision === 'approved' && app.dataset.canIssue === '1' && !!row.media_ready && !row.has_issue};
            app.idCardRows = (app.idCardRows || []).map(item => String(item.student_id) === String(row.student_id) && String(item.session) === String(row.session) ? updated : item);
            notice(json.message || 'The card review was saved.');
            const targetTab = app.querySelector('.idc-tab[data-status="' + nextStatus + '"]');
            if (targetTab) targetTab.click();
            app.dispatchEvent(new Event('idc:review-saved'));
        } catch (error) { await feedback('error','Could not save review',error.message); }
        finally { button.disabled = false; button.innerHTML = original; }
    };
    const enhance = () => {
        const rows = app.idCardRows || [];
        app.querySelectorAll('#idcRows tr').forEach((tr, index) => {
            const row = rows[index];
            if (!row || !tr.children[5]) return;
            const statusCell = tr.children[5];
            const checkbox = tr.querySelector('.idc-row-check'); if (checkbox) checkbox.disabled = !row.can_generate;
            statusCell.innerHTML = '<span class="idc-status ' + esc(row.workflow_status) + '"><i class="fas fa-circle"></i>' + esc(statusText(row)) + '</span>' + (row.verification_comment || row.approval_comment ? '<div class="idc-sub">' + esc(row.verification_comment || row.approval_comment) + '</div>' : '');
            const actions = tr.querySelector('.idc-action-group');
            if (!actions) return;
            actions.querySelectorAll('.idc-generate').forEach(button => { if (!row.can_generate) { button.disabled = true; button.title = 'Verification and production approval are required first.'; button.classList.remove('primary'); button.classList.add('soft'); } });
        });
    };
    const rows = document.getElementById('idcRows');
    document.getElementById('idcOverlay')?.addEventListener('click', event => { const button = event.target.closest('[data-review]'); if (!button) return; const studentId = document.getElementById('idcMediaStudent')?.value; const session = document.getElementById('idcIssueSession')?.value; const row = (app.idCardRows || []).find(item => String(item.student_id) === String(studentId) && (!session || String(item.session) === String(session))); if (row) review(row, button.dataset.review, button.dataset.decision, button); });
    if (rows) new MutationObserver(() => setTimeout(enhance, 0)).observe(rows, {childList:true});
    const style = document.createElement('style'); style.textContent = '.idc-status.verified{background:#e8f5ff;color:#1769aa}.idc-status.approved{background:#e8f8ee;color:#157447}.idc-status.rejected{background:#fff0f0;color:#b43c4a}.idc-status.ready{background:#e7f8ef;color:#147a5d}.idc-status.collected{background:#edf1ff;color:#4b56a9}'; document.head.appendChild(style);
    setTimeout(enhance, 50);
})();
</script>
<script>
// Existing-photo preparation: allow authorised staff to run the same image
// preparation on the photo already stored on a student record. The save is
// intercepted only for this flow; normal uploads continue through the main
// editor above.
(() => {
    const app = document.getElementById('studentIdCardApp');
    if (!app || app.dataset.canMedia !== '1') return;
    const $ = id => document.getElementById(id);
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || app.dataset.csrfToken || '';
    const form = $('idcMediaForm');
    const photoCard = document.querySelector('[data-upload-card="picture"]');
    if (!form || !photoCard || document.getElementById('idcProcessCurrentPhoto')) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.id = 'idcProcessCurrentPhoto';
    button.className = 'idc-btn soft idc-process-existing';
    button.innerHTML = '<i class="fas fa-wand-magic-sparkles"></i> Process current photo';
    photoCard.querySelector('#idcPictureDrop')?.after(button);
    let processingExisting = false;
    $('idcPictureInput')?.addEventListener('change', () => { processingExisting = false; });
    const status = message => {
        const el = $('idcPictureStatus');
        if (el) { el.className = 'idc-photo-processing working'; el.innerHTML = '<span class="idc-loader">' + message + '</span>'; }
    };
    const show = (message, kind = 'success') => {
        const el = $('idcPictureStatus');
        if (el) { el.className = 'idc-photo-processing ' + kind; el.textContent = message; }
    };
    button.addEventListener('click', async () => {
        const studentId = $('idcMediaStudent')?.value;
        if (!studentId) { show('Open a student record first.', 'error'); return; }
        const profileImage = $('idcPreviewInfo')?.querySelector('img');
        if (!profileImage || !profileImage.src || /default\.(jpg|png)/i.test(profileImage.src)) {
            show('There is no saved photo on this record. Choose a new photo instead.', 'error');
            return;
        }
        button.disabled = true; status('Preparing the current photo…');
        const payload = new FormData(); payload.append('student_id', studentId); payload.append('preview', '1'); payload.append('process_existing', '1');
        try {
            const response = await fetch(app.dataset.mediaUrl, {method:'POST', headers:{Accept:'application/json','X-CSRF-TOKEN':csrf()}, body:payload});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'The current photo could not be prepared.');
            if (data.preview) $('idcPicturePreview').innerHTML = '<img class="idc-media-preview-image" src="' + data.preview + '" alt="Processed current photo preview">';
            $('idcPictureName').textContent = 'Current photo prepared';
            processingExisting = true;
            show('Current photo prepared. Click Save card documents to apply it.', 'success');
        } catch (error) { processingExisting = false; show(error.message, 'error'); }
        finally { button.disabled = false; }
    });
    form.addEventListener('submit', async event => {
        if (!processingExisting) return;
        event.preventDefault(); event.stopImmediatePropagation();
        const save = $('idcMediaSave');
        if (form.signiture?.pendingImage) await form.signiture.pendingImage;
        save.disabled = true; save.innerHTML = '<span class="idc-loader">Saving…</span>'; status('Saving the prepared photo…');
        const payload = new FormData(form); payload.set('process_existing', '1');
        try {
            const response = await fetch(app.dataset.mediaUrl, {method:'POST', headers:{Accept:'application/json','X-CSRF-TOKEN':csrf()}, body:payload});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'The prepared photo could not be saved.');
            processingExisting = false; form.reset(); $('idcPicturePreview').innerHTML = '<i class="fas fa-cloud-arrow-up"></i>'; $('idcPictureName').textContent = 'No file selected';
            show(data.message || 'The prepared photo was saved successfully.', 'success');
            document.querySelector('#studentIdCardApp .idc-tab[data-status].active')?.click();
        } catch (error) { show(error.message, 'error'); }
        finally { save.disabled = false; save.innerHTML = '<i class="fas fa-cloud-arrow-up"></i> Save card documents'; }
    }, true);
})();
</script>
<script>
// Keep the student details actions in the same predictable footer pattern as
// the staff details dialog. Actions are derived from the current row so the
// existing permission and eligibility rules remain authoritative.
(() => {
    const app = document.getElementById('studentIdCardApp');
    if (!app) return;
    const $ = id => document.getElementById(id);
    const modal = document.querySelector('#idcOverlay .idc-details-modal');
    const footer = modal?.querySelector('.idc-modal-footer');
    if (!modal || !footer || footer.querySelector('.idc-modal-actions')) return;
    const actions = document.createElement('div');
    actions.className = 'idc-modal-actions';
    actions.innerHTML = '<button type="button" class="sic-button" id="idcModalBack"><i class="fas fa-arrow-left"></i> Back to list</button>'
        + '<button type="button" class="idc-btn primary" id="idcModalVerify" data-review="verify" data-decision="verified"><i class="fas fa-check"></i> Verify</button>'
        + '<button type="button" class="idc-btn danger" id="idcModalRejectVerify" data-review="verify" data-decision="rejected"><i class="fas fa-xmark"></i> Reject verification</button>'
        + '<button type="button" class="idc-btn primary" id="idcModalApprove" data-review="approve" data-decision="approved"><i class="fas fa-stamp"></i> Approve</button>'
        + '<button type="button" class="idc-btn danger" id="idcModalRejectApprove" data-review="approve" data-decision="rejected"><i class="fas fa-xmark"></i> Reject approval</button>'
        + '<button type="button" class="sic-button soft" id="idcModalMedia"><i class="fas fa-pen-to-square"></i> Update documents</button>'
        + '<button type="button" class="sic-button soft" id="idcModalCollect"><i class="fas fa-hand-holding-heart"></i> Mark collected</button>'
        + '<button type="button" class="sic-button primary" id="idcModalGenerate"><i class="fas fa-print"></i> Generate ID card</button>';
    footer.insertBefore(actions, footer.firstChild);
    const close = () => { $('idcOverlay')?.classList.remove('open'); };
    const currentRow = () => {
        const id = $('idcMediaStudent')?.value;
        const session = $('idcIssueSession')?.value;
        return (app.idCardRows || []).find(row => String(row.student_id) === String(id) && (!session || String(row.session) === String(session)));
    };
    const setActions = () => {
        const row = currentRow();
        const media = $('idcModalMedia'), collect = $('idcModalCollect'), generate = $('idcModalGenerate');
        /* Older queue responses did not include can_generate. Derive the same
           eligibility from the authoritative media/issue flags so the modal
           does not remain disabled while the row is actually ready. */
        const canGenerate = !!row && (typeof row.can_generate === 'boolean'
            ? row.can_generate
            : row.media_ready === true && !row.has_issue && app.dataset.canIssue === '1');
        const help = document.getElementById('idcGenerateHelp');
        if (help) help.textContent = row?.generated
            ? (row.collected ? 'This card has been generated and collected.' : 'This card has been generated and is ready for collection.')
            : (canGenerate ? 'All required documents are present. You can generate this card.' : 'Complete the missing photo or signature before generating this card.');
        media.hidden = app.dataset.canMedia !== '1';
        $('idcModalVerify').hidden = app.dataset.canVerify !== '1' || !row?.can_verify;
        $('idcModalRejectVerify').hidden = app.dataset.canVerify !== '1' || !row?.can_verify;
        $('idcModalApprove').hidden = app.dataset.canApprove !== '1' || !row?.can_approve;
        $('idcModalRejectApprove').hidden = app.dataset.canApprove !== '1' || !row?.can_approve;
        collect.hidden = app.dataset.canCollect !== '1' || !row?.generated || !!row?.collected;
        generate.hidden = app.dataset.canIssue !== '1' || !!row?.generated;
        generate.disabled = !canGenerate;
        generate.title = canGenerate ? 'Generate the student ID card' : 'Complete the missing documents first';
        const status = modal.querySelector('.idc-profile-status');
        if (status && row) {
            const labels = {awaiting:'Awaiting verification',verified:'Verified · awaiting approval',approved:'Approved · ready for production',rejected:'Returned for correction',ready:'Ready for collection',collected:'Collected'};
            status.textContent = labels[row.workflow_status] || 'Awaiting verification';
            status.className = 'idc-profile-status idc-workflow-' + (row.workflow_status || 'awaiting');
        }
        let correction = modal.querySelector('.idc-workflow-note');
        if (!correction) { correction = document.createElement('div'); correction.className = 'idc-workflow-note'; modal.querySelector('.idc-profile-hero')?.after(correction); }
        const comment = row?.verification_comment || row?.approval_comment;
        correction.hidden = row?.workflow_status !== 'rejected';
        correction.textContent = comment ? 'Returned for correction: ' + comment + ' The student must update the documents and send the card for review again.' : 'Returned for correction. The student must update the documents and send the card for review again.';
    };
    const notice = (message, error = false) => {
        const toast = $('idcToast'); if (!toast) return;
        toast.textContent = message; toast.className = 'idc-toast show' + (error ? ' error' : '');
        clearTimeout(toast._studentModalTimer); toast._studentModalTimer = setTimeout(() => { toast.className = 'idc-toast'; }, 4200);
    };
    $('idcModalBack').addEventListener('click', close);
    $('idcModalMedia').addEventListener('click', () => {
        const panel = $('idcMediaPanel');
        if (!panel) return;
        panel.hidden = false;
        panel.scrollIntoView({behavior:'smooth', block:'nearest'});
        window.setTimeout(() => $('idcMediaSave')?.focus({preventScroll:true}), 250);
    });
    $('idcModalGenerate').addEventListener('click', () => {
        const row = currentRow();
        const canGenerate = !!row && (typeof row.can_generate === 'boolean'
            ? row.can_generate
            : row.media_ready === true && !row.has_issue && app.dataset.canIssue === '1');
        if (!canGenerate) return;
        close();
        const button = [...document.querySelectorAll('.idc-generate')].find(item => String(item.dataset.id) === String(row.student_id));
        if (button) button.click(); else notice('Return to the list and generate this card from its row.', true);
    });
    $('idcModalCollect').addEventListener('click', () => {
        const row = currentRow(); if (!row?.generated || row.collected) return;
        close();
        const button = [...document.querySelectorAll('.idc-collect')].find(item => String(item.dataset.student) === String(row.student_id));
        if (button) button.click(); else notice('Return to the generation history and mark this card as collected.', true);
    });
    const observer = new MutationObserver(() => setTimeout(setActions, 160));
    observer.observe($('idcOverlay'), {attributes:true, attributeFilter:['class']});
    app.addEventListener('idc:review-saved', () => setTimeout(setActions, 250));
    document.addEventListener('click', event => { if (event.target.closest('.idc-preview')) setTimeout(setActions, 450); });
    setActions();
})();
</script>
<style>
    #idcOverlay .idc-modal-actions .idc-btn.primary{background:#0879b4!important;border-color:#0879b4!important;color:#fff!important;text-shadow:none!important}
    #idcOverlay .idc-modal-actions .idc-btn.primary:hover{background:#06699e!important;border-color:#06699e!important;color:#fff!important}
    #idcOverlay .idc-modal-actions .idc-btn.danger{background:#fff3f2!important;border-color:#efc4c0!important;color:#a92d26!important;text-shadow:none!important}
    #idcOverlay .idc-modal-actions .idc-btn.danger:hover{background:#ffe8e5!important;border-color:#d9958e!important;color:#8f241e!important}
    .swal2-container{z-index:20000!important}
    #idcMediaToggle{display:none!important}.idc-details-modal{width:min(860px,100%);display:flex;flex-direction:column;max-height:calc(100vh - 36px);overflow:hidden}.idc-details-modal .idc-modal-side{border:0;min-height:0;max-height:none;overflow-y:auto}.idc-details-modal .idc-modal-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 18px;border-top:1px solid #dce8f1;background:#f7fafc}.idc-modal-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.idc-modal-actions .idc-btn{display:inline-flex;align-items:center;gap:6px}.idc-modal-actions .idc-btn:disabled{cursor:not-allowed}.idc-details-modal .idc-modal-footer>[data-close-idc]{display:none}@media(max-width:680px){.idc-details-modal{max-height:calc(100dvh - 16px)}.idc-details-modal .idc-modal-footer{display:block;padding:10px 12px}.idc-modal-actions{display:grid;grid-template-columns:1fr 1fr;gap:7px}.idc-modal-actions .idc-btn{width:100%;justify-content:center;min-height:40px;font-size:.68rem}.idc-modal-actions #idcModalBack{grid-column:span 2}.idc-details-modal .idc-modal-footer>[data-close-idc]{display:none}}
    #idcOverlay .idc-workflow-note{margin:12px 18px 0;padding:11px 13px;border:1px solid #f0c8cc;border-left:4px solid #c34b57;border-radius:10px;background:#fff6f6;color:#81404a;font-size:.76rem;line-height:1.5}#idcOverlay .idc-workflow-note[hidden]{display:none}
    .idc-summary{grid-template-columns:repeat(20,minmax(0,1fr));gap:12px}
    .idc-summary .idc-kpi{grid-column:span 4;display:flex;align-items:flex-start;gap:12px;min-width:0;min-height:116px;padding:16px}
    .idc-summary .idc-kpi:nth-child(n+6){grid-column:span 5}
    .idc-kpi-icon{width:40px;height:40px;flex:0 0 40px;display:grid!important;place-items:center;border-radius:11px;background:#eaf5fd;color:#2079b1;font-size:15px}
    .idc-kpi.green .idc-kpi-icon{background:#e6f5ee;color:#19825e}.idc-kpi.amber .idc-kpi-icon{background:#fff4df;color:#a56c10}.idc-kpi.red .idc-kpi-icon{background:#fff0ed;color:#ad5141}.idc-kpi.teal .idc-kpi-icon{background:#e4f8f5;color:#0f8178}.idc-kpi.blue .idc-kpi-icon{background:#e8f2ff;color:#2d72bd}.idc-kpi.purple .idc-kpi-icon{background:#f0ebff;color:#7053c7}.idc-kpi.slate .idc-kpi-icon{background:#eaf0f7;color:#5a7190}
    .idc-kpi-content{min-width:0}.idc-kpi-content>span{font-size:.68rem!important;line-height:1.35;letter-spacing:.025em}.idc-kpi-content strong{font-size:1.35rem;margin-top:5px}.idc-kpi-content small{font-size:.64rem;line-height:1.35}
    @media(max-width:1399px){.idc-summary{grid-template-columns:repeat(4,minmax(0,1fr))}.idc-summary .idc-kpi,.idc-summary .idc-kpi:nth-child(n+6){grid-column:span 1}}
    @media(max-width:899px){.idc-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:520px){.idc-summary{grid-template-columns:1fr}.idc-summary .idc-kpi{min-height:86px;padding:12px;gap:10px}.idc-kpi-icon{width:34px;height:34px;flex-basis:34px;font-size:12px}.idc-kpi-content strong{font-size:1.15rem}.idc-kpi-content small{font-size:.62rem}}
    .idc-kpi.teal{border-top-color:#0f8178}
    .idc-status.collected{background:#e4f8f5;color:#0f8178}
</style>

<script>
(() => {
    'use strict';
    const app = document.getElementById('studentIdCardApp');
    if (!app || app.dataset.collectionReady) return;
    app.dataset.collectionReady = 'true';
    const $ = id => document.getElementById(id);
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || app.dataset.csrfToken || '';
    const rows = () => app.idCardRows || [];
    const toast = (message, error = false) => {
        const el = $('idcToast'); if (!el) return;
        el.textContent = message; el.className = 'idc-toast show' + (error ? ' error' : '');
        clearTimeout(el._collectionTimer); el._collectionTimer = setTimeout(() => el.className = 'idc-toast', 4200);
    };
    const summaryCard = document.createElement('article');
    summaryCard.className = 'idc-card idc-kpi teal'; summaryCard.setAttribute('role','button'); summaryCard.tabIndex=0; summaryCard.dataset.idcSummaryStatus='collected'; summaryCard.innerHTML = '<span class="idc-kpi-icon"><i class="fas fa-hand-holding-heart"></i></span><div class="idc-kpi-content"><span>Collected</span><strong id="idcCollected">—</strong><small>Cards handed to students</small></div>';
    document.querySelector('.idc-summary')?.appendChild(summaryCard);
    const bindSummaryCards = () => {
        app.querySelectorAll('[data-idc-summary-status]').forEach(card => {
            if (card.dataset.idcSummaryBound) return;
            card.dataset.idcSummaryBound='1';
            const activate=()=>app.querySelector('.idc-tab[data-status="'+card.dataset.idcSummaryStatus+'"]')?.click();
            card.addEventListener('click',activate);
            card.addEventListener('keydown',event=>{if(event.key!=='Enter'&&event.key!==' ')return;event.preventDefault();activate();});
        });
    };
    bindSummaryCards();
    const syncApprovalSummaryCards = () => {
        [['idcVerifiedSummary','idcVerifiedTab'],['idcApprovedSummary','idcApprovedTab'],['idcRejectedSummary','idcRejectedTab']].forEach(([target,source])=>{if($(target)&&$(source))$(target).textContent=$(source).textContent;});
    };
    ['idcVerifiedTab','idcApprovedTab','idcRejectedTab'].forEach(id=>{const node=$(id);if(node)new MutationObserver(syncApprovalSummaryCards).observe(node,{childList:true,characterData:true,subtree:true});});
    syncApprovalSummaryCards();
    const bulk = document.createElement('button');
    bulk.type = 'button'; bulk.id = 'idcBulkCollect'; bulk.className = 'idc-btn soft'; bulk.innerHTML = '<i class="fas fa-hand-holding-heart mr-1"></i> Mark selected collected'; bulk.hidden = app.dataset.canCollect !== '1'; bulk.disabled = true;
    $('idcBulkGenerate')?.after(bulk);
    const updateSelection = () => {
        const selected = [...app.querySelectorAll('.idc-row-check:checked')];
        bulk.disabled = !selected.some(input => rows().find(row => String(row.student_id) === String(input.dataset.student))?.generated && !rows().find(row => String(row.student_id) === String(input.dataset.student))?.collected);
    };
    const augmentRows = () => {
        const current = rows();
        app.querySelectorAll('#idcRows tr').forEach((tr, index) => {
            const row = current[index]; if (!row) return;
            const action = tr.querySelector('.idc-action-group');
            const status = tr.children[5];
            const check = tr.querySelector('.idc-row-check');
            if (row.collected) {
                const badge = status?.querySelector('.idc-status'); if (badge) { badge.classList.add('collected'); if (badge.textContent.trim() !== 'Collected') badge.innerHTML = '<i class="fas fa-hand-holding-heart"></i> Collected'; }
                check?.setAttribute('disabled', 'disabled');
                if (status && !status.querySelector('[data-idc-collected-note]')) { const note = document.createElement('div'); note.className = 'idc-sub'; note.dataset.idcCollectedNote = '1'; note.textContent = row.collected_at ? 'Collected ' + row.collected_at : 'Collected'; status.appendChild(note); }
            } else if (row.generated && app.dataset.canCollect === '1' && action && !action.querySelector('.idc-collect')) {
                check?.removeAttribute('disabled');
                const button = document.createElement('button'); button.type = 'button'; button.className = 'idc-btn soft idc-collect'; button.dataset.student = row.student_id; button.dataset.session = row.session; button.innerHTML = '<i class="fas fa-hand-holding-heart"></i> Mark collected'; action.appendChild(button);
            }
        });
        updateSelection();
    };
    const originalFetch = window.fetch;
    window.fetch = async (...args) => {
        const response = await originalFetch(...args);
        const url = String(args[0]?.url || args[0] || '');
        if (url.includes('/student-id-card/data')) response.clone().json().then(payload => { app.idCardRows = payload.rows || []; const collected = $('idcCollected'); if (collected && payload.summary?.collected !== undefined) collected.textContent = payload.summary.collected; const collectedTab = $('idcCollectedTab'); if (collectedTab && payload.summary?.collected !== undefined) collectedTab.textContent = payload.summary.collected; const requestedStatus = new URL(url, location.href).searchParams.get('status'); const readyTab = $('idcGeneratedTab'); if (requestedStatus !== 'collected' && readyTab) readyTab.textContent = payload.summary?.ready_for_collection ?? payload.summary?.generated ?? 0; augmentRows(); }).catch(() => {});
        return response;
    };
    const collect = async (student, session, button) => {
        const original = button.innerHTML; button.disabled = true; button.innerHTML = '<span class="idc-loader">Saving…</span>';
        try {
            const response = await originalFetch(app.dataset.collectUrl, {method:'POST', headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrf()}, body:JSON.stringify({student_id:student, session})});
            const payload = await response.json(); if (!response.ok) throw Error(payload.message || 'The collection could not be recorded.');
            toast(payload.message || 'The student card was marked as collected.'); $('idcApply')?.click();
        } catch (error) { toast(error.message, true); button.disabled = false; button.innerHTML = original; }
    };
    const collectBulk = async () => {
        const items = [...app.querySelectorAll('.idc-row-check:checked')].map(input => { const row = rows().find(item => String(item.student_id) === String(input.dataset.student)); return row && row.generated && !row.collected ? {student_id:row.student_id, session:row.session} : null; }).filter(Boolean);
        if (!items.length) { toast('Select at least one generated card that is ready for collection.', true); return; }
        bulk.disabled = true; bulk.innerHTML = '<span class="idc-loader">Saving…</span>';
        try {
            const response = await originalFetch(app.dataset.collectBulkUrl, {method:'POST', headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrf()}, body:JSON.stringify({items})});
            const payload = await response.json(); if (!response.ok) throw Error(payload.message || 'The collection could not be recorded.');
            toast(payload.message || 'Selected cards were marked as collected.'); $('idcApply')?.click();
        } catch (error) { toast(error.message, true); }
        finally { bulk.innerHTML = '<i class="fas fa-hand-holding-heart mr-1"></i> Mark selected collected'; updateSelection(); }
    };
    app.addEventListener('click', event => {
        const button = event.target.closest('.idc-collect');
        if (button) { event.preventDefault(); collect(button.dataset.student, button.dataset.session, button); }
        if (event.target.closest('.idc-tab[data-status="collected"]')) {
            setTimeout(() => { $('idcTableTitle').textContent = 'Collected cards'; $('idcTableSubtitle').textContent = 'Cards already handed to students. Keep this list as your collection record.'; }, 60);
        }
    });
    app.addEventListener('change', event => { if (event.target.matches('.idc-row-check, #idcSelectAll')) updateSelection(); });
    bulk.addEventListener('click', collectBulk);
    new MutationObserver(augmentRows).observe($('idcRows'), {childList:true, subtree:true});
    setTimeout(augmentRows, 500);
})();
</script>

<script>
(() => {
    const app = document.getElementById('studentIdCardApp');
    if (!app) return;
    const $ = id => document.getElementById(id);
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || app.dataset.csrfToken || '';
    const cache = new Map();
    const setMediaStatus = (message, state = '') => {
        const element = $('idcMediaStatus');
        if (!element) return;
        element.className = 'idc-media-status' + (state ? ' ' + state : '');
        element.innerHTML = '<i class="fas ' + (state === 'error' ? 'fa-circle-exclamation' : state === 'success' ? 'fa-circle-check' : state === 'working' ? 'fa-spinner fa-spin' : 'fa-circle-info') + '"></i><span>' + message + '</span>';
    };
    let currentStudent = null;
    let currentSession = '';
    const syncModalScrollState = () => {
        document.body.classList.toggle('idc-modal-open', !!document.querySelector('.idc-overlay.open'));
    };
    document.querySelectorAll('.idc-overlay').forEach(overlay => {
        new MutationObserver(syncModalScrollState).observe(overlay, {attributes: true, attributeFilter: ['class']});
    });
    syncModalScrollState();
    let pictureProcessing = Promise.resolve();
    let picturePreviewReady = false;
    const showPictureFile = file => {
        const preview = $('idcPicturePreview'), name = $('idcPictureName'); if (!file) return;
        name.textContent = file.name; picturePreviewReady = false;
        if (!file.type.startsWith('image/')) { preview.innerHTML = '<i class="fas fa-file"></i>'; return; }
        const reader = new FileReader(); reader.onload = event => { preview.innerHTML = '<img class="idc-media-preview-image" src="' + event.target.result + '" alt="Selected photo preview">'; }; reader.readAsDataURL(file);
        const status = $('idcPictureStatus'); status.className = 'idc-photo-processing'; status.innerHTML = '<span class="idc-loader">Preparing photo…</span>';
        const payload = new FormData(); payload.append('_token', csrf()); payload.append('student_id', $('idcMediaStudent')?.value || ''); payload.append('picture', file); payload.append('preview', '1');
        pictureProcessing = fetch(app.dataset.mediaPreviewUrl, {method:'POST', headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf()}, body:payload}).then(async response => { const data = await response.json(); if (!response.ok) throw new Error(data.message || 'The photo could not be prepared.'); preview.innerHTML = '<img class="idc-media-preview-image" src="' + data.preview + '" alt="Processed photo preview">'; picturePreviewReady = true; status.className = 'idc-photo-processing success'; status.innerHTML = '<i class="fas fa-circle-check"></i> Photo prepared successfully'; }).catch(error => { picturePreviewReady = false; status.className = 'idc-photo-processing error'; status.textContent = error.message; throw error; });
    };
    const setupPictureUpload = () => { const input=$('idcPictureInput'), drop=$('idcPictureDrop'); if(!input||!drop)return; drop.addEventListener('click',()=>input.click()); input.addEventListener('change',()=>{if(input.files?.[0])showPictureFile(input.files[0]);}); ['dragenter','dragover'].forEach(type=>drop.addEventListener(type,event=>{event.preventDefault();drop.classList.add('is-dragging');})); ['dragleave','drop'].forEach(type=>drop.addEventListener(type,event=>{event.preventDefault();drop.classList.remove('is-dragging');})); drop.addEventListener('drop',event=>{const file=event.dataTransfer?.files?.[0];if(!file)return;try{input.files=event.dataTransfer.files;}catch(_){}showPictureFile(file);}); };
    const setupSignatureCanvas = () => { const canvas=$('idcSignatureCanvas'), input=$('idcSignatureInput'), clear=$('idcSignatureClear'); if(!canvas||!input)return; const context=canvas.getContext('2d'); context.lineWidth=4;context.lineCap='round';context.lineJoin='round';context.strokeStyle='#152d42';let drawing=false,hasInk=false; const point=event=>{const rect=canvas.getBoundingClientRect();const source=event.touches?.[0]||event;return{x:(source.clientX-rect.left)*(canvas.width/rect.width),y:(source.clientY-rect.top)*(canvas.height/rect.height)}}; const start=event=>{event.preventDefault();drawing=true;const p=point(event);context.beginPath();context.moveTo(p.x,p.y)}; const move=event=>{if(!drawing)return;event.preventDefault();const p=point(event);context.lineTo(p.x,p.y);context.stroke();hasInk=true}; const finish=()=>{if(!drawing)return;drawing=false;if(!hasInk)return;input.pendingImage=new Promise(resolve=>canvas.toBlob(blob=>{if(blob){const transfer=new DataTransfer();transfer.items.add(new File([blob],'signature.png',{type:'image/png'}));input.files=transfer.files;$('idcSignatureName').textContent='Drawn signature ready'}resolve()},'image/png'))}; canvas.addEventListener('pointerdown',start);canvas.addEventListener('pointermove',move);canvas.addEventListener('pointerup',finish);canvas.addEventListener('pointerleave',finish);clear?.addEventListener('click',()=>{context.clearRect(0,0,canvas.width,canvas.height);hasInk=false;input.value='';input.pendingImage=null;$('idcSignatureName').textContent='Draw a signature or choose an image'}); input.addEventListener('change',()=>{const file=input.files?.[0];if(!file)return;const image=new Image();image.onload=()=>{context.clearRect(0,0,canvas.width,canvas.height);const scale=Math.min(canvas.width/image.width,canvas.height/image.height),width=image.width*scale,height=image.height*scale;context.drawImage(image,(canvas.width-width)/2,(canvas.height-height)/2,width,height);hasInk=true;$('idcSignatureName').textContent=file.name};image.src=URL.createObjectURL(file)}); };
    setupPictureUpload(); setupSignatureCanvas();
    const setupCameraCapture = () => {
        const pictureInput = $('idcPictureInput'), drop = $('idcPictureDrop');
        if (!pictureInput || !drop || $('idcPictureCameraInput')) return;
        const cameraInput = document.createElement('input');
        cameraInput.type = 'file';
        cameraInput.id = 'idcPictureCameraInput';
        cameraInput.accept = 'image/jpeg,image/png';
        cameraInput.setAttribute('capture', 'user');
        cameraInput.hidden = true;
        const cameraButton = document.createElement('button');
        cameraButton.type = 'button';
        cameraButton.className = 'idc-btn soft idc-camera-action';
        cameraButton.innerHTML = '<i class="fas fa-camera"></i> Take photo with camera';
        const cameraOverlay = document.createElement('div');
        cameraOverlay.className = 'idc-camera-overlay';
        cameraOverlay.innerHTML = '<div class="idc-camera-dialog" role="dialog" aria-modal="true" aria-label="Take a student photo"><header class="idc-camera-head"><div><strong>Take a photo</strong><small>Position the student in the frame, then capture.</small></div><button type="button" class="idc-close" data-camera-close aria-label="Close camera"><i class="fas fa-times"></i></button></header><div class="idc-camera-stage"><video class="idc-camera-video" autoplay playsinline muted></video></div><footer class="idc-camera-actions"><button type="button" class="idc-btn" data-camera-close>Cancel</button><button type="button" class="idc-btn primary" data-camera-capture><i class="fas fa-camera"></i> Capture photo</button></footer></div>';
        document.body.appendChild(cameraOverlay);
        const video = cameraOverlay.querySelector('.idc-camera-video');
        const captureButton = cameraOverlay.querySelector('[data-camera-capture]');
        const cameraActions = cameraOverlay.querySelector('.idc-camera-actions');
        const switchButton = document.createElement('button');
        switchButton.type = 'button';
        switchButton.className = 'idc-btn soft';
        switchButton.innerHTML = '<i class="fas fa-camera-rotate"></i> Switch camera';
        cameraActions?.insertBefore(switchButton, captureButton);
        let cameraStream = null;
        let facingMode = 'user';
        const closeCamera = () => { cameraStream?.getTracks().forEach(track => track.stop()); cameraStream = null; video.srcObject = null; cameraOverlay.classList.remove('open'); };
        const startCamera = async () => {
            cameraStream?.getTracks().forEach(track => track.stop());
            cameraStream = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:facingMode}}, audio:false});
            video.srcObject = cameraStream;
            cameraOverlay.classList.add('open');
        };
        drop.insertAdjacentElement('afterend', cameraButton);
        cameraButton.insertAdjacentElement('afterend', cameraInput);
        cameraOverlay.querySelectorAll('[data-camera-close]').forEach(button => button.addEventListener('click', closeCamera));
        cameraButton.addEventListener('click', async () => {
            if (!navigator.mediaDevices?.getUserMedia) { cameraInput.click(); return; }
            try { await startCamera(); } catch (_) {
                notice('Camera access was not available. You can choose a photo from the device instead.', true);
                cameraInput.click();
            }
        });
        switchButton.addEventListener('click', async () => {
            facingMode = facingMode === 'user' ? 'environment' : 'user';
            try { await startCamera(); } catch (_) { facingMode = facingMode === 'user' ? 'environment' : 'user'; notice('That camera is not available. Try switching back or choose a photo from the device.', true); }
        });
        captureButton.addEventListener('click', () => {
            if (!video.videoWidth || !video.videoHeight) { notice('The camera is still starting. Please try again in a moment.', true); return; }
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth; canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(blob => {
                if (!blob) { notice('The photo could not be captured. Please try again.', true); return; }
                const file = new File([blob], 'camera-photo.jpg', {type:'image/jpeg'});
                const transfer = new DataTransfer(); transfer.items.add(file); pictureInput.files = transfer.files;
                showPictureFile(file); closeCamera();
            }, 'image/jpeg', .92);
        });
        cameraInput.addEventListener('change', () => {
            const file = cameraInput.files?.[0];
            if (!file) return;
            const transfer = new DataTransfer();
            transfer.items.add(file);
            pictureInput.files = transfer.files;
            showPictureFile(file);
        });
    };
    setupCameraCapture();
    const mediaProgressObserver = new MutationObserver(() => {
        const photo = $('idcPictureStatus');
        const signature = $('idcSignatureName')?.textContent || '';
        if (photo?.classList.contains('error')) {
            setMediaStatus('The photo could not be prepared. Please choose a clear, front-facing image.', 'error');
        } else if (photo?.classList.contains('success') && /ready/i.test(signature)) {
            setMediaStatus('Step 2 of 3 complete. Photo and signature are ready; click Update card documents to save.', 'success');
        } else if (photo?.classList.contains('success')) {
            setMediaStatus('Step 1 of 3 complete. Photo ready; now add or draw the student signature.', 'success');
        } else if (/ready/i.test(signature)) {
            setMediaStatus('Step 2 of 3 complete. Signature ready; click Update card documents to save.', 'success');
        }
    });
    [$('idcPictureStatus'), $('idcSignatureName')].forEach(element => element && mediaProgressObserver.observe(element, {childList: true, subtree: true, attributes: true, characterData: true}));
    const resetUploadCards=()=>{const input=$('idcPictureInput'),preview=$('idcPicturePreview'),name=$('idcPictureName'),status=$('idcPictureStatus');if(input)input.value='';if(preview)preview.innerHTML='<i class="fas fa-cloud-arrow-up"></i>';if(name)name.textContent='No file selected';if(status){status.className='idc-photo-processing';status.textContent=''}picturePreviewReady=false;pictureProcessing=Promise.resolve();const signature=$('idcSignatureInput'),canvas=$('idcSignatureCanvas'),signatureName=$('idcSignatureName');if(signature)signature.value='';if(canvas)canvas.getContext('2d').clearRect(0,0,canvas.width,canvas.height);if(signatureName)signatureName.textContent='Draw a signature or choose an image';};
    const notice = (message, error = false) => {
        const el = $('idcToast');
        el.textContent = message;
        el.className = 'idc-toast show' + (error ? ' error' : '');
        clearTimeout(notice.timer);
        notice.timer = setTimeout(() => el.className = 'idc-toast', 4500);
    };
    const loadDetails = async id => {
        if (!cache.has(id)) {
            const response = await fetch(app.dataset.previewUrl + '/' + id, {headers: {Accept: 'application/json'}});
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Student details unavailable.');
            cache.set(id, payload.student);
        }
        return cache.get(id);
    };
    const refreshList = () => app.querySelector('.idc-tab[data-status].active')?.click();
    const showPanels = (student, selectedSession = '') => {
        currentStudent = student.id;
        currentSession = selectedSession || $('idcSession')?.value || '';
        $('idcMediaStudent').value = student.id;
        $('idcIssueStudent').value = student.id;
        $('idcIssueSession').value = currentSession === 'all' ? '' : currentSession;
        const mediaPanel = $('idcMediaPanel');
        if (!$('idcMediaStatus')) {
            const status = document.createElement('div');
            status.id = 'idcMediaStatus';
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            mediaPanel.querySelector('form')?.before(status);
        }
        setMediaStatus('Ready. Choose a photo and add a signature, then save the update.');
        if (app.dataset.canMedia === '1' && !$('idcMediaToggle')) {
            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.id = 'idcMediaToggle';
            toggle.className = 'idc-btn soft idc-media-toggle-bottom';
            toggle.innerHTML = '<i class="fas fa-pen-to-square"></i> Update card documents';
            toggle.addEventListener('click', () => {
                if (mediaPanel.hidden) {
                    mediaPanel.hidden = false;
                    mediaPanel.scrollIntoView({behavior: 'smooth', block: 'nearest'});
                    return;
                }
                const mediaForm = $('idcMediaForm');
                if (mediaForm?.requestSubmit) mediaForm.requestSubmit();
                else mediaForm?.querySelector('button[type="submit"]')?.click();
            });
            mediaPanel.insertAdjacentElement('afterend', toggle);
        }
        mediaPanel.hidden = app.dataset.canMedia !== '1';
        $('idcIssuePanel').hidden = !student.issue;
        const missing = Array.isArray(student.missing_media) ? student.missing_media : [];
        const status = $('idcPreviewInfo').querySelector('.idc-profile-status');
        if (status) {
            status.className = 'idc-profile-status ' + (student.media_ready && !student.issue ? '' : 'idc-media-warning');
            status.innerHTML = student.issue
                ? '<i class="fas fa-triangle-exclamation"></i> Issue recorded'
                : (student.media_ready ? '<i class="fas fa-circle-check"></i> Documents ready' : '<i class="fas fa-circle-exclamation"></i> Missing ' + missing.join(' and '));
        }
        const issuePanel = $('idcIssuePanel');
        const issueTitle = issuePanel.querySelector('.idc-detail-section-title span');
        if (issueTitle) issueTitle.textContent = 'Open ID-card issue';
        const existing = issuePanel.querySelector('.idc-issue-note');
        if (existing) existing.remove();
        if (student.issue) {
            const note = document.createElement('div');
            note.className = 'idc-issue-note';
            note.innerHTML = '<strong>Open issue:</strong> ' + String(student.issue.description || '').replace(/[&<>]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]));
            issuePanel.insertBefore(note, issuePanel.querySelector('form'));
        }
        const resolveButton = $('idcIssueResolve');
        resolveButton.hidden = !student.issue || app.dataset.canResolveIssue !== '1';
        resolveButton.dataset.issueId = student.issue?.id || '';
    };
    document.addEventListener('click', event => {
        const button = event.target.closest('.idc-preview');
        if (!button) return;
        const id = button.dataset.id;
        setTimeout(async () => {
            try { showPanels(await loadDetails(id), button.dataset.session || ''); }
            catch (error) { notice(error.message, true); }
        }, 180);
    });
    const syncRows = () => {
        const rows = [...document.querySelectorAll('#idcRows tr')];
        for (const row of rows) {
            const check = row.querySelector('.idc-row-check');
            const generate = row.querySelector('.idc-generate');
            if (!check || !generate) continue;
            try {
                const student = app.idCardRows?.find(item => String(item.student_id) === check.dataset.student);
                if (!student) continue;
                if (!student.media_ready || student.has_issue) {
                    check.disabled = true;
                    if (generate.dataset.idcLocked !== '1') {
                        generate.disabled = true;
                        generate.classList.add('disabled-action');
                        generate.title = student.has_issue ? 'Resolve the open ID-card issue first.' : 'Add both a profile photo and signature first.';
                        generate.innerHTML = '<i class="fas fa-lock"></i> ' + (student.has_issue ? 'Issue recorded' : 'Documents missing');
                        generate.dataset.idcLocked = '1';
                    }
                }
                if (student.has_issue) {
                    const statusCell = row.querySelector('td:nth-child(6)');
                    if (statusCell && !statusCell.querySelector('.idc-issue-description')) {
                        const note = document.createElement('div');
                        note.className = 'idc-sub idc-issue-description';
                        note.textContent = student.issue_description || 'Correction required';
                        statusCell.appendChild(note);
                    }
                }
            } catch (_) { /* Generation also validates the stored record. */ }
        }
    };
    new MutationObserver(() => setTimeout(syncRows, 40)).observe($('idcRows'), {childList: true, subtree: true});
    $('idcMediaForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const button = $('idcMediaSave');
        const form = event.currentTarget;
        if (!form.picture.files.length && !form.signiture.files.length) { notice('Choose a photo or signature before saving.', true); return; }
        if (form.picture.files.length && !picturePreviewReady) { notice('Prepare the selected photo first and wait for the preview to finish.', true); return; }
        if (form.signiture.pendingImage) await form.signiture.pendingImage;
        const updateButton = $('idcMediaToggle');
        if (updateButton) { updateButton.disabled = true; updateButton.innerHTML = '<span class="idc-loader">Updating…</span>'; }
        setMediaStatus('Step 3 of 3: Saving the updated documents…', 'working');
        button.disabled = true; button.innerHTML = '<span class="idc-loader">Saving…</span>';
        try {
            const response = await fetch(app.dataset.mediaUrl, {method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf()}, body: new FormData(form)});
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'The documents could not be saved.');
            cache.delete(currentStudent); notice(payload.message || 'Documents updated.'); form.reset(); resetUploadCards();
            const student = await loadDetails(currentStudent);
            const avatar = $('idcPreviewInfo')?.querySelector('.idc-profile-avatar');
            if (avatar && student.picture_url) avatar.src = student.picture_url + (student.picture_url.includes('?') ? '&' : '?') + 'updated=' + Date.now();
            const signatureBox = $('idcPreviewInfo')?.querySelector('.idc-signature-box');
            if (signatureBox && student.signature_url) {
                signatureBox.querySelector('.idc-signature-missing')?.remove();
                let signature = signatureBox.querySelector('[data-signature]');
                if (!signature) {
                    signature = document.createElement('img');
                    signature.className = 'idc-signature-image';
                    signature.dataset.signature = '1';
                    signature.alt = 'Student signature';
                    signatureBox.appendChild(signature);
                }
                signature.src = student.signature_url + (student.signature_url.includes('?') ? '&' : '?') + 'updated=' + Date.now();
            }
            showPanels(student); setMediaStatus('Completed. The student photo and signature were updated successfully.', 'success'); refreshList();
        } catch (error) { setMediaStatus(error.message || 'The documents could not be saved. Please try again.', 'error'); notice(error.message, true); }
        finally {
            button.disabled = false; button.innerHTML = '<i class="fas fa-save"></i> Save documents';
            if (updateButton) { updateButton.disabled = false; updateButton.innerHTML = '<i class="fas fa-pen-to-square"></i> Update card documents'; }
        }
    });
    $('idcIssueForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const button = $('idcIssueSave');
        const form = event.currentTarget;
        button.disabled = true; button.innerHTML = '<span class="idc-loader">Recording…</span>';
        try {
            const response = await fetch(app.dataset.issueUrl, {method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf()}, body: new FormData(form)});
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'The issue could not be recorded.');
            cache.delete(currentStudent); notice(payload.message || 'Issue recorded.'); form.reset(); $('idcIssueStudent').value = currentStudent; refreshList();
            const student = await loadDetails(currentStudent); showPanels(student);
        } catch (error) { notice(error.message, true); }
        finally { button.disabled = false; button.innerHTML = '<i class="fas fa-flag"></i> Mark as issue'; }
    });
    $('idcIssueResolve')?.addEventListener('click', async event => {
        const button = event.currentTarget;
        if (!button.dataset.issueId) return;
        button.disabled = true; button.innerHTML = '<span class="idc-loader">Resolving…</span>';
        try {
            const body = new FormData(); body.append('issue_id', button.dataset.issueId);
            const response = await fetch(app.dataset.resolveIssueUrl, {method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf()}, body});
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'The issue could not be resolved.');
            cache.delete(currentStudent); notice(payload.message || 'Issue resolved.'); refreshList();
            const student = await loadDetails(currentStudent); showPanels(student);
        } catch (error) { notice(error.message, true); }
        finally { button.disabled = false; button.innerHTML = '<i class="fas fa-check"></i> Resolve current issue'; }
    });
    app.querySelectorAll('.idc-tab[data-status]').forEach(tab => tab.addEventListener('click', () => {
        if (tab.dataset.status === 'issues') {
            setTimeout(() => {
                $('idcTableTitle').textContent = 'ID cards needing attention';
                $('idcTableSubtitle').textContent = 'Open corrections recorded by authorised staff. Generation stays blocked until resolved.';
            }, 40);
        }
    }));
})();
</script>

{{-- Keep the student details dialog structurally identical to the staff card dialog. --}}
<style>
    /* The staff dialog is the single source of truth for spacing, hierarchy and
       responsive behaviour. These final rules remove the old two-column shell
       which made the student dialog look different. */
    #idcOverlay .idc-details-modal {
        width: min(980px, calc(100vw - 28px));
        max-width: 980px;
        max-height: calc(100vh - 28px);
        display: block;
        overflow: visible;
        padding: 0;
        border: 0;
        background: transparent;
        box-shadow: none;
    }
    /* The staff class is used only for the shared dialog styling. The student
       overlay must still obey its explicit open state, otherwise the staff
       layer's display:flex rule would show an empty dialog on page load. */
    #idcOverlay.sic-dialog-layer:not(.open) { display: none !important; }
    #idcOverlay.sic-dialog-layer.open { display: flex !important; }
    #idcOverlay .idc-details-modal > .sic-dialog {
        display: flex !important;
        flex-direction: column;
        width: 100%;
        max-width: none;
        max-height: calc(100vh - 28px);
        min-height: 0;
        background: #fff;
        border-radius: 16px;
        overflow: hidden !important;
        box-shadow: 0 26px 90px #10283c55;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .idc-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 24px;
        border-bottom: 1px solid #e1eaf2;
        flex: 0 0 auto;
        background: #fff;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .idc-modal-head h3 {
        color: #173b57;
        font-size: 19px;
        line-height: 1.35;
        margin: 6px 0 0;
        font-weight: 700;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .idc-modal-head .idc-modal-kicker {
        color: #607e93;
        font-size: 10px;
        font-weight: 650;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .idc-modal-head .idc-close {
        width: 36px;
        height: 36px;
        border: 1px solid #dce7ef;
        border-radius: 8px;
        background: #f6f9fc !important;
        color: #486b85 !important;
        font-size: 26px;
        line-height: 1;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .sic-dialog-body {
        padding: 24px !important;
        flex: 1 1 auto;
        min-height: 0;
        max-height: none;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .idc-modal-footer {
        display: block !important;
        flex: 0 0 auto;
        padding: 16px 24px !important;
        border-top: 1px solid #e1eaf2;
        background: #fafcfe !important;
    }
    #idcOverlay .idc-details-modal > .sic-dialog > .idc-modal-footer > .idc-modal-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        width: 100%;
    }
    #idcOverlay .idc-details-modal .idc-modal-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }
    #idcOverlay .idc-details-modal #idcGenerateHelp {
        flex: 1 1 230px;
        margin: 0;
        color: #64748b;
        font-size: .82rem;
        line-height: 1.45;
    }
    #idcOverlay .idc-details-modal [data-close-idc] { display: none !important; }
    /* The save action is part of the update-documents form and must remain
       visible after the panel is opened. A legacy rule hid it when the modal
       used a separate toggle, which made the form impossible to submit. */
    #idcOverlay #idcMediaSave {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        width: auto;
        background: #0879b4 !important;
        border: 1px solid #0879b4 !important;
        color: #fff !important;
        text-shadow: none !important;
    }
    #idcOverlay #idcMediaSave i { color: inherit !important; }
    #idcOverlay #idcMediaSave:hover,
    #idcOverlay #idcMediaSave:focus-visible {
        background: #06699e !important;
        border-color: #06699e !important;
        color: #fff !important;
    }
    @media (max-width: 680px) {
        #idcOverlay .idc-details-modal {
            width: calc(100vw - 16px);
            max-height: calc(100vh - 16px);
        }
        #idcOverlay .idc-details-modal > .sic-dialog {
            max-height: calc(100vh - 16px);
        }
        #idcOverlay .idc-details-modal #idcGenerateHelp {
            flex-basis: 100%;
            order: 2;
        }
        #idcOverlay .idc-details-modal .idc-modal-actions {
            width: 100%;
            justify-content: stretch;
            order: 1;
        }
        #idcOverlay .idc-details-modal .idc-modal-actions .sic-button,
        #idcOverlay .idc-details-modal .idc-modal-actions .idc-btn {
            flex: 1 1 calc(50% - 8px);
            min-height: 42px;
        }
        #idcOverlay #idcMediaSave { width: 100%; }
    }
</style>
<script>
    /* The student and staff details dialogs intentionally share one DOM shape.
       Wrapping the existing student content at runtime keeps the existing
       preview/media code intact while making the staff shell and keyboard/mobile
       behaviour identical. */
    (function () {
        function alignStudentDetailsDialog() {
            const overlay = document.getElementById('idcOverlay');
            const outer = overlay && overlay.querySelector('.idc-details-modal');
            const shell = outer && outer.querySelector('.idc-modal-side');
            if (!overlay || !outer || !shell) return;

            shell.classList.add('sic-dialog');

            const header = shell.querySelector('.idc-modal-head');
            const footer = shell.querySelector('.idc-modal-footer');
            if (!header || !footer) return;

            let body = shell.querySelector(':scope > .sic-dialog-body');
            if (!body) {
                body = document.createElement('div');
                body.className = 'sic-dialog-body';
                let node = header.nextSibling;
                while (node && node !== footer) {
                    const next = node.nextSibling;
                    body.appendChild(node);
                    node = next;
                }
                shell.insertBefore(body, footer);
            }

            footer.classList.add('sic-dialog-footer');
            if (!document.getElementById('idcGenerateHelp')) {
                const help = document.createElement('p');
                help.id = 'idcGenerateHelp';
                help.textContent = 'Review the student record before continuing.';
                footer.insertBefore(help, footer.firstChild);
            }
            const actions = footer.querySelector('.idc-modal-actions');
            if (actions) actions.classList.add('sic-dialog-actions');
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', alignStudentDetailsDialog, { once: true });
        } else {
            alignStudentDetailsDialog();
        }
        window.addEventListener('load', alignStudentDetailsDialog, { once: true });
    })();
</script>
<style>
/* Rejections carry their correction note; keep only an existing issue's note and resolve action. */
#idcIssuePanel > .idc-editor-help,
#idcIssuePanel > #idcIssueForm{display:none!important}
</style>
