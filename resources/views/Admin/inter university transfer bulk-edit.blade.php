@php
    $context = array_filter(request()->only(['session','page','search','department','status','letters','payment_status','transfer_type']), 'is_scalar');
    $context += ['session'=>request()->has('session')?'':$application->session];
    $backUrl = route('inter-transfer.admin',$context);
    $recordUrl = route('inter-transfer.show',['id'=>$application->id]+$context);
    $editUrl = route('inter-transfer.bulk-edit',['id'=>$application->id]+$context);
    $recordName = trim($application->surname.' '.$application->first_name.' '.$application->middle_name);
@endphp
<div class="main-body"><div class="page-wrapper cc-work" id="cc-record">
    @include('Admin.partials.course-workspace')
    @include('Admin.partials.transfer-header',['editing'=>true])
    <div class="cc-record">
<form method="post" id="bulkEditForm" data-post="{{ route('inter-transfer.bulk-update',$application->id) }}">
    @csrf
<section class="cc-panel cc-pad">
    <h2 style="font-size:18px;margin-bottom:16px">Applicant and status</h2>
<div class="row mb-4">
<div class="col-md-4"><div class="form-group"><label class="form-label">Surname</label>
<input type="text" name="surname" class="form-control" value="{{ $application->surname }}" required></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">First Name</label>
<input type="text" name="first_name" class="form-control" value="{{ $application->first_name }}" required></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Middle Name</label>
<input type="text" name="middle_name" class="form-control" value="{{ $application->middle_name }}"></div></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Application Status</label>
<select name="status" class="form-control" required>
@if(!in_array($application->status,['Awaiting UNIMAID HOD','Awaiting UNIMAID Dean','Awaiting Provost','Awaiting Registrar','Awaiting VC','Approved','Rejected']))
    <option value="{{ $application->status }}" selected>{{ $application->status }} · current</option>
@endif
@foreach(['Awaiting UNIMAID HOD','Awaiting UNIMAID Dean','Awaiting Provost','Awaiting Registrar','Awaiting VC','Approved','Rejected'] as $s)
<option value="{{ $s }}" {{ $application->status == $s ? 'selected' : '' }}>{{ $s }}</option>
@endforeach
</select></div></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Admission Type</label>
<input type="text" name="admission_type" class="form-control" value="{{ $application->admission_type ?? 'UTME' }}"></div></div>
</div>
</section>
<section class="cc-panel cc-pad">
    <h2 style="font-size:18px;margin-bottom:16px">Previous institution and transfer</h2>
<div class="row mb-4">
<div class="col-md-6"><div class="form-group"><label class="form-label">Present Institution</label>
<input type="text" name="present_institution" class="form-control" value="{{ $application->present_institution }}" required></div></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Registration Number</label>
<input type="text" name="registration_number" class="form-control" value="{{ $application->registration_number }}" required></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Year of Study</label>
<input type="text" name="year_of_study" class="form-control" value="{{ $application->year_of_study }}" required></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Approved Level</label>
<label hidden for="cc-level">Programme level</label>
<select id="cc-level" name="new_hod_recommended_level" class="form-control">
<option value="">Select level</option>
@foreach($transferLevelOptions as $level)<option value="{{ $level }}" {{ (string) ($application->new_hod_recommended_level ?? '') === (string) $level ? 'selected' : '' }}>{{ $level }} Level</option>@endforeach
</select></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Transfer Type</label>
<select name="transfer_type" class="form-control" required>
<option value="within_nigeria" {{ $application->transfer_type == 'within_nigeria' ? 'selected' : '' }}>Within Nigeria</option>
<option value="{{ $application->transfer_type === 'from_abroad' ? 'from_abroad' : 'abroad' }}" {{ in_array($application->transfer_type,['abroad','from_abroad'])?'selected':'' }}>From abroad</option>
</select></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">JAMB Score</label>
<input type="number" name="jamb_score" class="form-control" value="{{ $application->jamb_score }}" min="0" max="400"></div></div>
<div class="col-12"><div class="form-group"><label class="form-label">Reason for Transfer</label>
<textarea name="reason_for_transfer" class="form-control" rows="3" required>{{ $application->reason_for_transfer }}</textarea></div></div>
</div>
</section>
<section class="cc-panel cc-pad">
    <h2 style="font-size:18px;margin-bottom:16px">Requested programme</h2>
