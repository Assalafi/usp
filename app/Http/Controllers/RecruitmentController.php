<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Dompdf\Dompdf;
use Dompdf\Options;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Facades\Session;
use App\Support\PortalPermission;
use Excel;

class RecruitmentController extends Controller
{
    public function __construct(Request $req)
    {
        // Module Data
        $contents = $req->segment(1);
        $this->page = $contents;
        $this->table = str_replace(' ', '_', $this->page);
        $this->title = strtoupper($this->page);
    }

    /**
     * Get the current user's recruitment access record.
     */
    private function getAccess()
    {
        $username = strtoupper(trim((string) session('username')));
        if ($username === '') {
            return null;
        }

        $access = DB::table('recruitment_access')
            ->whereRaw('LOWER(TRIM(username)) = ?', [strtolower($username)])
            ->first();

        if ($access) {
            return $access;
        }

        // Page assignments are the primary portal permission. The optional
        // recruitment_access row only adds scope and export/CV switches.
        // Without this fallback, a staff member assigned Recruitment in Rolls
        // is redirected simply because a legacy access row was not seeded.
        if (session('accType') === 'Admin' || PortalPermission::hasPageAccess('/recruitment')) {
            return (object) [
                'username' => $username,
                'name' => session('name', $username),
                'can_access' => 1,
                'can_export' => PortalPermission::allows('/recruitment', 'export') ? 1 : 0,
                'can_view_cv' => PortalPermission::allows('/recruitment', 'download') ? 1 : 0,
                'departments' => '[]',
                'posts' => '[]',
            ];
        }

        return null;
    }

    /**
     * Merge the user's assigned department/post restrictions into the API query params.
     * The user's own selection is intersected with their assigned scope so they can
     * narrow results within their allowed departments/posts but never see outside them.
     */
    private function applyAccessRestrictions($queryParams, $access)
    {
        if (!$access) {
            return $queryParams;
        }

        $assignedDepts = json_decode($access->departments ?? '[]', true) ?: [];
        $assignedPosts = json_decode($access->posts ?? '[]', true) ?: [];

        if (!empty($assignedDepts)) {
            $selected = $queryParams['department'] ?? null;
            if (!empty($selected)) {
                $selectedArr = is_array($selected) ? $selected : [$selected];
                $queryParams['department'] = array_values(array_intersect($selectedArr, $assignedDepts));
                if (empty($queryParams['department'])) {
                    $queryParams['department'] = ['__none__'];
                }
            } else {
                $queryParams['department'] = $assignedDepts;
            }
        }

        if (!empty($assignedPosts)) {
            $selected = $queryParams['post'] ?? null;
            if (!empty($selected)) {
                $selectedArr = is_array($selected) ? $selected : [$selected];
                $queryParams['post'] = array_values(array_intersect($selectedArr, $assignedPosts));
                if (empty($queryParams['post'])) {
                    $queryParams['post'] = ['__none__'];
                }
            } else {
                $queryParams['post'] = $assignedPosts;
            }
        }

        return $queryParams;
    }

    /**
     * Check whether an applicant's job falls within the user's assigned departments/posts.
     */
    private function canViewApplicant($application, $access)
    {
        if (!$access) {
            return false;
        }

        $departments = json_decode($access->departments ?? '[]', true) ?: [];
        $posts = json_decode($access->posts ?? '[]', true) ?: [];

        $dept = $application['job']['department_name'] ?? null;
        $post = $application['job']['title'] ?? null;

        if (!empty($departments) && !in_array($dept, $departments)) {
            return false;
        }
        if (!empty($posts) && !in_array($post, $posts)) {
            return false;
        }

        return true;
    }

