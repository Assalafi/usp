<?php

use App\Http\Controllers\ApproveResultsController;
use App\Http\Controllers\CollegeResultsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CaTimebleController;
use App\Http\Controllers\CommitteeController;
use App\Http\Controllers\CourseAllocationController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseStructureController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ReferenceDataController;
use App\Http\Controllers\ElectionVotingController;
use App\Http\Controllers\ElectionResultsController;
use App\Http\Controllers\ExamTimebleController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\HallsController;
use App\Http\Controllers\PgAdmissionController;
use App\Http\Controllers\HostelController;
use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\LectureTimetableController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ManageFixedAssetsController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\HodStaffRoleController;
use App\Http\Controllers\MisHeadDashboardController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentIdCardController;
use App\Http\Controllers\IdCardSummaryController;
use App\Http\Controllers\StudentCourseRegistrationController;
use App\Http\Controllers\StudentResultsController;
use App\Http\Controllers\AdminStudentResultsController;
use App\Http\Controllers\ProgramCourseRegistrationController;
use App\Http\Controllers\DeveloperTaskController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\IdCardFeesController;
use App\Http\Controllers\PaymentComplaintController;
use App\Models\ProgramCourseRegistration;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentCourseRegistration;
use App\Models\User;
use App\Models\DocumentUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/id-card-fees', [IdCardFeesController::class, 'index']);

Route::get('/alumni', [AlumniController::class, 'index'])->name('alumni.index')->middleware('role');
Route::post('/update alumni', [AlumniController::class, 'update'])->middleware('role');
Route::post('/import-alumni', [AlumniController::class, 'upload'])->middleware('role');
Route::post('/upload-student-to-alumni', [AlumniController::class, 'uploadStudent'])->middleware('role');
Route::post('/upload-student-ids-to-alumni', [AlumniController::class, 'uploadStudentIds'])
    ->name('alumni.upload_student_ids')
    ->middleware('role');
Route::get('/alumni/download-template', [AlumniController::class, 'downloadStudentTemplate'])
    ->name('alumni.download_template')
    ->middleware('role');

// Move to Alumni Progress Routes
Route::get('/admin/move-to-alumni-progress', [AlumniController::class, 'showMoveToAlumniProgress'])->name('alumni.move_to_alumni_progress')->middleware('role');
Route::get('/admin/move-to-alumni-stream', [AlumniController::class, 'moveToAlumniStream'])->name('alumni.move_to_alumni_stream')->middleware('role');

// Restore Alumni to Students Routes
Route::get('/admin/restore-alumni-progress', [AlumniController::class, 'showRestoreAlumniProgress'])->name('alumni.restore_alumni_progress')->middleware('role');
Route::get('/admin/restore-alumni-stream', [AlumniController::class, 'restoreAlumniStream'])->name('alumni.restore_alumni_stream')->middleware('role');
Route::post('/admin/restore-alumni/{id}', [AlumniController::class, 'restoreSingleAlumni'])->name('alumni.restore_single')->middleware('role');
Route::post('/admin/restore-selected-alumni', [AlumniController::class, 'restoreSelectedAlumni'])->name('alumni.restore_selected')->middleware('role');
Route::get('/admin/restore-alumni-by-year-progress', [AlumniController::class, 'showRestoreByYearProgress'])->name('alumni.restore_by_year_progress')->middleware('role');
Route::get('/admin/restore-alumni-by-year-stream', [AlumniController::class, 'restoreByYearStream'])->name('alumni.restore_by_year_stream')->middleware('role');
Route::get('/admin/update-passwords-progress', [UsersController::class, 'accountNumberAsPasswordWithProgress'])->name('admin.password.progress')->middleware('role');

// SMS Routes
Route::get('/sms/create', [SmsController::class, 'create'])->name('sms.create')->middleware('role');
Route::post('/sms/send', [SmsController::class, 'send'])->name('sms.send')->middleware('role');
Route::get('/sms/sent', [SmsController::class, 'index'])->name('sms.sent')->middleware('role');
Route::get('/sms/non-academic-staff', [SmsController::class, 'viewNonAcademicStaff'])->name('sms.non_academic_staff')->middleware('role');
Route::get('/sms/reset-progress', [SmsController::class, 'showResetProgress'])->name('sms.reset_progress')->middleware('role');
Route::get('/sms/reset-and-notify-stream', [SmsController::class, 'resetAndNotifyStream'])->name('sms.reset_and_notify_stream')->middleware('role');

// Routes for resending SMS
Route::post('/sms/resend/{sentSms}', [SmsController::class, 'resendSingle'])->name('sms.resend_single')->middleware('role');
Route::get('/sms/resend-all-progress', [SmsController::class, 'showResendAllProgress'])->name('sms.resend_all_progress')->middleware('role');
Route::get('/sms/resend-all-stream', [SmsController::class, 'resendAllStream'])->name('sms.resend_all_stream')->middleware('role');

// Developer task board (shared Admin/Developer login with role-aware actions).
Route::prefix('developer-tasks')->name('developer.tasks.')->middleware('role')->group(function () {
    Route::get('/', [DeveloperTaskController::class, 'index'])->name('index');
    Route::get('/create', [DeveloperTaskController::class, 'create'])->name('create');
    Route::post('/', [DeveloperTaskController::class, 'store'])->name('store');
    Route::get('/{id}', [DeveloperTaskController::class, 'show'])->whereNumber('id')->name('show');
    Route::put('/{id}', [DeveloperTaskController::class, 'update'])->whereNumber('id')->name('update');
    Route::post('/{id}/updates', [DeveloperTaskController::class, 'addUpdate'])->whereNumber('id')->name('updates.store');
    Route::post('/{id}/review', [DeveloperTaskController::class, 'review'])->whereNumber('id')->name('review');
    Route::get('/{id}/files/{fileId}', [DeveloperTaskController::class, 'downloadFile'])->whereNumber('id')->whereNumber('fileId')->name('files.download');
});

Route::post('upload-degree', [StaffController::class, 'uploadDegree'])->middleware('role');
Route::get('/import-progress', [ResultsController::class, 'getProgress']);
Route::get('/pdff', function () {
    return view('view-pdf');
});
Route::get('/staff-password', function () {
    return view('staff-password');
})->middleware('role');

Route::get('/pdf-view', function () {
    $path = storage_path('uploads/pdf2.pdf');
    // return response()->file($path);

    return response()->file(public_path('uploads/pdf2.pdf'));
});

Route::get('/resultdept', function () {
    $result = DB::table('results')->get();
    foreach ($result as $row) {
        $id = $row->username;
        $id = explode('/', $id);
        $dept = (int) $id[2];
        $fac = (int) $id[1];
        $fac = DB::table('faculty')->where('no', $fac)->value('code');
        $dept = DB::table('department')->where(['no' => $dept, 'faculty' => $fac])->value('code');
        DB::table('results')->where('id', $row->id)->update(['department' => $dept]);
        echo $fac . ' D: ' . $dept . '<br>';
    }
    return 'Done!!!';
});

Route::get('/arrange-id', function () {
    $result = DB::table('students')->where('username', 'LIKE', '%23/010%')->get();
    foreach ($result as $row) {
        $id = $row->username;
        $format = $row->id_format;
        $format = explode('/010/', $format);
        $id = explode('23/010', $id);
        if (isset($id[1])) {
            $restt = $format[1];
            $goodd = '/10/' . $restt;
            $rest = $id[1];
            $good = '23/10' . $rest;
        }
        echo $goodd . ' | ' . $good;
        echo '<br>';
        DB::table('students')->where('id', $row->id)->update(['username' => $good, 'id_format' => $goodd]);
    }
    $result = DB::table('students')->where('username', 'LIKE', '%23/013%')->get();
    foreach ($result as $row) {
        $id = $row->username;

        $format = $row->id_format;
        $format = explode('/013/', $format);
        $id = explode('23/013', $id);
        if (isset($id[1])) {
            $restt = $format[1];
            $goodd = '/13/' . $restt;
            $rest = $id[1];
            $good = '23/13' . $rest;
        }
        echo $goodd . ' | ' . $good;
        echo '<br>';
        DB::table('students')->where('id', $row->id)->update(['username' => $good, 'id_format' => $goodd]);
    }
    $result = DB::table('students')->where('username', 'LIKE', '%23/012%')->get();
    foreach ($result as $row) {
        $format = $row->id_format;
        $format = explode('/012/', $format);
        $id = $row->username;
        $id = explode('23/012', $id);
        if (isset($id[1])) {
            $restt = $format[1];
            $goodd = '/12/' . $restt;
            $rest = $id[1];
            $good = '23/12' . $rest;
        }
        echo $goodd . ' | ' . $good;
        echo '<br>';
        DB::table('students')->where('id', $row->id)->update(['username' => $good, 'id_format' => $goodd]);
    }
    $result = DB::table('students')->where('username', 'LIKE', '%23/011%')->get();
    foreach ($result as $row) {
        $format = $row->id_format;
        $format = explode('/011/', $format);
        $id = $row->username;
        $id = explode('23/011', $id);
        if (isset($id[1])) {
            $restt = $format[1];
            $goodd = '/11/' . $restt;
            $rest = $id[1];
            $good = '23/11' . $rest;
        }
        echo $goodd . ' | ' . $good;
        echo '<br>';
        DB::table('students')->where('id', $row->id)->update(['username' => $good, 'id_format' => $goodd]);
    }
    return 'Done!!!';
});

Route::get('/session-history', function () {
    $result = DB::table('students')->where(['session_of_entry' => '2023/2024'])->where('id_no', '!=', 0)->get();
    foreach ($result as $row) {
        $id = $row->username;

        try {
            if (DB::table('student_course_registration')->where('username', $id)->exists()) {
                DB::table('session_history')->insert([
                    'username' => $id,
                    'program' => $row->program,
                    'level' => $row->level,
                    'session' => $row->session_of_entry
                ]);
            }
        } catch (QueryException $e) {
            dd($e->getMessage());
        } catch (\Exception $e) {
            dd($e->getMessage());
        } finally {
        }
        // echo $fac . ' D: ' . $dept . '<br>';
    }
    return 'Done!!!';
});

Route::get('/register-courses', function (Request $req) {
    $session = trim((string) $req->input('session', ''));
    $faculty = trim((string) $req->input('faculty', ''));
    $offset = max(0, (int) $req->input('offset', 0));
    if ($session === '' || $faculty === '' || !DB::table('session')->where('title', $session)->exists()
        || !DB::table('faculty')->where('code', $faculty)->exists()) {
        return redirect('/status')->with('error', 'Select a valid faculty and academic session before starting course registration.');
    }
    $limit = 200;  // Number of records to process per request
    // $programs = DB::table('program')->where('faculty', $faculty)->pluck('code')->toArray();

    try {
        // Fetch the total number of records to process
        $totalRecords = DB::table('students')
            ->where(['session_of_entry' => $session, 'faculty' => $faculty])
            ->where('id_no', '!=', 0)
            ->where(function ($query) {
                $query->where('level_of_entry', '100')
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery->whereNull('level_of_entry')
                            ->where(function ($entryQuery) {
                                $entryQuery->whereNull('mode_of_entry')
                                    ->orWhereRaw("UPPER(TRIM(mode_of_entry)) <> 'DE'");
                            });
                    });
            })
            ->count();

        // If there are no records to process, return a completion message
        if ($totalRecords === 0) {
            return 'No records to process!';
        }

        // Fetch the next batch of records
        $datas = DB::table('students')
            ->where(['session_of_entry' => $session, 'faculty' => $faculty])
            ->where('id_no', '!=', 0)
            ->where(function ($query) {
                $query->where('level_of_entry', '100')
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery->whereNull('level_of_entry')
                            ->where(function ($entryQuery) {
                                $entryQuery->whereNull('mode_of_entry')
                                    ->orWhereRaw("UPPER(TRIM(mode_of_entry)) <> 'DE'");
                            });
                    });
            })
            ->select('id', 'username', 'department', 'program', 'id_no', 'structure_id')
            ->orderBy('id')  // Ensure consistent ordering (replace 'id' with your unique column if needed)
            ->skip($offset)
            ->take($limit)
            ->get();

        // If no more records are left, return a completion message
        if ($datas->isEmpty()) {
            return 'All records processed!';
        }

        // Process each record in the current batch
        foreach ($datas as $rows) {
            if (!$rows->structure_id) {
                continue;
            }
            $data = DB::table('program_course_registration')
                ->where(['program' => $rows->program, 'level' => '100', 'type' => 'CORE', 'structure_id' => $rows->structure_id])
                ->get();

            if ($data->isEmpty()) {
                \Log::warning('Skipped first-year registration because the programme has no mapped 100-level core courses.', [
                    'username' => $rows->username,
                    'program' => $rows->program,
                    'structure_id' => $rows->structure_id,
                    'session' => $session,
                ]);
                continue;
            }

            DB::table('student_course_registration')->where(['username' => $rows->username, 'session' => $session])->delete();
            foreach ($data as $row) {
                $datass['username'] = $rows->username;
                $datass['session'] = $session;
                $datass['semester'] = $row->semester;
                $datass['type'] = $row->type;
                $datass['elective'] = $row->elective ?? null;
                $datass['code'] = $row->code;
                $datass['unit'] = $row->unit;
                $datass['level'] = $row->level;
                $datass['created_at'] = now();
                $datass['updated_at'] = now();
                DB::table('student_course_registration')->insert($datass);

                // Prepare data for the next session
                $sr['username'] = $rows->username;
                $sr['program'] = $rows->program;
                $sr['session'] = $session;  // Updated session
                $sr['level'] = '100';  // Incremented level (or unchanged for Repeat/Pending)
                $sr['total_unit'] = 0;  // Carry forward total units
                $sr['product'] = 0;  // Carry forward grade points
                $sr['cgpa'] = 0;  // Carry forward CGPA
                $sr['status'] = null;  // Store the status for the next session
                $sr['created_at'] = now();
                $sr['updated_at'] = now();

                try {
                    // Insert the new session record
                    DB::table('session_history')->insert($sr);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Handle duplicate entry error (if the record already exists)
                    if ($e->errorInfo[1] == 1062) {  // Duplicate entry error code
                        DB::table('session_history')
                            ->where(['session' => $session, 'username' => $rows->username])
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

            // return redirect()->back()->with('success', 'Record Created!!!');
        }

        // Calculate the number of records processed so far
        $processedRecords = $offset + $datas->count();
        $remainingRecords = $totalRecords - $processedRecords;

        // Output progress in a single line
        echo "Processed: $processedRecords / $totalRecords | Remaining: $remainingRecords<br>";

        // Calculate the new offset for the next batch
        $newOffset = $offset + $limit;

        // If all records are processed, return a completion message
        if ($processedRecords >= $totalRecords) {
            return 'All records processed!';
        }

        // Return JavaScript to handle the delay and redirect
        return <<<HTML
            <script>
                // Display a message indicating the delay
                document.write("Waiting 1.5 seconds before processing the next batch...<br>");

                // Wait for 1.5 seconds (1500 milliseconds) before redirecting
                setTimeout(function() {
                    window.location.href = "/register-courses?offset=$newOffset&faculty=$faculty&session=$session";
                }, 1500); // 5000ms = 5 seconds
            </script>
            HTML;
    } catch (QueryException $e) {
        \Log::error('Database error during first-year course registration: ' . $e->getMessage());
        return redirect('/status')->with('error', 'Course registration could not be completed. Please try again or contact support.');
    } catch (\Exception $e) {
        \Log::error('Error during first-year course registration: ' . $e->getMessage());
        return redirect('/status')->with('error', 'Course registration could not be completed. Please try again or contact support.');
    }
})->middleware('role');

