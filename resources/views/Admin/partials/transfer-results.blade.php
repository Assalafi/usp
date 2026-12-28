@php
    $listRoute = 'inter-transfer.admin';
    $key = 'status';
    $scope = ['session'=>$selectedSession,'search'=>$search,'department'=>$department,'payment_status'=>$paymentStatus,'transfer_type'=>$transferType];
    $reset = route($listRoute, $letters ? ['letters'=>1] : []);
    $activeStage = $stage;
    $tiles = [
        ''=>['All applications',$totals->sum(),'#075eab','#e9f4ff','M5 3h14v18H5z M8 8h8M8 12h8M8 16h5'],
        'processing'=>['In review',$totals->except(['Approved','Rejected'])->sum(),'#6544aa','#f2edff','M12 3a9 9 0 1 0 .01 0M12 7v5l4 2'],
        'Approved'=>['Approved',$totals->get('Approved',0),'#007466','#e2f7f0','M12 3a9 9 0 1 0 .01 0M8 12l3 3 5-6'],
        'Rejected'=>['Rejected',$totals->get('Rejected',0),'#ae3046','#ffedf1','M12 3a9 9 0 1 0 .01 0M9 9l6 6M9 15l6-6'],
    ];
    $filters = $scope + ($letters ? ['letters'=>1] : ['status'=>$stage]);
    $returnFilters = $filters + ['page'=>$applications->currentPage()];
    $stages = $totals->keys()->push($stage)->filter()->unique()->sort();
