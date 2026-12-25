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
    @include('Admin.partials.transfer-header',['editing'=>false])
    <div class="cc-record">
@php
$sc = ['Awaiting UNIMAID HOD'=>'warning','Awaiting UNIMAID Dean'=>'warning','Awaiting Provost'=>'purple','Awaiting Registrar'=>'info','Awaiting VC'=>'info','Approved'=>'success','Rejected'=>'danger'];
$isMedical = $specialProgram;
$levelOptions = $transferLevelOptions;
$decisionRecorded = static function ($value): bool {
    return !in_array(strtolower(trim((string) $value)), ['', 'pending'], true);
};
$hodDone = $decisionRecorded($application->unimaid_hod_recommendation);
$deanDone = $decisionRecorded($application->unimaid_dean_recommendation);
$provostDone = $decisionRecorded($application->provost_recommendation);
$regDone = $decisionRecorded($application->registrar_decision);
$vcDone = $decisionRecorded($application->vc_decision);
$showProvost = $isMedical || ($destinationCollege ?? false);
@endphp

@if (!empty($historicalActionBlocked))
<div class="alert alert-warning d-flex align-items-start" role="alert">
    <i class="fas fa-lock mr-2 mt-1"></i>
    <div><strong>Previous-session application — read only.</strong><br>{{ $historicalActionMessage }}</div>
</div>
@endif

<div class="row">
<div class="col-lg-8">

<!-- Applicant Info -->
<div class="card info-card mb-4">
<div class="card-header bg-primary text-white d-flex align-items-center">
<i class="fas fa-user me-2"></i><h5 class="mb-0">Applicant Information</h5>
<span class="badge bg-light text-primary ms-auto">{{ $application->application_no }}</span>
</div>
<div class="card-body">
<div class="row mb-3">
<div class="col-md-8">
<h5 class="mb-1">{{ $application->surname }} {{ $application->first_name }} {{ $application->middle_name }}</h5>
<p class="text-muted mb-0"><i class="fas fa-envelope me-1"></i>{{ $application->email }} &nbsp; <i class="fas fa-phone me-1"></i>{{ $application->phone ?? '-' }}</p>
</div>
<div class="col-md-4 text-end">
<span class="badge bg-{{ $application->transfer_type=='within_nigeria'?'primary':'secondary' }} p-2">{{ $application->transfer_type=='within_nigeria'?'Within Nigeria':'From Abroad' }}</span>
</div>
</div>
<hr>
<div class="row">
<div class="col-md-6">
<table class="table table-sm officer-info mb-0">
<tr><th>Date of Birth</th><td>{{ $application->date_of_birth ? date('d M Y', strtotime($application->date_of_birth)) : '-' }}</td></tr>
<tr><th>Nationality</th><td>{{ $application->nationality }}</td></tr>
<tr><th>Postal Address</th><td>{{ $application->postal_address }}</td></tr>
</table>
</div>
<div class="col-md-6">
<table class="table table-sm officer-info mb-0">
<tr><th>Present Institution</th><td><strong>{{ $application->present_institution }}</strong></td></tr>
<tr><th>Reg. Number</th><td>{{ $application->registration_number }}</td></tr>
<tr><th>Year of Study</th><td>{{ $application->year_of_study }}</td></tr>
</table>
</div>
</div>
<hr>
<div class="row align-items-center">
<div class="col-md-8">
<p class="mb-1 text-muted small">Applying For</p>
<h6 class="text-primary mb-0"><i class="fas fa-graduation-cap me-1"></i><strong>{{ $newProgramTitle }}</strong></h6>
<small class="text-muted">{{ $newDepartmentTitle }}, {{ $newFacultyTitle }}</small>
</div>
<div class="col-md-4 text-end">
<span class="badge bg-success p-2">Paid - &#8358;{{ number_format($application->amount, 2) }}</span>
@if($application->rrr)<br><small class="text-muted">RRR: {{ $application->rrr }}</small>@endif
</div>
</div>
@if($application->reason_for_transfer)
<hr>
<p class="mb-1 text-muted small">Reason for Transfer</p>
<p class="mb-0">{{ $application->reason_for_transfer }}</p>
@endif