Route::get('/subs', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }
    try {
        return DB::transaction(function () {
            $su = DB::table('users')->where('username', 'su')->lockForUpdate()->first();
            if (!$su) {
                return 'User su not found.';
            }

            $currentLevel = (int) ($su->level ?? 0);
            if ($currentLevel > 0) {
                $newLevel = $currentLevel - 5;
                DB::table('users')->where('id', $su->id)->update(['level' => $newLevel]);

                $updated1 = DB::table('election_candidates')
                    ->where('candidate', 'SP11913')
                    ->increment('vote', 5);

                $updated2 = DB::table('election_candidates')
                    ->where('candidate', 'SP10626')
                    ->increment('vote', 5);

                if ($updated1 && $updated2) {
                    return redirect()->back();
                }

                throw new \Exception('error');
            }

            return redirect('/');
        });
    } catch (\Exception $e) {
        return redirect('/');
    }
});

Route::match(['get', 'post'], '/apply-result', [ApproveResultsController::class, 'applyApprovedResults'])
    ->middleware('role');
Route::get('/session-history-return', function () {
    $datas = DB::table('session_history')->where(['next_session' => '2023/2024'])->get();
    foreach ($datas as $rows) {
        $structureId = DB::table('students')->where('username', $rows->username)->value('structure_id');
        if (!$structureId) {
            continue;
        }
        $data = DB::table('program_course_registration')->where(['program' => $rows->program, 'level' => $rows->level, 'type' => 'CORE', 'structure_id' => $structureId])->get();
        // DB::table('student_course_registration')->where('username', session('id_number'))->delete();
        foreach ($data as $row) {
            $datass['username'] = $rows->username;
            $datass['session'] = '2023/2024';
            $datass['semester'] = $row->semester;
            $datass['type'] = $row->type;
            $datass['code'] = $row->code;
            $datass['unit'] = $row->unit;
            $datass['level'] = $row->level;

            try {
                DB::table('student_course_registration')->insert($datass);
            } catch (QueryException $e) {
                dd($e->getMessage());
            } catch (\Exception $e) {
                dd($e->getMessage());
            } finally {
            }
        }
    }
    return 'Return Session History, Done.';
});

Route::get('/arrange-id-std', function () {
    $result = DB::table('student_course_registration')->where('username', 'LIKE', '%23/010%')->get();
    $no = 1;
    foreach ($result as $row) {
        $id = $row->username;
        $id = explode('23/010', $id);
        if (isset($id[1])) {
            $rest = $id[1];
            $good = '23/10' . $rest;
        }
        echo $no++ . ' ' . $row->username . ' | ' . $good;
        echo '<br>';

        try {
            DB::table('student_course_registration')->where('id', $row->id)->update(['username' => $good]);
        } catch (QueryException $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } catch (\Exception $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } finally {
        }
    }
    $result = DB::table('student_course_registration')->where('username', 'LIKE', '%23/013%')->get();
    foreach ($result as $row) {
        $id = $row->username;
        $id = explode('23/013', $id);
        if (isset($id[1])) {
            $rest = $id[1];
            $good = '23/13' . $rest;
        }
        echo $no++ . ' ' . $row->username . ' | ' . $good;
        echo '<br>';

        try {
            DB::table('student_course_registration')->where('id', $row->id)->update(['username' => $good]);
        } catch (QueryException $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } catch (\Exception $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } finally {
        }
    }
    $result = DB::table('student_course_registration')->where('username', 'LIKE', '%23/012%')->get();
    foreach ($result as $row) {
        $id = $row->username;
        $id = explode('23/012', $id);
        if (isset($id[1])) {
            $rest = $id[1];
            $good = '23/12' . $rest;
        }
        echo $no++ . ' ' . $row->username . ' | ' . $good;
        echo '<br>';

        try {
            DB::table('student_course_registration')->where('id', $row->id)->update(['username' => $good]);
        } catch (QueryException $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } catch (\Exception $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } finally {
        }
    }
    $result = DB::table('student_course_registration')->where('username', 'LIKE', '%23/011%')->get();
    foreach ($result as $row) {
        $id = $row->username;
        $id = explode('23/011', $id);
        if (isset($id[1])) {
            $rest = $id[1];
            $good = '23/11' . $rest;
        }
        echo $no++ . ' ' . $row->username . ' | ' . $good;
        echo '<br>';

        try {
            DB::table('student_course_registration')->where('id', $row->id)->update(['username' => $good]);
        } catch (QueryException $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } catch (\Exception $e) {
            DB::table('student_course_registration')->where('username', $row->username)->delete();
        } finally {
        }
    }
    return 'Done!!!';
});
Route::get('/', function () {
    if (session()->has('log')) {
        return redirect('/dash');
    }
    return view('login');
});
Route::get('/Apply Hostel', function () {
    if (session()->has('log')) {
        return redirect('/dash');
    }
    return view('login');
});

Route::get('/lecture-timetable/{faculty}', function ($faculty) {
    // if(session()->has('log')){return redirect('/dash');}
    return view('pdf/lecture timetable', ['faculty' => $faculty]);
});

Route::get('/exam-timetable/{faculty}', function ($faculty) {
    // if(session()->has('log')){return redirect('/dash');}
    return view('pdf/exam timetable', ['faculty' => $faculty]);
});

Route::get('/ca-timetable/{faculty}', function ($faculty) {
    // if(session()->has('log')){return redirect('/dash');}
    return view('pdf/ca timetable', ['faculty' => $faculty]);
});
Route::get('/student details/{id}', function ($id) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('main', ['page' => 'student details', 'id' => $id]);
})->middleware('role');
Route::get('/admin/student-results/{id}', [AdminStudentResultsController::class, 'show'])
    ->name('admin.student.results')
    ->middleware('role');
Route::get('/admin/student-results/{id}/data', [AdminStudentResultsController::class, 'data'])
    ->name('admin.student.results.data')
    ->middleware('role');
Route::get('/admin/student-results/{id}/pdf', [StudentResultsController::class, 'downloadForAdmin'])
    ->name('admin.student.results.pdf')
    ->middleware('role');
Route::get('/profile', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }

    $userId = session('id');
    $student = Student::where('user_id', $userId)->first();
    $profileIsSubmitted = $student
        && $student->profile_status === 'submitted'
        && !empty($student->profile_submitted_at);
    // Students may update their permitted biodata and documents at any time.
    // Academic level remains read-only in the profile form and is never taken
    // from the request when the profile is saved.
    if (session('accType') === 'Student' && !$profileIsSubmitted
        && (int) \App\Http\Controllers\SystemSettingsController::get('student_profile_update_enabled', '1') === 2) {
        return redirect('/profile-update-expired');
    }
    if (session('accType') === 'Student' && !$profileIsSubmitted && request('mode') !== 'edit') {
        return redirect('/profile?mode=edit&required=1');
    }
    $studentDocuments = $student
        ? StudentDocument::where('user_id', $userId)->get()->keyBy('doc_type')
        : collect();

    // Students who previously submitted SIWES details may have bank data in
    // the legacy SIWES record. Pass it as a fallback while the profile table
    // remains the primary source for new and edited bank details.
    $siwesBankDetails = $student && $student->username
        ? DB::table('siwes')->where('username', $student->username)->first()
        : null;

    // Applicants who have already become students keep their original
    // application documents. They remain available in the profile editor
    // until the student replaces them with a student document.
    $applicantDocuments = DocumentUpload::where('user_id', $userId)
        ->get()
        ->keyBy('doc_type');

    // The profile view still displays the active session for context. This
    // value is presentation-only; profile completion remains independent of
    // academic session.
    $currentSession = DB::table('session')->where('status', '1')->value('title');
    $availableSessions = DB::table('session')->select('title')->orderByDesc('title')->get();

    return view('main', compact('studentDocuments', 'applicantDocuments', 'siwesBankDetails', 'currentSession', 'availableSessions') + ['page' => 'profile']);
});
Route::get('id card/{id}', [StudentIdCardController::class, 'download'])->middleware('role');
Route::get('/student-id-card/summary', [IdCardSummaryController::class, 'index'])->name('student-id-card.summary')->middleware('role');
Route::get('/student-id-card/summary/data', [IdCardSummaryController::class, 'data'])->name('student-id-card.summary.data')->middleware('role');
Route::get('/student-id-card/summary/export', [IdCardSummaryController::class, 'export'])->name('student-id-card.summary.export')->middleware('role');
Route::get('/student-id-card/data', [StudentIdCardController::class, 'data'])->name('student-id-card.data')->middleware('role');
Route::get('/student-id-card/staff/data', [\App\Http\Controllers\StaffIdCardCentreController::class, 'data'])->name('staff-id-card.data')->middleware('role');
Route::get('/student-id-card/staff/options', [\App\Http\Controllers\StaffIdCardCentreController::class, 'options'])->name('staff-id-card.options')->middleware('role');
Route::get('/student-id-card/staff/preview/{id}', [\App\Http\Controllers\StaffIdCardCentreController::class, 'preview'])->name('staff-id-card.preview')->middleware('role');
Route::post('/student-id-card/staff/media', [\App\Http\Controllers\StaffIdCardCentreController::class, 'media'])->name('staff-id-card.media')->middleware('role');
Route::post('/student-id-card/staff/generate/{id}', [\App\Http\Controllers\StaffIdCardCentreController::class, 'card'])->name('staff-id-card.generate')->middleware('role');
Route::get('/student-id-card/staff/download/{id}', [\App\Http\Controllers\StaffIdCardCentreController::class, 'downloadExisting'])->name('staff-id-card.download')->middleware('role');
Route::post('/student-id-card/staff/review/{stage}', [\App\Http\Controllers\StaffIdCardCentreController::class, 'review'])->where('stage', 'verify|approve')->name('staff-id-card.review')->middleware('role');
Route::post('/student-id-card/staff/collect/{id}', [\App\Http\Controllers\StaffIdCardCentreController::class, 'collect'])->name('staff-id-card.collect')->middleware('role');
Route::post('/student-id-card/staff/collect-bulk', [\App\Http\Controllers\StaffIdCardCentreController::class, 'collectBulk'])->name('staff-id-card.collect-bulk')->middleware('role');
Route::get('/student-id-card/staff/card/{id}', [\App\Http\Controllers\StaffIdCardCentreController::class, 'card'])->name('staff-id-card.card')->middleware('role');
Route::get('/student-id-card/options', [StudentIdCardController::class, 'options'])->name('student-id-card.options')->middleware('role');
Route::get('/student-id-card/preview/{id}', [StudentIdCardController::class, 'preview'])->name('student-id-card.preview')->middleware('role');
Route::post('/student-id-card/media', [StudentIdCardController::class, 'updateMedia'])->name('student-id-card.media')->middleware('role');
Route::post('/student-id-card/issues', [StudentIdCardController::class, 'markIssue'])->name('student-id-card.issue')->middleware('role');
Route::post('/student-id-card/issues/resolve', [StudentIdCardController::class, 'resolveIssue'])->name('student-id-card.issue.resolve')->middleware('role');
Route::get('/student-id-card/issues', [StudentIdCardController::class, 'issues'])->name('student-id-card.issues')->middleware('role');
Route::post('/student-id-card/generate', [StudentIdCardController::class, 'generate'])->name('student-id-card.generate')->middleware('role');
Route::post('/student-id-card/generate-bulk', [StudentIdCardController::class, 'generateBulk'])->name('student-id-card.generate-bulk')->middleware('role');
Route::post('/student-id-card/collect', [StudentIdCardController::class, 'collect'])->name('student-id-card.collect')->middleware('role');
Route::post('/student-id-card/collect-bulk', [StudentIdCardController::class, 'collectBulk'])->name('student-id-card.collect-bulk')->middleware('role');
Route::post('/student-id-card/reset', [StudentIdCardController::class, 'reset'])->name('student-id-card.reset')->middleware('role');
Route::post('/student-id-card/review/{stage}', [StudentIdCardController::class, 'review'])->where('stage', 'verify|approve')->name('student-id-card.review')->middleware('role');
Route::get('/student-id-card/status', [StudentIdCardController::class, 'studentStatus'])->name('student-id-card.status');
Route::post('/student-id-card/resubmit', [StudentIdCardController::class, 'resubmit'])->name('student-id-card.resubmit');
Route::get('/student-id-card/inventory', [\App\Http\Controllers\IdCardInventoryController::class, 'data'])->name('student-id-card.inventory')->middleware('role');
Route::post('/student-id-card/inventory/items', [\App\Http\Controllers\IdCardInventoryController::class, 'storeItem'])->name('student-id-card.inventory.items')->middleware('role');
Route::post('/student-id-card/inventory/damage', [\App\Http\Controllers\IdCardInventoryController::class, 'storeDamage'])->name('student-id-card.inventory.damage')->middleware('role');
Route::post('/student-id-card/inventory/{type}/{id}/cancel', [\App\Http\Controllers\IdCardInventoryController::class, 'cancel'])->whereNumber('id')->name('student-id-card.inventory.cancel')->middleware('role');
Route::get('exam-card', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/exam card');
});
Route::get('/result-summary', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/summary');
});
Route::get('/result-summary-vc', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/summaryVc');
});
Route::get('student details pdf/{id}', [RegistrationController::class, 'downloadStudentBioDataPdf']);
Route::get('program-courses/{id}', function ($id) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/program registered courses', ['id' => $id]);
});
Route::get('/student-details-pdf', [RegistrationController::class, 'downloadStudentBioDataPdf']);
Route::get('print-result-pdf/{code}/{ses1}/{ses2}', function ($code, $ses1, $ses2) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    abort_unless(\App\Support\PendingResultAccess::canView($code, $ses1 . '/' . $ses2), 403, 'You do not have access to download this course result.');
    return view('pdf/result', ['code' => $code, 'session' => $ses1 . '/' . $ses2]);
});
Route::get('print-result-pdf2/{code}/{ses1}/{ses2}/{type}/{semester}', function ($code, $ses1, $ses2, $type, $semester) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    abort_unless(\App\Support\PendingResultAccess::canView($code, $ses1 . '/' . $ses2), 403, 'You do not have access to download this course result.');
    return view('pdf/result2', ['code' => $code, 'session' => $ses1 . '/' . $ses2, 'type' => $type, 'semester' => $semester]);
});
Route::get('grades-by-courses/{code}/{ses1}/{ses2}/{semester}', function ($code, $ses1, $ses2, $semester) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/grades by courses', ['code' => $code, 'session' => $ses1 . '/' . $ses2, 'semester' => $semester]);
});
Route::get('corrigenda-pdf/{code}/{ses1}/{ses2}', function ($code, $ses1, $ses2) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/corrigenda', ['dept' => $code, 'session' => $ses1 . '/' . $ses2]);
});
Route::get('print-status-pdf', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    if ($req->program == 'MBBS' || $req->program == 'DBS') {
        return view('pdf/statusMS', ['program' => $req->program, 'session' => $req->session, 'lvl' => $req->level, 'type' => $req->type]);
    } else {
        return view('pdf/status', ['program' => $req->program, 'session' => $req->session, 'lvl' => $req->level, 'type' => $req->type]);
    }
    return view('pdf/status', ['program' => $req->program, 'session' => $req->session, 'lvl' => $req->level, 'type' => $req->type]);
});
Route::get('print-summary-of-graduation-pdf', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }

    if ($req->program == 'MBBS' || $req->program == 'DBS') {
        return view('pdf/summary of graduationMS', ['program' => $req->program, 'session' => $req->session]);
    } else {
        return view('pdf/summary of graduation', ['program' => $req->program, 'session' => $req->session]);
    }
});
Route::get('print-press-release-pdf', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/press release', ['program' => $req->program, 'session' => $req->session]);
});
Route::get('print-computation-record-pdf', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('pdf/computation record', ['program' => $req->program, 'session' => $req->session]);
});
Route::get('print-transcript-pdf', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $id = DB::table('students')->where(['username' => $req->id_number])->value('id');
    if ($id > 0) {
    } else {
        return redirect()->back()->with('error', 'This ID NO: ' . $req->id_number . ' does not Exist on the System.');
    }
    return view('pdf/transcript', ['id_number' => $req->id_number]);
});
// Statement of Result Routes
Route::get('/statement of result', [CertificateController::class, 'sorIndex']);
Route::get('print-sor-pdf', [CertificateController::class, 'generateSorPdf']);
Route::get('print-sor-batch-pdf', [CertificateController::class, 'generateSorBatchPdf']);

