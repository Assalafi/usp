@php
    $sessionArgs = $term && strtolower($term) !== 'all' ? ['session' => $term] : [];
    $toReports = fn ($stage) => route('nelfund-officer.reports.index', $sessionArgs + ['status' => $stage]);
    $pending = ($counts['submitted'] ?? 0) + ($counts['under_review'] ?? 0);
@endphp
<section class="nf-report-summary" aria-label="NELFUND payment reports">
    <div class="nf-top">
        <div>
            <h2>Student payment reports</h2>
            <p>{{ $sessionArgs ? $term : 'All sessions' }} &middot; {{ number_format($counts->sum()) }} NELFUND reports</p>
        </div>
        <a class="nf-btn nf-primary" href="{{ $toReports('under_review') }}">
            <i class="fas fa-clipboard-check" aria-hidden="true"></i> Review reports
        </a>
    </div>
    <div class="nf-report-totals">
        @foreach (['under_review'=>'Under review', 'verified'=>'Awaiting approval', 'approved'=>'Approved', 'rejected'=>'Rejected'] as $key => $label)
            <a href="{{ $toReports($key) }}" class="nf-report-{{ $key }}">
                <span>{{ $label }}</span>
                <strong>{{ number_format($key === 'under_review' ? $pending : ($counts[$key] ?? 0)) }}</strong>
            </a>
        @endforeach
    </div>
</section>
<style>
.nf-report-summary{background:#fff;border:1px solid #dce7f0;border-radius:16px;padding:clamp(14px,2vw,22px);margin:20px 0}
.nf-report-summary .nf-top{margin-bottom:14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
.nf-report-totals{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.nf-report-totals a{display:flex;flex-direction:column;justify-content:space-between;gap:5px;color:#39556c;background:#f6f9fc;border:1px solid #e1eaf2;border-radius:12px;padding:14px;font-size:14px;font-weight:600;text-decoration:none;overflow-wrap:anywhere}
.nf-report-totals a strong{font-size:24px;color:#173750;line-height:1.25}
.nf-report-totals a.nf-report-under_review{background:#e9f3ff;color:#095ca2;border-color:#bfdbfb}
.nf-report-totals a:hover,.nf-report-totals a:focus-visible{border-color:#065ca4;box-shadow:0 0 0 2px #d4eaff;text-decoration:none}
@media(max-width:850px){.nf-report-totals{grid-template-columns:repeat(2,minmax(0,1fr))}.nf-report-totals a{padding:11px;font-size:13px}}
@media(max-width:540px){.nf-report-summary .nf-btn{width:100%;justify-content:center}}
</style>
