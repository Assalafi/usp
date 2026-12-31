@php
    $eligibilityCheck = $eligibility ?? ['eligible' => true, 'message' => '', 'reasons' => []];
    $hostelPins = $hostelPins ?? collect();
    $hostelPin = $hostelPins->first();
    $hostelPinPaid = (bool) ($hostelPinPaid ?? false);
    $hostelPinFee = (float) ($hostelPinFee ?? 0);
    $hostelPinInvoice = $hostelPinInvoice ?? null;
    $hostelPinOnlineRequired = (bool) ($hostelPinSchool === 'pg');
    // An administrator-assigned UG space is already authorised. The Student
    // Affairs PIN is only needed when the student is choosing a new UG space.
    $hasAssignedSpace = isset($data) && is_countable($data) && count($data) > 0;
    $hostelPinAccess = $hostelPinOnlineRequired
        ? (bool) $hostelPinPaid
        : ((bool) $hostelPin || $hasAssignedSpace);
    $studentId = session('id_number');
@endphp

<style>
    .ug-hostel-page {
        --ug-blue: #3ea1e4;
        --ug-blue-dark: #1577b9;
        --ug-ink: #16324f;
        --ug-muted: #66788a;
        --ug-line: #e5edf4;
        --ug-soft: #f5f9fc;
        max-width: 1180px;
        margin: 0 auto;
        padding: 1.25rem 1rem 3rem;
        color: var(--ug-ink);
    }

    .ug-hostel-page *, .ug-hostel-page *::before, .ug-hostel-page *::after { box-sizing: border-box; }
    .ug-hostel-hero {
        position: relative;
        overflow: hidden;
        border-radius: 22px;
        padding: clamp(1.35rem, 3vw, 2.35rem);
        background: linear-gradient(120deg, #116eae 0%, var(--ug-blue) 58%, #74c6f2 100%);
        color: #fff;
        box-shadow: 0 18px 42px rgba(34, 117, 170, .18);
    }
    .ug-hostel-hero::after {
        content: '';
        position: absolute;
        width: 280px;
        height: 280px;
        right: -100px;
        top: -145px;
        border-radius: 50%;
        background: rgba(255,255,255,.13);
    }
    .ug-hostel-hero__content { position: relative; z-index: 1; max-width: 700px; }
    .ug-hostel-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        margin-bottom: .65rem;
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
        opacity: .88;
    }
    .ug-hostel-hero h1 { margin: 0 0 .55rem; color: #fff; font-size: clamp(1.55rem, 3vw, 2.35rem); font-weight: 800; }
    .ug-hostel-hero p { margin: 0; max-width: 650px; color: rgba(255,255,255,.9); font-size: .98rem; line-height: 1.65; }
    .ug-hostel-pin { display: inline-flex; align-items: center; gap: .6rem; margin-top: 1rem; border: 1px solid rgba(255,255,255,.28); border-radius: 12px; padding: .55rem .75rem; background: rgba(0,0,0,.13); color: #fff; font-size: .82rem; }
    .ug-hostel-pin i { color: #d8f1ff; }
    .ug-hostel-pin strong { margin-left: .2rem; letter-spacing: .08em; }
    .ug-hostel-pin-warning { display: flex; align-items: flex-start; gap: .45rem; max-width: 620px; margin-top: .55rem; color: #fff1c7; font-size: .76rem; line-height: 1.45; }
    .ug-hostel-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(280px, .65fr); gap: 1rem; align-items: start; }
    .ug-hostel-card { border: 1px solid var(--ug-line); border-radius: 18px; background: #fff; box-shadow: 0 8px 28px rgba(31, 78, 112, .07); }
    .ug-hostel-card__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.3rem 1.35rem 0; }
    .ug-hostel-card__head h2, .ug-hostel-card__head h3 { margin: 0; color: var(--ug-ink); font-size: 1.1rem; font-weight: 800; }
    .ug-hostel-card__head p { margin: .35rem 0 0; color: var(--ug-muted); font-size: .86rem; line-height: 1.5; }
    .ug-hostel-card__body { padding: 1.25rem 1.35rem 1.35rem; }
    .ug-hostel-status { display: inline-flex; align-items: center; gap: .35rem; white-space: nowrap; padding: .4rem .65rem; border-radius: 999px; background: #e9f8ef; color: #18723c; font-size: .72rem; font-weight: 800; }
    .ug-hostel-status--pending { background: #fff5dd; color: #9a6300; }
    .ug-hostel-status--neutral { background: #edf3f8; color: #496276; }
    .ug-hostel-fields { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 1rem; }
    .ug-hostel-field { min-width: 0; }
    .ug-hostel-field label { display: flex; align-items: center; gap: .4rem; margin: 0 0 .4rem; color: #3c5870; font-size: .8rem; font-weight: 700; }
    .ug-hostel-field label span { display: grid; width: 22px; height: 22px; place-items: center; border-radius: 7px; background: #eaf5fc; color: var(--ug-blue-dark); font-size: .7rem; }
    .ug-hostel-field select, .ug-hostel-field input { width: 100%; min-height: 48px; border: 1px solid #d9e6ef; border-radius: 11px; background: #fff; color: var(--ug-ink); padding: .7rem .8rem; outline: none; transition: border-color .2s, box-shadow .2s; }
    .ug-hostel-field select:focus, .ug-hostel-field input:focus { border-color: var(--ug-blue); box-shadow: 0 0 0 3px rgba(62,161,228,.14); }
    .ug-hostel-field select:disabled { cursor: not-allowed; background: #f5f8fa; color: #91a0ac; }
    .ug-hostel-help { margin: .55rem 0 0; color: var(--ug-muted); font-size: .76rem; line-height: 1.5; }
    .ug-hostel-button { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 46px; border: 0; border-radius: 11px; padding: .72rem 1.1rem; font-weight: 800; cursor: pointer; transition: transform .2s, box-shadow .2s, opacity .2s; }
    .ug-hostel-button:hover { transform: translateY(-1px); }
    .ug-hostel-button:disabled { cursor: wait; opacity: .72; transform: none; }
    .ug-hostel-button--primary { background: var(--ug-blue); color: #fff; box-shadow: 0 7px 17px rgba(62,161,228,.24); }
    .ug-hostel-button--danger { background: #dc4b57; color: #fff; box-shadow: 0 7px 17px rgba(220,75,87,.2); }
    .ug-hostel-button--block { width: 100%; margin-top: 1rem; }
    .ug-hostel-spinner { display: none; width: 16px; height: 16px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: ug-hostel-spin .7s linear infinite; }
    .is-loading .ug-hostel-spinner { display: inline-block; }
    .ug-hostel-button.is-loading > i:not(.ug-hostel-spinner) { display: none; }
    @keyframes ug-hostel-spin { to { transform: rotate(360deg); } }

    .ug-hostel-list { display: grid; gap: .7rem; margin: 0; padding: 0; list-style: none; }
    .ug-hostel-list li { display: flex; gap: .65rem; align-items: flex-start; color: #536a7d; font-size: .84rem; line-height: 1.55; }
    .ug-hostel-list i { width: 18px; margin-top: .15rem; color: var(--ug-blue); }
    .ug-hostel-note { margin-top: 1rem; border: 1px solid #f3dfae; border-radius: 13px; padding: .85rem .95rem; background: #fffaf0; color: #785c19; font-size: .82rem; line-height: 1.55; }
    .ug-hostel-note strong { display: block; margin-bottom: .2rem; color: #634b12; }
    .ug-hostel-announcement { display: flex; align-items: flex-start; gap: .85rem; margin: 1rem 0; border: 1px solid #bfe1f4; border-radius: 16px; padding: 1rem 1.1rem; background: linear-gradient(135deg, #eff9ff, #f8fcff); color: #315a73; box-shadow: 0 7px 20px rgba(35, 128, 180, .06); }
    .ug-hostel-announcement__icon { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 11px; background: #d9f0fc; color: var(--ug-blue-dark); }
    .ug-hostel-announcement strong { display: block; margin-bottom: .25rem; color: var(--ug-ink); font-size: .9rem; }
    .ug-hostel-announcement__body { min-width: 0; font-size: .86rem; line-height: 1.6; white-space: normal; overflow-wrap: anywhere; }
    .ug-hostel-announcement__content { max-height: 6.9rem; overflow: hidden; position: relative; transition: max-height .25s ease; }
    .ug-hostel-announcement__content.is-expanded { max-height: none; }
    .ug-hostel-announcement__content.is-collapsed::after { content: ''; position: absolute; right: 0; bottom: 0; left: 0; height: 2.1rem; pointer-events: none; background: linear-gradient(to bottom, rgba(248,252,255,0), #f8fcff); }
    .ug-hostel-announcement__content p:last-child, .ug-hostel-announcement__content h2:last-child, .ug-hostel-announcement__content h3:last-child, .ug-hostel-announcement__content h4:last-child, .ug-hostel-announcement__content ul:last-child, .ug-hostel-announcement__content ol:last-child { margin-bottom: 0; }
    .ug-hostel-announcement__toggle { display: none; align-items: center; gap: .35rem; margin-top: .55rem; border: 0; padding: 0; background: transparent; color: var(--ug-blue-dark); font: inherit; font-size: .78rem; font-weight: 800; cursor: pointer; }
    .ug-hostel-announcement__toggle:hover { color: #0b5688; text-decoration: underline; }
    .ug-hostel-announcement__toggle.is-visible { display: inline-flex; }
    .ug-hostel-empty { display: flex; align-items: flex-start; gap: .8rem; padding: 1rem; border: 1px dashed #cbdde9; border-radius: 13px; background: var(--ug-soft); color: #526d82; }
    .ug-hostel-empty i { margin-top: .15rem; color: var(--ug-blue); }

    .ug-hostel-reservation { display: grid; grid-template-columns: minmax(0, 1fr) minmax(260px, .85fr); gap: 1rem; }
    .ug-hostel-location { display: grid; grid-template-columns: repeat(3, 1fr); gap: .65rem; margin-top: 1rem; }
    .ug-hostel-location__item { padding: .75rem; border: 1px solid var(--ug-line); border-radius: 12px; background: var(--ug-soft); }
    .ug-hostel-location__item small, .ug-hostel-location__item strong { display: block; }
    .ug-hostel-location__item small { margin-bottom: .2rem; color: var(--ug-muted); font-size: .72rem; }
    .ug-hostel-location__item strong { color: var(--ug-ink); font-size: .88rem; overflow-wrap: anywhere; }
    .ug-hostel-meta { display: grid; gap: .7rem; margin-top: 1rem; }
    .ug-hostel-meta__row { display: flex; justify-content: space-between; gap: 1rem; border-bottom: 1px solid var(--ug-line); padding-bottom: .65rem; color: var(--ug-muted); font-size: .83rem; }
    .ug-hostel-meta__row:last-child { border-bottom: 0; padding-bottom: 0; }
    .ug-hostel-meta__row strong { color: var(--ug-ink); text-align: right; overflow-wrap: anywhere; }
    .ug-hostel-rrr { margin: 1rem 0; border-radius: 13px; padding: .9rem 1rem; background: #eef8fe; color: var(--ug-blue-dark); }
    .ug-hostel-rrr small, .ug-hostel-rrr strong { display: block; }
    .ug-hostel-rrr small { margin-bottom: .25rem; color: #52738a; font-size: .72rem; }
    .ug-hostel-rrr strong { font-size: 1.1rem; letter-spacing: .04em; }
    .ug-hostel-success { text-align: center; padding: 1.5rem 1rem .25rem; }
    .ug-hostel-success__icon { display: grid; width: 56px; height: 56px; margin: 0 auto .8rem; place-items: center; border-radius: 50%; background: #e7f8ee; color: #1d9551; font-size: 1.45rem; }
    .ug-hostel-success h2 { margin: 0 0 .4rem; color: var(--ug-ink); font-size: 1.3rem; }
    .ug-hostel-success p { max-width: 560px; margin: 0 auto; color: var(--ug-muted); line-height: 1.6; }
    .ug-hostel-footer-notices { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 1rem; margin-top: 1rem; }
    .ug-hostel-footer-notices .ug-hostel-note { margin: 0; }
    .ug-hostel-alert { margin-top: 1rem; border-radius: 14px; padding: 1rem; background: #fff4f4; color: #8d3740; }
    .ug-hostel-alert h3 { margin: 0 0 .45rem; color: #7e2931; font-size: 1rem; }
    .ug-hostel-alert ul { margin: .5rem 0 0; padding-left: 1.15rem; }

    @media (max-width: 900px) {
        .ug-hostel-grid, .ug-hostel-reservation { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .ug-hostel-page { padding: .75rem .65rem 2rem; }
        .ug-hostel-hero { border-radius: 17px; padding: 1.25rem 1.05rem; }
        .ug-hostel-card__head { padding: 1.05rem 1rem 0; }
        .ug-hostel-card__body { padding: 1rem; }
        .ug-hostel-fields, .ug-hostel-location, .ug-hostel-footer-notices { grid-template-columns: 1fr; }
        .ug-hostel-location { gap: .5rem; }
        .ug-hostel-location__item { display: flex; align-items: center; justify-content: space-between; gap: .7rem; }
        .ug-hostel-location__item small { margin: 0; }
        .ug-hostel-location__item strong { text-align: right; }
        .ug-hostel-button { width: 100%; }
    }
</style>

<main class="ug-hostel-page" aria-labelledby="hostel-page-title">
    <section class="ug-hostel-hero">
        <div class="ug-hostel-hero__content">
            <div class="ug-hostel-eyebrow"><i class="fas fa-building" aria-hidden="true"></i> Hostel accommodation</div>
            <h1 id="hostel-page-title">Reserve your bed space</h1>
            <p>Choose an available hall, room and bed. Your reservation is only complete after payment and permit verification.</p>
            @if ($hostelPins->isNotEmpty() && !$hostelPinOnlineRequired)
                <div class="ug-hostel-pin"><i class="fas fa-key" aria-hidden="true"></i><span>Your hostel PIN{{ $hostelPins->count() > 1 ? 's' : '' }}:
                    @foreach ($hostelPins as $linkedPin)<strong>{{ $linkedPin->pin }}</strong>@if (!$loop->last), @endif @endforeach
                </span></div>
                @if ($hostelPins->count() > 1)
                    <div class="ug-hostel-pin-warning"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i><span>Multiple PIN records are linked to your account. Contact Student Affairs to confirm the active one.</span></div>
                @endif
            @endif
        </div>
    </section>

    @if (trim((string) ($hostelAnnouncement ?? '')) !== '')
        <section class="ug-hostel-announcement" aria-label="Hostel announcement">
            <span class="ug-hostel-announcement__icon"><i class="fas fa-bullhorn" aria-hidden="true"></i></span>
            <div class="ug-hostel-announcement__body">
                <strong>Hostel announcement</strong>
                <div class="ug-hostel-announcement__content is-collapsed" data-announcement-content>{!! $hostelAnnouncement !!}</div>
                <button type="button" class="ug-hostel-announcement__toggle" data-announcement-toggle aria-expanded="false">
                    <span data-announcement-toggle-label>Read more</span><i class="fas fa-chevron-down" aria-hidden="true"></i>
                </button>
            </div>
        </section>
    @endif

    @if ($flag == 0)
        <div class="ug-hostel-grid">
            <section class="ug-hostel-card">
                <div class="ug-hostel-card__head">
                    <div><h2>Select your preferred space</h2><p>Make each selection in order to see the next available options.</p></div>
                    <span class="ug-hostel-status"><i class="fas fa-circle" style="font-size:.45rem" aria-hidden="true"></i> Open</span>
                </div>
                <div class="ug-hostel-card__body" id="ug-hostel-form-area">
                    @if (!$hostelPinAccess)
                        @if (!$hostelPinOnlineRequired)
                            <div class="ug-hostel-empty"><i class="fas fa-key" aria-hidden="true"></i><div><strong>Use your Student Affairs hostel PIN</strong><br>UG bed spaces do not use online PIN payment. Validate the PIN issued to you before choosing a bed.</div></div>
                            <a class="ug-hostel-button ug-hostel-button--primary ug-hostel-button--block" href="{{ url('/validate H-Pin') }}"><i class="fas fa-key" aria-hidden="true"></i> Validate hostel PIN</a>
                        @else
                        <div class="ug-hostel-empty"><i class="fas fa-lock" aria-hidden="true"></i><div><strong>Pay for your hostel PIN first</strong><br>A one-time hostel PIN payment of <strong>₦{{ number_format($hostelPinFee, 2) }}</strong> is required before you can view or reserve bed spaces.</div></div>
                        @if ($hostelPinFee <= 0)
                            <div class="ug-hostel-note"><strong>Hostel PIN payment is not configured yet.</strong> Student Affairs must set the PIN fee before online applications can continue.</div>
                        @elseif ($hostelPinInvoice && $hostelPinInvoice->rrr)
                            @php
                                $pinProfile = (array) config('services.remita', []);
                                $pinMerchant = (string) ($pinProfile['merchant_id'] ?? env('REMITA_MERCHANT_ID'));
                                $pinKey = (string) ($pinProfile['api_key'] ?? env('REMITA_API_KEY'));
                                $pinBase = rtrim((string) ($pinProfile['base_url'] ?? \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl()), '/');
                                $pinHash = hash('sha512', $pinMerchant . $hostelPinInvoice->rrr . $pinKey);
                            @endphp
                            <div class="ug-hostel-rrr"><small>Hostel PIN payment reference</small><strong>{{ $hostelPinInvoice->rrr }}</strong><small class="mt-1">PIN fee: ₦{{ number_format($hostelPinFee, 2) }}</small></div>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <form action="{{ $pinBase }}/remita/ecomm/finalize.reg" method="POST" class="ug-hostel-action-form"><input name="merchantId" value="{{ $pinMerchant }}" type="hidden"><input name="hash" value="{{ $pinHash }}" type="hidden"><input name="rrr" value="{{ $hostelPinInvoice->rrr }}" type="hidden"><input name="responseurl" value="{{ url('/response') }}" type="hidden"><button type="submit" class="ug-hostel-button ug-hostel-button--primary"><i class="fas fa-credit-card"></i> Pay hostel PIN</button></form>
                                <a class="ug-hostel-button ug-hostel-button--primary" data-loading-label="Checking payment…" href="{{ url('/verify?rrr=' . rawurlencode($hostelPinInvoice->rrr)) }}"><i class="fas fa-check-circle"></i> Verify payment</a>
                                <form action="{{ url('/cancel-student-payment/' . $hostelPinInvoice->id) }}" method="POST"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="ug-hostel-button" style="background:#eef3f7;color:#496276">Cancel reference</button></form>
                            </div>
                        @else
                            <form action="{{ url('invoices/hostel') }}" method="GET" class="mt-3"><input type="hidden" name="page" value="hostel-pin"><div class="ug-hostel-fields"><div class="ug-hostel-field"><label for="hostel-pin-email">Email address</label><input id="hostel-pin-email" type="email" name="email" required autocomplete="email" placeholder="you@example.com"></div><div class="ug-hostel-field"><label for="hostel-pin-phone">Phone number</label><input id="hostel-pin-phone" type="tel" name="phone" required autocomplete="tel" placeholder="080…"></div></div><button type="submit" class="ug-hostel-button ug-hostel-button--primary ug-hostel-button--block"><i class="fas fa-file-invoice"></i> Create hostel PIN payment</button></form>
                        @endif
                        @endif
                    @elseif (count($hall) === 0)
                        <div class="ug-hostel-empty"><i class="fas fa-bed" aria-hidden="true"></i><div><strong>No spaces are available right now</strong><br>Please check again later or contact Student Affairs for assistance.</div></div>
                    @else
                        <form method="POST" action="{{ url('reserve bed') }}" id="ug-hostel-reservation-form">
                            @csrf
                            <div class="ug-hostel-fields">
                                <div class="ug-hostel-field"><label for="ug-hostel-hall"><span>1</span> Hall</label><select id="ug-hostel-hall" name="hall" required><option value="">Select a hall</option>@foreach ($hall as $availableHall)<option value="{{ $availableHall->hall }}">{{ $availableHall->hall }}</option>@endforeach</select></div>
                                <div class="ug-hostel-field"><label for="ug-hostel-block"><span>2</span> Block</label><select id="ug-hostel-block" name="block" required disabled><option value="">Select a hall first</option></select></div>
                                <div class="ug-hostel-field"><label for="ug-hostel-room"><span>3</span> Room</label><select id="ug-hostel-room" name="room" required disabled><option value="">Select a block first</option></select></div>
                                <div class="ug-hostel-field"><label for="ug-hostel-bed"><span>4</span> Bed</label><select id="ug-hostel-bed" name="bed" required disabled><option value="">Select a room first</option></select></div>
                            </div>
                            <p class="ug-hostel-help" id="ug-hostel-status" role="status" aria-live="polite">Start by selecting a hall.</p>
                            <button type="submit" class="ug-hostel-button ug-hostel-button--primary ug-hostel-button--block" data-loading-label="Reserving…"><span class="ug-hostel-spinner" aria-hidden="true"></span><i class="fas fa-check-circle" aria-hidden="true"></i><span>Reserve this bed</span></button>
                        </form>
                    @endif
                </div>
            </section>
            <aside class="ug-hostel-card">
                <div class="ug-hostel-card__head"><div><h3>Before you reserve</h3><p>A few things to keep in mind.</p></div></div>
                <div class="ug-hostel-card__body">
                    <ul class="ug-hostel-list">
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>You need a valid hostel PIN to reserve a space.</span></li>
                        <li><i class="fas fa-list-ol" aria-hidden="true"></i><span>Choose a hall, block, room and bed in that order.</span></li>
                        <li><i class="fas fa-user-lock" aria-hidden="true"></i><span>A bed space is personal and cannot be sold or transferred.</span></li>
                        <li><i class="fas fa-receipt" aria-hidden="true"></i><span>After reserving, generate your invoice and complete payment promptly.</span></li>
                    </ul>
                </div>
            </aside>
        </div>
    @elseif ($flag == 6)
        <div class="ug-hostel-section-intro"><h2>Your assigned bed spaces</h2><p>Each bed space has its own payment and permit. Pay only the space you want to activate.</p></div>
        @if (!$hostelPinAccess && $hostelPinOnlineRequired)
            <section class="ug-hostel-card mb-3"><div class="ug-hostel-card__body"><div class="ug-hostel-empty"><i class="fas fa-lock"></i><div><strong>Pay for your PG hostel PIN first</strong><br>This assigned PG space is protected until the online PIN payment is confirmed.</div></div>@if ($hostelPinFee <= 0)<div class="ug-hostel-note"><strong>PG hostel PIN fee is not configured yet.</strong> Hostel Management must set the fee before this assignment can be used.</div>@elseif ($hostelPinInvoice && $hostelPinInvoice->rrr)@php $pinProfile=(array) config('services.remita_pg', []); $pinMerchant=(string)($pinProfile['merchant_id'] ?? env('REMITA_PG_MERCHANT_ID')); $pinKey=(string)($pinProfile['api_key'] ?? env('REMITA_PG_API_KEY')); $pinBase=rtrim((string)($pinProfile['base_url'] ?? \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl()), '/'); $pinHash=hash('sha512', $pinMerchant.$hostelPinInvoice->rrr.$pinKey); @endphp<div class="ug-hostel-rrr"><small>PG hostel PIN payment reference</small><strong>{{ $hostelPinInvoice->rrr }}</strong><small class="mt-1">PIN fee: ₦{{ number_format($hostelPinFee, 2) }}</small></div><div class="d-flex flex-wrap gap-2 mt-3"><button type="button" class="ug-hostel-button ug-hostel-button--primary js-ug-pg-pin-paynow" data-rrr="{{ $hostelPinInvoice->rrr }}" data-loading-label="Opening payment…"><i class="fas fa-credit-card" aria-hidden="true"></i> Pay PG PIN fee</button><a class="ug-hostel-button ug-hostel-button--primary" href="{{ url('/verify?rrr=' . rawurlencode($hostelPinInvoice->rrr)) }}"><i class="fas fa-check-circle"></i> Verify PG PIN payment</a><form action="{{ url('/cancel-student-payment/' . $hostelPinInvoice->id) }}" method="POST"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="ug-hostel-button" style="background:#eef3f7;color:#496276">Cancel reference</button></form></div>@else<form action="{{ url('invoices/hostel') }}" method="GET" class="mt-3"><input type="hidden" name="page" value="hostel-pin"><div class="ug-hostel-fields"><div class="ug-hostel-field"><label for="assigned-pin-email">Email address</label><input id="assigned-pin-email" type="email" name="email" required placeholder="you@example.com"></div><div class="ug-hostel-field"><label for="assigned-pin-phone">Phone number</label><input id="assigned-pin-phone" type="tel" name="phone" required placeholder="080…"></div></div><button type="submit" class="ug-hostel-button ug-hostel-button--primary ug-hostel-button--block"><i class="fas fa-file-invoice"></i> Create PG PIN payment (₦{{ number_format($hostelPinFee, 2) }})</button></form>@endif</div></section>
        @endif
        @if (!$hostelPinAccess && !$hostelPinOnlineRequired)
            <section class="ug-hostel-card mb-3"><div class="ug-hostel-card__body"><div class="ug-hostel-empty"><i class="fas fa-key"></i><div><strong>Use your Student Affairs hostel PIN</strong><br>UG bed spaces do not use online PIN payment. Validate the PIN issued to you before using this space.</div></div><a class="ug-hostel-button ug-hostel-button--primary" href="{{ url('/validate H-Pin') }}"><i class="fas fa-key"></i> Validate hostel PIN</a></div></section>
        @endif
        @foreach ($data as $row)
            @if ($row->hall != 'BOTs')
                @php
                    $bedInvoice = $row->invoice ?? null;
                    $bedPaid = $hostelPinAccess && ((string) $row->hostel_payment === '1' || ($bedInvoice && strtolower((string) ($bedInvoice->status ?? '')) === 'paid'));
                    $bedRrr = $bedInvoice->rrr ?? null;
                    $bedInvoicePending = $bedInvoice && in_array(strtolower((string) ($bedInvoice->status ?? '')), ['pending', 'processing'], true);
                    $isPgBed = in_array((int) ($row->bed_type ?? 0), [4, 5, 6], true);
                    $remitaProfile = $isPgBed ? (array) config('services.remita_pg', []) : (array) config('services.remita', []);
                    $merchantId = (string) ($remitaProfile['merchant_id'] ?? env('REMITA_MERCHANT_ID'));
                    $apiKey = (string) ($remitaProfile['api_key'] ?? env('REMITA_API_KEY'));
                    $remitaBaseUrl = rtrim((string) ($remitaProfile['base_url'] ?? \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl()), '/');
                    $paymentHash = $bedRrr ? hash('sha512', $merchantId . $bedRrr . $apiKey) : null;
                @endphp
                <div class="ug-hostel-reservation">
                    <section class="ug-hostel-card">
                        <div class="ug-hostel-card__head"><div><h2>{{ $row->hall }} · {{ $row->block }}</h2><p>Room {{ $row->room }} · Bed {{ $row->bed }}</p></div><span class="ug-hostel-status {{ $bedPaid ? '' : 'ug-hostel-status--pending' }}"><i class="fas {{ $bedPaid ? 'fa-check' : 'fa-clock' }}" aria-hidden="true"></i> {{ $bedPaid ? 'Paid' : 'Payment pending' }}</span></div>
                        <div class="ug-hostel-card__body"><div class="ug-hostel-meta"><div class="ug-hostel-meta__row"><span>Space reference</span><strong>00{{ $row->id }}</strong></div><div class="ug-hostel-meta__row"><span>Student ID</span><strong>{{ $studentId }}</strong></div><div class="ug-hostel-meta__row"><span>Amount</span><strong>₦{{ number_format((float) ($row->amount ?? 0), 2) }}</strong></div></div><div class="ug-hostel-location"><div class="ug-hostel-location__item"><small>Hall</small><strong>{{ $row->hall }}</strong></div><div class="ug-hostel-location__item"><small>Block</small><strong>{{ $row->block }}</strong></div><div class="ug-hostel-location__item"><small>Room / bed</small><strong>{{ $row->room }} / {{ $row->bed }}</strong></div></div></div>
                    </section>
                    <section class="ug-hostel-card">
                        @if (!$hostelPinAccess)
                            @if ($hostelPinOnlineRequired)
                                <div class="ug-hostel-empty"><i class="fas fa-lock"></i><div><strong>PG hostel PIN payment required</strong><br>Pay the PG hostel PIN fee before completing this space or downloading its permit.</div></div>
                            @else
                                <div class="ug-hostel-empty"><i class="fas fa-key"></i><div><strong>Student Affairs PIN required</strong><br>Validate the hostel PIN issued by Student Affairs before completing this UG space or downloading its permit.</div></div>
                            @endif
                        @elseif ($bedPaid)
                            <div class="ug-hostel-success"><div class="ug-hostel-success__icon"><i class="fas fa-check" aria-hidden="true"></i></div><h3>Permit ready</h3><p>This space has been paid and activated. Download its individual permit below.</p></div><div class="ug-hostel-card__body"><a class="ug-hostel-button ug-hostel-button--primary ug-hostel-button--block" data-loading-label="Preparing permit…" href="{{ url('print-permit/'.$row->id) }}"><i class="fas fa-download" aria-hidden="true"></i> Download permit for this space</a></div>
                        @elseif (($isPgBed || $row->payment_method == 'Online') && $bedInvoicePending && $bedRrr)
                            <div class="ug-hostel-card__head"><div><h3>Complete payment</h3><p>This invoice belongs only to this bed space.</p></div><span class="ug-hostel-status ug-hostel-status--pending">Invoice ready</span></div>
                            <div class="ug-hostel-card__body">
                                <div class="ug-hostel-rrr"><small>Remita Retrieval Reference (RRR)</small><strong>{{ $bedRrr }}</strong></div>
                                <div class="ug-hostel-meta"><div class="ug-hostel-meta__row"><span>Bed-space amount</span><strong>₦{{ number_format((float) ($row->amount ?? 0), 2) }}</strong></div></div>
                                @if ($isPgBed)
                                    <button type="button" class="ug-hostel-button ug-hostel-button--danger ug-hostel-button--block js-ug-pg-hostel-paynow" data-rrr="{{ $bedRrr }}" data-loading-label="Opening payment…" style="margin-top:1rem"><span class="ug-hostel-spinner" aria-hidden="true"></span><i class="fas fa-credit-card" aria-hidden="true"></i><span>Pay this bed space</span></button>
                                @else
                                    <form action="{{ $remitaBaseUrl }}/remita/ecomm/finalize.reg" method="POST" class="ug-hostel-action-form" style="margin-top:1rem"><input name="merchantId" value="{{ $merchantId }}" type="hidden"><input name="hash" value="{{ $paymentHash }}" type="hidden"><input name="rrr" value="{{ $bedRrr }}" type="hidden"><input name="responseurl" value="{{ url('/response') }}" type="hidden"><button type="submit" class="ug-hostel-button ug-hostel-button--danger ug-hostel-button--block" data-loading-label="Opening Remita…"><span class="ug-hostel-spinner" aria-hidden="true"></span><i class="fas fa-credit-card" aria-hidden="true"></i><span>Pay this bed space</span></button></form>
                                @endif
                                <div class="d-flex flex-wrap gap-2 mt-2"><a class="ug-hostel-button ug-hostel-button--primary" data-loading-label="Checking payment…" href="{{ url('/verify?rrr=' . rawurlencode($bedRrr)) }}"><i class="fas fa-check-circle" aria-hidden="true"></i> Verify payment</a><form action="{{ url('/cancel-student-payment/' . $bedInvoice->id) }}" method="POST" data-confirm-cancel><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="hostel" value="1"><button type="submit" class="ug-hostel-button" style="background:#eef3f7;color:#496276" data-loading-label="Cancelling…"><i class="fas fa-times-circle" aria-hidden="true"></i> Cancel reference</button></form></div>
                            </div>
                        @elseif ($isPgBed || $row->payment_method == 'Online')
                            <div class="ug-hostel-card__head"><div><h3>Pay this bed space</h3><p>Generate an invoice for this reservation only.</p></div><span class="ug-hostel-status ug-hostel-status--pending">Payment pending</span></div><div class="ug-hostel-card__body"><form action="{{ url('invoices/hostel') }}" method="get" class="ug-hostel-action-form"><input type="hidden" name="page" value="hostel"><input type="hidden" name="hostel_id" value="{{ $row->id }}"><div class="ug-hostel-field"><label for="hostel-email-{{ $row->id }}">Email address</label><input id="hostel-email-{{ $row->id }}" type="email" name="email" autocomplete="email" placeholder="you@example.com" required></div><div class="ug-hostel-field" style="margin-top:.8rem"><label for="hostel-phone-{{ $row->id }}">Phone number</label><input id="hostel-phone-{{ $row->id }}" type="tel" name="phone" autocomplete="tel" inputmode="tel" placeholder="080…" required></div><button type="submit" class="ug-hostel-button ug-hostel-button--primary ug-hostel-button--block" data-loading-label="Generating…"><span class="ug-hostel-spinner" aria-hidden="true"></span><i class="fas fa-file-invoice" aria-hidden="true"></i><span>Generate invoice for this space</span></button></form></div>
                        @else
                            <div class="ug-hostel-empty"><i class="fas fa-building" aria-hidden="true"></i><div><strong>Visit Student Affairs</strong><br>This space is marked for bank payment. Take reference <strong>00{{ $row->id }}</strong> to Student Affairs.</div></div>
                        @endif
                    </section>
                </div>
            @else
                <div class="ug-hostel-alert"><h3>Further assistance is required</h3>Report to the Office of the Dean of Students (Student Affairs) with your reservation details.</div>
            @endif
        @endforeach
    @elseif ($flag == 4)
        <section class="ug-hostel-card"><div class="ug-hostel-card__head"><div><h2>Hostel applications are closed</h2></div><span class="ug-hostel-status ug-hostel-status--neutral">Closed</span></div><div class="ug-hostel-card__body"><div class="ug-hostel-empty"><i class="fas fa-lock" aria-hidden="true"></i><div>{!! $hostelClosedMessage !!}</div></div><div class="ug-hostel-note"><strong>PIN status</strong>@if ($hostelPin) Your hostel PIN has been validated, but reservations are currently closed.@else You need a validated hostel PIN before applying when the window reopens.@endif</div></div></section>
    @elseif ($flag == 5)
        <section class="ug-hostel-alert"><h3>{{ $eligibilityCheck['message'] }}</h3><ul>@foreach ($eligibilityCheck['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach</ul></section>
    @endif

    <section class="ug-hostel-footer-notices" aria-label="Hostel guidance">
        <div class="ug-hostel-note">
            <strong>Use your allocation responsibly</strong>
            Hostel bed spaces and permits are personal and cannot be sold or transferred. Report suspicious activity to Hostel Management or Student Affairs.
        </div>
    </section>

</main>

<script>
    (function () {
        const page = document.querySelector('.ug-hostel-page');
        if (!page) return;

        const hall = document.getElementById('ug-hostel-hall');
        const block = document.getElementById('ug-hostel-block');
        const room = document.getElementById('ug-hostel-room');
        const bed = document.getElementById('ug-hostel-bed');
        const status = document.getElementById('ug-hostel-status');
        const csrf = page.querySelector('input[name="_token"]')?.value || '';

        const announcementContent = page.querySelector('[data-announcement-content]');
        const announcementToggle = page.querySelector('[data-announcement-toggle]');
        const announcementToggleLabel = page.querySelector('[data-announcement-toggle-label]');
        if (announcementContent && announcementToggle) {
            const updateAnnouncementToggle = () => {
                if (announcementContent.classList.contains('is-expanded')) {
                    announcementToggle.classList.add('is-visible');
                    announcementToggle.hidden = false;
                    return;
                }
                announcementContent.classList.add('is-collapsed');
                announcementContent.classList.remove('is-expanded');
                const needsToggle = announcementContent.scrollHeight > announcementContent.clientHeight + 2;
                announcementToggle.classList.toggle('is-visible', needsToggle);
                announcementToggle.hidden = !needsToggle;
            };

            announcementToggle.addEventListener('click', () => {
                const expanded = announcementContent.classList.toggle('is-expanded');
                announcementContent.classList.toggle('is-collapsed', !expanded);
                announcementToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                if (announcementToggleLabel) announcementToggleLabel.textContent = expanded ? 'Show less' : 'Read more';
                const icon = announcementToggle.querySelector('i');
                if (icon) icon.className = expanded ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
            });

            updateAnnouncementToggle();
            window.addEventListener('resize', updateAnnouncementToggle);
        }

        const resetSelect = (select, label) => {
            if (!select) return;
            select.innerHTML = '<option value="">' + label + '</option>';
            select.disabled = true;
        };

        const loadOptions = async (url, payload, select, label) => {
            if (!select) return;
            select.disabled = true;
            select.innerHTML = '<option value="">Loading available options…</option>';
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: new URLSearchParams({ ...payload, _token: csrf })
                });
                if (!response.ok) throw new Error('Request failed');
                const html = await response.text();
                select.innerHTML = html || '<option value="">No options available</option>';
                select.disabled = !html || !select.options.length;
                if (status) status.textContent = select.disabled ? 'No available options were found. Try another selection.' : 'Select the next option to continue.';
            } catch (error) {
                select.innerHTML = '<option value="">Could not load options</option>';
                select.disabled = true;
                if (status) status.textContent = 'We could not load the available options. Please try again.';
            }
        };

        hall?.addEventListener('change', function () {
            resetSelect(room, 'Select a block first');
            resetSelect(bed, 'Select a room first');
            if (!this.value) { resetSelect(block, 'Select a hall first'); if (status) status.textContent = 'Start by selecting a hall.'; return; }
            loadOptions('{{ url('block') }}', { hall: this.value }, block, 'Select a block');
        });
        block?.addEventListener('change', function () {
            resetSelect(bed, 'Select a room first');
            if (!this.value) { resetSelect(room, 'Select a block first'); return; }
            loadOptions('{{ url('room') }}', { hall: hall.value, block: this.value }, room, 'Select a room');
        });
        room?.addEventListener('change', function () {
            if (!this.value) { resetSelect(bed, 'Select a room first'); return; }
            loadOptions('{{ url('bed') }}', { hall: hall.value, block: block.value, room: this.value }, bed, 'Select a bed');
        });

        const startLoading = function (control, fallbackLabel) {
            if (!control || control.classList.contains('is-loading') || control.disabled) return false;
            const loadingLabel = control.dataset.loadingLabel || fallbackLabel || 'Please wait…';
            let spinner = control.querySelector('.ug-hostel-spinner');
            if (!spinner) {
                spinner = document.createElement('span');
                spinner.className = 'ug-hostel-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                control.prepend(spinner);
            }
            control.classList.add('is-loading');
            control.setAttribute('aria-busy', 'true');
            if (control.tagName === 'INPUT') {
                control.value = loadingLabel;
            } else {
                const label = control.querySelector('[data-button-label]') || control.querySelector('span:last-child');
                if (label) {
                    label.textContent = loadingLabel;
                } else {
                    const textNode = Array.from(control.childNodes).find(node => node.nodeType === Node.TEXT_NODE && node.textContent.trim());
                    if (textNode) textNode.textContent = ' ' + loadingLabel;
                }
            }
            if (control.matches('button, input[type="submit"]')) control.disabled = true;
            else {
                control.setAttribute('aria-disabled', 'true');
                control.style.pointerEvents = 'none';
            }
            return true;
        };

        const pgPayButtons = page.querySelectorAll('.js-ug-pg-pin-paynow, .js-ug-pg-hostel-paynow');
        if (pgPayButtons.length) {
            const pgPublicKey = @json(config('services.remita_pg.public_key'));
            const pgRemitaScriptUrl = @json(rtrim((string) (config('services.remita_pg.base_url') ?: \App\Http\Controllers\SystemSettingsController::getRemitaBaseUrl()), '/') . '/payment/v1/remita-pay-inline.bundle.js');
            const verifyUrl = @json(url('/verify'));
            let remitaScriptPromise = null;
            const notifyPayment = function (title, message, type) {
                if (window.Swal && typeof window.Swal.fire === 'function') {
                    window.Swal.fire({ icon: type || 'info', title: title, text: message, confirmButtonColor: '#1577b9' });
                } else if (typeof window.swal === 'function') {
                    window.swal(title, message, type || 'info');
                } else {
                    window.alert(message);
                }
            };
            const loadRemita = function () {
                if (window.RmPaymentEngine) return Promise.resolve();
                if (remitaScriptPromise) return remitaScriptPromise;
                remitaScriptPromise = new Promise(function (resolve, reject) {
                    let script = document.querySelector('script[src*="remita-pay-inline.bundle.js"]');
                    if (!script) {
                        script = document.createElement('script');
                        script.src = pgRemitaScriptUrl;
                        script.async = true;
                        document.head.appendChild(script);
                    }
                    const started = Date.now();
                    const timer = window.setInterval(function () {
                        if (window.RmPaymentEngine) {
                            window.clearInterval(timer);
                            resolve();
                        } else if (Date.now() - started > 15000) {
                            window.clearInterval(timer);
                            reject(new Error('The secure payment window is not available right now. Please try again later.'));
                        }
                    }, 150);
                    script.addEventListener('error', function () {
                        window.clearInterval(timer);
                        reject(new Error('The secure payment window is not available right now. Please try again later.'));
                    }, { once: true });
                });
                return remitaScriptPromise;
            };

            pgPayButtons.forEach(function (payButton) {
                payButton.addEventListener('click', async function () {
                if (payButton.disabled) return;
                const rrr = payButton.dataset.rrr;
                if (!rrr || !pgPublicKey) {
                    notifyPayment('Payment unavailable', 'We could not open this payment right now. Please try again later.', 'error');
                    return;
                }
                const originalHtml = payButton.innerHTML;
                startLoading(payButton, 'Opening payment…');
                try {
                    await loadRemita();
                    const engine = window.RmPaymentEngine.init({
                        key: pgPublicKey,
                        processRrr: true,
                        channels: 'card,bank,branch,ussd,qr,ibank,paywithremita,buyoncredit,wallet,phonenumber,transfer,enaira',
                        transactionId: (payButton.classList.contains('js-ug-pg-hostel-paynow') ? 'UG-PG-HOSTEL-BED-' : 'UG-PG-HOSTEL-PIN-') + Date.now() + '-' + Math.random().toString(36).slice(2, 8),
                        extendedData: { customFields: [{ name: 'rrr', value: rrr }] },
                        onSuccess: function () {
                            payButton.innerHTML = '<span class="ug-hostel-spinner" aria-hidden="true"></span> Checking payment…';
                            window.location.href = verifyUrl + '?rrr=' + encodeURIComponent(rrr);
                        },
                        onError: function (response) {
                            payButton.innerHTML = originalHtml;
                            payButton.disabled = false;
                            payButton.classList.remove('is-loading');
                            payButton.removeAttribute('aria-busy');
                            notifyPayment('Payment not completed', (response && (response.message || response.error)) || 'The payment was not completed. Please try again later.', 'error');
                        },
                        onClose: function () {
                            payButton.innerHTML = originalHtml;
                            payButton.disabled = false;
                            payButton.classList.remove('is-loading');
                            payButton.removeAttribute('aria-busy');
                        }
                    });
                    if (!engine || typeof engine.showPaymentWidget !== 'function') throw new Error('The secure payment window is unavailable.');
                    engine.showPaymentWidget();
                } catch (error) {
                    payButton.innerHTML = originalHtml;
                    payButton.disabled = false;
                    payButton.classList.remove('is-loading');
                    payButton.removeAttribute('aria-busy');
                    notifyPayment('Payment service unavailable', error.message || 'The secure payment window is not available right now. Please try again later.', 'error');
                }
                });
            });
        }

        page.querySelectorAll('form[data-confirm-cancel]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === '1') return;
                event.preventDefault();
                const button = event.submitter || form.querySelector('button[type="submit"]');
                const submitConfirmed = function () {
                    form.dataset.confirmed = '1';
                    if (typeof form.requestSubmit === 'function') form.requestSubmit(button || undefined);
                    else form.submit();
                };
                if (window.Swal && typeof window.Swal.fire === 'function') {
                    window.Swal.fire({
                        icon: 'warning',
                        title: 'Cancel this payment reference?',
                        text: 'This will close the current reference. You can create a new one afterward.',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, cancel reference',
                        cancelButtonText: 'Keep payment',
                        confirmButtonColor: '#c43b45',
                        cancelButtonColor: '#64748b',
                    }).then(function (result) { if (result.isConfirmed) submitConfirmed(); });
                } else if (window.confirm('Cancel this payment reference? You can create a new one afterward.')) {
                    submitConfirmed();
                }
            });
        });

        page.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.hasAttribute('data-confirm-cancel') && form.dataset.confirmed !== '1') return;
                const button = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
                if (!button) return;
                if (!startLoading(button, 'Submitting…')) event.preventDefault();
            });
        });

        page.querySelectorAll('a.ug-hostel-button[href]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                if (!startLoading(link, 'Opening…')) event.preventDefault();
            });
        });
    })();
</script>
