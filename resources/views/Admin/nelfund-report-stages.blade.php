@php
    $stages = [
        'under_review' => ['Under review', 'fa-clock'],
        'verified' => ['Awaiting approval', 'fa-clipboard-check'],
        'approved' => ['Approved', 'fa-check-circle'],
        'rejected' => ['Rejected', 'fa-times-circle'],
    ];
    $pending = ($counts['submitted'] ?? 0) + ($counts['under_review'] ?? 0);
@endphp
<nav class="nf-report-totals" aria-label="NELFUND reports by status for {{ $term ?: 'all sessions' }}">
    @foreach ($stages as $key => [$label, $icon])
        <a href="{{ route('nelfund-officer.reports.index', $scope + ['status'=>$key]) }}" class="nf-report-{{ $key }}"
           @if (($activeStage ?? null) === $key) aria-current="page" @endif>
            <i class="fas {{ $icon }}" aria-hidden="true"></i>
            <span>{{ $label }}</span>
            <strong>{{ number_format($key === 'under_review' ? $pending : ($counts[$key] ?? 0)) }}</strong>
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
        </a>
    @endforeach
</nav>
<style>
.nf-report-totals{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;container-type:inline-size}
.nf-report-totals .nf-report-under_review{--shade:#97540b;--wash:#fff1d7}
.nf-report-totals .nf-report-verified{--shade:#185baa;--wash:#e7f1ff}
.nf-report-totals .nf-report-approved{--shade:#087259;--wash:#ddf7ec}
.nf-report-totals .nf-report-rejected{--shade:#b22a47;--wash:#ffebef}
.nf-report-totals a{display:grid;grid-template-columns:auto minmax(0,1fr) auto;grid-template-rows:auto auto;align-items:center;gap:3px 12px;background:white;border:1px solid #dce5ee;border-radius:13px;padding:16px;color:#425971;font-size:14px;line-height:1.35;font-weight:600;overflow-wrap:anywhere;text-decoration:none}
.nf-report-totals a>i:first-child{display:grid;place-items:center;grid-row:1/3;width:42px;height:42px;border-radius:12px;background:var(--wash);color:var(--shade);font-size:18px}
.nf-report-totals a>i:last-child{grid-column:3;grid-row:1/3;font-size:11px;color:var(--shade)}
.nf-report-totals a strong{font-size:25px;color:#16354c;line-height:1.2;font-variant-numeric:tabular-nums}
.nf-report-totals a:hover,.nf-report-totals a:focus-visible,.nf-report-totals a[aria-current]{color:var(--shade);text-decoration:none;border-color:var(--shade);box-shadow:inset 0 -3px var(--shade)}
@container(max-width:1020px){.nf-report-totals a{padding:12px;gap:5px 8px;font-size:13px}.nf-report-totals a>i:last-child{display:none}.nf-report-totals a>i:first-child{width:34px;height:34px;font-size:15px}}
@media(max-width:980px){.nf-report-totals{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}}
@container(max-width:510px){.nf-report-totals a{grid-template-columns:minmax(0,1fr) auto;grid-template-rows:1fr auto;padding:10px;font-size:12px}.nf-report-totals a>i:first-child{grid-column:2;grid-row:2;width:28px;height:28px;font-size:13px;border-radius:8px}.nf-report-totals a strong{font-size:21px}}
</style>
