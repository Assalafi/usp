<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentCourseRegistration;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentCourseRegistrationController extends Controller
{
    //
    //
    public function __construct(Request $req)
    {
        // Module Data
        $contents = $req->segment(1);
        $contents = str_replace('create ', '', $contents);
        $contents = str_replace('upload ', '', $contents);
        $contents = str_replace('download ', '', $contents);
        $contents = str_replace('update ', '', $contents);
        $contents = str_replace('delete ', '', $contents);
        $this->page = $contents;
        $this->table = str_replace(' ', '_', $this->page);
        $this->title = strtoupper($this->page);
    }

    public function index(Request $req)
    {
        // Redirect if session 'log' is not set
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Students retain the existing current-session behaviour. Administrators
        // override this below and must deliberately choose a filter before
        // records are loaded.
        $session = $req->session ?? session('system_session');

        // Fetch all available sessions for dropdown
        $data['sessions'] = DB::table('session')
            ->orderBy('title', 'desc')
            ->get();

        // Pass filter values to view
        $data['session'] = $session;

        if (session('accType') == 'Student') {
            if ($session) {
                $data['data'] = DB::table($this->table)
                    ->where(['username' => session('id_number'), 'session' => $session])
                    ->orderBy('semester', 'ASC')
                    ->orderBy('code', 'ASC')
                    ->get();
            } else {
                // Return empty paginated results if no filters
                $data['data'] = DB::table($this->table)
                    ->where(['username' => session('id_number'), 'session' => $session])
                    ->orderBy('semester', 'ASC')
                    ->orderBy('code', 'ASC')
                    ->get();
            }
        } else {
            $session = trim((string) $req->input('session', ''));
            $data['session'] = $session;
            $semester = trim((string) $req->input('semester', ''));
            $data['semester'] = $semester;
            $course_code = trim((string) $req->input('course_code', ''));
            $data['course_code'] = $course_code;
            $username = trim((string) $req->input('username', ''));
            $data['username'] = $username;
            $level = trim((string) $req->input('level', ''));
            $type = strtoupper(trim((string) $req->input('type', '')));
            $data['level'] = $level;
            $data['type'] = $type;

            // Build query with filters
            $query = DB::table($this->table . ' as scr')
                ->leftJoin('course', 'scr.code', '=', 'course.code')
                ->select('scr.*', 'course.title as course_title');

            if ($username) {
                $query->where('scr.username', 'like', '%' . $username . '%');
                // Course registration is available when an exact student ID
                // is supplied. A partial search remains useful for filtering,
                // but must not guess which student's curriculum to register.
                $studentModel = Student::where('username', $username)->first();
                if ($studentModel) {
                    $structureId = $studentModel->getRawOriginal('structure_id')
                        ?: $studentModel->getAttribute('structure_id');
                    if ($studentModel->program && $structureId) {
                        $data['getProgramCourses'] = DB::table('program_course_registration as pcr')
                            ->leftJoin('course', 'pcr.code', '=', 'course.code')
                            ->where(['pcr.program' => $studentModel->program, 'pcr.structure_id' => $structureId])
                            ->select('pcr.*', 'course.title')
                            ->orderBy('pcr.level')->orderBy('pcr.semester')->orderBy('pcr.code')->get();
                        $data['registerStudent'] = $studentModel;
                    }
                }
            }

            if ($session) {
                $query->where('scr.session', $session);
            }

            if ($semester) {
                $query->where('scr.semester', $semester);
            }

            if ($course_code) {
                $query->where('scr.code', 'like', '%' . $course_code . '%');
            }
            if ($level !== '') {
                $query->where('scr.level', $level);
            }
            if (in_array($type, ['CORE', 'ELECTIVE'], true)) {
                $query->whereRaw('UPPER(scr.type) = ?', [$type]);
            }

            $hasFilters = $username !== '' || $session !== '' || $semester !== '' || $course_code !== '' || $level !== '' || $type !== '';
            $data['hasFilters'] = $hasFilters;

            // Only execute the query if at least one filter is provided
            if ($hasFilters) {
                $summaryQuery = clone $query;
                $data['data'] = $query
                    ->orderBy('scr.session', 'DESC')
                    ->orderBy('scr.level', 'DESC')
                    ->orderBy('scr.semester', 'ASC')
                    ->orderBy('scr.code', 'ASC')
                    ->orderBy('scr.username', 'ASC')
                    ->paginate(50)
                    ->appends([
                        'username' => $username,
                        'session' => $session,
                        'semester' => $semester,
                        'course_code' => $course_code,
                        'level' => $level,
                        'type' => $type,
                    ]);
                $data['summary'] = [
                    'records' => $summaryQuery->count(),
                    'units' => (float) $summaryQuery->sum('scr.unit'),
                ];
            } else {
                // Return empty paginated results if no filters
                $data['data'] = DB::table($this->table)
                    ->orderBy('level', 'DESC')
                    ->orderBy('semester', 'ASC')
                    ->whereRaw('1 = 0')  // This will always be false
                    ->paginate(50);
                $data['summary'] = ['records' => 0, 'units' => 0];
            }
        }

        // Fetch main data
        $lvl = DB::table($this->table)
            ->where([
                'username' => session('id_number'),
                'session' => $session,
            ])
            ->orderBy('semester', 'ASC')
            ->orderBy('level', 'DESC')
            ->limit(1)
            ->value('level');

        // Fetch default program courses
        $data['default'] = DB::table('program_course_registration')
            ->where([
                'program' => session('program'),
                'structure_id' => session('structure_id'),
                'level' => session('current_level'),
            ])
            ->get();

        // Fetch elective courses in a single query
        $electives = DB::table('program_course_registration')
            ->where([
                'program' => session('program'),
                'structure_id' => session('structure_id'),
                'level' => $lvl,
                'type' => 'ELECTIVE',
            ])
            ->whereIn('elective', ['1', '2', '3', '4', '5'])
            ->whereIn('semester', ['FIRST', 'SECOND'])
            ->get()
            ->groupBy(['semester', 'elective']);  // Group by semester and elective

        // Assign grouped electives to data array
        foreach (['FIRST', 'SECOND'] as $semester) {
            foreach (['1', '2', '3', '4', '5'] as $elective) {
                $key = strtolower($semester[0]) . $elective;  // e.g., f1, s2
                $data[$key] = $electives[$semester][$elective] ?? collect();  // Default to empty collection if not found
            }
        }

        // Fetch faculty data
        $data['faculty'] = DB::table('faculty')
            ->where('status', '1')
            ->select('code', 'title')
            ->orderBy('title', 'ASC')
            ->get();

        // Add page and title to data
        $data['page'] = $this->page;
        $data['title'] = $this->title;
        $data['lvl'] = $lvl;
        $data['ses'] = $session;

        // Return view with data
        return view('main', $data);
    }

    public function create(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $datas = $req->all();
        if ($datas['register'] == 'new') {
            $structureId = session('structure_id');
            if (!$structureId) {
                return redirect()->back()->with('error', 'Your academic curriculum has not been assigned yet. Please contact your department before registering courses.');
            }
            $entryStudent = Student::where('username', session('id_number'))
                ->select('mode_of_entry', 'session_of_entry')
                ->first();
            $studentEntryMode = strtoupper((string) ($entryStudent->mode_of_entry ?? ''));
            $isNewDirectEntryStudent = $studentEntryMode === 'DE'
                && (int) session('current_level') === 200
                && trim((string) ($entryStudent->session_of_entry ?? '')) === trim((string) session('system_session'));

            if (session('system_session') == session('student_session')) {
                if (session('current_level') == '200') {
                    $data = DB::table('program_course_registration')
                        ->where('program', session('program'))
                        ->where('structure_id', $structureId)
                        ->when($isNewDirectEntryStudent, function ($query) {
                            $query->where(function ($query) {
                                $query->where(function ($coreQuery) {
                                    $coreQuery->where('level', '200')->where('type', 'CORE');
                                })
                                    ->orWhere(function ($query) {
                                        $query->where('de', '1')->where('level', '100');
                                    });
                            });
                        }, function ($query) {
                            $query->where('level', '200')->where('type', 'CORE');
                        })
                        ->orderBy('level')->orderBy('semester')->orderBy('code')
                        ->get();
                } else {
                    $data = DB::table('program_course_registration')
                        ->where([
                            'program' => session('program'),
                            'structure_id' => $structureId,
                            'level' => session('current_level'),
                            'type' => 'CORE',
                        ])
                        ->orderBy('semester')->orderBy('code')
                        ->get();
                }

                DB::transaction(function () use ($data) {
                    DB::table($this->table)
                        ->where(['username' => session('id_number'), 'session' => session('system_session')])
                        ->delete();
                    foreach ($data as $row) {
                        DB::table($this->table)->insert([
                            'username' => session('id_number'),
                            'session' => session('system_session'),
                            'semester' => $row->semester,
                            'type' => $row->type,
                            'elective' => $row->elective ?? null,
                            'code' => $row->code,
                            'unit' => $row->unit,
                            'level' => $row->level,
                        ]);
                    }
                });

                return redirect()->back()->with('success', 'Record Created!!!');
            } elseif (strpos(session('faculty'), '.PG') !== false) {
                $data = DB::table('program_course_registration')
                    ->where(['program' => session('program'), 'structure_id' => $structureId, 'type' => 'CORE'])
                    ->orderBy('level')->orderBy('semester')->orderBy('code')
                    ->get();

                DB::table($this->table)
                    ->where(['username' => session('id_number'), 'session' => session('system_session')])
                    ->delete();
                foreach ($data as $row) {
                    $datass['username'] = session('id_number');
                    $datass['session'] = session('system_session');
                    $datass['semester'] = $row->semester;
                    $datass['type'] = $row->type;
                    $datass['code'] = $row->code;
                    $datass['unit'] = $row->unit;
                    $datass['level'] = $row->level;
                    DB::table($this->table)->insert($datass);
                }

                return redirect()->back()->with('success', 'Record Created!!!');
            } else {
                return redirect()->back()->with('error', 'This feature is only for new student, your core courses will be registered by the system.');
            }
        }

        return redirect()->back()->with('success', 'Record Created!!!');
    }

    public function registerCoursesManually(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        // get the array of selected courses
        $selectedCourses = $req->input('courses', []);
        $session = $req->input('session');
        $username = $req->input('username');
        $student = Student::where('username', $username)->first();
        if (!$student || !$student->structure_id) {
            return redirect()->back()->with('error', 'The student has no academic curriculum assigned. Assign a curriculum structure before registering courses.');
        }
        $isNewDirectEntryStudent = strtoupper(trim((string) $student->mode_of_entry)) === 'DE'
            && (int) $student->level === 200
            && trim((string) $student->session_of_entry) === trim((string) $session);
        if (empty($selectedCourses) && !$isNewDirectEntryStudent) {
            return redirect()->back()->with('error', 'No courses selected!!!');
        }

        foreach ($selectedCourses as $row) {
            $check = 1;
            $courseJson = json_decode($row);

            $code = $courseJson->code;
            $level = $courseJson->level;

            $programmeCourse = DB::table('program_course_registration')
                ->where('program', $student->program)
                ->where('structure_id', $student->structure_id)
                ->where('code', $code)
                ->where('level', $level)
                ->first();
            if (!$programmeCourse) {
                continue;
            }

            // updateOrCreate
            StudentCourseRegistration::updateOrCreate(
                ['username' => $username, 'session' => $session, 'code' => $code],
                [
                    'username' => $username,
                    'session' => $session,
                    'semester' => $programmeCourse->semester,
                    'type' => $programmeCourse->type,
                    'elective' => $programmeCourse->elective ?? null,
                    'code' => $code,
                    'unit' => $programmeCourse->unit,
                    'level' => $level,
                ]
            );
        }

        if ($isNewDirectEntryStudent) {
            $foundationCourses = DB::table('program_course_registration')
                ->where('program', $student->program)
                ->where('structure_id', $student->structure_id)
                ->where('level', '100')
                ->where('de', '1')
                ->get();
            foreach ($foundationCourses as $foundationCourse) {
                StudentCourseRegistration::updateOrCreate(
                    ['username' => $username, 'session' => $session, 'code' => $foundationCourse->code],
                    [
                        'semester' => $foundationCourse->semester,
                        'type' => $foundationCourse->type,
                        'elective' => $foundationCourse->elective ?? null,
                        'unit' => $foundationCourse->unit,
                        'level' => $foundationCourse->level,
                    ]
                );
            }
        }
        return redirect()->back()->with('success', 'Courses Registered!!!');
    }

    public function registerMyCourses(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $selectedCourses = array_values(array_unique(array_merge(
            $req->input('courses', []),
            $req->input('desktop_courses', [])
        )));
        $session = $req->input('session', session('system_session'));
        $username = session('id_number');

        $courseQuery = DB::table('program_course_registration')
            ->where('program', session('program'))
            ->where('structure_id', session('structure_id'));
        if (!session('structure_id')) {
            return redirect()->back()->with('error', 'Your academic curriculum has not been assigned yet. Please contact your department before registering courses.');
        }
        $programmeCourses = $courseQuery->get()->keyBy(function ($course) {
            return $course->code . '|' . $course->level;
        });

        $student = Student::where('username', $username)
            ->select('mode_of_entry', 'session_of_entry', 'level')
            ->first();
        $isNewDirectEntryStudent = $student
            && strtoupper(trim((string) $student->mode_of_entry)) === 'DE'
            && (int) $student->level === 200
            && trim((string) $student->session_of_entry) === trim((string) $session);

        $rows = [];
        foreach ($selectedCourses as $row) {
            $courseJson = json_decode($row);
            if (!$courseJson || empty($courseJson->code) || empty($courseJson->level)) {
                continue;
            }

            $course = $programmeCourses->get($courseJson->code . '|' . $courseJson->level);
            if (!$course) {
                continue;
            }

            $semester = strtoupper((string) ($courseJson->semester ?? $course->semester));
            $canChangeSemester = (string) ($course->change_semester ?? '0') === '1';
            if (!$canChangeSemester || !in_array($semester, ['FIRST', 'SECOND'], true)) {
                $semester = $course->semester;
            }

            $rows[] = [
                'username' => $username,
                'session' => $session,
                'semester' => $semester,
                'type' => $course->type,
                'elective' => $course->elective ?? null,
                'code' => $course->code,
                'unit' => $course->unit,
                'level' => $course->level,
            ];
        }

        // A curriculum mapping marked for direct-entry foundation is required
        // for a DE student registering in their entry session at 200 level.
        // Enforce it server-side so it remains included even if a browser omits
        // or tampers with the checkbox submission.
        if ($isNewDirectEntryStudent) {
            foreach ($programmeCourses as $course) {
                if ((string) ($course->de ?? '0') !== '1' || (int) $course->level >= 200) {
                    continue;
                }

                $alreadyIncluded = collect($rows)->contains(function ($row) use ($course) {
                    return $row['code'] === $course->code && (int) $row['level'] === (int) $course->level;
                });
                if ($alreadyIncluded) {
                    continue;
                }

                $rows[] = [
                    'username' => $username,
                    'session' => $session,
                    'semester' => $course->semester,
                    'type' => $course->type,
                    'elective' => $course->elective ?? null,
                    'code' => $course->code,
                    'unit' => $course->unit,
                    'level' => $course->level,
                ];
            }
        }

        if (empty($rows)) {
            if (empty($selectedCourses)) {
                return redirect()->back()->with('error', 'Please select at least one course before saving your registration.');
            }
            return redirect()->back()->with('error', 'We could not validate the selected courses. Please refresh the page and try again.');
        }

        DB::transaction(function () use ($username, $session, $rows) {
            StudentCourseRegistration::where(['username' => $username, 'session' => $session])->delete();
            foreach ($rows as $row) {
                StudentCourseRegistration::create($row);
            }
        });

        return redirect()->back()->with('success', $session . ' courses registered successfully.');
    }

    public function registerCoursesNewStudentt(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $datas = DB::table('students')->select('username', 'level', 'session_of_entry', 'program', 'structure_id', 'mode_of_entry')->where(['session_of_entry' => '2024/2025', 'level' => '200'])->where('id_no', '!=', '0')->get();
        foreach ($datas as $rows) {
            if (!$rows->structure_id) {
                continue;
            }
            $data = DB::table('program_course_registration')
                ->where('program', $rows->program)
                ->where('structure_id', $rows->structure_id)
                ->where('type', 'CORE')
                ->when(strtoupper((string) $rows->mode_of_entry) === 'DE', function ($query) {
                    $query->where(function ($query) {
                        $query->where('level', '200')
                            ->orWhere(function ($query) {
                                $query->where('de', '1')->where('level', '100');
                            });
                    });
                }, function ($query) {
                    $query->where('level', '200');
                })
                ->get();

            DB::table($this->table)->where(['username' => $rows->username, 'session' => '2024/2025'])->delete();
            foreach ($data as $row) {
                $datass['username'] = $rows->username;
                $datass['session'] = '2024/2025';
                $datass['semester'] = $row->semester;
                $datass['type'] = $row->type;
                $datass['code'] = $row->code;
                $datass['unit'] = $row->unit;
                $datass['level'] = $row->level;
                DB::table($this->table)->insert($datass);
            }
        }

        return redirect()->back()->with('success', 'Record Created!!!');
    }

    public function registerCoursesNewStudent(Request $req)
    {
        // Ensure the user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        $offset = max(0, (int) $req->input('offset', 0));
        $limit = 100;
        $session = trim((string) $req->input('session', ''));
        if ($session === '' || !DB::table('session')->where('title', $session)->exists()) {
            return redirect('/status')->with('error', 'Select a valid entry session before registering DE courses.');
        }

        try {
            $studentQuery = DB::table('students')
                ->where('session_of_entry', $session)
                ->where('level_of_entry', '200')
                ->where('id_no', '!=', 0)
                ->whereRaw("UPPER(TRIM(COALESCE(mode_of_entry, ''))) = 'DE'");
            $totalStudents = (clone $studentQuery)->count();
            if ($totalStudents === 0) {
                return redirect('/status')->with('info', 'No 200-level Direct Entry students were found for ' . $session . '.');
            }

            $students = (clone $studentQuery)
                ->orderBy('id')
                ->skip($offset)
                ->take($limit)
                ->get();
            // If no more students are left, return a completion message
            if ($students->isEmpty()) {
                return redirect('/status')->with('success', 'DE course registration is complete for ' . $session . '.');
            }

            // Process each student in the current batch
            foreach ($students as $student) {
                // Fetch courses for the student's program and level
                if (!$student->structure_id) {
                    continue;
                }
                $courseQuery = DB::table('program_course_registration')
                    ->where('program', $student->program)
                    ->where('structure_id', $student->structure_id)
                    ->where(function ($query) {
                        $query->where(function ($coreQuery) {
                            $coreQuery->where('level', '200')->where('type', 'CORE');
                        })->orWhere(function ($foundationQuery) {
                            $foundationQuery->where('level', '100')->where('de', '1');
                        });
                    });
                $courses = $courseQuery->orderBy('level')->orderBy('semester')->orderBy('code')->get();

                DB::transaction(function () use ($student, $session, $courses) {
                    StudentCourseRegistration::where(['username' => $student->username, 'session' => $session])->delete();

                    foreach ($courses as $course) {
                        StudentCourseRegistration::create([
                            'username' => $student->username,
                            'session' => $session,
                            'semester' => $course->semester,
                            'type' => $course->type,
                            'elective' => $course->elective ?? null,
                            'code' => $course->code,
                            'unit' => $course->unit,
                            'level' => $course->level,
                        ]);
                    }
                });

                // Prepare data for the next session
                $sr['username'] = $student->username;
                $sr['program'] = $student->program;
                $sr['session'] = $session;  // Updated session
                $sr['level'] = '200';  // Incremented level (or unchanged for Repeat/Pending)
                $sr['total_unit'] = 0;  // Carry forward total units
                $sr['product'] = 0;  // Carry forward grade points
                $sr['cgpa'] = 0;  // Carry forward CGPA
                $sr['status'] = null;  // Store the status for the next session

                try {
                    // Insert the new session record
                    DB::table('session_history')->insert($sr);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Handle duplicate entry error (if the record already exists)
                    if ($e->errorInfo[1] == 1062) {  // Duplicate entry error code
                        DB::table('session_history')
                            ->where(['session' => $session, 'username' => $student->username])
                            ->update($sr);
                    } else {
                        // Log other exceptions
                        \Log::error('Error inserting session history: ' . $e->getMessage());
                    }
                } catch (\Exception $e) {
                    // Handle other exceptions
                    \Log::error('General error inserting session history: ' . $e->getMessage());
                }
            }

            // Calculate the number of students processed so far
            $processedStudents = $offset + $students->count();
            $remainingStudents = $totalStudents - $processedStudents;

            // Calculate the new offset for the next batch
            // If all students are processed, return a completion message
            if ($processedStudents >= $totalStudents) {
                return redirect('/status')->with('success', 'DE course registration completed for ' . $session . '.');
            }

            return redirect('/register-courses-new-student?' . http_build_query([
                'session' => $session,
                'offset' => $offset + $limit,
            ]));
        } catch (\Exception $e) {
            \Log::error('Error registering courses for new students: ' . $e->getMessage());
            return redirect('/status')->with('error', 'DE course registration could not be completed. Please try again or contact support.');
        }
    }

    public function reRegister(Request $req)
    {
        // Ensure the user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Get the starting offset from the query parameter (default to 0 if not provided)
        $offset = max(0, (int) $req->input('offset', 0));
        $limit = 100;  // Number of records to process per request
        $session = trim((string) $req->input('session', ''));
        $program = trim((string) $req->input('program', ''));
        $level = trim((string) $req->input('level', ''));
        if ($session === '' || $program === '' || $level === '') {
            return redirect('/status')->with('error', 'Select a session, programme, and level before re-registering courses.');
        }
        $list_of_students = DB::table('session_history')
            ->where(['session' => $session, 'program' => $program, 'level' => $level])
            ->select('username')
            ->pluck('username')
            ->toArray();
        // dd($session);

        try {
            // Fetch the total number of students to process
            $totalStudents = Student::whereIn('username', $list_of_students)
                ->count();
            // dd($totalStudents);

            // If there are no students to process, return a completion message
            if ($totalStudents === 0) {
                return 'No students to process!';
            }

            // Fetch the next batch of students
            $students = Student::whereIn('username', $list_of_students)
                ->skip($offset)
                ->take($limit)
                ->get();

            // If no more students are left, return a completion message
            if ($students->isEmpty()) {
                return 'All students processed!';
            }

            // Process each student in the current batch
            foreach ($students as $student) { 

                $structureId = $student->structure_id;
                if (!$structureId) {
                    continue;
                }

                // Rebuild only this session from the student's curriculum structure.
                StudentCourseRegistration::where(['username' => $student->username, 'session' => $session])->delete();

                $courseQuery = DB::table('program_course_registration')
                    ->where('program', $student->program)
                    ->where('structure_id', $structureId);
                if (trim((string) $student->session_of_entry) === $session
                    && (int) $level === 200
                    && strtoupper(trim((string) $student->mode_of_entry)) === 'DE') {
                    $courseQuery->where(function ($query) use ($level) {
                        $query->where(function ($coreQuery) use ($level) {
                            $coreQuery->where('level', $level)->where('type', 'CORE');
                        })->orWhere(function ($foundationQuery) {
                            $foundationQuery->where('de', '1')->where('level', '100');
                        });
                    });
                } else {
                    $courseQuery->where('level', $level)->where('type', 'CORE');
                }
                $courses = $courseQuery->orderBy('level')->orderBy('semester')->orderBy('code')->get();

                // Insert new course registrations for the student
                foreach ($courses as $course) {
                    $courseData = [
                        'username' => $student->username,
                        'session' => $session,
                        'semester' => $course->semester,
                        'type' => $course->type,
                        'elective' => $course->elective ?? null,
                        'code' => $course->code,
                        'unit' => $course->unit,
                        'level' => $course->level,
                    ];

                    StudentCourseRegistration::insert($courseData);
                }
            }

            // Calculate the number of students processed so far
            $processedStudents = $offset + $students->count();
            $remainingStudents = $totalStudents - $processedStudents;
            $newOffset = $offset + $limit;
            $progressPercent = round(($processedStudents / $totalStudents) * 100);

            // If all students are processed, return a completion message
            if ($processedStudents >= $totalStudents) {
                return "
                    <html>
                    <head><title>Re-Registration Complete</title></head>
                    <body style='font-family: Arial, sans-serif; padding: 50px; text-align: center;'>
                        <h3 style='color: #28a745;'>✓ Re-Registration Complete</h3>
                        <p>Processed: {$totalStudents} / {$totalStudents} students</p>
                        <div style='width: 300px; margin: 20px auto; background: #eee; border-radius: 5px;'>
                            <div style='width: 100%; background: #28a745; height: 20px; border-radius: 5px;'></div>
                        </div>
                        <p style='color: #666;'>Redirecting to Status Page in 3 seconds...</p>
                        <script>
                            setTimeout(function() {
                                window.location.href = '/status';
                            }, 3000);
                        </script>
                    </body>
                    </html>
                ";
            }

            // Return styled progress page with auto-redirect
            return "
                <html>
                <head><title>Re-Registration in Progress...</title></head>
                <body style='font-family: Arial, sans-serif; padding: 50px; text-align: center;'>
                    <h3>Re-Registration in Progress</h3>
                    <p><strong>Session:</strong> {$session} | <strong>Program:</strong> {$program} | <strong>Level:</strong> {$level}</p>
                    <p>Processed: {$processedStudents} / {$totalStudents} students</p>
                    <p>Remaining: {$remainingStudents}</p>
                    <div style='width: 300px; margin: 20px auto; background: #eee; border-radius: 5px;'>
                        <div style='width: {$progressPercent}%; background: #007bff; height: 20px; border-radius: 5px;'></div>
                    </div>
                    <p><small>Please wait...</small></p>
                    <script>
                        setTimeout(function() {
                            window.location.href = '/re-register?offset={$newOffset}&session={$session}&program={$program}&level={$level}';
                        }, 500);
                    </script>
                </body>
                </html>
            ";
        } catch (\Exception $e) {
            \Log::error('Error re-registering student courses: ' . $e->getMessage());
            return redirect('/status')->with('error', 'Course re-registration could not be completed. Please review the selected session and try again, or contact support.');
        }
    }

    public function update(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $datas = $req->all();
        $id = $datas['id'];
        unset($datas['id']);
        unset($datas['_token']);
        $datas = array_map('strtoupper', $datas);
        DB::table($this->table)->where('id', $id)->update($datas);

        return redirect()->back()->with('success', 'Record Updated!!!');
    }

    public function elective(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $codes = $req->input('code');

        foreach ($codes as $key => $code) {
            if ($code != 'NIL') {
                $cod = explode(',', $code);
                $data = DB::table('program_course_registration')
                    ->where(['program' => session('program'), 'structure_id' => session('structure_id'), 'code' => $cod[0]])
                    ->get();
                foreach ($data as $row) {
                    $datass['username'] = session('id_number');
                    $datass['session'] = $req->session;
                    $datass['semester'] = $row->semester;
                    $datass['type'] = $row->type;
                    $datass['code'] = $row->code;
                    $datass['unit'] = $row->unit;
                    $datass['level'] = $row->level;
                    $datass['elective'] = $cod[1];

                    StudentCourseRegistration::updateOrCreate(
                        ['username' => session('id_number'), 'elective' => $cod[1], 'semester' => $row->semester],
                        $datass
                    );
                }
            }
        }
        return redirect()->back()->with('success', 'Record Created!!!');
    }

    public function getCourses(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (strpos(session('faculty'), '.PG') !== false) {
            return view('pdf/pg student registered courses', ['session' => $req->session]);
        } else {
            return view('pdf/student registered courses', ['session' => $req->session]);
        }
    }

    public function changeSemester(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $req->validate([
            'id' => ['required'],
            'semester' => ['required', 'in:FIRST,SECOND'],
        ]);

        $registration = StudentCourseRegistration::where('id', $req->id)
            ->where('username', session('id_number'))
            ->first();

        if (!$registration) {
            return redirect()->back()->with('error', 'That course registration could not be found.');
        }

        $courseQuery = DB::table('program_course_registration')
            ->where('program', session('program'))
            ->where('structure_id', session('structure_id'))
            ->where('code', $registration->code)
            ->where('level', $registration->level);
        if (!session('structure_id')) {
            return redirect()->back()->with('error', 'Your academic curriculum has not been assigned yet. Please contact your department before changing a course semester.');
        }
        $programmeCourse = $courseQuery->first();

        if (!$programmeCourse || (string) ($programmeCourse->change_semester ?? '0') !== '1') {
            return redirect()->back()->with('error', 'The semester for this course is fixed by your programme.');
        }

        $registration->update(['semester' => $req->semester]);

        return redirect()->back()->with('success', 'The course semester was updated successfully.');
    }

    public function delete(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Check if it's a bulk delete operation
        if ($req->has('ids')) {
            // Convert comma-separated string to array if needed
            $ids = is_array($req->ids) ? $req->ids : explode(',', $req->ids);

            // Count how many records are deleted
            $count = DB::table($this->table)->whereIn('id', $ids)->count();
            DB::table($this->table)->whereIn('id', $ids)->delete();

            return redirect()->back()->with('success', $count . ' records deleted successfully');
        } else if ($req->has('id')) {
            // Single record delete
            DB::table($this->table)->where('id', $req->id)->delete();
            return redirect()->back()->with('success', 'Record deleted successfully');
        } else {
            return redirect()->back()->with('error', 'No records selected for deletion');
        }
    }

    public function deleteMyCourse(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $username = session('id_number');

        // Check if it's a bulk delete operation
        if ($req->has('ids')) {
            // Convert comma-separated string to array if needed
            $ids = is_array($req->ids) ? $req->ids : explode(',', $req->ids);

            // Count how many records are deleted
            $count = StudentCourseRegistration::whereIn('id', $ids)->where('username', $username)->count();
            StudentCourseRegistration::whereIn('id', $ids)->where('username', $username)->delete();

            return redirect()->back()->with('success', $count . ' records deleted successfully');
        } else if ($req->has('id')) {
            // Single record delete
            StudentCourseRegistration::where('id', $req->id)->where('username', $username)->delete();
            return redirect()->back()->with('success', 'Record deleted successfully');
        } else {
            return redirect()->back()->with('error', 'No records selected for deletion');
        }
    }
}
