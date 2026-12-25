<div class="main-body">
<div class="page-wrapper cc-work" id="cc-record">
@include('Admin.partials.course-record', ['editing'=>true])
<div class="cc-record">
<form id="bulkEditForm" class="cc-panel cc-pad" method="post" data-post="{{ route('change-of-course.bulk-update', $application->id) }}">
@csrf
<!-- Student and application -->
<div class="row mb-4">
<div class="col-12"><h6 class="text-primary"><i class="fas fa-user me-2"></i>Basic Information</h6><hr></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Student Name</label>
<input type="text" name="student_name" class="form-control" value="{{ $application->student_name }}" required></div></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Username</label>
<input type="text" class="form-control" value="{{ $application->username }}" readonly></div></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Application Status</label>
<select name="status" class="form-control" required>
@foreach(['Payment Pending','Awaiting New HOD','Awaiting New Dean','Awaiting Provost','Awaiting Current HOD','Awaiting Current Dean','Awaiting Registrar','Awaiting VC','Approved','Rejected'] as $s)
<option value="{{ $s }}" {{ $application->status == $s ? 'selected' : '' }}>{{ $s }}</option>
@endforeach
</select></div></div>
<div class="col-md-6"><div class="form-group"><label class="form-label">Payment Status</label>
<select name="payment_status" class="form-control" required>
<option value="Paid" {{ $application->payment_status == 'Paid' ? 'selected' : '' }}>Paid</option>
<option value="Pending" {{ $application->payment_status == 'Pending' ? 'selected' : '' }}>Pending</option>
</select></div></div>
</div>

<!-- Current Program (Read-Only) -->
<div class="row mb-4">
<div class="col-12"><h6 class="text-info"><i class="fas fa-university me-2"></i>Current programme <span class="badge bg-secondary">Read Only</span></h6><hr></div>
<input type="hidden" name="current_faculty" value="{{ $application->current_faculty }}">
<input type="hidden" name="current_department" value="{{ $application->current_department }}">
<input type="hidden" name="current_program" value="{{ $application->current_program }}">
<div class="col-md-4"><div class="form-group"><label class="form-label">Current Faculty</label>
<input type="text" class="form-control" value="{{ $currentFacultyTitle }}" readonly></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Current Department</label>
<input type="text" class="form-control" value="{{ $currentDepartmentTitle }}" readonly></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Current Program</label>
<input type="text" class="form-control" value="{{ $currentProgramTitle }}" readonly></div></div>
</div>

<!-- New Program (Cascading) -->
<div class="row mb-4">
<div class="col-12"><h6 class="text-success"><i class="fas fa-exchange-alt me-2"></i>Requested programme</h6><hr></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">New Faculty</label>
<select name="new_faculty" id="newFaculty" class="form-control" required>
<option value="">Select Faculty</option>
@foreach($faculties as $faculty)
<option value="{{ $faculty->code }}" {{ $application->new_faculty == $faculty->code ? 'selected' : '' }}>{{ $faculty->title }}</option>
@endforeach
</select></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">New Department</label>
<select name="new_department" id="newDepartment" class="form-control" required>
<option value="{{ $application->new_department }}">{{ $newDepartmentTitle }}</option>
</select></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">New Program</label>
<select name="new_program" id="newProgram" class="form-control" required>
<option value="{{ $application->new_program }}">{{ $newProgramTitle }}</option>
</select></div></div>
</div>

<!-- Additional Info -->
<div class="row mb-4">
<div class="col-12"><h6 class="text-secondary"><i class="fas fa-info-circle me-2"></i>Additional Information</h6><hr></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Admission Type</label>
<input type="text" name="admission_type" class="form-control" value="{{ $application->admission_type ?? 'UTME' }}"></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">JAMB Score</label>
<input type="number" name="jamb_score" class="form-control" value="{{ $application->jamb_score }}" min="0" max="400"></div></div>
<div class="col-md-4"><div class="form-group"><label class="form-label">Session</label>
<input type="text" class="form-control" value="{{ $application->session }}" readonly></div></div>
<div class="col-12"><div class="form-group"><label class="form-label">Reason for Change</label>
<textarea name="reason_for_change" class="form-control" rows="3" required>{{ $application->reason_for_change }}</textarea></div></div>
</div>