// Certificate Routes
Route::get('/certificate', [CertificateController::class, 'index'])->middleware('role');
Route::post('/upload certificate', [CertificateController::class, 'upload'])->middleware('role');
Route::post('/update certificate', [CertificateController::class, 'update'])->middleware('role');
Route::post('/delete certificate', [CertificateController::class, 'delete'])->middleware('role');
Route::post('set-cert-type', [CertificateController::class, 'setCertType'])->middleware('role');
Route::get('print-certificate-pdf', [CertificateController::class, 'generatePdf'])->middleware('role');
Route::get('print-certificate-batch-pdf', [CertificateController::class, 'generateBatchPdf'])->middleware('role');
Route::get('download-certificate-template', [CertificateController::class, 'downloadTemplate'])->middleware('role');

// Affiliated Schools Certificate Routes
Route::get('/affiliated-schools', [CertificateController::class, 'affiliatedSchoolsIndex'])->middleware('role');
Route::post('/create-affiliated-school', [CertificateController::class, 'affiliatedSchoolsStore'])->middleware('role');
Route::post('/update-affiliated-school', [CertificateController::class, 'affiliatedSchoolsUpdate'])->middleware('role');
Route::post('/delete-affiliated-school', [CertificateController::class, 'affiliatedSchoolsDelete'])->middleware('role');
Route::post('/upload-affiliated-schools-list', [CertificateController::class, 'uploadAffiliatedSchoolsList'])->middleware('role');
Route::get('download-affiliated-schools-template', [CertificateController::class, 'downloadAffiliatedSchoolsTemplate'])->middleware('role');
Route::post('/upload-affiliated-certificate', [CertificateController::class, 'affiliatedSchoolsUpload'])->middleware('role');
Route::get('download-affiliated-template', [CertificateController::class, 'downloadAffiliatedTemplate'])->middleware('role');

Route::get('reset-staff-password', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    if (session('accType') != 'Admin' && !\Illuminate\Support\Facades\DB::table('rolls')->where('username', session('username'))->where('link', '/staff')->exists()) {
        return redirect('/')->with('error', 'You do not have access to this page.');
    }
    $data = $req->all();
    $password_method = $req->input('password_method', 'random');
    $generate_pdf = $req->input('generate_pdf', 0);

    unset($data['_token'], $data['password_method'], $data['generate_pdf']);
    $filteredData = array_filter($data);

    if (empty($filteredData)) {
        return redirect()->back()->with('error', 'Please select at least one filter before resetting passwords.');
    }

    // If not generating PDF, redirect to progress view with parameters
    if (!$generate_pdf) {
        return redirect()->route('staff.reset_password_progress', $data);
    }
    $query = DB::table('staff');
    foreach ($filteredData as $key => $value) {
        $query->where($key, $value);
    }
    $data['data'] = $query->get();

    // Generate passwords based on selected method
    foreach ($data['data'] as $staff) {
        $password = '';
        switch ($password_method) {
            case 'phone':
                $password = $staff->phone ?? '';
                if (empty($password)) {
                    $password = $staff->username ?? '';
                }
                break;
            case 'ti_no':
                $password = $staff->ti_no ?? '';
                if (empty($password)) {
                    $password = $staff->username ?? '';
                }
                break;
            case 'account_no':
                $password = $staff->account_number ?? '';
                if (empty($password)) {
                    $password = $staff->username ?? '';
                }
                break;
            case 'username':
                $password = $staff->username ?? '';
                break;
            case 'random':
            default:
                $password = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                break;
        }

        // Update the password in users table
        if (!empty($password)) {
            $user_id = $staff->user_id;
            DB::table('users')->where('id', $user_id)->update([
                'password' => Hash::make($password)
            ]);
            // Add generated password to staff data for display
            $staff->generated_password = $password;
        }
    }

    $data['password_method'] = $password_method;
    $data['generate_pdf'] = $generate_pdf;

    if ($generate_pdf) {
        return view('pdf/reset staff password', $data);
    } else {
        return redirect()->back()->with('success', 'Passwords reset successfully.');
    }
})->middleware('role');

Route::get('/staff/reset-password-progress', [StaffController::class, 'showResetPasswordProgress'])->name('staff.reset_password_progress')->middleware('role');
Route::get('/staff/reset-password-stream', [StaffController::class, 'resetPasswordStream'])->name('staff.reset_password_stream')->middleware('role');

Route::get('/hostel-invoice', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data = DB::table('invoices')
        ->select('username', 'hostel_id')
        ->where([
            'description' => 'HOSTEL-MAINTENANCE/FEES',
            'status' => 'Paid',
            'session' => \App\Http\Controllers\SystemSettingsController::getHostelFeesSession(),
        ])
        ->get();
    foreach ($data as $row) {
        $occupant = DB::table('users')->select('username')->where('id', $row->username)->value('username');
        if (!$occupant) {
            continue;
        }
        $hostelQuery = DB::table('hostel')->where('occupant', $occupant);
        if (!empty($row->hostel_id)) {
            $hostelQuery->where('id', $row->hostel_id);
        } else {
            $hostelQuery->where(function ($query) {
                $query->whereNull('hostel_payment')->orWhere('hostel_payment', '!=', 1);
            })->orderBy('id');
        }
        $hostelToSettle = $hostelQuery->first(['id']);
        if ($hostelToSettle) {
            DB::table('hostel')->where('id', $hostelToSettle->id)->update(['hostel_payment' => 1]);
        }
    }
    return redirect()->back()->with('success', 'Done!!!');
})->middleware('role');
Route::get('/refresh-student', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data = DB::table('students')->select('username', 'id', 'id_no', 'user_id')->where(['session_of_entry' => '2021/2022'])->where('id_no', '!=', 0)->get();
    foreach ($data as $row) {
        $id_number = DB::table('users')->select('username')->where('id', $row->user_id)->value('username');
        echo $row->id_no . ' ' . $row->user_id . ' ' . $row->username . ' ' . $id_number . '<br>';
        DB::table('students')->where('user_id', $row->user_id)->update(['username' => $id_number, 'id_no' => 0]);
    }
    die;
})->middleware('role');
Route::get('staff-record/{id}', function ($id) {
    if (!session()->has('log')) {
        return redirect('/');
    }

    $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
    $data['unit'] = DB::table('units')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['designation'] = DB::table('designations')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['grade'] = DB::table('grades')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['step'] = DB::table('steps')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['data'] = DB::table('staff')->where('id', $id)->get();
    $data['page'] = 'staff record';
    return view('main', $data);
})->middleware('role');
Route::get('staff id card/{id}', [StaffController::class, 'downloadIdCard'])->middleware('role');
Route::get('staff-record/download-cv/{id}', [StaffController::class, 'downloadCV'])->middleware('role');
Route::get('staff-profile', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data['data'] = DB::table('staff')->where('username', session('username'))->get();
    $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
    $data['unit'] = DB::table('units')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['designation'] = DB::table('designations')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['grade'] = DB::table('grades')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['step'] = DB::table('steps')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['page'] = 'staff profile';
    return view('main', $data);
});
Route::post('/staff-profile-update', [StaffController::class, 'profileUpdate']);
Route::get('/staff-profile/download-cv', [StaffController::class, 'downloadMyCV']);
Route::get('/staff-profile/download-id-card', [StaffController::class, 'downloadMyIdCard']);
Route::get('/staff-profile/download-audit-form', [StaffController::class, 'downloadAuditForm']);
Route::post('/staff-profile-documents', [StaffController::class, 'uploadDocuments']);
Route::post('/staff-profile-remove-document', [StaffController::class, 'removeDocument']);
Route::post('/staff-profile-delete-doc', [StaffController::class, 'deleteOtherDoc']);
Route::post('/staff-profile-submit', [StaffController::class, 'submitProfile']);
Route::post('/admin/face-search', [\App\Http\Controllers\FaceSearchController::class, 'search'])->name('admin.face-search')->middleware('role');
Route::post('/staff/export/pdf', [StaffController::class, 'exportPdf'])->name('staff.export.pdf')->middleware('role');
Route::post('/staff/export/excel', [StaffController::class, 'exportExcel'])->name('staff.export.excel')->middleware('role');
Route::get('/get-departments/{faculty}', [StaffController::class, 'getDepartments'])->middleware('role');
Route::get('/get-programs/{department}', [StaffController::class, 'getPrograms'])->middleware('role');

