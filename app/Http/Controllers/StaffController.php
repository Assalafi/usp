<?php

namespace App\Http\Controllers;

use App\Imports\DegreeImport;
use App\Imports\StaffImport;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Dompdf\Dompdf;
use Dompdf\Options;
use setasign\Fpdi\Fpdi;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffController extends Controller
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
        if (!session()->has('log')) {
            return redirect('/');
        }
        if ($req->has('_token')) {
            $data = $req->all();
            unset($data['_token']);
            $filteredData = array_filter($data, function ($v) {
                return $v !== '' && $v !== 'all' && $v !== null;
            });
            $query = DB::table($this->table);
            foreach ($filteredData as $key => $value) {
                // Map old field names to new field names for filtering
                if ($key === 'unit_id' && $value) {
                    $query->where('unit_id', $value);
                } elseif ($key === 'designation_id' && $value) {
                    $query->where('designation_id', $value);
                } elseif ($key === 'grade_id' && $value) {
                    $query->where('grade_id', $value);
                } elseif ($key === 'step_id' && $value) {
                    $query->where('step_id', $value);
                } elseif ($key === 'profile_status' && $value) {
                    if ($value === 'Submitted') {
                        $query->where('profile_completion', 100);
                    } elseif ($value === 'Incomplete') {
                        $query->where('profile_completion', '<', 100)->orWhereNull('profile_completion');
                    }
                } elseif ($value) {
                    $query->where($key, $value);
                }
            }
            $data['data'] = $query->paginate(500);
        } else {
            $data['data'] = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 500);
        }
        $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
        $data['designation'] = DB::table('designations')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
        $data['unit'] = DB::table('units')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
        $data['grade'] = DB::table('grades')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
        $data['step'] = DB::table('steps')->where(['status' => '1'])->select('id', 'name')->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get();
        $data['appointment'] = DB::table($this->table)->whereNotNull('appointment')->select('appointment')->distinct()->orderBy('appointment', 'ASC')->get();
        $data['fees_type'] = DB::table('fees_type')->where(['status' => '1'])->select('title')->orderBy('title', 'ASC')->get();
        $data['session'] = DB::table('session')->where(['status' => '1'])->select('title')->orderBy('title', 'ASC')->get();
        $data['page'] = $this->page;
        $data['title'] = $this->title;
        $data['exportColumns'] = $this->getExportColumns();
        return view('main', $data);
    }

    private function getExportColumns()
    {
        return [
            'S/NO' => 'S/NO',
            'SP. NO' => 'SP. No.',
            'TITLE' => 'Title',
            'FULL NAME' => 'Full Name',
            'FIRST NAME' => 'First Name',
            'MIDDLE NAME' => 'Middle Name',
            'LAST NAME' => 'Last Name',
            'TI NO' => 'TI No.',
            'NIN' => 'NIN',
            'GENDER' => 'Gender',
            'MARITAL STATUS' => 'Marital Status',
            'DOB' => 'Date of Birth',
            'NATIONALITY' => 'Nationality',
            'STATE OF ORIGIN' => 'State of Origin',
            'LGA' => 'LGA',
            'STAFF CATEGORY' => 'Staff Category',
            'APPOINTMENT' => 'Appointment',
            'CURRENT RANK' => 'Current Rank',
            'RANK OF FIRST APPOINTMENT' => 'Rank of First Appointment',
            'UNIT' => 'Unit',
            'FACULTY' => 'Faculty',
            'DEPARTMENT' => 'Department',
            'DATE OF FIRST APPOINTMENT' => 'Date of First Appointment',
            'DATE OF ASSUMPTION' => 'Date of Assumption',
            'DATE OF CONFIRMATION' => 'Date of Confirmation',
            'DATE OF LAST PROMOTION' => 'Date of Last Promotion',
            'EMPLOYEE STATUS' => 'Employee Status',
            'STAFF STATUS' => 'Staff Status',
            'PHONE NUMBER' => 'Phone Number',
            'E-MAIL' => 'E-mail',
            'ADDRESS' => 'Address',
            'NEXT OF KIN NAME' => 'Next of Kin Name',
            'NEXT OF KIN RELATIONSHIP' => 'Next of Kin Relationship',
            'NEXT OF KIN PHONE' => 'Next of Kin Phone',
            'NEXT OF KIN ADDRESS' => 'Next of Kin Address',
            'BANK NAME' => 'Bank Name',
            'ACCOUNT NUMBER' => 'Account Number',
            'BVN' => 'BVN',
            'PENSION NUMBER' => 'Pension Number',
            'PROFILE STATUS' => 'Profile Status',
        ];
    }

    /** Build export name parts from existing profile values without schema changes. */
    private function staffNameParts(object $row): array
    {
        $fullName = trim((string) ($row->name ?? ''));
        if ($fullName === '') {
            $fullName = trim(implode(' ', array_filter([
                trim((string) ($row->first_name ?? '')),
                trim((string) ($row->middle_name ?? $row->other_name ?? '')),
                trim((string) ($row->last_name ?? '')),
            ])));
        }

        // Recognise honorifics only at the start so words inside a person's
        // actual name are never removed. Multiple leading titles are allowed.
        $titleLabels = [
            'professor' => 'Prof.', 'prof' => 'Prof.', 'doctor' => 'Dr.', 'dr' => 'Dr.',
            'mr' => 'Mr.', 'mrs' => 'Mrs.', 'miss' => 'Miss', 'ms' => 'Ms.',
            'engineer' => 'Engr.', 'engr' => 'Engr.', 'architect' => 'Arch.', 'arch' => 'Arch.',
            'barrister' => 'Barr.', 'barr' => 'Barr.', 'reverend' => 'Rev.', 'rev' => 'Rev.',
            'pastor' => 'Pastor', 'pst' => 'Pastor', 'alhaji' => 'Alhaji', 'alhaja' => 'Alhaja',
            'hajiya' => 'Hajiya', 'hajia' => 'Hajia', 'honourable' => 'Hon.', 'honorable' => 'Hon.',
            'hon' => 'Hon.', 'chief' => 'Chief', 'sheikh' => 'Sheikh', 'sheik' => 'Sheikh',
            'mallam' => 'Mallam', 'imam' => 'Imam',
        ];
        $prefixPattern = '/^(' . implode('|', array_keys($titleLabels)) . ')\.?\s*,?\s+/iu';
        $nameForParts = $fullName;
        $titles = [];
        while (preg_match($prefixPattern, $nameForParts, $match)) {
            $key = mb_strtolower(rtrim($match[1], '.'));
            $titles[] = $titleLabels[$key];
            $nameForParts = ltrim(substr($nameForParts, strlen($match[0])));
        }

        $parts = preg_split('/\s+/u', $nameForParts, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $count = count($parts);

        return [
            'title' => $titles ? implode(' ', $titles) : 'N/A',
            'full' => $fullName !== '' ? $fullName : 'N/A',
            'first' => $parts[0] ?? 'N/A',
            'middle' => $count > 2 ? implode(' ', array_slice($parts, 1, -1)) : 'N/A',
            'last' => $count > 1 ? $parts[$count - 1] : 'N/A',
        ];
    }

    /**
     * Keep academic leadership appointments unambiguous.  A department can
     * have only one HOD and a faculty can have only one DEAN at a time.
     *
     * The staff table stores the academic scope as the same code/title used
     * by the appointment session, so compare normalised values and return a
     * friendly message that identifies the current holder.
     */
    private function leadershipAppointmentConflict($appointment, $faculty = null, $department = null, $excludeId = null)
    {
        $role = strtoupper(trim((string) $appointment));
        if (!in_array($role, ['HOD', 'DEAN'], true)) {
            return null;
        }

        $scopeField = $role === 'HOD' ? 'department' : 'faculty';
        $scopeLabel = $role === 'HOD' ? 'department' : 'faculty/college';
        $scope = strtoupper(trim((string) ($role === 'HOD' ? $department : $faculty)));

        if ($scope === '') {
            return "Select the {$scopeLabel} before assigning a {$role}.";
        }

        $query = DB::table('staff')
            ->whereRaw("UPPER(TRIM(COALESCE(appointment, ''))) = ?", [$role])
            ->whereRaw("UPPER(TRIM(COALESCE({$scopeField}, ''))) = ?", [$scope]);

        if ($excludeId !== null && $excludeId !== '') {
            $query->where('id', '<>', $excludeId);
        }

        $holder = $query->orderBy('id')->first(['id', 'username', 'name', $scopeField]);
        if (!$holder) {
            return null;
        }

        $displayName = trim((string) ($holder->name ?? '')) ?: 'Unnamed staff';
        $username = trim((string) ($holder->username ?? ''));
        $identity = $username !== '' ? "{$displayName} ({$username})" : $displayName;
        $scopeValue = trim((string) ($holder->{$scopeField} ?? $scope));

        return "{$scopeValue} already has {$identity} as {$role}. Remove the existing {$role} assignment before assigning another staff member.";
    }

    public function create(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $datas = $req->all();
        unset($datas['_token']);

        // Handle unit_id → unit name lookup
        if (isset($req->unit_id) && $req->unit_id) {
            $unit = DB::table('units')->where('id', $req->unit_id)->value('name');
            $datas['unit_id'] = $req->unit_id;
            $datas['unit'] = $unit;
        }

        // Normalize TI No.
        if (!empty($datas['ti_no'])) {
            $ti_no = strtoupper(trim($datas['ti_no']));
            $ti_no = preg_replace('/[^A-Z0-9]/', '', $ti_no);
            $ti_no = preg_replace('/^TI/', '', $ti_no);
            $datas['ti_no'] = 'TI' . $ti_no;
        }

        $datas = array_map('strtoupper', $datas);
        if (strtoupper(trim((string) ($datas['appointment'] ?? ''))) === 'MIS HEAD') {
            $datas['appointment'] = 'MIS HEAD';
            $datas['unit_id'] = 35;
            $datas['unit'] = DB::table('units')->where('id', 35)->value('name') ?: ($datas['unit'] ?? '');
        }

        $existingStaffId = !empty($datas['username'])
            ? DB::table('staff')->where('username', $datas['username'])->value('id')
            : null;
        if ($conflict = $this->leadershipAppointmentConflict(
            $datas['appointment'] ?? null,
            $datas['faculty'] ?? null,
            $datas['department'] ?? null,
            $existingStaffId
        )) {
            return redirect()->back()->withInput($req->except('_token'))->with('error', $conflict);
        }

        $id = $datas['username'];
        $name = $datas['name'];
        $existingUser = User::where('username', $id)->first();

        if ($existingUser) {
            User::where('username', $id)->update([
                'accType' => 'Staff',
                'name' => strtoupper($name),
                'status' => '1'
            ]);
        } else {
            User::create([
                'username' => $id,
                'password' => Hash::make($id),
                'accType' => 'Staff',
                'name' => strtoupper($name),
                'status' => '1'
            ]);
        }
        $id = DB::table('users')->where('username', $id)->value('id');
        $datas['user_id'] = $id;
        Staff::updateOrCreate(['user_id' => $id], $datas);
        return redirect()->back()->with('success', 'Record Created!!!');
    }

    public function update(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $datas = $req->all();
        $id = $datas['id'];
        $user_id = DB::table('staff')->where('id', $id)->value('user_id');
        unset($datas['id']);
        unset($datas['_token']);

        // Handle reference data IDs and populate name fields
        if (isset($req->unit_id) && $req->unit_id) {
            $unit = DB::table('units')->where('id', $req->unit_id)->value('name');
            $datas['unit_id'] = $req->unit_id;
            $datas['unit'] = $unit;
        }
        if (isset($req->designation_id) && $req->designation_id) {
            $designation = DB::table('designations')->where('id', $req->designation_id)->value('name');
            $datas['designation_id'] = $req->designation_id;
            $datas['current_rank'] = $designation;
        }
        if (isset($req->rank_of_first_appointment_id) && $req->rank_of_first_appointment_id) {
            $rankFirst = DB::table('designations')->where('id', $req->rank_of_first_appointment_id)->value('name');
            $datas['rank_of_first_appointment_id'] = $req->rank_of_first_appointment_id;
            $datas['rank_of_first_appointment'] = $rankFirst;
        }
        if (isset($req->grade_id) && $req->grade_id) {
            $grade = DB::table('grades')->where('id', $req->grade_id)->value('name');
            $datas['grade_id'] = $req->grade_id;
            $datas['grade'] = $grade;
        }
        if (isset($req->step_id) && $req->step_id) {
            $step = DB::table('steps')->where('id', $req->step_id)->value('name');
            $datas['step_id'] = $req->step_id;
            $datas['step'] = $step;
        }

        // Date fields that should NOT be uppercased
        $dateFields = ['date_of_birth', 'date_of_first_appointment', 'date_of_asumption', 'date_of_last_promotion', 'date_of_comfirmation', 'date_of_current_appointment', 'leave_start_date', 'leave_end_date'];

        // Fields that should keep original case (not uppercased)
        $caseSensitiveFields = ['current_qualification', 'staff_status', 'leave_institution', 'physically_challenged', 'physical_challenge_type'];

        foreach ($datas as $key => $value) {
            if (is_string($value) && !in_array($key, $dateFields) && !in_array($key, $caseSensitiveFields)) {
                $datas[$key] = strtoupper($value);
            }
        }

        if (strtoupper(trim((string) ($datas['appointment'] ?? ''))) === 'MIS HEAD') {
            $datas['appointment'] = 'MIS HEAD';
            $datas['unit_id'] = 35;
            $datas['unit'] = DB::table('units')->where('id', 35)->value('name') ?: ($datas['unit'] ?? '');
        }

        if ($conflict = $this->leadershipAppointmentConflict(
            $datas['appointment'] ?? null,
            $datas['faculty'] ?? null,
            $datas['department'] ?? null,
            $id
        )) {
            return redirect()->back()->withInput($req->except('_token'))->with('error', $conflict);
        }

        // Remove uploaded file from data array to avoid strtoupper errors
        if (isset($datas['picture'])) {
            unset($datas['picture']);
        }

        DB::table('staff')->where('user_id', $user_id)->update($datas);

        if ($req->file('picture')) {
            $dot = $req->file('picture')->getClientOriginalExtension();
            $req->file('picture')->storeAs('picture', $user_id . '.' . $dot, 'public');

            $applicant = Staff::where(['user_id' => $user_id])->update([
                'picture' => $user_id . '.' . $dot
            ]);
        }

        return redirect()->back()->with('success', 'Record Updated!!!');
    }

    public function delete(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        DB::table('users')->where('id', $req->id)->delete();
        $id = DB::table($this->table)->where('user_id', $req->id)->delete();

        return redirect()->back()->with('success', 'Record Delete!!!');
    }

    public function upload(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $faculty = $request->faculty;
            $department = $request->department;
            $program = $request->program;
            $unit_id = $request->unit_id;
            $staff_category = $request->staff_category;

            // Load the uploaded file using Maatwebsite/Excel
            $resetPassword = $request->has('reset_password');
            $import = new StaffImport($faculty, $department, $program, $unit_id, $staff_category, $resetPassword);
            // print_r($file);
            // die;
            Excel::import($import, $file);

            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect()->back()->with('success', 'File imported successfully.');
        }

        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }

    public function downloadStaffTemplate()
    {
        $headers = [
            'Staff ID', 'Name', 'Phone', 'TI No'
        ];

        $callback = function () use ($headers) {
            $file = fopen('php://output', 'w');
            // BOM for UTF-8
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $headers);
            // Sample row
            fputcsv($file, [
                'USP/0001', 'JOHN DOE', '08012345678', 'TI12345'
            ]);
            fclose($file);
        };

        $filename = 'staff_upload_template.csv';
        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function profileUpdate(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = session('username');
        $staff = DB::table('staff')->where('username', $username)->first();
        if (!$staff) {
            return redirect()->back()->with('error', 'Staff record not found');
        }

        $nationality = $req->input('nationality');
        $nin = $req->input('nin');
        if (strcasecmp($nationality, 'Nigerian') === 0 && empty($nin)) {
            $tab = $req->input('tab', 'personal');
            return redirect('/staff-profile?tab=' . $tab . '&mode=edit')->withInput()->with('error', 'NIN is required for Nigerian staff.');
        }

        // JSON fields that should be stored as JSON
        $jsonFields = ['institutions', 'experiences', 'publications', 'honours', 'memberships', 'promotions'];

        // Date fields that should NOT be uppercased
        $dateFields = ['date_of_birth', 'date_of_first_appointment', 'date_of_asumption', 'date_of_last_promotion', 'date_of_comfirmation', 'date_of_current_appointment', 'leave_start_date', 'leave_end_date'];

        // Fields that should keep original case (not uppercased)
        $caseSensitiveFields = ['current_qualification', 'staff_status', 'leave_institution', 'physically_challenged', 'physical_challenge_type'];

        $datas = $req->except(['_token', 'picture', 'tab']);

        // Process fields
        $processed = [];
        foreach ($datas as $key => $value) {
            if (in_array($key, $jsonFields)) {
                // Store as JSON
                $processed[$key] = json_encode(is_array($value) ? $value : []);
            } elseif (is_string($value)) {
                // Keep date fields and case-sensitive fields in original format; uppercase text fields
                $processed[$key] = in_array($key, $dateFields) || in_array($key, $caseSensitiveFields) ? $value : strtoupper($value);
            } else {
                $processed[$key] = $value;
            }
        }

        // Normalize TI No.
        if (!empty($processed['ti_no'])) {
            $ti_no = strtoupper(trim($processed['ti_no']));
            $ti_no = preg_replace('/[^A-Z0-9]/', '', $ti_no);
            $ti_no = preg_replace('/^TI/', '', $ti_no);
            $processed['ti_no'] = 'TI' . $ti_no;
        }

        // Handle reference data IDs and populate name fields
        if (isset($req->unit_id) && $req->unit_id) {
            $unit = DB::table('units')->where('id', $req->unit_id)->value('name');
            $processed['unit_id'] = $req->unit_id;
            $processed['unit'] = $unit;
        }
        if (isset($req->designation_id) && $req->designation_id) {
            $designation = DB::table('designations')->where('id', $req->designation_id)->value('name');
            $processed['designation_id'] = $req->designation_id;
            $processed['current_rank'] = $designation;
        }
        if (isset($req->rank_of_first_appointment_id) && $req->rank_of_first_appointment_id) {
            $rankFirst = DB::table('designations')->where('id', $req->rank_of_first_appointment_id)->value('name');
            $processed['rank_of_first_appointment_id'] = $req->rank_of_first_appointment_id;
            $processed['rank_of_first_appointment'] = $rankFirst;
        }
        if (isset($req->grade_id) && $req->grade_id) {
            $grade = DB::table('grades')->where('id', $req->grade_id)->value('name');
            $processed['grade_id'] = $req->grade_id;
            $processed['grade'] = $grade;
        }
        if (isset($req->step_id) && $req->step_id) {
            $step = DB::table('steps')->where('id', $req->step_id)->value('name');
            $processed['step_id'] = $req->step_id;
            $processed['step'] = $step;
        }

        if (!empty($processed)) {
            DB::table('staff')->where('username', $username)->update($processed);
        }

        if ($req->file('picture')) {
            $dot = $req->file('picture')->getClientOriginalExtension();
            $req->file('picture')->storeAs('picture', $staff->user_id . '.' . $dot, 'public');
            Staff::where(['username' => $username])->update([
                'picture' => $staff->user_id . '.' . $dot
            ]);
        }

        // Recalculate profile completion
        $this->recalculateProfileCompletion($username);

        $tab = $req->input('tab', 'personal');
        return redirect('/staff-profile?tab=' . $tab . '&mode=edit')->with('success', 'Profile Updated Successfully!');
    }

    public function uploadDocuments(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = session('username');
        $staff = DB::table('staff')->where('username', $username)->first();
        if (!$staff) {
            return redirect()->back()->with('error', 'Staff record not found');
        }

        $documentFields = [
            'doc_photo', 'doc_birth_certificate', 'doc_primary_cert', 'doc_ssce',
            'doc_diploma', 'doc_nce', 'doc_hnd', 'doc_degree', 'doc_masters', 'doc_phd', 'doc_medical_fellowship',
            'doc_indigine', 'doc_workshop', 'doc_nysc', 'doc_trade_test', 'doc_appointment_letter',
            'doc_confirmation', 'doc_professional_body'
        ];

        $updates = [];
        foreach ($documentFields as $field) {
            if ($req->hasFile($field)) {
                $file = $req->file($field);
                if ($file->getSize() > 307200) {
                    return redirect('/staff-profile?tab=documents&mode=edit')->with('error', ucfirst(str_replace('doc_', '', $field)) . ' exceeds 300KB limit');
                }
                $ext = $file->getClientOriginalExtension();
                $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
                if (!in_array(strtolower($ext), $allowed)) {
                    return redirect('/staff-profile?tab=documents&mode=edit')->with('error', ucfirst(str_replace('doc_', '', $field)) . ' must be PDF or image');
                }
                $filename = $username . '_' . $field . '.' . $ext;
                $file->storeAs('staff_documents', $filename, 'public');
                $updates[$field] = $filename;
            }
        }

        // Handle multiple "other" documents
        $existingOthers = json_decode($staff->doc_others ?? '[]', true) ?: [];
        $otherNames = $req->input('other_doc_names', []);
        $otherFiles = $req->file('other_doc_files', []);

        if (!empty($otherNames)) {
            foreach ($otherNames as $idx => $name) {
                if (empty($name)) continue;

                if (isset($otherFiles[$idx])) {
                    $file = $otherFiles[$idx];
                    if ($file->getSize() > 307200) {
                        return redirect('/staff-profile?tab=documents&mode=edit')->with('error', '"' . $name . '" exceeds 300KB limit');
                    }
                    $ext = $file->getClientOriginalExtension();
                    $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
                    if (!in_array(strtolower($ext), $allowed)) {
                        return redirect('/staff-profile?tab=documents&mode=edit')->with('error', '"' . $name . '" must be PDF or image');
                    }
                    $filename = $username . '_other_' . $idx . '_' . time() . '.' . $ext;
                    $file->storeAs('staff_documents', $filename, 'public');
                    $existingOthers[] = ['name' => strtoupper($name), 'file' => $filename];
                }
            }
        }

        $updates['doc_others'] = json_encode($existingOthers);

        if (!empty($updates)) {
            DB::table('staff')->where('username', $username)->update($updates);
        }

        // Recalculate profile completion
        $this->recalculateProfileCompletion($username);

        return redirect('/staff-profile?tab=documents&mode=edit')->with('success', 'Documents Uploaded Successfully!');
    }

    public function removeDocument(Request $req)
    {
        if (!session()->has('log')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $username = session('username');
        $staff = DB::table('staff')->where('username', $username)->first();
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'Staff record not found']);
        }

        $field = $req->input('field');
        $allowedFields = [
            'doc_photo', 'doc_birth_certificate', 'doc_primary_cert', 'doc_ssce',
            'doc_diploma', 'doc_nce', 'doc_hnd', 'doc_degree', 'doc_masters', 'doc_phd',
            'doc_medical_fellowship', 'doc_indigine', 'doc_workshop', 'doc_nysc', 'doc_trade_test',
            'doc_appointment_letter', 'doc_confirmation', 'doc_professional_body'
        ];

        if (!in_array($field, $allowedFields)) {
            return response()->json(['success' => false, 'message' => 'Invalid document field']);
        }

        if (!empty($staff->$field)) {
            $filePath = storage_path('app/public/staff_documents/' . $staff->$field);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            DB::table('staff')->where('username', $username)->update([$field => null]);
        }

        $this->recalculateProfileCompletion($username);

        return response()->json(['success' => true]);
    }

    public function deleteOtherDoc(Request $req)
    {
        if (!session()->has('log')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $username = session('username');
        $staff = DB::table('staff')->where('username', $username)->first();
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'Staff record not found']);
        }

        $index = $req->input('index');
        $others = json_decode($staff->doc_others ?? '[]', true) ?: [];

        if (isset($others[$index])) {
            // Delete file from storage
            $filePath = storage_path('app/public/staff_documents/' . $others[$index]['file']);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            array_splice($others, $index, 1);
            DB::table('staff')->where('username', $username)->update(['doc_others' => json_encode($others)]);
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Document not found']);
    }

    public function submitProfile(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = session('username');
        $row = DB::table('staff')->where('username', $username)->first();
        if (!$row) {
            return redirect()->back()->with('error', 'Staff record not found');
        }

        // Validate all required fields
        $missingFields = [];

        // Personal Info
        $personalFields = [
            'name' => 'Full Name', 'gender' => 'Gender', 'marital_status' => 'Marital Status',
            'date_of_birth' => 'Date of Birth', 'phone' => 'Phone', 'email' => 'Email',
            'state' => 'State of Origin', 'lga' => 'LGA', 'nationality' => 'Nationality',
            'nin' => 'NIN', 'address' => 'Home Address', 'physically_challenged' => 'Physically Challenged',
        ];
        foreach ($personalFields as $field => $label) {
            if ($field == 'date_of_birth') {
                if (empty($row->$field) || $row->$field == '1970-01-01') $missingFields[] = "Personal Info: $label";
            } else {
                if (empty($row->$field)) $missingFields[] = "Personal Info: $label";
            }
        }
        if ($row->physically_challenged == 'Yes' && empty($row->physical_challenge_type)) {
            $missingFields[] = "Personal Info: Physical Challenge Type";
        }

        // Service Record
        $serviceFields = [
            'designation_id' => 'Designation/Rank', 'staff_category' => 'Staff Category',
            'employee_status' => 'Employment Status', 'grade_id' => 'Grade/Level', 'step_id' => 'Step',
            'date_of_first_appointment' => 'Date of First Appointment',
            'rank_of_first_appointment' => 'Rank on First Appointment',
            'date_of_asumption' => 'Date of Assumption',
            'current_qualification' => 'Current Qualification', 'staff_status' => 'Staff Status',
        ];
        foreach ($serviceFields as $field => $label) {
            if (in_array($field, ['date_of_first_appointment', 'date_of_asumption'])) {
                if (empty($row->$field) || $row->$field == '1970-01-01') $missingFields[] = "Service Record: $label";
            } else {
                if (empty($row->$field)) $missingFields[] = "Service Record: $label";
            }
        }

        // Next of Kin & Bank
        $kinBankFields = [
            'kin_name' => 'Next of Kin Name', 'kin_phone' => 'Next of Kin Phone',
            'kin_relationship' => 'Next of Kin Relationship', 'kin_address' => 'Next of Kin Address',
            'bank_name' => 'Bank Name', 'account_number' => 'Account Number',
            'pension_administrator' => 'Pension Name', 'pension_number' => 'Pension PIN Number',
        ];
        foreach ($kinBankFields as $field => $label) {
            if (empty($row->$field)) $missingFields[] = "Next of Kin & Bank: $label";
        }

        // Education (at least one record)
        $institutions = json_decode($row->institutions ?? '[]', true) ?: [];
        $hasEducation = false;
        foreach ($institutions as $inst) {
            if (!empty($inst['name'])) { $hasEducation = true; break; }
        }
        if (!$hasEducation) $missingFields[] = "Education: At least one Education & Qualification record";

        // Documents
        $requiredDocs = [
            'doc_photo' => 'Photo', 'doc_birth_certificate' => 'Birth Certificate',
            'doc_appointment_letter' => 'Appointment Letter',
        ];
        foreach ($requiredDocs as $field => $label) {
            if (empty($row->$field)) $missingFields[] = "Documents: $label";
        }

        if (!empty($missingFields)) {
            return redirect('/staff-profile?tab=submit')->with('error', 'Profile is incomplete. Please fill all required fields before submitting.');
        }

        // Calculate completion percentage
        $totalRequired = count($personalFields) + count($serviceFields) + count($kinBankFields) + 1 + count($requiredDocs);
        $completionPercent = 100;

        // Update profile status
        DB::table('staff')->where('username', $username)->update([
            'profile_status' => 'submitted',
            'profile_submitted_at' => now(),
            'profile_completion' => $completionPercent,
        ]);

        return redirect('/staff-profile?tab=submit')->with('success', 'Profile submitted successfully! All information has been recorded.');
    }

    public function uploadDegree(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $degree = $request->degree;

            // Load the uploaded file using Maatwebsite/Excel
            $import = new DegreeImport($degree);
            // print_r($file);
            // die;
            Excel::import($import, $file);

            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect()->back()->with('success', 'File imported successfully.');
        }

        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }

    /**
     * Download staff CV as PDF, merging any uploaded PDF documents (like recruitment).
     */
    public function downloadMyCV()
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = session('username');
        $row = DB::table('staff')->where('username', $username)->first();
        if (!$row) {
            return back()->with('error', 'Staff record not found');
        }

        return $this->downloadCV($row->id);
    }

    public function downloadMyIdCard()
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Staff members can review and update their profile, but identity
        // cards are issued/downloaded by the administration only. Keep this
        // check server-side so the old URL cannot be used directly.
        if (session('accType') !== 'Admin') {
            abort(403, 'Staff ID cards are available to administrators only.');
        }

        $row = DB::table('staff')->where('username', session('username'))->first();
        if (!$row) {
            return back()->with('error', 'Staff record not found.');
        }

        return $this->downloadIdCard($row->id);
    }

    /**
     * Generate the same portrait CR80 two-sided identity card used for
     * undergraduate students, with staff-specific employment fields.
     */
    public function downloadIdCard($id, bool $fromCardCentre = false, bool $existingCard = false)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // The staff-facing profile must never be able to generate a card,
        // including through the legacy /staff id card/{id} URL.
        $isOtherStaffRecord = session('accType') === 'Staff'
            && (string) session('username') !== (string) DB::table('staff')->where('id', $id)->value('username');
        $canGenerateFromCentre = $fromCardCentre
            && $isOtherStaffRecord
            && \App\Support\PortalPermission::allows('/student id card', 'idcard');
        $canDownloadExistingFromCentre = $fromCardCentre
            && $existingCard
            && $isOtherStaffRecord
            && \App\Support\PortalPermission::allows('/student id card', 'download');
        if (session('accType') !== 'Admin' && !$canGenerateFromCentre && !$canDownloadExistingFromCentre) {
            abort(403, 'Staff ID cards are available to administrators only.');
        }

        $row = DB::table('staff')->where('id', $id)->first();
        if (!$row) {
            return back()->with('error', 'Staff record not found.');
        }

        // Every staff-card entry point, including the legacy download URL,
        // must honour the same confirmed-payment rule as the card centre.
        abort_unless(DB::table('invoices')
            ->whereRaw('CAST(username AS UNSIGNED) = ?', [(int) $row->user_id])
            ->where('description', 'ID CARDS')
            ->where('status', 'Paid')
            ->exists(), 422, 'This staff member must complete the ID-card payment before a card can be generated.');

        try {
            $unitName = (!empty($row->unit_id))
                ? (DB::table('units')->where('id', $row->unit_id)->value('name') ?: '')
                : ($row->unit ?? '');
            $designationName = (!empty($row->designation_id))
                ? (DB::table('designations')->where('id', $row->designation_id)->value('name') ?: '')
                : ($row->current_rank ?? ($row->designation ?? ''));
            $facultyTitle = !empty($row->faculty)
                ? (DB::table('faculty')->where('code', $row->faculty)->value('title') ?: $row->faculty)
                : '';
            $departmentTitle = !empty($row->department)
                ? (DB::table('department')->where('code', $row->department)->value('title') ?: $row->department)
                : '';
            $staffCategory = strtolower(trim((string) ($row->staff_category ?? '')));
            $isAcademic = (str_contains($staffCategory, 'teaching') && !str_contains($staffCategory, 'non'))
                || (str_contains($staffCategory, 'academic') && !str_contains($staffCategory, 'non'))
                || ($departmentTitle !== '' && $unitName === '');
            $departmentLabel = $isAcademic ? 'DEPARTMENT' : 'UNIT';
            $departmentValue = $isAcademic
                ? ($departmentTitle ?: $unitName)
                : ($unitName ?: $departmentTitle);

            $photoPath = $this->firstExistingCardPath([
                !empty($row->picture) ? storage_path('app/public/picture/' . $row->picture) : null,
                !empty($row->picture) ? public_path('storage/picture/' . $row->picture) : null,
                public_path('card/default.jpg'),
            ]);
            $logoPath = $this->firstExistingCardPath([
                public_path('uploads/logo-transparent.png'),
                public_path('uploads/logo.png'),
            ]);
            $registrarPath = $this->firstExistingCardPath([
                public_path('card/registrar sign.png'),
                public_path('uploads/registrar sign.png'),
            ]);
            $holderSignaturePath = $this->firstExistingCardPath([
                !empty($row->signiture) ? storage_path('app/public/signature/' . $row->signiture) : null,
                !empty($row->signiture) ? public_path('storage/signature/' . $row->signiture) : null,
            ]);

            $name = trim((string) ($row->name ?: 'Staff Member'));
            $staffId = trim((string) ($row->username ?: $row->staff_id ?: 'Not assigned'));
            $kinName = trim((string) ($row->kin_name ?: 'Not recorded'));
            $kinPhone = trim((string) ($row->kin_phone ?: 'Not recorded'));
            $issueDate = now()->format('d M Y');
            $expiryDate = null;
            $qrData = implode("\n", array_filter([$name, $staffId, $designationName, $departmentValue]));

            $options = new Options();
            $options->set([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
                'chroot' => [public_path(), storage_path()],
                'tempDir' => storage_path('app/dompdf'),
                'fontCache' => storage_path('fonts'),
                'fontDir' => storage_path('fonts'),
            ]);
            $dompdf = new Dompdf($options);
            $designationText = $this->fitStaffCardText($dompdf, $designationName ?: 'Staff', 47, 2, 6.25, 3.8);
            $departmentText = $this->fitStaffCardText($dompdf, $departmentValue ?: 'Not recorded', 47, 2, 5.7, 3.4);
            $kinText = $this->fitStaffCardText($dompdf, $kinName, 47, 2, 6.2, 5);
            $kinPhoneText = $this->fitStaffCardText($dompdf, $kinPhone, 47, 1, 6.8, 5);
            $html = view('pdf.staff-id-card', [
                'name' => $name,
                'staffId' => $staffId,
                'designationText' => $designationText,
                'departmentLabel' => $departmentLabel,
                'departmentText' => $departmentText,
                'state' => $row->state ?: 'Not recorded',
                'nationality' => $row->nationality ?: 'Not recorded',
                'photo' => $this->cardDataUri($photoPath),
                'logo' => $this->cardDataUri($logoPath),
                'registrarSignature' => $this->cardDataUri($registrarPath),
                'holderSignature' => $this->cardDataUri($holderSignaturePath),
                'qrCode' => $this->staffQrDataUri($qrData),
                'issueDate' => $issueDate,
                'expiryDate' => $expiryDate,
                'kinText' => $kinText,
                'kinPhoneText' => $kinPhoneText,
            ])->render();

            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper([0, 0, 153.014173, 242.645669], 'portrait');
            $dompdf->render();

            $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', $staffId ?: $name);
            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="staff-id-card-' . $safeName . '.pdf"',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            \Log::error('Staff ID card PDF generation failed', [
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'The staff ID card could not be generated right now.');
        }
    }

    private function firstExistingCardPath(array $paths): string
    {
        foreach ($paths as $path) {
            if ($path && is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return '';
    }

    private function cardDataUri(string $path): string
    {
        if ($path === '' || !is_file($path)) {
            return '';
        }

        $mime = function_exists('mime_content_type') ? mime_content_type($path) : null;
        $mime = $mime ?: ('image/' . strtolower(pathinfo($path, PATHINFO_EXTENSION)));

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    private function staffQrDataUri(string $value): string
    {
        if ($value === '') {
            return '';
        }

        try {
            $options = new \chillerlan\QRCode\QROptions([
                'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
                'scale' => 5,
                'imageBase64' => true,
                'quietzoneSize' => 4,
            ]);

            return (new \chillerlan\QRCode\QRCode($options))->render($value);
        } catch (\Throwable $e) {
            \Log::warning('Staff ID card QR generation failed', ['error' => $e->getMessage()]);
            return '';
        }
    }

    /** Fit next-of-kin values into the compact emergency-contact area on the card. */
    private function fitStaffCardText(Dompdf $pdf, string $text, float $widthMm, int $maxLines, float $maximum, float $minimum): array
    {
        $text = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $text)));
        $metrics = $pdf->getFontMetrics();
        $font = $metrics->getFont('DejaVu Sans', 'bold');
        $width = $widthMm * 72 / 25.4;

        for ($size = $maximum; $size >= $minimum - 0.01; $size -= 0.2) {
            $lines = [];
            $line = '';
            // Split at spaces and after slashes so long compound designations can wrap cleanly.
            $words = preg_split('/\s+|(?<=\/)/u', $text, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($words as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;
                if ($line !== '' && $metrics->getTextWidth($candidate, $font, $size) > $width) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $candidate;
                }
            }
            $lines[] = $line;
            $widest = max(array_map(fn ($value) => $metrics->getTextWidth($value, $font, $size), $lines));
            if (count($lines) <= $maxLines && $widest <= $width) {
                return ['text' => implode("\n", $lines), 'size' => round($size, 2)];
            }
        }

        return ['text' => $text, 'size' => $minimum];
    }

    public function downloadAuditForm()
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = session('username');
        $row = DB::table('staff')->where('username', $username)->first();
        if (!$row) {
            return back()->with('error', 'Staff record not found');
        }

        try {
            $unitName = (isset($row->unit_id) && $row->unit_id) ? DB::table('units')->where('id', $row->unit_id)->value('name') : ($row->unit ?? '');
            $designationName = (isset($row->designation_id) && $row->designation_id) ? DB::table('designations')->where('id', $row->designation_id)->value('name') : ($row->current_rank ?? '');
            $gradeName = (isset($row->grade_id) && $row->grade_id) ? DB::table('grades')->where('id', $row->grade_id)->value('name') : ($row->grade ?? '');
            $deptTitle = $row->department ? (DB::table('department')->where('code', $row->department)->value('title') ?? $row->department) : '';

            // Department/Unit: show both department and unit if available
            $parts = [];
            if (!empty($deptTitle)) $parts[] = $deptTitle;
            if (!empty($unitName) && $unitName !== $deptTitle) $parts[] = $unitName;
            $deptUnitDisplay = implode(' / ', $parts) ?: 'N/A';

            $options = new \Dompdf\Options();
            $options->set('chroot', public_path());
            $options->set('tempDir', sys_get_temp_dir());
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $html = view('Admin.staff-audit-form', [
                'row' => $row,
                'unitName' => $unitName,
                'designationName' => $designationName,
                'gradeName' => $gradeName,
                'deptUnitDisplay' => $deptUnitDisplay,
            ])->render();

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $row->name ?? 'staff');
            return response($dompdf->output(), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="Audit_Form_' . $safeName . '.pdf"');

        } catch (\Exception $e) {
            \Log::error('Audit Form Generation Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to generate audit form: ' . $e->getMessage());
        }
    }

    public function downloadCV($id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        try {
            $row = DB::table('staff')->where('id', $id)->first();
            if (!$row) {
                return back()->with('error', 'Staff record not found');
            }

            // Prepare lookup names (same logic as staff record view)
            $unitName = (isset($row->unit_id) && $row->unit_id) ? DB::table('units')->where('id', $row->unit_id)->value('name') : ($row->unit ?? '');
            $designationName = (isset($row->designation_id) && $row->designation_id) ? DB::table('designations')->where('id', $row->designation_id)->value('name') : ($row->current_rank ?? '');
            $gradeName = (isset($row->grade_id) && $row->grade_id) ? DB::table('grades')->where('id', $row->grade_id)->value('name') : ($row->grade ?? '');
            $stepName = (isset($row->step_id) && $row->step_id) ? DB::table('steps')->where('id', $row->step_id)->value('name') : ($row->step ?? '');
            $facultyTitle = $row->faculty ? (DB::table('faculty')->where('code', $row->faculty)->value('title') ?? $row->faculty) : '';
            $deptTitle = $row->department ? (DB::table('department')->where('code', $row->department)->value('title') ?? $row->department) : '';
            $programTitle = $row->program ? (DB::table('program')->where('code', $row->program)->value('title') ?? $row->program) : '';

            // Decode JSON fields
            $institutions = json_decode($row->institutions ?? '[]', true) ?: [];
            $experiences  = json_decode($row->experiences  ?? '[]', true) ?: [];
            $publications = json_decode($row->publications ?? '[]', true) ?: [];
            $honours      = json_decode($row->honours      ?? '[]', true) ?: [];
            $memberships  = json_decode($row->memberships  ?? '[]', true) ?: [];
            $docOthers    = json_decode($row->doc_others   ?? '[]', true) ?: [];

            $documentsMap = [
                'doc_photo' => 'Photo',
                'doc_birth_certificate' => 'Birth Certificate/Declaration of Age',
                'doc_primary_cert' => 'Primary School Certificate',
                'doc_ssce' => 'SSCE/GCE',
                'doc_diploma' => 'Diploma',
                'doc_nce' => 'NCE',
                'doc_hnd' => 'HND',
                'doc_degree' => 'Degree',
                'doc_masters' => 'Masters',
                'doc_phd' => 'PhD',
                'doc_medical_fellowship' => 'Medical Fellowship',
                'doc_indigine' => 'Indigene',
                'doc_workshop' => 'Workshop Cert',
                'doc_nysc' => 'NYSC/Exception',
                'doc_trade_test' => 'Trade Test Certificate',
                'doc_appointment_letter' => 'Appointment Letter',
                'doc_confirmation' => 'Letter of Confirmation',
                'doc_professional_body' => 'Certificate of Professional Body Membership',
            ];

            // Temp dir for files
            $tempDir = storage_path('app/temp/documents');
            if (!is_dir($tempDir)) {
                @mkdir($tempDir, 0755, true);
            }
            $tempFiles = [];

            // Collect docs: images for embedding, PDFs for merge
            $downloadedDocs = [];
            $photoDataUri = null;

            foreach ($documentsMap as $field => $label) {
                $filename = $row->$field ?? null;
                if (empty($filename)) {
                    // fallback photo from main picture column
                    if ($field === 'doc_photo' && !empty($row->picture)) {
                        $filename = $row->picture;
                        $basePath = storage_path('app/public/picture/' . $filename);
                    } else {
                        continue;
                    }
                } else {
                    $basePath = storage_path('app/public/staff_documents/' . $filename);
                }

                if (!file_exists($basePath)) continue;

                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                $content = @file_get_contents($basePath);
                if ($content === false) continue;

                if (in_array($ext, ['jpg','jpeg','png','gif','bmp'])) {
                    $mimeMap = ['jpg'=>'jpeg','jpeg'=>'jpeg','png'=>'png','gif'=>'gif','bmp'=>'bmp'];
                    $mime = $mimeMap[$ext] ?? $ext;
                    $b64 = base64_encode($content);
                    $dataUri = 'data:image/' . $mime . ';base64,' . $b64;

                    if ($field === 'doc_photo') {
                        $photoDataUri = $dataUri;
                    }

                    $tmpFile = $tempDir . '/' . uniqid('doc_') . '.' . $ext;
                    file_put_contents($tmpFile, $content);
                    $tempFiles[] = $tmpFile;

                    $downloadedDocs[] = [
                        'label' => $label,
                        'ext' => $ext,
                        'path' => $tmpFile,
                        'content' => $content,
                        'is_image' => true,
                    ];
                } elseif ($ext === 'pdf') {
                    $tmpFile = $tempDir . '/' . uniqid('doc_') . '.pdf';
                    file_put_contents($tmpFile, $content);
                    $tempFiles[] = $tmpFile;

                    $downloadedDocs[] = [
                        'label' => $label,
                        'ext' => 'pdf',
                        'path' => $tmpFile,
                        'content' => $content,
                        'is_image' => false,
                    ];
                }
            }

            // Other documents
            foreach ($docOthers as $other) {
                if (empty($other['file'])) continue;
                $filename = $other['file'];
                $basePath = storage_path('app/public/staff_documents/' . $filename);
                if (!file_exists($basePath)) continue;

                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                $content = @file_get_contents($basePath);
                if ($content === false) continue;

                $label = $other['name'] ?? 'Other Document';

                if (in_array($ext, ['jpg','jpeg','png','gif','bmp'])) {
                    $mimeMap = ['jpg'=>'jpeg','jpeg'=>'jpeg','png'=>'png','gif'=>'gif','bmp'=>'bmp'];
                    $mime = $mimeMap[$ext] ?? $ext;
                    $b64 = base64_encode($content);
                    $dataUri = 'data:image/' . $mime . ';base64,' . $b64;

                    $tmpFile = $tempDir . '/' . uniqid('doc_') . '.' . $ext;
                    file_put_contents($tmpFile, $content);
                    $tempFiles[] = $tmpFile;

                    $downloadedDocs[] = [
                        'label' => $label,
                        'ext' => $ext,
                        'path' => $tmpFile,
                        'content' => $content,
                        'is_image' => true,
                    ];
                } elseif ($ext === 'pdf') {
                    $tmpFile = $tempDir . '/' . uniqid('doc_') . '.pdf';
                    file_put_contents($tmpFile, $content);
                    $tempFiles[] = $tmpFile;

                    $downloadedDocs[] = [
                        'label' => $label,
                        'ext' => 'pdf',
                        'path' => $tmpFile,
                        'content' => $content,
                        'is_image' => false,
                    ];
                }
            }

            // Fallback: if still no photoDataUri but main picture exists, embed it
            if (empty($photoDataUri) && !empty($row->picture)) {
                $picPath = storage_path('app/public/picture/' . $row->picture);
                if (file_exists($picPath)) {
                    $ext = strtolower(pathinfo($row->picture, PATHINFO_EXTENSION));
                    $content = @file_get_contents($picPath);
                    if ($content !== false) {
                        $mimeMap = ['jpg'=>'jpeg','jpeg'=>'jpeg','png'=>'png','gif'=>'gif','bmp'=>'bmp'];
                        $mime = $mimeMap[$ext] ?? $ext;
                        $b64 = base64_encode($content);
                        $photoDataUri = 'data:image/' . $mime . ';base64,' . $b64;
                    }
                }
            }

            // Render CV HTML
            $options = new Options();
            $options->set('chroot', public_path());
            $options->set('tempDir', sys_get_temp_dir());
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $html = view('Admin.staff-cv', [
                'row' => $row,
                'unitName' => $unitName,
                'designationName' => $designationName,
                'gradeName' => $gradeName,
                'stepName' => $stepName,
                'facultyTitle' => $facultyTitle,
                'deptTitle' => $deptTitle,
                'programTitle' => $programTitle,
                'institutions' => $institutions,
                'experiences' => $experiences,
                'publications' => $publications,
                'honours' => $honours,
                'memberships' => $memberships,
                'docOthers' => $docOthers,
                'photoDataUri' => $photoDataUri,
            ])->render();

            // Embed image docs at end (before </body>)
            $imageDocsHtml = [];
            foreach ($downloadedDocs as $ddoc) {
                if (!empty($ddoc['is_image'])) {
                    $mimeMap = ['jpg'=>'jpeg','jpeg'=>'jpeg','png'=>'png','gif'=>'gif','bmp'=>'bmp'];
                    $mime = $mimeMap[$ddoc['ext']] ?? $ddoc['ext'];
                    $b64 = base64_encode($ddoc['content']);
                    $imageDocsHtml[] = '<div style="text-align:center;page-break-after:always;"><img src="data:image/' . $mime . ';base64,' . $b64 . '" style="max-width:100%;max-height:750px;" /></div>';
                }
            }

            if (!empty($imageDocsHtml)) {
                $html = str_replace('class="footer"', 'class="footer" style="page-break-after:always;"', $html);
                $lastIdx = count($imageDocsHtml) - 1;
                $imageDocsHtml[$lastIdx] = str_replace('page-break-after:always;', '', $imageDocsHtml[$lastIdx]);
                $html = str_replace('</body>', implode('', $imageDocsHtml) . '</body>', $html);
            }

            // Generate CV PDF
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $cvPdfContent = $dompdf->output();

            $cvTmpFile = $tempDir . '/' . uniqid('cv_') . '.pdf';
            file_put_contents($cvTmpFile, $cvPdfContent);
            $tempFiles[] = $cvTmpFile;

            // PDFs to merge
            $pdfDocsToMerge = [];
            foreach ($downloadedDocs as $ddoc) {
                if ($ddoc['ext'] === 'pdf') {
                    $pdfDocsToMerge[] = $ddoc;
                }
            }

            if (!empty($pdfDocsToMerge)) {
                $fpdi = new Fpdi();

                // Import CV pages
                $cvPageCount = $fpdi->setSourceFile($cvTmpFile);
                for ($p = 1; $p <= $cvPageCount; $p++) {
                    $tpl = $fpdi->importPage($p);
                    $size = $fpdi->getTemplateSize($tpl);
                    $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $fpdi->useTemplate($tpl);
                }

                // Import each PDF document
                foreach ($pdfDocsToMerge as $pdfDoc) {
                    try {
                        $docPageCount = $fpdi->setSourceFile($pdfDoc['path']);
                        for ($p = 1; $p <= $docPageCount; $p++) {
                            $tpl = $fpdi->importPage($p);
                            $size = $fpdi->getTemplateSize($tpl);
                            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                            $fpdi->useTemplate($tpl);
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Failed to merge staff PDF document: ' . $pdfDoc['label'] . ' - ' . $e->getMessage());
                    }
                }

                $mergedContent = $fpdi->Output('S');

                foreach ($tempFiles as $f) { @unlink($f); }

                $cleanName = preg_replace('/[^A-Za-z0-9\-]/', '_', $row->name ?? 'Staff');
                $pdfName = 'CV_' . $cleanName . '_' . ($row->username ?? 'ID') . '_' . date('Y-m-d_H-i-s') . '.pdf';

                return response($mergedContent, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $pdfName . '"',
                    'Content-Length' => strlen($mergedContent),
                ]);
            }

            // No PDFs — just the CV
            foreach ($tempFiles as $f) { @unlink($f); }

            $cleanName = preg_replace('/[^A-Za-z0-9\-]/', '_', $row->name ?? 'Staff');
            $pdfName = 'CV_' . $cleanName . '_' . ($row->username ?? 'ID') . '_' . date('Y-m-d_H-i-s') . '.pdf';

            return $dompdf->stream($pdfName, ['Attachment' => true]);

        } catch (\Exception $e) {
            \Log::error('Staff CV Generation Error: ' . $e->getMessage());
            return back()->with('error', 'CV generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Export staff to PDF
     */
    public function exportPdf(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Get filtered staff
        $staff = $this->getFilteredStaff($request);

        // Prepare data for export
        $exportData = [];
        $serialNumber = 1;

        foreach ($staff as $row) {
            $nameParts = $this->staffNameParts($row);
            $exportData[] = [
                'sno' => $serialNumber++,
                'sp_no' => $row->username ?? 'N/A',
                'title' => trim((string) ($row->designation_title ?? ''))
                    ?: (trim((string) ($row->designation_name ?? '')) ?: 'N/A'),
                'full_name' => $nameParts['full'],
                'first_name' => $nameParts['first'],
                'middle_name' => $nameParts['middle'],
                'last_name' => $nameParts['last'],
                'nin' => $row->nin ?? 'N/A',
                'dob' => !empty($row->date_of_birth) && $row->date_of_birth != '1970-01-01' ? date('d/m/Y', strtotime($row->date_of_birth)) : 'N/A',
                'state' => $row->state ?? 'N/A',
                'lga' => $row->lga ?? 'N/A',
                'gender' => $row->gender ?? 'N/A',
                'date_of_appointment' => !empty($row->date_of_first_appointment) && $row->date_of_first_appointment != '1970-01-01' ? date('d/m/Y', strtotime($row->date_of_first_appointment)) : 'N/A',
                'date_of_confirmation' => !empty($row->date_of_comfirmation) && $row->date_of_comfirmation != '1970-01-01' ? date('d/m/Y', strtotime($row->date_of_comfirmation)) : 'N/A',
                'current_rank' => $row->current_rank ?? $row->designation ?? 'N/A',
                'dept_unit' => $row->unit ?? ($row->department_name ?? ($row->department ?? 'N/A')),
                'phone' => $row->phone ?? 'N/A',
                'email' => $row->email ?? 'N/A',
            ];
        }

        try {
            // Generate PDF using project's FPDF system
            $pdfContent = view('Admin.staff-pdf-fpdf', [
                'staff' => $exportData,
                'filters' => $request->all()
            ])->render();

            // Evaluate the PDF content (it will output the PDF directly)
            eval('?>' . $pdfContent);
            exit;

        } catch (\Exception $e) {
            \Log::error('Staff PDF Generation Error: ' . $e->getMessage());
            return back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Export staff to Excel (CSV format)
     */
    public function exportExcel(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Get filtered staff
        $staff = $this->getFilteredStaff($request);

        $fmtDate = function ($value) {
            return !empty($value) && $value != '1970-01-01' ? date('d/m/Y', strtotime($value)) : 'N/A';
        };

        // Columns selected by the user (default: all columns)
        $availableColumns = array_keys($this->getExportColumns());
        $requestedColumns = $request->input('columns', []);
        $selectedColumns = is_array($requestedColumns)
            ? array_values(array_unique(array_filter($requestedColumns, fn ($column) => in_array($column, $availableColumns, true))))
            : [];
        if (empty($selectedColumns)) {
            throw ValidationException::withMessages(['columns' => 'Select at least one column for the CSV export.']);
        }

        // Prepare data for export
        $exportData = [];
        $serialNumber = 1;

        foreach ($staff as $row) {
            $nameParts = $this->staffNameParts($row);
            $fullRow = [
                'S/NO' => $serialNumber++,
                'SP. NO' => $row->username ?? 'N/A',
                'TITLE' => trim((string) ($row->designation_title ?? ''))
                    ?: (trim((string) ($row->designation_name ?? '')) ?: 'N/A'),
                'FULL NAME' => $nameParts['full'],
                'FIRST NAME' => $nameParts['first'],
                'MIDDLE NAME' => $nameParts['middle'],
                'LAST NAME' => $nameParts['last'],
                'TI NO' => $row->ti_no ?? 'N/A',
                'NIN' => $row->nin ?? 'N/A',
                'GENDER' => $row->gender ?? 'N/A',
                'MARITAL STATUS' => $row->marital_status ?? 'N/A',
                'DOB' => $fmtDate($row->date_of_birth ?? null),
                'NATIONALITY' => $row->nationality ?? 'N/A',
                'STATE OF ORIGIN' => $row->state ?? 'N/A',
                'LGA' => $row->lga ?? 'N/A',
                'STAFF CATEGORY' => $row->staff_category ?? 'N/A',
                'APPOINTMENT' => $row->appointment ?? 'N/A',
                'CURRENT RANK' => $row->current_rank ?? $row->designation ?? 'N/A',
                'RANK OF FIRST APPOINTMENT' => $row->rank_of_first_appointment ?? 'N/A',
                'UNIT' => $row->unit ?? 'N/A',
                'FACULTY' => $row->faculty_name ?? $row->faculty ?? 'N/A',
                'DEPARTMENT' => $row->department_name ?? $row->department ?? 'N/A',
                'DATE OF FIRST APPOINTMENT' => $fmtDate($row->date_of_first_appointment ?? null),
                'DATE OF ASSUMPTION' => $fmtDate($row->date_of_asumption ?? null),
                'DATE OF CONFIRMATION' => $fmtDate($row->date_of_comfirmation ?? null),
                'DATE OF LAST PROMOTION' => $fmtDate($row->date_of_last_promotion ?? null),
                'EMPLOYEE STATUS' => $row->employee_status ?? 'N/A',
                'STAFF STATUS' => $row->staff_status ?? 'N/A',
                'PHONE NUMBER' => $row->phone ?? 'N/A',
                'E-MAIL' => $row->email ?? 'N/A',
                'ADDRESS' => $row->address ?? 'N/A',
                'NEXT OF KIN NAME' => $row->kin_name ?? 'N/A',
                'NEXT OF KIN RELATIONSHIP' => $row->kin_relationship ?? 'N/A',
                'NEXT OF KIN PHONE' => $row->kin_phone ?? 'N/A',
                'NEXT OF KIN ADDRESS' => $row->kin_address ?? 'N/A',
                'BANK NAME' => $row->bank_name ?? 'N/A',
                'ACCOUNT NUMBER' => $row->account_number ?? 'N/A',
                'BVN' => $row->bvn ?? 'N/A',
                'PENSION NUMBER' => $row->pension_number ?? 'N/A',
                'PROFILE STATUS' => $row->profile_status ?? ($row->profile_completion ? $row->profile_completion . '%' : 'N/A'),
            ];

            $orderedRow = [];
            foreach ($selectedColumns as $column) {
                $orderedRow[$column] = $fullRow[$column] ?? '';
            }
            $exportData[] = $orderedRow;
        }

        // Generate filename with timestamp
        $filename = 'staff_' . date('Y-m-d_H-i-s') . '.csv';

        // Create CSV file
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($exportData) {
            $file = fopen('php://output', 'w');

            // Add BOM for UTF-8
            fwrite($file, "\xEF\xBB\xBF");

            // Header row
            if (!empty($exportData)) {
                fputcsv($file, array_keys($exportData[0]));
            }

            // Data rows
            foreach ($exportData as $row) {
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get filtered staff based on request parameters
     */
    private function getFilteredStaff(Request $request)
    {
        $query = DB::table('staff')
            ->leftJoin('faculty', 'staff.faculty', '=', 'faculty.code')
            ->leftJoin('department', 'staff.department', '=', 'department.code')
            ->leftJoin('designations as staff_designation', 'staff_designation.id', '=', 'staff.designation_id')
            ->select(
                'staff.*',
                'faculty.title as faculty_name',
                'department.title as department_name',
                'staff_designation.title as designation_title',
                'staff_designation.name as designation_name'
            );

        // Apply filters (skip 'all' placeholder values from cascading selects)
        if ($request->filled('state') && $request->input('state') !== 'all') {
            $query->where('staff.state', $request->input('state'));
        }
        if ($request->filled('lga') && $request->input('lga') !== 'all') {
            $query->where('staff.lga', 'like', '%' . $request->input('lga') . '%');
        }
        if ($request->filled('gender') && $request->input('gender') !== 'all') {
            $query->where('staff.gender', $request->input('gender'));
        }
        if ($request->filled('faculty') && $request->input('faculty') !== 'all') {
            $query->where('staff.faculty', $request->input('faculty'));
        }
        if ($request->filled('department') && $request->input('department') !== 'all') {
            $query->where('staff.department', $request->input('department'));
        }
        if ($request->filled('program') && $request->input('program') !== 'all') {
            $query->where('staff.program', $request->input('program'));
        }
        if ($request->filled('unit_id')) {
            $query->where('staff.unit_id', $request->input('unit_id'));
        }
        if ($request->filled('designation_id')) {
            $query->where('staff.designation_id', $request->input('designation_id'));
        }
        if ($request->filled('grade_id')) {
            $query->where('staff.grade_id', $request->input('grade_id'));
        }
        if ($request->filled('step_id')) {
            $query->where('staff.step_id', $request->input('step_id'));
        }
        if ($request->filled('profile_status')) {
            if ($request->input('profile_status') === 'Submitted') {
                $query->where('staff.profile_completion', 100);
            } elseif ($request->input('profile_status') === 'Incomplete') {
                $query->where('staff.profile_completion', '<', 100)->orWhereNull('staff.profile_completion');
            }
        }

        return $query->get();
    }

    public function getDepartments($facultyCode)
    {
        $departments = DB::table('department')
            ->select('code', 'title')
            ->where(['faculty' => $facultyCode, 'status' => '1'])
            ->orderBy('title', 'asc')
            ->get();
        return response()->json($departments);
    }

    public function getPrograms($deptCode)
    {
        $programs = DB::table('program')
            ->select('code', 'title')
            ->where(['department' => $deptCode, 'status' => '1'])
            ->orderBy('title', 'asc')
            ->get();
        return response()->json($programs);
    }

    public function showResetPasswordProgress()
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (session('accType') != 'Admin' && !DB::table('rolls')->where('username', session('username'))->where('link', '/staff')->exists()) {
            return redirect('/')->with('error', 'You do not have access to this page.');
        }
        return view('main', ['page' => 'staff.reset_password_progress']);
    }

    public function resetPasswordStream(Request $request)
    {
        if (session('accType') != 'Admin' && !DB::table('rolls')->where('username', session('username'))->where('link', '/staff')->exists()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $password_method = $request->input('password_method', 'random');
        $filters = $request->except(['password_method', 'generate_pdf', '_token']);
        $filters = array_filter($filters);

        if (empty($filters)) {
            return response()->json(['error' => 'No filters provided'], 400);
        }

        $response = new StreamedResponse(function () use ($password_method, $filters) {
            set_time_limit(0);

            $sendMessage = function (string $event, array $data): void {
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($data) . "\n\n";
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            };

            try {
                $query = DB::table('staff');
                foreach ($filters as $key => $value) {
                    $query->where($key, $value);
                }

                $totalCount = $query->count();
                $processedCount = 0;
                $successCount = 0;
                $failCount = 0;

                $sendMessage('status', [
                    'message' => "Found {$totalCount} staff records to process...",
                ]);

                if ($totalCount === 0) {
                    $sendMessage('finished', ['message' => 'No staff members matched the criteria. Nothing to do.']);
                    return;
                }

                $query->orderBy('id')->chunk(20, function ($staffMembers) use ($sendMessage, &$processedCount, &$successCount, &$failCount, $totalCount, $password_method) {
                    foreach ($staffMembers as $staff) {
                        DB::beginTransaction();
                        try {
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

                            if (!empty($password)) {
                                $user_id = $staff->user_id;
                                DB::table('users')->where('id', $user_id)->update([
                                    'password' => Hash::make($password)
                                ]);

                                $successCount++;
                                $sendMessage('progress', [
                                    'message' => "✅ Password reset for {$staff->username}.",
                                    'progress' => round((++$processedCount / $totalCount) * 100),
                                ]);
                            } else {
                                $failCount++;
                                $sendMessage('progress', [
                                    'message' => "❌ Failed to generate password for {$staff->username}.",
                                    'progress' => round((++$processedCount / $totalCount) * 100),
                                ]);
                            }
                            DB::commit();
                        } catch (\Throwable $e) {
                            DB::rollBack();
                            $failCount++;
                            $sendMessage('progress', [
                                'message' => "❌ Error processing staff '{$staff->username}': " . $e->getMessage() . '. Continuing...',
                                'progress' => round((++$processedCount / $totalCount) * 100),
                            ]);
                        }
                    }
                });

                $sendMessage('finished', [
                    'message' => "✅ Process completed! Success: {$successCount}, Failed: {$failCount}."
                ]);
            } catch (\Throwable $e) {
                $sendMessage('finished', ['message' => '❌ A critical error occurred: ' . $e->getMessage()]);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

    private function recalculateProfileCompletion($username)
    {
        $row = DB::table('staff')->where('username', $username)->first();
        if (!$row) return;

        $totalRequired = 0;
        $filledRequired = 0;

        // Personal Info
        $personalFields = ['name', 'gender', 'marital_status', 'date_of_birth', 'phone', 'email', 'state', 'lga', 'nationality', 'nin', 'address', 'physically_challenged'];
        foreach ($personalFields as $field) {
            $totalRequired++;
            if ($field == 'date_of_birth') {
                if (!empty($row->$field) && $row->$field != '1970-01-01') $filledRequired++;
            } else {
                if (!empty($row->$field)) $filledRequired++;
            }
        }

        // Service Record
        $serviceFields = ['designation_id', 'staff_category', 'employee_status', 'grade_id', 'step_id', 'date_of_first_appointment', 'rank_of_first_appointment', 'date_of_asumption', 'current_qualification', 'staff_status'];
        foreach ($serviceFields as $field) {
            $totalRequired++;
            if (in_array($field, ['date_of_first_appointment', 'date_of_asumption'])) {
                if (!empty($row->$field) && $row->$field != '1970-01-01') $filledRequired++;
            } else {
                if (!empty($row->$field)) $filledRequired++;
            }
        }

        // Next of Kin & Bank
        $kinBankFields = ['kin_name', 'kin_phone', 'kin_relationship', 'kin_address', 'bank_name', 'account_number', 'pension_administrator', 'pension_number'];
        foreach ($kinBankFields as $field) {
            $totalRequired++;
            if (!empty($row->$field)) $filledRequired++;
        }

        // Education (at least one record)
        $totalRequired++;
        $institutions = json_decode($row->institutions ?? '[]', true) ?: [];
        foreach ($institutions as $inst) {
            if (!empty($inst['name'])) { $filledRequired++; break; }
        }

        // Documents
        $requiredDocs = ['doc_photo', 'doc_birth_certificate', 'doc_appointment_letter'];
        foreach ($requiredDocs as $field) {
            $totalRequired++;
            if (!empty($row->$field)) $filledRequired++;
        }

        $completionPercent = $totalRequired > 0 ? round(($filledRequired / $totalRequired) * 100) : 0;

        DB::table('staff')->where('username', $username)->update([
            'profile_completion' => $completionPercent,
        ]);
    }
}
