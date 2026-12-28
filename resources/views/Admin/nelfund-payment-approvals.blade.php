@include('Admin.nelfund-workspace-style')
@php
    $labels = ['pending'=>'Awaiting approval','approved'=>'Approved','rejected'=>'Rejected','all'=>'All requests'];
    $sources = ['single'=>'Single entry','bulk'=>'Bulk entry','upload'=>'Spreadsheet','edit'=>'Correction','delete'=>'Removal','bulk_delete'=>'Bulk removal'];
    $icons = ['pending'=>'hourglass-half','approved'=>'check-circle','rejected'=>'times-circle','all'=>'folder-open'];
    $url = route($isReviewer ? 'nelfund-approvals.index' : 'nelfund-officer.approvals');
    $money = fn($value) => '₦'.number_format((float)$value,2);
@endphp
<link rel="stylesheet" href="{{ asset('css/nelfund-approvals.css') }}?v={{ filemtime(public_path('css/nelfund-approvals.css')) }}">
<main class="nf-workspace nqa">
    <header class="nf-top">
        <div><span class="nf-kicker">NELFUND / School fees</span>
            <h1>{{ $isReviewer ? 'NELFUND approvals' : 'My payment requests' }}</h1>
            <p>{{ $isReviewer ? 'Review each request before changing student balances.' : 'Your payments stay unchanged until an administrator approves your request.' }}</p>
        </div>
        @unless($isReviewer)<a class="nf-btn" href="{{ route('nelfund-officer.manage') }}"><i class="fas fa-arrow-left"></i> Payment records</a>@endunless
    </header>
    @if(session('success'))<div class="alert alert-success mb-0" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>@endif
    <nav class="nqa-stats" aria-label="Request status">
        @foreach($labels as $key=>$label)
            <a href="{{ $url.'?'.http_build_query(compact('source','search')+['status'=>$key]) }}" aria-current="{{ $status === $key ? 'page' : 'false' }}">
                <span><i class="fas fa-{{ $icons[$key] }} nq-{{ $key }}"></i> {{ $label }}</span>
                <strong>{{ number_format($counts[$key] ?? 0) }}</strong>
            </a>
        @endforeach
    </nav>
    @if($isReviewer && $recentBatches->isNotEmpty())
        <details class="nf-panel" style="padding:0 16px">
            <summary>Recent approval batches · Resume or view results</summary>
            <div class="nf-toolbar pb-3">
                @foreach($recentBatches as $batch)
                    <a class="nf-btn nf-small" href="{{ route('nelfund-batches.show',$batch->id) }}">{{ $batch->started_at ? 'Progress' : 'Preview' }} · {{ $batch->created_at }} · {{ substr($batch->id,0,6) }}</a>
                @endforeach
            </div>
        </details>
    @endif
    <section class="nf-panel">
        <form class="nqa-filter" action="{{ $url }}" method="get">
            <input type="hidden" name="status" value="{{ $status }}">
            <label>Find a request<input name="search" type="search" value="{{ $search }}" maxlength="80" placeholder="Request no., student ID or reference"></label>
            <label>Request type<select name="source"><option value="">All types</option>
                @foreach($sources as $value=>$label)<option value="{{ $value }}" {{ $source === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach
            </select></label>
            <button class="nf-btn nf-primary" type="submit"><i class="fas fa-search"></i> Search</button>
            <a class="nf-btn" href="{{ $url }}">Reset</a>
        </form>
        @if($isReviewer && ($counts['pending'] ?? 0) && in_array($status,['pending','all']))
            <form method="post" id="nqaBatch" action="{{ route('nelfund-batches.prepare') }}" class="nf-toolbar nqa-batch">
                @csrf
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="source" value="{{ $source }}">
                <button class="nf-btn" name="scope" value="all"><i class="fas fa-layer-group" aria-hidden="true"></i> Review all {{ number_format($counts['pending']) }} pending across pages</button>
                <button class="nf-btn" name="scope" value="clean"><i class="fas fa-filter" aria-hidden="true"></i> Review new entries without warnings</button>
                <small>Uses the applied filters. You’ll confirm the totals on the next page before anything changes.</small>
            </form>
        @endif
        @if($isReviewer && $rows->contains('status','pending'))
            <div class="nqa-tools">
                <label><input type="checkbox" id="nqaAll"> Select pending on this page</label>
                <strong id="nqaCount" aria-live="polite">0 selected</strong>
                <button class="nf-btn nf-primary" type="submit" form="nqaBatch" name="scope" value="selected" disabled>Approve selected</button>
                <button class="nf-btn nq-rejected" data-decision="reject" disabled>Reject selected</button>
                <small>Large selections run in batches. Each request stays together.</small>
            </div>
        @endif
        @forelse ($rows as $row)
            @php
                $pending = $row->status === 'pending';
                $size = count($row->items);
                $first = $row->items[0] ?? [];
                $invoice = (object) ($row->before[$first['existing_id'] ?? 0] ?? $invoices->get($first['existing_id'] ?? 0) ?? []);
                $label = $sources[$row->source] ?? ucfirst($row->action);
                $total = collect($row->items)->sum(function($item) use ($invoices, $row) {
                    $current = (object) ($row->before[$item['existing_id'] ?? 0] ?? $invoices->get($item['existing_id'] ?? 0) ?? []);
                    return $item['amount'] ?? (($current->base_amount ?? 0) ?: ($current->amount ?? 0));
                });
            @endphp
            <article class="nqa-row">
                <div class="nqa-line">
                    <div class="nqa-name">
                        @if($isReviewer && $pending)
                            <input type="checkbox" form="nqaBatch" name="ids[]" value="{{ $row->id }}" data-size="{{ $size }}" data-kind="{{ $label }}" aria-label="Select request #{{ $row->id }}">
                        @endif
                        <div><strong>#{{ $row->id }} · {{ $label }}</strong>
                            <small>{{ $row->actor_username }} · {{ \Carbon\Carbon::parse($row->created_at)->format('d M Y, g:i a') }}</small>
                        </div>
                    </div>
                    <div><strong>{{ $size === 1 ? ($first['student'] ?? $invoice->name ?? 'Invoice #'.$row->invoice_id) : number_format($size).' payments' }}</strong>
                        <small>{{ $first['session'] ?? $invoice->session ?? 'Multiple sessions' }} · {{ $size === 1 ? ($first['reference'] ?? $invoice->rrr ?? 'No reference') : number_format($size).' records' }}</small>
                    </div>
                    <div><strong>{{ $money($total) }}</strong><small>{{ $row->action === 'delete' ? 'To remove' : 'Proposed amount' }}</small></div>
                    <span class="nqa-tag nq-{{ $row->status }}">{{ $labels[$row->status] }}</span>
                </div>
                @if($row->reason)<p class="nqa-note"><b>Officer’s reason:</b> {{ $row->reason }}</p>@endif
                @unless($pending)
                    <p class="nqa-note">{{ $labels[$row->status] }} by {{ $row->reviewed_username }} · {{ \Carbon\Carbon::parse($row->reviewed_at)->format('d M Y, g:i a') }}
                        @if($row->reviewed_reason)<br><b>{{ $row->status === 'rejected' ? 'Reason' : 'Note' }}:</b> {{ $row->reviewed_reason }}@endif
                    </p>
                @endunless
                <details>
                    <summary>View {{ number_format($size) }} payment {{ $size === 1 ? 'record' : 'records' }}</summary>
                    <div class="nqa-items">
                        @foreach($row->items as $item)
                            @php
                                $target = $item['existing_id'] ?? null;
                                $current = $invoices->get($target);
                                $old = (object) ($row->before[$target] ?? $current ?? []);
                            @endphp
                            <div>
                                <b>{{ $item['name'] ?? $old->name ?? 'Payment' }} {{ $item['student'] ?? '' }}</b>
                                @if($target)
                                    <span>Invoice #{{ $target }} · {{ $old->rrr ?? 'Unavailable' }} · {{ $old->session ?? '' }} · Level {{ $old->level ?? '—' }} · {{ $money(($old->base_amount ?? 0) ?: ($old->amount ?? 0)) }}</span>
                                @endif
                                @if($row->action !== 'delete')
                                    <span>{{ $target ? 'Update' : 'Add' }} · {{ $item['reference'] }} · {{ $item['session'] }} · Level {{ $item['level'] ?: 'From session' }} · {{ $money($item['amount']) }}</span>
                                @endif
                                @if(!empty($item['warning']))<span class="nq-pending">{{ $item['warning'] }}</span>@endif
                            </div>
                        @endforeach
                    </div>
                </details>
                @if($isReviewer && $pending)
                    <div class="nqa-actions">
                        <button class="nf-btn nq-rejected" data-id="{{ $row->id }}" data-size="{{ $size }}" data-kind="{{ $label }}" data-decision="reject">Reject</button>
                        <button class="nf-btn nf-primary" data-id="{{ $row->id }}" data-size="{{ $size }}" data-kind="{{ $label }}" data-decision="approve">Approve #{{ $row->id }}</button>
                    </div>
                @endif
            </article>
        @empty
            <div class="nf-empty"><i class="fas fa-inbox"></i><strong>No {{ $status === 'pending' ? 'requests awaiting approval' : 'matching requests' }}</strong>
                @if($search || $source)<a href="{{ $url }}">Clear filters</a>@endif
            </div>
        @endforelse
        <footer class="nf-pagination"><span>{{ number_format($rows->total()) }} requests · All sessions</span>{{ $rows->onEachSide(1)->links('pagination::bootstrap-4') }}</footer>
    </section>
    @if($isReviewer)
        <dialog id="nqaReview" aria-labelledby="nqaTitle">
            <form method="post" data-approve="{{ route('nelfund-approvals.bulk','approve') }}" data-reject="{{ route('nelfund-approvals.bulk','reject') }}">
                @csrf
                <h2 id="nqaTitle"></h2>
                <p id="nqaImpact"></p>
                <div id="nqaSelection"></div>
                <label><span id="nqaLabel"></span><textarea rows="3" maxlength="500"></textarea></label>
                <div class="nqa-actions"><button type="button" class="nf-btn">Cancel</button><button type="submit" class="nf-btn"></button></div>
            </form>
        </dialog>
        <script src="{{ asset('js/nelfund-approvals.js') }}?v={{ filemtime(public_path('js/nelfund-approvals.js')) }}" defer></script>
    @endif
</main>
