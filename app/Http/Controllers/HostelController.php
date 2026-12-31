<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\HostelRecipientsExport;
use App\Exports\AvailableBedSpacesExport;
use App\Imports\PinImport;
use App\Models\HostelPin;
use App\Models\Hostel;
use App\Models\User;
use App\Models\Student;
use FPDF;
use Dompdf\Dompdf;
use Dompdf\Options;

class HostelController extends Controller
{
    /** PG allocation categories in the shared UG hostel inventory. */
    private const PG_BED_TYPES = [4, 5, 6];

    private function hasPaidHostelPin(?string $idNumber, string $school = 'ug'): bool
    {
        if (!$idNumber || !\Illuminate\Support\Facades\Schema::hasTable('hostel_pin_payments')) return false;
        return DB::table('hostel_pin_payments')
            ->where('registration_number', trim((string) $idNumber))
            ->where('school', strtolower($school))->where('status', 'paid')->exists();
    }

    /**
     * Backfill a PG PIN entitlement from the student's confirmed PG invoice.
     * Some older verification paths marked the invoice Paid without writing
     * the separate entitlement row that this page checks before unlocking a
     * PG-assigned bed.
     */
    private function syncPaidPgHostelPinInvoices(?string $idNumber): void
    {
        $registration = trim((string) $idNumber);
        if ($registration === ''
            || !\Illuminate\Support\Facades\Schema::hasTable('hostel_pin_payments')
            || !\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'payment_source')) {
            return;
        }

        $studentUserId = DB::table('students')->where('username', $registration)->value('user_id');
        $identifiers = collect([$registration, $studentUserId])
            ->filter(fn ($value) => $value !== null && (string) $value !== '')
            ->map(fn ($value) => (string) $value)
            ->unique()
            ->values()
            ->all();
        if ($identifiers === []) {
            return;
        }

        $paidInvoices = DB::table('invoices')
            ->whereIn('username', $identifiers)
            ->where('description', 'HOSTEL-PIN/FEES')
            ->where('payment_source', 'pg')
            ->where('status', 'Paid')
            ->whereNotNull('rrr')
            ->where('rrr', '<>', '')
            ->get(['rrr', 'amount', 'base_amount', 'updated_at', 'created_at']);