<details class="cc-overrides">
<summary>Officer decisions <span class="cc-muted"> · Administrative overrides</span></summary>
<p class="cc-muted">Only change these fields to correct an officer’s recorded decision.</p>
<!-- Officer Actions -->
<div class="row mb-4">

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">New HOD</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Willing to Accept</label><select name="new_hod_willing" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->new_hod_willing ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->new_hod_willing ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Recommended Level</label><select name="new_hod_recommended_level" class="form-control form-control-sm"><option value="">Select level</option>@foreach(($levelOptions ?? ['100', '200']) as $level)<option value="{{ $level }}" {{ (string) ($application->new_hod_recommended_level ?? '') === (string) $level ? 'selected' : '' }}>{{ $level }} Level</option>@endforeach</select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="new_hod_remarks" class="form-control form-control-sm" rows="2">{{ $application->new_hod_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="new_hod_name" class="form-control form-control-sm" value="{{ $application->new_hod_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="new_hod_date" class="form-control form-control-sm" value="{{ $application->new_hod_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">New Dean</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Recommendation</label><select name="new_dean_recommendation" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->new_dean_recommendation ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->new_dean_recommendation ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="new_dean_remarks" class="form-control form-control-sm" rows="2">{{ $application->new_dean_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="new_dean_name" class="form-control form-control-sm" value="{{ $application->new_dean_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="new_dean_date" class="form-control form-control-sm" value="{{ $application->new_dean_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">Current HOD</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Willing to Release</label><select name="current_hod_willing" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->current_hod_willing ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->current_hod_willing ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Reason</label><textarea name="current_hod_reason" class="form-control form-control-sm" rows="2">{{ $application->current_hod_reason ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="current_hod_name" class="form-control form-control-sm" value="{{ $application->current_hod_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="current_hod_date" class="form-control form-control-sm" value="{{ $application->current_hod_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">Current Dean</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Recommendation</label><select name="current_dean_recommendation" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->current_dean_recommendation ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->current_dean_recommendation ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="current_dean_remarks" class="form-control form-control-sm" rows="2">{{ $application->current_dean_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="current_dean_name" class="form-control form-control-sm" value="{{ $application->current_dean_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="current_dean_date" class="form-control form-control-sm" value="{{ $application->current_dean_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">Provost</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Recommendation</label><select name="provost_recommendation" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Yes" {{ ($application->provost_recommendation ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option><option value="No" {{ ($application->provost_recommendation ?? '') == 'No' ? 'selected' : '' }}>No</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="provost_remarks" class="form-control form-control-sm" rows="2">{{ $application->provost_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="provost_name" class="form-control form-control-sm" value="{{ $application->provost_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="provost_date" class="form-control form-control-sm" value="{{ $application->provost_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">Registrar</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Decision</label><select name="registrar_decision" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Approved" {{ ($application->registrar_decision ?? '') == 'Approved' ? 'selected' : '' }}>Approved</option><option value="Rejected" {{ ($application->registrar_decision ?? '') == 'Rejected' ? 'selected' : '' }}>Rejected</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="registrar_remarks" class="form-control form-control-sm" rows="2">{{ $application->registrar_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="registrar_name" class="form-control form-control-sm" value="{{ $application->registrar_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="registrar_date" class="form-control form-control-sm" value="{{ $application->registrar_date ?? '' }}"></div>
</div></div></div>

<div class="col-md-6"><div class="card"><div class="card-header"><h6 class="mb-0">VC</h6></div><div class="card-body">
<div class="form-group mb-2"><label>Decision</label><select name="vc_decision" class="form-control form-control-sm"><option value="">Keep Current</option><option value="Approved" {{ ($application->vc_decision ?? '') == 'Approved' ? 'selected' : '' }}>Approved</option><option value="Rejected" {{ ($application->vc_decision ?? '') == 'Rejected' ? 'selected' : '' }}>Rejected</option></select></div>
<div class="form-group mb-2"><label>Remarks</label><textarea name="vc_remarks" class="form-control form-control-sm" rows="2">{{ $application->vc_remarks ?? '' }}</textarea></div>
<div class="form-group mb-2"><label>Name</label><input type="text" name="vc_name" class="form-control form-control-sm" value="{{ $application->vc_name ?? '' }}"></div>
<div class="form-group"><label>Date</label><input type="date" name="vc_date" class="form-control form-control-sm" value="{{ $application->vc_date ?? '' }}"></div>
</div></div></div>
</div></details>
<div class="cc-row" id="cc-changes">
    <span class="cc-muted">Changes to this application are logged.</span>
    <div class="cc-tools">
        <a href="{{ route('change-of-course.show', ['id'=>$application->id]+request()->query()) }}" class="cc-button">Cancel</a>
        <button type="submit" class="cc-button cc-primary">Save changes</button>
    </div>
</div>
</form>
<details class="cc-panel cc-pad">
    <summary style="color:#98253c">Remove application for resubmission</summary>
    <p>This deletes the application and all existing approvals. Only use this if the student must start a fresh application.</p>
    <form method="post" data-post="{{ route('change-of-course.resubmit', $application->id) }}" id="cc-reset">
        @csrf
        <button type="submit" class="cc-button cc-danger">Delete application and allow reapplication</button>
    </form>
</details>
</div>
</div></div>
<script>
(() => {
    const form=document.getElementById('bulkEditForm');
    const faculty=form.querySelector('#newFaculty');
    const department=form.querySelector('#newDepartment');
    const program=form.querySelector('#newProgram');
    const save=form.querySelector('button[type=submit]');
    const feedback=document.createElement('div');
    feedback.setAttribute('role','status');
    program.closest('.row').after(feedback);
    let task;
    function reset(select,label){
        select.replaceChildren(new Option(label,''));
        select.disabled=true;
        save.disabled=true;
    }
    async function populate(field) {
        task?.abort();
        const job=task=new AbortController();
        const first=field===faculty;
        const target=first?department:program;
        const noun=first?'department':'programme';
        const url=first?@json(route('change-of-course.get-departments')):@json(route('change-of-course.get-programs'));
        if(first) reset(program,'Select a department first');
        reset(target,field.value?'Loading…':'Select a faculty first');
        feedback.textContent='';
        if(!field.value) return;
        try {
            const response=await fetch(url,{method:'POST',signal:job.signal,
                headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())},
                body:new URLSearchParams({[first?'faculty':'department']:field.value})});
            if(!response.ok) throw Error();
            const items=await response.json();
            if(job.signal.aborted) return;
            if(!items.length) {
                reset(target,'No options available');
                feedback.textContent='No '+noun+' is available for this choice. Select another option.';
                return;
            }
            target.replaceChildren(new Option('Select a '+noun,''));
            items.forEach(item=>target.add(new Option(item.title,item.code)));
            target.disabled=false;
        } catch(error){
            if(job.signal.aborted) return;
            reset(target,'Could not load options');
            feedback.textContent='Could not load the '+noun+' list. ';
            const retry=document.createElement('button');
            retry.type='button';
            retry.className='cc-button';
            retry.textContent='Try again';
            retry.onclick=()=>populate(field);
            feedback.append(retry);
        }
    }
    faculty.addEventListener('change',()=>populate(faculty));
    department.addEventListener('change',()=>populate(department));
    program.addEventListener('change',()=>save.disabled=!program.value);
    form.addEventListener('submit',event=>{
        if (save.disabled || department.disabled || program.disabled) event.stopImmediatePropagation();
        event.preventDefault();
    });
    form.addEventListener('invalid',event=>{
        const section=event.target.closest('details');
        if(section) section.open=true;
    },true);
    form.querySelectorAll('label').forEach((label,index)=>{
        const input=label.nextElementSibling;
        if(!input?.matches('input,textarea,select')) return;
        input.id ||= 'cc-edit-'+index;
        label.htmlFor=input.id;
    });
})();
</script>
