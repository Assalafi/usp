@php
    use Illuminate\Support\Facades\DB;
    $protocol =
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443
            ? 'https://'
            : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $requestUri = $_SERVER['REQUEST_URI'];
    //$fullUrl = $protocol . $host . $requestUri;
    // Parse the query string from the request URI
    $queryString = parse_url($requestUri, PHP_URL_QUERY);

    // Store the key-value pairs in an associative array
    parse_str($queryString, $queryParams);
    $requestUri = $queryString;
@endphp
<!-- Start Content-->
<div class="main-body">
    <div class="page-wrapper">
        <!-- [ Main Content ] start -->
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Staff List</h5>
                    </div>
                    <div class="card-block">
                        <a href="#" class="btn btn-primary createAction" data-bs-toggle="modal"
                            data-bs-target="#createStudent"><i class="fas fa-plus"></i> {{ 'Add New' }}</a>
                        <button href="#" class="btn btn-dark uploadAction" data-bs-toggle="modal"
                            data-bs-target="#importStudent"><i class="fas fa-upload"></i> {{ 'Import' }}</button>
                        {{-- for degree import --}}
                        <button href="#" class="btn btn-dark uploadAction" data-bs-toggle="modal"
                            data-bs-target="#importDegree"><i class="fas fa-upload"></i> {{ 'Import Degree' }}</button>
                        <button href="#" class="btn btn-success" onclick="$('#exportModal').modal('show')"><i class="fas fa-download"></i> {{ 'Export' }}</button>
                        @include('Admin.face-search-modal', ['scope' => 'ug_staff'])
                        <button href="#" class="btn btn-danger deleteAction" style="float: right;"
                            data-bs-toggle="modal" data-bs-target="#reset"><i class="fas fa-reset"></i>
                            {{ 'Reset' }}</button>
                    </div>
                    <div class="card-block">
                        <form class="needs-validation" novalidate method="GET" action="#">
                            @csrf
                            <div class="row gx-2">
                                <div class="form-group col-md-2 idAction">
                                    <label for="username">SP NO.</label>
                                    <input type="text" name="username" id="username" class="form-control">
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="staff_category" class="form-label">Staff Category</label>
                                    <select name="staff_category" id="staff_category" class="form-control sp-select2" data-placeholder="Select Option">
                                        <option value="">Select Option</option>
                                        <option value="TEACHING STAFF">TEACHING STAFF</option>
                                        <option value="NON TEACHING STAFF">NON TEACHING STAFF</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2 departmentAction">
                                    <label for="facultystaffFilter">Faculty</label>
                                    <select class="form-control faculty sp-select2" id="facultystaffFilter" name="faculty"
                                        lang="staffFilter" data-placeholder="Select Option">
                                        <option value="">Select Option</option>
                                        @foreach ($faculty as $row)
                                            <option value="{{ $row->code }}">{{ $row->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 departmentAction">
                                    <label for="departmentstaffFilter">Department</label>
                                    <select class="form-control department sp-select2" id="departmentstaffFilter"
                                        name="department" lang="staffFilter" data-placeholder="Select Faculty First">
                                        <option value="">Select Faculty First</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2 departmentAction">
                                    <label for="programstaffFilter">Program</label>
                                    <select class="form-control sp-select2" id="programstaffFilter" name="program"
                                        lang="staffFilter" data-placeholder="Select Department First">
                                        <option value="">Select Department First</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2 departmentAction">
                                    <label for="unit">Department/Unit</label>
                                    <select class="form-control sp-select2" lang="f" name="unit_id" id="unit" data-placeholder="Select Option">
                                        <option value="">Select Option</option>
                                        @foreach ($unit as $roww)
                                            <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 levelAction">
                                    <label for="current_rank">Designation</label>
                                    <select class="form-control sp-select2" lang="f" name="designation_id" id="current_rank" data-placeholder="Select Option">
                                        <option value="">Select Option</option>
                                        @foreach ($designation as $roww)
                                            <option value="{{ $roww->id }}">{{ $roww->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-2 phoneAction">
                                    <label for="phone">Phone Number</label>
                                    <input type="text" name="phone" id="phone" class="form-control">
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                                    <input type="date" name="date_of_birth" id="date_of_birth" class="form-control">
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="state" class="form-label">State of Origin</label>
                                    <select name="state" id="state-filter" class="form-control sp-select2" data-placeholder="All">
                                        <option value="">All</option>
                                        <option value="Abia">Abia</option><option value="Adamawa">Adamawa</option><option value="Akwa Ibom">Akwa Ibom</option><option value="Anambra">Anambra</option>
                                        <option value="Bauchi">Bauchi</option><option value="Bayelsa">Bayelsa</option><option value="Benue">Benue</option><option value="Borno">Borno</option>
                                        <option value="Cross River">Cross River</option><option value="Delta">Delta</option><option value="Ebonyi">Ebonyi</option><option value="Edo">Edo</option>
                                        <option value="Ekiti">Ekiti</option><option value="Enugu">Enugu</option><option value="FCT">FCT</option><option value="Gombe">Gombe</option>
                                        <option value="Imo">Imo</option><option value="Jigawa">Jigawa</option><option value="Kaduna">Kaduna</option><option value="Kano">Kano</option>
                                        <option value="Katsina">Katsina</option><option value="Kebbi">Kebbi</option><option value="Kogi">Kogi</option><option value="Kwara">Kwara</option>
                                        <option value="Lagos">Lagos</option><option value="Nasarawa">Nasarawa</option><option value="Niger">Niger</option><option value="Ogun">Ogun</option>
                                        <option value="Ondo">Ondo</option><option value="Osun">Osun</option><option value="Oyo">Oyo</option><option value="Plateau">Plateau</option>
                                        <option value="Rivers">Rivers</option><option value="Sokoto">Sokoto</option><option value="Taraba">Taraba</option><option value="Yobe">Yobe</option>
                                        <option value="Zamfara">Zamfara</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="lga" class="form-label">LGA of Origin</label>
                                    <select name="lga" id="lga-filter" class="form-control sp-select2" data-placeholder="All">
                                        <option value="">All</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="appointment" class="form-label">Appointment</label>
                                    <select name="appointment" id="appointment" class="form-control sp-select2" data-placeholder="Select Option">
                                        <option value="">Select Option</option>
                                        @foreach ($appointment as $roww)
                                            <option value="{{ $roww->appointment }}">{{ $roww->appointment }}</option>
                                        @endforeach
                                        @if (!$appointment->contains(function ($roww) { return strtoupper(trim((string) ($roww->appointment ?? ''))) === 'NELFUND OFFICER'; }))
                                            <option value="NELFUND OFFICER">NELFUND Officer</option>
                                        @endif
                                        @if (!$appointment->contains(function ($roww) { return strtoupper(trim((string) ($roww->appointment ?? ''))) === 'BURSARY OFFICER'; }))
                                            <option value="BURSARY OFFICER">Bursary Officer</option>
                                        @endif
                                        @if (!$appointment->contains(function ($roww) { return strtoupper(trim((string) ($roww->appointment ?? ''))) === 'MIS SUPPORT'; }))
                                            <option value="MIS SUPPORT">MIS Support</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="profile_status" class="form-label">Profile Status</label>
                                    <select name="profile_status" id="profile_status" class="form-control sp-select2" data-placeholder="All">
                                        <option value="">All</option>
                                        <option value="Incomplete">Incomplete</option>
                                        <option value="Submitted">Submitted</option>
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <button type="submit" class="btn btn-info btn-filter"><i class="fas fa-search"></i>
                                        {{ 'Filter' }}</button>
                                    <button type="button" class="btn btn-warning btn-clear" onclick="window.location.href='/staff'"><i class="fas fa-times"></i>
                                        {{ 'Clear' }}</button>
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
                                        <th>{{ 'SP No.' }}</th>
                                        <th>{{ 'Name' }}</th>
                                        <th>{{ 'Dept/Unit' }}</th>
                                        <th>{{ 'Designation' }}</th>
                                        <th>{{ 'Phone' }}</th>
                                        <th>{{ 'Degree' }}</th>
                                        <th>{{ 'Action' }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $sn = 1;
                                    @endphp
                                    @foreach ($data->items() as $row)
                                    @php
                                        $unitName = '';
                                        if (!empty($row->unit_id)) {
                                            $unitName = DB::table('units')->where('id', $row->unit_id)->value('name') ?? '';
                                        } elseif (!empty($row->unit)) {
                                            $unitName = $row->unit;
                                        }
                                        $designationName = '';
                                        if (!empty($row->designation_id)) {
                                            $designationName = DB::table('designations')->where('id', $row->designation_id)->value('name') ?? '';
                                        } elseif (!empty($row->current_rank)) {
                                            $designationName = $row->current_rank;
                                        }
                                    @endphp
                                        <tr>
                                            <td>{{ $sn++ }}</td>
                                            <td>{{ $row->username }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $unitName }}</td>
                                            <td>{{ $designationName }}</td>
                                            <td>{{ $row->phone }}</td>
                                            <td>{{ $row->degree ? 'Yes' : 'No' }}</td>
                                            <td>
                                                <a href="/staff-record/{{ $row->id }}"
                                                    class="btn btn-icon btn-secondary btn-sm updateAction">
                                                    <i class="far fa-eye"></i>
                                                </a>

                                                <a href="/staff-record-update/{{ $row->id }}"
                                                    class="btn btn-icon btn-primary btn-sm updateAction">
                                                    <i class="far fa-edit"></i>
                                                </a>

                                                <a href="/staff id card/{{ $row->id }}"
                                                    class="btn btn-icon btn-info btn-sm updateAction" target="_blank"
                                                    title="Generate staff ID card">
                                                    <i class="fas fa-id-card"></i>
                                                </a>

                                                <button type="button"
                                                    class="btn btn-icon btn-danger btn-sm deleteAction"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#delete{{ $row->id }}">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <div id="delete{{ $row->id }}" class="modal fade" tabindex="-1"
                                            role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Warning...</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal" aria-label="Close"><span
                                                                aria-hidden="true">&times;</span></button>
                                                    </div>
                                                    <div class="card text-center">
                                                        <div class="card-body">
                                                            <h4>Are You Sure</h4>
                                                        </div>
                                                        <form class="form-group" action="delete {{ $page }}"
                                                            method="POST" enctype="multipart/form-data">
                                                            <div class="card-body">
                                                                <!-- Details View Start -->
                                                                @csrf
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->user_id }}">
                                                                <!-- Details View End -->
                                                                <button type="button" class="btn btn-info"
                                                                    data-bs-dismiss="modal">No</button>
                                                                <button type="submit"
                                                                    class="btn btn-danger">Yes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Show modal content -->
                                        <div id="updateStudent{{ $row->id }}" class="modal fade" tabindex="-1"
                                            role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-sm" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Update</h5>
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
                                                                <input type="hidden" name="id"
                                                                    value="{{ $row->id }}">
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
                                    {{ $data->appends(request()->query())->links('pagination::bootstrap-4') }}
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
                <h5 class="modal-title" id="myModalLabel">Upload</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">
                <div class="card-body">
                    <a href="/staff/download-template"><i class="fas fa-download"></i> Download Template</a>
                </div>

                <form class="form-group" action="upload {{ $page }}" method="POST"
                    enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <input type="hidden" name="upload_type" value="new">
                        <div class="form-group">
                            <label for="faculty1">Faculty</label>
                            <select class="form-control faculty" id="faculty1" name="faculty" lang="1"
                                >
                                <option value="">Select Option</option>
                                @foreach ($faculty as $row)
                                    <option value="{{ $row->code }}">{{ $row->title }}</option>
                                @endforeach
                                {{-- <option value="NON ACADEMIC">NON ACADEMIC</option> --}}
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="department1">Department</label>
                            <select class="form-control department" id="department1" name="department"
                                lang="1">
                                <option value="">Select Faculty First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="program1">Program</label>
                            <select class="form-control" id="program1" name="program" lang="1">
                                <option value="">Select Department First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="unit1">Department/Unit</label>
                            <select class="form-control" id="unit1" name="unit_id">
                                <option value="">Select</option>
                                @foreach ($unit as $roww)
                                    <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="staff_category">Staff Category</label>
                            <select class="form-control" id="staff_category" name="staff_category">
                                <option value="">Select</option>
                                <option value="TEACHING STAFF">TEACHING STAFF</option>
                                <option value="NON TEACHING STAFF">NON TEACHING STAFF</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="file"></label>
                            <input type="file" name="file" id="file" accept=".xlsx,.xls,.csv"
                                class="form-control" required>
                        </div>
                        <div class="form-group">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="reset_password" name="reset_password" value="1">
                                <label class="form-check-label" for="reset_password">Reset password to username for all staff in file</label>
                            </div>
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
<div id="importDegree" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Upload Degree</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">

                <form class="form-group" action="upload-degree" method="POST"
                    enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <div class="form-group">
                            <label for="degree">Degree?</label>
                            <select class="form-control" id="degree" name="degree" lang="1"
                                required>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="file"></label>
                            <input type="file" name="file" id="file" accept=".xlsx,.xls,.csv"
                                class="form-control" required>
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
<div id="reset" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">
                <form class="form-group" action="/reset-staff-password" method="GET">
                    <div class="card-body">
                        <h5 class="card-title">Select Type First</h5>
                        @foreach(request()->query() as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach

                        <div class="form-group">
                            <label>Password Generation Method:</label>
                            <select class="form-control" name="password_method">
                                <option value="random" selected>Random</option>
                                <option value="phone">Phone Number</option>
                                <option value="ti_no">TI No.</option>
                                <option value="account_no">Account Number</option>
                                <option value="username">Username</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="generate_pdf" value="1"> Generate PDF
                            </label>
                        </div>

                        <button type="submit" class="btn btn-warning">Reset Password</button>
                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- Show modal content -->
<div id="createStudent" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Create</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="">
                <form class="form-group" action="create {{ $page }}" method="POST"
                    enctype="multipart/form-data">
                    <div class="">
                        <!-- Details View Start -->
                        @csrf
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Staff Information</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-block">
                                        <h4 class="text-center">Personal Information</h4>
                                        <div class="form-group">
                                            <label for="username" class="form-label">SP/JP</label>
                                            <input type="text" name="username" id="username"
                                                class="form-control" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="name" class="form-label">Fullname</label>
                                            <input type="text" name="name" id="name" class="form-control"
                                                required>
                                        </div>
                                        <div class="form-group">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="text" name="phone" id="phone" class="form-control">
                                        </div>
                                        <div class="form-group">
                                            <label for="ti_no" class="form-label">TI No.</label>
                                            <input type="text" name="ti_no" id="ti_no" class="form-control" placeholder="e.g. TI12345">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-block">
                                        <h4 class="text-center">Assignment</h4>
                                        <div class="form-group">
                                            <label for="faculty1">Faculty</label>
                                            <select class="form-control faculty" id="facultya" name="faculty"
                                                lang="a">
                                                <option value="">Select Option</option>
                                                @foreach ($faculty as $row)
                                                    <option value="{{ $row->code }}">{{ $row->title }}</option>
                                                @endforeach
                                                <option value="NON ACADEMIC">NON ACADEMIC</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="departmenta">Department</label>
                                            <select class="form-control department" id="departmenta"
                                                name="department" lang="a">
                                                <option value="">Select Faculty First</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="program1">Program</label>
                                            <select class="form-control" id="programa" name="program"
                                                lang="a">
                                                <option value="">Select Department First</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="unit" class="form-label">Department/Unit</label>
                                            <select name="unit_id" id="unit" class="form-control">
                                                <option value="">Select Option</option>
                                                @foreach ($unit as $roww)
                                                    <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="staff_category" class="form-label">Staff Category</label>
                                            <select name="staff_category" id="staff_category" class="form-control">
                                                <option value="">Select Option</option>
                                                <option value="TEACHING STAFF">TEACHING STAFF</option>
                                                <option value="NON TEACHING STAFF">NON TEACHING STAFF</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-block text-end">
                                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                                        <button type="submit" class="btn btn-success">Create</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Details View End -->
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ── Export Modal ── --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-download"></i> Export Staff</h5>
                <button type="button" class="close" data-dismiss="modal" onclick="$('#exportModal').modal('hide')"><span>&times;</span></button>
            </div>
            <form id="exportForm" method="POST">
                @csrf
                <input type="hidden" name="export_format" id="exportFormat" value="pdf">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>State of Origin</label>
                                <select class="form-control form-control-sm sp-select2" name="state" id="export-state" data-placeholder="All">
                                    <option value="">All</option>
                                    <option value="Abia">Abia</option><option value="Adamawa">Adamawa</option><option value="Akwa Ibom">Akwa Ibom</option><option value="Anambra">Anambra</option>
                                    <option value="Bauchi">Bauchi</option><option value="Bayelsa">Bayelsa</option><option value="Benue">Benue</option><option value="Borno">Borno</option>
                                    <option value="Cross River">Cross River</option><option value="Delta">Delta</option><option value="Ebonyi">Ebonyi</option><option value="Edo">Edo</option>
                                    <option value="Ekiti">Ekiti</option><option value="Enugu">Enugu</option><option value="FCT">FCT</option><option value="Gombe">Gombe</option>
                                    <option value="Imo">Imo</option><option value="Jigawa">Jigawa</option><option value="Kaduna">Kaduna</option><option value="Kano">Kano</option>
                                    <option value="Katsina">Katsina</option><option value="Kebbi">Kebbi</option><option value="Kogi">Kogi</option><option value="Kwara">Kwara</option>
                                    <option value="Lagos">Lagos</option><option value="Nasarawa">Nasarawa</option><option value="Niger">Niger</option><option value="Ogun">Ogun</option>
                                    <option value="Ondo">Ondo</option><option value="Osun">Osun</option><option value="Oyo">Oyo</option><option value="Plateau">Plateau</option>
                                    <option value="Rivers">Rivers</option><option value="Sokoto">Sokoto</option><option value="Taraba">Taraba</option><option value="Yobe">Yobe</option>
                                    <option value="Zamfara">Zamfara</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>LGA</label>
                                <select class="form-control form-control-sm sp-select2" name="lga" id="export-lga" data-placeholder="All">
                                    <option value="">All</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Gender</label>
                                <select class="form-control form-control-sm sp-select2" name="gender" data-placeholder="All">
                                    <option value="">All</option>
                                    <option value="MALE">Male</option>
                                    <option value="FEMALE">Female</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Faculty</label>
                                <select class="form-control form-control-sm faculty sp-select2" name="faculty" id="exportFaculty" data-placeholder="All">
                                    <option value="">All</option>
                                    @foreach ($faculty as $row)
                                        <option value="{{ $row->code }}">{{ $row->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Department</label>
                                <select class="form-control form-control-sm department sp-select2" name="department" id="exportDepartment" data-placeholder="All">
                                    <option value="">All</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Program</label>
                                <select class="form-control form-control-sm program sp-select2" name="program" id="exportProgram" data-placeholder="All">
                                    <option value="">All</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Unit</label>
                                <select class="form-control form-control-sm sp-select2" name="unit_id" data-placeholder="All">
                                    <option value="">All</option>
                                    @foreach ($unit as $roww)
                                        <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Current Rank</label>
                                <select class="form-control form-control-sm sp-select2" name="designation_id" data-placeholder="All">
                                    <option value="">All</option>
                                    @foreach ($designation as $roww)
                                        <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Grade</label>
                                <select class="form-control form-control-sm sp-select2" name="grade_id" data-placeholder="All">
                                    <option value="">All</option>
                                    @foreach ($grade as $roww)
                                        <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Step</label>
                                <select class="form-control form-control-sm sp-select2" name="step_id" data-placeholder="All">
                                    <option value="">All</option>
                                    @foreach ($step as $roww)
                                        <option value="{{ $roww->id }}">{{ $roww->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Profile Status</label>
                                <select class="form-control form-control-sm sp-select2" name="profile_status" data-placeholder="All">
                                    <option value="">All</option>
                                    <option value="Incomplete">Incomplete</option>
                                    <option value="Submitted">Submitted</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Export Format</label>
                                <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                    <label class="btn btn-outline-primary btn-sm active">
                                        <input type="radio" name="export_format" value="pdf" checked onchange="document.getElementById('exportFormat').value='pdf'"> PDF
                                    </label>
                                    <label class="btn btn-outline-primary btn-sm">
                                        <input type="radio" name="export_format" value="excel" onchange="document.getElementById('exportFormat').value='excel'"> CSV
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold d-flex justify-content-between align-items-center flex-wrap">
                                    <span><i class="fas fa-list-check mr-1"></i> Columns to Export <small class="text-muted">(CSV only)</small></span>
                                    <span>
                                        <button type="button" class="btn btn-outline-primary btn-xs btn-sm" id="selectAllCols"><i class="fas fa-check-double"></i> Select All</button>
                                        <button type="button" class="btn btn-outline-secondary btn-xs btn-sm" id="clearAllCols"><i class="fas fa-times"></i> Clear</button>
                                    </span>
                                </label>
                                <div class="export-column-scroll border rounded p-2" style="max-height:260px; overflow-y:auto; background:#fafafa;">
                                    <div class="export-column-list" id="exportColumnsList" aria-label="Select and order export columns">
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
                                <small class="text-muted d-block mt-2">All columns are selected by default. To choose a custom order, clear the selection, then check columns one by one; the numbers show how they will appear in the CSV. PDF keeps its print layout.</small>
                                <div id="exportColumnsError" class="text-danger small mt-1" role="alert" hidden>Select at least one column for the CSV export.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" onclick="$('#exportModal').modal('hide')">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm" id="exportBtn"><i class="fas fa-download"></i> Export</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// The order in which columns are checked is the order used in the CSV.
(function(){
    var list = document.getElementById('exportColumnsList');
    if (!list) return;
    list.style.display = 'grid';
    list.style.gridTemplateColumns = 'repeat(auto-fit, minmax(230px, 1fr))';
    list.style.gap = '6px';
    var items = Array.from(list.querySelectorAll('[data-export-column-item]'));
    var defaultOrder = items.map(function(item){ return item.querySelector('.export-column').value; });
    items.forEach(function(item){
        item.style.display = 'grid';
        item.style.gridTemplateColumns = '28px minmax(0, 1fr)';
        item.style.alignItems = 'center';
        item.style.gap = '5px';
        item.style.padding = '6px 7px';
        item.style.border = '1px solid #e2e8f0';
        item.style.borderRadius = '7px';
        item.style.background = '#fff';
    });
    list.querySelectorAll('.column-order-badge').forEach(function(badge){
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
    list.querySelectorAll('.export-column-choice').forEach(function(label){
        label.style.display = 'flex';
        label.style.alignItems = 'center';
        label.style.gap = '7px';
        label.style.cursor = 'pointer';
        label.style.minWidth = '0';
        label.style.fontSize = '12px';
    });
    list.querySelectorAll('.export-column-choice span').forEach(function(label){
        label.style.overflow = 'hidden';
        label.style.textOverflow = 'ellipsis';
        label.style.whiteSpace = 'nowrap';
    });
    var checkedOrder = items.map(function(item){ return item.querySelector('.export-column'); })
        .filter(function(input){ return input && input.checked; })
        .map(function(input){ return input.value; });
    function refreshOrder(){
        var selectedItems = checkedOrder.map(function(value){
            return items.find(function(item){ return item.querySelector('.export-column').value === value; });
        }).filter(Boolean);
        var unselectedItems = items.filter(function(item){ return !item.querySelector('.export-column').checked; });
        selectedItems.concat(unselectedItems).forEach(function(item){ list.appendChild(item); });
        items = Array.from(list.querySelectorAll('[data-export-column-item]'));
        items.forEach(function(item){
            var input = item.querySelector('.export-column');
            var badge = item.querySelector('.column-order-badge');
            var position = checkedOrder.indexOf(input.value);
            badge.textContent = position >= 0 ? String(position + 1) : '–';
            badge.setAttribute('aria-label', position >= 0 ? 'CSV column position ' + (position + 1) : 'Not selected');
            item.style.opacity = input.checked ? '1' : '.62';
        });
    }
    items.forEach(function(item){
        item.querySelector('.export-column').addEventListener('change', function(){
            checkedOrder = checkedOrder.filter(function(value){ return value !== this.value; }, this);
            if (this.checked) checkedOrder.push(this.value);
            refreshOrder();
            var error = document.getElementById('exportColumnsError');
            if (error) error.hidden = true;
        });
    });
    refreshOrder();
    document.getElementById('selectAllCols').addEventListener('click', function(){
        items.forEach(function(item){ item.querySelector('.export-column').checked = true; });
        checkedOrder = defaultOrder.slice();
        refreshOrder();
        document.getElementById('exportColumnsError').hidden = true;
    });
    document.getElementById('clearAllCols').addEventListener('click', function(){
        items.forEach(function(item){ item.querySelector('.export-column').checked = false; });
        checkedOrder = [];
        refreshOrder();
    });
})();

// Conditional NIN required for Create Staff modal
(function(){
    function syncCreateNin() {
        var natSel = document.getElementById('nationality-create');
        var ninInp = document.getElementById('nin-create');
        if (!natSel || !ninInp) return;
        var isNigerian = (natSel.value || '').toString().toLowerCase() === 'nigerian';
        if (isNigerian) {
            ninInp.setAttribute('required', 'required');
        } else {
            ninInp.removeAttribute('required');
        }
    }
    document.addEventListener('change', function(e){
        if (e.target && e.target.id === 'nationality-create') syncCreateNin();
    });
    var form = document.querySelector('#createStudent form');
    if (form) {
        form.addEventListener('submit', function(){
            syncCreateNin();
        });
    }
    // initial
    setTimeout(syncCreateNin, 0);
})();

@include('includes.nigeria-states-lgas')

// State → LGA cascading for Create Staff modal
bindStateLGA('#state-create', '#lga-create');

// State → LGA cascading for filter section
bindStateLGA('#state-filter', '#lga-filter');

// State → LGA cascading for export modal
bindStateLGA('#export-state', '#export-lga');

// Select2 initialization function
function initSpSelect2(root) {
    if (typeof jQuery === 'undefined') return;
    var $root = root ? $(root) : $(document);
    $root.find('.sp-select2').not('.select2-hidden-accessible').each(function() {
        var $el = $(this);
        var options = {
            placeholder: $el.data('placeholder') || 'Select',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true
        };
        // When inside a modal, attach the dropdown to the modal container so it
        // renders above the modal overlay and the search box receives focus properly.
        var $modal = $el.closest('.modal');
        if ($modal.length) {
            options.dropdownParent = $modal;
        }
        $el.select2(options);
    });
}

// Destroy + rebuild a Select2 after its options change
function rebuildSpSelect2($el, optionsHtml) {
    if (typeof jQuery === 'undefined') return;
    if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
    }
    $el.html(optionsHtml);
    initSpSelect2($el);
}

// Initialize Select2
$(document).ready(function() {
    initSpSelect2();
    // Re-initialize Select2 inside the export modal whenever it opens
    $('#exportModal').on('shown.bs.modal', function() {
        initSpSelect2('#exportModal');
    });
});

// Export modal cascading dropdowns
$(document).ready(function() {
    // Faculty change - load departments
    $('#exportFaculty').on('change', function() {
        var facultyCode = $(this).val();
        var deptSelect = $('#exportDepartment');
        var progSelect = $('#exportProgram');

        rebuildSpSelect2(deptSelect, '<option value="">All</option>');
        rebuildSpSelect2(progSelect, '<option value="">All</option>');

        if (facultyCode) {
            $.get('/get-departments/' + facultyCode, function(data) {
                var opts = '<option value="">All</option>';
                $.each(data, function(key, value) {
                    opts += '<option value="' + value.code + '">' + value.title + '</option>';
                });
                rebuildSpSelect2(deptSelect, opts);
            });
        }
    });

    // Department change - load programs
    $('#exportDepartment').on('change', function() {
        var deptCode = $(this).val();
        var progSelect = $('#exportProgram');

        rebuildSpSelect2(progSelect, '<option value="">All</option>');

        if (deptCode) {
            $.get('/get-programs/' + deptCode, function(data) {
                var opts = '<option value="">All</option>';
                $.each(data, function(key, value) {
                    opts += '<option value="' + value.code + '">' + value.title + '</option>';
                });
                rebuildSpSelect2(progSelect, opts);
            });
        }
    });

    // Export form submission
    $('#exportForm').on('submit', function(e) {
        e.preventDefault();
        var format = $('#exportFormat').val();
        var columnsError = document.getElementById('exportColumnsError');
        if (format === 'excel' && !this.querySelector('.export-column:checked')) {
            if (columnsError) columnsError.hidden = false;
            return;
        }
        var action = format === 'excel' ? '/staff/export/excel' : '/staff/export/pdf';
        $(this).attr('action', action);
        this.submit();
    });
});
</script>