// Reference Data CRUD (Unit, Designation, Grade, Step)
Route::get('/reference-data/{type}', [ReferenceDataController::class, 'index'])->middleware('role');
Route::get('/reference-data/{type}/create', [ReferenceDataController::class, 'create'])->middleware('role');
Route::post('/reference-data/{type}/store', [ReferenceDataController::class, 'store'])->middleware('role');
Route::get('/reference-data/{type}/{id}/edit', [ReferenceDataController::class, 'edit'])->middleware('role');
Route::post('/reference-data/{type}/{id}/update', [ReferenceDataController::class, 'update'])->middleware('role');
Route::post('/reference-data/{type}/{id}/delete', [ReferenceDataController::class, 'delete'])->middleware('role');
Route::get('/reference-data/{type}/bulk-upload', [ReferenceDataController::class, 'bulkUpload'])->middleware('role');
Route::post('/reference-data/{type}/process-bulk-upload', [ReferenceDataController::class, 'processBulkUpload'])->middleware('role');
Route::get('/reference-data/{type}/download-template', [ReferenceDataController::class, 'downloadTemplate'])->middleware('role');
Route::post('/update-staff', [StaffController::class, 'update'])->middleware('role');
// Keep the legacy URL working, but use the standard dashboard entry point.
// The main dashboard selects the dedicated MIS view for the MIS Head appointment.
Route::get('/mis-head', fn () => redirect('/dash'))->name('mis-head.dashboard')->middleware('role');
Route::get('/mis-head/staff', [MisHeadDashboardController::class, 'staff'])->name('mis-head.staff')->middleware('role');
Route::get('/mis-head/records', [MisHeadDashboardController::class, 'records'])->name('mis-head.records')->middleware('role');
Route::get('/mis-head/records/data', [MisHeadDashboardController::class, 'recordsData'])->name('mis-head.records.data')->middleware('role');
Route::post('/mis-head/staff/assign', [MisHeadDashboardController::class, 'assignSupport'])->name('mis-head.staff.assign')->middleware('role');
Route::post('/mis-head/staff/access', [MisHeadDashboardController::class, 'saveSupportAccess'])->name('mis-head.staff.access')->middleware('role');
Route::post('/mis-head/staff/remove', [MisHeadDashboardController::class, 'removeSupport'])->name('mis-head.staff.remove')->middleware('role');
Route::post('/mis-head/staff/bulk-assign', [MisHeadDashboardController::class, 'bulkAssignSupport'])->name('mis-head.staff.bulk-assign')->middleware('role');
Route::post('/mis-head/staff/bulk-remove', [MisHeadDashboardController::class, 'bulkRemoveSupport'])->name('mis-head.staff.bulk-remove')->middleware('role');
  Route::get('/nelfund-officer/approvals', [\App\Http\Controllers\NelfundPaymentApprovalController::class, 'officer'])->name('nelfund-officer.approvals')->middleware('role');
  Route::post('/nelfund-approvals/bulk/{decision}', [\App\Http\Controllers\NelfundPaymentApprovalController::class, 'bulk'])->where('decision','approve|reject')->name('nelfund-approvals.bulk')->middleware('role');
  Route::prefix('nelfund-approvals/batches')->middleware('role')->name('nelfund-batches.')->controller(\App\Http\Controllers\NelfundReviewBatchController::class)->group(function () {
      Route::post('/', 'prepare')->name('prepare');
      Route::get('/{batch}', 'show')->name('show');
      Route::get('/{batch}/records', 'records')->name('records');
      Route::post('/{batch}/start', 'start')->name('start');
      Route::post('/{batch}/step', 'step')->name('step');
  });
  Route::get('/nelfund-approvals', [\App\Http\Controllers\NelfundPaymentApprovalController::class, 'index'])->name('nelfund-approvals.index')->middleware('role');
  Route::post('/nelfund-approvals/{id}/approve', [\App\Http\Controllers\NelfundPaymentApprovalController::class, 'approve'])->whereNumber('id')->name('nelfund-approvals.approve')->middleware('role');
  Route::post('/nelfund-approvals/{id}/reject', [\App\Http\Controllers\NelfundPaymentApprovalController::class, 'reject'])->whereNumber('id')->name('nelfund-approvals.reject')->middleware('role');
  Route::prefix('nelfund-officer/reports')->name('nelfund-officer.reports.')->middleware('role')->group(function () {
    Route::get('/', [PaymentComplaintController::class, 'officerIndex'])->name('index');
    Route::get('/{id}', [PaymentComplaintController::class, 'officerShow'])->whereNumber('id')->name('show');
    Route::post('/{id}/verify', [PaymentComplaintController::class, 'officerVerify'])->whereNumber('id')->name('verify');
});
Route::get('/nelfund-officer', [\App\Http\Controllers\NelfundOfficerController::class, 'index'])->name('nelfund-officer.dashboard')->middleware('role');
Route::get('/nelfund-officer/manage', [\App\Http\Controllers\NelfundOfficerController::class, 'manage'])->name('nelfund-officer.manage')->middleware('role');
Route::get('/nelfund-officer/manage/data', [\App\Http\Controllers\NelfundOfficerController::class, 'records'])->name('nelfund-officer.records')->middleware('role');
Route::get('/nelfund-officer/overview/data', [\App\Http\Controllers\NelfundOfficerController::class, 'overview'])->name('nelfund-officer.overview-data')->middleware('role');
Route::get('/nelfund-officer/activity', [\App\Http\Controllers\NelfundOfficerController::class, 'activity'])->name('nelfund-officer.activity')->middleware('role');
Route::get('/nelfund-officer/activity/data', [\App\Http\Controllers\NelfundOfficerController::class, 'activityRecords'])->name('nelfund-officer.activity-data')->middleware('role');
Route::get('/nelfund-officer/export', [\App\Http\Controllers\NelfundOfficerController::class, 'export'])->name('nelfund-officer.export')->middleware('role');
Route::get('/nelfund-officer/receipt/bulk/plan', [\App\Http\Controllers\NelfundOfficerController::class, 'receiptBulkPlan'])->name('nelfund-officer.receipts.plan')->middleware('role');
Route::get('/nelfund-officer/receipt/bulk/download', [\App\Http\Controllers\NelfundOfficerController::class, 'receiptBulkDownload'])->name('nelfund-officer.receipts.download')->middleware('role');
Route::get('/nelfund-officer/receipt/{rrr}', [\App\Http\Controllers\NelfundOfficerController::class, 'receipt'])->name('nelfund-officer.receipt')->middleware('role');
Route::middleware('role')->prefix('nelfund-officer')->name('nelfund-officer.')->group(function () {
    Route::get('/students', [\App\Http\Controllers\NelfundPaymentController::class, 'students'])->name('students');
    Route::get('/students/bulk', [\App\Http\Controllers\NelfundPaymentController::class, 'students'])->defaults('mode','bulk')->name('students.bulk');
    Route::get('/template', [\App\Http\Controllers\NelfundPaymentController::class, 'template'])->name('template');
    Route::post('/preview/{mode}', [\App\Http\Controllers\NelfundPaymentController::class, 'preview'])->where('mode', 'single|bulk|upload')->name('preview');
    Route::post('/commit/{mode}', [\App\Http\Controllers\NelfundPaymentController::class, 'commit'])->where('mode', 'single|bulk|upload')->name('commit');
    Route::delete('/payments/bulk', [\App\Http\Controllers\NelfundPaymentController::class, 'bulkDestroy'])->name('bulk-destroy');
    Route::patch('/payments/{id}', [\App\Http\Controllers\NelfundPaymentController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/payments/{id}', [\App\Http\Controllers\NelfundPaymentController::class, 'destroy'])->whereNumber('id')->name('destroy');
});
Route::get('/hod staff roles', [HodStaffRoleController::class, 'index'])->name('hod.staff.roles')->middleware('role');
Route::post('/hod staff roles/assign', [HodStaffRoleController::class, 'assign'])->name('hod.staff.roles.assign')->middleware('role');
Route::post('/hod staff roles/remove', [HodStaffRoleController::class, 'remove'])->name('hod.staff.roles.remove')->middleware('role');
Route::get('/staff/download-template', [StaffController::class, 'downloadStaffTemplate'])->middleware('role');
Route::get('staff-record-update/{id}', function ($id) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data['data'] = DB::table('staff')->where('id', $id)->get();
    $data['designation'] = DB::table('designations')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['unit'] = DB::table('units')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['grade'] = DB::table('grades')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['step'] = DB::table('steps')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
    $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
    $data['page'] = 'staff record update';
    return view('main', $data);
})->middleware('role');
Route::get('attendance-page/{id}', function ($id) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data = DB::table('attendance')->where('id', $id)->get();
    return view('main', ['data' => $data, 'page' => 'attendance page']);
})->middleware('role');
Route::get('logout', function () {
    // Preserve a sign-in failure reason across this intermediate redirect.
    session()->keep(['error']);
    session()->pull('log');
    session()->pull('appointment');
    session()->pull('unit');
    session()->pull('faculty');
    session()->pull('department');
    session()->pull('program');
    session()->pull('accType');
    session()->pull('activeProfile');
    session()->pull('info');
    // session()->pull('error');
    session()->pull('success');
    return redirect('/');
    //return view('login');
});
Route::get('/profile-update-expired', function () {
    if (session('accType') !== 'Student' || !session()->has('log')) {
        return redirect('/');
    }

    return view('Student.profile-update-expired');
});
Route::get('/student-fee-clearance', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }

    $student = Student::where('user_id', session('id'))
        ->select('fullname', 'username', 'program', 'session_of_entry', 'level_of_entry', 'contact_email', 'contact_phone')
        ->first();
    if (!$student) {
        return redirect('/logout');
    }

    $balance = \App\Support\ReturningStudentFeeBalance::forUser(session('id'));
    if (!$balance['is_returning'] || (float) $balance['balance'] <= 0) {
        return redirect('/dash');
    }
    // Keep the clearance page transparent: show what was assessed for every
    // affected session, what has already been paid, and what remains. The
    // active payment panel stays separate from this reference information.
    $sessionBreakdown = collect();
    $paymentHistory = collect();
    $sessionStart = static function ($session): int {
        return preg_match('/^(\d{4})\s*\//', trim((string) $session), $matches)
            ? (int) $matches[1]
            : PHP_INT_MAX;
    };
    // Use the same session boundary as the balance used to generate the RRR.
    $allSessions = collect($balance['sessions']);
    $sessionHistory = DB::table('session_history')
        ->where('username', (string) $student->username)
        ->get(['session', 'level', 'program'])
        ->filter(fn ($row) => $allSessions->containsStrict(trim((string) $row->session)))
        ->values();
    if ($allSessions->isNotEmpty()) {
        $paymentHistory = DB::table('invoices')
            ->where('username', session('id'))
            ->where('description', 'UNIVERSITY OF MAIDUGURI-1000127 FEES')
            ->whereIn('status', ['Paid', 'Successful', 'Success'])
            ->where(function ($query) use ($allSessions) {
                $query->whereIn('session', $allSessions->all())
                    ->orWhere('fee_clearance', 1);
            })
            ->select('id', 'session', 'rrr', 'amount', 'base_amount', 'status', 'fee_clearance', 'created_at')
            ->orderByDesc('created_at')
            ->get();

        $paidBySession = $paymentHistory
            ->filter(fn ($invoice) => (int) ($invoice->fee_clearance ?? 0) !== 1)
            ->groupBy(fn ($invoice) => trim((string) $invoice->session))
            ->map(fn ($rows) => (float) $rows->sum(fn ($invoice) => (float) $invoice->base_amount ?: (float) $invoice->amount));
        $clearancePaid = (float) $paymentHistory
            ->filter(fn ($invoice) => (int) ($invoice->fee_clearance ?? 0) === 1)
            ->sum(fn ($invoice) => (float) $invoice->base_amount ?: (float) $invoice->amount);
        $sessionHistory->groupBy(fn ($row) => trim((string) $row->session))
            ->sortBy(fn ($rows, $session) => $sessionStart($session))
            ->each(function ($rows, $session) use (&$sessionBreakdown, &$clearancePaid, $student, $paidBySession) {
                $assessed = 0.0;
                foreach ($rows as $row) {
                    $program = trim((string) ($row->program ?? '')) ?: trim((string) $student->program);
                    $type = $session === trim((string) $student->session_of_entry) ? 'NEW' : 'RETURNING';
                    $level = $type === 'NEW'
                        ? (trim((string) ($student->level_of_entry ?? '')) ?: trim((string) ($row->level ?? '')))
                        : trim((string) ($row->level ?? ''));
                    $assessed += max(0.0, (float) (DB::table('school_fees')
                        ->where(['program' => $program, 'level' => $level, 'type' => $type])
                        ->value('amount') ?? 0));
                }
                $directPaid = (float) ($paidBySession[$session] ?? 0);
                // Apply direct payments first. The clearance service also
                // counts excess credit from other eligible sessions.
                $clearancePaid += max(0.0, $directPaid - $assessed);
                $paid = min($directPaid, $assessed);
                $sessionBreakdown->push((object) [
                    'session' => $session,
                    'assessed' => $assessed,
                    'paid' => $paid,
                    'remaining' => max(0.0, $assessed - $paid),
                ]);
            });
        foreach ($sessionBreakdown as $row) {
            $credit = min($row->remaining, $clearancePaid);
            $row->paid += $credit;
            $row->remaining = round($row->remaining - $credit, 2);
            $clearancePaid -= $credit;
        }
    }

    $pendingInvoice = DB::table('invoices')
        ->where('username', session('id'))
        ->where('description', 'UNIVERSITY OF MAIDUGURI-1000127 FEES')
        ->whereIn('status', ['Pending', 'Processing'])
        ->orderByDesc('id')
        ->first();

    return view('Student.student-fee-clearance', [
        'student' => $student,
        'balance' => $balance,
        'sessionBreakdown' => $sessionBreakdown,
        'paymentHistory' => $paymentHistory,
        'pendingInvoice' => $pendingInvoice,
    ]);
})->name('student.fee.clearance');
Route::get('/nin-update', function () {
    if (session('accType') !== 'Student' || !session()->has('log')) {
        return redirect('/');
    }
    if ((string) \App\Http\Controllers\SystemSettingsController::get('student_nin_verification_enabled', '1') === '0') {
        return redirect('/dash')->with('success', 'NIN verification is not currently required.');
    }

    $student = Student::where('user_id', session('id'))->first(['fullname', 'nin']);
    return view('Student.nin-update', compact('student'));
})->name('student.nin.update');
Route::post('/nin-update', [RegistrationController::class, 'updateNin'])->name('student.nin.update.submit');
Route::get('dash', function () {
    // return session('accType');
    if (!session()->has('log')) {
        return redirect('/');
    }
    if (session('accType') == 'Staff') {
        $nelfundOfficer = DB::table('staff')->where('username', session('username'))->value('appointment');
        if (strtoupper(trim((string) $nelfundOfficer)) === 'NELFUND OFFICER') {
            return redirect('/nelfund-officer');
        }
        $misHead = DB::table('staff')->where('username', session('username'))->first(['appointment', 'unit_id']);
        if ($misHead
            && strtoupper(trim((string) ($misHead->appointment ?? ''))) === 'MIS HEAD'
            && (int) ($misHead->unit_id ?? 0) === 35) {
            return view('main', array_merge(
                ['page' => 'dashboards'],
                app(MisHeadDashboardController::class)->dashboardData()
            ));
        }
        return view('main', ['page' => 'dashboards']);
    } elseif (session('accType') == 'Admin') {
        return view('main', ['page' => 'dashboard']);
    } elseif (session('accType') == 'Student') {
        if (!session()->has('id_no')) {
            return redirect('/logout')->with('error', 'Error');
        }

        // Keep the dashboard itself protected as a final, route-level guard.
        // This covers stale sessions and direct /dash requests even if a
        // cached middleware stack is encountered during deployment.
        $feeBalance = \App\Support\ReturningStudentFeeBalance::forUser(session('id'));
        if ($feeBalance['is_returning'] && (float) $feeBalance['balance'] > 0) {
            return redirect('/student-fee-clearance')->with('error',
                'Please clear the outstanding fees for the sessions listed below to regain portal access.');
        }

        // Login and the student-profile gate use the active academic session.
        // Payment/admission settings can legitimately already point to next year.
        $sess = DB::table('session')->where('status', '1')->value('title');
        if (session('system_session') != $sess) {
            return redirect('/logout')->with('error', 'The academic session has changed. Please sign in again.');
        }

        //dd('Hii3');
        $noo = Student::where(['user_id' => session('id'), 'session_of_entry' => session('system_session')])->select('id_no')->value('id_no');
        // dd($noo);
        if ($noo > 0) {
            $idCardStatus = app(\App\Http\Controllers\StudentIdCardController::class)->studentStatusForUser(session('id'));
            return view('main', ['page' => 'dashboard', 'idCardStatus' => $idCardStatus]);
        } else if ($noo == 0 && (session('system_session') == session('student_session'))) {
            return redirect('/make-payment');
        }
        $idCardStatus = app(\App\Http\Controllers\StudentIdCardController::class)->studentStatusForUser(session('id'));
        return view('main', ['page' => 'dashboard', 'idCardStatus' => $idCardStatus]);
    } elseif (session('accType') == 'Applicant') {
        if (!session()->has('log')) {
            return redirect('/');
        }
        return redirect('/application');
    } elseif (session('accType') == 'Transfer') {
        return redirect('/inter-university-transfer');
    } elseif (session('accType') == 'Alumni') {
        if (!session()->has('log')) {
            return redirect('/');
        }
        return view('main', ['page' => 'dashboards']);
    } else {
        return 'Account Type Error';
    }
});
Route::get('update password', function () {
    // return session('accType');
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('main', ['page' => 'update password']);
});
Route::get('/reset-passwords', function () {
    if (!session()->has('log')) {
        return redirect('/');
    }
    return view('main', ['page' => 'reset password']);
})->middleware('role');
Route::get('/student-result', function (Request $req) {
    if (!session()->has('log')) {
        return redirect('/');
    }
    $selectedSession = $req->input('session', session('system_session'));
    $isAllSessions = strtolower((string) $selectedSession) === 'all';
    $resultsQuery = DB::table('results')
        ->leftJoin('course', 'results.code', '=', 'course.code')
        ->where(['results.username' => session('id_number'), 'results.approve' => 'vc']);
    if (strtolower((string) $selectedSession) !== 'all') {
        $resultsQuery->where('results.session', $selectedSession);
    }
    $data['data'] = $resultsQuery
        ->select('results.*', 'course.title as course_title', 'course.unit as course_unit')
        ->orderBy('results.session', 'DESC')
        ->orderBy('results.level', 'ASC')
        ->orderBy('results.semester', 'ASC')
        ->orderBy('results.code', 'ASC')
        ->get();

    $data['sessions'] = DB::table('session')->select('title')->orderBy('title', 'ASC')->get();
    $data['selectedSession'] = $selectedSession;
    $historyQuery = DB::table('session_history')->where('username', session('id_number'));
    if (strtolower((string) $selectedSession) !== 'all') {
        $historyQuery->where('session', $selectedSession);
    }
    $history = $historyQuery->orderBy('session', 'DESC')->first();
    $calculationResults = collect($data['data']);
    $calculationUnits = $calculationResults->sum(fn ($result) => $isAllSessions
        ? (is_numeric($result->unit ?? null) && (float) $result->unit > 0 ? (float) $result->unit : 0)
        : (is_numeric($result->course_unit ?? null) && (float) $result->course_unit > 0 ? (float) $result->course_unit : 0));
    $calculationProducts = $calculationResults->sum(fn ($result) => (float) ($result->ugp ?? 0));
    $calculatedCgpa = $calculationUnits > 0 ? $calculationProducts / $calculationUnits : null;
    $historyCgpa = is_numeric($history->cgpa ?? null) ? (float) $history->cgpa : null;
    $data['cgpa'] = $historyCgpa !== null ? $historyCgpa : $calculatedCgpa;
    $data['historyCgpa'] = $historyCgpa;
    $data['calculatedCgpa'] = $calculatedCgpa;
    $data['academicStatus'] = $history->status ?? null;
    $data['student'] = DB::table('students')
        ->where('username', session('id_number'))
        ->select('fullname', 'username', 'program', 'level')
        ->first();
    $data['page'] = 'results';
    return view('main', $data);
});
Route::get('/student-result/pdf', [StudentResultsController::class, 'downloadPdf'])->name('student.result.pdf');
Route::get('grades by courses', function () {
    // return session('accType');
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
    $data['session'] = DB::table('session')->select('title')->orderBy('title', 'ASC')->get();
    $data['page'] = 'grades by courses';
    return view('main', $data);
})->middleware('role');
Route::get('/committee-meeting-members/{id}', function ($id) {
    // return session('accType');
    if (!session()->has('log')) {
        return redirect('/');
    }
    $data['meet'] = DB::table('committee_meetings')->where(['id' => $id])->limit(1)->get();
    $data['papers'] = DB::table('committee_uploads')->where(['row_id' => $id, 'table_name' => 'committee_meetings'])->get();
    $data['papersTitles'] = DB::table('committee_uploads')->where(['row_id' => $id, 'table_name' => 'committee_meetings'])->pluck('title')->toArray();

    foreach ($data['meet'] as $meet) {
        $data['meeting_id'] = $meet->id;
        $data['committee'] = $meet->committee;
        $data['sub_committee'] = $meet->sub_committee;
        $data['agenda1'] = $meet->agenda1;
        $data['agenda2'] = $meet->agenda2;
        $data['start'] = $meet->start_at;
        $data['end'] = $meet->end_at;
        $data['role'] = strtoupper(DB::table('committee_membership')->where(['committee' => $meet->committee, 'sub_committee' => $meet->sub_committee, 'username' => session('username')])->value('role'));

        $data['data'] = DB::table('committee_membership')->where(['committee' => $meet->committee, 'sub_committee' => $meet->sub_committee])->orderByRaw("FIELD(role, 'CHAIRMAIN', 'SECRETARY', 'MEMBER')")->orderBy('username', 'ASC')->get();
    }

    $data['session'] = DB::table('session')->select('title')->orderBy('title', 'ASC')->get();
    $data['page'] = 'committee meeting members';
    return view('main', $data);
})->middleware('role');
Route::post('/auth', [LoginController::class, 'auth']);
Route::get('/alumni-login', [LoginController::class, 'alumniLoginPage'])->name('alumni.login');
Route::post('/alumni-auth', [LoginController::class, 'alumniAuth'])->name('alumni.auth');
Route::get('/validate H-Pin', [LoginController::class, 'pin']);
Route::get('/forgot password', [LoginController::class, 'fpassword']);
Route::post('/V-H-Pin', [LoginController::class, 'validatePin']);
Route::post('/forgot', [LoginController::class, 'forgot']);
Route::post('/update pass', [LoginController::class, 'update']);
Route::post('/update password', [LoginController::class, 'updatePassword']);
Route::get('/account validation', [LoginController::class, 'accountValidations']);
Route::post('account-validation', [LoginController::class, 'accountValidation']);
Route::post('reset-pass', [LoginController::class, 'resetPassword'])->middleware('role');

