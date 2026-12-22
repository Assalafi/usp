(() => {
    'use strict';
    const $ = id => document.getElementById(id);
    const trigger = $('nfmReceiptsButton');
    const dialog = $('nfmReceiptsDialog');
    if (!trigger || !dialog || !window.NelfundAsync) return;
    const {json,format} = window.NelfundAsync;
    const choose = $('nfmReceiptPart'), download = $('nfmReceiptDownload');
    const closeButtons = dialog.querySelectorAll('[data-nfm-receipt-close]');
    let parts = [], completed = new Set(), busy = false, planRequest = null;
    function error(text='') {
        $('nfmReceiptError').textContent=text;
        $('nfmReceiptError').hidden=!text;
    }
    function setBusy(active) {
        busy=active;
        download.disabled=active || !parts.length;
        choose.disabled=active;
        closeButtons.forEach(button=>button.disabled=active);
        download.innerHTML=active?'<span class="nfm-spinner nfm-spinner-small"></span> Preparing…':'<i class="fas fa-download"></i> Download ZIP';
    }
    function selectedPart() { return parts[Number(choose.value)||0]; }
    function updatePart() {
        const part=selectedPart();
        if(!part) return;
        $('nfmReceiptPartCount').textContent=format(part.count)+' individual PDF receipts';
        download.innerHTML='<i class="fas fa-download"></i> '+(parts.length>1?'Download part '+part.part:'Download ZIP');
        $('nfmReceiptFooter').textContent=parts.length>1?format(completed.size)+' of '+format(parts.length)+' ZIP parts downloaded':'Individual PDF receipt for each payment';
    }
    async function open() {
        if(trigger.disabled || dialog.open) return;
        parts=[];completed=new Set();choose.replaceChildren();error();
        $('nfmReceiptPlan').hidden=true;
        $('nfmReceiptEmpty').hidden=true;
        $('nfmReceiptDone').hidden=true;
        $('nfmReceiptProgress').hidden=true;
        $('nfmReceiptLoading').hidden=false;
        $('nfmReceiptFooter').textContent='Finding receipts matching the applied filters';
        setBusy(false);
        dialog.showModal();document.body.classList.add('nfm-dialog-open');
        const controller=new AbortController();planRequest=controller;
        try {
            const data=await json(trigger.dataset.url,{signal:controller.signal});
            if(planRequest!==controller || !dialog.open) return;
            parts=Array.isArray(data.parts)?data.parts:[];
            if(!parts.length) {
                $('nfmReceiptEmpty').hidden=false;
                $('nfmReceiptFooter').textContent='No receipt archive is available for this view.';
                return;
            }
            $('nfmReceiptTotal').textContent=format(data.total);
            $('nfmReceiptSession').textContent=data.session==='all'?'All academic sessions':data.session;
            $('nfmReceiptParts').textContent=format(parts.length)+(parts.length===1?' ZIP':' ZIP parts');
            $('nfmReceiptNote').textContent=parts.length===1
                ?'Download all matching payment receipts, not just the records on the current page.'
                :'This selection is divided into ZIP parts of up to '+format(data.batch_size)+' receipts to keep downloads reliable. Download each part, or narrow your filters for a smaller archive.';
            let offset=0;
            for(let index=0;index<parts.length;index++){
                const part=parts[index], option=document.createElement('option');
                option.value=String(index);
                option.textContent='Part '+format(part.part)+' · Receipts '+format(offset+1)+'–'+format(offset+part.count);
                offset+=part.count;
                choose.append(option);
            }
            $('nfmReceiptPartField').hidden=parts.length===1;
            $('nfmReceiptPlan').hidden=false;
            download.disabled=false;
            updatePart();
        } catch(e) {
            if(e.name!=='AbortError' && planRequest===controller) {
                error(e.message);
                $('nfmReceiptFooter').textContent='Close this window and try again.';
            }
        } finally {
            if(planRequest===controller){planRequest=null;$('nfmReceiptLoading').hidden=true;}
        }
    }
    function close() {
        if(busy)return;
        planRequest?.abort();planRequest=null;dialog.close();
    }
    async function downloadPart() {
        const part=selectedPart(), index=Number(choose.value)||0;
        if(!part || busy)return;
        error();$('nfmReceiptDone').hidden=true;
        $('nfmReceiptProgressText').textContent='Preparing '+format(part.count)+' PDF receipts…';
        $('nfmReceiptProgress').hidden=false;setBusy(true);
        try {
            const response=await fetch(part.url,{credentials:'same-origin',headers:{'Accept':'application/json, application/zip','X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
            const disposition=response.headers.get('content-disposition');
            if(!response.ok || response.redirected || !disposition) {
                const data=await response.json().catch(()=>null);
                throw new Error(data?.message || 'The ZIP could not be prepared. Please try again.');
            }
            const unicode=disposition.match(/filename\*=UTF-8''([^;]+)/i), plain=disposition.match(/filename="?([^";]+)"?/i);
            const filename=unicode?decodeURIComponent(unicode[1]):plain?plain[1]:'NELFUND-receipts-part-'+part.part+'.zip';
            const blob=await response.blob(), objectUrl=URL.createObjectURL(blob), link=document.createElement('a');
            link.href=objectUrl;link.download=filename;document.body.append(link);link.click();link.remove();
            setTimeout(()=>URL.revokeObjectURL(objectUrl),30000);
            completed.add(index);
            const option=choose.options[index];
            if(!option.textContent.endsWith(' · Downloaded'))option.textContent+=' · Downloaded';
            $('nfmReceiptDone').textContent=parts.length===1?'Your ZIP has been prepared and sent to your browser.':'Part '+part.part+' downloaded. '+format(completed.size)+' of '+format(parts.length)+' parts completed.';
            $('nfmReceiptDone').hidden=false;
            if(completed.size<parts.length){
                const next=parts.findIndex((_,i)=>i>index&&!completed.has(i));
                choose.value=String(next>=0?next:parts.findIndex((_,i)=>!completed.has(i)));
            }
        } catch(e) {
            error(e.message);
        } finally {
            $('nfmReceiptProgress').hidden=true;setBusy(false);updatePart();
        }
    }
    trigger.addEventListener('click',open);
    choose.addEventListener('change',updatePart);
    download.addEventListener('click',downloadPart);
    closeButtons.forEach(button=>button.addEventListener('click',close));
    dialog.addEventListener('cancel',event=>{event.preventDefault();close();});
    dialog.addEventListener('close',()=>document.body.classList.remove('nfm-dialog-open'));
})();
