@include('Admin.partials.transfer-styles')
<header class="cc-head">
    <div>
        <a class="cc-kicker" href="{{ $backUrl }}">← {{ !empty($context['letters'])?'Admission letters':'Inter-university transfer' }}</a>
        <h1>{{ $editing ? 'Edit transfer application' : $recordName }}</h1>
        <p>{{ $editing ? $recordName : $application->registration_number }} · {{ $application->application_no }} · {{ $application->session }}</p>
    </div>
    <div class="cc-tools">
        @if($editing)
            <a href="{{ $recordUrl }}" class="cc-button">View record</a>
            <a href="#cc-changes" class="cc-button cc-primary">Go to save</a>
        @else
            <button type="button" class="cc-button" onclick="window.print()">Print</button>
            @if(($canEdit ?? false) && empty($historicalActionBlocked))
                <a href="{{ $editUrl }}" class="cc-button">Edit application</a>
            @endif
            <a href="#cc-workflow" class="cc-button cc-primary">Review decisions ↓</a>
        @endif
    </div>
</header>
@if(!$editing)
<div class="cc-panel cc-pad cc-transfer">
    <div><span class="cc-muted">Current institution</span><strong>{{ $application->present_institution }}</strong></div>
    <span aria-hidden="true">→</span>
    <div><span class="cc-muted">Requested programme</span><strong>{{ $newProgramTitle ?: $application->new_program }}</strong></div>
    <div><span class="cc-muted">Current stage</span><strong>{{ $application->status }}</strong></div>
</div>
@endif
@include('Admin.partials.academic-record-dialog')