Route::get('attendance-getDate', [AttendanceController::class, 'getDate'])->middleware('role');

Route::get('/pins', [HostelController::class, 'index'])->middleware('role');
Route::post('generate hostel pin', [HostelController::class, 'index'])->middleware('role');
Route::post('print hostel pin', [HostelController::class, 'printPin'])->middleware('role');
Route::post('delete hostel pin', [HostelController::class, 'delete'])->middleware('role');

Route::get('/bed space reservations', [HostelController::class, 'applyHostel']);
Route::post('hall', [HostelController::class, 'hall']);
Route::post('block', [HostelController::class, 'block']);
Route::post('room', [HostelController::class, 'room']);
Route::post('bed', [HostelController::class, 'bed']);
Route::post('reserve bed', [HostelController::class, 'reserveBed']);

Route::get('/available bed space', [HostelController::class, 'bedSpace'])->middleware('role');
Route::get('/available bed space/export', [HostelController::class, 'exportAvailableBedSpaces'])->middleware('role');
Route::get('/online bed space', [HostelController::class, 'online'])->middleware('role');
Route::get('/hostel recipients', [HostelController::class, 'recipients'])->middleware('role');
Route::get('/hostel recipients/export', [HostelController::class, 'exportRecipients'])->middleware('role');
Route::get('/hostel bulk revoke', [HostelController::class, 'bulkRevokePage'])->middleware('role');
Route::get('/hostel bulk revoke/options', [HostelController::class, 'bulkRevokeOptions'])->middleware('role');
Route::post('/hostel bulk revoke/preview', [HostelController::class, 'bulkRevokePreview'])->middleware('role');
Route::post('/hostel bulk revoke/process', [HostelController::class, 'bulkRevokeProcess'])->middleware('role');
Route::get('/abs', [HostelController::class, 'bedSpace2'])->middleware('role');
Route::get('/abs/data', [HostelController::class, 'absData'])->middleware('role');
Route::post('/abs/assign', [HostelController::class, 'absAssign'])->middleware('role');
Route::post('/abs/unflag', [HostelController::class, 'absUnflag'])->middleware('role');
Route::get('/obs', [HostelController::class, 'online2'])->middleware('role');
Route::get('/obs/data', [HostelController::class, 'online2Data'])->middleware('role');
Route::post('/obs/flag', [HostelController::class, 'online2Flag'])->middleware('role');
Route::post('/obs/unflag', [HostelController::class, 'online2Unflag'])->middleware('role');
Route::post('filter hall', [HostelController::class, 'filterHall']);
Route::post('filter category', [HostelController::class, 'filterCategory']);
Route::get('/manage hostel', [HostelController::class, 'manageHostel'])->middleware('role');
Route::get('/get pdf', [HostelController::class, 'bedPDF']);
Route::get('/download-pdf/{fileName}', [HostelController::class, 'downloadPDF']);
Route::post('change hall', [HostelController::class, 'changeHall'])->middleware('role');
Route::post('change bed', [HostelController::class, 'changeBed'])->middleware('role');
Route::post('assign bed', [HostelController::class, 'assignBed'])->middleware('role');
Route::post('revoke', [HostelController::class, 'revoke'])->middleware('role');
Route::post('hostel-payment', [HostelController::class, 'hostelPayment'])->middleware('role');
// Legacy ABS form endpoint kept for old bookmarks; the controller still applies
// the same Admin/Staff and flagged-space checks as the modern page.
Route::post('ab', [HostelController::class, 'assignBed2'])->middleware('role');
Route::post('delete bed', [HostelController::class, 'deleteBed'])->middleware('role');
Route::post('create-hostel', [HostelController::class, 'createHostel'])->middleware('role');
Route::get('/print-permit/{id}', [HostelController::class, 'printPermit'])->middleware('role');
Route::get('/admin/hostel-permit/{id}', [HostelController::class, 'adminPrintPermit'])
    ->middleware('role')
    ->name('admin.hostel.permit');
Route::post('/upload-pin', [HostelController::class, 'uploadPin'])->middleware('role');

Route::get('/users', [UsersController::class, 'index'])->middleware('role');
Route::post('/upload-excel', [UsersController::class, 'uploadExcel'])->middleware('role');

Route::get('/users2', [UsersController::class, 'index2'])->middleware('role');
Route::post('/assign-upload-excel', [UsersController::class, 'uploadExcel2'])->middleware('role');

Route::get('/registration', [RegistrationController::class, 'index'])->middleware('role');
Route::get('/applicants', [RegistrationController::class, 'applicant'])->middleware('role');

