(() => {
    'use strict';
    const $=id=>document.getElementById(id);
    const root=$('nfDashboard'),async=window.NelfundAsync;
    if(!root||!async)return;
    const form=$('nfDashboardFilter'),select=$('nfDashboardSession'),region=$('nfDashboardContent'),results=$('nfDashboardResults');
    let active, lastUrl=location.href, retryUrl=lastUrl;
    function error(message){$('nfDashboardErrorText').textContent=message||'';$('nfDashboardError').hidden=!message;}
    function setBusy(busy){region.setAttribute('aria-busy',String(busy));$('nfDashboardLoading').hidden=!busy;form.querySelector('button[type="submit"]').disabled=busy;}
    async function load(url,historyMode='push'){
        retryUrl=url;if(active)active.abort();const controller=new AbortController();active=controller;setBusy(true);error('');
        const params=new URL(url,location.href).searchParams;const endpoint=async.withQuery(root.dataset.overviewUrl,params);
        try{const data=await async.json(endpoint,{signal:controller.signal});if(active!==controller)return;results.innerHTML=data.html;select.value=data.session;lastUrl=async.withQuery(root.dataset.dashboardUrl,new URLSearchParams({session:data.session})).href;async.updateHistory(lastUrl,historyMode);}
        catch(e){if(e.name!=='AbortError'&&active===controller){error(e.message);select.value=new URL(lastUrl,location.href).searchParams.get('session')||root.dataset.currentSession||'all';}}
        finally{if(active===controller){active=null;setBusy(false);}}
    }
    function selectedUrl(){return async.withQuery(root.dataset.dashboardUrl,new URLSearchParams({session:select.value})).href;}
    form.addEventListener('submit',event=>{event.preventDefault();load(selectedUrl());});
    select.addEventListener('change',()=>load(selectedUrl()));
    $('nfDashboardRetry').addEventListener('click',()=>load(retryUrl));
    window.addEventListener('popstate',()=>{if(new URL(location.href).pathname===new URL(root.dataset.dashboardUrl).pathname)load(location.href,'replace');});
    async.bindDownloads(root,error);
})();