<hr>
<h6 class="text-primary"><i class="fas fa-file-alt me-1"></i>JAMB Information</h6>
<div class="row">
<div class="col-md-4"><small class="text-muted">Admission Type</small><br><span class="badge bg-info">{{ $application->admission_type ?? 'UTME' }}</span></div>
@if($application->admission_type == 'UTME')
<div class="col-md-4"><small class="text-muted">JAMB Score</small><br><strong>{{ $application->jamb_score ?? '-' }}</strong> / 400</div>
@endif
<div class="col-md-4"><small class="text-muted">JAMB Result</small><br>
@if($application->jamb_result_file)<a href="{{ asset('uploads/transfer_documents/' . $application->jamb_result_file) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> View</a>@else<span class="badge bg-warning">Not Uploaded</span>@endif
</div>
</div>

<hr>
<h6 class="text-primary"><i class="fas fa-certificate me-1"></i>Educational Qualifications</h6>
<div class="table-responsive" tabindex="0" role="region" aria-label="Entry qualifications">
<table class="table table-bordered table-sm mb-0 cc-qualifications">
<thead class="table-light"><tr><th>WASC/SSCE</th><th>TC II</th><th>GCE/HSC</th><th>IJMB</th><th>NCE</th><th>Others</th></tr></thead>
<tbody><tr>
<td>{{ $application->qualifications_wasc ?? '-' }}</td><td>{{ $application->qualifications_tc2 ?? '-' }}</td>
<td>{{ $application->qualifications_gce ?? '-' }}</td><td>{{ $application->qualifications_ijmb ?? '-' }}</td>
<td>{{ $application->qualifications_nce ?? '-' }}</td><td>{{ $application->qualifications_others ?? '-' }}</td>
</tr></tbody>
</table>
</div>
</div></div>

<div id="cc-documents" style="scroll-margin-top:108px"></div>
<div class="card info-card mb-4">
<div class="card-header bg-info text-white d-flex align-items-center"><i class="fas fa-folder-open me-2"></i><h5 class="mb-0">Documents</h5></div>
<div class="card-body">
<div class="row">
<div class="col-md-4 mb-3">
<div class="doc-card {{ $application->certificates_upload ? 'uploaded' : '' }}">
<i class="fas fa-{{ $application->certificates_upload ? 'file-check text-success' : 'file-upload text-muted' }}" style="font-size:28px"></i>
<p class="fw-semibold mb-1 mt-2">Certificates</p>
@if($application->certificates_upload)<a href="{{ asset($application->certificates_upload) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"><i class="fas fa-eye"></i> View</a>@else<span class="badge bg-warning">Not Uploaded</span>@endif
</div>
</div>
<div class="col-md-4 mb-3">
<div class="doc-card {{ $application->present_institution_approval ? 'uploaded' : '' }}">
<i class="fas fa-{{ $application->present_institution_approval ? 'file-check text-success' : 'file-upload text-muted' }}" style="font-size:28px"></i>
<p class="fw-semibold mb-1 mt-2">HOD & Dean Approval</p>
@if($application->present_institution_approval)<a href="{{ asset($application->present_institution_approval) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"><i class="fas fa-eye"></i> View</a>@else<span class="badge bg-warning">Not Uploaded</span>@endif
</div>
</div>
<div class="col-md-4 mb-3">
<div class="doc-card {{ $application->transcript_upload ? 'uploaded' : '' }}">
<i class="fas fa-{{ $application->transcript_upload ? 'file-check text-success' : 'file-upload text-muted' }}" style="font-size:28px"></i>
<p class="fw-semibold mb-1 mt-2">Transcript</p>
@if($application->transcript_upload)<a href="{{ asset($application->transcript_upload) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"><i class="fas fa-eye"></i> View</a>@else<span class="badge bg-secondary">Optional</span>@endif
</div>
</div>
</div>
</div></div>