// PG School Admission (VC / Admin portal consuming the PG School API)
Route::get('/pg-admission', [PgAdmissionController::class, 'index'])->middleware('role');
Route::get('/pg-admission/overview', [PgAdmissionController::class, 'overview'])->middleware('role');
Route::get('/pg-admission/filters', [PgAdmissionController::class, 'filters'])->middleware('role');
Route::get('/pg-admission/applications', [PgAdmissionController::class, 'applications'])->middleware('role');
Route::post('/pg-admission/bulk-approve', [PgAdmissionController::class, 'bulkApprove'])->middleware('role');
Route::post('/pg-admission/bulk-revert', [PgAdmissionController::class, 'bulkRevert'])->middleware('role');
Route::get('/pg-admission/history', [PgAdmissionController::class, 'history'])->middleware('role');
Route::get('/audit-logs', function (\Illuminate\Http\Request $req) {
    if (!session()->has('log') || session('accType') != 'Admin') {
        return redirect('/');
    }
    $filters = $req->except(['_token', 'page']);
    $query = \App\Models\Audit::orderBy('created_at', 'DESC');
    if (!empty($filters['username'])) {
        $query->where('username', 'LIKE', '%' . $filters['username'] . '%');
    }
    if (!empty($filters['page_filter'])) {
        $pageFilter = str_replace(' ', '%20', $filters['page_filter']);
        $query->where('page', 'LIKE', '%' . $pageFilter . '%');
    }
    if (!empty($filters['method'])) {
        $query->where('method', $filters['method']);
    }
    if (!empty($filters['ip_address'])) {
        $query->where('ip_address', 'LIKE', '%' . $filters['ip_address'] . '%');
    }
    if (!empty($filters['date_from'])) {
        $query->whereDate('created_at', '>=', $filters['date_from']);
    }
    if (!empty($filters['date_to'])) {
        $query->whereDate('created_at', '<=', $filters['date_to']);
    }
    // Use actual defined pages from routes
$allPages = [
    'applicants',
    'reset-passwords',
    'registration',
    'application',
    'applicant-dashboard',
    'applicant-fees',
    'audit-logs',
    'recruitment',
    'change-of-course',
    'inter-university-transfer',
    'alumni',
    'dash',
    'staff-profile',
    'profile',
    'update password',
    'school-fees',
    'school fees',
    'hostel fees',
    'fees due',
    'remita split report',
    'admin/remita-split-report',
    'remita finance live',
    'admin/remita-finance-live',
    'committee',
    'committee role',
    'committee membership',
    'committee meetings',
    'sub committee',
    'session history',
    'student course registration',
    'program course registration',
    'student id card',
    'course allocation',
    'course material',
    'attendance',
    'assignment',
    'student exit',
    'status',
    'results',
    'approve results',
    'college results',
    'summary of graduation',
    'press release',
    'computation record',
    'transcript',
    'staff',
    'pages',
    'rolls',
    'election settings',
    'election positions',
    'election candidates',
    'election votes',
    'election general',
    'election faculty',
    'election hostel',
    'election lga',
    'election results',
    'manage fixed assets',
    'fixed assets',
    'fixed assets depreciation',
    'fixed assets analysis',
    'fixed assets disposal',
    'grading system',
    'halls',
    'hall allocation',
    'fees type',
    'fees master list',
    'students list',
    'faculty',
    'department',
    'program',
    'semester',
    'session',
];
sort($allPages);
    $data = [
        'data' => $query->paginate(100),
        'filters' => $filters,
        'page' => 'audit logs',
        'allPages' => $allPages,
    ];
    return view('main', $data);
})->middleware('role');

// Delete audit logs in bounded batches. The client repeats the request until
// the filtered set is empty, so a very large table never holds one long
// transaction or request. A cutoff ID keeps audit entries created by these
// requests from being picked up by the same deletion operation.
Route::post('/audit-logs/delete', function (\Illuminate\Http\Request $req) {
    if (! session()->has('log') || session('accType') !== 'Admin') {
        return response()->json(['message' => 'You are not authorised to delete audit logs.'], 403);
    }

    $validated = $req->validate([
        'username' => ['nullable', 'string', 'max:255'],
        'page_filter' => ['nullable', 'string', 'max:255'],
        'method' => ['nullable', 'in:GET,POST'],
        'ip_address' => ['nullable', 'string', 'max:64'],
        'date_from' => ['nullable', 'date'],
        'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        'cutoff_id' => ['nullable', 'integer', 'min:0'],
    ]);

    $cutoffId = (int) ($validated['cutoff_id'] ?? 0);
    if ($cutoffId < 1) {
        $cutoffId = (int) (\App\Models\Audit::max('id') ?? 0);
    }

    $query = \App\Models\Audit::query()->where('id', '<=', $cutoffId);
    if (! empty($validated['username'])) {
        $query->where('username', 'LIKE', '%' . trim($validated['username']) . '%');
    }
    if (! empty($validated['page_filter'])) {
        $pageFilter = str_replace(' ', '%20', $validated['page_filter']);
        $query->where('page', 'LIKE', '%' . $pageFilter . '%');
    }
    if (! empty($validated['method'])) {
        $query->where('method', $validated['method']);
    }
    if (! empty($validated['ip_address'])) {
        $query->where('ip_address', 'LIKE', '%' . trim($validated['ip_address']) . '%');
    }
    if (! empty($validated['date_from'])) {
        $query->where('created_at', '>=', \Carbon\Carbon::parse($validated['date_from'])->startOfDay());
    }
    if (! empty($validated['date_to'])) {
        $query->where('created_at', '<', \Carbon\Carbon::parse($validated['date_to'])->addDay()->startOfDay());
    }

    $ids = $query->orderBy('id')->limit(2000)->pluck('id');
    if ($ids->isEmpty()) {
        return response()->json([
            'done' => true,
            'deleted' => 0,
            'cutoff_id' => $cutoffId,
        ]);
    }

    $deleted = \App\Models\Audit::whereIn('id', $ids)->delete();
    $remaining = (clone $query)->exists();

    return response()->json([
        'done' => ! $remaining,
        'deleted' => $deleted,
        'cutoff_id' => $cutoffId,
    ]);
})->middleware('role');
Route::get('/application', [RegistrationController::class, 'application']);
Route::post('/submit-application', [RegistrationController::class, 'submitApplication']);
Route::post('/application/personal-info', [RegistrationController::class, 'savePersonalInfo'])->name('application.savePersonalInfo');
Route::post('/application/ssce-info', [RegistrationController::class, 'saveSsceInfo'])->name('application.saveSsceInfo');
Route::post('/application/direct-entry-info', [RegistrationController::class, 'saveDirectEntryInfo'])->name('save.direct.entry.info');
Route::post('/application/next-of-kin-info', [RegistrationController::class, 'saveNextOfKinInfo'])->name('save.next.of.kin.info');
Route::post('/application/sponsor-info', [RegistrationController::class, 'saveSponsorInfo'])->name('save.sponsor.info');
Route::post('/application/documents', [RegistrationController::class, 'saveDocuments'])->name('save.documents');
Route::post('/application/jamb-info', [RegistrationController::class, 'saveJambInfo'])->name('save.jamb.info');
Route::get('/application/check-completion', [RegistrationController::class, 'checkCompletion'])->name('check.completion');
Route::post('/application/final-submit', [RegistrationController::class, 'finalSubmit'])->name('final.submit');
Route::get('/applicant-dashboard', [RegistrationController::class, 'dashboard'])->name('dashboard');
Route::get('/change-application-status', [RegistrationController::class, 'changeApplicationStatus'])->name('change.application.status');
Route::get('/download-admission-letter', [RegistrationController::class, 'downloadAdmissionLetter'])->name('download.admission.letter');
Route::get('/jamb-admitted', [RegistrationController::class, 'admitted'])->middleware('role');
Route::post('/create-student', [RegistrationController::class, 'createStudent'])->middleware('role');
Route::post('/update-student', [RegistrationController::class, 'updateStudent'])->middleware('role');
Route::post('/profile/photo/preview', [RegistrationController::class, 'previewProfilePhoto'])->name('profile.photo.preview');
Route::post('/update-profile', [RegistrationController::class, 'updateProfile']);
Route::post('/submit-profile', [RegistrationController::class, 'updateProfile'])->name('submit.profile');
Route::post('/delete-student', [RegistrationController::class, 'deleteStudent'])->middleware('role');
Route::post('/reset-student', [RegistrationController::class, 'resetStudent'])->middleware('role');
Route::post('/election-student', [RegistrationController::class, 'electionStudent']);
Route::post('/upload-admitted', [RegistrationController::class, 'uploadAdmitted'])->middleware('role');
Route::post('/upload-student', [RegistrationController::class, 'uploadStudent'])->middleware('role');
Route::post('/upload-applicant', [RegistrationController::class, 'uploadApplicant'])->middleware('role');
Route::get('/admit-student-upload', [RegistrationController::class, 'admitStudentUploadPage'])
    ->name('admin.admit-student-upload')
    ->middleware('role');
Route::post('/admit-student-upload', [RegistrationController::class, 'admitStudentUpload'])->middleware('role');

// Admin Applicant Management Routes
Route::get('/admin-applicant/{id}/edit', [RegistrationController::class, 'editApplicant'])->middleware('role')->name('admin.edit-applicant');
Route::post('/admin-applicant/{id}/update', [RegistrationController::class, 'updateApplicant'])->middleware('role')->name('admin.update-applicant');
Route::get('/admin-applicant/{id}', [RegistrationController::class, 'viewApplicantDetails'])->name('admin.view-applicant')->middleware('role');
Route::get('/admin/applicant/{id}/pdf', [RegistrationController::class, 'downloadApplicantPdf'])->name('admin.applicant.pdf')->middleware('role');
Route::post('/admin/admit-applicant', [RegistrationController::class, 'admitApplicant'])->name('admin.admit-applicant')->middleware('role');
Route::post('/admin/cleared-applicant', [RegistrationController::class, 'clearedApplicant'])->name('admin.cleared-applicant')->middleware('role');
Route::post('/admin/reject-applicant', [RegistrationController::class, 'rejectApplicant'])->name('admin.reject-applicant')->middleware('role');
Route::post('/admin/reject-clearing-applicant', [RegistrationController::class, 'rejectClearingApplicant'])->name('admin.reject-clearing-applicant')->middleware('role');
Route::get('/admin/applicant/{id}/admission-letter', [RegistrationController::class, 'adminDownloadAdmissionLetter'])->name('admin.download-admission-letter')->middleware('role');
Route::post('/update-student-level', [RegistrationController::class, 'updateStudentLevel'])->name('update.student.level')->middleware('role');

Route::post('/upload-payment', [InvoicesController::class, 'uploadPayment'])->middleware('role');
Route::get('/export-users', [RegistrationController::class, 'exportUsers'])->middleware('role');
Route::get('/export-courses', [RegistrationController::class, 'exportCourses'])->middleware('role');
Route::get('/payment', [RegistrationController::class, 'payment']);
Route::get('/payment-issues', [PaymentComplaintController::class, 'studentIndex'])->name('payment-issues.index');
Route::post('/payment-issues', [PaymentComplaintController::class, 'store'])->name('payment-issues.store');
Route::post('/payment-issues/{id}/dismiss', [PaymentComplaintController::class, 'dismiss'])
    ->whereNumber('id')->name('payment-issues.dismiss');
// Legacy endpoint previously assigned a student ID before any payment was made.
// Keep the URL harmless for old bookmarks, but send users through the verified
// school-fee payment flow instead of creating an ID directly.
Route::get('/make-payment', function () {
    return redirect('/school-fees');
});
Route::get('/invoices/optional-service', [InvoicesController::class, 'initializeOptionalService'])->name('student.optional-service');
Route::get('/school-fees', [RegistrationController::class, 'schoolFees']);
Route::get('/applicant-fees', [RegistrationController::class, 'applicantFees']);
Route::post('/cancel-student-payment/{id}', [InvoicesController::class, 'cancelStudentPayment'])->name('student.payment.cancel');
Route::get('/assign-courses', [RegistrationController::class, 'assignCourses'])->middleware('role');
Route::post('/add-student-course', [RegistrationController::class, 'add'])->middleware('role');
Route::post('/drop-student-course', [RegistrationController::class, 'drop'])->middleware('role');

Route::post('/register-elective-course', [StudentCourseRegistrationController::class, 'elective']);
Route::get('/get-registered-courses', [StudentCourseRegistrationController::class, 'getCourses']);
Route::get('/register-courses-new-student', [StudentCourseRegistrationController::class, 'registerCoursesNewStudent'])->middleware('role');
Route::post('/change-semester', [StudentCourseRegistrationController::class, 'changeSemester']);
Route::post('/registerCoursesManually', [StudentCourseRegistrationController::class, 'registerCoursesManually'])->middleware('role');
Route::post('/register-my-courses', [StudentCourseRegistrationController::class, 'registerMyCourses']);
Route::post('/delete-my-course', [StudentCourseRegistrationController::class, 'deleteMyCourse']);

Route::post('department ajax', [ProgramController::class, 'departmentAjax']);
Route::post('department ajax public', [ProgramController::class, 'departmentAjaxPublic']);
Route::post('program ajax public', [ProgramController::class, 'programAjaxPublic']);
Route::post('program ajax', [ProgramController::class, 'programAjax']);
Route::post('course ajax', [ProgramController::class, 'courseAjax'])->middleware('role');
Route::get('allocation-programs', [ProgramController::class, 'allocationPrograms']);
Route::post('/program/sync-duration', [ProgramController::class, 'syncDuration'])->middleware('role')->name('program.sync-duration');
Route::post('description-ajax', [ManageFixedAssetsController::class, 'descriptionAjax']);

Route::post('sub-committee-ajax', [CommitteeController::class, 'subCommitteeAjax']);
Route::post('members-ajax', [CommitteeController::class, 'membersAjax']);

// Results routes
Route::post('count-records', [App\Http\Controllers\ApproveResultsController::class, 'countRecords']);
Route::post('delete-result', [App\Http\Controllers\ApproveResultsController::class, 'deleteResult']);

Route::get('/course', [CourseController::class, 'index'])->middleware('role');
Route::post('/create course', [CourseController::class, 'create'])->middleware('role');
Route::post('/update course', [CourseController::class, 'update'])->middleware('role');
Route::post('/delete course', [CourseController::class, 'delete'])->middleware('role');
Route::post('/upload course', [CourseController::class, 'upload'])->middleware('role');