@endphp
<section data-cc-results>
    @if(!$letters)
    <nav class="cc-metrics" aria-label="{{ $letters ? 'Download history' : 'Application queues' }}" style="--count:{{ count($tiles) }}">
        @foreach($tiles as $value=>$tile)
            <a data-list class="cc-metric" style="--shade:{{ $tile[2] }};--tone:{{ $tile[3] }}" href="{{ route($listRoute,$scope+[$key=>$value]) }}" @if($activeStage === $value) aria-current="true" @endif>
                <b>{{ number_format($tile[1]) }}</b>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $tile[4] }}"/></svg>
                <span>{{ $tile[0] }}</span>
            </a>
        @endforeach
    </nav>
    @endif
    <section class="cc-panel">
        <form action="{{ route($listRoute) }}" class="cc-filters cc-pad transfer-filters" method="get" data-filters>
            <div>
                <label for="cc-search">Find an applicant</label>
                <input class="cc-control" id="cc-search" name="search" value="{{ $search }}" type="search" maxlength="120" placeholder="Name, application no., institution, ID, email or phone">
            </div>
            <div>
                <label for="cc-session">Academic session</label>
                <select class="cc-control" id="cc-session" name="session">
                    <option value="">All sessions</option>
                    @foreach($sessions->pluck('title')->push($currentSession)->push($selectedSession)->filter()->unique()->sortDesc() as $term)
                        <option value="{{ $term }}" {{ $term === $selectedSession ? 'selected' : '' }}>{{ $term }}{{ $term === $currentSession ? ' · current' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cc-destination">Requested department</label>
                <select class="cc-control" id="cc-destination" name="department">
                    <option value="">All departments</option>
                    @foreach($departments as $code=>$title)
                        <option value="{{ $code }}" {{ $department===(string)$code?'selected':'' }}>{{ $title }} ({{ $code }})</option>
                    @endforeach
                </select>
            </div>
            @if($letters)
                <input type="hidden" name="letters" value="1">
            @else
                <div>
                    <label for="cc-stage">Approval stage</label>
                    <select class="cc-control" name="status" id="cc-stage">
                        <option value="">All stages</option>
                        <option value="processing" {{ $stage==='processing'?'selected':'' }}>In review · all stages</option>
                        @foreach($stages as $option)
                            @if($option!=='processing')
                                <option value="{{ $option }}" {{ $stage===$option?'selected':'' }}>{{ $option }} ({{ $totals->get($option,0) }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="cc-origin">Transfer type</label>
                <select class="cc-control" name="transfer_type" id="cc-origin">
                    <option value="">All origins</option>
                    <option value="within_nigeria" {{ $transferType==='within_nigeria'?'selected':'' }}>Within Nigeria</option>
                    <option value="abroad" {{ $transferType==='abroad'?'selected':'' }}>From abroad</option>
                </select>
            </div>
            <div>
                <label for="cc-payment">Payment</label>
                <select class="cc-control" name="payment_status" id="cc-payment">
                    <option value="">All payments</option>
                    @foreach(['Paid','Pending'] as $payment)
                        <option value="{{ $payment }}" {{ $paymentStatus===$payment?'selected':'' }}>{{ $payment }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cc-tools">
                <button class="cc-button cc-primary" type="submit">Apply filters</button>
                <a data-list class="cc-button" href="{{ $reset }}">Reset</a>
            </div>
        </form>
        <div class="cc-row cc-pad" style="border-top:1px solid var(--edge)">
            <h2 data-count tabindex="-1" style="font-size:18px">{{ $letters ? 'Approved letters' : ($tiles[$stage][0] ?? $stage) }} · {{ number_format($applications->total()) }}</h2>
            <span class="cc-muted">{{ $selectedSession ?: 'All sessions' }}</span>
        </div>
        @if($applications->count())
            @if($letters)
                <div class="cc-row cc-bar">
                    <label><input type="checkbox" id="cc-all"> Select page <span id="cc-selected" aria-live="polite"></span></label>
                    <div class="cc-tools">
                        <button type="button" class="cc-button" data-format="csv" disabled>Export CSV</button>
                        <button type="button" class="cc-button cc-primary" data-format="zip" disabled>Download letters</button>
                    </div>
                </div>
            @endif
            <table class="cc-table" aria-label="Inter-university transfers">
                <thead><tr>
                    <th style="width:23%">Applicant</th><th style="width:20%">Institution</th>
                    <th style="width:24%">Requested programme</th><th style="width:18%">Stage</th><th>Actions</th>
                </tr></thead>
                <tbody>
                @foreach($applications as $app)
                    @php
                        $name = trim($app->surname.' '.$app->first_name.' '.$app->middle_name);
                        $viewUrl = route('inter-transfer.show', ['id'=>$app->id]+$returnFilters);
                        $tile = $tiles[$app->status] ?? $tiles['processing'];
                    @endphp
                    <tr>
                        <td data-label="Applicant"><div style="display:flex;align-items:flex-start;gap:6px">
                            @if($letters)
                                <input type="checkbox" data-letter value="{{ $app->id }}" aria-label="Select {{ $app->application_no }}">
                            @endif
                            <div><a href="{{ $viewUrl }}">{{ $name }}</a><small>{{ $app->application_no }}</small>
                                <small>{{ $app->session }} · {{ $app->created_at ? date('d M Y',strtotime($app->created_at)) : 'Undated' }}</small>
                                <small>{{ $app->email }}</small>
                            </div>
                        </div></td>
                        <td data-label="Institution"><div>{{ $app->present_institution }}
                            <small>{{ $app->registration_number }}</small>
                            <small>{{ $app->transfer_type==='within_nigeria'?'Within Nigeria':'From abroad' }}</small></div></td>
                        <td data-label="Programme"><div>
                            <strong>{{ $programTitles[$app->new_program] ?? $app->new_program }}</strong>
                            <small>{{ $departments[$app->new_department] ?? $app->new_department }}</small>
                        </div></td>
                        <td data-label="Stage"><div>
                            <span class="cc-pill" style="--shade:{{ $tile[2] }};--tone:{{ $tile[3] }}">{{ $app->status }}</span>
                            @if(in_array($app->status, ['Approved', 'Completed'], true) && !empty($app->vc_date))
                                <small>VC approved {{ date('d M Y', strtotime($app->vc_date)) }}</small>
                            @endif
                            <small>Payment: {{ $app->payment_status ?: 'Not recorded' }}</small>
                            @if($app->session != $currentSession && !in_array($app->status,['Approved','Completed']))
                                <small>Previous session · read only</small>
                            @endif
                        </div></td>
                        <td data-label=""><div class="cc-actions">
                            <a href="{{ $viewUrl }}" class="cc-button cc-primary">Review</a>
                            @if($letters)
                                <a class="cc-button" href="{{ route('inter-transfer.admission-letter',$app->id) }}" target="_blank" rel="noopener">PDF</a>
                            @elseif($canEdit && ($app->session == $currentSession || in_array($app->status,['Approved','Completed'])))
                                <a href="{{ route('inter-transfer.bulk-edit',['id'=>$app->id]+$returnFilters) }}" class="cc-button">Edit</a>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <footer class="cc-row cc-pad" style="border-top:1px solid var(--edge)">
                <span class="cc-muted">{{ number_format($applications->firstItem()) }}–{{ number_format($applications->lastItem()) }} of {{ number_format($applications->total()) }}</span>
                @if($applications->hasPages())
                    @php
                        $n = $applications->currentPage();
                        $last = $applications->lastPage();
                        $pages = array_unique(array_merge([1],range(max(1,$n-1),min($n+1,$last)),[$last]));
                        $previousPageNo = 0;
                    @endphp
                    <nav aria-label="Results pages" class="cc-pager">
                        @if($n>1)
                            <a data-list aria-label="Previous page" href="{{ route($listRoute,$filters+['page'=>$n-1]) }}">←</a>
                        @endif
                        @foreach($pages as $number)
                            @if($previousPageNo && $number > $previousPageNo+1)
                                <span aria-hidden="true">…</span>
                            @endif
                            <a data-list {{ $number===$n?'aria-current=page':'' }} href="{{ route($listRoute,$filters+['page'=>$number]) }}">{{ $number }}</a>
                            @php $previousPageNo = $number; @endphp
                        @endforeach
                        @if($n<$last)
                            <a data-list aria-label="Next page" href="{{ route($listRoute,$filters+['page'=>$n+1]) }}">→</a>
                        @endif
                    </nav>
                @endif
            </footer>
        @else
            <div class="cc-empty">
                <h3>No matching {{ $letters ? 'letters' : 'applications' }}</h3>
                <p>Try another session or clear your search and filters.</p>
                <a data-list class="cc-button" href="{{ $reset }}">Reset filters</a>
            </div>
        @endif
    </section>
</section>