    /**
     * Display the recruitment page with applicants data
     */
    public function index(Request $request)
    {
        // Check if user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        $access = $this->getAccess();

        // Admins always have access; other users must be granted access
        if (session('accType') != 'Admin' && (!$access || !$access->can_access)) {
            return redirect('/dash')->with('error', 'You do not have access to the recruitment page.');
        }

        $data['page'] = $this->page;
        $data['title'] = $this->title;
        $data['canExport'] = session('accType') == 'Admin' || ($access && $access->can_export);
        $data['canViewCv'] = session('accType') == 'Admin' || ($access && $access->can_view_cv);
        $data['filters'] = [
            'search' => '', 'status' => '', 'department' => '', 'post' => '',
            'state' => '', 'lga' => '', 'gender' => '', 'staff_type' => ''
        ];

        // Pass access restrictions for non-admin users (limit filter options to assigned scope)
        $data['assignedDepartments'] = session('accType') == 'Admin' ? [] : (json_decode($access->departments ?? '[]', true) ?: []);
        $data['assignedPosts'] = session('accType') == 'Admin' ? [] : (json_decode($access->posts ?? '[]', true) ?: []);

        // Render the workspace immediately. Counts and applicant records load
        // independently with the same scoped data endpoint.
        $data['canManageRecruitment'] = session('accType') === 'Admin'
            || PortalPermission::allows('/recruitment/management', 'view');

        return view('main', $data);
    }

