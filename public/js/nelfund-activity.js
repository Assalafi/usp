(() => {
    'use strict';
    const $=id=>document.getElementById(id),root=$('nfActivity'),async=window.NelfundAsync;
    if(!root||!async)return;
    const form=$('nfActivityFilters'),region=$('nfActivityRegion'),results=$('nfActivityResults');
    let active,timer,retry=location.href;
    function url(){const params=new URLSearchParams(new FormData(form));for(const [key,value] of [...params]){if(!value.trim())params.delete(key);}return async.withQuery(root.dataset.pageUrl,params).href;}
    function sync(target){const params=new URL(target,location.href).searchParams;form.querySelectorAll('[name]').forEach(field=>field.value=params.get(field.name)??(field.name==='session'||field.name==='action'?'all':''));}
    function error(text){$('nfActivityErrorText').textContent=text||'';$('nfActivityError').hidden=!text;}
    function busy(value){region.setAttribute('aria-busy',String(value));$('nfActivityLoading').hidden=!value;form.querySelector('button[type="submit"]').disabled=value;}
    async function load(target,historyMode='push'){
        clearTimeout(timer);retry=target;if(active)active.abort();const controller=new AbortController();active=controller;busy(true);error('');
        try{const endpoint=async.withQuery(root.dataset.url,new URL(target,location.href).searchParams);const data=await async.json(endpoint,{signal:controller.signal});if(active!==controller)return;results.innerHTML=data.html;$('nfActivityCount').textContent=async.format(data.total)+' matching events';async.updateHistory(data.url,historyMode);}
        catch(e){if(active===controller&&e.name!=='AbortError')error(e.message);}
        finally{if(active===controller){active=null;busy(false);}}
    }
    form.addEventListener('submit',event=>{event.preventDefault();load(url());});
    form.addEventListener('change',event=>{if(event.target.matches('select,input[type="date"]'))load(url());});
    $('nfActivitySearch').addEventListener('input',()=>{clearTimeout(timer);if(active)active.abort();if($('nfActivitySearch').value.trim().length===1)return;timer=setTimeout(()=>load(url(),'replace'),420);});
    root.addEventListener('click',event=>{const link=event.target.closest('[data-nfa-reset],#nfActivityResults a.page-link');if(!link||async.modified(event))return;event.preventDefault();if(link.hasAttribute('data-nfa-reset'))sync(link.href);load(link.href);});
    $('nfActivityRetry').addEventListener('click',()=>load(retry,'replace'));
    window.addEventListener('popstate',()=>{if(new URL(location.href).pathname===new URL(root.dataset.pageUrl).pathname){sync(location.href);load(location.href,'replace');}});
})();
