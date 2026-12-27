@php
    $sessionArgs = $term && strtolower($term) !== 'all' ? ['session' => $term] : [];
    $toReports = fn ($stage) => route('nelfund-officer.reports.index', $sessionArgs + ['status' => $stage]);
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
    @include('Admin.nelfund-report-stages', ['scope'=>$sessionArgs, 'activeStage'=>null])
</section>
<style>
.nf-report-summary{background:#fff;border:1px solid #dce7f0;border-radius:16px;padding:clamp(14px,2vw,22px);margin:20px 0}
.nf-report-summary .nf-top{margin-bottom:14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
@media(max-width:540px){.nf-report-summary .nf-btn{width:100%;justify-content:center}}
</style>
