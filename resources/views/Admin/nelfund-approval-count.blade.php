<a href="{{ route('nelfund-officer.approvals') }}" class="nf-btn" style="margin:0 0 16px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:14px 18px;color:#754a08;background:#fff9eb;border-color:#f2dfb5">
    <span><i class="fas fa-hourglass-half mr-2"></i> Awaiting admin approval <strong class="ml-2">{{ number_format($nelfundPendingActionCount ?? 0) }}</strong></span>
    <span>My requests <i class="fas fa-arrow-right ml-2"></i></span>
</a>
