@if (in_array(strtoupper((string) session('username')), ['SP11913', 'SU'], true))
    <div id="importPayment" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="importPaymentLabel" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <div>
                        <h5 class="modal-title mb-1" id="importPaymentLabel">Upload payment records</h5>
                        <small>Import payment records into the collection.</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ url('/upload-payment') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="paymentUploadService">Service</label>
                            <select class="form-select" name="service" id="paymentUploadService" required>
                                <option value="">Select service</option>
                                <option value="school fees">School Fees</option>
                                <option value="hostel fees">Hostel Fees</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="paymentUploadType">Payment type</label>
                            <select class="form-select" name="upload_type" id="paymentUploadType" required>
                                <option value="">Select payment type</option>
                                <option value="full">Full Payment</option>
                                <option value="part">Part Payment</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="paymentUploadSponsor">Sponsor</label>
                            <select class="form-select" name="sponsor" id="paymentUploadSponsor" required>
                                <option value="">Select sponsor</option>
                                <option value="self sponsor">Self Sponsor</option>
                                <option value="nelfund">NELFUND</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="paymentUploadSession">Session</label>
                            <select class="form-select" name="session" id="paymentUploadSession" required>
                                <option value="">Select session</option>
                                @foreach (($session ?? collect()) as $sessionOption)
                                    <option value="{{ $sessionOption->title }}" {{ $sessionOption->title === ($fees_session ?? session('system_session')) ? 'selected' : '' }}>{{ $sessionOption->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="paymentUploadFile">Excel file</label>
                            <input type="file" name="file" id="paymentUploadFile" accept=".xlsx,.xls" class="form-control" required>
                        </div>
                        <div class="alert alert-warning mb-0" role="alert">
                            Confirm the service, payment type, sponsor and session before uploading. The imported records will appear in this collection.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i> Upload records</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

<details class="fw-tools-panel" id="offlineTools"><summary>Record an offline transfer payment</summary>
@if ($isAdmin)
<!-- Offline Payment Creation Section -->
<div class="col-sm-12">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="fas fa-money-check-alt me-2"></i>Create Offline Payment</h5>
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#offlinePaymentSection">
                <i class="fas fa-chevron-down"></i> Toggle
            </button>
        </div>
        <div class="collapse show" id="offlinePaymentSection">
            <div class="card-block">
                <p class="text-muted mb-3">For students/applicants who already paid offline (cash, bank transfer). Creating a payment here allows them to skip the online payment step.</p>
                <div class="row mb-3">
                    <div class="col-md-5">
                        <div class="input-group">
                            <input type="text" id="offlineSearch" class="form-control" placeholder="Search by name, username, ID number or email...">
                            <button class="btn btn-primary" id="offlineSearchBtn" type="button">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <span id="offlineResultCount" class="badge bg-secondary mt-2 d-inline-block"></span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="offlinePaymentTable">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Username / Email</th>
                                <th>Account Type</th>
                                <th>Faculty</th>
                                <th>Department</th>
                                <th>Payment Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="offlinePaymentBody">
                            <tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-search me-2"></i>Search for a student or transfer applicant above</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
</details>
@if ($isAdmin)
<section class="fr-rrr-check" aria-labelledby="feesDueRrrTitle">
    <div class="fr-rrr-check-head">
        <span class="fr-rrr-check-icon" aria-hidden="true"><i class="fas fa-receipt"></i></span>
        <div>
            <h2 id="feesDueRrrTitle">Verify an RRR</h2>
            <p>Check whether the RRR is recognised under the University of Maiduguri Remita account or saved on the portal. If another institution issued it, this check may not identify that school.</p>
        </div>
    </div>
    <form id="feesDueRrrForm" class="fr-rrr-form" action="{{ route('fees-due.rrr-lookup') }}" method="GET" novalidate>
        <label for="feesDueRrrInput">Remita reference (RRR)</label>
        <div class="fr-rrr-input-row">
            <input id="feesDueRrrInput" name="rrr" type="text" inputmode="numeric" autocomplete="off" maxlength="12" placeholder="Enter 12 digits" aria-describedby="feesDueRrrHint" required>
            <button id="feesDueRrrButton" type="submit"><i class="fas fa-search" aria-hidden="true"></i><span>Check payment</span></button>
        </div>
        <small id="feesDueRrrHint">The details will load automatically when all 12 digits are entered.</small>
        <p id="feesDueRrrStatus" class="fr-rrr-status" role="status" aria-live="polite"></p>
    </form>
    <div id="feesDueRrrResult" class="fr-rrr-result" hidden aria-live="polite">
        <div id="feesDueRrrOutcome" class="fr-rrr-outcome">
            <span class="fr-rrr-outcome-mark" aria-hidden="true"><i></i></span>
            <div><strong id="feesDueRrrOutcomeTitle"></strong><p id="feesDueRrrOutcomeText"></p></div>
        </div>
        <section id="feesDueRrrSource" class="fr-rrr-source is-unknown" aria-live="polite">
            <span class="fr-rrr-source-icon" aria-hidden="true"><i class="fas fa-location-crosshairs"></i></span>
            <div class="fr-rrr-source-copy"><small>SCHOOL SOURCE</small><strong id="feesDueRrrSourceName">School source not identified</strong><span id="feesDueRrrSourceMessage"></span></div>
            <span id="feesDueRrrSourceBadge" class="fr-rrr-source-badge">Not confirmed</span>
        </section>
        <section class="fr-rrr-merchant" aria-label="Remita merchant account used for this check">
            <span class="fr-rrr-merchant-icon" aria-hidden="true"><i class="fas fa-building-columns"></i></span>
            <div class="fr-rrr-merchant-copy"><small>MERCHANT ACCOUNT USED FOR THIS CHECK</small><strong id="feesDueRrrMerchantName">University of Maiduguri (UNIMAID)</strong><span id="feesDueRrrMerchantId"></span></div>
            <span class="fr-rrr-merchant-badge"><i class="fas fa-shield-alt" aria-hidden="true"></i> Account checked</span>
        </section>
        <div class="fr-rrr-result-grid">
            <section class="fr-rrr-info"><h3>What Remita reports</h3><div id="feesDueRrrGateway" class="fr-rrr-details"></div></section>
            <section class="fr-rrr-info"><h3>Portal record</h3><div id="feesDueRrrPortal" class="fr-rrr-details"></div></section>
        </div>
        <div id="feesDueRrrComparison" class="fr-rrr-comparison" hidden></div>
    </div>
</section>
<style>
.fr-rrr-check{margin:0 auto 18px;max-width:1750px;padding:20px 22px;background:#fff;border:1px solid #e3eaf2;border-radius:16px;box-shadow:0 8px 24px rgba(28,51,82,.06);color:#24334d;font:13px/1.5 ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
.fr-rrr-check *{box-sizing:border-box}.fr-rrr-check h2,.fr-rrr-check h3,.fr-rrr-check p{margin:0;color:inherit;font-family:inherit}
.fr-rrr-check-head{display:flex;align-items:flex-start;gap:13px}.fr-rrr-check-icon{width:42px;height:42px;flex:0 0 42px;border-radius:12px;display:grid;place-items:center;background:#eef3ff;color:#5650d9;font-size:17px}
.fr-rrr-check-head h2{font-size:17px;font-weight:750;letter-spacing:-.3px}.fr-rrr-check-head p{margin-top:4px;max-width:850px;color:#69768c;font-size:12px}
.fr-rrr-form{margin:18px 0 0;max-width:640px}.fr-rrr-form label{display:block;margin:0 0 6px;color:#485772;font-size:11px;font-weight:700}.fr-rrr-input-row{display:flex;gap:9px}.fr-rrr-input-row input{min-width:0;flex:1;height:44px;padding:0 13px;border:1px solid #d6deeb;border-radius:9px;color:#263550;font:inherit;font-size:14px;letter-spacing:.06em}.fr-rrr-input-row input:focus{outline:3px solid #dcd9ff;border-color:#625cff}.fr-rrr-input-row button{height:44px;padding:0 15px;border:0;border-radius:9px;background:#5d56e8;color:#fff;font:inherit;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:8px;white-space:nowrap;cursor:pointer}.fr-rrr-input-row button:disabled{opacity:.6;cursor:wait}.fr-rrr-form>small{display:block;margin-top:6px;color:#8993a5;font-size:10px}.fr-rrr-status{margin-top:8px;color:#53637c;font-size:11px}.fr-rrr-status:empty{display:none}.fr-rrr-status.is-error{color:#b53f4f}.fr-rrr-status.is-loading{color:#5751d8}
.fr-rrr-result{margin-top:18px;padding-top:17px;border-top:1px solid #edf0f5}.fr-rrr-outcome{display:flex;align-items:flex-start;gap:11px;padding:13px 15px;border:1px solid #dfe6ef;border-radius:11px;background:#f7f9fc}.fr-rrr-outcome-mark{width:25px;height:25px;display:grid;place-items:center;border-radius:50%;background:#e8ecf4;color:#64718a;flex:0 0 25px}.fr-rrr-outcome strong{display:block;font-size:13px}.fr-rrr-outcome p{margin-top:3px;color:#68758b;font-size:11px}.fr-rrr-outcome.is-paid{background:#effaf4;border-color:#cfead9}.fr-rrr-outcome.is-paid .fr-rrr-outcome-mark{background:#d9f2e2;color:#19824e}.fr-rrr-outcome.is-pending{background:#fff8e9;border-color:#f3e2b9}.fr-rrr-outcome.is-pending .fr-rrr-outcome-mark{background:#ffedc4;color:#9c6b0c}.fr-rrr-outcome.is-failed,.fr-rrr-outcome.is-review{background:#fff3f2;border-color:#f3d4d0}.fr-rrr-outcome.is-failed .fr-rrr-outcome-mark,.fr-rrr-outcome.is-review .fr-rrr-outcome-mark{background:#ffe0dc;color:#b74538}.fr-rrr-outcome.is-unavailable{background:#f5f7fa}
.fr-rrr-merchant{display:flex;align-items:center;gap:12px;margin-top:12px;padding:13px 15px;border:1px solid #cfe4f2;border-radius:11px;background:linear-gradient(110deg,#f1f8fc,#f8fbfd)}.fr-rrr-merchant-icon{width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:10px;background:#dceefa;color:#096c9e;font-size:16px}.fr-rrr-merchant-copy{min-width:0;display:flex;flex:1;flex-direction:column}.fr-rrr-merchant-copy small{color:#64758b;font-size:9px;font-weight:800;letter-spacing:.09em}.fr-rrr-merchant-copy strong{margin-top:2px;color:#17354d;font-size:14px;font-weight:800;overflow-wrap:anywhere}.fr-rrr-merchant-copy span{margin-top:2px;color:#61748a;font-size:11px}.fr-rrr-merchant-badge{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid #cde6d8;border-radius:999px;background:#effaf4;color:#26734c;font-size:10px;font-weight:750;white-space:nowrap}
.fr-rrr-source{display:flex;align-items:center;gap:12px;margin-top:12px;padding:14px 15px;border:1px solid #f0dfba;border-radius:11px;background:#fffaf0}.fr-rrr-source-icon{width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:10px;background:#ffefcc;color:#936611;font-size:16px}.fr-rrr-source-copy{min-width:0;display:flex;flex:1;flex-direction:column}.fr-rrr-source-copy small{color:#7b6a4c;font-size:9px;font-weight:800;letter-spacing:.09em}.fr-rrr-source-copy strong{margin-top:2px;color:#674b16;font-size:14px;font-weight:800;overflow-wrap:anywhere}.fr-rrr-source-copy span{margin-top:3px;color:#74664d;font-size:11px}.fr-rrr-source-badge{padding:6px 9px;border:1px solid #efdfbd;border-radius:999px;background:#fff;color:#85651f;font-size:10px;font-weight:750;white-space:nowrap}.fr-rrr-source.is-known{border-color:#cde6d8;background:#f1faf5}.fr-rrr-source.is-known .fr-rrr-source-icon{background:#daf2e3;color:#1c8050}.fr-rrr-source.is-known .fr-rrr-source-copy small{color:#4d7964}.fr-rrr-source.is-known .fr-rrr-source-copy strong{color:#185b3c}.fr-rrr-source.is-known .fr-rrr-source-copy span{color:#527362}.fr-rrr-source.is-known .fr-rrr-source-badge{border-color:#cde6d8;color:#26734c}
.fr-rrr-result-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:12px}.fr-rrr-info{min-width:0;border:1px solid #e5eaf1;border-radius:11px;padding:14px}.fr-rrr-info h3{font-size:12px;font-weight:750;margin-bottom:10px}.fr-rrr-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.fr-rrr-detail{min-width:0;padding:9px 10px;border-radius:8px;background:#f7f9fc}.fr-rrr-detail small{display:block;color:#8993a5;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.fr-rrr-detail span{display:block;margin-top:3px;color:#33435e;font-size:11px;font-weight:650;overflow-wrap:anywhere}.fr-rrr-comparison{margin-top:11px;padding:11px 13px;border-radius:9px;background:#f0f5fb;color:#53637b;font-size:11px}.fr-rrr-comparison.is-warning{background:#fff6e7;color:#805d20}.fr-rrr-comparison.is-success{background:#effaf4;color:#26734c}
@media(max-width:650px){.fr-rrr-check{padding:16px 14px;margin:0 0 14px;border-radius:12px}.fr-rrr-check-head{gap:10px}.fr-rrr-check-head p{font-size:11px}.fr-rrr-form{margin-top:14px}.fr-rrr-input-row{flex-direction:column}.fr-rrr-input-row button{width:100%}.fr-rrr-result-grid{grid-template-columns:1fr}.fr-rrr-details{grid-template-columns:1fr 1fr}.fr-rrr-merchant,.fr-rrr-source{flex-wrap:wrap;align-items:flex-start}.fr-rrr-merchant-copy,.fr-rrr-source-copy{flex-basis:calc(100% - 54px)}.fr-rrr-merchant-badge,.fr-rrr-source-badge{margin-left:50px}}
</style>
<script>
(function(){
    const form=document.getElementById('feesDueRrrForm');
    if(!form)return;
    const input=document.getElementById('feesDueRrrInput');
    const button=document.getElementById('feesDueRrrButton');
    const status=document.getElementById('feesDueRrrStatus');
    const result=document.getElementById('feesDueRrrResult');
    const outcome=document.getElementById('feesDueRrrOutcome');
    const title=document.getElementById('feesDueRrrOutcomeTitle');
    const message=document.getElementById('feesDueRrrOutcomeText');
    const gatewayBox=document.getElementById('feesDueRrrGateway');
    const portalBox=document.getElementById('feesDueRrrPortal');
    const merchantName=document.getElementById('feesDueRrrMerchantName');
    const merchantId=document.getElementById('feesDueRrrMerchantId');
    const source=document.getElementById('feesDueRrrSource');
    const sourceName=document.getElementById('feesDueRrrSourceName');
    const sourceMessage=document.getElementById('feesDueRrrSourceMessage');
    const sourceBadge=document.getElementById('feesDueRrrSourceBadge');
    const comparison=document.getElementById('feesDueRrrComparison');
    let timer=null,controller=null,lastChecked='';
    const money=value=>{const n=Number(value);return Number.isFinite(n)?new Intl.NumberFormat('en-NG',{style:'currency',currency:'NGN',minimumFractionDigits:2}).format(n):'Not provided by Remita';};
    const value=(item,fallback='Not provided')=>item===null||item===undefined||String(item).trim()===''?fallback:String(item);
    const dateLabel=item=>{if(!item)return 'Not provided';const d=new Date(item);return Number.isNaN(d.getTime())?String(item):new Intl.DateTimeFormat('en-GB',{dateStyle:'medium',timeStyle:'short'}).format(d);};
    function setStatus(text,kind){status.textContent=text||'';status.className='fr-rrr-status'+(kind?' is-'+kind:'');}
    function addDetails(target,items){target.replaceChildren();items.forEach(([label,text])=>{if(text===null||text===undefined||text==='')return;const cell=document.createElement('div');cell.className='fr-rrr-detail';const key=document.createElement('small');key.textContent=label;const val=document.createElement('span');val.textContent=String(text);cell.append(key,val);target.append(cell);});}
    function present(data){
        const states={paid:['Payment completed','Remita confirms that the reference was paid.','paid'],pending:['Payment still waiting','Remita has not confirmed payment yet.','pending'],failed:['Payment not completed','Remita does not show a successful payment for this reference.','failed'],review:['Staff review needed','The details returned by Remita need to be checked before anyone treats this as paid.','review'],unavailable:['Could not check right now','Remita could not be reached. No portal record was changed. Please try again shortly.','unavailable']};
        const state=states[data.state]||states.unavailable;title.textContent=state[0];message.textContent=data.message||state[1];outcome.className='fr-rrr-outcome is-'+state[2];const mark=outcome.querySelector('.fr-rrr-outcome-mark i');if(mark)mark.className='fas '+(state[2]==='paid'?'fa-check':(state[2]==='pending'?'fa-clock':(state[2]==='failed'?'fa-xmark':(state[2]==='review'?'fa-triangle-exclamation':'fa-circle-info'))));
        const g=data.gateway||{},p=data.portal||{},merchant=data.merchant||{};
        merchantName.textContent=merchant.name||'University of Maiduguri (UNIMAID)';
        merchantId.textContent=merchant.id?'Remita merchant ID: '+merchant.id:'Merchant ID is not configured';
        if(p.found){sourceName.textContent='University of Maiduguri (UNIMAID)';sourceMessage.textContent='A matching payment record was found in the university portal.';sourceBadge.textContent='Portal match';source.className='fr-rrr-source is-known';}
        else if(data.state==='paid'){sourceName.textContent='University of Maiduguri (UNIMAID)';sourceMessage.textContent='Remita confirms this RRR under the university merchant account shown below.';sourceBadge.textContent='Confirmed by Remita';source.className='fr-rrr-source is-known';}
        else{sourceName.textContent='School source not identified';sourceBadge.textContent='Not confirmed';source.className='fr-rrr-source is-unknown';sourceMessage.textContent=data.state==='failed'?'This RRR was not confirmed under the UNIMAID merchant account. It may belong to another institution. Check the receipt or ask the issuing institution to confirm it.':(data.state==='pending'?'Remita has not confirmed this RRR under the UNIMAID merchant account yet. Its source is not confirmed.':(data.state==='review'?'The returned details need staff review before the issuing institution can be confirmed.':'The RRR could not be checked right now, so its issuing institution is not confirmed. Please try again later.'));}
        addDetails(gatewayBox,[['RRR',g.rrr],['Payment status',state[0]],['Amount received',g.amount===null||g.amount===undefined?'Not provided by Remita':money(g.amount)],['Name on payment',g.payerName],['Email',g.payerEmail],['Phone',g.payerPhone],['Date paid',dateLabel(g.paymentDate)],['Payment type',p.found?p.description:null],['Remita service code',g.serviceTypeId],['Payment channel',g.paymentChannel],['Remita order number',g.orderId]]);
        addDetails(portalBox,p.found?[
            ['Portal record','Found'+(Number(p.count)>1?' · '+p.count+' records use this RRR':'')],['Payer',p.payerName||p.studentId||p.account],['Student ID',p.studentId],['Portal status',p.status],['Payment description',p.description],['Academic session',p.session],['Recorded amount',p.amount===null||p.amount===undefined?'Not available':money(p.amount)],['Base fee',p.baseAmount===null||p.baseAmount===undefined?'':money(p.baseAmount)],['Additional charge',p.surcharge===null||p.surcharge===undefined?'':money(p.surcharge)],['Account email',p.email],['Account phone',p.phone],['Recorded date',dateLabel(p.createdAt)],['Portal invoice number',p.id],['Remita order number',p.orderId],['Remita service code',p.serviceTypeId],['Payment method',p.paymentMethod]
        ]:[['Portal record','Not found'],['What this means','This RRR is not currently saved in the portal payment records.']]);
        const notes=[];
        if(!p.found&&data.state==='paid')notes.push('Remita confirms payment, but the portal has no matching record. An authorised officer can record it from Admin payments.');
        if(p.found&&data.state==='paid'&&String(p.status||'').toLowerCase()!=='paid')notes.push('Remita confirms payment, but the portal record is not marked as paid. Ask Accounts to review the record.');
        if(p.found&&data.state!=='paid'&&String(p.status||'').toLowerCase()==='paid')notes.push('The portal says this payment is paid, but Remita is not confirming it as paid right now. Ask Accounts to review before making any changes.');
        if(p.found&&data.comparison?.amountMatches===true)notes.push('The amount in Remita matches the amount recorded on the portal.');
        if(p.found&&data.comparison?.amountMatches===false)notes.push('The Remita amount differs from the portal record. Ask Accounts to review it; this check did not change either record.');
        if(p.found&&data.comparison?.serviceMatches===false)notes.push('The payment type in Remita differs from the portal record. Ask Accounts to review it.');
        if(Number(p.count)>1)notes.push('More than one portal record uses this RRR. Ask Accounts to review the duplicate records.');
        comparison.hidden=notes.length===0;comparison.textContent=notes.join(' ');comparison.className='fr-rrr-comparison'+(notes.some(x=>x.includes('differs')||x.includes('More than'))?' is-warning':(p.found&&data.state==='paid'?' is-success':''));
        result.hidden=false;
    }
    async function lookup(){
        const rrr=input.value.trim();if(!/^\d{12}$/.test(rrr)){setStatus('Enter the full 12-digit RRR to check a payment.','error');input.focus();return;}
        if(controller)controller.abort();const requestController=new AbortController();controller=requestController;lastChecked=rrr;button.disabled=true;button.innerHTML='<i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>Checking Remita…</span>';result.hidden=true;setStatus('Checking this reference with Remita and the portal records…','loading');
        try{const url=new URL(form.action,window.location.origin);url.searchParams.set('rrr',rrr);const response=await fetch(url.toString(),{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',signal:requestController.signal});const data=await response.json().catch(()=>({}));if(!response.ok)throw new Error(data.message||'The reference could not be checked.');present(data);setStatus('Check complete. No payment records were changed.','');}
        catch(error){if(error.name==='AbortError')return;result.hidden=true;setStatus(error.message||'Could not check this reference. Please try again shortly.','error');}
        finally{if(controller===requestController){button.disabled=false;button.innerHTML='<i class="fas fa-search" aria-hidden="true"></i><span>Check payment</span>';}}
    }
    form.addEventListener('submit',event=>{event.preventDefault();if(timer)clearTimeout(timer);lookup();});
    input.addEventListener('input',()=>{input.value=input.value.replace(/\D/g,'').slice(0,12);if(controller)controller.abort();lastChecked='';result.hidden=true;if(timer)clearTimeout(timer);if(input.value.length===12){setStatus('Checking the 12-digit reference…','loading');timer=setTimeout(()=>{if(input.value.length===12&&input.value!==lastChecked)lookup();},300);}else setStatus(input.value.length?'Enter '+(12-input.value.length)+' more digit'+(12-input.value.length===1?'':'s')+'.':'','');});
})();
</script>
<!-- Bulk Verify RRR Modal -->
<div id="bulkVerifyModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Verify RRR</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="card">
                <div class="card-body">
                    <p>Select a service type to verify all RRRs for that service. This will check payment status for all
                        invoices and update their status accordingly (Paid, Pending, Invalid, Unpaid).</p>
                    <form id="bulkVerifyForm" action="{{ route('admin.bulk_verify_progress') }}" method="GET">
                        <div class="form-group">
                            <label for="serviceTypeSelect">Service Type</label>
                            <select name="serviceTypeId" id="serviceTypeSelect" class="form-control" required>
                                <option value="">-- Select Service Type --</option>
                                @php
                                    $serviceTypes = \Illuminate\Support\Facades\Cache::remember('fees_payment_service_options', 3600, fn () => DB::table('invoices')
                                        ->select('serviceTypeId', 'description')
                                        ->whereNotNull('rrr')
                                        ->distinct()
                                        ->get());
                                @endphp
                                @foreach ($serviceTypes as $serviceType)
                                    <option value="{{ $serviceType->serviceTypeId }}">
                                        {{ $serviceType->description }} ({{ $serviceType->serviceTypeId }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mt-3">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Process Verification</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Create Offline Payment Modal -->
<div id="createOfflinePaymentModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Create Offline Payment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="createOfflineForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong id="modalUserName"></strong><br>
                        <small id="modalUserInfo" class="text-muted"></small>
                    </div>
                    <input type="hidden" name="user_id" id="modalUserId">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Fee Type <span class="text-danger">*</span></label>
                        <select name="fee_type" id="modalFeeType" class="form-control" required>
                            <option value="">-- Select Fee Type --</option>
                            <optgroup label="Change of Course (Departmental)" id="cocOptions">
                                <option value="coc_voluntary">Voluntary Transfer</option>
                                <option value="coc_obligatory">Obligatory Transfer</option>
                            </optgroup>
                            <optgroup label="Inter-University Transfer" id="iutOptions">
                                <option value="iut_nigeria">Within Nigeria</option>
                                <option value="iut_abroad">From Abroad</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Amount (₦)</label>
                        <input type="text" id="modalAmountDisplay" class="form-control" readonly style="background:#f0f0f0; font-weight:bold; font-size:18px;">
                        <small class="text-muted">Amount is set automatically based on fee type from system settings</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Payment Reference / Teller No <span class="text-danger">*</span></label>
                        <input type="text" name="payment_reference" id="modalReference" class="form-control" required placeholder="Bank teller number or receipt reference">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Upload Receipt (Optional)</label>
                        <input type="file" name="payment_receipt" id="modalReceipt" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        <small class="text-muted">JPG, PNG or PDF, max 5MB</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="createPaymentBtn">
                        <i class="fas fa-check me-1"></i> Create Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    var feeAmounts = {
        coc_voluntary: {{ \App\Http\Controllers\SystemSettingsController::get('change_of_course_fee_voluntary', 100000) }},
        coc_obligatory: {{ \App\Http\Controllers\SystemSettingsController::get('change_of_course_fee_obligatory', 50000) }},
        iut_nigeria: {{ \App\Http\Controllers\SystemSettingsController::get('inter_university_transfer_fee_nigeria', 150000) }},
        iut_abroad: {{ \App\Http\Controllers\SystemSettingsController::get('inter_university_transfer_fee_abroad', 250000) }}
    };

    function searchUsers() {
        var q = $('#offlineSearch').val().trim();
        if (q.length < 2) { alert('Enter at least 2 characters to search'); return; }
        $('#offlinePaymentBody').html('<tr><td colspan="8" class="text-center py-4"><i class="fas fa-spinner fa-spin me-2"></i>Searching...</td></tr>');
        $.ajax({
            url: '/offline-payments/search',
            type: 'GET',
            data: { q: q },
            success: function(data) {
                if (data.length === 0) {
                    $('#offlinePaymentBody').html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-2"></i>No users found</td></tr>');
                    $('#offlineResultCount').text('0 results');
                    return;
                }
                $('#offlineResultCount').text(data.length + ' result(s)');
                var html = '';
                $.each(data, function(i, row) {
                    var paidBadges = '';
                    if (row.has_paid_coc) paidBadges += '<span class="badge bg-success me-1">COC Paid</span>';
                    if (row.has_paid_iut) paidBadges += '<span class="badge bg-success me-1">IUT Paid</span>';
                    if (!paidBadges) paidBadges = '<span class="badge bg-warning text-dark">No Payment</span>';
                    var typeBadge = row.type == 'student' ? '<span class="badge bg-info">Student</span>' : '<span class="badge bg-primary">Transfer</span>';
                    html += '<tr>';
                    html += '<td>'+(i+1)+'</td>';
                    html += '<td><strong>'+row.name+'</strong></td>';
                    html += '<td>'+row.identifier+'</td>';
                    html += '<td>'+typeBadge+'</td>';
                    html += '<td>'+(row.faculty || '-')+'</td>';
                    html += '<td>'+(row.department || '-')+'</td>';
                    html += '<td>'+paidBadges+'</td>';
                    html += '<td><button class="btn btn-sm btn-success openCreatePayment" data-uid="'+row.user_id+'" data-name="'+row.name+'" data-identifier="'+row.identifier+'" data-type="'+row.type+'"><i class="fas fa-plus-circle me-1"></i>Create Payment</button></td>';
                    html += '</tr>';
                });
                $('#offlinePaymentBody').html(html);
            },
            error: function() {
                $('#offlinePaymentBody').html('<tr><td colspan="8" class="text-center text-danger py-4"><i class="fas fa-exclamation-triangle me-2"></i>Error searching</td></tr>');
            }
        });
    }

    $('#offlineSearchBtn').click(searchUsers);
    $('#offlineSearch').on('keypress', function(e) { if(e.which==13) searchUsers(); });

    $(document).on('click', '.openCreatePayment', function() {
        var btn = $(this);
        $('#modalUserName').text(btn.data('name'));
        $('#modalUserInfo').text(btn.data('type') == 'student' ? 'Student — ' + btn.data('identifier') : 'Transfer Applicant — ' + btn.data('identifier'));
        $('#modalUserId').val(btn.data('uid'));
        $('#modalFeeType').val('');
        $('#modalAmountDisplay').val('');
        $('#modalReference').val('');
        $('#modalReceipt').val('');
        // Show relevant options based on user type
        if (btn.data('type') == 'student') {
            $('#cocOptions').show();
            $('#iutOptions').hide();
        } else {
            $('#cocOptions').hide();
            $('#iutOptions').show();
        }
        var modal = new bootstrap.Modal(document.getElementById('createOfflinePaymentModal'));
        modal.show();
    });

    $('#modalFeeType').on('change', function() {
        var val = $(this).val();
        if (val && feeAmounts[val]) {
            $('#modalAmountDisplay').val('₦' + Number(feeAmounts[val]).toLocaleString('en-NG', {minimumFractionDigits:2}));
        } else {
            $('#modalAmountDisplay').val('');
        }
    });

    $('#createOfflineForm').on('submit', function(e) {
        e.preventDefault();
        if (!$('#modalFeeType').val()) { alert('Please select a fee type'); return; }
        if (!$('#modalReference').val().trim()) { alert('Please enter a payment reference'); return; }
        var formData = new FormData(this);
        $('#createPaymentBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Creating...');
        $.ajax({
            url: '/offline-payments/confirm',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            success: function(res) {
                bootstrap.Modal.getInstance(document.getElementById('createOfflinePaymentModal')).hide();
                alert(res.message || 'Payment created successfully!');
                searchUsers();
            },
            error: function(xhr) {
                var msg = xhr.responseJSON ? (xhr.responseJSON.error || xhr.responseJSON.message || 'Error') : 'Server error';
                alert('Error: ' + msg);
            },
            complete: function() {
                $('#createPaymentBtn').prop('disabled', false).html('<i class="fas fa-check me-1"></i> Create Payment');
            }
        });
    });
});
</script>


<!-- Export Active Unpaid Students Modal -->
<div class="modal fade" id="exportUnpaidStudentsModal" tabindex="-1" role="dialog" aria-labelledby="exportUnpaidStudentsLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <div>
                    <h5 class="modal-title mb-1" id="exportUnpaidStudentsLabel">Export students with outstanding fees</h5>
                    <small class="text-dark">Use any combination of filters. The workbook includes the matching students and a totals summary.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="exportUnpaidStudentsForm" action="{{ route('admin.receipts.export_unpaid_students') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border mb-3">
                        <i class="fas fa-info-circle text-primary me-1"></i>
                        Unpaid records include active students with a result or session-history record in the selected session.
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label" for="exportUnpaidSession">Session <span class="text-danger">*</span></label>
                            <select class="form-control" id="exportUnpaidSession" name="session" required>
                                <option value="">Select session</option>
                                @foreach ($session as $sessionOption)
                                    <option value="{{ $sessionOption->title }}" {{ $sessionOption->title === ($fees_session ?? session('system_session')) ? 'selected' : '' }}>{{ $sessionOption->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="exportUnpaidSponsor">Sponsor</label>
                            <select class="form-control" id="exportUnpaidSponsor" name="fees_type">
                                <option value="">All sponsors</option>
                                <option value="nelfund">NELFUND</option>
                                <option value="others">Others (Self-sponsored)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="facultyexportUnpaid">Faculty</label>
                            <select class="form-control faculty" lang="exportUnpaid" id="facultyexportUnpaid" name="faculty">
                                <option value="">All faculties</option>
                                @foreach (($faculty ?? collect()) as $facultyOption)
                                    <option value="{{ $facultyOption->code }}">{{ $facultyOption->title }} ({{ $facultyOption->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="departmentexportUnpaid">Department</label>
                            <select class="form-control department" lang="exportUnpaid" id="departmentexportUnpaid" name="department">
                                <option value="">All departments</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="programexportUnpaid">Programme</label>
                            <select class="form-control" id="programexportUnpaid" name="program">
                                <option value="">All programmes</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="levelExportUnpaid">Level</label>
                            <select class="form-control" id="levelExportUnpaid" name="level">
                                <option value="">All levels</option>
                                @foreach (($exportLevels ?? collect()) as $exportLevel)
                                    <option value="{{ $exportLevel }}">{{ $exportLevel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-3"><i class="fas fa-file-excel me-1"></i>The exported workbook contains the filtered rows, totals, filters used, and outstanding amount summary.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning" id="exportUnpaidStudentsButton">
                        <i class="fas fa-file-excel me-1"></i> Export Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Export Paid Students Modal -->
<div class="modal fade" id="exportPaidStudentsModal" tabindex="-1" role="dialog" aria-labelledby="exportPaidStudentsLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <div>
                    <h5 class="modal-title mb-1" id="exportPaidStudentsLabel">Export students who paid</h5>
                    <small>Filter the paid programme-fee records before downloading the workbook.</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="exportPaidStudentsForm" action="{{ route('admin.receipts.export_paid_students') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label" for="exportPaidSession">Session <span class="text-danger">*</span></label>
                            <select class="form-control" id="exportPaidSession" name="session" required>
                                <option value="">Select session</option>
                                @foreach ($session as $sessionOption)
                                    <option value="{{ $sessionOption->title }}" {{ $sessionOption->title === ($fees_session ?? session('system_session')) ? 'selected' : '' }}>{{ $sessionOption->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="exportPaidSponsor">Sponsor</label>
                            <select class="form-control" id="exportPaidSponsor" name="fees_type">
                                <option value="">All sponsors</option>
                                <option value="nelfund">NELFUND</option>
                                <option value="others">Others (Self-sponsored)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="facultyexportPaid">Faculty</label>
                            <select class="form-control faculty" lang="exportPaid" id="facultyexportPaid" name="faculty">
                                <option value="">All faculties</option>
                                @foreach (($faculty ?? collect()) as $facultyOption)
                                    <option value="{{ $facultyOption->code }}">{{ $facultyOption->title }} ({{ $facultyOption->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="departmentexportPaid">Department</label>
                            <select class="form-control department" lang="exportPaid" id="departmentexportPaid" name="department">
                                <option value="">All departments</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="programexportPaid">Programme</label>
                            <select class="form-control" id="programexportPaid" name="program">
                                <option value="">All programmes</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="levelExportPaid">Level</label>
                            <select class="form-control" id="levelExportPaid" name="level">
                                <option value="">All levels</option>
                                @foreach (($exportLevels ?? collect()) as $exportLevel)
                                    <option value="{{ $exportLevel }}">{{ $exportLevel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-3"><i class="fas fa-file-excel me-1"></i>With a faculty, department, programme or level selected, the workbook includes matching students even when they have no payment. IDs follow NN/NN/NN/NNNN, with an optional final letter; records without a valid matric number are omitted. Each row is marked No payment, Partially paid, Fully paid or Overpaid, with a complete summary.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="exportPaidStudentsForm" class="btn btn-success">
                        <i class="fas fa-file-excel me-1"></i> Export Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif


