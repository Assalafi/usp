@php
    if (!session()->has('log')) {
        echo "<script> window.location.href = '/'; </script>";
        return;
    }
    if (session('activeProfile') == 0 && $page != 'profile' && session('accType') == 'Student') {
        // use js to redirect to profile, with message "Please update your profile" in flash session
        session()->flash('info', 'Please you must update your profile');
        echo "<script> window.location.href = '/profile'; </script>";
        return;
    }
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    @include('css')
</head>

<body class="">
    <!-- [ Pre-loader ] start -->
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    <!-- [ Pre-loader ] End -->

    <!-- [ navigation menu ] start -->
    <nav
        class="pcoded-navbar active-lightblue title-lightblue navbar-lightblue brand-lightblue navbar-image-4 menu-item-icon-style2">
        <div class="navbar-wrapper">
            <div class="navbar-brand header-logo">
                <a href="#" class="b-brand">
                    <div class="b-bg">
                        <img src="{{ asset('uploads/logo.png') }}" alt="logo">
                    </div>
                </a>
                <a class="mobile-menu" id="mobile-collapse" href="#!"><span></span></a>
            </div>
            <!--- Sidemenu -->
            @include('nav')
            <!-- End Sidebar -->

        </div>
    </nav>
    <!-- [ navigation menu ] end -->


    <!-- [ Header ] start -->
    <header class="navbar pcoded-header navbar-expand-lg navbar-light headerpos-fixed header-lightblue">
        <div class="m-header">
            <a class="mobile-menu" id="mobile-collapse1" href="#!"><span></span></a>
            <a href="#" class="b-brand">
                <div class="b-bg">
                    <img src="{{ asset('uploads/logo.png') }}" alt="logo" height="20">
                </div>
            </a>
            <span style="width: 100%; margin-left: 5%">UNIMAID PORTAL</span>
        </div>
        <a class="mobile-menu" id="mobile-header" href="#!">
            <i class="feather icon-more-horizontal"></i>
        </a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li><a href="#!" class="full-screen" onclick="javascript:toggleFullScreen()"><i
                            class="feather icon-maximize"></i></a></li>
                <li>
                    <h4 class="topbar-title">UNIMAID PORTAL</h4>
                </li>
            </ul>

            <!-- [ Auth Nav ] start -->
            <ul class="navbar-nav ms-auto">

                <!-- Notification -->

                <!-- Profile -->
            </ul>
            <!-- [ Auth Nav ] end -->

        </div>
    </header>
    <!-- [ Header ] end -->


    <!-- [ chat user list ] start -->
    <section class="header-user-list">
        <div class="h-list-header">
            <div class="input-group">
                <input type="text" id="search-friends" class="form-control" placeholder="Search Friend . . .">
            </div>
        </div>
        <div class="h-list-body">
            <a href="#!" class="h-close-text"><i class="feather icon-chevrons-right"></i></a>
            <div class="main-friend-cont scroll-div">
                <div class="main-friend-list">

                </div>
            </div>
        </div>
    </section>
    <!-- [ chat user list ] end -->

    <!-- [ chat message ] start -->
    <section class="header-chat">
        <div class="h-list-header">
            <h6></h6>
            <a href="#!" class="h-back-user-list"><i class="feather icon-chevron-left"></i></a>
        </div>
        <div class="h-list-body">
            <div class="main-chat-cont scroll-div">
                <div class="main-friend-chat">
                    <div class="media chat-messages">

                        <div class="media-body chat-menu-content">

                        </div>
                    </div>
                    <div class="media chat-messages">
                        <div class="media-body chat-menu-reply">

                        </div>
                    </div>
                    <div class="media chat-messages">

                        <div class="media-body chat-menu-content">

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- [ chat message ] end -->

    <!-- [ Main Content ] start -->
    <div class="pcoded-main-container">
        <div class="pcoded-wrapper">
            <div class="pcoded-content">
                <div class="pcoded-inner-content">
                    @php
                        $currentURL =
                            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') .
                            $_SERVER['HTTP_HOST'] .
                            $_SERVER['REQUEST_URI'];
                        $urlParts = parse_url($currentURL);
                        $links = '/';
                        if (isset($urlParts['path'])) {
                            $links = str_replace('%20', ' ', $urlParts['path']);
                            //echo $links;
                        } else {
                        }
                        //die;
                        use Illuminate\Support\Facades\DB;
                        $uploadb = 'no';
                        $createb = 'no';
                        $updateb = 'no';
                        $deleteb = 'no';

                        $viewb = 'no';
                        $idcardb = 'no';
                        $getpdfb = 'no';
                        $statusb = 'no';
                        $passwordb = 'no';

                        $facultyb = 'no';
                        $departmentb = 'no';
                        $programb = 'no';
                        $levelb = 'no';
                        $genderb = 'no';
                        $maritalb = 'no';
                        $stateb = 'no';
                        $lgab = 'no';
                        $phoneb = 'no';
                        $jambb = 'no';
                        $idb = 'no';
                        $resolvedPermission = \App\Support\PortalPermission::resolve(request());
                        if ($resolvedPermission && !empty($resolvedPermission['link'])) {
                            $links = $resolvedPermission['link'];
                        }
                        session()->put('links', $links);
                        //dd($links);

                        // Students and administrators do not use staff roll permissions.
                        // Resolve staff permissions once through the shared,
                        // cached service so every control uses one result.
                        $datas = collect();
                        $getAllFaculty = collect();
                        if (!in_array(session('accType'), ['Student', 'Admin'], true)) {
                            $datas = \App\Support\PortalPermission::rowsForLink($links)
                                ->map(fn ($row) => (object) [
                                    'page' => $row->page,
                                    'action' => $row->action,
                                    'faculty' => $row->faculty,
                                ]);
                            $getAllFaculty = $datas->pluck('faculty')->filter()->unique()->values();
                        }
                        $permissionActions = \App\Support\PortalPermission::actionsForLink($links);
                        $actionTokens = collect(\App\Support\PortalPermission::knownActions())
                            ->merge($datas->flatMap(fn ($row) => array_map([\App\Support\PortalPermission::class, 'normalizeAction'], explode(',', (string) $row->action))))
                            ->filter()->unique()->values();
                    @endphp
                    @forelse ($datas as $roll)
                        @php
                            $action = explode(',', $roll->action);
                            $count = count($action);
                            if ($roll->faculty != 'all') {
                                $sessionss = DB::table('session')->where('status', '1')->value('title');
                                $faculty = DB::table('faculty')
                                    ->where(['status' => '1'])
                                    ->whereIn('code', $getAllFaculty)
                                    ->select('code', 'title')
                                    ->orderBy('title', 'ASC')
                                    ->get();
                                if ($links == '/registration') {
                                    $data = $dataq
                                        ->where(['faculty' => $roll->faculty, 'session_of_entry' => $sessionss])
                                        ->get();
                                    $admitted = DB::table('students')
                                        ->where(['session_of_entry' => $sessionss, 'faculty' => $roll->faculty])
                                        ->select('id')
                                        ->orderBy('id', 'DESC')
                                        ->count('id');
                                    $not_paid = DB::table('students')
                                        ->where([
                                            'session_of_entry' => $sessionss,
                                            'id_no' => 0,
                                            'faculty' => $roll->faculty,
                                        ])
                                        ->select('id')
                                        ->orderBy('id', 'DESC')
                                        ->count('id');
                                }
                            }

                            for ($i = 0; $i < $count; $i++) {
                                if ($action[$i] == 'upload') {
                                    $uploadb = 'yes';
                                }
                                if ($action[$i] == 'create') {
                                    $createb = 'yes';
                                }
                                if ($action[$i] == 'update') {
                                    $updateb = 'yes';
                                }
                                if ($action[$i] == 'delete') {
                                    $deleteb = 'yes';
                                }

                                if ($action[$i] == 'view') {
                                    $viewb = 'yes';
                                }
                                if ($action[$i] == 'idcard') {
                                    $idcardb = 'yes';
                                }
                                if ($action[$i] == 'getpdf') {
                                    $getpdfb = 'yes';
                                }
                                if ($action[$i] == 'status') {
                                    $statusb = 'yes';
                                }
                                if ($action[$i] == 'password') {
                                    $passwordb = 'yes';
                                }

                                if ($action[$i] == 'faculty') {
                                    $facultyb = 'yes';
                                }
                                if ($action[$i] == 'department') {
                                    $departmentb = 'yes';
                                }
                                if ($action[$i] == 'program') {
                                    $programb = 'yes';
                                }
                                if ($action[$i] == 'level') {
                                    $levelb = 'yes';
                                }
                                if ($action[$i] == 'gender') {
                                    $genderb = 'yes';
                                }
                                if ($action[$i] == 'marital') {
                                    $maritalb = 'yes';
                                }
                                if ($action[$i] == 'state') {
                                    $stateb = 'yes';
                                }
                                if ($action[$i] == 'lga') {
                                    $lgab = 'yes';
                                }
                                if ($action[$i] == 'phone') {
                                    $phoneb = 'yes';
                                }
                                if ($action[$i] == 'jamb') {
                                    $jambb = 'yes';
                                }
                                if ($action[$i] == 'id') {
                                    $idb = 'yes';
                                }
                            }
                        @endphp
                    @empty
                        @php
                            // MIS Support has its own per-person ID-card grants,
                            // so it is intentionally absent from the legacy rolls
                            // loop above. Let that scoped appointment reach the
                            // ID-card centre; the route middleware still checks
                            // the individual view/action grant before requests.
                            $misSupportStaff = $page == 'student id card'
                                ? DB::table('staff')->whereRaw('LOWER(TRIM(username)) = ?', [strtolower(trim((string) session('username')))])
                                    ->first(['unit_id', 'appointment'])
                                : null;
                            $isMisSupportCardCentre = $page == 'student id card'
                                && \App\Support\MisSupportAccess::isSupport($misSupportStaff);
                            $isBursaryPgPaymentReview = in_array($page, ['verify pg payments', 'verify pg payment detail'], true)
                                && session('accType') === 'Staff'
                                && \App\Support\PortalPermission::hasRole('BURSARY OFFICER');
                            if (
                                session('accType') != 'Admin' &&
                                session('accType') != 'Student' &&
                                session('accType') != 'Transfer' &&
                                !$isMisSupportCardCentre &&
                                !$isBursaryPgPaymentReview &&
                                ($page != 'dashboards' &&
                                    $page != 'update password' &&
                                    $page != 'reset password' &&
                                    $page != 'staff profile' &&
                                    // Staff payment centre is a self-service
                                    // page, not an administrative roll page.
                                    // Keep it available to every authenticated
                                    // staff member so the shared layout does
                                    // not render ACCESS DENIED before the
                                    // payment controller can load it.
                                    $page != 'payment' &&
                                    $page != 'committee meeting members' &&
                                    $page != 'committee meetings' &&
                                    $page != 'course system results' &&
                                    $page != 'election general' &&
                                    $page != 'pending results')
                            ) {
                                if (
                                    DB::table('course_allocation')
                                        ->select('course')
                                        ->where('username', session('username'))
                                        ->first() ||
                                    session('appointment') == 'HOD' ||
                                    session('appointment') == 'DEAN' ||
                                    session('appointment') == 'Dean' ||
                                    session('appointment') == 'Provost' ||
                                    session('appointment') == 'PROVOST' ||
                                    session('appointment') == 'Registrar' ||
                                    session('appointment') == 'REGISTRAR' ||
                                    session('appointment') == 'COC' ||
                                    session('appointment') == 'VC' ||
                                    session('appointment') == 'DSO'
                                ) {
                                } else {
                                    echo 'ACCESS DENIED!!!';
                                    die();
                                }
                            }
                        @endphp
                    @endforelse
                    <style>
                        .createAction,
                        .uploadAction,
                        .updateAction,
                        .deleteAction,
                        .viewAction,
                        .idcardAction,
                        .getpdfAction,
                        .statusAction,
                        .passwordAction,
                        .facultyAction,
                        .departmentAction,
                        .programAction,
                        .levelAction,
                        .genderAction,
                        .maritalAction,
                        .stateAction,
                        .lgaAction,
                        .phoneAction,
                        .jambAction,
                        .idAction {
                            display: none;
                        }
                    </style>
                    <style>
                        @if ($uploadb == 'yes' || session('accType') == 'Admin')
                            .uploadAction {
                                display: inline;
                            }
                        @endif
                        @if ($createb == 'yes' || session('accType') == 'Admin')
                            .createAction {
                                display: inline;
                            }
                        @endif
                        @if ($updateb == 'yes' || session('accType') == 'Admin')
                            .updateAction {
                                display: inline;
                            }
                        @endif
                        @if ($deleteb == 'yes' || session('accType') == 'Admin')
                            .deleteAction {
                                display: inline;
                            }
                        @endif

                        @if ($viewb == 'yes' || session('accType') == 'Admin')
                            .viewAction {
                                display: inline;
                            }
                        @endif
                        @if ($getpdfb == 'yes' || session('accType') == 'Admin')
                            .getpdfAction {
                                display: inline;
                            }
                        @endif
                        @if ($idcardb == 'yes' || session('accType') == 'Admin')
                            .idcardAction {
                                display: inline;
                            }
                        @endif
                        @if ($passwordb == 'yes' || session('accType') == 'Admin')
                            .passwordAction {
                                display: inline;
                            }
                        @endif
                        @if ($statusb == 'yes' || session('accType') == 'Admin')
                            .statusAction {
                                display: inline;
                            }
                        @endif


                        @if ($facultyb == 'yes' || session('accType') == 'Admin')
                            .facultyAction {
                                display: inline;
                            }
                        @endif
                        @if ($departmentb == 'yes' || session('accType') == 'Admin')
                            .departmentAction {
                                display: inline;
                            }
                        @endif
                        @if ($programb == 'yes' || session('accType') == 'Admin')
                            .programAction {
                                display: inline;
                            }
                        @endif
                        @if ($levelb == 'yes' || session('accType') == 'Admin')
                            .levelAction {
                                display: inline;
                            }
                        @endif
                        @if ($genderb == 'yes' || session('accType') == 'Admin')
                            .genderAction {
                                display: inline;
                            }
                        @endif
                        @if ($maritalb == 'yes' || session('accType') == 'Admin')
                            .maritalAction {
                                display: inline;
                            }
                        @endif
                        @if ($stateb == 'yes' || session('accType') == 'Admin')
                            .stateAction {
                                display: inline;
                            }
                        @endif
                        @if ($lgab == 'yes' || session('accType') == 'Admin')
                            .lgaAction {
                                display: inline;
                            }
                        @endif
                        @if ($phoneb == 'yes' || session('accType') == 'Admin')
                            .phoneAction {
                                display: inline;
                            }
                        @endif
                        @if ($idb == 'yes' || session('accType') == 'Admin')
                            .idAction {
                                display: inline;
                            }
                        @endif
                        @if ($jambb == 'yes' || session('accType') == 'Admin')
                            .jambAction {
                                display: inline;
                            }
                        @endif
                    </style>
                    <style>
                        /* Every permission-aware control is hidden first. The
                           shared service then reveals only actions assigned to
                           this account; administrators retain full access. */
                        @foreach ($actionTokens as $actionToken)
                            .{{ \App\Support\PortalPermission::actionClass($actionToken) }} { display: none; }
                            @if (session('accType') === 'Admin' || in_array($actionToken, $permissionActions, true))
                                .{{ \App\Support\PortalPermission::actionClass($actionToken) }} { display: inline; }
                            @endif
                        @endforeach
                    </style>
                    <!-- Start Content-->
                    @if ($page == 'remita finance live')
                        @include('Admin.finance-react')
                    @elseif ($page == 'fees due')
                        @include('Admin.finance-react')
                    @elseif ($page == 'remita split report')
                        @include('Admin.remita split report redesigned')
                    @elseif ($page == 'program' && session('accType') == 'Admin')
                        @include('Admin.program-modern')
                    @elseif ($page == 'faculty' && session('accType') == 'Admin')
                        @include('Admin.faculty-modern')
                    @elseif ($page == 'department' && session('accType') == 'Admin')
                        @include('Admin.department-modern')
                    @elseif ($page == 'grading system' && session('accType') == 'Admin')
                        @include('Admin.grading-system-modern')
                    @elseif ($page == 'student id card' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.student-id-card-modern')
                    @elseif ($page == 'student id card summary' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.id-card-summary-modern')
                    @elseif ($page == 'college results' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.college-results')
                    @elseif ($page == 'nelfund officer' && session('accType') == 'Staff')
                        @include('Admin.nelfund-officer-summary')
                    @elseif ($page == 'nelfund officer management' && session('accType') == 'Staff')
                        @include('Admin.nelfund-officer-dashboard')
                    @elseif ($page == 'nelfund officer activity' && session('accType') == 'Staff')
                        @include('Admin.nelfund-officer-activity')
                    @elseif ($page == 'nelfund batch' && session('accType') === 'Admin')
                        @include('Admin.nelfund-batch')
                    @elseif (($page == 'nelfund approvals' && session('accType') === 'Admin') || ($page == 'nelfund officer approvals' && session('accType') === 'Staff'))
                        @include('Admin.nelfund-payment-approvals')
                    @elseif ($page == 'nelfund reports' && session('accType') == 'Staff')
                        @include('Admin.nelfund-officer-reports')
                    @elseif ($page == 'nelfund report detail' && session('accType') == 'Staff')
                        @include('Admin.verify payment detail')
                    @elseif ($page == 'verify payments' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.verify payments')
                    @elseif ($page == 'verify pg payments' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.verify pg payments')
                    @elseif ($page == 'verify pg payment detail' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.verify pg payment detail')
                    @elseif ($page == 'verify payment detail' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.verify payment detail')
                    @elseif ($page == 'mis head dashboard' && session('accType') == 'Staff')
                        @include('Admin.mis-head-dashboard')
                    @elseif ($page == 'mis head staff' && session('accType') == 'Staff')
                        @include('Admin.mis-head-staff-modern')
                     @elseif ($page == 'mis head records' && session('accType') == 'Staff')
                        @include('Admin.mis-head-directory')
                     @elseif ($page == 'payment' && session('accType') == 'Staff')
                         @include('Student.payment')
                    @elseif ($page == 'hostel bulk revoke' && in_array(session('accType'), ['Admin', 'Staff'], true))
                        @include('Admin.hostel-bulk-revoke')
                    @elseif ($page == 'pages' && session('accType') == 'Admin')
                        @include('Admin.pages-permissions-modern')
                    @elseif ($page == 'rolls' && session('accType') == 'Admin')
                        @include('Admin.rolls-permissions-modern-v2')
                    @elseif ($page == 'program course registration')
                        @include('Admin.program-course-registration-modern')
                    @elseif ($page == 'hod staff roles')
                        @include('Admin.hod-staff-roles')
                    @elseif (session('accType') == 'Admin' && $page == 'election results')
                        @include('Admin.election-results-modern')
                    @elseif(in_array(session('accType'), ['Admin', 'Staff'], true) && $page == 'election live')
                        @include('Admin.election-live-dashboard')
                    @elseif ($page == 'update password')
                        @include($page)
                    @elseif(session('accType') == 'Student' && $page == 'election general')
                        @include('Student.election-general-modern')
                    @elseif(session('accType') == 'Student' && $page == 'election faculty')
                        @include('Student.election-faculty-modern')
                    @elseif(session('accType') == 'Student' && $page == 'election hostel')
                        @include('Student.election-hostel-modern')
                    @elseif(session('accType') == 'Student' && $page == 'election lga')
                        @include('Student.election-lga-modern')
                    @elseif(session('accType') == 'Admin' && in_array($page, ['election settings', 'election positions', 'election candidates', 'election votes', 'election general', 'election faculty', 'election hostel', 'election lga', 'election live']))
                        @include('Admin.election-admin-modern')
                    @elseif($page == 'election general' && session('accType') == 'Staff')
                        @include('Staff/' . $page)
                    @else
                        @if (session('accType') == 'Staff')
                            @if ($page == 'dashboards'
                                && \App\Support\PortalPermission::hasRole('MIS HEAD')
                                && (int) DB::table('staff')->where('username', session('username'))->value('unit_id') === 35)
                                @include('Admin.mis-head-dashboard')
                            @elseif ($page == 'dashboards' && \App\Support\PortalPermission::hasRole('VC'))
                                @include('Admin.vc-dashboard')
                            @else
                                @include('Admin/' . $page)
                            @endif
                        @else
                            @include(session('accType') . '.' . $page)
                        @endif
                    @endif

                    <!-- End Content-->

                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
    @include('js')

</body>

</html>
