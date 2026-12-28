@php
    $correction = $correction ?? null;
    $fund = old('sponsor', optional($correction)->sponsor) === 'NELFUND';
    $reports = $paymentComplaints;
@endphp
<div class="ps-work ps-stack">
    @include('payment-support.ui')
    <header class="ps-top">
        <div>
            <span class="ps-eyebrow">Payments / Help</span>
            <h1>{{ $correction ? 'Correct a payment report' : 'Report a missing payment' }}</h1>
            <p>{{ $correction ? 'Check the reason below and update the details before sending again.' : 'Already paid but can’t see it in your payment history? Send the details below.' }}</p>
        </div>
        <div class="ps-actions">
            <a class="ps-btn" href="{{ url('/payment') }}">&larr; Back to payments</a>
            @if ($reports->isNotEmpty())
                <a class="ps-btn" href="#reports">My reports ({{ $reports->count() }}) &darr;</a>
            @endif
        </div>
    </header>
    @include('payment-support.messages')
    <div class="ps-split">
        <section class="ps-box ps-stack" id="new-report" style="scroll-margin-top:105px">
            @if ($correction)
                <h2>Correct report #{{ $correction->id }}</h2>
                <div class="ps-banner ps-warn"><strong>What to correct</strong><br>{{ $correction->rejection_reason }}</div>
                <p>Your corrected report will join the end of the queue. You can still see the original in My reports.</p>
            @else
                <div><h2>Payment details</h2><p>Use your receipt or NELFUND account. Send one report for each missing payment.</p></div>
            @endif
            <form method="post" action="{{ route('payment-issues.store', $correction ? ['correct' => $correction->id] : []) }}" class="ps-stack" id="paymentIssueForm"
                  data-title="{{ $correction ? 'Send the corrected details?' : 'Send this report?' }}" data-confirm="Check the session, level and reference. You can follow your report on your dashboard.">
                @csrf
                <div class="ps-fields">
                    <label>Payment service
                        <select class="ps-input" name="service_key" required>
                            <option value="">What did you pay for?</option>
                            @foreach ($paymentComplaintServices as $service)
                                <option value="{{ $service['key'] }}" {{ old('service_key', optional($correction)->service_key) === $service['key'] ? 'selected' : '' }}>{{ $service['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Who paid?
                        <select class="ps-input" name="sponsor" id="piSponsor" required>
                            <option value="SELF" {{ !$fund ? 'selected' : '' }}>Self sponsor (Remita)</option>
                            <option value="NELFUND" {{ $fund ? 'selected' : '' }}>NELFUND</option>
                        </select>
                    </label>
                    <label>Academic session
                        <select class="ps-input" name="session" id="piSession" required>
                            <option value="">Choose the session</option>
                            @foreach ($paymentComplaintSessions as $term)
                                <option value="{{ $term }}" {{ old('session', optional($correction)->session) === $term ? 'selected' : '' }}>{{ $term }}</option>
                            @endforeach
                        </select>
                        <small>Which session was the payment for?</small>
                    </label>
                    <label>Level in that session
                        <select class="ps-input" name="level" required>
                            <option value="">Choose your level</option>
                            @foreach (range(100,700,100) as $level)
                                <option value="{{ $level }}" {{ (string) old('level', optional($correction)->level) === (string) $level ? 'selected' : '' }}>{{ $level }} level</option>
                            @endforeach
                        </select>
                        <small id="levelHelp">Choose your level then, even if it’s different now.</small>
                    </label>
                    <div>
                        <label for="piReference" id="piReferenceLabel">{{ $fund ? 'NELFUND Tracking ID' : 'Remita reference (RRR)' }}</label>
                        <input id="piReference" class="ps-input" name="reference" type="text" value="{{ old('reference', optional($correction)->reference) }}" required maxlength="120"
                               autocapitalize="none" spellcheck="false" aria-describedby="piHelp" placeholder="{{ $fund ? 'e.g. #123456' : '12-digit RRR' }}">
                        <small id="piHelp" aria-live="polite">Copy the RRR from your Remita receipt or the Tracking ID from your NELFUND portal.</small>
                    </div>
                    <label>Amount paid (₦) <small style="display:inline">Optional</small>
                        <input name="amount_claimed" value="{{ old('amount_claimed', optional($correction)->amount_claimed) }}" class="ps-input" inputmode="decimal" placeholder="105000.00">
                        <small>Enter the amount without commas.</small>
                    </label>
                    <label class="ps-full">Message <small style="display:inline">Required · at least 20 characters</small>
                        <textarea class="ps-input" name="student_note" rows="3" minlength="20" maxlength="2000" required placeholder="Tell us what happened with this payment (at least 20 characters).">{{ old('student_note', optional($correction)->student_note) }}</textarea>
                        <small id="piMessageCount" class="ps-character-count" aria-live="polite">0/2000 characters · 20 minimum</small>
                        <small>Explain what you paid and what is missing. Don’t include your password, PIN or bank card details.</small>
                    </label>
                </div>
                <div class="ps-banner ps-warn"><strong>Before you send</strong><br>Only report a payment you made or received through NELFUND. False reports may lead to a penalty.</div>
                <label class="ps-check"><input type="checkbox" name="agreement" value="1" required><span>I confirm that this payment is genuine and the details are correct.</span></label>
                <button type="submit" class="ps-btn ps-main">{{ $correction ? 'Send corrected report' : 'Send report' }}</button>
                @if ($correction)
                    <a class="ps-btn" href="{{ route('payment-issues.index') }}#reports">Cancel correction</a>
                @endif
            </form>
        </section>
        <div class="ps-stack">
            @include('payment-support.progress')
            <div class="ps-banner">Already sent a report? Check its status here before paying again.</div>
        </div>
    </div>
</div>
<script>
(function () {
    const form = document.getElementById('paymentIssueForm');
    const sponsor = form.elements.sponsor, ref = form.elements.reference;
    const note = form.elements.student_note, noteCount = document.getElementById('piMessageCount');
    const values = { SELF: '', NELFUND: '' };
    let last = sponsor.value;
    function update() {
        const fund = sponsor.value === 'NELFUND';
        if (last !== sponsor.value) {
            values[last] = ref.value;
            ref.value = values[sponsor.value];
            last = sponsor.value;
        }
        document.getElementById('piReferenceLabel').textContent = fund ? 'NELFUND Tracking ID' : 'Remita reference (RRR)';
        document.getElementById('piHelp').textContent = fund
            ? 'Open your NELFUND portal and copy the full Tracking ID, including the # if shown.'
            : 'Enter the 12 digits on your Remita receipt. Keep any leading zeros.';
        ref.inputMode = fund ? 'text' : 'numeric';
        ref.placeholder = fund ? 'e.g. #123456' : '12-digit RRR';
        ref.maxLength = fund ? 120 : 20;
        ref.removeAttribute('pattern');
        ref.setCustomValidity('');
    }
    function check() {
        ref.setCustomValidity(sponsor.value === 'SELF' && ref.value && !/^\d{12}$/.test(ref.value.replace(/[ -]/g,'')) ? 'Enter the 12 digits on your Remita receipt.' : '');
    }
    function levelHint() {
        document.getElementById('levelHelp').textContent = 'Choose your level in ' + (form.elements.session.value || 'that session') + ', even if it’s different now.';
    }
    function updateMessageCount() {
        const count = Array.from(note.value).length;
        noteCount.textContent = count + '/2000 characters · ' + (count >= 20 ? 'minimum met' : (20 - count) + ' more needed');
        noteCount.classList.toggle('ps-count-ok', count >= 20);
        note.setCustomValidity(count < 20 ? 'Please enter at least 20 characters in your message.' : '');
    }
    ref.addEventListener('input',check);
    note.addEventListener('input',updateMessageCount);
    sponsor.addEventListener('change',update);
    form.elements.session.addEventListener('change',levelHint);
    window.addEventListener('pageshow',function(){ update(); levelHint(); updateMessageCount(); });
    update(); levelHint(); updateMessageCount();
})();
</script>
