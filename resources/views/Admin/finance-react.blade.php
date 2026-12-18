@php
    $isAdmin = session('accType') === 'Admin';
    $financeBoot = [
        'mode' => $page === 'remita finance live' ? 'live' : 'records',
        'session' => $selectedFinanceSession ?? $fees_session,
        'sessions' => ($financeSessions ?? $session)->pluck('title')->values(),
        'faculties' => $faculty ?? [],
        'admin' => $isAdmin,
        'upload' => $isAdmin && in_array(strtoupper((string) session('username')), ['SP11913', 'SU'], true),
        'csrf' => csrf_token(),
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/finance-react.css') }}?v={{ filemtime(public_path('css/finance-react.css')) }}">
<script type="application/json" id="finance-config">{!! json_encode($financeBoot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@if($isAdmin && $page === 'fees due')
<div style="max-width:1280px;margin:0 auto 14px;padding:0 12px;display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap">
    <a href="{{ route('admin.make-payment') }}" class="btn btn-success"><i class="fas fa-money-check-dollar mr-1"></i> Make payment</a>
    <a href="{{ route('admin.make-payment', ['reconcile' => 1]) }}" class="btn btn-warning"><i class="fas fa-link mr-1"></i> Record missing payment</a>
</div>
@endif
<div id="finance-react-root"><div class="fr-boot"><span></span>Opening finance overview…</div></div>
<noscript>Please enable JavaScript to view collections and payment records.</noscript>
@if($isAdmin && $page === 'fees due')
<div class="fr-legacy">@include('Admin.finance-payment-tools')</div>
@endif
<script src="{{ asset('js/finance-react.js') }}?v={{ filemtime(public_path('js/finance-react.js')) }}" defer></script>
@if ($page === 'fees due' && ! $isAdmin)
<style>
    /* Detailed filters and payment ledgers are administrator-only. Keep the
       collection summary visible to authorised staff without exposing records. */
    .fr-app .fr-ledger {
        display: none !important;
    }
</style>
@endif
