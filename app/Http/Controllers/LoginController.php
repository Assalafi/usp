<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Alumni;
use App\Models\HostelPin;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use App\Support\ReturningStudentFeeBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;

class LoginController extends Controller
{
    //
    function auth(Request $req)
    {
        // get user_id from Student table where username = $req -> email or jamb_no = $req -> email
        $user_id = Student::where('username', $req->email)
            ->orWhere('jamb_no', $req->email)
            ->limit(1)
            ->value('user_id');
        if ($user_id > 0) {
        } else {
            $user_id = User::where('username', $req->email)
                ->limit(1)
                ->value('id');
            // dd($user_id);
        }

        $user = User::select('accType', 'id', 'gender', 'level', 'program', 'faculty', 'status', 'password')->find($user_id);
        if ($user && Hash::check((string) $req->password, $user->password)) {
            $req->session()->put('username', $req->email);
            $data = collect([$user]);
            foreach ($data as $row) {
                // These foreign IDs are VARCHAR columns. Numeric bindings force
                // MySQL to scan students/invoices instead of using their indexes.
                $linkedUserId = (string) $row->id;
                $req->session()->put('accType', $row->accType);
                $req->session()->put('id', (string) $row->id);
                $req->session()->put('gender', $row->gender);
                $req->session()->put('level', $row->level);
                $system_session = DB::table('session')->where('status', '1')->value('title');
                $system_semester = DB::table('semester')->where('status', '1')->value('semester');
                $req->session()->put('system_session', $system_session);
                $req->session()->put('system_semester', $system_semester);

                if ($row->accType == 'Student') {
                    $entry_session = '2021/2022';
                    $entry_level = $row->level;
                    $id_number = $req->email;
                    $id_no = 0;
                    $flag = 0;

                    $stds = Student::where('user_id', $linkedUserId)->select('session_of_entry', 'level_of_entry', 'username', 'id_no', 'program', 'faculty', 'level', 'state_origin', 'lga_origin', 'update_profile', 'duration', 'father_phone', 'level_flag')->get();
                    foreach ($stds as $std) {
                        $flag = 1;
                        $entry_session = $std->session_of_entry;
                        $entry_level = $std->level_of_entry;
                        $id_number = $std->username;
                        $id_no = $std->id_no;
                        // if $std->father_phone is null or empty string, activeProfile is 0
                        if (!empty($std->father_phone)) {
                            $activeProfile = 1;
                        } else {
                            $activeProfile = 0;
                        }
                        $req->session()->put('activeProfile', $activeProfile);
                        $req->session()->put('state', $std->state_origin);
                        $req->session()->put('lga', $std->lga_origin);
                        $req->session()->put('update_profile', $std->update_profile);
                        $req->session()->put('program', $std->program);
                        $req->session()->put('faculty', $std->faculty);
                        $req->session()->put('current_level', $std->level);
                        // The student's current academic level is authoritative.
                        // Do not restore the legacy users.level value here because
                        // it can lag behind students.level after a level update.
                        $req->session()->put('level', $std->level ?: $row->level);
                        $req->session()->put('duration', $std->duration);
                        $req->session()->put('level_flag', $std->level_flag);
                        $req->session()->put('structure_id', $std->structure_id);
                    }
                    if ($flag == 0) {
                        return redirect()->back()->with('error', 'Your Record not Found on this Portal, Visit Student Affairs.');
                    }

                    $req->session()->put('session_of_entry', $entry_session);
                    $req->session()->put('level_of_entry', $entry_level);
                    $req->session()->put('id_number', $id_number);
                    $req->session()->put('id_no', $id_no);
                    if ($row->status == '0') {
                        $req->session()->flash('info', 'Update Your Password');
                        return redirect('/account validation');
                    }
                    $req->session()->put('student_session', $entry_session);
                    // Put returning students with an outstanding programme-fee
                    // balance straight into the protected clearance flow at
                    // login. The global middleware remains the second line of
                    // defence for already-authenticated sessions.
                    $profileSubmittedForFeeGate = Student::where('user_id', $linkedUserId)
                        ->where('profile_status', 'submitted')
                        ->whereNotNull('profile_submitted_at')
                        ->exists();
                    if ($profileSubmittedForFeeGate) {
                        $feeBalance = ReturningStudentFeeBalance::forUser($linkedUserId);
                        if ($feeBalance['is_returning'] && (float) $feeBalance['balance'] > 0) {
                            $req->session()->put('log', '1');
                            return redirect('/student-fee-clearance')->with('error',
                                'Please pay your full outstanding programme-fee balance for '
                                . $feeBalance['session'] . ' before using the portal for the new academic session.');
                        }
                    }
                    $profileIsSubmitted = Student::where('user_id', $linkedUserId)
                        ->where('profile_status', 'submitted')
                        ->whereNotNull('profile_submitted_at')
                        ->exists();
                    if (($system_session == $entry_session) && $row->accType == 'Student' && $profileIsSubmitted) {
                        $payment = DB::table('invoices')->where(['username' => $linkedUserId, 'serviceTypeId' => '365039916', 'session' => $system_session, 'status' => 'Paid'])->select('id')->value('id');
                        // echo $payment;
                        // die;
                        if ($payment > 0) {
                            // dd('1');
                        } else {
                            // Keep the authenticated session active while a new
                            // student completes the first-session school-fee
                            // payment.  This branch returns before the common
                            // login finalisation below, so without this marker
                            // the Remita verification callback treats the
                            // student as unauthenticated and sends them back
                            // to the login page.
                            $req->session()->put('log', '1');
                            $req->session()->put('payment', '1');
                            return redirect('/school-fees')->with('info', 'Proceed with your payment.');
                        }
                    }
                } elseif ($row->accType == 'Transfer') {
                    $req->session()->put('log', '1');
                    $req->session()->flash('success', 'Successfully Login');
                    return redirect('/inter-university-transfer');
                } elseif ($row->accType == 'Applicant') {
                    // Post UTME Screening is Closed
                    // return redirect()->back()->with('info', 'Post UTME Screening is Closed');

                    if ($row->status == '0') {
                        $req->session()->flash('info', 'Update Your Password');
                        return redirect('/account validation');
                    }
                    $applicant = Applicant::where('user_id', $linkedUserId)->first();
                    $putme_session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
                    if ($applicant) {
                        $paymentStatus = Invoice::where(['description' => 'POST UTME', 'session' => $putme_session, 'status' => 'Paid', 'username' => $linkedUserId])->select('id')->value('id');
                        if ($paymentStatus > 0) {
                            $req->session()->put('log', '1');
                            $req->session()->flash('success', 'Successfully Login');
                            return redirect('/application');
                        } else {
                            $req->session()->put('payment', '1');
                            return redirect('/applicant-fees')->with('info', 'Proceed with your payment.');
                        }
                    }
                } else {
                    $staffRecord = DB::table('staff')->where('username', session('username'))->select('appointment', 'unit', 'faculty', 'department', 'program')->get();
                    foreach ($staffRecord as $rec) {
                        $req->session()->put('appointment', $rec->appointment);
                        $req->session()->put('unit', $rec->unit);
                        $req->session()->put('faculty', $rec->faculty);
                        $req->session()->put('department', $rec->department);
                        $req->session()->put('program', $rec->program);
                        $req->session()->put('processed', 0);
                        $req->session()->put('total', 0);
                    }
                }
            }
            //dd('Hii');
            $req->session()->put('log', '1');
            $req->session()->flash('success', 'Successfully Login');
            return redirect('/dash');
        } else {
            // $req -> session() -> flash('errror', 'Wrong ID Or Password');
            // return redirect('/');
            return redirect()->back()->with('error', 'Wrong ID Or Password');
        }
    }

