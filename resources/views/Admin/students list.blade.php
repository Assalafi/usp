@php
    use Illuminate\Support\Facades\DB;
    $lga = DB::table('students')->distinct()->orderBy('lga_origin', 'ASC')->get('lga_origin');
    $state = DB::table('students')->distinct()->orderBy('state_origin', 'ASC')->get('state_origin');
    $currentSession = DB::table('session')->where('status', '1')->value('title');
@endphp

<!-- Start Content-->
<div class="main-body">
    <div class="page-wrapper">
        <!-- [ Main Content ] start -->
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ $page }}</h5>
                    </div>
                    <div class="card-block">

                        <a href="#" class="btn btn-primary createAction" data-bs-toggle="modal"
                            data-bs-target="#createStudent"><i class="fas fa-plus"></i> {{ 'Add New' }}</a>
                        <button href="#" class="btn btn-dark uploadAction" data-bs-toggle="modal"
                            data-bs-target="#importStudent"><i class="fas fa-upload"></i> {{ 'Import' }}</button>
                        <button href="#" class="btn btn-secondary" data-bs-toggle="modal"
                            data-bs-target="#exportStudent"><i class="fas fa-download"></i> {{ 'Export' }}</button>
                        @include('Admin.face-search-modal', ['scope' => 'ug_students'])

                    </div>
                    <div class="card-block">
                        <form class="needs-validation" novalidate method="GET" action="#">
                            @csrf
                            <div class="row gx-2">
                                <div class="form-group col-md-2 facultyAction">
                                    <label for="facultyf">Faculty <span>*</span></label>
                                    <select class="form-control faculty" lang="f" name="faculty" id="facultyf" data-cascade="student-list">
                                        <option value="">Select Option</option>
                                        @foreach ($faculty as $roww)
                                            <option value="{{ $roww->code }}">{{ $roww->code }}:
                                                {{ $roww->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 departmentAction">
                                    <label for="departmentf">Department</label>
                                    <select class="form-control department" lang="f" id="departmentf" data-cascade="student-list"
                                        name="department">
                                        <option value="">All departments</option>
                                        @foreach (($cascadeDepartments ?? collect()) as $departmentOption)
                                            <option value="{{ $departmentOption->code }}" data-faculty="{{ $departmentOption->faculty }}">{{ $departmentOption->code }}: {{ $departmentOption->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 programAction">
                                    <label for="programf">Program</label>
                                    <select class="form-control" id="programf" lang="f" name="program">
                                        <option value="">All programmes</option>
                                        @foreach (($cascadePrograms ?? collect()) as $programOption)
                                            <option value="{{ $programOption->code }}" data-faculty="{{ $programOption->faculty }}" data-department="{{ $programOption->department }}">{{ $programOption->code }}: {{ $programOption->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-1 levelAction">
                                    <label for="level">Level</label>
                                    <select class="form-control" id="level" name="level">
                                        <option value="">Select Option</option>
                                        @for ($i = 1; $i <= 7; $i++)
                                            <option value="{{ $i * 100 }}">{{ $i * 100 }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="form-group col-md-1 sessionAction">
                                    <label for="session">Session</label>
                                    <select class="form-control" id="session" name="session_of_entry">
                                        <option value="">Select Option</option>
                                        @foreach ($sessions as $ses)
                                            <option value="{{ $ses->title }}">{{ $ses->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-1 genderAction">
                                    <label for="gender">Gender</label>
                                    <select class="form-control" id="gender" name="gender">
                                        <option value="">Select Option</option>
                                        <option value="M">MALE</option>
                                        <option value="F">FEMALE</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2 maritalAction">
                                    <label for="gender">Marital Status</label>
                                    <select class="form-control" id="marital_status" name="marital_status">
                                        <option value="">Select Option</option>
                                        <option value="SINGLE">SINGLE</option>
                                        <option value="MARRIED">MARRIED</option>
                                        <option value="DIVORCED">DIVORCED</option>
                                        <option value="WIDOWED">WIDOWED</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2 stateAction">
                                    <label for="state_origin">State</label>
                                    <select class="form-control" id="state_origin" name="state_origin">
                                        <option value="">Select Option</option>
                                        @foreach ($state as $stateee)
                                            <option value="{{ $stateee->state_origin }}">
                                                {{ $stateee->state_origin }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 lgaAction">
                                    <label for="lga_origin">LGA</label>
                                    <select class="form-control" id="lga_origin" name="lga_origin">
                                        <option value="">Select Option</option>
                                        @foreach ($lga as $statess)
                                            <option value="{{ $statess->lga_origin }}">{{ $statess->lga_origin }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 phoneAction">
                                    <label for="contact_phone">Phone Number</label>
                                    <input type="number" name="contact_phone" id="contact_phone" class="form-control">
                                </div>
                                <div class="form-group col-md-2 jambAction">
                                    <label for="jamb_no">JAMB Number</label>
                                    <input type="text" name="jamb_no" id="jamb_no" class="form-control">
                                </div>
                                <div class="form-group col-md-2 idAction">
                                    <label for="username">ID Number</label>
                                    <input type="text" name="username" id="username" class="form-control">
                                </div>
                                <div class="form-group col-md-2 profileStatusAction">
                                    <label for="profile_status">Profile update</label>
                                    <select class="form-control" id="profile_status" name="profile_status">
                                        <option value="">All</option>
                                        <option value="submitted" {{ request('profile_status') === 'submitted' ? 'selected' : '' }}>Submitted</option>
                                        <option value="draft" {{ request('profile_status') === 'draft' ? 'selected' : '' }}>Not submitted</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-1">
                                    <button type="submit" class="btn btn-info btn-filter"><i
                                            class="fas fa-search"></i> {{ 'Filter' }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-sm-12">
                <div class="card">
                    <div class="card-block">
                        <!-- [ Data table ] start -->
                        <div class="table-responsive">
                            <table id="export-table" class="display table nowrap table-striped table-hover"
                                style="width:100%">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ 'Student ID' }}</th>
                                        <th>{{ 'Name' }}</th>
                                        <th>{{ 'Faculty' }}</th>
                                        {{-- <th>{{ ('Department') }}</th> --}}
                                        <th>{{ 'Program' }}</th>
                                        <th>{{ 'Level' }}</th>
                                        <th>{{ 'Profile update' }}</th>
                                        <th>{{ 'Gender' }}</th>
                                        <th>{{ 'Action' }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $sn = $data->firstItem() ?? 1;
                                    @endphp
                                    @foreach ($data as $row)
                                        @php
                                            $facultyRow = $faculty->firstWhere('code', $row->faculty);
                                            $facultyTitle = $facultyRow ? $facultyRow->title : 'N/A';
                                            $departmentTitle = DB::table('department')->where('code', $row->department)->value('title') ?? 'N/A';
                                            $programTitle = DB::table('program')->where('code', $row->program)->value('title') ?? 'N/A';
                                        @endphp
                                        <tr>
                                            <td>{{ $sn++ }}</td>
                                            <td>
                                                <a href="#">
                                                    @if ($row->username)
                                                        {{ $row->username }}
                                                    @else
                                                        {{ $row->jamb_no }}
                                                    @endif

                                                </a>
                                            </td>
                                            <td>{{ $row->fullname }}</td>
                                            <td>{{ $facultyTitle }}
                                            </td>
                                            {{-- <td>{{ $row -> department }}</td> --}}
                                            <td>{{ $programTitle }}
                                            </td>
                                            <td>{{ $row->level }}</td>
                                            <td>
                                                @if (($row->profile_status ?? 'draft') === 'submitted' && !empty($row->profile_submitted_at) && (string) ($row->profile_submission_session ?? '') === (string) ($currentSession ?? '') && (string) ($row->profile_level_session ?? '') === (string) ($currentSession ?? ''))
                                                    <span class="badge bg-success" title="{{ $row->profile_submitted_at ? \Carbon\Carbon::parse($row->profile_submitted_at)->format('d M Y, h:i A') : 'Submitted' }}"><i class="fas fa-check-circle"></i> Submitted</span>
                                                @else
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Not submitted</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php $gender = strtoupper(trim((string) ($row->gender ?? ''))); @endphp
                                                @if (in_array($gender, ['M', 'MALE'], true))
                                                    Male
                                                @elseif (in_array($gender, ['F', 'FEMALE'], true))
                                                    Female
                                                @else
                                                    {{ $row->gender ?: 'Not provided' }}
                                                @endif
                                            </td>
                                            <td>
                                                <a href="/student details/{{ $row->id }}"
                                                    class="btn btn-icon btn-success btn-sm viewAction">
                                                    <i class="fas fa-eye"></i>
                                                </a>

                                                <a href="{{ route('admin.student.results', ['id' => $row->id]) }}"
                                                    target="_blank" rel="noopener" class="btn btn-icon btn-info btn-sm"
                                                    title="View approved results">
                                                    <i class="fas fa-chart-line"></i>
                                                </a>

                                                <a href="#" class="btn btn-icon btn-primary btn-sm updateAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#updateStudent{{ $row->id }}">
                                                    <i class="far fa-edit"></i>
                                                </a>

                                                <a href="/id card/{{ $row->id }}"
                                                    class="btn btn-icon btn-warning btn-sm idcardAction">
                                                    <i class="fas fa-address-card"></i>
                                                </a>

                                                <a href="/student details pdf/{{ $row->id }}"
                                                    class="btn btn-icon btn-secondary btn-sm getpdfAction">
                                                    <i class="fas fa-print"></i>
                                                </a>

                                                <button class="btn btn-icon btn-info btn-sm passwordAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#updatePassword{{ $row->id }}">
                                                    <i class="fas fa-key"></i>
                                                </button>

                                                <button class="btn btn-icon btn-light btn-sm passwordAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#electionStudent{{ $row->id }}">
                                                    <i
                                                        class="fas fa-thumbs-{{ $row->vflag == '0' ? 'up' : 'down' }}"></i>
                                                </button>

                                                <button class="btn btn-icon btn-warning btn-sm statusAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#status{{ $row->id }}">
                                                    <i class="fas fa-times"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn btn-icon btn-danger btn-sm deleteAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#repeatStudent{{ $row->id }}">
                                                    <i class="fas fa-repeat"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn btn-icon btn-danger btn-sm deleteAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteStudent{{ $row->id }}">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Show modal content -->
                                        <div id="updateStudent{{ $row->id }}" class="modal fade" tabindex="-1"
                                            role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Update Student</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card">
                                                        <form class="form-group" action="update-student"
                                                            method="POST" enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="page" value="return">
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->user_id }}">
                                                                {{-- <div class="form-group">
                                                                <label for="jamb_no">Jamb</label>
                                                                <input type="text" name="jamb_no" id="jamb_no" class="form-control" value="{{ $row->jamb_no }}">
                                                            </div> --}}
                                                                <div class="form-group">
                                                                    <label for="surname">Surname</label>
                                                                    <input type="text" name="surname"
                                                                        id="surname" class="form-control"
                                                                        value="{{ $row->last_name }}" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="first_name">First Name</label>
                                                                    <input type="text" name="first_name"
                                                                        id="first_name" class="form-control"
                                                                        value="{{ $row->first_name }}" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="middle_name">Other Name</label>
                                                                    <input type="text" name="middle_name"
                                                                        id="middle_name" class="form-control"
                                                                        value="{{ $row->other_name }}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="gender">Gender</label>
                                                                    <select class="form-control" id="gender"
                                                                        name="gender" required>
                                                                        <option value="{{ $row->gender }}">Select
                                                                            Option</option>
                                                                        <option value="F">Female</option>
                                                                        <option value="M">Male</option>
                                                                    </select>
                                                                </div>
                                                                {{-- Phone (contact_phone) --}}
                                                                <div class="form-group">
                                                                    <label for="contact_phone">Phone</label>
                                                                    <input type="number" name="contact_phone"
                                                                        id="contact_phone" class="form-control"
                                                                        value="{{ $row->contact_phone }}">
                                                                </div>
                                                                {{-- Next of kin (kin_name) --}}
                                                                <div class="form-group">
                                                                    <label for="kin_name">Naxt of Kin Name</label>
                                                                    <input type="text" name="kin_name"
                                                                        id="kin_name" class="form-control"
                                                                        value="{{ $row->kin_name }}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="kin_phone">Naxt of Kin Phone</label>
                                                                    <input type="number" name="kin_phone"
                                                                        id="kin_phone" class="form-control"
                                                                        value="{{ $row->kin_phone }}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="level">Current Level</label>
                                                                    <select class="form-control" id="level"
                                                                        name="level" required>
                                                                        <option value="{{ $row->level }}">Selected:
                                                                            {{ $row->level }}</option>
                                                                        <option value="100">100</option>
                                                                        <option value="200">200</option>
                                                                        <option value="300">300</option>
                                                                        <option value="400">400</option>
                                                                        <option value="500">500</option>
                                                                        <option value="600">600</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="level_of_entry">Entry Level</label>
                                                                    <select class="form-control" id="level_of_entry"
                                                                        name="level_of_entry" required>
                                                                        <option value="{{ $row->level_of_entry }}">
                                                                            Selected: {{ $row->level_of_entry }}
                                                                        </option>
                                                                        <option value="100">100</option>
                                                                        <option value="200">200</option>
                                                                        <option value="300">300</option>
                                                                        <option value="400">400</option>
                                                                        <option value="500">500</option>
                                                                        <option value="600">600</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="mode_of_entry">Mode of Entry</label>
                                                                    <select class="form-control" id="mode_of_entry"
                                                                        name="mode_of_entry" required>
                                                                        <option value="{{ $row->mode_of_entry }}">
                                                                            Selected: {{ $row->mode_of_entry }}
                                                                        </option>
                                                                        <option value="UTME">UTME</option>
                                                                        <option value="DE">DE</option>
                                                                        <option value="TRANSFER">TRANSFER</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="country">Country</label>
                                                                    <input type="text" class="form-control" id="country"
                                                                        name="country" placeholder="Country"
                                                                        value="{{ $row->country }}" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="state_origin">State of Origin</label>
                                                                    <input type="text" class="form-control" id="state_origin"
                                                                        name="state_origin" placeholder="State of Origin"
                                                                        value="{{ $row->state_origin }}" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="lga_origin">LGA of Origin</label>
                                                                    <input type="text" class="form-control" id="lga_origin"
                                                                        name="lga_origin" placeholder="LGA of Origin"
                                                                        value="{{ $row->lga_origin }}" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="facultyp{{ $row->id }}">Faculty</label>
                                                                    <select class="form-control faculty" id="facultyp{{ $row->id }}" name="faculty" lang="p{{ $row->id }}" required>
                                                                        <option value="">Select Faculty</option>
                                                                        @foreach ($faculty as $fac)
                                                                            <option value="{{ $fac->code }}" {{ $fac->code == $row->faculty ? 'selected' : '' }}>{{ $fac->code }}: {{ $fac->title }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="departmentp{{ $row->id }}">Department</label>
                                                                    <select class="form-control department" id="departmentp{{ $row->id }}" name="department" lang="p{{ $row->id }}" required>
                                                                        <option value="">Select Department</option>
                                                                        @if ($row->department)
                                                                            <option value="{{ $row->department }}" selected>{{ $row->department }}: {{ $departmentTitle }}</option>
                                                                        @endif
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="programp{{ $row->id }}">Program</label>
                                                                    <select class="form-control program" id="programp{{ $row->id }}" name="program" lang="p{{ $row->id }}" required>
                                                                        <option value="">Select Program</option>
                                                                        @if ($row->program)
                                                                            <option value="{{ $row->program }}" selected>{{ $row->program }}: {{ $programTitle }}</option>
                                                                        @endif
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="issue_date">ID Card Issue Date</label>
                                                                    <input type="date" class="form-control" id="issue_date"
                                                                        name="issue_date" placeholder="ID Card Issue Date"
                                                                        value="{{ $row->issue_date }}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="expire_date">ID Card Expire Date</label>
                                                                    <input type="date" class="form-control" id="expire_date"
                                                                        name="expire_date" placeholder="ID Card Expire Date"
                                                                        value="{{ $row->expire_date }}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="passport_pic">Passport</label>
                                                                    <input type="file" name="passport_pic"
                                                                        id="passport_pic" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="passport_sign">Signature</label>
                                                                    <input type="file" name="passport_sign"
                                                                        id="passport_sign" class="form-control">
                                                                </div>
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">Close</button>
                                                                <button type="submit"
                                                                    class="btn btn-success">Update</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="updatePassword{{ $row->id }}" class="modal fade"
                                            tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
                                            aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Change Password</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card">
                                                        <form class="form-group" action="/update password"
                                                            method="POST" enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->user_id }}">
                                                                <div class="form-group">
                                                                    <label for="p1">New Password</label>
                                                                    <input type="text" name="p1"
                                                                        id="p1" class="form-control" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="p2">Comfirm Password</label>
                                                                    <input type="text" name="p2"
                                                                        id="p2" class="form-control" required>
                                                                </div>
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">Close</button>
                                                                <button type="submit"
                                                                    class="btn btn-success">Change</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="electionStudent{{ $row->id }}" class="modal fade"
                                            tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
                                            aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Warning...</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card">
                                                        <div class="card-body">
                                                            COMFIRM ELECTION ACTION
                                                        </div>
                                                        <form class="form-group" action="election-student"
                                                            method="POST" enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->user_id }}">
                                                                <input type="hidden" name="vflag"
                                                                    value="{{ $row->vflag == '0' ? '1' : '0' }}">
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">Close</button>
                                                                <button type="submit" class="btn btn-danger">Yes,
                                                                    Confirm</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="repeatStudent{{ $row->id }}" class="modal fade" tabindex="-1"
                                            role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Warning...</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card">
                                                        <div class="card-body">
                                                            COMFIRM RESET ACTION
                                                        </div>
                                                        <form class="form-group" action="reset-student"
                                                            method="POST" enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->id }}">
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">Close</button>
                                                                <button type="submit"
                                                                    class="btn btn-danger">Reset</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="deleteStudent{{ $row->id }}" class="modal fade" tabindex="-1"
                                            role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Warning...</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card">
                                                        <div class="card-body">
                                                            COMFIRM DELETE ACTION
                                                        </div>
                                                        <form class="form-group" action="delete-student"
                                                            method="POST" enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->id }}">
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">Close</button>
                                                                <button type="submit"
                                                                    class="btn btn-danger">Delete</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="status{{ $row->id }}" class="modal fade" tabindex="-1"
                                            role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Warning...</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card">
                                                        <form class="form-group" action="suspension" method="POST"
                                                            enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->id }}">
                                                                <div class="form-group">
                                                                    <label for="school_status">Status</label>
                                                                    <select class="form-control" id="school_status"
                                                                        name="school_status">
                                                                        <option value="">Select Option</option>
                                                                        <option value="SUSPENSION">SUSPENSION</option>
                                                                        <option value="EXPEL">EXPEL</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label for="">If status is Suspension
                                                                        select Semester.</label>
                                                                    <label
                                                                        for="school_status_semester">Semester</label>
                                                                    <select class="form-control"
                                                                        id="school_status_semester"
                                                                        name="school_status_semester">
                                                                        <option value="1">Select Option</option>
                                                                        <option value="1">1 Semester</option>
                                                                        <option value="2">2 Semesters</option>
                                                                    </select>
                                                                </div>
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">Close</button>
                                                                <button type="button"
                                                                    class="btn btn-danger">Yes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <!-- [ Data table ] end -->

                        <!-- Pagination and Results Info -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center">
                                    <span class="text-muted">
                                        Showing {{ $data->firstItem() ?? 0 }} to {{ $data->lastItem() ?? 0 }}
                                        of {{ $data->total() ?? 0 }} results
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-end">
                                    {{ $data->links('pagination::bootstrap-4') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- [ Main Content ] end -->
    </div>
</div>
<!-- End Content-->
<!-- Show modal content -->
<div id="importStudent" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Upload New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">
                <div class="card-body">
                    <a href="{{ url('uploads/New Student Upload.xlsx') }}" download="New Student Upload.xlsx"><i
                            class="fas fa-download"></i> Download Template</a>
                </div>

                <form class="form-group" action="upload-student" method="POST" enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <input type="hidden" name="upload_type" value="old">
                        <div class="form-group">
                            <label for="faculty1">Faculty</label>
                            <select class="form-control faculty" id="faculty1" name="faculty" lang="1"
                                required>
                                <option value="">Select Option</option>
                                @foreach ($faculty as $row)
                                    <option value="{{ $row->code }}">{{ $row->code }}: {{ $row->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="department1">Department</label>
                            <select class="form-control department" id="department1" name="department"
                                lang="1" required>
                                <option value="">Select Faculty First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="program1">Program</label>
                            <select class="form-control" id="program1" name="program" lang="1" required>
                                <option value="">Select Department First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="file"></label>
                            <input type="file" name="file" id="file" accept=".xlsx, .xls"
                                class="form-control">
                        </div>
                        <!-- Details View End -->
                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Upload</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- Show modal content -->
<div id="exportStudent" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Export Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">

                <div class="card-block">
                    <form class="needs-validation" novalidate method="GET" action="/export-users">
                        @csrf
                        <div class="row gx-2">
                            <div class="form-group col-12 col-md-6 facultyAction">
                                <label for="facultyff">Faculty <span>*</span></label>
                                <select class="form-control faculty" lang="ff" name="faculty" id="facultyff">
                                    <option value="">Select Option</option>
                                    @foreach ($faculty as $roww)
                                        <option value="{{ $roww->code }}">{{ $roww->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 departmentAction">
                                <label for="departmentff">Department</label>
                                <select class="form-control department" lang="ff" id="departmentff"
                                    name="department">
                                    <option value="">Select Faculty First</option>
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 programAction">
                                <label for="programff">Program</label>
                                <select class="form-control" id="programff" lang="ff" name="program">
                                    <option value="">Select Department First</option>
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 levelAction">
                                <label for="level">Level</label>
                                <select class="form-control" id="level" name="level">
                                    <option value="">Select Option</option>
                                    @for ($i = 1; $i <= 7; $i++)
                                        <option value="{{ $i * 100 }}">{{ $i * 100 }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 sessionAction">
                                <label for="session">Session</label>
                                <select class="form-control" id="session" name="session_of_entry">
                                    <option value="">Select Option</option>
                                    @foreach ($sessions as $ses)
                                        <option value="{{ $ses->title }}">{{ $ses->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 genderAction">
                                <label for="gender">Gender</label>
                                <select class="form-control" id="gender" name="gender">
                                    <option value="">Select Option</option>
                                    <option value="M">MALE</option>
                                    <option value="F">FEMALE</option>
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 maritalAction">
                                <label for="gender">Marital Status</label>
                                <select class="form-control" id="marital_status" name="marital_status">
                                    <option value="">Select Option</option>
                                    <option value="SINGLE">SINGLE</option>
                                    <option value="MARRIED">MARRIED</option>
                                    <option value="DIVORCED">DIVORCED</option>
                                    <option value="WIDOWED">WIDOWED</option>
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 stateAction">
                                <label for="state_origin">State</label>
                                <select class="form-control" id="state_origin" name="state_origin">
                                    <option value="">Select Option</option>
                                    @foreach ($state as $states)
                                        <option value="{{ $states->state_origin }}">{{ $states->state_origin }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 lgaAction">
                                <label for="lga_origin">LGA</label>
                                <select class="form-control" id="lga_origin" name="lga_origin">
                                    <option value="">Select Option</option>
                                    @foreach ($lga as $statee)
                                        <option value="{{ $statee->lga_origin }}">{{ $statee->lga_origin }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-6 phoneAction">
                                <label for="contact_phone">Phone Number</label>
                                <input type="number" name="contact_phone" id="contact_phone" class="form-control">
                            </div>
                            <div class="form-group col-12 col-md-6 jambAction">
                                <label for="jamb_no">JAMB Number</label>
                                <input type="text" name="jamb_no" id="jamb_no" class="form-control">
                            </div>
                            <div class="form-group col-12 col-md-6 idAction">
                                <label for="username">ID Number</label>
                                <input type="text" name="username" id="username" class="form-control">
                            </div>
                            <div class="form-group col-md-12">
                                <label class="small font-weight-bold d-flex justify-content-between align-items-center">
                                    <span><i class="fas fa-list-check mr-1"></i> Columns to Export</span>
                                    <span>
                                        <button type="button" class="btn btn-outline-primary btn-xs btn-sm" id="selectAllCols"><i class="fas fa-check-double"></i> Select All</button>
                                        <button type="button" class="btn btn-outline-secondary btn-xs btn-sm" id="clearAllCols"><i class="fas fa-times"></i> Clear</button>
                                    </span>
                                </label>
                                <div class="export-column-scroll border rounded p-2" style="max-height:260px; overflow-y:auto; background:#fafafa;">
                                    <div class="export-column-list" id="exportColumnsList" aria-label="Select and order student export columns">
                                        @foreach ($exportColumns as $colKey => $colLabel)
                                            <div class="export-column-item" data-export-column-item>
                                                <span class="column-order-badge" aria-hidden="true"></span>
                                                <label class="export-column-choice mb-0">
                                                    <input type="checkbox" class="export-column" name="columns[]" value="{{ $colKey }}" checked>
                                                    <span>{{ $colLabel }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2">All columns are selected by default. To choose a custom order, clear the selection, then check columns one by one; the numbers show how they will appear in the spreadsheet.</small>
                                <div id="exportColumnsError" class="text-danger small mt-1" role="alert" hidden>Select at least one column to export.</div>
                            </div>
                            <div class="form-group col-md-12">
                                <button type="submit" class="btn btn-info btn-filter"><i
                                        class="fas fa-download"></i> {{ 'Export' }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Show modal content -->
<div id="createStudent" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Create New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">
                <form class="form-group" action="create-student" method="POST" enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <div class="form-group">
                            <label for="jamb_no">Jamb NO</label>
                            <input type="text" name="jamb_no" id="jamb_no" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="surname">Surname</label>
                            <input type="text" name="surname" id="surname" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input type="text" name="first_name" id="first_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="middle_name">Other Name</label>
                            <input type="text" name="middle_name" id="middle_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select class="form-control" id="gender" name="gender" required>
                                <option value="">Select Option</option>
                                <option value="F">Female</option>
                                <option value="M">Male</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="program">Program</label>
                            <select class="form-control" id="program" name="program" required>
                                <option value="">Select Option</option>
                                <option value="Computer Engineering">Computer Engineering</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="mode_of_entry">Mode of Entry</label>
                            <select class="form-control" id="mode_of_entry" name="mode_of_entry" required>
                                <option value="">Select Option</option>
                                <option value="UTME">UTME</option>
                                <option value="DE">DE</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="level_of_entry">Level of Entry</label>
                            <select class="form-control" id="level_of_entry" name="level_of_entry" required>
                                <option value="">Select Option</option>
                                <option value="100">100</option>
                                <option value="200">200</option>
                                <option value="300">300</option>
                                <option value="400">400</option>
                                <option value="500">500</option>
                                <option value="600">600</option>
                            </select>
                        </div>
                        <!-- Details View End -->
                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Keep student export column selection consistent with the staff export picker.
(function() {
    var list = document.getElementById('exportColumnsList');
    if (!list) return;

    list.style.display = 'grid';
    function setExportColumnGrid() {
        list.style.gridTemplateColumns = window.matchMedia('(max-width: 575px)').matches
            ? 'minmax(0, 1fr)'
            : 'repeat(2, minmax(0, 1fr))';
    }
    setExportColumnGrid();
    window.addEventListener('resize', setExportColumnGrid);
    list.style.gap = '6px';

    var items = Array.from(list.querySelectorAll('[data-export-column-item]'));
    var defaultOrder = items.map(function(item) {
        return item.querySelector('.export-column').value;
    });

    items.forEach(function(item) {
        item.style.display = 'grid';
        item.style.gridTemplateColumns = '28px minmax(0, 1fr)';
        item.style.alignItems = 'center';
        item.style.gap = '5px';
        item.style.padding = '6px 7px';
        item.style.border = '1px solid #e2e8f0';
        item.style.borderRadius = '7px';
        item.style.background = '#fff';
    });

    list.querySelectorAll('.column-order-badge').forEach(function(badge) {
        badge.style.display = 'inline-flex';
        badge.style.width = '23px';
        badge.style.height = '23px';
        badge.style.alignItems = 'center';
        badge.style.justifyContent = 'center';
        badge.style.borderRadius = '50%';
        badge.style.background = '#eaf2f9';
        badge.style.color = '#48627b';
        badge.style.fontSize = '11px';
        badge.style.fontWeight = '700';
    });

    list.querySelectorAll('.export-column-choice').forEach(function(label) {
        label.style.display = 'flex';
        label.style.alignItems = 'center';
        label.style.gap = '7px';
        label.style.cursor = 'pointer';
        label.style.minWidth = '0';
        label.style.fontSize = '12px';
    });

    list.querySelectorAll('.export-column-choice span').forEach(function(label) {
        label.style.overflow = 'hidden';
        label.style.textOverflow = 'ellipsis';
        label.style.whiteSpace = 'nowrap';
    });

    var checkedOrder = items.map(function(item) {
        return item.querySelector('.export-column');
    }).filter(function(input) {
        return input && input.checked;
    }).map(function(input) {
        return input.value;
    });

    function refreshOrder() {
        var selectedItems = checkedOrder.map(function(value) {
            return items.find(function(item) {
                return item.querySelector('.export-column').value === value;
            });
        }).filter(Boolean);
        var unselectedItems = items.filter(function(item) {
            return !item.querySelector('.export-column').checked;
        });

        selectedItems.concat(unselectedItems).forEach(function(item) {
            list.appendChild(item);
        });
        items = Array.from(list.querySelectorAll('[data-export-column-item]'));

        items.forEach(function(item) {
            var input = item.querySelector('.export-column');
            var badge = item.querySelector('.column-order-badge');
            var position = checkedOrder.indexOf(input.value);
            badge.textContent = position >= 0 ? String(position + 1) : '-';
            badge.setAttribute('aria-label', position >= 0 ? 'Export column position ' + (position + 1) : 'Not selected');
            item.style.opacity = input.checked ? '1' : '.62';
        });
    }

    items.forEach(function(item) {
        item.querySelector('.export-column').addEventListener('change', function() {
            checkedOrder = checkedOrder.filter(function(value) {
                return value !== this.value;
            }, this);
            if (this.checked) checkedOrder.push(this.value);
            refreshOrder();

            var error = document.getElementById('exportColumnsError');
            if (error) error.hidden = true;
        });
    });

    refreshOrder();

    document.getElementById('selectAllCols').addEventListener('click', function() {
        items.forEach(function(item) {
            item.querySelector('.export-column').checked = true;
        });
        checkedOrder = defaultOrder.slice();
        refreshOrder();
        document.getElementById('exportColumnsError').hidden = true;
    });

    document.getElementById('clearAllCols').addEventListener('click', function() {
        items.forEach(function(item) {
            item.querySelector('.export-column').checked = false;
        });
        checkedOrder = [];
        refreshOrder();
    });

    var exportForm = list.closest('form');
    if (exportForm) {
        exportForm.addEventListener('submit', function(event) {
            if (!list.querySelector('.export-column:checked')) {
                event.preventDefault();
                document.getElementById('exportColumnsError').hidden = false;
            }
        });
    }
})();
</script>
