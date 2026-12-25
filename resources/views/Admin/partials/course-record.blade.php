@include('Admin.partials.course-workspace')
@php
    // Only pass filter values to known portal routes; never accept a return URL.
    $context = Illuminate\Support\Arr::only(request()->query(), ['from','session','page','search','department','tab','status']);
    $context = array_filter($context, 'is_scalar') + ['session'=>request()->has('session')?'':$application->session];
    $fromLetters = ($context['from'] ?? '') === 'letters';
    $backUrl = route($fromLetters?'change-of-course.downloads':'change-of-course.admin', $context);
    $recordUrl = route('change-of-course.show', ['id'=>$application->id]+$context);
    $editUrl = route('change-of-course.bulk-edit', ['id'=>$application->id]+$context);
@endphp
<header class="cc-head">
    <div>
        <a class="cc-kicker" href="{{ $backUrl }}">← {{ $fromLetters?'Admission letters':'Change of course' }}</a>
        <h1>{{ $editing ? 'Edit application' : $application->student_name }}</h1>
        <p>{{ $editing ? $application->student_name : $application->username }} · {{ $application->application_no }} · {{ $application->session }}</p>
    </div>
    <div class="cc-tools">
        @if($editing)
            <a href="{{ $recordUrl }}" class="cc-button">View record</a>
            <a href="#cc-changes" class="cc-button cc-primary">Go to save</a>
        @else
            <button type="button" class="cc-button" onclick="window.print()">Print</button>
            @if(($canEdit ?? false) && empty($historicalActionBlocked))
                <a class="cc-button" href="{{ $editUrl }}">Edit application</a>
            @endif
            <a href="#cc-workflow" class="cc-button cc-primary">Review decisions ↓</a>
        @endif
    </div>
</header>
@if(!$editing)
<div class="cc-panel cc-pad cc-transfer">
    <div><span class="cc-muted">Current department</span><strong>{{ $currentDepartmentTitle ?: $application->current_department }}</strong></div>
    <span aria-hidden="true">→</span>
    <div><span class="cc-muted">Requested department</span><strong>{{ $newDepartmentTitle ?: $application->new_department }}</strong></div>
    <div><span class="cc-muted">Current stage</span><strong>{{ $application->status }}</strong></div>
</div>
@endif
@include('Admin.partials.academic-record-dialog', ['recordName'=>$application->student_name])