    /**
     * Display the dedicated Alumni sign-in screen.
     */
    public function alumniLoginPage()
    {
        if (session()->has('log') && session('accType') === 'Alumni') {
            return redirect('/dash');
        }

        return view('alumni-login');
    }

    /**
     * Authenticate only Alumni accounts. Student, staff and applicant
     * credentials are deliberately rejected on this entry point.
     */
    public function alumniAuth(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'username.required' => 'Enter your Alumni username or ID number.',
            'password.required' => 'Enter your password.',
        ]);

        $login = trim($validated['username']);
        $user = User::where('accType', 'Alumni')->where('username', $login)->first();
        $alumni = Alumni::where('username', $login)
            ->orWhere('id_no', $login)
            ->first();

        if (!$user && $alumni) {
            $user = User::where('id', $alumni->user_id)->where('accType', 'Alumni')->first();
        }
        if (!$alumni && $user) {
            $alumni = Alumni::where('user_id', $user->id)->first();
        }

        if (!$user || !$alumni || !Hash::check($validated['password'], (string) $user->password)) {
            return back()->withInput($request->only('username'))
                ->with('error', 'The Alumni username/ID number or password is incorrect.');
        }
        if ((string) $user->status === '0') {
            return back()->withInput($request->only('username'))
                ->with('error', 'This Alumni account is currently inactive. Please contact the Alumni office.');
        }

        $request->session()->regenerate();
        $systemSession = DB::table('session')->where('status', '1')->value('title');
        $systemSemester = DB::table('semester')->where('status', '1')->value('semester');
        $loginUsername = trim((string) ($alumni->username ?: $user->username));
        $idNumber = trim((string) ($alumni->id_no ?: $loginUsername));

        $request->session()->put([
            'log' => '1',
            'username' => $loginUsername,
            'accType' => 'Alumni',
            'id' => (string) $user->id,
            'id_number' => $idNumber,
            'id_no' => $idNumber,
            'gender' => $alumni->gender,
            'program' => $alumni->program,
            'faculty' => null,
            'department' => null,
            'activeProfile' => 1,
            'system_session' => $systemSession,
            'system_semester' => $systemSemester,
        ]);
        $request->session()->flash('success', 'Welcome back, ' . ($alumni->fullname ?: 'Alumni') . '.');

        return redirect('/dash');
    }

    function accountValidations(Request $request)
    {
        $data['id'] = '1';
        return view('account validation', $data);
    }

    function accountValidation(Request $request)
    {
        try {
            $this->validate($request, [
                'picture' => 'required|image|mimes:jpeg,png,jpg|max:200',  // 200 KB
            ], [
                'picture.required' => 'Please choose a file.',
                'picture.file' => 'Invalid file format.',
                'picture.mimetypes' => 'Invalid file format. Please upload a PNG, JPEG or JPEG image.',
                'picture.max' => 'File size must be less than 200KB.',
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Check Image Format Or Size');
        }

        $p1 = $request->p1;
        $p2 = $request->p2;
        if ($p1 == $p2) {
            if ($request->file('picture')) {
                $dot = $request->file('picture')->getClientOriginalExtension();
                $request->file('picture')->storeAs('picture', session('id') . '.' . $dot, 'public');

                $applicant = Student::where(['user_id' => session('id')])->update([
                    'picture' => session('id') . '.' . $dot
                ]);
            }

            User::where('username', session('username'))->update([
                'password' => Hash::make($request->p1),
                'status' => '1'
            ]);
            $system_session = DB::table('session')->where('status', '1')->value('title');
            // dd($system_session);
            if ('Applicant' == session('accType')) {
                $request->session()->put('payment', '1');
                return redirect('/applicant-fees')->with('info', 'Proceed with your payment.');
            } elseif ($system_session == session('session_of_entry')) {
                $request->session()->put('payment', '1');
                return redirect('/school-fees')->with('info', 'Proceed with your payment.');
            } else if (session('session_of_entry') == '2021/2022') {
                $request->session()->put('log', '1');
                return redirect('/dash')->with('success', 'Password Updated');
            }
        } else {
            return redirect()->back()->with('error', 'Password did not matched!!!');
        }
    }

    function pin(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $data['page'] = 'validate hostel pin';
        $data['hostelPins'] = HostelPin::where('username', session('id_number'))
            ->orderBy('id')
            ->get();
        $data['hostelPin'] = $data['hostelPins']->first();
        return view('main', $data);
        // return view('validate hostel pin', $data);
    }

    function fpassword(Request $req)
    {
        $data['page'] = 'forgot password';
        return view('forgot password', $data);
    }

    function validatePin(Request $req)
    {
        $user = User::where('id', session('id'))->first();
        if ($user) {
            $studentId = session('id_number');
            if (!$studentId) {
                return redirect()->back()->with('error', 'Your student ID could not be found in this session. Please sign in again.');
            }

            // A student may have only one active validation. This also handles
            // older duplicate records safely instead of assigning another PIN.
            if (HostelPin::where('username', $studentId)->exists()) {
                return redirect()->back()->with('info', 'A hostel PIN is already validated for your account.');
            }

            $pin = HostelPin::where('pin', $req->password)->first();
            if ($pin) {
                if ($pin['username'] == 'Awaiting') {
                    $exist = HostelPin::where('username', $studentId)->first();
                    if ($exist) {
                        return redirect()->back()->with('error', "You can't Have Multiple PIN");
                    }
                    HostelPin::where('id', $pin['id'])->update([
                        'username' => $studentId,
                    ]);
                    Cache::forget('hostel:pins:' . sha1((string) $studentId));
                    User::where('id', session('id'))->update([
                        'gender' => strtoupper($req->gender),
                    ]);

                    $req->session()->put('gender', $req->gender);
                    return redirect()->back()->with('success', 'Successfully Validated');
                } else {
                    return redirect()->back()->with('error', 'Used PIN');
                }
            } else {
                return redirect()->back()->with('error', 'Invalid PIN');
            }
        } else {
            return redirect()->back()->with('error', 'Oopss!!! Your record not found!!!');
        }
    }

    function forgot(Request $req)
    {
        $user = HostelPin::where('username', $req->email)->first();

        if ($user) {
            $exist = HostelPin::where('username', $req->email)->first();
            if ($exist['pin'] == $req->password) {
                User::where('username', $req->email)->update([
                    'password' => Hash::make($req->password),
                    'gender' => strtoupper($req->gender),
                ]);
                return redirect('/')->with('success', 'Use your PIN as Password');
            } else {
                return redirect()->back()->with('error', 'Use your initial PIN');
            }
        } else {
            return redirect()->back()->with('error', 'No validation history with this ID Number');
        }
    }

    function update(Request $req)
    {
        $p1 = $req->p1;
        $p2 = $req->p2;
        if ($p1 == $p2) {
            User::where('username', session('username'))->update([
                'password' => Hash::make($req->p1),
            ]);
            return redirect('/dash')->with('success', 'Password Updated');
        } else {
            return redirect()->back()->with('error', 'Password did not matched!!!');
        }
    }

    function resetPassword(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $username = trim((string) $req->input('username'));
        if ($username === '') {
            return redirect('/reset-passwords')->with('error', 'Enter the user ID number, JAMB number, or complete email address.');
        }

        // Reset requests come from several account types.  Transfer accounts
        // use their email address as the users.username value, while older
        // records may have different casing or stray whitespace.  Resolve the
        // account once, using a normalized lookup, then reset only that exact
        // user record.
        $normalizedUsername = mb_strtolower($username);
        $account = User::query()
            ->select('id', 'username', 'accType')
            ->whereRaw('LOWER(TRIM(username)) = ?', [$normalizedUsername])
            ->first();

        // A transfer application keeps the account email and linked user ID;
        // this fallback repairs legacy records where users.username and the
        // application email were not stored in exactly the same format.
        if (!$account) {
            $transferUserId = DB::table('inter_university_transfer')
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedUsername])
                ->whereNotNull('user_id')
                ->value('user_id');
            if ($transferUserId) {
                $account = User::query()->select('id', 'username', 'accType')->find($transferUserId);
            }
        }

        // Administrators sometimes enter the local part with a domain suffix
        // (for example, name.com) instead of the complete mailbox.  Accept it
        // only when it resolves to one—and only one—Transfer account, so a
        // broad or ambiguous match can never reset the wrong user.
        if (!$account && !str_contains($normalizedUsername, '@')) {
            $localPart = preg_replace('/\\.(?:com|net|org|ng|edu)(?:\\.ng)?$/', '', $normalizedUsername);
            if ($localPart && $localPart !== $normalizedUsername) {
                $transferAccounts = User::query()
                    ->select('id', 'username', 'accType')
                    ->where('accType', 'Transfer')
                    ->whereRaw('LOWER(username) LIKE ?', [$localPart . '@%'])
                    ->limit(2)
                    ->get();
                if ($transferAccounts->count() === 1) {
                    $account = $transferAccounts->first();
                }
            }
        }

        $newPassword = str_pad(rand(0, 99999999), 8, '0', STR_PAD_LEFT);

        $applicant_id = Applicant::whereRaw('LOWER(TRIM(username)) = ?', [$normalizedUsername])->value('user_id');
        if($applicant_id > 0){
            User::where('id', $applicant_id)->update([
                'password' => Hash::make($newPassword),
            ]);
            return redirect('/reset-passwords')->with('success', "Password for $username reset successfully. New password: $newPassword");
        }
        $user_id = Student::whereRaw('LOWER(TRIM(username)) = ?', [$normalizedUsername])->value('user_id');
        if ($user_id > 0) {
            User::where('id', $user_id)->update([
                'password' => Hash::make($newPassword),
            ]);
            return redirect('/reset-passwords')->with('success', "Password for $username reset successfully. New password: $newPassword");
        } else {
            $student = Student::where('jamb_no', $username)->select('user_id', 'username')->first();
            if ($student) {
                User::where('id', $student->user_id)->update([
                    'password' => Hash::make($newPassword),
                ]);
                return redirect('/reset-passwords')->with('success', "Password for {$student->username} reset successfully. New password: $newPassword");
            } else {
                // maybe is staff
                $user_id = $account ? $account->id : User::query()
                    ->whereRaw('LOWER(TRIM(username)) = ?', [$normalizedUsername])
                    ->value('id');
                if ($user_id > 0) {
                    if (session('accType') != 'Admin') {
                        // return redirect('/reset-passwords')->with('error', 'You are not authorized to reset this password');
                    }
                    User::where('id', $user_id)->update([
                        'password' => Hash::make($newPassword),
                    ]);
                    return redirect('/reset-passwords')->with('success', "Password for $username reset successfully. New password: $newPassword");
                } else {
                    return redirect('/reset-passwords')->with('error', 'User not found');
                }
            }
        }
    }

    function updatePassword(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $p1 = $req->p1;
        $p2 = $req->p2;

        if ($p1 == $p2) {
            $userId = $req->id ?? session('id');
            User::where('id', $userId)->update([
                'password' => Hash::make($req->p1),
            ]);
            return redirect()->back()->with('success', 'Password Updated');
        } else {
            return redirect()->back()->with('error', 'Password did not matched!!!');
        }
    }
}
