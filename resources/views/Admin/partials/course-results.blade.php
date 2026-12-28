@php
    $listRoute = $letters ? 'change-of-course.downloads' : 'change-of-course.admin';
    $key = $letters ? 'tab' : 'status';
    $scope = ['session'=>$selectedSession,'search'=>$search,'department'=>$department] + (!empty($queue) ? ['queue'=>$queue] : []);
    $stages = ['Payment Pending','Awaiting New HOD','Awaiting New Dean','Awaiting Provost','Awaiting Current HOD','Awaiting Current Dean','Awaiting Registrar','Awaiting VC','Approved','Rejected'];
    $tiles = $letters ? [
        'all'=>['All letters',$counts->total,'#075eab','#e9f4ff','M5 3h14v18H5z M8 8h8M8 12h8M8 16h5'],
        'awaiting'=>['Not downloaded',$counts->awaiting,'#945405','#fff3da','M12 3a9 9 0 1 0 .01 0M12 7v5l4 2'],
        'downloaded'=>['Downloaded once',$counts->downloaded,'#007466','#e2f7f0','M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4'],
        'redownloaded'=>['Downloaded again',$counts->redownloaded,'#6544aa','#f2edff','M4 11a8 8 0 1 1 2 6M4 4v7h7'],
    ] : [
        ''=>['All applications',$counts->total,'#075eab','#e9f4ff','M5 3h14v18H5z M8 8h8M8 12h8M8 16h5'],
        'Payment Pending'=>['Payment pending',$counts->unpaid,'#945405','#fff3da','M3 5h18v14H3z M3 10h18M6 15h3'],
        'processing'=>['In review',$counts->processing,'#6544aa','#f2edff','M12 3a9 9 0 1 0 .01 0M12 7v5l4 2'],
        'Approved'=>['Approved',$counts->approved,'#007466','#e2f7f0','M12 3a9 9 0 1 0 .01 0M8 12l3 3 5-6'],
        'Rejected'=>['Rejected',$counts->rejected,'#ae3046','#ffedf1','M12 3a9 9 0 1 0 .01 0M9 9l6 6M9 15l6-6'],
    ];
    $filters = $scope + [$key=>$activeStage];
    $returnFilters = $filters + ['from'=>$letters?'letters':'applications','page'=>$applications->currentPage()];
    $reset = route($listRoute);
