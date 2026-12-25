@include('Admin.partials.course-workspace')
<div class="main-body"><div class="page-wrapper cc-work" id="cc-work">
    <header class="cc-head">
        <div>
            <span class="cc-kicker">Academic affairs{{ $letters ? ' / Change of course' : '' }}</span>
            <h1>{{ $letters ? 'Admission letters' : 'Change of course' }}</h1>
            <p>{{ $letters ? 'Download letters for approved applications or export the selected records.' : 'Review requests to move from one department to another.' }}</p>
        </div>
        @if($letters)
            <a class="cc-button" href="{{ route('change-of-course.admin', request()->only('session','department','search')) }}">← Applications</a>
        @elseif($canExport)
            <a class="cc-button" href="{{ route('change-of-course.downloads', ['session'=>$selectedSession, 'department'=>$department, 'search'=>$search]) }}">Admission letters <span aria-hidden="true">→</span></a>
        @endif
    </header>
    <div id="cc-loading" role="status" class="cc-muted"></div>
    <div id="cc-list">
        @include('Admin.partials.course-results')
    </div>
</div></div>
@include('Admin.partials.academic-list-navigation')
@if($letters)
    @include('Admin.partials.course-download')
@endif
