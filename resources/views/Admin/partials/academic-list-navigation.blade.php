<script>
(() => {
    const root = document.getElementById('cc-work');
    const list = root.querySelector('#cc-list');
    const notice = root.querySelector('#cc-loading');
    let current;
    async function load(url, push = true) {
        current?.abort();
        const task = current = new AbortController();
        list.setAttribute('aria-busy','true');
        notice.textContent = 'Updating records…';
        try {
            const response = await fetch(url, {signal:task.signal, headers:{'X-Course-List':'results'}});
            if (response.redirected) return location.assign(response.url);
            const html = await response.text();
            if (task.signal.aborted) return;
            const fragment = new DOMParser().parseFromString(html,'text/html').querySelector('[data-cc-results]');
            if (!response.ok || !fragment) throw Error();
            list.replaceChildren(fragment);
            const other = root.querySelector('.cc-head a.cc-button');
            if (other) {
                const next = new URL(other.href);
                const applied = new FormData(list.querySelector('[data-filters]'));
                for (const key of ['session','department','search','transfer_type','payment_status']) {
                    if (applied.has(key)) next.searchParams.set(key, applied.get(key) || '');
                }
                other.href = next.href;
            }
            if (push) history.pushState({},'',url);
            notice.textContent = '';
            const heading = list.querySelector('[data-count]');
            heading.focus({preventScroll:true});
            if (heading.getBoundingClientRect().top < 95) root.scrollIntoView({block:'start'});
        } catch(e) {
            if (task.signal.aborted) return;
            if (!push) return location.reload();
            notice.textContent = 'Could not update the list. Your previous results are still shown. ';
            const retry = document.createElement('a');
            retry.href = url;
            retry.textContent = 'Retry';
            notice.append(retry);
        } finally {
            if (task === current) list.removeAttribute('aria-busy');
        }
    }
    list.addEventListener('submit', e => {
        if (!e.target.matches('[data-filters]')) return;
        e.preventDefault();
        load(e.target.action+'?'+new URLSearchParams(new FormData(e.target)));
    });
    list.addEventListener('click',e=>{
        const link=e.target.closest('a[data-list]');
        if (!link || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        load(link.href);
    });
    window.addEventListener('popstate',()=>load(location.href,false));
})();
</script>
