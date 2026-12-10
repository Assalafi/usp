<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>Student Identity Card</title>
<style>
@page { size: 53.98mm 85.6mm; margin: 0; }
html,body { margin:0; padding:0; }
body { font-family:'DejaVu Sans',sans-serif; color:#101224; font-size:6pt; }
.card { position:relative; width:53.98mm; height:85.59mm; overflow:hidden; }
.front { background:#d1dfe2; } .back { background:#fff; page-break-before:always; }
.corner { position:absolute; top:0; width:19mm; height:17mm; } .front .corner { left:0; } .back .corner { right:0; }
.crest { position:absolute; left:21.49mm; top:1.5mm; width:11mm; height:13mm; }
.crest img,.photo img,.signature img { position:absolute; }
.university { position:absolute; left:1mm; top:15.1mm; width:51.98mm; font-size:7.1pt; font-weight:bold; text-align:center; white-space:nowrap; }
.motto { position:absolute; top:18.7mm; left:1mm; width:51.98mm; text-align:center; color:#bb4238; font-weight:bold; font-style:italic; font-size:6.3pt; }
.address { position:absolute; top:22.4mm; left:1mm; width:51.98mm; font-size:4.7pt; font-weight:bold; text-align:center; }
.matric { position:absolute; top:25mm; left:1mm; width:51.98mm; text-align:center; font-weight:bold; color:#bb4238; }
.photo { position:absolute; left:11.99mm; top:29.5mm; width:30mm; height:28.5mm; background:#fff; }
.name { position:absolute; top:58.6mm; left:1.5mm; width:50.98mm; height:5.8mm; text-align:center; font-weight:bold; line-height:1.05; }
.fields { position:absolute; top:64.6mm; left:1.5mm; width:50.98mm; border-collapse:collapse; table-layout:fixed; }
.fields td { padding:0 0 .3mm; vertical-align:top; line-height:1.06; }
.fields .label { width:13.8mm; color:#bb4238; font-size:5.5pt; font-weight:bold; } .fields .value { font-weight:bold; }
.field-row { position:relative; margin-bottom:.4mm; line-height:1.06; }
.field-row .label { position:absolute; left:0; top:0; }
.field-row .value { margin-left:14mm; width:36.9mm; }
.band { position:absolute; bottom:0; left:0; width:53.98mm; height:4.3mm; background:#101126; color:#fff; text-align:center; font-size:8pt; line-height:1.38; }
.qr { position:absolute; left:4mm; top:5.3mm; width:15mm; height:15mm; }
.chip { position:absolute; left:28mm; top:8mm; width:9mm; height:11mm; }
.ownership { position:absolute; top:22mm; left:3mm; width:47.98mm; text-align:center; font-size:5.5pt; font-weight:bold; line-height:1.02; }
.disclaimer { position:absolute; top:38.4mm; left:4mm; width:45.98mm; text-align:center; font-size:5.65pt; font-weight:bold; line-height:1.12; }
.dates { position:absolute; top:44.4mm; left:3mm; width:47.98mm; padding:.7mm 0; border-top:.55mm solid #a7be39; border-bottom:.55mm solid #a7be39; text-align:center; font-size:6.5pt; line-height:1.16; }
.dates span { color:#bb4238; } .dates strong { padding-left:2mm; color:#111; }
.kin { position:absolute; top:54mm; left:2mm; width:49.98mm; border-collapse:collapse; table-layout:fixed; }
.kin .label { width:19mm; font-size:5pt; white-space:nowrap; }
.kin .field-row { font-weight:bold; margin-bottom:.6mm; }
.kin .value { margin-left:19.5mm; width:30.48mm; }
.signature { position:absolute; left:17mm; width:20mm; height:7mm; } .holder-sign { top:63mm; } .registrar-sign { top:74mm; }
.signature-label { position:absolute; left:11.49mm; width:31mm; border-top:.2mm solid #68675f; text-align:center; font-size:6.7pt; font-weight:bold; line-height:1.2; padding-top:.4mm; }
.holder-label { top:70mm; } .registrar-label { top:80mm; } .back .band { height:1.4mm; }
</style></head><body>
<div class="card front">
<img class="corner" src="{{ $frontCorner }}" alt="">
<div class="crest">@if($logo['src'])<img src="{{ $logo['src'] }}" style="left:{{ $logo['left'] }}mm;top:{{ $logo['top'] }}mm;width:{{ $logo['width'] }}mm;height:{{ $logo['height'] }}mm;" alt="">@endif</div>
<div class="university">UNIVERSITY OF MAIDUGURI</div><div class="motto">... Centre of Excellence</div>
<div class="address">PMB 1069, Maiduguri Borno State, Nigeria.</div>
<div class="matric" style="font-size:{{ $matricText['size'] }}pt;">ID No. &nbsp; {{ $matricText['text'] }}</div>
<div class="photo">@if($photo['src'])<img src="{{ $photo['src'] }}" style="left:{{ $photo['left'] }}mm;top:{{ $photo['top'] }}mm;width:{{ $photo['width'] }}mm;height:{{ $photo['height'] }}mm;" alt="">@endif</div>
<div class="name" style="font-size:{{ $nameText['size'] }}pt;">{!! nl2br(e($nameText['text'])) !!}</div>
<div class="fields">
@foreach(['Faculty:' => $facultyText, 'Course:' => $programText, 'State:' => $stateText, 'Nationality:' => $nationalityText] as $label => $field)
<div class="field-row"><div class="label">{{ $label }}</div><div class="value" style="font-size:{{ $field['size'] }}pt;">{!! nl2br(e($field['text'])) !!}</div></div>
@endforeach
</div><div class="band">STUDENT IDENTITY CARD</div></div>
<div class="card back">
<img class="corner" src="{{ $backCorner }}" alt="">
@if($qrData)<img class="qr" src="{{ $qrData }}" alt="Card details QR code">@endif
<img class="chip" src="{{ $chipData }}" alt="">
<div class="ownership">This Identity card is the property of the University of Maiduguri and Relates only to the Identity of the Holder whose certified photograph is on the reverse side.<br>If found, please return it to the Registrar.</div>
<div class="disclaimer">The University disowns any improper<br>use of this card.</div>
<div class="dates"><span>Date Issued:</span><strong>{{ $issueDate }}</strong><br><span>Expiry Date:</span><strong>{{ $expiryDate }}</strong></div>
<div class="kin"><div class="field-row"><div class="label">Next of kin Name:</div><div class="value" style="font-size:{{ $kinText['size'] }}pt;">{!! nl2br(e($kinText['text'])) !!}</div></div><div class="field-row"><div class="label">Next of kin Phone:</div><div class="value" style="font-size:{{ $kinPhoneText['size'] }}pt;">{{ $kinPhoneText['text'] }}</div></div></div>
<div class="signature holder-sign">@if($signature['src'])<img src="{{ $signature['src'] }}" style="left:{{ $signature['left'] }}mm;top:{{ $signature['top'] }}mm;width:{{ $signature['width'] }}mm;height:{{ $signature['height'] }}mm;" alt="">@endif</div><div class="signature-label holder-label">Student's Signature</div>
<div class="signature registrar-sign">@if($registrarSignature['src'])<img src="{{ $registrarSignature['src'] }}" style="left:{{ $registrarSignature['left'] }}mm;top:{{ $registrarSignature['top'] }}mm;width:{{ $registrarSignature['width'] }}mm;height:{{ $registrarSignature['height'] }}mm;" alt="">@endif</div><div class="signature-label registrar-label">Registrar's Signature</div>
<div class="band"></div></div></body></html>
