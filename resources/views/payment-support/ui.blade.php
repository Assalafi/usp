<style>
.ps-work{--ink:#142f49;--muted:#52697f;--line:#dce6ef;--blue:#075ca6;--pad:clamp(15px,2vw,26px);color:var(--ink);font-size:15px;line-height:1.55;max-width:1360px;margin:16px auto 32px;overflow-wrap:anywhere;min-width:0}
.ps-work *, .ps-work *:before,.ps-work *:after{box-sizing:border-box;min-width:0}
.ps-work [hidden]{display:none!important}
.ps-work h1,.ps-work h2,.ps-work h3,.ps-work p,.ps-work dl,.ps-work dd,.ps-work form{margin:0;color:inherit}
.ps-work h1,.ps-work h2,.ps-work h3{font-weight:700;line-height:1.25;letter-spacing:-.02em}
.ps-work h1{font-size:clamp(24px,2vw,32px)}
.ps-work h2{font-size:20px}.ps-work h3{font-size:17px}
.ps-work .ps-muted,.ps-work small,.ps-work dt{display:block;font-size:14px;color:var(--muted);line-height:1.5;font-weight:400}
.ps-work .ps-top,.ps-work .ps-row{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px}
.ps-work .ps-top{margin-bottom:20px}
.ps-work .ps-top p,.ps-work h2+p,.ps-work h3+p{margin-top:5px;color:var(--muted)}
.ps-work .ps-eyebrow{display:block;color:var(--blue);font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;margin-bottom:6px}
.ps-work .ps-box{padding:var(--pad);border:1px solid var(--line);background:#fff;border-radius:16px;box-shadow:0 5px 16px #183d6307;min-width:0}
.ps-work .ps-stack,.ps-work .ps-split,.ps-work .ps-fields,.ps-work .ps-stats,.ps-work .ps-facts{display:grid;gap:16px;grid-template-columns:minmax(0,1fr);align-content:start}
.ps-work .ps-full{grid-column:1/-1}
.ps-work .ps-actions{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.ps-work .ps-btn,.ps-work .ps-btn:visited{appearance:none;display:inline-flex;align-items:center;justify-content:center;gap:9px;background:#fff;color:#134e80;border:1px solid #c9d9e8;padding:10px 16px;border-radius:9px;min-height:44px;line-height:1.35;text-align:center;text-decoration:none;cursor:pointer;font:inherit;font-weight:600;font-size:14px;white-space:normal}
.ps-work .ps-btn:hover{background:#eff6ff;border-color:var(--blue);color:var(--blue)}
.ps-work .ps-main,.ps-work .ps-main:visited{background:var(--blue);color:white;border-color:var(--blue)}
.ps-work .ps-main:hover{background:#064783;color:#fff}
.ps-work .ps-good{background:#087450;border-color:#087450;color:white}.ps-work .ps-good:hover{background:#075f45;color:#fff}
.ps-work .ps-danger{color:#ae253e;border-color:#edbfc7}.ps-work .ps-danger:hover{background:#fff1f3;border-color:#ae253e;color:#912139}
.ps-work .ps-btn:disabled{opacity:.6;cursor:not-allowed}
.ps-work :focus-visible{outline:3px solid #2385d9;outline-offset:3px}
.ps-work label{display:block;color:#243f59;font-size:14px;font-weight:600;margin:0}
.ps-work .ps-input{display:block;border:1px solid #bacdde;background:white;color:var(--ink);width:100%;min-height:46px;line-height:1.4;border-radius:9px;padding:10px 11px;margin:6px 0 0;font:inherit;font-size:16px;box-shadow:none}
.ps-work .ps-input:focus{border-color:#1874bd;box-shadow:0 0 0 3px #bee2ff}
.ps-work .ps-input[aria-invalid=true]{border-color:#bc3047}.ps-work .ps-error{color:#ac243b;font-size:14px;margin-top:5px}
.ps-work .ps-character-count{display:block;margin-top:4px;color:#89500b;font-size:13px;font-weight:600}
.ps-work .ps-character-count.ps-count-ok{color:#087450}
.ps-work textarea.ps-input{resize:vertical}.ps-work input[type=checkbox]{width:21px;height:21px;flex:none;accent-color:var(--blue);margin:0;cursor:pointer}
.ps-work .ps-check{display:flex;align-items:flex-start;gap:10px;cursor:pointer;padding:5px 0}
.ps-work .ps-banner{background:#edf6ff;border-radius:10px;color:#154d78;padding:13px 15px;border-left:4px solid #2176c0}
.ps-work .ps-warn{background:#fff7e6;color:#75460b;border-color:#da8f15}
.ps-work .ps-fail{background:#fff1f3;color:#97213b;border-color:#c83f54;white-space:pre-line}
.ps-work .ps-success{background:#e9f8f1;color:#086143;border-color:#11956b}
.ps-work .ps-pill{font-size:13px;font-weight:700;display:inline-flex;align-items:center;gap:7px;border-radius:30px;padding:5px 11px;background:#edf2f8;color:#405774;white-space:nowrap}
.ps-work .ps-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
.ps-work .ps-under_review{background:#fff2d5;color:#89500b}.ps-work .ps-verified{background:#e6efff;color:#1658ae}.ps-work .ps-approved{background:#def6ec;color:#086143}.ps-work .ps-rejected{background:#ffe7ec;color:#a11e38}
.ps-work .ps-line{border-top:1px solid var(--line);padding-top:16px}
.ps-work .ps-facts{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.ps-work dd{font-weight:600;margin-top:3px}.ps-work .ps-ref{font:600 15px/1.5 ui-monospace,monospace;color:#15486d;white-space:pre-wrap}
.ps-work summary{font-weight:600;cursor:pointer;color:var(--blue);padding:6px 0}.ps-work summary+*{margin-top:12px}
.ps-work .ps-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.ps-work .ps-stat{display:flex;flex-direction:column;justify-content:space-between;color:#3e5872;background:white;border-radius:13px;padding:14px;border:1px solid var(--line);font-size:14px;font-weight:600;text-decoration:none}
.ps-work .ps-stat strong{font-size:25px;line-height:1.2;color:var(--ink);margin-top:8px}
.ps-work .ps-stat:hover,.ps-work .ps-stat[aria-current=page]{color:var(--blue);border-color:var(--blue);background:#f1f8ff;box-shadow:inset 0 -3px var(--blue)}
.ps-work .ps-filters{display:grid;gap:12px;align-items:end}
.ps-work .ps-table{width:100%;border-collapse:collapse;color:inherit;font-size:14px;table-layout:fixed}
.ps-work .ps-table th,.ps-work .ps-table td{padding:14px 9px;border:0;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.ps-work .ps-table th{background:#f4f8fc;color:#435e76;font-size:13px}.ps-work .ps-table td:before{display:none}
.ps-work .ps-checkcol{width:46px}.ps-work .ps-reviewcol{width:110px}.ps-work .ps-stagecol{width:155px}
.ps-work .ps-history{list-style:none;margin:0;padding:0}.ps-work .ps-history li{position:relative;border-left:2px solid #d8e6f5;padding:0 0 18px 18px;margin-left:6px}
.ps-work .ps-history li:before{content:"";position:absolute;left:-6px;top:6px;width:10px;height:10px;border-radius:50%;background:#1871bb}
.ps-work .ps-history li:last-child{padding-bottom:0;border-color:transparent}
.ps-work .ps-spinner{display:inline-block;width:17px;height:17px;flex:none;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:ps-turn .65s linear infinite}
@keyframes ps-turn{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.ps-work .ps-spinner{animation:none}}
@media(min-width:560px){.ps-work .ps-fields,.ps-work .ps-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.ps-work .ps-stats{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(min-width:1080px){.ps-work .ps-split{grid-template-columns:minmax(0,1.45fr) minmax(330px,1fr);align-items:start}.ps-work .ps-stats{grid-template-columns:repeat(5,minmax(0,1fr))}.ps-work .ps-filters{grid-template-columns:2fr repeat(3,minmax(130px,1fr)) auto}}
@media(max-width:1150px){
.ps-work .ps-table,.ps-work .ps-table tbody,.ps-work .ps-table tr,.ps-work .ps-table td{display:block;width:100%}
.ps-work .ps-table thead{display:none}.ps-work .ps-table tr{display:grid;grid-template-columns:1fr 1fr;gap:12px;border:1px solid var(--line);border-radius:12px;padding:14px;margin-top:12px}
.ps-work .ps-table td{padding:0;border:0}.ps-work .ps-table td[data-key]:before{display:block;content:attr(data-key);font-size:12px;color:var(--muted);margin-bottom:3px}
.ps-work .ps-table .ps-btn{width:100%}.ps-work .ps-table td:empty{display:none}
}
@media(max-width:559px){.ps-work .ps-btn{flex:1 1 auto}.ps-work .ps-actions{width:100%}.ps-work .ps-facts,.ps-work .ps-table tr{grid-template-columns:minmax(0,1fr)}.ps-work .ps-stats>a:first-child{grid-column:1/-1;flex-direction:row;align-items:center}.ps-work .ps-stat strong{margin:0}.ps-work .ps-stack{gap:13px}}
</style>
<script>
(function () {
    function reset() {
        document.querySelectorAll('.ps-work [data-pending]').forEach(function (el) {
            el.removeAttribute('aria-busy');
            el.removeAttribute('data-pending');
            if (el.tagName === 'BUTTON') el.disabled = false;
            el.querySelectorAll('.ps-spinner').forEach(function (s) { s.remove(); });
        });
    }
    window.addEventListener('pageshow', reset);
    function busy(el) {
        el.setAttribute('aria-busy', 'true');
        el.setAttribute('data-pending', '1');
        if (el.tagName === 'BUTTON') el.disabled = true;
        const spinner = document.createElement('span');
        spinner.className = 'ps-spinner';
        spinner.setAttribute('role','status');
        spinner.setAttribute('aria-label','Please wait');
        el.prepend(spinner);
    }
    document.addEventListener('click', function (e) {
        const link = e.target.closest('.ps-work a.ps-btn');
        if (link && !link.hasAttribute('download') && link.dataset.noPending !== 'true'
            && link.getAttribute('aria-busy') !== 'true'
            && !e.defaultPrevented && !e.ctrlKey && !e.metaKey && !e.shiftKey && !link.hash) busy(link);
    });
    async function confirmAction(form, button, message) {
        const title = form.dataset.title || 'Check the details';
        const label = button.textContent.trim();
        if (window.Swal && Swal.fire) {
            const result = await Swal.fire({
                title: title, text: message, icon:'question', showCancelButton:true,
                focusCancel:true, cancelButtonText:'Go back', confirmButtonText:label,
                confirmButtonColor: form.dataset.danger ? '#a5233a' : '#075ca6'
            });
            return result.isConfirmed;
        }
        if (typeof window.swal === 'function') {
            return window.swal({
                title: title, text: message, icon: 'warning', dangerMode: !!form.dataset.danger,
                buttons: {cancel:'Go back', confirm:label}
            });
        }
        return window.confirm(title + '\n\n' + message);
    }
    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form.matches('.ps-work form') || e.defaultPrevented) return;
        e.preventDefault();
        if (form.dataset.sending) return;
        form.dataset.sending = '1';
        try {
            const button = e.submitter || form.querySelector('button[type=submit]');
            const message = form.dataset.confirm;
            if (message) {
                const ok = await confirmAction(form, button, message);
                if (!ok || !form.reportValidity()) return;
            }
            busy(button);
            HTMLFormElement.prototype.submit.call(form);
        } finally {
            if (!form.querySelector('[data-pending]')) delete form.dataset.sending;
        }
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.ps-work form').forEach(function (form) { delete form.dataset.sending; });
    });
})();
</script>