<div id="cc-workflow" style="scroll-margin-top:108px"></div>
@if(empty($historicalActionBlocked))
<div class="cc-row cc-pad cc-panel" id="cc-next" hidden>
    <div><span class="cc-kicker">Your decision</span><strong>{{ $application->status }}</strong></div>
    <a class="cc-button cc-primary" id="cc-decision-link">Go to decision ↓</a>
</div>
@endif
<div class="card info-card mb-4">
<div class="card-header bg-dark text-white d-flex align-items-center">
<h5 class="mb-0">Approval history and decisions</h5>
@if($isMedical)<span class="badge bg-warning text-dark ms-auto"><i class="fas fa-stethoscope me-1"></i>MBBS/DBS Special Workflow</span>@endif
</div>
<div class="card-body">
<div class="approval-timeline">

<!-- STEP 1: UNIMAID HOD -->
<div class="approval-step">
@if($isMedical)
<div class="step-icon skipped"><i class="fas fa-forward"></i></div>
<div class="approval-card card skipped-step">
<div class="card-header bg-light"><i class="fas fa-user-tie me-2 text-muted"></i>UNIMAID HOD <span class="badge bg-secondary ms-2">Handled by Provost</span></div>
<div class="card-body py-2"><small class="text-muted"><i class="fas fa-info-circle me-1"></i>MBBS/DBS program - handled by the Provost.</small></div>
</div>
@else
<div class="step-icon {{ $application->status == 'Awaiting UNIMAID HOD' ? 'active' : ($hodDone ? ($application->unimaid_hod_recommendation=='Yes' ? 'done' : 'rejected') : 'pending') }}">
<i class="fas {{ $hodDone ? ($application->unimaid_hod_recommendation=='Yes' ? 'fa-check' : 'fa-times') : ($application->status == 'Awaiting UNIMAID HOD' ? 'fa-clock' : 'fa-clock') }}"></i>
</div>
<div class="approval-card card {{ $application->status == 'Awaiting UNIMAID HOD' ? 'active-step' : ($hodDone ? 'done-step' : '') }}">
<div class="card-header {{ $application->status == 'Awaiting UNIMAID HOD' ? 'bg-primary text-white' : 'bg-light' }}">
<i class="fas fa-user-tie me-2"></i>Head of Department (UNIMAID)
@if($hodDone)<span class="status-pill {{ $application->unimaid_hod_recommendation=='Yes' ? 'bg-success text-white' : 'bg-danger text-white' }} ms-2" style="font-size:11px"><i class="fas {{ $application->unimaid_hod_recommendation=='Yes' ? 'fa-check-circle' : 'fa-times-circle' }}"></i>{{ $application->unimaid_hod_recommendation=='Yes' ? 'Recommended' : 'Not Recommended' }}</span>@endif
</div>
<div class="card-body">
@if(empty($historicalActionBlocked) && !$hodDone && $application->status == 'Awaiting UNIMAID HOD' && ($canApproveHOD ?? false))
<form id="hodForm" data-post="{{ route('inter-transfer.hod-action', $application->id) }}" method="post">
@csrf
<div class="row mb-3"><div class="col-md-6">
<label class="form-label fw-semibold">Decision *</label>
<select class="form-control" name="decision" required><option value="">Select</option><option value="Yes">Recommend</option><option value="No">Do Not Recommend</option></select>
</div><div class="col-md-6">
<label class="form-label fw-semibold">Recommended Level *</label>
<select class="form-control" name="recommended_level"><option value="">Select Level</option>@foreach($levelOptions as $level)<option value="{{ $level }}">{{ $level }} Level</option>@endforeach</select>
</div></div>
<div class="mb-3"><label class="form-label fw-semibold">Remarks <small class="text-muted">(required when rejecting)</small></label><textarea class="form-control" name="remarks" rows="2" placeholder="Add a reason when rejecting..."></textarea></div>
<button type="submit" class="btn btn-approve"><i class="fas fa-paper-plane me-2"></i>Submit</button>
</form>
@elseif($hodDone)
<table class="table table-sm officer-info mb-0">
@if($application->new_hod_recommended_level)<tr><th>Recommended Level</th><td><strong>{{ $application->new_hod_recommended_level }} Level</strong></td></tr>@endif
<tr><th>Officer</th><td>{{ $application->unimaid_hod_name ?? '-' }}</td></tr>
<tr><th>Date</th><td>{{ $application->unimaid_hod_date ? date('d M Y', strtotime($application->unimaid_hod_date)) : '-' }}</td></tr>
@if($application->unimaid_hod_remarks)<tr><th>Remarks</th><td>{{ $application->unimaid_hod_remarks }}</td></tr>@endif
</table>
@else
<p class="text-muted mb-0"><i class="fas fa-hourglass-half me-1"></i>Awaiting action...</p>
@endif
</div></div>
@endif
</div>

