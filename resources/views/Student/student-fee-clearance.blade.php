<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clear outstanding fees | UNIMAID Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        [hidden]{display:none!important}
        *{box-sizing:border-box}
        :root{--ink:#112f4a;--muted:#526a80;--line:#dce5ed;--blue:#075fa3;--pad:clamp(16px,2.4vw,28px)}
        body{margin:0;background:#f2f6fa;color:var(--ink);font:1rem/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;overflow-wrap:anywhere}
        main,header>div{width:min(1120px,94%);margin:auto}
        header{background:white;border-bottom:1px solid var(--line)}
        header>div,.brand,.between,.actions,.reference{display:flex;align-items:center;gap:12px}
        header>div,.between,.reference{justify-content:space-between}
        header>div{padding:14px 0}
        .brand img{width:40px;height:46px;object-fit:contain}
        .brand{font-weight:750;line-height:1.3}
        small,.muted,.brand span{display:block;color:var(--muted);font-size:.875rem;font-weight:400}
        .brand span{margin-top:3px}
        a{color:var(--blue);text-underline-offset:3px}
        header a{flex:none;padding:11px 4px;font-weight:600;font-size:.9rem}
        main{padding:clamp(18px,3vw,38px) 0 40px}
        h1,h2,p,ul{margin:0}
        h1{font-size:clamp(1.45rem,3vw,2rem);letter-spacing:-.035em;line-height:1.2}
        h2,summary{font-size:1.12rem;font-weight:700;line-height:1.4}
        .between{flex-wrap:wrap}
        .identity{font-size:.9rem;text-align:right}
        .layout{display:grid;grid-template-columns:minmax(0,1.17fr) minmax(0,1fr);align-items:start;gap:22px;margin-top:22px}
        .stack{display:grid;gap:16px;min-width:0}
        .panel{background:white;border:1px solid var(--line);border-radius:18px;box-shadow:0 5px 16px #153f6310;min-width:0}
        .pad,summary{padding:var(--pad)}
        .total{background:linear-gradient(115deg,#0b3159,#075e83);color:white;padding:var(--pad);border-radius:17px 17px 0 0}
        .total strong{display:block;font-size:clamp(1.8rem,4vw,2.5rem);line-height:1.3;letter-spacing:-.035em;margin:4px 0 14px}
        .total p{font-size:.9rem;color:#e3f3ff;border-top:1px solid #ffffff42;padding-top:14px}
        .label{font-size:.78rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#d1ebff}
        .money{font-variant-numeric:tabular-nums}
        .rows{list-style:none;padding:0}
        .rows li{padding:16px 0;border-bottom:1px solid var(--line)}
        .rows li:last-child{border:0;padding-bottom:0}
        .due{color:#a43e12;font-weight:700}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,125px),1fr));gap:8px;margin-top:8px;font-size:.94rem}
        .note{margin-top:14px;font-size:.86rem;color:var(--muted)}
        .notice{padding:13px 16px;border-radius:12px;margin-top:14px;background:#e0efff;color:#124d7b;border:1px solid #bad9ed}
        .error{background:#fff1ee;color:#92251d;border-color:#f4c9c3}
        .success{background:#e4f8f0;color:#066047;border-color:#b4e5d5}
        .payment-help{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:18px;padding:16px 18px;background:#fff;border:1px solid #cfe1ef;border-left:4px solid var(--blue);border-radius:14px;box-shadow:0 5px 16px #153f6310}
        .payment-help-copy{display:flex;align-items:flex-start;gap:12px;min-width:0}
        .payment-help-icon{display:grid;place-items:center;flex:0 0 36px;width:36px;height:36px;border-radius:10px;background:#eaf4ff;color:var(--blue);font-weight:800}
        .payment-help strong{display:block;font-size:.98rem}
        .payment-help p{margin-top:3px;color:var(--muted);font-size:.88rem}
        .payment-help .btn{width:auto;flex:0 0 auto;white-space:nowrap;padding:9px 14px;min-height:42px}
        form,.fields{display:grid;gap:14px}
        form{margin-top:18px}
        label{display:block;font-size:.9rem;font-weight:650;margin-bottom:6px}
        main input,main button,main .btn{font:inherit;min-width:0;width:100%;border-radius:10px;min-height:48px}
        input{background:white;border:1px solid #98afc3;padding:10px 12px;color:var(--ink)}
        main button,.btn{display:flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;text-align:center;font-weight:650;cursor:pointer;background:var(--blue);color:white;border:1px solid transparent;padding:11px 12px;font-size:.94rem}
        main button:hover,.btn:hover{background:#074776}
        main .secondary,main .link{color:var(--blue);background:#eff7ff;border-color:#bfd9ed}
        main .secondary:hover,main .link:hover{background:#dcefff}
        main .link{border:none;background:transparent;font-size:.85rem}
        button:disabled,[aria-disabled=true]{cursor:wait;opacity:.75;pointer-events:none}
        :focus-visible{outline:3px solid #bc6900;outline-offset:3px}
        summary{cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;list-style:none}
        summary::-webkit-details-marker{display:none}
        summary:after{content:'+';color:var(--blue);font-size:1.35rem}
        details[open]>summary:after{content:'−'}
        details .pad{padding-top:0}
        h2+p,summary+p{margin-top:6px}
        .reference,.rrr-control{background:#f0f6fc;border-radius:12px;padding:12px;margin:16px 0;flex-wrap:wrap}
        .reference b{font-size:1.2rem;letter-spacing:.055em;user-select:all}
        .reference button{width:auto;padding:6px 13px;background:white;color:var(--blue);border:1px solid var(--line)}
        .actions{margin-top:16px;flex-wrap:wrap}
        .actions>*{flex:1 1 130px}
        .rrr-control{display:flex;align-items:center;gap:8px;margin:0;padding:0 12px;background:white;border:1px solid #98afc3}
        .rrr-control input{border:0;padding:10px 0;letter-spacing:.06em}
        .rrr-control:focus-within{outline:3px solid #bc6900}
        .rrr-control input:focus{outline:none}
        .spinner{width:16px;height:16px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:spin .8s linear infinite}
        @keyframes spin{to{transform:rotate(360deg)}}
        @media(prefers-reduced-motion:reduce){.spinner{animation:none}}
        @media(max-width:820px){
            .layout{grid-template-columns:minmax(0,1fr);gap:16px;margin-top:16px}
            main,header>div{width:min(620px,calc(100% - 28px))}
            .identity{text-align:left;display:flex;flex-wrap:wrap;gap:2px 10px;align-items:center}
            .brand{font-size:.9rem;gap:8px}.brand span{font-size:.8rem}
            .brand img{width:32px;height:38px}
            .between{gap:6px 12px}
            .payment-help{align-items:stretch;flex-direction:column;gap:12px}
            .payment-help .btn{width:100%}
        }
        @media(max-width:380px){.actions>*{flex-basis:100%}.grid{grid-template-columns:1fr}.grid>div{display:flex;justify-content:space-between;flex-wrap:wrap;gap:4px}}
        /* Remita injects both elements directly into body. Size them against
           the visible viewport, not the scrolled fee page or the payment panel.
           The widget owns display, visibility, stacking and scroll locking. */
        body > iframe.iframe-pop,
        body > #js-app-loader {
            position: fixed !important;
            inset: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            width: 100dvw !important;
            height: 100dvh !important;
            max-width: none !important;
            max-height: none !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            transform: none !important;
        }
        @media print{header a,.checkout,script{display:none}.layout{display:block}.total,.total p,.label{background:white;color:black}.panel{box-shadow:none}li{break-inside:avoid}}
    </style>
</head>
<body>
    @php
        $due = $sessionBreakdown->where('remaining', '>', 0);
        $money = static fn ($value) => '₦' . number_format((float) $value, 2);
        $reference = trim((string) ($pendingInvoice->rrr ?? ''));
        $invoiceBase = (float) ($pendingInvoice->base_amount ?? 0) ?: (float) ($pendingInvoice->amount ?? 0);
        $canPay = $due->isNotEmpty() && $reference !== '' && !empty($pendingInvoice->fee_clearance)
            && round($invoiceBase, 2) === round($balance['balance'], 2);
    @endphp
    <header>
        <div>
            <div class="brand">
                <img src="{{ asset('uploads/logo-transparent.png') }}" alt="">
                <div>University of Maiduguri<span>Student portal</span></div>
            </div>
            <a href="{{ url('/logout') }}">Sign out</a>
        </div>
    </header>
    <main>
        <div class="between">
            <h1>Programme fee clearance</h1>
            <div class="identity"><strong>{{ $student->fullname }}</strong><small>{{ $student->username }}</small></div>
        </div>
        @foreach(['error', 'info', 'success'] as $type)
            @if(session($type))
                <div class="notice {{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">{{ session($type) }}</div>
            @endif
        @endforeach
        <aside class="payment-help" aria-label="Report a missing payment">
            <div class="payment-help-copy">
                <span class="payment-help-icon" aria-hidden="true">?</span>
                <div>
                    <strong>Paid but the payment is not showing?</strong>
                    <p>Tell us the payment details and we will check it for you. You can follow the report until it is resolved.</p>
                </div>
            </div>
            <a class="btn secondary" href="{{ route('payment-issues.index', ['from' => 'clearance']) }}#new-report">Report a missing payment</a>
        </aside>
        <div class="layout">
            <section class="panel" aria-labelledby="due-title">
                <div class="total">
                    <div class="label">Outstanding programme fees</div>
                    <strong class="money">{{ $money($balance['balance']) }}</strong>
                    <p>Full portal access resumes once Remita confirms payment of the outstanding balance.</p>
                </div>
                <div class="pad">
                    <h2 id="due-title">{{ $due->count() === 1 ? 'Session with outstanding fees' : 'Sessions with outstanding fees' }}</h2>
                    <ul class="rows money">
                        @forelse($due as $row)
                            <li>
                                <div class="between">
                                    <strong>{{ $row->session }}</strong>
                                    <span class="due">{{ $money($row->remaining) }} due</span>
                                </div>
                                <div class="grid">
                                    <div><small>Assessed</small>{{ $money($row->assessed) }}</div>
                                    <div><small>Paid or credited</small>{{ $money($row->paid) }}</div>
                                </div>
                            </li>
                        @empty
                            <li>Session details are unavailable. Contact the Bursary before paying.</li>
                        @endforelse
                    </ul>
                    <p class="note">Clearance is recorded under {{ $balance['session'] }}. Credits are applied to the oldest outstanding fees first.</p>
                </div>
            </section>
            <div class="stack checkout">
                <section class="panel pad" aria-labelledby="payment-title">
                    @if($pendingInvoice)
                        @if($reference)
                            <h2 id="payment-title">{{ $canPay ? 'Continue payment' : 'Check your existing reference' }}</h2>
                            <div class="reference">
                                <div><small>Remita reference (RRR)</small><b id="reference">{{ $reference }}</b></div>
                                <button type="button" id="copyRrr" hidden>Copy RRR</button>
                            </div>
                            <div class="between"><span>Invoice total</span><strong class="money">{{ $money($pendingInvoice->amount) }}</strong></div>
                            @if(!$canPay)
                                <div class="notice error">This invoice does not match your clearance balance. If you paid, verify it first. Only cancel an unpaid reference.</div>
                            @else
                                <p class="note">Already paid? Verify this reference instead of paying again.</p>
                            @endif
                            <div class="actions">
                                @if($canPay)
                                    <button type="button" class="js-paynow" data-rrr="{{ $reference }}">Pay with Remita</button>
                                @endif
                                <a class="btn secondary js-verify" href="{{ url('/verify/' . urlencode($reference) . '?clearance=1') }}">Verify payment</a>
                            </div>
                        @else
                            <h2 id="payment-title">Reference being processed</h2>
                            <p class="muted">Remita hasn’t returned your reference yet. Check again shortly. If you already paid, verify your receipt below.</p>
                            <a class="btn secondary actions" href="{{ route('student.fee.clearance') }}">Refresh status</a>
                        @endif
                        <form action="{{ route('student.payment.cancel', $pendingInvoice->id) }}?clearance=1" method="POST" class="js-cancel-form">
                            @csrf
                            <button type="submit" class="link">Cancel unpaid request</button>
                        </form>
                    @else
                        @if($due->isEmpty())
                            <h2 id="payment-title">Check your fee assessment</h2>
                            <p class="muted">Please ask the Bursary to confirm the balance before you make a payment.</p>
                        @else
                        <h2 id="payment-title">Generate a payment reference</h2>
                        <p class="muted">Check your contact details, then create one Remita reference for the full balance.</p>
                        <form action="{{ url('/invoices/school-fees') }}" method="GET" id="clearanceGenerateForm">
                            <input type="hidden" name="page" value="school-fees">
                            <input type="hidden" name="try" value="second">
                            <input type="hidden" name="amount" value="{{ (float) $balance['balance'] }}">
                            <input type="hidden" name="clearance" value="1">
                            <div>
                                <label for="clearanceEmail">Email address</label>
                                <input id="clearanceEmail" type="email" name="email" autocomplete="email" value="{{ old('email', $student->contact_email ?: session('email')) }}" placeholder="you@example.com" required>
                            </div>
                            <div>
                                <label for="clearancePhone">Phone number</label>
                                <input id="clearancePhone" type="tel" name="phone" autocomplete="tel" value="{{ old('phone', $student->contact_phone ?: session('phone')) }}" placeholder="08012345678" required>
                            </div>
                            <button type="submit">Generate Remita reference</button>
                        </form>
                        @endif
                    @endif
                </section>
                <details class="panel" @if(!$pendingInvoice || !$reference) open @endif>
                    <summary>{{ $reference ? 'Verify a different RRR' : 'Already paid?' }}</summary>
                    <div class="pad">
                        <p class="muted" id="rrrHint">Enter the 12-digit Remita Retrieval Reference (RRR) on your receipt to check your payment.</p>
                        <form action="{{ url('/verify') }}" method="GET" id="clearanceVerifyForm">
                            <input type="hidden" name="clearance" value="1">
                            <div class="rrr-control">
                                <input id="clearanceRrr" name="rrr" inputmode="numeric" autocomplete="off" pattern="[0-9]{12}" placeholder="Enter 12 digits" aria-label="Remita Retrieval Reference" aria-describedby="rrrHint" required>
                                <small id="rrrCount">0/12</small>
                            </div>
                            <button type="submit" class="secondary">Verify payment</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
        <details class="panel" style="margin-top:18px">
            <summary>All assessed sessions and payment history</summary>
            <div class="pad">
                <h2>Session balances</h2>
                <ul class="rows money">
                    @foreach($sessionBreakdown as $row)
                        <li>
                            <div class="between">
                                <strong>{{ $row->session }}</strong>
                                <span class="{{ $row->remaining > 0 ? 'due' : '' }}">{{ $row->remaining > 0 ? $money($row->remaining) . ' due' : ($row->assessed > 0 ? 'Cleared' : 'No fee assessed') }}</span>
                            </div>
                            <div class="grid">
                                <div><small>Assessed</small>{{ $money($row->assessed) }}</div>
                                <div><small>Paid or credited</small>{{ $money($row->paid) }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <hr style="border:0;border-top:1px solid var(--line);margin:22px 0">
                <h2>Confirmed payments</h2>
                <p class="muted">Amounts credited towards programme fees, excluding separately recorded charges.</p>
                <ul class="rows money">
                    @forelse($paymentHistory as $payment)
                        <li>
                            <div class="between">
                                <strong>{{ $payment->fee_clearance ? 'Clearance payment' : $payment->session }}</strong>
                                <b>{{ $money((float) $payment->base_amount ?: $payment->amount) }}</b>
                            </div>
                            <div class="between muted">
                                <span>{{ $payment->created_at ? \Carbon\Carbon::parse($payment->created_at)->format('d M Y') : 'Date unavailable' }}</span>
                                <span>Reference: {{ $payment->rrr ?: 'Not available' }}</span>
                            </div>
                        </li>
                    @empty
                        <li>No confirmed programme-fee payments yet.</li>
                    @endforelse
                </ul>
            </div>
        </details>
    </main>
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @if($canPay)
        <script defer id="remita-widget-script" src="{{ \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl() }}/payment/v1/remita-pay-inline.bundle.js"></script>
    @endif
    <script>
        (() => {
            const verifyUrl = @json(url('/verify'));
            const copy = document.getElementById('copyRrr');
            if (copy && navigator.clipboard?.writeText) {
                copy.hidden = false;
                copy.setAttribute('aria-live', 'polite');
                copy.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(document.getElementById('reference').textContent.trim());
                        copy.textContent = 'Copied';
                    } catch {
                        copy.textContent = 'Select the RRR to copy';
                    }
                    setTimeout(() => copy.textContent = 'Copy RRR', 2500);
                });
            }
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) location.reload();
            });
            const publicKey = @json(config('services.remita.public_key'));
            let scriptError = false;
            document.getElementById('remita-widget-script')?.addEventListener('error', () => { scriptError = true; }, { once:true });
            const feedback = (message) => { if (window.Swal) Swal.fire({icon:'error',title:'Payment error',text:message}); else alert(message); };
            const waitForRemita = () => new Promise((resolve,reject) => { const start=Date.now(); const tick=()=>{ if(window.RmPaymentEngine) return resolve(); if(scriptError || Date.now()-start>15000) return reject(new Error('The Remita payment widget could not be loaded. Please try again.')); setTimeout(tick,100); }; tick(); });
            document.addEventListener('click', async (event) => {
                const button = event.target.closest('.js-paynow'); if (!button) return; event.preventDefault();
                const original = button.innerHTML; button.disabled=true; button.innerHTML='<span class="spinner"></span>Opening payment...'; let complete=false;
                try { await waitForRemita(); const engine=window.RmPaymentEngine.init({key:publicKey,processRrr:true,channels:'card,bank,branch,ussd,qr,ibank,paywithremita,buyoncredit,wallet,phonenumber,transfer,enaira',transactionId:'UG-CLEARANCE-'+Date.now(),extendedData:{customFields:[{name:'rrr',value:button.dataset.rrr}]},onSuccess:()=>{complete=true; window.location.href=verifyUrl+'?rrr='+encodeURIComponent(button.dataset.rrr)+'&clearance=1';},onError:(response)=>{button.disabled=false;button.innerHTML=original;feedback(response?.message||response?.error||'Payment was not completed.');},onClose:()=>{if(!complete){button.disabled=false;button.innerHTML=original;}}}); engine.showPaymentWidget(); } catch(error){button.disabled=false;button.innerHTML=original;feedback(error.message);}
            });
            document.getElementById('clearanceGenerateForm')?.addEventListener('submit', function(){ const b=this.querySelector('button'); b.disabled=true; b.innerHTML='<span class="spinner"></span>Generating reference...'; });
            const rrrInput = document.getElementById('clearanceRrr');
            const rrrCount = document.getElementById('rrrCount');
            const updateRrr = () => {
                if (!rrrInput) return;
                const digits = rrrInput.value.replace(/\D/g, '').slice(0, 12);
                if (rrrInput.value !== digits) rrrInput.value = digits;
                if (rrrCount) rrrCount.textContent = `${digits.length}/12`;
                rrrInput.setCustomValidity(digits.length === 12 ? '' : 'Enter the complete 12-digit RRR.');
            };
            rrrInput?.addEventListener('input', updateRrr);
            updateRrr();
            document.querySelectorAll('.js-cancel-form').forEach((form) => form.addEventListener('submit', (event) => {
                event.preventDefault();
                const confirmAction = window.Swal
                    ? Swal.fire({
                        icon: 'warning',
                        title: 'Cancel this payment reference?',
                        text: 'The pending reference will be cancelled. You can generate a new reference afterwards.',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, cancel it',
                        cancelButtonText: 'Keep reference',
                        confirmButtonColor: '#b42318',
                        cancelButtonColor: '#1769aa',
                        reverseButtons: true,
                        focusCancel: true,
                    })
                    : Promise.resolve({ isConfirmed: window.confirm('Cancel this payment reference?') });
                confirmAction.then((result) => {
                    if (!result.isConfirmed) return;
                    const button = form.querySelector('button');
                    if (button) { button.disabled = true; button.innerHTML = '<span class="spinner"></span>Cancelling...'; }
                    HTMLFormElement.prototype.submit.call(form);
                });
            }));
            const checking = button => {
                button.innerHTML = '<span class="spinner"></span>Checking...';
                button.setAttribute('aria-disabled','true');
                if (button.tagName === 'BUTTON') button.disabled = true;
            };
            document.querySelector('.js-verify')?.addEventListener('click', function(event) {
                if (!event.ctrlKey && !event.metaKey && !event.shiftKey) checking(this);
            });
            document.getElementById('clearanceVerifyForm')?.addEventListener('submit', function() {
                checking(this.querySelector('button'));
            });
        })();
    </script>
</body>
</html>