    /**
     * Get data for server-side DataTables
     */
    public function data(Request $request)
    {
        $draw = intval($request->input('draw', 1));
        $emptyResponse = ['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []];

        // Check if user is logged in
        if (!session()->has('log')) {
            return response()->json($emptyResponse + ['error' => 'Your session has expired. Please sign in again.'], 401);
        }

        $access = $this->getAccess();
        if (session('accType') != 'Admin' && (!$access || !$access->can_access)) {
            return response()->json($emptyResponse + ['error' => 'You do not have access to these applications.'], 403);
        }

        // API configuration
        $apiUrl = 'https://employee.umstad.online/api/applicants';
        $apiKey = config('app.recruitment_api_key', env('RECRUITMENT_API_KEY'));

        if (!$apiKey) {
            return response()->json($emptyResponse + ['error' => 'Recruitment records are temporarily unavailable.'], 503);
        }

        try {
            // DataTables sends start (offset) and length (per page)
            $start = max(0, intval($request->input('start', 0)));
            $length = intval($request->input('length', 100));
            $length = max(1, min(200, $length));
            $page = ($length > 0) ? floor($start / $length) + 1 : 1;

            // Build query parameters for API
            $queryParams = ['page' => $page, 'per_page' => $length];

            // Add filter parameters (only non-empty)
            $filterFields = ['search', 'status', 'department', 'post', 'state', 'lga', 'gender', 'staff_type'];
            foreach ($filterFields as $field) {
                $val = $request->input($field, '');
                if ($val !== '') {
                    $queryParams[$field] = $val;
                }
            }

            // Apply access restrictions (assigned departments/posts)
            if (session('accType') != 'Admin') {
                $queryParams = $this->applyAccessRestrictions($queryParams, $access);
            }

            // Make API request with filters
            $queryParams['api_key'] = $apiKey;
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
                'Accept' => 'application/json',
            ])->withoutVerifying()->timeout(30)->get($apiUrl, $queryParams);

            if (!$response->successful()) {
                \Log::error('Recruitment data API failed: ' . $response->status());
                return response()->json($emptyResponse + ['error' => 'Applications could not be loaded. Please try again.'], 502);
            }

            $responseData = $response->json();
            if (!($responseData['success'] ?? false)) {
                return response()->json($emptyResponse + ['error' => 'Applications could not be loaded. Please try again.'], 502);
            }

            $applications = $responseData['data']['applications'] ?? [];
            $totalCount = $responseData['data']['total_count'] ?? 0;

            if ($request->boolean('count_only')) {
                return response()->json(['count' => (int) $totalCount]);
            }

            $canViewCv = session('accType') == 'Admin' || ($access && $access->can_view_cv);

            // Format data for DataTables
            $data = [];
            $rowNum = $start;

            foreach ($applications as $application) {
                $rowNum++;
                $job = $application['job'] ?? null;
                $status = $application['status'] ?? '';
                $applicantId = $application['applicant_id'] ?? '';
                $statusColors = [
                    'DRAFT' => 'badge-warning', 'NEW' => 'badge-primary', 'SCREENING' => 'badge-info',
                    'SHORTLISTED' => 'badge-success', 'INTERVIEW_SCHEDULED' => 'badge-purple',
                    'INTERVIEWING' => 'badge-purple', 'INTERVIEW_COMPLETED' => 'badge-indigo',
                    'OFFER_PENDING' => 'badge-warning', 'OFFER_SENT' => 'badge-success',
                    'OFFER_ACCEPTED' => 'badge-success', 'OFFER_DECLINED' => 'badge-secondary',
                    'HIRED' => 'badge-success', 'REJECTED' => 'badge-danger', 'WITHDRAWN' => 'badge-secondary',
                ];

                $statusLabel = ucfirst(strtolower(str_replace('_', ' ', $status ?: 'Unknown')));
                if ($status === 'NEW') {
                    $statusLabel = 'Submitted';
                } elseif ($status === 'DRAFT' && isset($application['current_step'])) {
                    $statusLabel = 'Draft · Step ' . ((int) $application['current_step'] + 1);
                }
                $statusBadge = '<span class="ra-status ' . ($statusColors[$status] ?? 'badge-secondary') . '">' . e($statusLabel) . '</span>';

                $firstName = $application['personal']['first_name'] ?? '';
                $lastName = $application['personal']['last_name'] ?? '';
                $appNumber = $application['application_number'] ?? 'N/A';
                $phone = $application['contact']['contact_phone'] ?? 'N/A';
                $email = $application['contact']['contact_email'] ?? 'N/A';
                $jobTitle = $job['title'] ?? 'Not Specified';
                $deptName = $job['department_name'] ?? 'N/A';
                $stateOrigin = $application['personal']['state_of_origin'] ?? 'N/A';
                $lga = $application['personal']['local_govt_of_origin'] ?? '';
                $gender = $application['personal']['gender'] ?? 'N/A';

                $safeId = rawurlencode((string) $applicantId);
                $actions = '<div class="ra-row-actions">';
                $actions .= '<a href="/recruitment/' . $safeId . '" class="ra-button ra-secondary" title="View application"><i class="fas fa-eye" aria-hidden="true"></i> View</a>';
                if ($canViewCv) {
                    if ($status !== 'DRAFT') {
                        $actions .= '<a href="/recruitment/download-cv/' . $safeId . '" class="ra-button ra-secondary" title="Download CV" target="_blank" rel="noopener"><i class="fas fa-file-pdf" aria-hidden="true"></i> CV</a>';
                    } else {
                        $actions .= '<button type="button" class="ra-button ra-secondary" title="CV not available for drafts" disabled><i class="fas fa-file-pdf" aria-hidden="true"></i> CV</button>';
                    }
                }
                $actions .= '</div>';

                $data[] = [
                    'row_number' => $rowNum,
                    'applicant' => '<strong>' . e(trim($firstName . ' ' . ($application['personal']['middle_name'] ?? '') . ' ' . $lastName) ?: 'Name not provided') . '</strong><br><small class="text-muted">' . e($appNumber) . '</small>',
                    'contact' => '<small>' . e($phone) . '</small><br><small class="text-muted">' . e($email) . '</small>',
                    'position' => '<strong>' . e($jobTitle) . '</strong><br><small class="text-muted">' . e($deptName) . '</small>',
                    'location' => '<small>' . e($stateOrigin) . '</small>' . ($lga ? '<br><small class="text-muted">' . e($lga) . '</small>' : ''),
                    'gender' => '<small>' . e($gender) . '</small>',
                    'status' => $statusBadge,
                    'actions' => $actions
                ];
            }

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $totalCount,
                'recordsFiltered' => $totalCount,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            \Log::error('Recruitment data error: ' . $e->getMessage());
            return response()->json($emptyResponse + ['error' => 'Applications could not be loaded. Please try again.'], 502);
        }
    }

    /**
     * Get specific applicant details
     */
    public function show(Request $request, $id)
    {
        // Check if user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        $access = $this->getAccess();
        if (session('accType') != 'Admin' && (!$access || !$access->can_access)) {
            return redirect('/dash')->with('error', 'You do not have access to the recruitment page.');
        }

        // API configuration
        $apiUrl = "https://employee.umstad.online/api/applicants/{$id}";
        $apiKey = config('app.recruitment_api_key', env('RECRUITMENT_API_KEY'));

        $data['page'] = 'recruitment show';
        $data['title'] = 'RECRUITMENT DETAILS';
        $data['applicant_id'] = $id;

        if (!$apiKey) {
            $data['error'] = 'API key not configured';
            return view('main', $data);
        }

        try {
            // Make API request (disable SSL verification for local development)
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withoutVerifying()->get($apiUrl, ['api_key' => $apiKey]);

            if ($response->successful()) {
                $responseData = $response->json();
                
                if ($responseData['success']) {
                    $applicant = $responseData['data'];

                    // Enforce department/post restrictions for non-admin users
                    if (session('accType') != 'Admin' && $access) {
                        $application = $applicant['applications'][0] ?? null;
                        if (!$application || !$this->canViewApplicant($application, $access)) {
                            return redirect('/recruitment')->with('error', 'This applicant is not within your assigned departments or posts.');
                        }
                    }

                    $data['applicant'] = $applicant;
                } else {
                    $data['error'] = $responseData['message'] ?? 'Applicant not found';
                }
            } else {
                $errorMessage = 'API request failed';
                if ($response->status() === 401) {
                    $errorMessage = 'Unauthorized - Invalid API Key';
                } elseif ($response->status() === 404) {
                    $errorMessage = 'Applicant not found';
                } elseif ($response->status() >= 500) {
                    $errorMessage = 'Server error - Please try again later';
                }
                
                $data['error'] = $errorMessage;
            }
        } catch (\Exception $e) {
            $data['error'] = 'Connection error: ' . $e->getMessage();
        }

        return view('main', $data);
    }

    /** Allow only portal administrators to update an application's recruitment stage. */
    public function updateApplicationStatus(Request $request, $id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        abort_unless(session('accType') === 'Admin', 403, 'Only an administrator can change an application status.');

        $validated = $request->validate([
            'status' => 'required|in:DRAFT,NEW,SCREENING,SHORTLISTED,INTERVIEW_SCHEDULED,INTERVIEWING,INTERVIEW_COMPLETED,OFFER_PENDING,OFFER_SENT,OFFER_ACCEPTED,OFFER_DECLINED,HIRED,REJECTED,WITHDRAWN',
            'applicant_id' => 'required|uuid',
        ]);

        $apiKey = config('app.recruitment_api_key', env('RECRUITMENT_API_KEY'));
        if (!$apiKey) {
            return back()->with('error', 'Recruitment status updates are temporarily unavailable. Please try again later.');
        }

        try {
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(30)->put("https://employee.umstad.online/api/management/applications/{$id}/status", [
                'status' => $validated['status'],
            ]);

            if (!$response->successful() || !$response->json('success')) {
                \Log::warning('Recruitment status update was not accepted by the management API', [
                    'application_id' => $id,
                    'http_status' => $response->status(),
                ]);
                return redirect('/recruitment/' . $validated['applicant_id'])
                    ->with('error', 'The application status could not be updated. Please refresh and try again.');
            }
        } catch (\Throwable $exception) {
            \Log::error('Recruitment status update request failed', [
                'application_id' => $id,
                'exception' => get_class($exception),
            ]);
            return redirect('/recruitment/' . $validated['applicant_id'])
                ->with('error', 'The application status could not be updated right now. Please try again shortly.');
        }

        $apiMessage = trim((string) $response->json('message', ''));
        $isNoChange = str_contains(strtolower($apiMessage), 'already at this status');
        return redirect('/recruitment/' . $validated['applicant_id'])
            ->with($isNoChange ? 'info' : 'success', $apiMessage !== '' ? $apiMessage : 'Application status updated successfully.');
    }

    /**
     * Download file from recruitment API
     */
    public function downloadFile(Request $request, $filePath)
    {
        // Check if user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Construct file URL
        $fileUrl = "https://employee.umstad.online/storage/" . $filePath;

        try {
            // Stream the file
            return response()->stream(function () use ($fileUrl) {
                readfile($fileUrl);
            }, 200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . basename($filePath) . '"',
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to download file: ' . $e->getMessage());
        }
    }

    /**
     * Export applicants to PDF
     */
    public function exportPdf(Request $request)
    {
        // Check if user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        $access = $this->getAccess();
        if (session('accType') != 'Admin' && (!$access || !$access->can_access || !$access->can_export)) {
            return back()->with('error', 'You do not have permission to export recruitment data.');
        }

        // Get filtered applications (flat list)
        $applications = $this->getFilteredApplicants($request);
        
        // Prepare data for export
        $exportData = [];
        $serialNumber = 1;
        
        foreach ($applications as $application) {
            $honours = collect($application['honours'] ?? [])->pluck('content')->filter()->implode(', ');
            $exportData[] = [
                'sno' => $serialNumber++,
                'name' => ($application['personal']['first_name'] ?? '') . ' ' . 
                         ($application['personal']['middle_name'] ?? '') . ' ' . 
                         ($application['personal']['last_name'] ?? ''),
                'gender' => $application['personal']['gender'] ?? 'N/A',
                'date_of_birth' => !empty($application['personal']['date_of_birth']) ? 
                                 date('d/m/Y', strtotime($application['personal']['date_of_birth'])) : 'N/A',
                'state' => $application['personal']['state_of_origin'] ?? 'N/A',
                'lga' => $application['personal']['local_govt_of_origin'] ?? 'N/A',
                'qualification' => $this->getHighestQualification($application['education'] ?? []),
                'class_of_degree' => $honours ?: 'N/A',
                'post_applied' => $application['job']['title'] ?? 'N/A',
                'department' => $application['job']['department_name'] ?? 'N/A',
                'gsm_no' => $application['contact']['contact_phone'] ?? $application['applicant_phone'] ?? 'N/A',
            ];
        }

        try {
            // Generate PDF using project's FPDF system
            $pdfContent = view('Admin.recruitment-pdf-fpdf', [
                'applicants' => $exportData,
                'filters' => $request->all()
            ])->render();
            
            // Evaluate the PDF content (it will output the PDF directly)
            eval('?>' . $pdfContent);
            exit;
            
        } catch (\Exception $e) {
            \Log::error('PDF Generation Error: ' . $e->getMessage());
            return back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Get applicants data from API
     */
    private function getApplicantsData()
    {
        try {
            $apiKey = config('app.recruitment_api_key');
            if (!$apiKey) {
                return [];
            }
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
            ])->get('https://employee.umstad.online/api/applicants', ['per_page' => 100, 'api_key' => $apiKey]);
            
            if ($response->successful()) {
                $data = $response->json();
                return $data['data']['applicants'] ?? [];
            }
            
            return [];
        } catch (\Exception $e) {
            \Log::error('API Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Download applicant CV with all documents
     */
    public function downloadCV($id)
    {
        // Check if user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        $access = $this->getAccess();
        if (session('accType') != 'Admin' && (!$access || !$access->can_access || !$access->can_view_cv)) {
            return back()->with('error', 'You do not have permission to view CVs.');
        }

        try {
            // Get applicant data using same approach as show method
            $apiUrl = "https://employee.umstad.online/api/applicants/{$id}";
            $apiKey = config('app.recruitment_api_key', env('RECRUITMENT_API_KEY'));

            if (!$apiKey) {
                return back()->with('error', 'API key not configured');
            }

            // Make API request
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withoutVerifying()->get($apiUrl, ['api_key' => $apiKey]);

            if (!$response->successful()) {
                $errorMessage = 'API request failed';
                if ($response->status() === 401) {
                    $errorMessage = 'Unauthorized - Invalid API Key';
                } elseif ($response->status() === 404) {
                    $errorMessage = 'Applicant not found';
                } elseif ($response->status() >= 500) {
                    $errorMessage = 'Server error - Please try again later';
                }
                return back()->with('error', $errorMessage);
            }

            $responseData = $response->json();
            
            if (!$responseData['success']) {
                return back()->with('error', $responseData['message'] ?? 'Applicant not found');
            }

            $applicant = $responseData['data'];

            // Get the first application
            $application = null;
            if (!empty($applicant['applications'])) {
                $application = $applicant['applications'][0];
            }

            if (!$application) {
                return back()->with('error', 'No application found for this applicant');
            }

            // Enforce department/post restrictions for non-admin users
            if (session('accType') != 'Admin' && $access && !$this->canViewApplicant($application, $access)) {
                return back()->with('error', 'This applicant is not within your assigned departments or posts.');
            }

            // Check if application is a draft - don't generate CV for incomplete applications
            if (($application['status'] ?? '') === 'DRAFT') {
                return back()->with('error', 'CV cannot be generated for draft applications. Please submit the application first.');
            }

            // Ensure basic data exists for CV generation
            if (empty($application['personal']['first_name']) || empty($application['personal']['last_name'])) {
                return back()->with('error', 'Incomplete applicant information. Cannot generate CV.');
            }

            // Setup temp directory
            $tempDir = storage_path('app/temp/documents');
            if (!is_dir($tempDir)) {
                @mkdir($tempDir, 0755, true);
            }
            $tempFiles = []; // track temp files for cleanup

            // ── Step 1: Download documents from API ──
            $apiBaseUrl = rtrim(config('app.api_url', 'https://employee.umstad.online'), '/');
            $downloadedDocs = [];

            if (!empty($application['documents'])) {
                foreach ($application['documents'] as $doc) {
                    if (empty($doc['file_path'])) continue;

                    $filePath = $doc['file_path'];
                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    $label = $doc['label'] ?? 'Document';

                    $urlsToTry = [
                        $apiBaseUrl . '/storage/' . $filePath,
                        $apiBaseUrl . '/' . $filePath,
                    ];

                    $fileContent = null;
                    foreach ($urlsToTry as $url) {
                        try {
                            $resp = Http::withoutVerifying()->timeout(15)->get($url);
                            if ($resp->successful() && strlen($resp->body()) > 100) {
                                $fileContent = $resp->body();
                                break;
                            }
                        } catch (\Exception $e) {
                            continue;
                        }
                    }

                    if ($fileContent) {
                        $tmpFile = $tempDir . '/' . uniqid('doc_') . '.' . $ext;
                        file_put_contents($tmpFile, $fileContent);
                        $tempFiles[] = $tmpFile;
                        $downloadedDocs[] = [
                            'label' => $label,
                            'ext' => $ext,
                            'path' => $tmpFile,
                            'content' => $fileContent,
                        ];
                    }
                }
            }

            // ── Step 2: Build CV HTML (embed images directly) ──
            $options = new Options();
            $options->set('chroot', public_path());
            $options->set('tempDir', sys_get_temp_dir());
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $html = view('Admin.recruitment-cv', [
                'applicant' => $applicant,
                'application' => $application
            ])->render();

            // Embed image documents into the HTML (insert before </body>)
            $imageDocs = [];
            foreach ($downloadedDocs as $ddoc) {
                if (in_array($ddoc['ext'], ['jpg', 'jpeg', 'png', 'gif', 'bmp'])) {
                    $mimeMap = ['jpg' => 'jpeg', 'jpeg' => 'jpeg', 'png' => 'png', 'gif' => 'gif', 'bmp' => 'bmp'];
                    $mime = $mimeMap[$ddoc['ext']] ?? $ddoc['ext'];
                    $b64 = base64_encode($ddoc['content']);
                    $imageDocs[] = '<div style="text-align:center;page-break-after:always;"><img src="data:image/' . $mime . ';base64,' . $b64 . '" style="max-width:100%;max-height:750px;" /></div>';
                }
            }
            if (!empty($imageDocs)) {
                // Force page break after footer so images start on fresh page
                $html = str_replace('class="footer"', 'class="footer" style="page-break-after:always;"', $html);
                // Remove page-break-after from last image to avoid trailing blank page
                $lastIdx = count($imageDocs) - 1;
                $imageDocs[$lastIdx] = str_replace('page-break-after:always;', '', $imageDocs[$lastIdx]);
                $imageHtml = implode('', $imageDocs);
                $html = str_replace('</body>', $imageHtml . '</body>', $html);
            }

            // ── Step 3: Render the CV to PDF via DomPDF ──
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $cvPdfContent = $dompdf->output();

            // Save CV PDF to temp file
            $cvTmpFile = $tempDir . '/' . uniqid('cv_') . '.pdf';
            file_put_contents($cvTmpFile, $cvPdfContent);
            $tempFiles[] = $cvTmpFile;

            // ── Step 4: Collect PDF documents to merge ──
            $pdfDocsToMerge = [];
            foreach ($downloadedDocs as $ddoc) {
                if ($ddoc['ext'] === 'pdf') {
                    $pdfDocsToMerge[] = $ddoc;
                }
            }

            // ── Step 5: Merge using FPDI if there are PDF documents ──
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
                        \Log::warning('Failed to merge PDF document: ' . $pdfDoc['label'] . ' - ' . $e->getMessage());
                    }
                }

                // Output merged PDF
                $mergedContent = $fpdi->Output('S');

                // Cleanup temp files
                foreach ($tempFiles as $f) {
                    @unlink($f);
                }

                // Generate filename
                $personal = $application['personal'] ?? [];
                $cleanFirstName = preg_replace('/[^A-Za-z0-9\-]/', '_', $personal['first_name'] ?? 'Applicant');
                $cleanLastName = preg_replace('/[^A-Za-z0-9\-]/', '_', $personal['last_name'] ?? '');
                $pdfName = sprintf('CV_%s_%s_%s.pdf', $cleanFirstName, $cleanLastName, date('Y-m-d_H-i-s'));
                $pdfName = str_replace('__', '_', $pdfName);

                return response($mergedContent, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $pdfName . '"',
                    'Content-Length' => strlen($mergedContent),
                ]);
            }

            // ── No PDF documents to merge — just return the CV ──
            // Cleanup temp files
            foreach ($tempFiles as $f) {
                @unlink($f);
            }

            $personal = $application['personal'] ?? [];
            $cleanFirstName = preg_replace('/[^A-Za-z0-9\-]/', '_', $personal['first_name'] ?? 'Applicant');
            $cleanLastName = preg_replace('/[^A-Za-z0-9\-]/', '_', $personal['last_name'] ?? '');
            $pdfName = sprintf('CV_%s_%s_%s.pdf', $cleanFirstName, $cleanLastName, date('Y-m-d_H-i-s'));
            $pdfName = str_replace('__', '_', $pdfName);

            return $dompdf->stream($pdfName, ['Attachment' => true]);
            
        } catch (\Exception $e) {
            \Log::error('CV Generation Error: ' . $e->getMessage());
            return back()->with('error', 'CV generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Export applicants to Excel (CSV format)
     */
    public function exportExcel(Request $request)
    {
        // Check if user is logged in
        if (!session()->has('log')) {
            return redirect('/');
        }

        $access = $this->getAccess();
        if (session('accType') != 'Admin' && (!$access || !$access->can_access || !$access->can_export)) {
            return back()->with('error', 'You do not have permission to export recruitment data.');
        }

        // Get filtered applications (flat list)
        $applications = $this->getFilteredApplicants($request);
        
        // Prepare data for export
        $exportData = [];
        $serialNumber = 1;
        
        foreach ($applications as $application) {
            $honours = collect($application['honours'] ?? [])->pluck('content')->filter()->implode(', ');
            $exportData[] = [
                'S/NO' => $serialNumber++,
                'NAME' => ($application['personal']['first_name'] ?? '') . ' ' . 
                        ($application['personal']['middle_name'] ?? '') . ' ' . 
                        ($application['personal']['last_name'] ?? ''),
                'GENDER' => $application['personal']['gender'] ?? 'N/A',
                'DATE OF BIRTH' => !empty($application['personal']['date_of_birth']) ? 
                                  date('d/m/Y', strtotime($application['personal']['date_of_birth'])) : 'N/A',
                'STATE' => $application['personal']['state_of_origin'] ?? 'N/A',
                'LGA' => $application['personal']['local_govt_of_origin'] ?? 'N/A',
                'QUALIFICATION' => $this->getHighestQualification($application['education'] ?? []),
                'CLASS OF DEGREE' => $honours ?: 'N/A',
                'POST APPLIED' => $application['job']['title'] ?? 'N/A',
                'DEPARTMENT' => $application['job']['department_name'] ?? 'N/A',
                'GSM NO' => $application['contact']['contact_phone'] ?? $application['applicant_phone'] ?? 'N/A',
            ];
        }

        // Generate filename with timestamp
        $filename = 'applicants_' . date('Y-m-d_H-i-s') . '.csv';
        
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
     * Get filtered applicants based on request parameters
     */
    private function getFilteredApplicants(Request $request)
    {
        // API configuration
        $apiUrl = 'https://employee.umstad.online/api/applicants';
        $apiKey = config('app.recruitment_api_key', env('RECRUITMENT_API_KEY'));

        try {
            // Build query params from export form
            $queryParams = ['per_page' => 10000, 'export' => 1]; // Fetch all with education for export
            if ($request->filled('search')) $queryParams['search'] = $request->input('search');
            if ($request->filled('status')) $queryParams['status'] = $request->input('status');
            if ($request->filled('department')) $queryParams['department'] = $request->input('department');
            if ($request->filled('post_applied')) $queryParams['post'] = $request->input('post_applied');
            if ($request->filled('state')) $queryParams['state'] = $request->input('state');
            if ($request->filled('lga')) $queryParams['lga'] = $request->input('lga');
            if ($request->filled('gender')) $queryParams['gender'] = $request->input('gender');
            if ($request->filled('staff_type')) $queryParams['staff_type'] = $request->input('staff_type');

            // Apply access restrictions (assigned departments/posts) for non-admin users
            $access = $this->getAccess();
            if (session('accType') != 'Admin') {
                $queryParams = $this->applyAccessRestrictions($queryParams, $access);
            }

            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
                'Accept' => 'application/json',
            ])->withoutVerifying()->timeout(60)->get($apiUrl, array_merge($queryParams, ['api_key' => $apiKey]));

            if ($response->successful()) {
                $responseData = $response->json();
                if ($responseData['success'] ?? false) {
                    $applications = $responseData['data']['applications'] ?? [];
                    if ((int) ($responseData['data']['total_count'] ?? count($applications)) > count($applications)) {
                        abort(422, 'Please narrow your filters before exporting this many applications.');
                    }
                    return $applications;
                }
            }
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Exception $e) {
            \Log::error('Export API error: ' . $e->getMessage());
        }

        abort(503, 'The recruitment report could not be prepared. Please try again.');
    }

    /**
     * Get highest qualification from education array
     */
    private function getHighestQualification($education)
    {
        if (empty($education)) {
            return 'N/A';
        }
        
        // Define qualification hierarchy (highest first)
        $qualificationOrder = [
            'PHD' => 1, 'DOCTORATE' => 1, 'PhD' => 1,
            'MASTERS' => 2, 'MSC' => 2, 'MBA' => 2, 'M.Sc' => 2,
            'BACHELOR' => 3, 'BSC' => 3, 'BA' => 3, 'B.Sc' => 3, 'B.Eng' => 3,
            'HND' => 4, 'HIGHER NATIONAL DIPLOMA' => 4,
            'DIPLOMA' => 5, 'OND' => 5, 'NCE' => 5,
            'WAEC' => 6, 'NECO' => 6, 'SSCE' => 6, 'O LEVEL' => 6
        ];
        
        $highestQualification = '';
        $highestRank = 999;
        
        foreach ($education as $edu) {
            $degree = strtoupper($edu['degree'] ?? '');
            
            foreach ($qualificationOrder as $qual => $rank) {
                if (strpos($degree, $qual) !== false && $rank < $highestRank) {
                    $highestQualification = $edu['degree'] . ' in ' . ($edu['field_of_study'] ?? '');
                    $highestRank = $rank;
                }
            }
        }
        
        return $highestQualification ?: $education[0]['degree'] . ' in ' . ($education[0]['field_of_study'] ?? '');
    }

    /**
     * Filter applicants by department
     */
    private function filterByDepartment($applicants, $department)
    {
        return array_filter($applicants, function($applicant) use ($department) {
            foreach ($applicant['applications'] as $application) {
                if (isset($application['job']['department_name']) && 
                    strtolower($application['job']['department_name']) === strtolower($department)) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Filter applicants by post applied
     */
    private function filterByPostApplied($applicants, $postApplied)
    {
        return array_filter($applicants, function($applicant) use ($postApplied) {
            foreach ($applicant['applications'] as $application) {
                if (isset($application['job']['title']) && 
                    strtolower($application['job']['title']) === strtolower($postApplied)) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Filter applicants by state
     */
    private function filterByState($applicants, $state)
    {
        return array_filter($applicants, function($applicant) use ($state) {
            foreach ($applicant['applications'] as $application) {
                if (isset($application['personal']['state_of_origin']) && 
                    strtolower($application['personal']['state_of_origin']) === strtolower($state)) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Filter applicants by LGA
     */
    private function filterByLga($applicants, $lga)
    {
        return array_filter($applicants, function($applicant) use ($lga) {
            foreach ($applicant['applications'] as $application) {
                if (isset($application['personal']['local_govt_of_origin']) && 
                    strtolower($application['personal']['local_govt_of_origin']) === strtolower($lga)) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Filter applicants by gender
     */
    private function filterByGender($applicants, $gender)
    {
        return array_filter($applicants, function($applicant) use ($gender) {
            foreach ($applicant['applications'] as $application) {
                if (isset($application['personal']['gender']) && 
                    strtolower($application['personal']['gender']) === strtolower($gender)) {
                    return true;
                }
            }
            return false;
        });
    }
}