<!-- STEP 2: UNIMAID Dean -->
<div class="approval-step">
@if($isMedical)
<div class="step-icon skipped"><i class="fas fa-forward"></i></div>
<div class="approval-card card skipped-step">
<div class="card-header bg-light"><i class="fas fa-user-graduate me-2 text-muted"></i>UNIMAID Dean <span class="badge bg-secondary ms-2">Handled by Provost</span></div>
<div class="card-body py-2"><small class="text-muted"><i class="fas fa-info-circle me-1"></i>MBBS/DBS program - handled by the Provost.</small></div>
</div>
@else
<div class="step-icon {{ $application->status == 'Awaiting UNIMAID Dean' ? 'active' : ($deanDone ? ($application->unimaid_dean_recommendation=='Yes' ? 'done' : 'rejected') : 'pending') }}">
<i class="fas {{ $deanDone ? ($application->unimaid_dean_recommendation=='Yes' ? 'fa-check' : 'fa-times') : ($application->status == 'Awaiting UNIMAID Dean' ? 'fa-clock' : 'fa-clock') }}"></i>
</div>
<div class="approval-card card {{ $application->status == 'Awaiting UNIMAID Dean' ? 'active-step' : ($deanDone ? 'done-step' : '') }}">
<div class="card-header {{ $application->status == 'Awaiting UNIMAID Dean' ? 'bg-primary text-white' : 'bg-light' }}">
<i class="fas fa-user-graduate me-2"></i>Dean of Faculty (UNIMAID)
@if($deanDone)<span class="status-pill {{ $application->unimaid_dean_recommendation=='Yes' ? 'bg-success text-white' : 'bg-danger text-white' }} ms-2" style="font-size:11px"><i class="fas {{ $application->unimaid_dean_recommendation=='Yes' ? 'fa-check-circle' : 'fa-times-circle' }}"></i>{{ $application->unimaid_dean_recommendation=='Yes' ? 'Recommended' : 'Not Recommended' }}</span>@endif
</div>
<div class="card-body">
@if(empty($historicalActionBlocked) && !$deanDone && $application->status == 'Awaiting UNIMAID Dean' && ($canApproveDean ?? false))
<form id="deanForm" data-post="{{ route('inter-transfer.dean-action', $application->id) }}" method="post">
@csrf
<div class="row mb-3"><div class="col-md-6">
<label class="form-label fw-semibold">Decision *</label>
<select class="form-control" name="decision" required><option value="">Select</option><option value="Yes">Recommend</option><option value="No">Do Not Recommend</option></select>
</div></div>
<div class="mb-3"><label class="form-label fw-semibold">Remarks <small class="text-muted">(required when rejecting)</small></label><textarea class="form-control" name="remarks" rows="2" placeholder="Add a reason when rejecting..."></textarea></div>
<button type="submit" class="btn btn-approve"><i class="fas fa-paper-plane me-2"></i>Submit</button>
</form>
@elseif($deanDone)
<table class="table table-sm officer-info mb-0">
<tr><th>Officer</th><td>{{ $application->unimaid_dean_name ?? '-' }}</td></tr>
<tr><th>Date</th><td>{{ $application->unimaid_dean_date ? date('d M Y', strtotime($application->unimaid_dean_date)) : '-' }}</td></tr>
@if($application->unimaid_dean_remarks)<tr><th>Remarks</th><td>{{ $application->unimaid_dean_remarks }}</td></tr>@endif
</table>
@else
<p class="text-muted mb-0"><i class="fas fa-hourglass-half me-1"></i>Awaiting action...</p>
@endif
</div></div>
@endif
</div>

