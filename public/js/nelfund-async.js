(() => {
    'use strict';
    const money = value => '₦' + Number(value || 0).toLocaleString('en-NG', {minimumFractionDigits:2,maximumFractionDigits:2});
    const format = value => Number(value || 0).toLocaleString('en-NG');
    const modified = event => event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0;
    async function json(url, options={}) {
        const headers = {'Accept':'application/json','X-Requested-With':'XMLHttpRequest', ...(options.headers || {})};
        const response = await fetch(url,{credentials:'same-origin',cache:'no-store',...options,headers});
        let payload;
        try { payload=await response.json(); }
        catch (_) { throw new Error(response.status===419 || response.status===401 || response.redirected ? 'Your session has expired. Sign in again.' : 'The page could not load. Please try again.'); }
        if(!response.ok) throw new Error(Object.values(payload.errors || {}).flat()[0] || payload.message || 'The request could not be completed.');
        return payload;
    }
    function updateHistory(url,mode='push') {
        if(!url || mode==='none')return;
        const target=new URL(url,location.href);
        if(target.origin!==location.origin)return;
        if(target.href===location.href)return;
        if(mode==='replace')history.replaceState(null,'',target.href);else history.pushState(null,'',target.href);
    }
    function withQuery(base,params) { const url=new URL(base,location.href);url.search=params.toString();return url; }
    function bindDownloads(root,onError) {
        root.addEventListener('click', async event => {
            const link=event.target.closest('a[data-nfm-download]');
            if(!link || modified(event))return;
            event.preventDefault();if(link.getAttribute('aria-busy')==='true')return;
            const original=link.innerHTML;link.setAttribute('aria-busy','true');link.classList.add('nfm-downloading');
            document.dispatchEvent(new CustomEvent('nelfund:download-status',{detail:{loading:true}}));
            try {
                const response=await fetch(link.href,{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
                if(!response.ok||response.redirected||!response.headers.get('content-disposition'))throw new Error('The download could not be prepared. Please retry.');
                const disposition=response.headers.get('content-disposition');
                const utf=disposition.match(/filename\*=UTF-8''([^;]+)/i),plain=disposition.match(/filename="?([^";]+)"?/i);
                const filename=utf?decodeURIComponent(utf[1]):plain?plain[1]:'nelfund-records.csv';
                const blob=await response.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');
                a.href=url;a.download=filename;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1500);
            }catch(error){onError(error.message);}
            finally{link.innerHTML=original;link.removeAttribute('aria-busy');link.classList.remove('nfm-downloading');document.dispatchEvent(new CustomEvent('nelfund:download-status',{detail:{loading:false}}));}
        });
    }
    window.NelfundAsync={json,money,format,modified,updateHistory,withQuery,bindDownloads};
})();
