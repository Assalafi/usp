@php
    $statusColors = [
        'DRAFT' => 'badge-warning', 'NEW' => 'badge-primary', 'SCREENING' => 'badge-info',
        'SHORTLISTED' => 'badge-success', 'INTERVIEW_SCHEDULED' => 'badge-purple',
        'INTERVIEWING' => 'badge-purple', 'INTERVIEW_COMPLETED' => 'badge-indigo',
        'OFFER_PENDING' => 'badge-warning', 'OFFER_SENT' => 'badge-success',
        'OFFER_ACCEPTED' => 'badge-success', 'OFFER_DECLINED' => 'badge-secondary',
        'HIRED' => 'badge-success', 'REJECTED' => 'badge-danger', 'WITHDRAWN' => 'badge-secondary',
    ];
@endphp
<div class="pcoded-content">
    <div class="page-header">
        <div class="page-block">
            <div class="row align-items-center">
                <div class="col-md-12">
                    <div class="page-header-title">
                        <h5 class="m-b-10">Applicant Details</h5>
                    </div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/dashboard"><i class="feather icon-home"></i></a></li>
                        <li class="breadcrumb-item"><a href="javascript:void(0)">Human Resource</a></li>
                        <li class="breadcrumb-item"><a href="{{ url('/recruitment') }}">Recruitment</a></li>
                        <li class="breadcrumb-item active">Applicant Details</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="main-body">
        <div class="page-wrapper">
            <div class="row">
                <div class="col-sm-12">
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif
                    @if(session('info'))
                        <div class="alert alert-info alert-dismissible fade show" role="status">
                            {{ session('info') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
                        </div>
                    @endif

                    @if(isset($applicant))
                        @php $application = $applicant['applications'][0] ?? null; @endphp
                        @if($application)

                        {{-- ── Header Card ── --}}
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    @if($application['passport_photo'])
                                    <div class="col-auto">
                                        <a href="{{ $application['passport_photo'] }}" target="_blank">
                                            <img src="{{ $application['passport_photo'] }}" alt="Photo" class="rounded" style="width:110px;height:130px;object-fit:cover;border:2px solid #dee2e6;">
                                        </a>
                                    </div>
                                    @endif
                                    <div class="col">
                                        <h4 class="mb-1">{{ $application['personal']['first_name'] }} {{ $application['personal']['middle_name'] ?? '' }} {{ $application['personal']['last_name'] }}</h4>
                                        <p class="text-muted mb-1">
                                            @if($application['application_number'])
                                                <i class="fas fa-hashtag"></i> {{ $application['application_number'] }}
                                                <span class="mx-2">|</span>
                                            @endif
                                            @if(isset($application['job']['title']))
                                                <i class="fas fa-briefcase"></i> {{ $application['job']['title'] }}
                                                <span class="mx-1">-</span>
                                                <span class="text-muted">{{ $application['job']['department_name'] ?? '' }}</span>
                                            @endif
                                        </p>
                                        <p class="mb-0">
                                            <span class="badge {{ $statusColors[$application['status']] ?? 'badge-secondary' }} p-2">
                                            @if($application['status'] === 'NEW')
                                                SUBMITTED
                                            @elseif($application['status'] === 'DRAFT')
                                                DRAFT ({{ ($application['current_step'] ?? 0) + 1 }})
                                            @else
                                                {{ $application['status'] }}
                                            @endif
                                        </span>
                                            @if(!empty($application['job']['staff_type']))
                                                <span class="badge badge-light p-2 ml-1">{{ $application['job']['staff_type'] }}</span>
                                            @endif
                                            @if(!empty($application['personal']['gender']))
                                                <span class="badge badge-light p-2 ml-1">{{ $application['personal']['gender'] }}</span>
                                            @endif
                                        </p>
                                    </div>
                                    <div class="col-auto">
                                        <a href="{{ url('/recruitment') }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-arrow-left"></i> Back
                                        </a>
                                        @if($application['status'] !== 'DRAFT')
                                            <a href="{{ url('/recruitment/download-cv/' . $applicant['id']) }}" class="btn btn-success btn-sm ml-1" target="_blank">
                                                <i class="fas fa-file-pdf"></i> Download CV
                                            </a>
                                        @else
                                            <button class="btn btn-secondary btn-sm ml-1" disabled title="CV not available for draft applications">
                                                <i class="fas fa-file-pdf"></i> CV Not Available
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ── Tabbed Content ── --}}
                        @if(session('accType') === 'Admin' && !empty($application['id']))
                            @php
                                $currentRecruitmentStatus = (string) ($application['status'] ?? '');
                                $recruitmentStatuses = ['DRAFT' => 'Draft', 'NEW' => 'Submitted', 'SCREENING' => 'Screening', 'SHORTLISTED' => 'Shortlisted', 'INTERVIEW_SCHEDULED' => 'Interview scheduled', 'INTERVIEWING' => 'Interviewing', 'INTERVIEW_COMPLETED' => 'Interview completed', 'OFFER_PENDING' => 'Offer pending', 'OFFER_SENT' => 'Offer sent', 'OFFER_ACCEPTED' => 'Offer accepted', 'OFFER_DECLINED' => 'Offer declined', 'HIRED' => 'Hired', 'REJECTED' => 'Rejected', 'WITHDRAWN' => 'Withdrawn'];
                            @endphp
                            <style>
                                .ra-status-panel{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:0 0 18px;padding:16px 18px;background:#fff;border:1px solid #dbe5ef;border-left:4px solid #1677b8;border-radius:12px;box-shadow:0 5px 18px rgba(27,55,86,.06)}
                                .ra-status-panel__intro{display:flex;align-items:center;gap:12px;min-width:220px}
                                .ra-status-panel__icon{display:grid;place-items:center;width:42px;height:42px;flex:0 0 42px;border-radius:12px;background:#eaf4fc;color:#126da9;font-size:17px}
                                .ra-status-panel__title{margin:0;color:#17324d;font-size:15px;font-weight:700}
                                .ra-status-panel__hint{margin:3px 0 0;color:#718096;font-size:12px;line-height:1.4}
                                .ra-status-panel__current{display:inline-flex;align-items:center;gap:7px;margin-left:8px;padding:6px 10px;border:1px solid #dce6ef;border-radius:999px;background:#f6f9fc;color:#294762;font-size:12px;font-weight:700;white-space:nowrap}
                                .ra-status-panel__form{display:flex;align-items:center;gap:9px;width:min(100%,510px)}
                                .ra-status-panel__select{height:42px;min-width:0;flex:1;border:1px solid #cbd9e6;border-radius:8px;background:#fff;color:#213e57;padding:0 12px;box-shadow:none}
                                .ra-status-panel__select:focus{border-color:#1880bf;outline:0;box-shadow:0 0 0 3px rgba(24,128,191,.14)}
                                .ra-status-panel__save{height:42px;min-width:135px;border-radius:8px;font-weight:700;white-space:nowrap}
                                .ra-status-panel__save .ra-status-spinner{display:none;width:14px;height:14px;margin-right:7px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:ra-status-spin .7s linear infinite;vertical-align:-2px}
                                .ra-status-panel__save.is-loading .ra-status-spinner{display:inline-block}
                                @keyframes ra-status-spin{to{transform:rotate(360deg)}}
                                @media(max-width:767px){.ra-status-panel{align-items:stretch;flex-direction:column;gap:12px;padding:14px}.ra-status-panel__intro{min-width:0;flex-wrap:wrap}.ra-status-panel__current{margin-left:auto}.ra-status-panel__form{width:100%}.ra-status-panel__save{min-width:122px}}
                                @media(max-width:420px){.ra-status-panel__form{align-items:stretch;flex-direction:column}.ra-status-panel__save{width:100%}.ra-status-panel__hint{max-width:210px}}
                            </style>
                            <section class="ra-status-panel" aria-label="Administrator application status">
                                <div class="ra-status-panel__intro">
                                    <span class="ra-status-panel__icon" aria-hidden="true"><i class="fas fa-user-shield"></i></span>
                                    <div><h6 class="ra-status-panel__title">Application status</h6><p class="ra-status-panel__hint">Choose the next stage. This change is recorded in the application history.</p></div>
                                    <span class="ra-status-panel__current"><i class="fas fa-circle" aria-hidden="true" style="font-size:7px;color:#16835d"></i> {{ $recruitmentStatuses[$currentRecruitmentStatus] ?? ($currentRecruitmentStatus ?: 'Unknown') }}</span>
                                </div>
                                <form action="{{ route('recruitment.application.status', ['id' => $application['id']]) }}" method="POST" class="ra-status-panel__form" data-recruitment-status-form>
                                    @csrf
                                    <input type="hidden" name="applicant_id" value="{{ $applicant['id'] }}">
                                    <label class="sr-only" for="recruitment-application-status">Choose new application status</label>
                                    <select class="ra-status-panel__select" id="recruitment-application-status" name="status" required>
                                        <option value="" selected disabled>Choose a new status</option>
                                        @foreach($recruitmentStatuses as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}{{ $currentRecruitmentStatus === $value ? ' (current)' : '' }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-primary ra-status-panel__save"><span class="ra-status-spinner" aria-hidden="true"></span><i class="fas fa-check mr-1"></i> Save status</button>
                                </form>
                            </section>
                            <script>
                                (function () {
                                    var form = document.querySelector('[data-recruitment-status-form]');
                                    if (!form) return;
                                    form.addEventListener('submit', function (event) {
                                        if (form.dataset.confirmed === '1') return;
                                        event.preventDefault();
                                        var select = form.querySelector('select[name="status"]');
                                        var button = form.querySelector('button[type="submit"]');
                                        var statusLabel = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : 'the selected stage';
                                        var submitConfirmed = function () {
                                            form.dataset.confirmed = '1';
                                            button.disabled = true;
                                            button.classList.add('is-loading');
                                            button.setAttribute('aria-busy', 'true');
                                            // The button is disabled for the loading state, so do not pass it
                                            // as the submitter: browsers can ignore a disabled submitter and
                                            // leave the form spinning without sending the request.
                                            if (typeof form.requestSubmit === 'function') form.requestSubmit();
                                            else form.submit();
                                        };
                                        if (window.Swal && typeof window.Swal.fire === 'function') {
                                            window.Swal.fire({icon:'question',title:'Change application status?',text:'Move this application to ' + statusLabel + '?',showCancelButton:true,confirmButtonText:'Yes, save status',cancelButtonText:'Keep current status',confirmButtonColor:'#087bb8',cancelButtonColor:'#64748b'}).then(function (result) { if (result.isConfirmed) submitConfirmed(); });
                                        } else if (window.confirm('Move this application to ' + statusLabel + '?')) {
                                            submitConfirmed();
                                        }
                                    });
                                })();
                            </script>
                        @endif

                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-personal"><i class="fas fa-user"></i> Personal</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-contact"><i class="fas fa-phone"></i> Contact</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-job"><i class="fas fa-briefcase"></i> Job & Professional</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-education"><i class="fas fa-graduation-cap"></i> Education</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-experience"><i class="fas fa-building"></i> Experience</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-referees"><i class="fas fa-users"></i> Referees</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-documents"><i class="fas fa-folder-open"></i> Documents <span class="badge badge-primary">{{ count($application['documents'] ?? []) }}</span></a></li>
                        </ul>

                        <div class="tab-content">
                            {{-- ── Personal Tab ── --}}
                            <div class="tab-pane fade show active" id="tab-personal">
                                <div class="card">
                                    <div class="card-header py-2"><h6 class="mb-0">Personal Information</h6></div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td class="font-weight-bold text-muted" style="width:40%">First Name</td><td>{{ $application['personal']['first_name'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Middle Name</td><td>{{ $application['personal']['middle_name'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Last Name</td><td>{{ $application['personal']['last_name'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Date of Birth</td><td>{{ $application['personal']['date_of_birth'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Place of Birth</td><td>{{ $application['personal']['place_of_birth'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Gender</td><td>{{ $application['personal']['gender'] ?? 'N/A' }}</td></tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td class="font-weight-bold text-muted" style="width:40%">Marital Status</td><td>{{ $application['personal']['marital_status'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Nationality</td><td>{{ $application['personal']['nationality'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">State of Origin</td><td>{{ $application['personal']['state_of_origin'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">LGA</td><td>{{ $application['personal']['local_govt_of_origin'] ?? 'N/A' }}</td></tr>
                                                    @if(!empty($application['personal']['nin']))
                                                    <tr><td class="font-weight-bold text-muted">NIN</td><td>{{ $application['personal']['nin'] }}</td></tr>
                                                    @endif
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ── Contact Tab ── --}}
                            <div class="tab-pane fade" id="tab-contact">
                                <div class="card">
                                    <div class="card-header py-2"><h6 class="mb-0">Contact Information</h6></div>
                                    <div class="card-body">
                                        <table class="table table-sm table-borderless mb-0">
                                            <tr><td class="font-weight-bold text-muted" style="width:20%">Email</td><td>{{ $application['contact']['contact_email'] ?? $applicant['email'] ?? 'N/A' }}</td></tr>
                                            <tr><td class="font-weight-bold text-muted">Phone</td><td>{{ $application['contact']['contact_phone'] ?? $applicant['phone'] ?? 'N/A' }}</td></tr>
                                            <tr><td class="font-weight-bold text-muted">Permanent Address</td><td>{{ $application['contact']['permanent_home_address'] ?? 'N/A' }}</td></tr>
                                            <tr><td class="font-weight-bold text-muted">Current Address</td><td>{{ $application['contact']['current_postal_address'] ?? 'N/A' }}</td></tr>
                                            <tr><td class="font-weight-bold text-muted">City</td><td>{{ $application['contact']['city'] ?? 'N/A' }}</td></tr>
                                            <tr><td class="font-weight-bold text-muted">Country</td><td>{{ $application['contact']['country'] ?? 'N/A' }}</td></tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            {{-- ── Job & Professional Tab ── --}}
                            <div class="tab-pane fade" id="tab-job">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header py-2"><h6 class="mb-0">Position Applied For</h6></div>
                                            <div class="card-body">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td class="font-weight-bold text-muted" style="width:40%">Position</td><td><strong>{{ $application['job']['title'] ?? 'N/A' }}</strong></td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Department</td><td>{{ $application['job']['department_name'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Staff Type</td><td>{{ $application['job']['staff_type'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Job Type</td><td>{{ $application['job']['job_type'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Experience Level</td><td>{{ $application['job']['experience_level'] ?? 'N/A' }}</td></tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header py-2"><h6 class="mb-0">Professional Summary</h6></div>
                                            <div class="card-body">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td class="font-weight-bold text-muted" style="width:40%">Employment Status</td><td>{{ $application['professional']['employment_status'] ?? 'N/A' }}</td></tr>
                                                    <tr><td class="font-weight-bold text-muted">Years of Experience</td><td>{{ $application['professional']['experience_years'] ?? '0' }} years</td></tr>
                                                </table>
                                                @if(!empty($application['professional']['extra_curricular_activities']))
                                                    <hr class="my-2">
                                                    <small class="font-weight-bold text-muted">Extra Curricular Activities</small>
                                                    <p class="mb-0 mt-1">{{ $application['professional']['extra_curricular_activities'] }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ── Education Tab ── --}}
                            <div class="tab-pane fade" id="tab-education">
                                <div class="card">
                                    <div class="card-header py-2"><h6 class="mb-0">Educational Background</h6></div>
                                    <div class="card-body">
                                        @if(!empty($application['education']))
                                            <div class="table-responsive">
                                                <table class="table table-sm table-striped">
                                                    <thead class="thead-light">
                                                        <tr><th>#</th><th>Institution</th><th>Qualification</th><th>Field of Study</th><th>Year</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($application['education'] as $i => $edu)
                                                        <tr>
                                                            <td>{{ $i + 1 }}</td>
                                                            <td><strong>{{ $edu['institution'] ?? 'N/A' }}</strong></td>
                                                            <td>{{ $edu['degree'] ?? 'N/A' }}</td>
                                                            <td>{{ $edu['field_of_study'] ?? 'N/A' }}</td>
                                                            <td><span class="badge badge-info">{{ $edu['graduation_year'] ?? 'N/A' }}</span></td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <p class="text-muted mb-0">No education records provided.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- ── Experience Tab ── --}}
                            <div class="tab-pane fade" id="tab-experience">
                                <div class="card">
                                    <div class="card-header py-2"><h6 class="mb-0">Work Experience</h6></div>
                                    <div class="card-body">
                                        @if(!empty($application['work_experience']))
                                            <div class="table-responsive">
                                                <table class="table table-sm table-striped">
                                                    <thead class="thead-light">
                                                        <tr><th>#</th><th>Position</th><th>Organization</th><th>Period</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($application['work_experience'] as $i => $work)
                                                        <tr>
                                                            <td>{{ $i + 1 }}</td>
                                                            <td><strong>{{ $work['position'] ?? 'N/A' }}</strong></td>
                                                            <td>{{ $work['place'] ?? 'N/A' }}</td>
                                                            <td><small class="text-muted">{{ $work['date'] ?? 'N/A' }}</small></td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <p class="text-muted mb-0">No work experience records provided.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- ── Referees Tab ── --}}
                            <div class="tab-pane fade" id="tab-referees">
                                <div class="card">
                                    <div class="card-header py-2"><h6 class="mb-0">Referees</h6></div>
                                    <div class="card-body">
                                        @if(!empty($application['referees']))
                                            <div class="row">
                                                @foreach($application['referees'] as $i => $referee)
                                                <div class="col-md-6 mb-3">
                                                    <div class="card border">
                                                        <div class="card-body p-3">
                                                            <h6 class="mb-2"><i class="fas fa-user-tie text-primary mr-1"></i> Referee {{ $i + 1 }}</h6>
                                                            <table class="table table-sm table-borderless mb-0">
                                                                <tr><td class="font-weight-bold text-muted" style="width:30%">Name</td><td>{{ $referee['name'] ?? 'N/A' }}</td></tr>
                                                                <tr><td class="font-weight-bold text-muted">Address</td><td>{{ $referee['address'] ?? 'N/A' }}</td></tr>
                                                                @if(!empty($referee['phone']))
                                                                <tr><td class="font-weight-bold text-muted">Phone</td><td>{{ $referee['phone'] }}</td></tr>
                                                                @endif
                                                                @if(!empty($referee['email']))
                                                                <tr><td class="font-weight-bold text-muted">Email</td><td>{{ $referee['email'] }}</td></tr>
                                                                @endif
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-muted mb-0">No referees provided.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- ── Documents Tab ── --}}
                            <div class="tab-pane fade" id="tab-documents">
                                <div class="card">
                                    <div class="card-header py-2"><h6 class="mb-0">Uploaded Documents</h6></div>
                                    <div class="card-body">
                                        @if(!empty($application['documents']))
                                            <div class="row">
                                                @foreach($application['documents'] as $doc)
                                                @php
                                                    $ext = strtolower(pathinfo($doc['file_name'] ?? '', PATHINFO_EXTENSION));
                                                    $isImage = in_array($ext, ['jpg','jpeg','png','gif','bmp']);
                                                    $isPdf = $ext === 'pdf';
                                                    $iconClass = $isPdf ? 'fa-file-pdf text-danger' : ($isImage ? 'fa-file-image text-success' : 'fa-file text-primary');
                                                @endphp
                                                <div class="col-md-4 col-lg-3 mb-3">
                                                    <div class="card border h-100">
                                                        <div class="card-body p-3 text-center">
                                                            <i class="fas {{ $iconClass }} fa-3x mb-2"></i>
                                                            <h6 class="mb-1">{{ $doc['label'] ?? 'Document' }}</h6>
                                                            <small class="text-muted d-block mb-2" style="word-break:break-all;">{{ $doc['file_name'] ?? '' }}</small>
                                                            @if(!empty($doc['file_url']))
                                                                <a href="{{ $doc['file_url'] }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-external-link-alt"></i> View
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-muted mb-0">No documents uploaded.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Bootstrap tabs
    $('.nav-tabs a').on('click', function(e) {
        e.preventDefault();
        $(this).tab('show');
    });
});
</script>