<!-- STEP 3: Provost -->
@if($showProvost)
<div class="approval-step">
<div class="step-icon {{ $application->status == 'Awaiting Provost' ? 'active' : ($provostDone ? ($application->provost_recommendation=='Yes' ? 'done' : 'rejected') : 'pending') }}">
<i class="fas {{ $provostDone ? ($application->provost_recommendation=='Yes' ? 'fa-check' : 'fa-times') : ($application->status == 'Awaiting Provost' ? 'fa-clock' : 'fa-clock') }}"></i>
</div>
<div class="approval-card card {{ $application->status == 'Awaiting Provost' ? 'active-step' : ($provostDone ? 'done-step' : '') }}" style="border-left-color:#6f42c1!important">
<div class="card-header {{ $application->status == 'Awaiting Provost' ? 'bg-purple text-white' : 'bg-light' }}">
<i class="fas fa-university me-2"></i>Provost (UNIMAID)
@if($isMedical)<span class="badge bg-warning text-dark ms-2" style="font-size:10px"><i class="fas fa-stethoscope me-1"></i>Combined Decision</span>@endif
@if($provostDone)<span class="status-pill {{ $application->provost_recommendation=='Yes' ? 'bg-success text-white' : 'bg-danger text-white' }} ms-2" style="font-size:11px"><i class="fas {{ $application->provost_recommendation=='Yes' ? 'fa-check-circle' : 'fa-times-circle' }}"></i>{{ $application->provost_recommendation=='Yes' ? 'Recommended' : 'Not Recommended' }}</span>@endif
</div>
<div class="card-body">
@if(empty($historicalActionBlocked) && !$provostDone && $application->status == 'Awaiting Provost' && ($canApproveProvost ?? false))
<form id="provostForm" data-post="{{ route('inter-transfer.provost-action', $application->id) }}" method="post">
@csrf
<div class="row mb-3"><div class="col-md-6">
<label class="form-label fw-semibold">Decision *</label>
<select class="form-control" name="decision" required><option value="">Select</option><option value="Yes">Recommend</option><option value="No">Do Not Recommend</option></select>
</div>@if($isMedical)<div class="col-md-6">
<label class="form-label fw-semibold">Recommended Level *</label>
<select class="form-control" name="recommended_level"><option value="">Select Level</option>@foreach($levelOptions as $level)<option value="{{ $level }}">{{ $level }} Level</option>@endforeach</select>
</div>@endif</div>
<div class="mb-3"><label class="form-label fw-semibold">Remarks <small class="text-muted">(required when rejecting)</small></label><textarea class="form-control" name="remarks" rows="2" placeholder="Add a reason when rejecting..."></textarea></div>
<button type="submit" class="btn btn-provost"><i class="fas fa-paper-plane me-2"></i>Submit</button>
</form>
@elseif($provostDone)
<table class="table table-sm officer-info mb-0">
@if($application->new_hod_recommended_level)<tr><th>Recommended Level</th><td><strong>{{ $application->new_hod_recommended_level }} Level</strong></td></tr>@endif
<tr><th>Officer</th><td>{{ $application->provost_name ?? '-' }}</td></tr>
<tr><th>Date</th><td>{{ $application->provost_date ? date('d M Y', strtotime($application->provost_date)) : '-' }}</td></tr>
@if($application->provost_remarks)<tr><th>Remarks</th><td>{{ $application->provost_remarks }}</td></tr>@endif
</table>
@else
<p class="text-muted mb-0"><i class="fas fa-hourglass-half me-1"></i>Awaiting action...</p>
@endif
</div></div>
</div>
@endif