@endphp
<section data-cc-results>
    <nav class="cc-metrics" aria-label="{{ $letters ? 'Download history' : 'Application queues' }}" style="--count:{{ count($tiles) }}">
        @foreach($tiles as $value=>$tile)
            <a data-list class="cc-metric" style="--shade:{{ $tile[2] }};--tone:{{ $tile[3] }}" href="{{ route($listRoute,$scope+[$key=>$value]) }}" @if($activeStage === $value) aria-current="true" @endif>
                <b>{{ number_format($tile[1]) }}</b>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $tile[4] }}"/></svg>
                <span>{{ $tile[0] }}</span>
            </a>
        @endforeach
    </nav>
    <section class="cc-panel">
        <form method="get" action="{{ $reset }}" class="cc-filters cc-pad" data-filters>
            <div><label for="cc-search">Find a student</label>
                <input type="search" class="cc-control" name="search" id="cc-search" maxlength="120" value="{{ $search }}" placeholder="Name, student ID or application number">
            </div>
            <div><label for="cc-session">Academic session</label>
                <select class="cc-control" name="session" id="cc-session">
                    <option value="">All sessions</option>
                    @foreach($sessions->prepend($currentSession)->prepend($selectedSession)->filter()->unique()->sortDesc() as $term)
                        <option value="{{ $term }}" {{ $selectedSession === $term ? 'selected' : '' }}>{{ $term }}{{ $term === $currentSession ? ' · current' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="cc-dest">Requested department</label>
                <select class="cc-control" id="cc-dest" name="department">
                    <option value="">All departments</option>
                    @foreach($departments as $code=>$title)
                        <option value="{{ $code }}" {{ (string)$code === $department ? 'selected' : '' }}>{{ $title }} ({{ $code }})</option>
                    @endforeach
                </select>
            </div>
            @if($letters)
                <input type="hidden" name="tab" value="{{ $activeStage }}">
            @else
                <div><label for="cc-stage">Approval stage</label>
                    <select class="cc-control" name="status" id="cc-stage">
                        <option value="">All stages</option>
                        <option value="processing" {{ $activeStage === 'processing' ? 'selected' : '' }}>In review · all stages</option>
                        @foreach($stages as $stage)
                            <option value="{{ $stage }}" {{ $activeStage === $stage ? 'selected' : '' }}>{{ $stage }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="cc-tools">
                <button class="cc-button cc-primary" type="submit">Apply filters</button>
                <a data-list class="cc-button" href="{{ $reset }}">Reset</a>
            </div>
        </form>
        <div class="cc-row cc-pad" style="border-top:1px solid var(--edge)">
            <h2 data-count tabindex="-1" style="font-size:18px">{{ $tiles[$activeStage][0] ?? $activeStage }} · {{ number_format($applications->total()) }}</h2>
            <span class="cc-muted">{{ $selectedSession ?: 'All sessions' }}</span>
        </div>
        @if($applications->count())
            @if($letters)
                <div class="cc-row cc-bar">
                    <label><input type="checkbox" id="cc-all"> Select page <span id="cc-selected" aria-live="polite"></span></label>
                    <div class="cc-tools">
                        <button type="button" class="cc-button" data-export disabled>Export CSV</button>
                        <button type="button" class="cc-button cc-primary" data-letters disabled>Download selected</button>
                    </div>
                </div>
            @endif
            <table class="cc-table" aria-label="{{ $letters ? 'Approved letters' : 'Course applications' }}">
                <thead><tr>
                    <th style="width:24%">Student</th><th style="width:19%">Application</th>
                    <th style="width:24%">Department change</th>
                    <th style="width:17%">{{ $letters ? 'Downloads' : 'Stage' }}</th><th>Actions</th>
                </tr></thead>
                <tbody>
                @foreach($applications as $app)
                    @php
                        $viewUrl = route('change-of-course.show', ['id'=>$app->id]+$returnFilters);
                        $shade = ['Approved'=>'#007466','Rejected'=>'#ae3046','Payment Pending'=>'#945405'][$app->status] ?? '#15558f';
                        $tone = ['Approved'=>'#e2f7f0','Rejected'=>'#ffedf1','Payment Pending'=>'#fff3da'][$app->status] ?? '#e9f4ff';
                    @endphp
                    <tr>
                        <td data-label="Student"><div style="display:flex;align-items:flex-start;gap:5px">
                            @if($letters)
                                <input type="checkbox" data-letter value="{{ $app->id }}" data-copies="{{ $app->copies ?? 0 }}" aria-label="Select {{ $app->application_no }}">
                            @endif
                            <div><strong>{{ $app->student_name }}</strong><small>{{ $app->username }}</small></div>
                        </div></td>
                        <td data-label="Application"><div><a href="{{ $viewUrl }}">{{ $app->application_no }}</a>
                            <small>{{ $app->session }} · {{ $app->created_at ? date('d M Y',strtotime($app->created_at)) : 'Undated' }}</small></div></td>
                        <td data-label="Department"><div>
                            <span class="cc-muted">{{ $departments[$app->current_department] ?? $app->current_department }}</span>
                            <strong><span style="color:var(--accent)">→</span> {{ $departments[$app->new_department] ?? $app->new_department }}</strong>
                        </div></td>
                        <td data-label="{{ $letters ? 'Downloads' : 'Stage' }}"><div>
                            @if($letters)
                                <span class="cc-pill">{{ $app->copies ? $app->copies.' download'.($app->copies==1?'':'s') : 'Not downloaded' }}</span>
                                @if($app->last_copy)
                                    <small>{{ date('d M Y, H:i',strtotime($app->last_copy)) }}</small>
                                @endif
                            @else
                                <span class="cc-pill" style="--shade:{{ $shade }};--tone:{{ $tone }}">{{ $app->status }}</span>
                                @if($app->status === 'Approved' && !empty($app->vc_date))
                                    <small>VC approved {{ date('d M Y', strtotime($app->vc_date)) }}</small>
                                @endif
                            @endif
                        </div></td>
                        <td data-label=""><div class="cc-actions">
                            <a class="cc-button {{ $letters?'':'cc-primary' }}" href="{{ $viewUrl }}">View</a>
                            @if($letters)
                                <a class="cc-button cc-primary" href="{{ route('change-of-course.admission-letter',$app->id) }}" target="_blank" rel="noopener">PDF</a>
                            @elseif($canEdit && ($app->session == $currentSession || in_array($app->status,['Approved','Completed'])))
                                <a class="cc-button" href="{{ route('change-of-course.bulk-edit',['id'=>$app->id]+$returnFilters) }}">Edit</a>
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