<div class="row mb-4">
<div class="col-md-4"><div class="form-group"><label class="form-label">Faculty</label>
<select name="new_faculty" id="newFaculty" class="form-control" required>
<option value="">Select Faculty</option>
@foreach($faculties as $faculty)
<option value="{{ $faculty->code }}" {{ $application->new_faculty == $faculty->code ? 'selected' : '' }}>{{ $faculty->title }}</option>
@endforeach
</select></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Department</label>
<select name="new_department" id="newDepartment" class="form-control" required>
@foreach($departments as $dept)
<option value="{{ $dept->code }}" {{ $application->new_department == $dept->code ? 'selected' : '' }}>{{ $dept->title }}</option>
@endforeach
</select></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Program</label>
<select name="new_program" id="newProgram" class="form-control" required>
@foreach($programs as $course)
<option value="{{ $course->code }}" {{ $application->new_program == $course->code ? 'selected' : '' }}>{{ $course->title }}</option>
@endforeach
</select></div></div>
</div>
</section>
    <div role="status" id="cc-instructions" class="cc-muted mb-3"></div>
    <details class="cc-overrides">
        <summary>Officer decisions · Administrative overrides</summary>
        <p>Only change the recorded decisions below when correcting a record. Leave the other fields unchanged.</p>
<div class="row mb-4">

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">UNIMAID HOD</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Recommendation</label><select name="unimaid_hod_recommendation" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->unimaid_hod_recommendation ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->unimaid_hod_recommendation ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="unimaid_hod_remarks" class="form-control form-control-sm" rows="2">{{ $application->unimaid_hod_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>HOD Name</label><input type="text" name="unimaid_hod_name" class="form-control form-control-sm" value="{{ $application->unimaid_hod_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="unimaid_hod_date" class="form-control form-control-sm" value="{{ $application->unimaid_hod_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">UNIMAID Dean</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Recommendation</label><select name="unimaid_dean_recommendation" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->unimaid_dean_recommendation ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->unimaid_dean_recommendation ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="unimaid_dean_remarks" class="form-control form-control-sm" rows="2">{{ $application->unimaid_dean_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Dean Name</label><input type="text" name="unimaid_dean_name" class="form-control form-control-sm" value="{{ $application->unimaid_dean_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="unimaid_dean_date" class="form-control form-control-sm" value="{{ $application->unimaid_dean_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">Provost</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Recommendation</label><select name="provost_recommendation" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->provost_recommendation ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->provost_recommendation ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="provost_remarks" class="form-control form-control-sm" rows="2">{{ $application->provost_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Provost Name</label><input type="text" name="provost_name" class="form-control form-control-sm" value="{{ $application->provost_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="provost_date" class="form-control form-control-sm" value="{{ $application->provost_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">Registrar</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Decision</label><select name="registrar_decision" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Approved" {{ ($application->registrar_decision ?? '') == 'Approved' ? 'selected' : '' }}>Approved</option><option value="Rejected" {{ ($application->registrar_decision ?? '') == 'Rejected' ? 'selected' : '' }}>Rejected</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="registrar_remarks" class="form-control form-control-sm" rows="2">{{ $application->registrar_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Registrar Name</label><input type="text" name="registrar_name" class="form-control form-control-sm" value="{{ $application->registrar_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="registrar_date" class="form-control form-control-sm" value="{{ $application->registrar_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">VC</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Decision</label><select name="vc_decision" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Approved" {{ ($application->vc_decision ?? '') == 'Approved' ? 'selected' : '' }}>Approved</option><option value="Rejected" {{ ($application->vc_decision ?? '') == 'Rejected' ? 'selected' : '' }}>Rejected</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="vc_remarks" class="form-control form-control-sm" rows="2">{{ $application->vc_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>VC Name</label><input type="text" name="vc_name" class="form-control form-control-sm" value="{{ $application->vc_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="vc_date" class="form-control form-control-sm" value="{{ $application->vc_date ?? '' }}"></div>
</div></div></div>
</div>
    </details>
    <div id="cc-changes" class="cc-panel cc-pad cc-row">
        <span class="cc-muted">Changes to the application will be logged.</span>
        <div class="cc-tools">
            <a class="cc-button" href="{{ $recordUrl }}">Cancel</a>
            <button type="submit" class="cc-button cc-primary">Save changes</button>
        </div>
    </div>
</form>
</div></div></div>
<script>
(() => {
    const form = document.getElementById('bulkEditForm');
    const faculty = form.elements.new_faculty;
    const department = form.elements.new_department;
    const program = form.elements.new_program;
    const level = form.elements.new_hod_recommended_level;
    const options = @json($programLevels);
    const save = form.querySelector('[type="submit"]');
    const notice = document.querySelector('#cc-instructions');
    let current;
    function updateLevel() {
        const previous = level.value;
        const available = options[program.value] || [];
        level.replaceChildren(new Option('Select level',''));
        available.forEach(value => level.add(new Option(value+' Level',String(value))));
        if (previous && available.map(String).includes(previous)) level.value = previous;
        notice.textContent = previous && !level.value ? 'The previous level is not available for this programme. Please review the level.' : '';
        save.disabled = !program.value;
    }
    function clear(select, message) {
        select.replaceChildren(new Option(message,''));
        select.disabled = true;
        save.disabled = true;
    }
    async function refresh(source) {
        current?.abort();
        const task = current = new AbortController();
        const first = source === faculty;
        const select = first ? department : program;
        const name = first ? 'department' : 'programme';
        if (first) clear(department,'Select a faculty first');
        clear(program,'Select a department first');
        notice.textContent = '';
        if (!source.value) return;
        clear(select,'Loading…');
        const url = first ? @json(route('inter-transfer.get-departments')) : @json(route('inter-transfer.get-programs'));
        try {
            const response = await fetch(url,{method:'POST',signal:task.signal,
                headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())},
                body:new URLSearchParams({include_levels:first?'0':'1',[first?'faculty':'department']:source.value})});
            if (!response.ok) throw Error();
            const records = await response.json();
            if (task.signal.aborted) return;
            if (!records.length) {
                clear(select,'No options available');
                notice.textContent='No '+name+' matches your selection. Choose another option.';
                return;
            }
            select.replaceChildren(new Option('Choose a '+name,''));
            records.forEach(item=>{
                if (!first) options[item.code] = item.levels;
                select.add(new Option(item.title,item.code));
            });
            select.disabled=false;
        } catch(error) {
            if (task.signal.aborted) return;
            clear(select,'Options unavailable');
            notice.textContent='Could not load the '+name+' list. ';
            const retry=document.createElement('button');
            retry.type='button';
            retry.className='cc-button';
            retry.textContent='Retry';
            retry.onclick=()=>refresh(source);
            notice.append(retry);
        }
    }
    faculty.onchange=()=>refresh(faculty);
    department.onchange=()=>refresh(department);
    program.onchange=updateLevel;
    form.addEventListener('submit',event=>{
        if (save.disabled || department.disabled || program.disabled) {
            event.preventDefault();
            event.stopPropagation();
        }
    });
    form.addEventListener('invalid', event=>{
        const panel=event.target.closest('details');
        if (panel) panel.open=true;
    },true);
})();
</script>