<!-- STEP 4: Registrar -->
<div class="approval-step">
<div class="step-icon {{ $application->status == 'Awaiting Registrar' ? 'active' : ($regDone ? ($application->registrar_decision=='Approved' ? 'done' : 'rejected') : 'pending') }}">
<i class="fas {{ $regDone ? ($application->registrar_decision=='Approved' ? 'fa-check' : 'fa-times') : ($application->status == 'Awaiting Registrar' ? 'fa-clock' : 'fa-clock') }}"></i>
</div>
<div class="approval-card card {{ $application->status == 'Awaiting Registrar' ? 'active-step' : ($regDone ? 'done-step' : '') }}">
<div class="card-header {{ $application->status == 'Awaiting Registrar' ? 'bg-danger text-white' : 'bg-light' }}">
<i class="fas fa-gavel me-2"></i>Registrar
@if($regDone)<span class="status-pill {{ $application->registrar_decision=='Approved' ? 'bg-success text-white' : 'bg-danger text-white' }} ms-2" style="font-size:11px"><i class="fas {{ $application->registrar_decision=='Approved' ? 'fa-check-circle' : 'fa-times-circle' }}"></i>{{ $application->registrar_decision }}</span>@endif
</div>
<div class="card-body">
@if(empty($historicalActionBlocked) && !$regDone && $application->status == 'Awaiting Registrar' && ($canApproveRegistrar ?? false))
<form id="registrarForm" data-post="{{ route('inter-transfer.registrar-action', $application->id) }}" method="post">
@csrf
<div class="row mb-3"><div class="col-md-6">
<label class="form-label fw-semibold">Decision *</label>
<select class="form-control" name="decision" required><option value="">Select</option><option value="Approved">Approve</option><option value="Rejected">Reject</option></select>
</div><div class="col-md-6">
<label class="form-label fw-semibold">Approved Level *</label>
<select class="form-control" name="recommended_level"><option value="">Select Level</option>@foreach($levelOptions as $level)<option value="{{ $level }}">{{ $level }} Level</option>@endforeach</select>
</div></div>
<div class="mb-3"><label class="form-label fw-semibold">Remarks <small class="text-muted">(required when rejecting)</small></label><textarea class="form-control" name="remarks" rows="2" placeholder="Add a reason when rejecting..."></textarea></div>
<button type="submit" class="btn btn-approve"><i class="fas fa-paper-plane me-2"></i>Submit</button>
</form>
@elseif($regDone)
<table class="table table-sm officer-info mb-0">
@if($application->new_hod_recommended_level)<tr><th>Approved Level</th><td><strong>{{ $application->new_hod_recommended_level }} Level</strong></td></tr>@endif
<tr><th>Officer</th><td>{{ $application->registrar_name ?? '-' }}</td></tr>
<tr><th>Date</th><td>{{ $application->registrar_date ? date('d M Y', strtotime($application->registrar_date)) : '-' }}</td></tr>
@if($application->registrar_remarks)<tr><th>Remarks</th><td>{{ $application->registrar_remarks }}</td></tr>@endif
</table>
@else
<p class="text-muted mb-0"><i class="fas fa-hourglass-half me-1"></i>Awaiting action...</p>
@endif
</div></div>
</div>