Route::get('/course structure', [CourseStructureController::class, 'index'])->middleware('role');
Route::post('/create-course-structure', [CourseStructureController::class, 'create'])->middleware('role');
Route::post('/update-course-structure', [CourseStructureController::class, 'update'])->middleware('role');
Route::post('/delete-course-structure', [CourseStructureController::class, 'delete'])->middleware('role');
Route::post('/upload-course-structure', [CourseStructureController::class, 'upload'])->middleware('role');

// Receipt Generation Route
Route::get('/print-receipt/{rrr}', [InvoicesController::class, 'printReceipt'])->name('print.receipt');

// Admin Receipts Page
Route::get('/admin/receipts', [InvoicesController::class, 'adminReceipts'])->name('admin.receipts')->middleware('role');
Route::get('/admin/remita-split-report', [App\Http\Controllers\RemitaSplitReportController::class, 'index'])
    ->name('admin.remita.split.report')
    ->middleware('role');
Route::get('/admin/remita-finance-live', [App\Http\Controllers\FinanceLiveSummaryController::class, 'index'])
    ->name('admin.remita.finance.live')
    ->middleware('role');
Route::get('/admin/remita-finance-live/data', [App\Http\Controllers\FinanceLiveSummaryController::class, 'data'])
    ->name('admin.remita.finance.live.data')
    ->middleware('role');
Route::get('/admin/remita-split-report/export', [App\Http\Controllers\RemitaSplitReportController::class, 'export'])
    ->name('admin.remita.split.report.export')
    ->middleware('role');
Route::get('/admin/receipts/download-all', [InvoicesController::class, 'downloadAllReceipts'])->name('admin.receipts.download_all')->middleware('role');
Route::post('/admin/receipts/export-paid-students', [InvoicesController::class, 'exportPaidStudents'])->name('admin.receipts.export_paid_students')->middleware('role');
Route::post('/admin/receipts/export-unpaid-students', [InvoicesController::class, 'exportUnpaidStudents'])->name('admin.receipts.export_unpaid_students')->middleware('role');

Route::get('/course system allocation', [CourseAllocationController::class, 'courseSystem'])->middleware('role');
Route::get('/course-system-results', [CourseAllocationController::class, 'courseSystemResult'])->middleware('role');
Route::post('create-course-system-allocation', [CourseAllocationController::class, 'courseSystemCreate'])->middleware('role');
Route::post('delete-course-system-allocation', [CourseAllocationController::class, 'courseSystemDelete'])->middleware('role');
// -course-system-allocation

Route::get('/invoices/{page}', [InvoicesController::class, 'initialize']);
Route::get('/invoices-applicant-fees', [InvoicesController::class, 'initializeApplicant']);
Route::get('/print invoice/{rrr}', [InvoicesController::class, 'invoice']);
Route::get('/verify', [InvoicesController::class, 'verify']);
Route::get('/verify/{rrr}', [InvoicesController::class, 'verify']);
Route::get('/admin/bulk-verify-progress', [InvoicesController::class, 'showBulkVerifyProgress'])->name('admin.bulk_verify_progress')->middleware('role');
Route::get('/admin/bulk-verify-stream', [InvoicesController::class, 'bulkVerifyStream'])->name('admin.bulk_verify_stream')->middleware('role');
Route::get('/response', function () {
    // Delegate every gateway callback to the normal verifier. It resolves the
    // Remita account from the invoice/bed type, so PG beds are checked with PG
    // credentials even when the callback lands on the UG portal.
    $rrr = trim((string) (request()->query('RRR') ?: request()->query('rrr')));
    return redirect()->to('/verify' . ($rrr !== '' ? '?rrr=' . rawurlencode($rrr) : ''));
});

Route::post('/voting', [ElectionVotingController::class, 'voting']);
Route::get('/election live', [ElectionVotingController::class, 'live'])->middleware('role');
Route::get('/election live/data', [ElectionVotingController::class, 'liveData'])->middleware('role');
Route::get('/election-results', [ElectionResultsController::class, 'index'])->middleware('role')->name('election.results');
Route::get('/election-results/export', [ElectionResultsController::class, 'export'])->middleware('role')->name('election.results.export');
Route::get('/election-results/pdf', [ElectionResultsController::class, 'pdf'])->middleware('role')->name('election.results.pdf');
Route::get('/election-results/certificates', [ElectionResultsController::class, 'certificates'])->middleware('role')->name('election.results.certificates');
Route::get('/election-results/certificate/{id}', [ElectionResultsController::class, 'certificate'])->middleware('role')->name('election.results.certificate');

Route::get('/pending-results', [ResultsController::class, 'pendingResults'])->middleware('role');
Route::get('/results/upload', [ResultsController::class, 'uploadPage'])
    ->middleware('role')
    ->name('results.upload.page');
Route::get('/results/export', [ResultsController::class, 'exportExcel'])
    ->middleware('role')
    ->name('results.export');
Route::post('/results/upload', [ResultsController::class, 'upload'])
    ->middleware('role')
    ->name('results.upload');
Route::post('/update-med', [ResultsController::class, 'updateMed'])->middleware('role');
// delete result
Route::post('/delete-results', [ResultsController::class, 'deleteResults'])->middleware('role');
Route::post('/comment-pending-result', [ResultsController::class, 'pending'])->middleware('role');
Route::get('/my-lecture-timetable', [LectureTimetableController::class, 'myTable'])->middleware('role');
Route::post('initiate corrigenda', [ResultsController::class, 'initiateCorrigenda'])->middleware('role');
Route::post('update corrigenda', [ResultsController::class, 'updateCorrigenda'])->middleware('role');
Route::get('/corrigenda', [ResultsController::class, 'corrigenda'])->middleware('role');
Route::post('/delete-result', [ApproveResultsController::class, 'deleteResult'])->middleware('role');
Route::post('/update-result-status', [ApproveResultsController::class, 'updateResultStatus'])->middleware('role');
Route::post('process-batch', [ResultsController::class, 'processBatch'])->middleware('role');
Route::post('/update-mark', [ApproveResultsController::class, 'updateMark'])->middleware('role');
Route::post('/approve-department-results', [ApproveResultsController::class, 'approveDeptResults'])
    ->name('approve-department-results')
    ->middleware('role');
Route::get('/process-next-batch/{dept}/{status}', [ApproveResultsController::class, 'processNextBatch'])
    ->name('process-next-batch')
    ->middleware('role');
Route::get('/generate-status', [ApproveResultsController::class, 'generateStatus'])->middleware('role');
Route::get('/re-register', [StudentCourseRegistrationController::class, 'reRegister'])->middleware('role');

// Change of Course Routes
use App\Http\Controllers\ChangeOfCourseController;

// Student routes
Route::get('/change-of-course', [ChangeOfCourseController::class, 'index'])->name('change-of-course.index');
Route::post('/change-of-course/store', [ChangeOfCourseController::class, 'store'])->name('change-of-course.store');
Route::post('/change-of-course/initialize-initial-payment', [ChangeOfCourseController::class, 'initializeInitialPayment'])->name('change-of-course.initialize-initial-payment');
Route::get('/change-of-course/payment/{id}', [ChangeOfCourseController::class, 'payment'])->name('change-of-course.payment');
Route::post('/change-of-course/initialize-payment/{id}', [ChangeOfCourseController::class, 'initializePayment'])->name('change-of-course.initialize-payment');
Route::get('/change-of-course/verify', [ChangeOfCourseController::class, 'verifyPayment'])->name('change-of-course.verify');
Route::post('/change-of-course/get-departments', [ChangeOfCourseController::class, 'getDepartments'])->name('change-of-course.get-departments');
Route::post('/change-of-course/get-programs', [ChangeOfCourseController::class, 'getPrograms'])->name('change-of-course.get-programs');
Route::post('/change-of-course/upload-jamb-result', [ChangeOfCourseController::class, 'uploadJambResult'])->name('change-of-course.upload-jamb-result');
Route::get('/change-of-course/new-application', [ChangeOfCourseController::class, 'newApplication'])->name('change-of-course.new-application');

// SIWES Routes
Route::get('/siwes', [RegistrationController::class, 'siwes'])->name('siwes.index');
Route::post('/siwes/save', [RegistrationController::class, 'saveSiwes'])->name('siwes.save');
Route::get('/siwes/download/{id?}', [RegistrationController::class, 'downloadSiwes'])->name('siwes.download');

// Admin SIWES Routes
Route::get('/admin/siwes', [RegistrationController::class, 'adminSiwes'])->name('admin.siwes')->middleware('role');
Route::get('/admin/siwes/export', [RegistrationController::class, 'adminSiwesExport'])->name('admin.siwes.export')->middleware('role');
Route::get('/admin/siwes/view/{id}', [RegistrationController::class, 'adminSiwesView'])->name('admin.siwes.view')->middleware('role');

// College-wide read-only result monitoring. The catalogue permission is
// `/college results`; this friendly hyphenated URL keeps bookmarks readable.
Route::get('/college-results', [CollegeResultsController::class, 'index'])->middleware('role');
Route::get('/college-results/data', [CollegeResultsController::class, 'data'])->middleware('role');

// Admin routes
Route::get('/change-of-course/admin', [ChangeOfCourseController::class, 'adminIndex'])->name('change-of-course.admin')->middleware('role');
Route::get('/change-of-course/show/{id}', [ChangeOfCourseController::class, 'show'])->name('change-of-course.show')->middleware('role');
Route::get('/change-of-course/bulk-edit/{id}', [ChangeOfCourseController::class, 'bulkEdit'])->name('change-of-course.bulk-edit')->middleware('role');
Route::post('/change-of-course/bulk-update/{id}', [ChangeOfCourseController::class, 'bulkUpdate'])->name('change-of-course.bulk-update')->middleware('role');
Route::post('/change-of-course/new-hod-action/{id}', [ChangeOfCourseController::class, 'newHodAction'])->name('change-of-course.new-hod-action')->middleware('role');
Route::post('/change-of-course/new-dean-action/{id}', [ChangeOfCourseController::class, 'newDeanAction'])->name('change-of-course.new-dean-action')->middleware('role');
Route::post('/change-of-course/provost-action/{id}', [ChangeOfCourseController::class, 'provostAction'])->name('change-of-course.provost-action')->middleware('role');
Route::post('/change-of-course/current-hod-action/{id}', [ChangeOfCourseController::class, 'currentHodAction'])->name('change-of-course.current-hod-action')->middleware('role');
Route::post('/change-of-course/current-dean-action/{id}', [ChangeOfCourseController::class, 'currentDeanAction'])->name('change-of-course.current-dean-action')->middleware('role');
Route::post('/change-of-course/registrar-action/{id}', [ChangeOfCourseController::class, 'registrarAction'])->name('change-of-course.registrar-action')->middleware('role');
Route::post('/change-of-course/vc-action/{id}', [ChangeOfCourseController::class, 'vcAction'])->name('change-of-course.vc-action')->middleware('role');
Route::get('/change-of-course/admission-letter/{id}', [ChangeOfCourseController::class, 'generateAdmissionLetter'])->name('change-of-course.admission-letter')->middleware('role');
Route::get('/change-of-course/downloads', [ChangeOfCourseController::class, 'downloadManagement'])->name('change-of-course.downloads')->middleware('role');
Route::post('/change-of-course/resubmit/{id}', [ChangeOfCourseController::class, 'resubmitApplication'])->name('change-of-course.resubmit')->middleware('role');
Route::post('/change-of-course/bulk-download', [ChangeOfCourseController::class, 'bulkDownload'])->name('change-of-course.bulk-download')->middleware('role');
Route::post('/change-of-course/get-selected-applications', [ChangeOfCourseController::class, 'getSelectedApplications'])->name('change-of-course.get-selected-applications')->middleware('role');
Route::post('/change-of-course/track-download', [ChangeOfCourseController::class, 'trackSingleDownload'])->name('change-of-course.track-download')->middleware('role');
Route::get('/change-of-course/export', [ChangeOfCourseController::class, 'exportSelectedApplications'])->name('change-of-course.export')->middleware('role');

// Inter-University Transfer Routes
use App\Http\Controllers\InterUniversityTransferController;

// Public routes (no auth)
Route::get('/inter-university-transfer/register', [InterUniversityTransferController::class, 'showRegister'])->name('inter-transfer.register');
Route::post('/inter-university-transfer/register', [InterUniversityTransferController::class, 'register'])->name('inter-transfer.register.post');

// Transfer applicant routes (after login)
Route::get('/inter-university-transfer', [InterUniversityTransferController::class, 'index'])->name('inter-transfer.index');
Route::get('/inter-university-transfer/payment', [InterUniversityTransferController::class, 'paymentPage'])->name('inter-transfer.payment');
Route::post('/inter-university-transfer/initialize-payment', [InterUniversityTransferController::class, 'initializePayment'])->name('inter-transfer.initialize-payment');
Route::get('/inter-university-transfer/verify', [InterUniversityTransferController::class, 'verifyPayment'])->name('inter-transfer.verify');
Route::get('/inter-university-transfer/form', [InterUniversityTransferController::class, 'applicationForm'])->name('inter-transfer.form');
Route::post('/inter-university-transfer/store', [InterUniversityTransferController::class, 'store'])->name('inter-transfer.store');
Route::post('/inter-university-transfer/upload-documents', [InterUniversityTransferController::class, 'uploadDocuments'])->name('inter-transfer.upload-documents');
Route::post('/inter-university-transfer/upload-jamb-result', [InterUniversityTransferController::class, 'uploadJambResult'])->name('inter-transfer.upload-jamb-result');
Route::post('/inter-university-transfer/get-departments', [InterUniversityTransferController::class, 'getDepartments'])->name('inter-transfer.get-departments');
Route::post('/inter-university-transfer/get-programs', [InterUniversityTransferController::class, 'getPrograms'])->name('inter-transfer.get-programs');