        foreach ($paidInvoices as $invoice) {
            DB::table('hostel_pin_payments')->updateOrInsert(
                ['school' => 'pg', 'rrr' => trim((string) $invoice->rrr)],
                [
                    'registration_number' => $registration,
                    'amount' => (float) ($invoice->base_amount ?? $invoice->amount ?? 0),
                    'status' => 'paid',
                    'payment_source' => 'pg',
                    'paid_at' => $invoice->updated_at ?: $invoice->created_at ?: now(),
                    'updated_at' => now(),
                    'created_at' => $invoice->created_at ?: now(),
                ]
            );
        }
    }

    /**
     * Determine whether the currently signed-in undergraduate may reserve a
     * hostel bed. This is intentionally evaluated before a reservation is
     * created; an existing reservation must never be blocked from generating
     * its payment invoice.
     */
    private function hostelEligibility(?string $idNumber): array
    {
        $duration = (int) session('duration');
        $level = (int) (session('current_level') ?? 0);
        $faculty = strtoupper(trim((string) session('faculty')));
        $idPrefix = (int) substr((string) $idNumber, 0, 2);
        $reasons = [];

        if ($duration === 4) {
            if ($idPrefix < 20) {
                $reasons[] = 'Your ID number must start with 20 or higher for a 4-year programme.';
            }
            if ($level >= 400) {
                $reasons[] = 'Your current level must be below 400 for a 4-year programme.';
            }
        } elseif ($duration === 5) {
            if ($idPrefix < 19) {
                $reasons[] = 'Your ID number must start with 19 or higher for a 5-year programme.';
            }
            if ($level >= 500) {
                $reasons[] = 'Your current level must be below 500 for a 5-year programme.';
            }
        } elseif ($duration === 6 && $faculty === 'VET') {
            if ($idPrefix < 18) {
                $reasons[] = 'Your ID number must start with 18 or higher for a VET programme.';
            }
            if ($level >= 600) {
                $reasons[] = 'Your current level must be below 600 for a VET programme.';
            }
        } elseif ($duration === 6) {
            if ($idPrefix < 22) {
                $reasons[] = 'Your ID number must start with 22 or higher for a 6-year programme.';
            }
            if ($level >= 400) {
                $reasons[] = 'Your current level must be below 400 for a 6-year programme.';
            }
        } else {
            $reasons[] = 'Your programme is not currently eligible for hostel accommodation.';
        }

        return [
            'eligible' => $reasons === [],
            'message' => 'You cannot apply for hostel accommodation at this time.',
            'reasons' => $reasons,
        ];
    }

    public function downloadPDF($fileName)
    {
        $filePath = storage_path('app/public/pdf/' . $fileName);

        if (Storage::exists('public/pdf/' . $fileName)) {
            return response()->download($filePath, $fileName);
        } else {
            return response()->json(['error' => 'File not found.']);
        }
    }

    // function generatePDFFromHTML($htmlContent) {
    //     $dompdf = new Dompdf();
    //     $dompdf->loadHtml($htmlContent);
    //     $options = new Options();
    //     $options->set('isRemoteEnabled', true);
    //     $dompdf->setOptions($options);
    //     $dompdf->render();
    //     return $dompdf->stream('generated.pdf');
    // }


    //
    public function index(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        //

        $dataToStore = [];
        $batch = time();
        if ($request->pins > 0) {
            for ($i = 0; $i < $request->pins; $i++) {
                $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
                $pinn = date('Y') . substr(str_shuffle(str_repeat($characters, 12)), 0, 8);

                $dataToStore[] = ['pin' => $pinn, 'status' => 0, 'batch' => $batch, 'user' => 'System', 'time' => date('h:i:s'), 'created_at' => date('Y-m-d'), 'updated_at' => date('Y-m-d')];
            }
            DB::table('hostel_pin')->insert($dataToStore);

            //return $dataToStore;

            return redirect('/pins');
        }
        if (session('accType') == 'Admin') {
            $data['data'] = DB::table('hostel_pin')->where(['flag' => 1])->orderBy('batch', 'desc')->orderBy('id', 'desc')->get();
        } else {
            $data['data'] = DB::table('hostel_pin')->where(['flag' => 3])->orderBy('batch', 'desc')->orderBy('id', 'desc')->get();
        }


        if ($request->has('filter')) {
            $data = $request->all();
            unset($data['_token']);
            unset($data['filter']);
            $filteredData = array_filter($data);
            $query = DB::table('hostel_pin');
            foreach ($filteredData as $key => $value) {
                $query->where($key, $value);
            }
            $data['data'] = $query->get();
        }
        //$data['batch'] = DB::table('hostel_pin')->select('batch','flag','id')->distinct()->where(['flag' => 1])->orderBy('id', 'desc')->get();
        $data['batch'] = HostelPin::select('batch')->where('flag', '=', '1')->groupBy('batch')->orderBy('batch', 'desc')->get();
        $data['page'] = 'hostel pin';
        return view('main', $data);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function printPin(Request $request)
    {
        if ($request->batch == 'All') {
            $data = DB::table('hostel_pin')->where(['flag' => 1])->orderBy('batch', 'desc')->orderBy('id', 'desc')->get();
        } else {
            $data = DB::table('hostel_pin')->where(['flag' => 1, 'batch' => $request->batch])->orderBy('batch', 'desc')->orderBy('id', 'desc')->get();
        }

        // Create a PDF object
        $pdf = new FPDF();
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('Arial', '', 10);

        $counter = 0; // Counter to keep track of items in each row
        $hd = 0;

        // Loop through the data
        foreach ($data as $pin) {
            if ($hd == 0) {
                for ($i = 0; $i < 3; $i++) {
                    $pdf->Cell(60, 5, 'UNIVERSITY OF MAIDUGURI', 0, 0, 'C');
                }
                $pdf->Ln();
                for ($i = 0; $i < 3; $i++) {
                    $pdf->Cell(60, 5, 'Student Affairs Division', 0, 0, 'C');
                }
                $pdf->Ln();
            }
            $pdf->Cell(60, 8, 'Hostel Pin:' . $pin->pin, 0, 0, 'C');
            $hd++;

            if ($hd == 3) {
                $pdf->Ln(17);
                $hd = 0;
            }
        }

        // Output the PDF as a download
        $pdf->Output();
        exit;
    }

    public function delete(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if ($request->batch == 'All') {
            DB::table('hostel_pin')->where(['flag' => 1])->orderBy('batch', 'desc')->delete();
        } else {
            DB::table('hostel_pin')->where(['flag' => 1, 'batch' => $request->batch])->delete();
        }
        return redirect()->back()->with('success', 'Done!!!');
    }

    public function applyHostel(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $flag = 0;
        $isStudent = session('accType') == 'Student';
        $studentId = session('id_number');
        $eligibility = $isStudent
            ? $this->hostelEligibility($studentId)
            : ['eligible' => true, 'message' => '', 'reasons' => []];
        $data['hostelApplicationOpen'] = (string) SystemSettingsController::get('hostel_application_status', '1') === '1';
        $data['hostelClosedMessage'] = SystemSettingsController::sanitizeRichText(SystemSettingsController::get(
            'hostel_closed_message',
            'Hostel applications are currently closed. Please check back later or contact Student Affairs.'
        ));
        $data['hostelAnnouncement'] = SystemSettingsController::sanitizeRichText(SystemSettingsController::get('hostel_announcement', ''));
        $data['hostelPins'] = collect();
        $data['hostelPinFee'] = (float) SystemSettingsController::get('hostel_pin_fee', 0);
        $data['hostelPinPaid'] = false;
        $data['hostelPinInvoice'] = null;
        $data['eligibility'] = $eligibility;

        $check = DB::table('hostel')->select('id', 'occupant', 'amount')->where('occupant', $studentId)->first();
        $assignedPgSpace = DB::table('hostel')->where('occupant', $studentId)->whereIn('bed_type', self::PG_BED_TYPES)->exists();
        $data['hostelPinSchool'] = $assignedPgSpace ? 'pg' : 'ug';
        if ($assignedPgSpace) {
            // PG spaces belong to the postgraduate hostel fee schedule even
            // when the occupant is an undergraduate student.
            $data['hostelPinFee'] = app(\App\Services\PgHostelPinFee::class)->get() ?? 0;
        }

        // Ordinary UG bed spaces use a Student Affairs-issued PIN. Online PIN
        // payment is only for PG spaces, including a UG student assigned to a
        // PG space. Load the state before deciding what the page can show.
        if ($isStudent) {
            $pinCacheKey = 'hostel:pins:' . sha1((string) $studentId);
            $data['hostelPins'] = Cache::remember($pinCacheKey, now()->addSeconds(30), function () use ($studentId) {
                return DB::table('hostel_pin')
                    ->select('id', 'username', 'pin', 'status', 'batch')
                    ->where('username', $studentId)
                    ->orderBy('id')
                    ->get();
            });

            if ($assignedPgSpace) {
                $this->syncPaidPgHostelPinInvoices($studentId);
            }
            $data['hostelPinPaid'] = $assignedPgSpace
                && $this->hasPaidHostelPin($studentId, 'pg');

            if ($assignedPgSpace && !$data['hostelPinPaid']) {
                $data['hostelPinInvoice'] = DB::table('invoices')
                    ->where('username', session('id'))
                    ->where('description', 'HOSTEL-PIN/FEES')
                    ->whereIn('status', ['Pending', 'Processing'])
                    ->orderByDesc('id')->first();
            }
        }

        $data['data'] = DB::table('hostel')
            ->select('id', 'hall', 'block', 'room', 'bed', 'occupant', 'amount', 'payment_method', 'hostel_payment', 'bed_type')
            ->where('occupant', $studentId)
            ->orderBy('id')
            ->get();

        // Do not scan the availability table when the student already has a
        // reservation or applications are closed. The short cache absorbs the
        // same hall request from many students arriving together.
        if (session('accType') == 'Admin') {
            $data['hall'] = DB::table('hostel')->select('hall')->groupBy('hall')->orderBy('hall', 'asc')->get();
        } elseif ($isStudent && !$check && $data['hostelApplicationOpen'] && $eligibility['eligible']
            && $data['hostelPins']->isNotEmpty()) {
            $new_student_session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
            $bedType = $new_student_session == session('student_session') ? 2 : 0;
            $gender = session('gender');
            $hallCacheKey = 'hostel:available-halls:' . sha1((string) $gender . '|' . $bedType);
            $data['hall'] = Cache::remember($hallCacheKey, now()->addSeconds(5), function () use ($gender, $bedType) {
                return DB::table('hostel')
                    ->select('hall')
                    ->where(['flag' => 0, 'bed_type' => $bedType, 'status' => 0, 'gender' => $gender])
                    ->groupBy('hall')
                    ->orderBy('hall', 'asc')
                    ->get();
            });
        } else {
            $data['hall'] = collect();
        }

        if ($check) {
            // A student may have more than one administrator-assigned space.
            // Each space gets its own invoice and payment state. Legacy hostel
            // invoices without hostel_id are only associated automatically when
            // the student has exactly one space; this avoids paying every bed
            // from one old invoice.
            $fetching_session = SystemSettingsController::getHostelFeesSession();
            $hostelIds = $data['data']->pluck('id')->filter()->values();
            $invoices = $hostelIds->isNotEmpty()
                ? DB::table('invoices')
                    ->where('username', session('id'))
                    ->where('description', 'HOSTEL-MAINTENANCE/FEES')
                    ->where('session', $fetching_session)
                    ->whereIn('hostel_id', $hostelIds->all())
                    ->orderBy('id')
                    ->get()
                    ->groupBy('hostel_id')
                : collect();

            if ($data['data']->count() === 1) {
                $legacyInvoice = DB::table('invoices')
                    ->where('username', session('id'))
                    ->where('description', 'HOSTEL-MAINTENANCE/FEES')
                    ->where('session', $fetching_session)
                    ->whereNull('hostel_id')
                    ->orderByDesc('id')
                    ->first();
                if ($legacyInvoice) {
                    $invoices->put((string) $data['data']->first()->id, collect([$legacyInvoice]));
                }
            }

            $data['data']->each(function ($reservation) use ($invoices) {
                $reservationInvoices = $invoices->get($reservation->id, collect());
                $reservation->invoice = $reservationInvoices->sortByDesc('id')->first();
                $reservation->invoice_pending = $reservation->invoice
                    && !in_array(strtolower((string) $reservation->invoice->status), ['paid', 'cancelled'], true);
            });

            // The view renders each reservation independently (flag 6). Keep
            // the old flags for non-reservation states only.
            $flag = 6;
        }

        if ($isStudent && !$check) {
            if (!$data['hostelApplicationOpen']) {
                $flag = 4;
            } elseif (!$eligibility['eligible']) {
                $flag = 5;
            }
        }
        //dd($flag);
        $data['page'] = 'apply hostel';
        $data['flag'] = $flag;
        return view('main', $data);
    }


    public function block(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (session('accType') == 'Student' && (string) SystemSettingsController::get('hostel_application_status', '1') !== '1') {
            return '<option value="">Hostel applications are closed</option>';
        }
        if (session('accType') == 'Admin') {
            $data = DB::table('hostel')->select('block')->where(['hall' => $request->hall])->groupBy('block')->orderBy('block', 'asc')->get();
        } else if (session('accType') == 'Student') {
            $new_student_session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
            $bedType = $new_student_session == session('student_session') ? 2 : 0;
            $gender = session('gender');
            $cacheKey = 'hostel:blocks:' . sha1((string) $gender . '|' . $bedType . '|' . $request->hall);
            $data = Cache::remember($cacheKey, now()->addSeconds(5), function () use ($gender, $bedType, $request) {
                return DB::table('hostel')
                    ->select('block')
                    ->where(['flag' => 0, 'status' => 0, 'gender' => $gender, 'hall' => $request->hall, 'bed_type' => $bedType])
                    ->groupBy('block')
                    ->orderBy('block', 'asc')
                    ->get();
            });
        }

        $add = '<option value="">Select Block</option>';
        foreach ($data as $row) {
            $add .= '<option value="' . $row->block . '">' . $row->block . '</option>';
        }

        return $add;
    }

    public function room(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (session('accType') == 'Student' && (string) SystemSettingsController::get('hostel_application_status', '1') !== '1') {
            return '<option value="">Hostel applications are closed</option>';
        }
        if (session('accType') == 'Admin') {
            $data = DB::table('hostel')->select('room')->where(['hall' => $request->hall, 'block' => $request->block])->groupBy('room')->orderBy('room', 'asc')->get();
        } else if (session('accType') == 'Student') {

            $new_student_session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
            $bedType = $new_student_session == session('student_session') ? 2 : 0;
            $gender = session('gender');
            $cacheKey = 'hostel:rooms:' . sha1((string) $gender . '|' . $bedType . '|' . $request->hall . '|' . $request->block);
            $data = Cache::remember($cacheKey, now()->addSeconds(5), function () use ($gender, $bedType, $request) {
                return DB::table('hostel')
                    ->select('room')
                    ->where(['flag' => 0, 'status' => 0, 'gender' => $gender, 'hall' => $request->hall, 'block' => $request->block, 'bed_type' => $bedType])
                    ->groupBy('room')
                    ->orderBy('room', 'asc')
                    ->get();
            });
        }

        $add = '<option value="">Select Room</option>';
        foreach ($data as $row) {
            $add .= '<option value="' . $row->room . '">' . $row->room . '</option>';
        }

        return $add;
    }

    public function bed(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (session('accType') == 'Student' && (string) SystemSettingsController::get('hostel_application_status', '1') !== '1') {
            return '<option value="">Hostel applications are closed</option>';
        }
        if (session('accType') == 'Admin') {
            $data = DB::table('hostel')->select('bed')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room])->groupBy('bed')->orderBy('bed', 'asc')->get();
        } else if (session('accType') == 'Student') {

            $new_student_session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();

            $bedType = $new_student_session == session('student_session') ? 2 : 0;
            $gender = session('gender');
            $cacheKey = 'hostel:beds:' . sha1((string) $gender . '|' . $bedType . '|' . $request->hall . '|' . $request->block . '|' . $request->room);
            $data = Cache::remember($cacheKey, now()->addSeconds(5), function () use ($gender, $bedType, $request) {
                return DB::table('hostel')
                    ->select('bed')
                    ->where(['flag' => 0, 'status' => 0, 'gender' => $gender, 'hall' => $request->hall, 'block' => $request->block, 'room' => $request->room, 'bed_type' => $bedType])
                    ->groupBy('bed')
                    ->orderBy('bed', 'asc')
                    ->get();
            });
        }

        $add = '<option value="">Select Bed</option>';
        foreach ($data as $row) {
            $add .= '<option value="' . $row->bed . '">' . $row->bed . '</option>';
        }

        return $add;
    }

    public function reserveBed(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (session('accType') == 'Student' && (string) SystemSettingsController::get('hostel_application_status', '1') !== '1') {
            return redirect()->back()->with('error', SystemSettingsController::get(
                'hostel_closed_message',
                'Hostel applications are currently closed. Please check back later.'
            ));
        }
        if (session('id_number') == null || session('id_number') == '') {
            return redirect()->back()->with('error', 'Get ID Number Before Applying for Hostel');
        }
        if (session('accType') == 'Student') {
            $eligibility = $this->hostelEligibility(session('id_number'));
            if (!$eligibility['eligible']) {
                $message = $eligibility['message'];
                if (!empty($eligibility['reasons'])) {
                    $message .= ' ' . implode(' ', $eligibility['reasons']);
                }
                return redirect()->back()->with('error', $message);
            }
        }
        $assignedPgSpace = DB::table('hostel')
            ->where('occupant', session('id_number'))
            ->whereIn('bed_type', self::PG_BED_TYPES)
            ->exists();
        $pin = DB::table('hostel_pin')->select('id', 'username')->where('username', session('id_number'))->first();
        $pinPaid = $assignedPgSpace
            && $this->hasPaidHostelPin(session('id_number'), 'pg');
        $pinFee = (float) SystemSettingsController::get('hostel_pin_fee', 0);
        if ($assignedPgSpace) {
            if (!$pinPaid) {
                return redirect()->back()->with('error', $pinFee > 0
                    ? 'Pay the PG hostel PIN fee before using this assigned space.'
                    : 'The PG hostel PIN fee has not been configured yet. Please contact Hostel Management.');
            }
        } elseif (!$pin) {
            return redirect()->back()->with('error', 'UG bed spaces require a hostel PIN issued by Student Affairs. Validate your PIN before applying.');
        }
        $updated = 0;

            $new_student_session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
        if ($new_student_session == session('student_session') && (session('system_session') != '' && session('system_session') != null)) {
            $updated = DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room, 'bed' => $request->bed, 'status' => 0, 'bed_type' => 2])->update([
                'occupant' => session('id_number'),
                'status' => 1,
            ]);
        } else {
            $check = DB::table('hostel')->select('occupant')->where('occupant', session('id_number'))->first();
            if ($check) {
                return redirect()->back()->with('error', 'You Cannot have MULTIPLE bed space');
            }
            $updated = DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room, 'bed' => $request->bed, 'status' => 0, 'bed_type' => 0])->update([
                'occupant' => session('id_number'),
                'status' => 1,
            ]);
        }
        if ($updated !== 1) {
            return redirect()->back()->with('error', 'Sorry, that bed space was just taken. Please choose another one.');
        }
        $check = DB::table('hostel')->select('id', 'occupant')->where('occupant', session('id_number'))->first();
        if ($check) {
            $data = DB::table('hostel')->select('id', 'hall', 'block', 'room', 'bed', 'occupant')->where(['occupant' => session('id_number')])->orderBy('hall', 'asc')->orderBy('block', 'asc')->orderBy('room', 'asc')->orderBy('bed', 'asc')->limit(1)->get();
            foreach ($data as $row) {
                $data['data'] = $check = DB::table('hostel')->select('id', 'hall', 'block', 'room', 'bed', 'occupant')->where('occupant', session('id_number'))->get();
                $pdf = new Dompdf();
                $options = new Options();
                $options->set('isHtml5ParserEnabled', true);
                $pdf->setOptions($options);
                $view = view('print bed', $data)->render();
                $pdf->loadHtml($view);
                $pdf->setPaper('A4', 'portrait');
                $pdf->render();
                Storage::put('public/pdf/' . session('id') . '.pdf', $pdf->output());
            }
            return redirect()->back()->with('success', 'CONGRATULATION!!!');
        } else {
            return redirect()->back()->with('error', 'Sorry!!!, Bed Space Just Taken By Someone');
        }
    }

    public function bedSpace(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $bedTypes = [
            0 => 'Online allocation',
            1 => 'Reserved allocation',
            2 => 'New student',
            3 => 'Remedial / SBRS',
            4 => 'PG · Online allocation',
            5 => 'PG · Reserved allocation',
            6 => 'PG · New student',
            'pg' => 'All PG allocations',
        ];

        $query = $this->bedSpaceQuery($request);

        $statsQuery = clone $query;
        $data['stats'] = [
            'total' => (clone $statsQuery)->reorder()->count(),
            'available' => (clone $statsQuery)->reorder()->where('status', 0)->count(),
            'occupied' => (clone $statsQuery)->reorder()->where('status', 1)->count(),
        ];
        $data['data'] = $query->paginate(50)->withQueryString();
        $data['hall'] = DB::table('hostel')->select('hall')->whereNotNull('hall')->where('hall', '<>', '')->groupBy('hall')->orderBy('hall', 'asc')->get();
        $data['categories'] = DB::table('hostel')->select('category')->whereNotNull('category')->where('category', '<>', '')->groupBy('category')->orderBy('category', 'asc')->get();
        $data['roomTypes'] = DB::table('hostel')->select('room_type')->whereNotNull('room_type')->where('room_type', '<>', '')->groupBy('room_type')->orderBy('room_type', 'asc')->get();
        $data['bedTypes'] = $bedTypes;
        $data['filters'] = $request->only(['hall', 'category', 'bed_type', 'room_type', 'status', 'search']);
        $data['page'] = 'available bed space modern';
        return view('main', $data);
    }

    /** Export every bed space matching the current filters, not only the visible page. */
    public function exportAvailableBedSpaces(Request $request)
    {
        if (!session()->has('log') || !in_array((string) session('accType'), ['Admin', 'Staff'], true)) {
            abort(403, 'You do not have permission to export available bed spaces.');
        }

        $bedTypes = [
            0 => 'Online allocation',
            1 => 'Reserved allocation',
            2 => 'New student',
            3 => 'Remedial / SBRS',
            4 => 'PG · Online allocation',
            5 => 'PG · Reserved allocation',
            6 => 'PG · New student',
            'pg' => 'All PG allocations',
        ];
        $rows = $this->bedSpaceQuery($request)
            ->addSelect([
                'hostel.amount', 'hostel.hostel_amount', 'hostel.payment_method', 'hostel.session',
                'hostel.gender',
            ])
            ->get();

        $available = $rows->filter(fn ($row) => (int) $row->status === 0)->count();
        $occupied = $rows->count() - $available;
        // Capacity figures must include both occupied and available spaces,
        // even when the export view is filtered to one status. This keeps the
        // hall utilization summary meaningful (for example, 382 available
        // out of 756 total spaces).
        $capacityRequest = Request::createFrom($request);
        $capacityRequest->merge(['status' => 'all']);
        $capacityRows = $this->bedSpaceQuery($capacityRequest)->get();
        $capacityTotal = $capacityRows->count();
        $capacityAvailable = $capacityRows->filter(fn ($row) => (int) $row->status === 0)->count();
        $capacityOccupied = $capacityTotal - $capacityAvailable;
        $utilization = $capacityTotal > 0 ? round(($capacityOccupied / $capacityTotal) * 100, 2) : 0;
        $filters = collect([
            'Hall' => $request->input('hall', 'All halls'),
            'Category' => $request->input('category', 'All categories'),
            'Assignment type' => $request->filled('bed_type') && $request->input('bed_type') !== 'all'
                ? ($bedTypes[(string) $request->input('bed_type')] ?? 'Other') : 'All types',
            'View' => $request->input('status', '') === '1' ? 'Occupied only'
                : ($request->input('status', '') === 'all' ? 'Available and occupied' : 'Available only'),
            'Search' => $request->input('search', '') ?: 'All locations',
        ])->map(fn ($value, $key) => $key . ': ' . $value)->implode(' | ');

        $mapped = $rows->values()->map(function ($row, $index) use ($bedTypes) {
            return [
                $index + 1,
                $row->hall ?: '', $row->block ?: '', $row->room ?: '', $row->bed ?: '',
                $row->category ? ucwords(strtolower($row->category)) : '',
                $row->room_type ?: '', $bedTypes[(int) $row->bed_type] ?? 'Other',
                (int) $row->status === 0 ? 'Available' : 'Occupied', $row->gender ?: '',
                (float) ($row->amount ?? $row->hostel_amount ?? 0),
                $row->payment_method ?: '', $row->session ?: '',
            ];
        })->all();

        $allHalls = !$request->filled('hall') || $request->input('hall') === 'all';
        $hallSummary = $allHalls
            ? $capacityRows->groupBy(fn ($row) => trim((string) ($row->hall ?: 'Unspecified')))
                ->map(function ($hallRows, $hall) {
                    $availableInHall = $hallRows->filter(fn ($row) => (int) $row->status === 0)->count();
                    $totalInHall = $hallRows->count();
                    $occupiedInHall = $totalInHall - $availableInHall;
                    $utilizationInHall = $totalInHall > 0 ? round(($occupiedInHall / $totalInHall) * 100, 2) : 0;
                    $availabilityInHall = $totalInHall > 0 ? round(($availableInHall / $totalInHall) * 100, 2) : 0;
                    return [
                        $hall,
                        $totalInHall,
                        $availableInHall,
                        $occupiedInHall,
                        number_format($utilizationInHall, 2) . '%',
                        number_format($availabilityInHall, 2) . '%',
                    ];
                })
                ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all()
            : [];

        return Excel::download(new AvailableBedSpacesExport($mapped, [
            'filters' => $filters, 'total' => $rows->count(), 'available' => $available, 'occupied' => $occupied,
            'capacity_total' => $capacityTotal, 'capacity_available' => $capacityAvailable,
            'capacity_occupied' => $capacityOccupied, 'utilization' => number_format($utilization, 2) . '%',
            'hall_summary' => $hallSummary,
        ]), 'available-bed-spaces-' . now()->format('Ymd-His') . '.xlsx');
    }

    private function bedSpaceQuery(Request $request)
    {
        return DB::table('hostel')
            ->select('hostel.id', 'hostel.hall', 'hostel.block', 'hostel.room', 'hostel.bed', 'hostel.status', 'hostel.room_type', 'hostel.bed_type', 'hostel.category', 'hostel.occupant')
            ->when($request->filled('hall') && $request->input('hall') !== 'all', fn ($q) => $q->where('hostel.hall', $request->input('hall')))
            ->when($request->filled('category') && $request->input('category') !== 'all', fn ($q) => $q->where('hostel.category', $request->input('category')))
            ->when($request->input('bed_type') === 'pg', fn ($q) => $q->whereIn('hostel.bed_type', self::PG_BED_TYPES))
            ->when($request->filled('bed_type') && !in_array((string) $request->input('bed_type'), ['all', 'pg'], true), fn ($q) => $q->where('hostel.bed_type', (int) $request->input('bed_type')))
            ->when($request->filled('room_type') && $request->input('room_type') !== 'all', fn ($q) => $q->where('hostel.room_type', $request->input('room_type')))
            ->when($request->filled('status') && $request->input('status') !== 'all', fn ($q) => $q->where('hostel.status', (int) $request->input('status')))
            ->when(!$request->filled('status'), fn ($q) => $q->where('hostel.status', 0))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->input('search'));
                $q->where(function ($nested) use ($search) {
                    $nested->where('hostel.hall', 'like', '%' . $search . '%')
                        ->orWhere('hostel.block', 'like', '%' . $search . '%')
                        ->orWhere('hostel.room', 'like', '%' . $search . '%')
                        ->orWhere('hostel.bed', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('hostel.hall')->orderBy('hostel.block')->orderBy('hostel.room')->orderBy('hostel.bed');
    }

    public function recipients(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $bedTypes = [
            0 => 'Online allocation',
            1 => 'Reserved allocation',
            2 => 'New student',
            3 => 'Remedial / SBRS',
            4 => 'PG · Online allocation',
            5 => 'PG · Reserved allocation',
            6 => 'PG · New student',
            'pg' => 'All PG allocations',
        ];

        $query = $this->recipientsQuery($request);

        $statsQuery = clone $query;
        $data['stats'] = [
            'total' => (clone $statsQuery)->reorder()->count(),
            'paid' => (clone $statsQuery)->reorder()->where('hostel.hostel_payment', 1)->count(),
            'unpaid' => (clone $statsQuery)->reorder()->where('hostel.hostel_payment', '!=', 1)->count(),
        ];
        $data['data'] = $query->paginate(50)->withQueryString();
        $data['hall'] = DB::table('hostel')
            ->select('hall')
            ->where('status', 1)
            ->whereNotNull('occupant')
            ->where('occupant', '<>', '')
            ->whereNotNull('hall')
            ->where('hall', '<>', '')
            ->groupBy('hall')
            ->orderBy('hall', 'asc')
            ->get();
        $data['bedTypes'] = $bedTypes;
        $data['filters'] = $request->only(['hall', 'bed_type', 'hostel_payment', 'search', 'date']);
        $data['page'] = 'recipients modern';
        return view('main', $data);
    }

    /**
     * Export all filtered hostel recipients, not just the current page.
     * The workbook includes a summary and readable allocation/payment fields.
     */
    public function exportRecipients(Request $request)
    {
        if (!session()->has('log') || !in_array((string) session('accType'), ['Admin', 'Staff'], true)) {
            abort(403, 'You do not have permission to export hostel recipients.');
        }

        $bedTypes = [
            0 => 'Online allocation',
            1 => 'Reserved allocation',
            2 => 'New student',
            3 => 'Remedial / SBRS',
            4 => 'PG · Online allocation',
            5 => 'PG · Reserved allocation',
            6 => 'PG · New student',
            'pg' => 'All PG allocations',
        ];
        $rows = $this->recipientsQuery($request)
            ->addSelect([
                DB::raw('COALESCE(hostel.amount, hostel.hostel_amount, 0) as hostel_amount'),
                'hostel.category',
                'hostel.payment_method',
                'hostel.updated_at as allocated_at',
                'students.user_id',
                'students.faculty as faculty_code',
                'students.department as department_code',
                'students.program as program_code',
                'students.level as student_level',
                'students.gender',
                'students.contact_phone',
            ])
            ->leftJoin('faculty as recipient_faculty', 'recipient_faculty.code', '=', 'students.faculty')
            ->leftJoin('department as recipient_department', 'recipient_department.code', '=', 'students.department')
            ->leftJoin('program as recipient_program', 'recipient_program.code', '=', 'students.program')
            ->addSelect([
                'recipient_faculty.title as faculty_title',
                'recipient_department.title as department_title',
                'recipient_program.title as program_title',
            ])
            ->selectRaw("(SELECT i.rrr FROM invoices i WHERE i.username = students.user_id AND UPPER(i.description) LIKE '%HOSTEL%' ORDER BY i.updated_at DESC, i.id DESC LIMIT 1) AS latest_rrr")
            ->selectRaw("(SELECT i.status FROM invoices i WHERE i.username = students.user_id AND UPPER(i.description) LIKE '%HOSTEL%' ORDER BY i.updated_at DESC, i.id DESC LIMIT 1) AS latest_invoice_status")
            ->get();

        $paid = $rows->filter(fn ($row) => (int) $row->hostel_payment === 1)->count();
        $unpaid = $rows->count() - $paid;
        $totalAmount = $rows->sum(fn ($row) => (float) ($row->hostel_amount ?? 0));
        $filters = collect([
            'Hall' => $request->input('hall', 'All halls'),
            'Assignment type' => $request->filled('bed_type') && $request->input('bed_type') !== 'all'
                ? ($bedTypes[(string) $request->input('bed_type')] ?? 'Other') : 'All types',
            'Payment' => $request->filled('hostel_payment') && $request->input('hostel_payment') !== 'all'
                ? ((int) $request->input('hostel_payment') === 1 ? 'Confirmed' : 'Pending') : 'All statuses',
            'Search' => $request->input('search', '') ?: 'All students',
            'Allocated after' => $request->input('date', '') ?: 'Any date',
        ])->map(fn ($value, $key) => $key . ': ' . $value)->implode(' | ');

        $mapped = $rows->values()->map(function ($row, $index) use ($bedTypes) {
            return [
                $index + 1,
                $row->occupant ?: '',
                $row->student_name ?: 'Student name unavailable',
                $row->faculty_title ?: $row->faculty_code ?: '',
                $row->department_title ?: $row->department_code ?: '',
                $row->program_title ?: $row->program_code ?: '',
                $row->student_level ?: '',
                $row->gender ?: '',
                $row->contact_phone ?: '',
                $row->hall ?: '',
                $row->block ?: '',
                $row->room ?: '',
                $row->bed ?: '',
                $bedTypes[(int) $row->bed_type] ?? 'Other',
                $row->category ?: '',
                (float) ($row->hostel_amount ?? 0),
                (int) $row->hostel_payment === 1 ? 'Confirmed' : 'Pending',
                $row->payment_method ?: ($row->latest_invoice_status ? 'Online' : ''),
                $row->latest_rrr ?: '',
                $row->allocated_at ?: '',
            ];
        })->all();

        $filename = 'hostel-recipients-' . now()->format('Ymd-His') . '.xlsx';
        return Excel::download(new HostelRecipientsExport($mapped, [
            'filters' => $filters,
            'total' => $rows->count(),
            'paid' => $paid,
            'unpaid' => $unpaid,
            'amount' => $totalAmount,
        ]), $filename);
    }

    private function recipientsQuery(Request $request)
    {
        return DB::table('hostel')
            ->leftJoin('students', 'hostel.occupant', '=', 'students.username')
            ->where('hostel.status', 1)
            ->whereNotNull('hostel.occupant')
            ->where('hostel.occupant', '<>', '')
            ->select(
                'hostel.id', 'hostel.hall', 'hostel.block', 'hostel.room', 'hostel.bed',
                'hostel.status', 'hostel.bed_type', 'hostel.occupant', 'hostel.hostel_payment',
                'students.fullname as student_name', 'students.user_id'
            )
            ->when($request->filled('hall') && $request->input('hall') !== 'all', fn ($q) => $q->where('hostel.hall', $request->input('hall')))
            ->when($request->input('bed_type') === 'pg', fn ($q) => $q->whereIn('hostel.bed_type', self::PG_BED_TYPES))
            ->when($request->filled('bed_type') && !in_array((string) $request->input('bed_type'), ['all', 'pg'], true), fn ($q) => $q->where('hostel.bed_type', (int) $request->input('bed_type')))
            ->when($request->filled('hostel_payment') && $request->input('hostel_payment') !== 'all', fn ($q) => $q->where('hostel.hostel_payment', (int) $request->input('hostel_payment')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->input('search'));
                $q->where(function ($nested) use ($search) {
                    $nested->where('hostel.occupant', 'like', '%' . $search . '%')
                        ->orWhere('students.fullname', 'like', '%' . $search . '%')
                        ->orWhere('hostel.hall', 'like', '%' . $search . '%')
                        ->orWhere('hostel.block', 'like', '%' . $search . '%');
                });
            })
            ->when($request->filled('date'), function ($q) use ($request) {
                $date = $request->input('date');
                $q->whereExists(function ($invoice) use ($date) {
                    $invoice->select(DB::raw(1))
                        ->from('invoices')
                        ->whereColumn('invoices.username', 'students.user_id')
                        ->where('invoices.updated_at', '>', $date)
                        ->where('invoices.description', 'HOSTEL-MAINTENANCE/FEES');
                });
            })
            ->orderBy('hostel.hall')
            ->orderBy('hostel.block')
            ->orderBy('hostel.room')
            ->orderBy('hostel.bed');
    }

    public function bedSpace2(Request $request)
    {
        if (!$this->canManageAbs()) {
            return redirect('/');
        }
        $lookup = $this->absBaseQuery();
        $data['halls'] = (clone $lookup)->select('hostel.hall')->distinct()->orderBy('hostel.hall')->pluck('hall');
        $data['blocks'] = (clone $lookup)->select('hostel.block')->whereNotNull('hostel.block')->where('hostel.block', '<>', '')->distinct()->orderBy('hostel.block')->pluck('block');
        $data['rooms'] = (clone $lookup)->select('hostel.room')->whereNotNull('hostel.room')->where('hostel.room', '<>', '')->distinct()->orderBy('hostel.room')->pluck('room');
        $data['beds'] = (clone $lookup)->select('hostel.bed')->whereNotNull('hostel.bed')->where('hostel.bed', '<>', '')->distinct()->orderBy('hostel.bed')->pluck('bed');
        $data['page'] = 'available bed space2 modern';
        return view('main', $data);
    }

    protected function canManageAbs(): bool
    {
        return session()->has('log')
            && in_array((string) session('accType'), ['Admin', 'Staff'], true);
    }

    protected function absBaseQuery()
    {
        return DB::table('hostel')
            ->leftJoin('students', 'students.username', '=', 'hostel.occupant')
            ->where('hostel.bed_type', 0)
            ->where('hostel.flag', 1);
    }

    protected function absFilteredQuery(Request $request)
    {
        return $this->absBaseQuery()
            ->select([
                'hostel.id', 'hostel.hall', 'hostel.block', 'hostel.room', 'hostel.bed',
                'hostel.status', 'hostel.room_type', 'hostel.occupant',
                'hostel.hostel_payment', 'hostel.category', 'students.fullname as student_name',
            ])
            ->when($request->filled('hall') && $request->input('hall') !== 'all', fn ($q) => $q->where('hostel.hall', $request->input('hall')))
            ->when($request->filled('block') && $request->input('block') !== 'all', fn ($q) => $q->where('hostel.block', $request->input('block')))
            ->when($request->filled('room') && $request->input('room') !== 'all', fn ($q) => $q->where('hostel.room', $request->input('room')))
            ->when($request->filled('bed') && $request->input('bed') !== 'all', fn ($q) => $q->where('hostel.bed', $request->input('bed')))
            ->when($request->input('occupancy') === 'available', fn ($q) => $q->where(function ($nested) {
                $nested->where('hostel.status', 0)->orWhereNull('hostel.status');
            }))
            ->when($request->input('occupancy') === 'occupied', fn ($q) => $q->where('hostel.status', 1))
            ->when($request->input('payment') === 'paid', fn ($q) => $q->where('hostel.hostel_payment', 1))
            ->when($request->input('payment') === 'unpaid', fn ($q) => $q->where(function ($nested) {
                $nested->whereNull('hostel.hostel_payment')->orWhere('hostel.hostel_payment', '!=', 1);
            }))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->input('search'));
                $q->where(function ($nested) use ($search) {
                    $nested->where('hostel.hall', 'like', '%' . $search . '%')
                        ->orWhere('hostel.block', 'like', '%' . $search . '%')
                        ->orWhere('hostel.room', 'like', '%' . $search . '%')
                        ->orWhere('hostel.bed', 'like', '%' . $search . '%')
                        ->orWhere('hostel.occupant', 'like', '%' . $search . '%')
                        ->orWhere('students.fullname', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('hostel.hall')
            ->orderBy('hostel.block')
            ->orderBy('hostel.room')
            ->orderBy('hostel.bed');
    }

    protected function existingHostelBed(string $username, ?int $exceptId = null)
    {
        return DB::table('hostel')
            ->whereRaw("TRIM(COALESCE(occupant, '')) = ?", [$username])
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->first(['id', 'hall', 'block', 'room', 'bed']);
    }

    public function absData(Request $request)
    {
        if (!$this->canManageAbs()) {
            return response()->json(['message' => 'You are not allowed to manage flagged bed spaces.'], 403);
        }

        $perPage = min(max((int) $request->input('per_page', 100), 10), 100);
        $paginator = $this->absFilteredQuery($request)->paginate($perPage);
        $rows = collect($paginator->items())->map(function ($row) {
            $row->status_label = (int) $row->status === 1 ? 'Occupied' : 'Available';
            $row->payment_label = (int) $row->hostel_payment === 1 ? 'Paid' : 'Not paid';
            return $row;
        })->values();
        $statsQuery = $this->absFilteredQuery($request);
        $stats = [
            'total' => (clone $statsQuery)->reorder()->count(),
            'available' => (clone $statsQuery)->reorder()->where(function ($q) {
                $q->where('hostel.status', 0)->orWhereNull('hostel.status');
            })->count(),
            'occupied' => (clone $statsQuery)->reorder()->where('hostel.status', 1)->count(),
            'paid' => (clone $statsQuery)->reorder()->where('hostel.hostel_payment', 1)->count(),
        ];

        return response()->json([
            'data' => $rows,
            'stats' => $stats,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }

    public function absAssign(Request $request)
    {
        if (!$this->canManageAbs()) {
            return response()->json(['message' => 'You are not allowed to assign flagged bed spaces.'], 403);
        }

        $validated = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'username' => ['required', 'string', 'max:100'],
        ]);
        $username = trim($validated['username']);
        $student = Student::where('username', $username)->first();
        if (!$student) {
            return response()->json(['message' => 'No student was found with that ID number. Check the ID and try again.'], 422);
        }

        $row = DB::table('hostel')->where('id', $validated['id'])->where('bed_type', 0)->where('flag', 1)->first();
        if (!$row) {
            return response()->json(['message' => 'That flagged bed space could not be found. Refresh the list and try again.'], 404);
        }
        $existing = $this->existingHostelBed($username, (int) $row->id);
        if ($existing) {
            $location = collect([$existing->hall, $existing->block, $existing->room, $existing->bed])->filter(fn ($value) => $value !== null && $value !== '')->implode(' · ');
            return response()->json(['message' => 'This student already has a hostel bed (' . ($location ?: 'space #' . $existing->id) . '). Revoke that bed before assigning another one.'], 422);
        }
        if ((int) $row->status === 1 && trim((string) $row->occupant) !== '') {
            return response()->json(['message' => 'This bed space is already occupied. Revoke the current occupant first.'], 422);
        }

        DB::transaction(function () use ($validated, $username) {
            DB::table('hostel')->where('id', $validated['id'])->where('bed_type', 0)->where('flag', 1)->update([
                'occupant' => $username,
                'status' => 1,
            ]);
        });

        return response()->json(['message' => 'Bed space assigned successfully.', 'id' => (int) $validated['id'], 'occupant' => $username, 'name' => $student->fullname]);
    }

    public function absUnflag(Request $request)
    {
        if (!$this->canManageAbs()) {
            return response()->json(['message' => 'You are not allowed to unflag bed spaces.'], 403);
        }
        $ids = collect($request->input('ids', []))->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->values();
        if ($ids->isEmpty() || $ids->count() > 500) {
            return response()->json(['message' => 'Select between 1 and 500 bed spaces.'], 422);
        }
        $updated = DB::transaction(fn () => DB::table('hostel')->whereIn('id', $ids->all())->where('bed_type', 0)->where('flag', 1)->update(['flag' => 0]));
        return response()->json(['message' => $updated . ' bed space(s) unflagged.', 'updated' => $updated]);
    }

    public function filterHall(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $type = $request->type;
        $page = $request->page;
        if ($page == 'ajax/admin/recipients') {
            $data['data'] = DB::table('hostel')->where(['status' => 1])->select('id', 'hall', 'block', 'room', 'bed', 'status', 'bed_type', 'occupant')->where(['hall' => $request->hall])->orderBy('hall', 'asc')->orderBy('block', 'asc')->orderBy('room', 'asc')->orderBy('bed', 'asc')->get();
        } else {
            $data['data'] = DB::table('hostel')->select('id', 'hall', 'block', 'room', 'bed', 'status', 'bed_type', 'occupant')->where(['bed_type' => $type, 'hall' => $request->hall])->orderBy('hall', 'asc')->orderBy('block', 'asc')->orderBy('room', 'asc')->orderBy('bed', 'asc')->get();
        }

        return view($page, $data);
    }

    public function filterCategory(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $type = $request->type;
        $page = $request->page;
        if ($page == 'ajax/admin/recipients') {
            $data['data'] = DB::table('hostel')->select('id', 'hall', 'block', 'room', 'bed', 'status', 'bed_type', 'occupant')->where(['category' => $request->category])->orderBy('hall', 'asc')->orderBy('block', 'asc')->orderBy('room', 'asc')->orderBy('bed', 'asc')->get();
        } else {
            $data['data'] = DB::table('hostel')->select('id', 'hall', 'block', 'room', 'bed', 'status', 'bed_type', 'occupant')->where(['bed_type' => $type, 'category' => $request->category])->orderBy('hall', 'asc')->orderBy('block', 'asc')->orderBy('room', 'asc')->orderBy('bed', 'asc')->get();
        }

        return view($page, $data);
    }

    public function online(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $bedTypes = [
            0 => 'Online allocation',
            1 => 'Reserved allocation',
            2 => 'New student',
            3 => 'Remedial / SBRS',
            4 => 'PG · Online allocation',
            5 => 'PG · Reserved allocation',
            6 => 'PG · New student',
            'pg' => 'All PG allocations',
        ];

        $query = DB::table('hostel')
            ->select('id', 'hall', 'block', 'room', 'bed', 'status', 'room_type', 'bed_type', 'category', 'occupant', 'payment_method', 'flag')
            ->when($request->filled('hall') && $request->input('hall') !== 'all', fn ($q) => $q->where('hall', $request->input('hall')))
            ->when($request->filled('category') && $request->input('category') !== 'all', fn ($q) => $q->where('category', $request->input('category')))
            ->when($request->input('bed_type') === 'pg', fn ($q) => $q->whereIn('bed_type', self::PG_BED_TYPES))
            ->when($request->filled('bed_type') && !in_array((string) $request->input('bed_type'), ['all', 'pg'], true), fn ($q) => $q->where('bed_type', (int) $request->input('bed_type')))
            ->when(!$request->filled('bed_type'), fn ($q) => $q->where('bed_type', 0))
            ->when($request->filled('room_type') && $request->input('room_type') !== 'all', fn ($q) => $q->where('room_type', $request->input('room_type')))
            ->when($request->filled('payment_method') && $request->input('payment_method') !== 'all', function ($q) use ($request) {
                if (strtolower(trim((string) $request->input('payment_method'))) === 'bank') {
                    $q->whereRaw("LOWER(TRIM(COALESCE(payment_method, ''))) = 'bank'");
                } else {
                    $q->where(function ($nested) {
                        $nested->whereNull('payment_method')
                            ->orWhereRaw("LOWER(TRIM(COALESCE(payment_method, ''))) <> 'bank'");
                    });
                }
            })
            ->when($request->filled('status') && $request->input('status') !== 'all', fn ($q) => $q->where('status', (int) $request->input('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->input('search'));
                $q->where(function ($nested) use ($search) {
                    $nested->where('hall', 'like', '%' . $search . '%')
                        ->orWhere('block', 'like', '%' . $search . '%')
                        ->orWhere('room', 'like', '%' . $search . '%')
                        ->orWhere('bed', 'like', '%' . $search . '%')
                        ->orWhere('occupant', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('hall')
            ->orderBy('block')
            ->orderBy('room')
            ->orderBy('bed');

        $statsQuery = clone $query;
        $data['stats'] = [
            'total' => (clone $statsQuery)->reorder()->count(),
            // Flagged beds are treated as available in the summary, even when
            // their stored occupancy status is still occupied.
            'available' => (clone $statsQuery)->reorder()->where(function ($q) {
                $q->where('status', 0)->orWhere('flag', 1);
            })->count(),
            'occupied' => (clone $statsQuery)->reorder()->where('status', 1)
                ->where(function ($q) {
                    $q->whereNull('flag')->orWhere('flag', '<>', 1);
                })->count(),
        ];
        $data['data'] = $query->paginate(50)->withQueryString();
        $hallQuery = DB::table('hostel')->select('hall')->whereNotNull('hall')->where('hall', '<>', '');
        if ($request->input('bed_type') === 'pg') {
            $hallQuery->whereIn('bed_type', self::PG_BED_TYPES);
        } elseif ($request->filled('bed_type') && $request->input('bed_type') !== 'all') {
            $hallQuery->where('bed_type', (int) $request->input('bed_type'));
        } elseif (!$request->filled('bed_type')) {
            $hallQuery->where('bed_type', 0);
        }
        $data['hall'] = $hallQuery->groupBy('hall')->orderBy('hall', 'asc')->get();
        $categoryQuery = DB::table('hostel')->select('category')->whereNotNull('category')->where('category', '<>', '');
        $data['categories'] = $categoryQuery->groupBy('category')->orderBy('category', 'asc')->get();
        $data['bedTypes'] = $bedTypes;
        $data['filters'] = $request->only(['hall', 'category', 'bed_type', 'room_type', 'payment_method', 'status', 'search']);
        $data['page'] = 'online bed space modern';
        return view('main', $data);
    }

    protected function obsHalls(): array
    {
        return [
            'AISHA',
            'NEW FEMALE',
            'AISHA MUHAMMADU BUHARI',
            'NEW MALE A',
            'NEW MALE B',
        ];
    }

    protected function canManageObs(): bool
    {
        return session()->has('log')
            && in_array((string) session('accType'), ['Admin', 'Staff'], true);
    }

    protected function obsBaseQuery()
    {
        return DB::table('hostel')
            ->whereIn('hall', $this->obsHalls())
            ->where('bed_type', 0)
            ->whereRaw("LOWER(TRIM(COALESCE(payment_method, ''))) = 'online'");
    }

    protected function obsFilteredQuery(Request $request)
    {
        $query = $this->obsBaseQuery()
            ->select([
                'id', 'hall', 'block', 'room', 'bed', 'status', 'room_type',
                'occupant', 'flag', 'category', 'payment_method',
            ])
            ->when($request->filled('hall') && $request->input('hall') !== 'all', fn ($q) => $q->where('hall', $request->input('hall')))
            ->when($request->filled('block') && $request->input('block') !== 'all', fn ($q) => $q->where('block', $request->input('block')))
            ->when($request->filled('room') && $request->input('room') !== 'all', fn ($q) => $q->where('room', $request->input('room')))
            ->when($request->filled('bed') && $request->input('bed') !== 'all', fn ($q) => $q->where('bed', $request->input('bed')))
            ->when($request->input('status') === 'available', fn ($q) => $q->where('status', 0))
            ->when($request->input('status') === 'occupied', fn ($q) => $q->where('status', 1))
            ->when($request->input('flag') === 'flagged', fn ($q) => $q->where('flag', 1))
            ->when($request->input('flag') === 'unflagged', fn ($q) => $q->where(function ($nested) {
                $nested->whereNull('flag')->orWhere('flag', 0);
            }))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->input('search'));
                $q->where(function ($nested) use ($search) {
                    $nested->where('hall', 'like', '%' . $search . '%')
                        ->orWhere('block', 'like', '%' . $search . '%')
                        ->orWhere('room', 'like', '%' . $search . '%')
                        ->orWhere('bed', 'like', '%' . $search . '%')
                        ->orWhere('occupant', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('hall')
            ->orderBy('block')
            ->orderBy('room')
            ->orderBy('bed');

        return $query;
    }

    public function online2(Request $request)
    {
        if (!$this->canManageObs()) {
            return redirect('/');
        }

        $lookup = $this->obsBaseQuery();
        $data['halls'] = (clone $lookup)->select('hall')->distinct()->orderBy('hall')->pluck('hall');
        $data['blocks'] = (clone $lookup)->select('block')->whereNotNull('block')->where('block', '<>', '')->distinct()->orderBy('block')->pluck('block');
        $data['rooms'] = (clone $lookup)->select('room')->whereNotNull('room')->distinct()->orderBy('room')->pluck('room');
        $data['beds'] = (clone $lookup)->select('bed')->whereNotNull('bed')->distinct()->orderBy('bed')->pluck('bed');
        $data['page'] = 'online bed space2 modern';

        return view('main', $data);
    }

    public function online2Data(Request $request)
    {
        if (!$this->canManageObs()) {
            return response()->json(['message' => 'You are not allowed to manage online bed spaces.'], 403);
        }

        $perPage = min(max((int) $request->input('per_page', 50), 10), 100);
        $query = $this->obsFilteredQuery($request);
        $paginator = $query->paginate($perPage);

        $rows = collect($paginator->items())->map(function ($row) {
            $row->status_label = (int) $row->status === 1 ? 'Occupied' : 'Available';
            $row->flag_label = (int) ($row->flag ?? 0) === 1 ? 'Flagged' : 'Unflagged';
            $row->payment_label = 'Online';
            return $row;
        })->values();

        $statsQuery = $this->obsFilteredQuery($request);
        $stats = [
            'total' => (clone $statsQuery)->reorder()->count(),
            'available' => (clone $statsQuery)->reorder()->where('status', 0)->count(),
            'occupied' => (clone $statsQuery)->reorder()->where('status', 1)->count(),
            'flagged' => (clone $statsQuery)->reorder()->where('flag', 1)->count(),
        ];

        return response()->json([
            'data' => $rows,
            'stats' => $stats,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }

    protected function updateObsFlags(Request $request, int $flag): \Illuminate\Http\JsonResponse
    {
        if (!$this->canManageObs()) {
            return response()->json(['message' => 'You are not allowed to manage online bed spaces.'], 403);
        }

        $ids = collect($request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty() || $ids->count() > 500) {
            return response()->json(['message' => 'Select between 1 and 500 bed spaces.'], 422);
        }

        $updated = DB::transaction(function () use ($ids, $flag) {
            return $this->obsBaseQuery()
                ->whereIn('id', $ids->all())
                ->update(['flag' => $flag]);
        });

        return response()->json([
            'message' => $flag === 1 ? 'Selected bed spaces flagged.' : 'Selected bed spaces unflagged.',
            'updated' => $updated,
        ]);
    }

    public function online2Flag(Request $request)
    {
        return $this->updateObsFlags($request, 1);
    }

    public function online2Unflag(Request $request)
    {
        return $this->updateObsFlags($request, 0);
    }

    public function manageHostel(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        //
        //$data['batch'] = DB::table('hostel_pin')->select('batch','flag','id')->distinct()->where(['flag' => 1])->orderBy('id', 'desc')->get();
        $data['hall'] = DB::table('hostel')->select('hall')->where(['flag' => 0])->groupBy('hall')->orderBy('hall', 'asc')->get();
        $data['hall2'] = DB::table('hostel')->select('hall')->where(['flag' => 0])->groupBy('hall')->orderBy('hall', 'asc')->get();
        $data['hall3'] = DB::table('hostel')->select('hall')->where(['flag' => 0])->groupBy('hall')->orderBy('hall', 'asc')->get();
        $data['block'] = DB::table('hostel')->select('block')->where(['flag' => 0])->groupBy('block')->orderBy('block', 'asc')->get();
        $data['page'] = 'manage hostel';
        return view('main', $data);
    }

    public function createHostel(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $session  = '2022/2023';
        $hall = strtoupper($request->hall);
        $gender = strtoupper($request->gender);
        $b_name = strtoupper($request->b_name);
        $b_number = strtoupper($request->b_number);
        $room = strtoupper($request->room);
        $r_r = strtoupper($request->r_r);
        $bed = strtoupper($request->bed);
        $b_r_1 = strtoupper($request->b_r_1);
        $b_r_2 = strtoupper($request->b_r_2);
        $category = strtoupper($request->category);
        $requestedBedType = $request->input('assignment_type');
        $forcedBedType = in_array((string) $requestedBedType, ['0', '1', '2', '3', '4', '5', '6'], true)
            ? (int) $requestedBedType
            : null;
        $date = date('h:i:s d/m/y');
        $num_f = 0;
        $num_r_no = $request->room_start;
        $num_r = $num_r_no;
        $num_b_no = $request->bed_start;
        $num_b = $num_b_no;
        $block = '';
        $r_type = '0';
        $b_type = '0';
        while ($num_f < $b_number) {
            $num_r = $num_r_no;
            $num_f++;
            while ($num_r <= $room) {
                $num_b = $num_b_no;
                while ($num_b <= $bed) {
                    if (($request->block_numbering) == 'no') {
                        $block = $b_name;
                    } elseif (($request->block_numbering) == 'yes') {
                        $block = $b_name . '' . $num_f;
                    }
                    if ($r_r == 'ALL') {
                        $r_type = '1';
                        $b_type = '1';
                    } else {
                        if ($num_r == $r_r || $num_b == $b_r_1  || $num_b == $b_r_2) {
                            if ($num_r == $r_r) {
                                $r_type = '1';
                                $b_type = '1';
                            }
                            if ($num_b == $b_r_1  || $num_b == $b_r_2) {
                                $b_type = '1';
                            }
                        } else {
                            $r_type = '0';
                            $b_type = '0';
                        }
                    }
                    // A selected student group takes precedence over the
                    // legacy room/bed reserve calculation. Leaving this blank
                    // preserves the existing creation behaviour.
                    if ($forcedBedType !== null) {
                        $b_type = (string) $forcedBedType;
                    }
                    $check = DB::table('hostel')->where(['hall' => $hall, 'block' => $block, 'room' => $num_r, 'bed' => $num_b])->first();
                    if ($check) {
                        return redirect()->back()->with('error', 'Bed Space Already Exist!!!');
                    } else {
                        $id = DB::table('hostel')->insertGetId([
                            'hall' => $hall,
                            'block' => $block,
                            'room' => $num_r,
                            'bed' => $num_b,
                            'room_type' => $r_type,
                            'bed_type' => $b_type,
                            'gender' => $gender,
                            'category' => $category,
                            'session' => $session,
                            'status' => '0',
                            'flag' => '0',
                            'amount' => $request->hostel_amount
                        ]);
                    }

                    $num_b++;
                }
                $num_r++;
            }
        }
        return redirect()->back()->with('success', 'Successfully Added!!!');
    }

    public function changeHall(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        DB::table('hostel')->where(['hall' => $request->hall])->update([
            'hall' => strtoupper($request->newHall)
        ]);
        DB::table('hostel')->where(['block' => $request->block])->update([
            'block' => strtoupper($request->newBlock)
        ]);
        return redirect()->back()->with('success', 'Successfully Changed');
    }

    public function deleteBed(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if (isset($request->hall) && isset($request->block) && isset($request->room) && isset($request->bed)) {
            DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room, 'bed' => $request->bed])->delete();
            return redirect()->back()->with('success', 'Done deleted by bed');
        } else if (isset($request->hall) && isset($request->block) && isset($request->room)) {
            DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room])->delete();
            return redirect()->back()->with('success', 'Done deleted by room');
        } else if (isset($request->hall) && isset($request->block)) {
            DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block])->delete();
            return redirect()->back()->with('success', 'Done deleted by block');
        } else if (isset($request->hall)) {
            DB::table('hostel')->where(['hall' => $request->hall])->delete();
            return redirect()->back()->with('success', 'Done deleted by hall');
        } else {
            return redirect()->back()->with('error', 'Something Went Wrong...');
        }
    }

    public function changeBed(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $bedType = $request->bedType;
        // payment_method
        if($bedType == 'Online' || $bedType == 'Bank'){
            $columnToUpdate = 'payment_method';
        }elseif(in_array((string) $bedType, ['0', '1', '2', '3', '4', '5', '6'], true)){
            $columnToUpdate = 'bed_type';
        }else{
            return redirect()->back()->with('error', 'Something Went Wrong, with bed type');
        }
        if (isset($request->hall) && isset($request->block) && isset($request->room) && isset($request->bed)) {
            DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room, 'bed' => $request->bed])->update([
                $columnToUpdate => $bedType
            ]);
            return redirect()->back()->with('success', 'Done by bed');
        } else if (isset($request->hall) && isset($request->block) && isset($request->room)) {

            if (isset($request->b1)) {
                $b1 = $request->b1;
                $b2 = $request->b2;
                if ($b1 > $b2)
                    return redirect()->back()->with('error', 'Bed Range Error');
                DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room])->whereBetween('bed', [$b1, $b2])->update([
                    $columnToUpdate => $bedType,
                ]);
            } else {
                DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block, 'room' => $request->room])->update([
                    $columnToUpdate => $bedType,
                ]);
            }

            return redirect()->back()->with('success', 'Done by room');
        } else if (isset($request->hall) && isset($request->block)) {
            if (!isset($request->r1))
                return redirect()->back()->with('error', 'You Must Select Room Range');
            $r1 = $request->r1;
            $r2 = $request->r2;
            if ($r1 > $r2)
                return redirect()->back()->with('error', 'Room Range Error');

            if (isset($request->b1)) {
                $b1 = $request->b1;
                $b2 = $request->b2;
                if ($b1 > $b2)
                    return redirect()->back()->with('error', 'Bed Range Error');
                DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block])->whereBetween('room', [$r1, $r2])->whereBetween('bed', [$b1, $b2])->update([
                    $columnToUpdate => $bedType,
                ]);
            } else {
                if($bedType == 'Online' || $bedType == 'Bank'){
                    DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block])->whereBetween('room', [$r1, $r2])->update([
                        'payment_method' => $bedType
                    ]);
                }else{
                    DB::table('hostel')->where(['hall' => $request->hall, 'block' => $request->block])->whereBetween('room', [$r1, $r2])->update([
                        $columnToUpdate => $bedType,
                        'room_type' => $bedType
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Done by Block');
        } else if (isset($request->hall)) {
            if (!isset($request->r1))
                return redirect()->back()->with('error', 'You Must Select Room Range');
            $r1 = $request->r1;
            $r2 = $request->r2;
            if ($r1 > $r2)
                return redirect()->back()->with('error', 'Room Range Error');

            if (isset($request->b1)) {
                $b1 = $request->b1;
                $b2 = $request->b2;
                if ($b1 > $b2)
                    return redirect()->back()->with('error', 'Bed Range Error');
                DB::table('hostel')->where(['hall' => $request->hall])->whereBetween('room', [$r1, $r2])->whereBetween('bed', [$b1, $b2])->update([
                    $columnToUpdate => $bedType,
                ]);
            } else {
                DB::table('hostel')->where(['hall' => $request->hall])->whereBetween('room', [$r1, $r2])->update([
                    $columnToUpdate => $bedType,
                ]);
            }

            return redirect()->back()->with('success', 'Done by Hall');
        } else {
            return redirect()->back()->with('error', 'Something Went Wrong...');
        }
    }

    public function assignBed(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $username = trim((string) $request->input('username'));
        $bedId = (int) $request->input('id');
        $existingAllocations = Hostel::where('occupant', $username)
            ->orderBy('hall')
            ->orderBy('block')
            ->orderBy('room')
            ->orderBy('bed')
            ->get();
        $existing = $existingAllocations->first();
        $confirmation = session('hostel_assignment_confirmation');
        $hasConfirmation = $request->boolean('confirm_multiple')
            && is_array($confirmation)
            && !empty($confirmation['token'])
            && hash_equals((string) $confirmation['token'], (string) $request->input('confirmation_token'))
            && (string) ($confirmation['username'] ?? '') === $username
            && (int) ($confirmation['bed_id'] ?? 0) === $bedId
            && (int) ($confirmation['expires_at'] ?? 0) >= now()->timestamp;

        // A duplicate allocation requires an explicit second confirmation.
        // The check is repeated below before the write, so the warning cannot
        // be bypassed by replaying an old form or by a concurrent request.
        if ($existing && !$hasConfirmation) {
            $token = Str::random(40);
            session()->put('hostel_assignment_confirmation', [
                'token' => $token,
                'username' => $username,
                'bed_id' => $bedId,
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]);
            return redirect()->back()->with('assignment_warning', [
                'username' => $username,
                'bed_id' => $bedId,
                'token' => $token,
                'hall' => $existing->hall,
                'block' => $existing->block,
                'room' => $existing->room,
                'bed' => $existing->bed,
                'allocations' => $existingAllocations->map(fn ($allocation) => [
                    'hall' => $allocation->hall,
                    'block' => $allocation->block,
                    'room' => $allocation->room,
                    'bed' => $allocation->bed,
                ])->values()->all(),
            ]);
        }

        $genderH = Hostel::where('id', $bedId)->first();
        if (!$genderH) {
            return redirect()->back()->with('error', 'The selected bed space could not be found. Please refresh and try again.');
        }

        $genderS = User::where('username', $username)->first();
        if ($genderS && $genderH->gender != $genderS->gender) {
            return redirect()->back()->with('error', 'The student’s gender does not match this bed space.');
        }

        // Only claim a genuinely available bed. This prevents a second admin
        // from overwriting an occupant while the confirmation dialog is open.
        $updated = DB::table('hostel')
            ->where('id', $bedId)
            ->where('status', 0)
            ->update([
                'occupant' => $username,
                'status' => 1,
            ]);

        if ($updated !== 1) {
            return redirect()->back()->with('error', 'Sorry, this bed space has just been assigned. Please choose another available space.');
        }

        session()->forget('hostel_assignment_confirmation');

        return redirect()->back()->with('success', $existing
            ? 'The additional bed space was assigned successfully.'
            : 'Successfully assigned.');
    }

    public function revoke(Request $request)
    {
        if (!$this->canManageAbs()) {
            return redirect('/')->with('error', 'You are not authorised to manage hostel allocations.');
        }

        $id = (int) $request->input('id');
        if ($id < 1) {
            return redirect()->back()->with('error', 'The selected allocation is invalid.');
        }

        $changed = DB::transaction(function () use ($id) {
            $allocation = DB::table('hostel')->where('id', $id)->lockForUpdate()->first();
            if (!$allocation || trim((string) ($allocation->occupant ?? '')) === '') {
                return 0;
            }

            return DB::table('hostel')->where('id', $id)->update([
                'occupant' => '',
                'status' => 0,
                'hostel_payment' => 0,
                'bed_type' => 1,
            ]);
        });

        if ($changed !== 1) {
            return redirect()->back()->with('error', 'This allocation is no longer active or could not be revoked.');
        }

        return redirect()->back()->with('success', 'Allocation revoked. The payment flag was cleared and the bed returned to reserved inventory.');
    }

    public function bulkRevokePage(Request $request)
    {
        if (!$this->canManageAbs()) {
            return redirect('/');
        }

        $base = DB::table('hostel')
            ->where('status', 1)
            ->whereNotNull('occupant')
            ->where('occupant', '<>', '');

        $data['halls'] = (clone $base)->whereNotNull('hall')->where('hall', '<>', '')
            ->distinct()->orderBy('hall')->pluck('hall');
        $data['blocks'] = (clone $base)->whereNotNull('block')->where('block', '<>', '')
            ->distinct()->orderBy('block')->pluck('block');
        $data['rooms'] = (clone $base)->whereNotNull('room')->where('room', '<>', '')
            ->distinct()->orderBy('room')->pluck('room');
        $data['beds'] = (clone $base)->whereNotNull('bed')->where('bed', '<>', '')
            ->distinct()->orderBy('bed')->pluck('bed');
        $data['page'] = 'hostel bulk revoke';

        return view('main', $data);
    }

    public function bulkRevokeOptions(Request $request)
    {
        if (!$this->canManageAbs()) {
            return response()->json(['message' => 'You are not authorised to manage hostel allocations.'], 403);
        }

        $filters = $request->validate([
            'hall' => 'nullable|string|max:120',
            'block' => 'nullable|string|max:120',
            'room' => 'nullable|string|max:120',
        ]);
        $base = DB::table('hostel')->where('status', 1)->whereNotNull('occupant')->where('occupant', '<>', '');
        $scoped = function ($query, string $field) use ($filters) {
            foreach (['hall', 'block', 'room'] as $parent) {
                if ($parent === $field) break;
                $value = trim((string) ($filters[$parent] ?? ''));
                if ($value !== '' && $value !== 'all') $query->where($parent, $value);
            }
            return $query;
        };

        $values = function ($query, string $field) {
            return $query->whereNotNull($field)->where($field, '<>', '')
                ->distinct()->orderBy($field)->pluck($field)->values();
        };

        return response()->json([
            'halls' => $values($scoped(clone $base, 'hall'), 'hall'),
            'blocks' => $values($scoped(clone $base, 'block'), 'block'),
            'rooms' => $values($scoped(clone $base, 'room'), 'room'),
            'beds' => $values($scoped(clone $base, 'bed'), 'bed'),
        ]);
    }

    protected function bulkRevokeQuery(array $filters)
    {
        $query = DB::table('hostel')
            ->where('status', 1)
            ->whereNotNull('occupant')
            ->where('occupant', '<>', '');

        foreach (['hall', 'block', 'room', 'bed'] as $field) {
            $value = trim((string) ($filters[$field] ?? ''));
            if ($value !== '' && $value !== 'all') {
                $query->where($field, $value);
            }
        }

        if (($filters['payment_scope'] ?? 'unpaid') === 'unpaid') {
            $query->where(function ($q) {
                $q->whereNull('hostel_payment')->orWhere('hostel_payment', '<>', 1);
            });
        }

        return $query;
    }

    public function bulkRevokePreview(Request $request)
    {
        if (!$this->canManageAbs()) {
            return response()->json(['message' => 'You are not authorised to manage hostel allocations.'], 403);
        }

        $filters = $request->validate([
            'hall' => 'nullable|string|max:120',
            'block' => 'nullable|string|max:120',
            'room' => 'nullable|string|max:120',
            'bed' => 'nullable|string|max:120',
            'payment_scope' => 'required|in:unpaid,all',
        ]);

        $query = $this->bulkRevokeQuery($filters);
        $total = (clone $query)->count();
        $paid = (clone $query)->where('hostel_payment', 1)->count();

        return response()->json([
            'total' => $total,
            'paid' => $paid,
            'unpaid' => max(0, $total - $paid),
            'filters' => $filters,
        ]);
    }

    public function bulkRevokeProcess(Request $request)
    {
        if (!$this->canManageAbs()) {
            return response()->json(['message' => 'You are not authorised to manage hostel allocations.'], 403);
        }

        $filters = $request->validate([
            'hall' => 'nullable|string|max:120',
            'block' => 'nullable|string|max:120',
            'room' => 'nullable|string|max:120',
            'bed' => 'nullable|string|max:120',
            'payment_scope' => 'required|in:unpaid,all',
            'last_id' => 'nullable|integer|min:0',
            'batch_size' => 'nullable|integer|min:25|max:200',
        ]);

        $lastId = (int) ($filters['last_id'] ?? 0);
        $batchSize = (int) ($filters['batch_size'] ?? 100);
        $rows = $this->bulkRevokeQuery($filters)->where('id', '>', $lastId)
            ->orderBy('id')->limit($batchSize)->get([
                'id', 'hall', 'block', 'room', 'bed', 'occupant',
                'hostel_payment', 'payment_method',
            ]);

        if ($rows->isEmpty()) {
            return response()->json(['processed' => 0, 'last_id' => $lastId, 'done' => true]);
        }

        $ids = $rows->pluck('id')->all();
        $processed = DB::transaction(function () use ($ids) {
            return DB::table('hostel')->whereIn('id', $ids)
                ->where('status', 1)
                ->whereNotNull('occupant')
                ->where('occupant', '<>', '')
                ->update([
                    'occupant' => '',
                    'status' => 0,
                    'hostel_payment' => 0,
                    'bed_type' => 1,
                ]);
        });

        return response()->json([
            'processed' => (int) $processed,
            'last_id' => (int) $rows->last()->id,
            'done' => $rows->count() < $batchSize,
            'items' => $rows->map(function ($row) {
                return [
                    'id' => (int) $row->id,
                    'occupant' => (string) ($row->occupant ?? ''),
                    'hall' => (string) ($row->hall ?? ''),
                    'block' => (string) ($row->block ?? ''),
                    'room' => (string) ($row->room ?? ''),
                    'bed' => (string) ($row->bed ?? ''),
                    'previous_payment' => (int) $row->hostel_payment === 1 ? 'Confirmed' : 'Pending',
                    'payment_method' => (string) ($row->payment_method ?? ''),
                    'result' => 'Revoked',
                ];
            })->values(),
        ]);
    }

    public function hostelPayment(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        DB::table('hostel')->where(['id' => $request->id])->update([
            'hostel_payment' => $request->hostel_payment
        ]);
        return redirect()->back()->with('success', 'Done!!!');
    }

    public function assignBed2(Request $request)
    {
        if (!$this->canManageAbs()) {
            return redirect('/');
        }
        $student = Student::where('username', trim((string) $request->username))->first();
        if (!$student) {
            return redirect()->back()->with('error', 'No student was found with that ID number.');
        }
        $existing = $this->existingHostelBed(trim((string) $request->username), (int) $request->id);
        if ($existing) {
            $location = collect([$existing->hall, $existing->block, $existing->room, $existing->bed])->filter(fn ($value) => $value !== null && $value !== '')->implode(' · ');
            return redirect()->back()->with('error', 'This student already has a hostel bed (' . ($location ?: 'space #' . $existing->id) . '). Revoke that bed before assigning another one.');
        }
        DB::table('hostel')->where(['id' => $request->id, 'bed_type' => 0, 'flag' => 1, 'status' => 0])->update([
            'occupant' => $request->username,
            'status' => 1
        ]);
        return redirect()->back()->with('success', 'Successfully Assigned');
    }

    public function flag(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        DB::table('hostel')->where(['id' => $request->id])->update([
            'flag' => 1
        ]);
        return redirect()->back()->with('success', 'Done');
    }

    public function printPermit($id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Keep the legacy student URL restricted. Back-office users should use
        // the dedicated admin route below, which performs its own permission
        // and payment checks.
        if (session('accType') === 'Admin') {
            $hostel = DB::table('hostel')->where('id', $id)->first();
        } else {
            $hostel = DB::table('hostel')
                ->where('id', $id)
                ->where('occupant', session('id_number'))
                ->first();

            if (!$hostel) {
                return redirect()->back()->with('error', 'You can only download the permit assigned to your account.');
            }
        }

        if (!$hostel || empty($hostel->occupant)) {
            return redirect()->back()->with('error', 'This hostel reservation has no valid occupant or permit.');
        }

        // A permit is available only after this specific bed space has been
        // paid. Older allocations may have the payment recorded on the
        // invoice while the legacy hostel flag is still unset, so accept
        // either trusted payment marker.
        $paidInvoiceQuery = DB::table('invoices')
            ->where('description', 'HOSTEL-MAINTENANCE/FEES')
            ->whereRaw('LOWER(status) = ?', ['paid'])
            ->where('session', SystemSettingsController::getHostelFeesSession());

        $hasPaidInvoice = (clone $paidInvoiceQuery)
            ->where('hostel_id', $hostel->id)
            ->exists();

        // Older online hostel invoices were created before hostel_id was added.
        // Safely accept that legacy payment only when this student has exactly
        // one assigned space, so a payment can never unlock the wrong bed.
        if (!$hasPaidInvoice && session('accType') !== 'Admin') {
            $studentSpaces = DB::table('hostel')
                ->where('occupant', $hostel->occupant)
                ->count();
            if ($studentSpaces === 1) {
                $studentUserId = DB::table('students')
                    ->where('username', $hostel->occupant)
                    ->value('user_id');
                if ($studentUserId) {
                    $hasPaidInvoice = (clone $paidInvoiceQuery)
                        ->where('username', $studentUserId)
                        ->whereNull('hostel_id')
                        ->exists();
                }
            }
        }

        // Repair the legacy flag as soon as the verified permit is requested.
        // This keeps the student page and the permit authorization in sync.
        if ($hasPaidInvoice && (int) ($hostel->hostel_payment ?? 0) !== 1) {
            DB::table('hostel')->where('id', $hostel->id)->update(['hostel_payment' => 1]);
        }
        if ((int) ($hostel->hostel_payment ?? 0) !== 1 && !$hasPaidInvoice) {
            return redirect()->back()->with('error', 'The permit will be available after payment for this bed space is confirmed.');
        }

        $data['id'] = $id;
        return view('pdf/permit-photo', $data);
    }

    /**
     * Generate a hostel permit for an authorised back-office user.
     * This deliberately uses the same permit view as the student download
     * so both copies have identical content and formatting.
     */
    public function adminPrintPermit($id)
    {
        if (!session()->has('log') || !in_array(session('accType'), ['Admin', 'Staff'], true)) {
            return redirect('/')->with('error', 'You do not have permission to download hostel permits.');
        }

        $hostel = DB::table('hostel')
            ->where('id', $id)
            ->where('status', 1)
            ->first();
        if (!$hostel || empty($hostel->occupant)) {
            return redirect()->back()->with('error', 'A permit is available only after the hostel payment has been recorded.');
        }

        if ((int) ($hostel->hostel_payment ?? 0) !== 1) {
            $linkedPaid = DB::table('invoices')
                ->where('hostel_id', $hostel->id)
                ->where('description', 'HOSTEL-MAINTENANCE/FEES')
                ->whereRaw('LOWER(status) = ?', ['paid'])
                ->where('session', SystemSettingsController::getHostelFeesSession())
                ->exists();
            if ($linkedPaid) {
                DB::table('hostel')->where('id', $hostel->id)->update(['hostel_payment' => 1]);
                $hostel->hostel_payment = 1;
            }
        }
        if ((int) ($hostel->hostel_payment ?? 0) !== 1) {
            return redirect()->back()->with('error', 'A permit is available only after the hostel payment has been recorded.');
        }

        $permitStudent = null;
        $occupant = strtoupper(trim((string) $hostel->occupant));
        $isPgOccupant = in_array((int) $hostel->bed_type, [4, 5, 6], true) || str_starts_with($occupant, 'PGA/');
        $isSbrsOccupant = (int) $hostel->bed_type === 3 || str_starts_with($occupant, 'SBRS/');

        if ($isPgOccupant || $isSbrsOccupant) {
            $permitStudent = $isPgOccupant
                ? $this->lookupExternalPermitProfile('pg', (string) $hostel->occupant)
                : $this->lookupExternalPermitProfile('sbrs', (string) $hostel->occupant);
            if (!$permitStudent) {
                $school = $isPgOccupant ? 'PG' : 'SBRS';
                return redirect()->back()->with('error', "The {$school} student record could not be found. Confirm that the registration number is correct and try again.");
            }
        } elseif (!Student::where('username', $hostel->occupant)->exists()) {
            return redirect()->back()->with('error', 'The occupant record could not be found.');
        }

        return view('pdf/permit-photo', [
            'id' => $hostel->id,
            'permitStudent' => $permitStudent,
            'permitSchool' => $isPgOccupant ? 'PG' : ($isSbrsOccupant ? 'SBRS' : 'UG'),
        ]);
    }

    /**
     * Resolve an SBRS occupant for the shared UG permit template. SBRS
     * students intentionally do not exist in the UG students table, so the
     * old UG-only lookup incorrectly rejected their paid allocations.
     */
    public function lookupExternalPermitProfile(string $school, string $registrationNumber): ?array
    {
        $isPg = strtolower($school) === 'pg';
        $baseUrl = rtrim((string) ($isPg
            ? config('app.pg_profile_api_url', env('PG_PROFILE_API_URL', 'https://pg.umstad.online/internal/hostel/student'))
            : config('app.sbrs_profile_api_url', env('SBRS_PROFILE_API_URL', 'https://sbrs.umstad.online/internal/hostel/student'))), '/');
        $apiKey = (string) ($isPg
            ? config('app.pg_profile_api_key', env('PG_PROFILE_API_KEY', env('HOSTEL_API_KEY')))
            : config('app.sbrs_profile_api_key', env('SBRS_PROFILE_API_KEY', env('HOSTEL_API_KEY'))));

        if ($baseUrl === '' || $apiKey === '') {
            return null;
        }

        try {
            $query = $isPg
                ? ['registration_number' => trim($registrationNumber)]
                : ['registration' => trim($registrationNumber)];
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(10)->get($baseUrl, $query);

            if (!$response->successful()) {
                return null;
            }

            $profile = $response->json('data');
            return is_array($profile) && trim((string) ($profile['name'] ?? '')) !== ''
                ? $profile
                : null;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    public function uploadPin(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $batch = $request->batch;

            // Load the uploaded file using Maatwebsite/Excel
            $import = new PinImport($batch);
            Excel::import($import, $file);

            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect()->back()->with('success', 'File imported successfully.');
        }
        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }
}