<!-- STEP 5: VC -->
<div class="approval-step">
<div class="step-icon {{ $application->status == 'Awaiting VC' ? 'active' : ($vcDone ? ($application->vc_decision=='Approved' ? 'done' : 'rejected') : 'pending') }}">
<i class="fas {{ $vcDone ? ($application->vc_decision=='Approved' ? 'fa-check' : 'fa-times') : ($application->status == 'Awaiting VC' ? 'fa-clock' : 'fa-clock') }}"></i>
</div>
<div class="approval-card card {{ $application->status == 'Awaiting VC' ? 'active-step' : ($vcDone ? 'done-step' : '') }}">
<div class="card-header {{ $application->status == 'Awaiting VC' ? 'bg-dark text-white' : 'bg-light' }}">
<i class="fas fa-stamp me-2"></i>Vice-Chancellor
@if($vcDone)<span class="status-pill {{ $application->vc_decision=='Approved' ? 'bg-success text-white' : 'bg-danger text-white' }} ms-2" style="font-size:11px"><i class="fas {{ $application->vc_decision=='Approved' ? 'fa-check-circle' : 'fa-times-circle' }}"></i>{{ $application->vc_decision }}</span>@endif
</div>
<div class="card-body">
@if(empty($historicalActionBlocked) && !$vcDone && $application->status=='Awaiting VC' && ($canApproveVC ?? false))
<form id="vcForm" data-post="{{ route('inter-transfer.vc-action', $application->id) }}" method="post">
@csrf
<div class="row mb-3"><div class="col-md-6">
<label class="form-label fw-semibold">Decision *</label>
<select class="form-control" name="decision" required><option value="">Select</option><option value="Approved">Approve</option><option value="Rejected">Reject</option></select>
</div></div>
<div class="mb-3"><label class="form-label fw-semibold">Remarks <small class="text-muted">(required when rejecting)</small></label><textarea class="form-control" name="remarks" rows="2" placeholder="Add a reason when rejecting..."></textarea></div>
<button type="submit" class="btn btn-approve"><i class="fas fa-stamp me-2"></i>Submit Final Decision</button>
</form>
@elseif($vcDone)
<table class="table table-sm officer-info mb-0">
<tr><th>Officer</th><td>{{ $application->vc_name ?? '-' }}</td></tr>
<tr><th>Date</th><td>{{ $application->vc_date ? date('d M Y', strtotime($application->vc_date)) : '-' }}</td></tr>
@if($application->vc_remarks)<tr><th>Remarks</th><td>{{ $application->vc_remarks }}</td></tr>@endif
</table>
@else
<p class="text-muted mb-0"><i class="fas fa-hourglass-half me-1"></i>Awaiting action...</p>
@endif
</div></div>
</div>

</div><!-- end approval-timeline -->
</div></div>

</div>

<div class="col-lg-4">
    <aside class="cc-panel cc-pad cc-review">
        <span class="cc-kicker">Review checklist</span>
        <h2>{{ $application->status }}</h2>
        <p class="cc-muted">{{ $application->session }} · Payment: {{ $application->payment_status }}</p>
        <hr>
        <p><b>Requested programme</b><br>{{ $newProgramTitle ?: $application->new_program }}</p>
        <p><b>Department</b><br>{{ $newDepartmentTitle ?: $application->new_department }}</p>
        <p><b>Faculty</b><br>{{ $newFacultyTitle ?: $application->new_faculty }}</p>
        <div class="cc-tools">
            <a href="#cc-documents" class="cc-button">Documents</a>
            <a href="#cc-workflow" class="cc-button cc-primary">Decisions</a>
        </div>
        @if($application->status === 'Approved')
            <a href="{{ route('inter-transfer.admission-letter',$application->id) }}" class="cc-button cc-primary w-100 mt-3" target="_blank" rel="noopener">Open admission letter</a>
        @endif
    </aside>
</div>
</div>
</div>
</div></div>
<script>
(() => {
    const next = document.querySelector('#cc-next');
    const action = document.querySelector('#cc-record .approval-step form[data-post]');
    if (next && action) {
        next.hidden=false;
        const link = next.querySelector('#cc-decision-link');
        link.href = '#'+action.id;
        link.addEventListener('click',()=>{
            action.querySelector('[name="decision"]').focus({preventScroll:true});
        });
    }
    document.querySelectorAll('#cc-record form[data-post]').forEach(form=>{
        const decision = form.querySelector('[name="decision"]');
        const level = form.querySelector('[name="recommended_level"]');
        const remarks = form.querySelector('[name="remarks"]');
        const sync = () => {
            const approve = ['Yes','Approved'].includes(decision.value);
            if (level) {
                level.required = approve && (form.id!=='provostForm' || @json($isMedical));
                level.disabled = !approve;
            }
            if (remarks) remarks.required = ['No','Rejected'].includes(decision.value);
        };
        decision.addEventListener('change',sync);
        sync();
    });
})();
</script>