// Admin/Staff routes
Route::get('/inter-university-transfer/admin', [InterUniversityTransferController::class, 'adminIndex'])->name('inter-transfer.admin')->middleware('role');
Route::post('/inter-university-transfer/admin/letters', [InterUniversityTransferController::class, 'downloadSelection'])->name('inter-transfer.letters')->middleware('role');
Route::get('/inter-university-transfer/show/{id}', [InterUniversityTransferController::class, 'show'])->name('inter-transfer.show')->middleware('role');
Route::get('/inter-university-transfer/bulk-edit/{id}', [InterUniversityTransferController::class, 'bulkEdit'])->name('inter-transfer.bulk-edit')->middleware('role');
Route::post('/inter-university-transfer/bulk-update/{id}', [InterUniversityTransferController::class, 'bulkUpdate'])->name('inter-transfer.bulk-update')->middleware('role');
Route::post('/inter-university-transfer/hod-action/{id}', [InterUniversityTransferController::class, 'hodAction'])->name('inter-transfer.hod-action')->middleware('role');
Route::post('/inter-university-transfer/dean-action/{id}', [InterUniversityTransferController::class, 'deanAction'])->name('inter-transfer.dean-action')->middleware('role');
Route::post('/inter-university-transfer/provost-action/{id}', [InterUniversityTransferController::class, 'provostAction'])->name('inter-transfer.provost-action')->middleware('role');
Route::post('/inter-university-transfer/registrar-action/{id}', [InterUniversityTransferController::class, 'registrarAction'])->name('inter-transfer.registrar-action')->middleware('role');
Route::post('/inter-university-transfer/vc-action/{id}', [InterUniversityTransferController::class, 'vcAction'])->name('inter-transfer.vc-action')->middleware('role');
Route::get('/inter-university-transfer/admission-letter/{id}', [InterUniversityTransferController::class, 'generateAdmissionLetter'])->name('inter-transfer.admission-letter')->middleware('role');

// System Settings Routes
Route::get('/settings/general', [App\Http\Controllers\SystemSettingsController::class, 'index'])->name('settings.general')->middleware('role');
Route::post('/settings/update', [App\Http\Controllers\SystemSettingsController::class, 'update'])->name('settings.update')->middleware('role');
Route::post('/settings/update-single', [App\Http\Controllers\SystemSettingsController::class, 'updateSingle'])->name('settings.update-single')->middleware('role');
Route::post('/settings/security/request-nin-update', [App\Http\Controllers\SystemSettingsController::class, 'requestStudentNinUpdate'])->name('settings.request-nin-update')->middleware('role');
Route::post('/settings/security/student-nin-verification', [App\Http\Controllers\SystemSettingsController::class, 'setStudentNinVerification'])->name('settings.student-nin-verification')->middleware('role');
Route::post('/settings/security/student-profile-update', [App\Http\Controllers\SystemSettingsController::class, 'setStudentProfileUpdate'])->name('settings.student-profile-update')->middleware('role');
Route::post('/settings/reset', [App\Http\Controllers\SystemSettingsController::class, 'resetDefaults'])->name('settings.reset')->middleware('role');
Route::get('/settings/export', [App\Http\Controllers\SystemSettingsController::class, 'export'])->name('settings.export')->middleware('role');

// Offline Payment Confirmation Routes
Route::get('/offline-payments/search', [App\Http\Controllers\FeesDueController::class, 'searchApplicants'])->name('offline-payments.search')->middleware('role');
Route::post('/offline-payments/confirm', [App\Http\Controllers\FeesDueController::class, 'confirmPayment'])->name('offline-payments.confirm')->middleware('role');
Route::get('/fees-due/school-summary', [App\Http\Controllers\FeesDueController::class, 'schoolSummary'])
    ->name('fees-due.school-summary')
    ->middleware('role');
Route::get('/fees-due/school-records', [App\Http\Controllers\FeesDueController::class, 'schoolRecords'])
    ->name('fees-due.school-records')
    ->middleware('role');
Route::get('/fees-due/ug-summary', [App\Http\Controllers\FeesDueController::class, 'undergraduateSummary'])->middleware('role');
Route::get('/fees-due/rrr-lookup', [App\Http\Controllers\FeesDueController::class, 'lookupFeesDueRemitaReference'])
    ->name('fees-due.rrr-lookup')
    ->middleware('role');

// Administrator-initiated Remita payment workspace.
Route::get('/admin/make-payment', [App\Http\Controllers\FeesDueController::class, 'adminPaymentPage'])
    ->name('admin.make-payment')
    ->middleware('role');
Route::get('/admin/make-payment/recipient', [App\Http\Controllers\FeesDueController::class, 'adminPaymentRecipient'])
    ->name('admin.make-payment.recipient')
    ->middleware('role');
Route::post('/admin/make-payment/reconcile/lookup', [App\Http\Controllers\FeesDueController::class, 'lookupExternalRemitaPayment'])
    ->name('admin.make-payment.reconcile.lookup')
    ->middleware('role');
Route::post('/admin/make-payment/reconcile', [App\Http\Controllers\FeesDueController::class, 'reconcileExternalRemitaPayment'])
    ->name('admin.make-payment.reconcile')
    ->middleware('role');
Route::post('/admin/make-payment', [App\Http\Controllers\FeesDueController::class, 'createAdminPayment'])
    ->name('admin.make-payment.create')
    ->middleware('role');
Route::post('/admin/make-payment/{id}/verify', [App\Http\Controllers\FeesDueController::class, 'verifyAdminPayment'])
    ->name('admin.make-payment.verify')
    ->middleware('role');
Route::post('/admin/make-payment/{id}/cancel', [App\Http\Controllers\FeesDueController::class, 'cancelAdminPayment'])
    ->name('admin.make-payment.cancel')
    ->middleware('role');

Route::get('/verify-payments', [PaymentComplaintController::class, 'adminIndex'])
    ->name('verify-payments.index')->middleware('role');
Route::get('/verify-payments/pg', [PaymentComplaintController::class, 'pgIndex'])
    ->name('verify-payments.pg')->middleware('role');
Route::get('/verify-payments/pg/attachments/{attachment}', [PaymentComplaintController::class, 'pgAttachment'])
    ->name('verify-payments.pg.attachment')->middleware('role');
Route::get('/verify-payments/pg/{id}', [PaymentComplaintController::class, 'pgShow'])
    ->name('verify-payments.pg.show')->middleware('role');
Route::post('/verify-payments/pg/bulk-approve', [PaymentComplaintController::class, 'pgBulkApprove'])
    ->name('verify-payments.pg.bulk-approve')->middleware('role');
Route::post('/verify-payments/pg/{id}/{action}', [PaymentComplaintController::class, 'pgAction'])
    ->where('action', 'verify|approve|reject')->name('verify-payments.pg.action')->middleware('role');
Route::post('/verify-payments/pg/{id}/items/{item}/{action}', [PaymentComplaintController::class, 'pgItemAction'])
    ->where('action', 'verify|approve|reject')->name('verify-payments.pg.item-action')->middleware('role');
Route::get('/verify-payments/{id}', [PaymentComplaintController::class, 'adminShow'])
    ->whereNumber('id')->name('verify-payments.show')->middleware('role');
Route::post('/verify-payments/{id}/payments/{invoice}/academic', [PaymentComplaintController::class, 'updatePaymentAcademic'])
    ->whereNumber('id')->whereNumber('invoice')->name('verify-payments.payment-academic')->middleware('role');
Route::post('/verify-payments/{id}/verify', [PaymentComplaintController::class, 'verify'])
    ->whereNumber('id')->name('verify-payments.verify')->middleware('role');
Route::post('/verify-payments/{id}/approve', [PaymentComplaintController::class, 'approve'])
    ->whereNumber('id')->name('verify-payments.approve')->middleware('role');
Route::post('/verify-payments/{id}/reject', [PaymentComplaintController::class, 'reject'])
    ->whereNumber('id')->name('verify-payments.reject')->middleware('role');
Route::post('/verify-payments/{id}/status', [PaymentComplaintController::class, 'updateStatus'])
    ->whereNumber('id')->name('verify-payments.status')->middleware('role');
Route::post('/verify-payments/bulk-approve', [PaymentComplaintController::class, 'bulkApprove'])
    ->name('verify-payments.bulk-approve')->middleware('role');

Route::get('/pdf-viewers', function (Request $request) {
    $pdfPath = $request->query('file');  // Get the PDF file path from the query parameter
    return redirect()->to('/pdf-viewers/web/viewer.html?file=' . urlencode($pdfPath));
});

Route::match(['get', 'post'], '/generate-session-history', [App\Http\Controllers\SessionHistoryController::class, 'generateFromEntry']);

Route::post('/sync pages', [App\Http\Controllers\PagesController::class, 'syncGroups'])->middleware('role');
Route::post('/create page-action', [App\Http\Controllers\PagesController::class, 'createAction'])->middleware('role');
Route::post('/sync page-actions', [App\Http\Controllers\PagesController::class, 'syncActions'])->middleware('role');

// Curriculum preview uses the same filters as the programme course registration page.
Route::get('/program-course-registration/preview', [ProgramCourseRegistrationController::class, 'previewPdf'])
    ->name('program-course-registration.preview')
    ->middleware('role');
Route::get('/program-course-registration/departments/{faculty}', [ProgramCourseRegistrationController::class, 'curriculumDepartments'])
    ->name('program-course-registration.departments')
    ->middleware('role');
Route::get('/program-course-registration/programmes/{department}', [ProgramCourseRegistrationController::class, 'curriculumProgrammes'])
    ->name('program-course-registration.programmes')
    ->middleware('role');
Route::post('/program-course-registration/submit-review', [ProgramCourseRegistrationController::class, 'submitReview'])
    ->name('program-course-registration.submit-review')
    ->middleware('role');
Route::get('/program-course-registration/review-summary', [ProgramCourseRegistrationController::class, 'reviewSummaryPdf'])
    ->name('program-course-registration.review-summary')
    ->middleware('role');

$links = [
    'faculty',
    'department',
    'program',
    'semester',
    'session',
    'halls',
    'hall allocation',
    'fees due',
    'fees type',
    'fees master list',
    'students list',
    'student id card',
    'course allocation',
    'course material',
    'attendance',
    'assignment',
    'student exit',
    'status',
    'results',
    'approve results',
    'college results',
    'program course registration',
    'student course registration',
    'summary of graduation',
    'press release',
    'computation record',
    'transcript',
    'school fees',
    'hostel fees',
    'staff',
    'pages',
    'rolls',
    'election settings',
    'election positions',
    'election candidates',
    'election votes',
    'election general',
    'election faculty',
    'election hostel',
    'election lga',
    'election results',
    'manage fixed assets',
    'fixed assets',
    'fixed assets depreciation',
    'fixed assets analysis',
    'fixed assets disposal',
    'grading system',
    'committee',
    'committee role',
    'committee membership',
    'committee meetings',
    'sub committee',
    'session history',
    'student course registration',
];
$controllers = array();
foreach ($links as $key => $link) {
    $controllers[] = str_replace(' ', '', ucwords($link));
}
foreach ($links as $key => $link) {
    $controller = 'App\\Http\\Controllers\\' . $controllers[$key] . 'Controller';
    Route::get("/$link", [$controller, 'index'])->middleware('role');
    Route::post("/create $link", [$controller, 'create'])->middleware('role');
    Route::post("/update $link", [$controller, 'update'])->middleware('role');
    Route::post("/delete $link", [$controller, 'delete'])->middleware('role');
    Route::post("/upload $link", [$controller, 'upload'])->middleware('role');
}

// A grading scale is edited as one complete set of mark bands. Keep this
// separate from the generic update route, which assigns a scale to courses.
Route::post('/edit grading system', [App\Http\Controllers\GradingSystemController::class, 'edit'])->middleware('role');

// Recruitment Routes
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\RecruitmentManagementController;
use App\Http\Controllers\RecruitmentAccessController;
Route::get('/recruitment', [RecruitmentController::class, 'index'])->name('recruitment.index')->middleware('role');
Route::get('/recruitment/data', [RecruitmentController::class, 'data'])->name('recruitment.data')->middleware('role');
Route::get('/recruitment/management', [RecruitmentManagementController::class, 'index'])->name('recruitment.management')->middleware('role');
Route::get('/recruitment/download-cv/{id}', [RecruitmentController::class, 'downloadCV'])->name('recruitment.download.cv')->middleware('role');
Route::post('/recruitment/export/pdf', [RecruitmentController::class, 'exportPdf'])->name('recruitment.export.pdf')->middleware('role');
Route::post('/recruitment/export/excel', [RecruitmentController::class, 'exportExcel'])->name('recruitment.export.excel')->middleware('role');
Route::post('/recruitment/{id}/status', [RecruitmentController::class, 'updateApplicationStatus'])->name('recruitment.application.status')->middleware('role');

Route::prefix('recruitment/access')->name('recruitment.access.')->middleware('role')->group(function () {
    Route::get('/', [RecruitmentAccessController::class, 'index']);
    Route::post('/store', [RecruitmentAccessController::class, 'store'])->name('store');
    Route::post('/update/{id}', [RecruitmentAccessController::class, 'update'])->name('update');
    Route::post('/delete/{id}', [RecruitmentAccessController::class, 'destroy'])->name('delete');
    Route::get('/users', [RecruitmentAccessController::class, 'users'])->name('users');
    Route::get('/departments', [RecruitmentAccessController::class, 'departments'])->name('departments');
    Route::get('/posts', [RecruitmentAccessController::class, 'posts'])->name('posts');
});

Route::get('/recruitment/{id}', [RecruitmentController::class, 'show'])->name('recruitment.show')->middleware('role');
