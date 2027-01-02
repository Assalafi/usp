<?php

namespace App\Http\Controllers;

use App\Exports\CoursesExport;
use App\Exports\UsersExport;
use App\Imports\AdmittedImport;
use App\Imports\ApplicantImport;
use App\Imports\AdmitStudentUploadImport;
use App\Imports\StudentImport;
use App\Models\Admitted;
use App\Models\Applicant;
use App\Models\DEQualification;
use App\Models\DocumentUpload;
use App\Models\Jamb;
use App\Models\Ssce;
use App\Models\SsceResult;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\ProfilePhotoProcessor;
use Dompdf\Dompdf;
use Dompdf\Options;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Maatwebsite\Excel\Facades\Excel;
use Exception;

class RegistrationController extends Controller
{
    /**
     * Save Personal Information section of the application form.
     */
    public function savePersonalInfo(Request $request)
    {
        // You may want to get applicant by session user or by hidden field
        $userId = session('id');
        $applicant = \App\Models\Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            return redirect()->back()->with('error', 'Applicant record not found.');
        }

        if ($request->ajax()) {
            $validator = \Validator::make($request->all(), [
                'surname' => 'required|string|max:255',
                'first_name' => 'required|string|max:255',
                'other_name' => 'nullable|string|max:255',
                'gender' => 'required|string|max:20',
                'dob' => 'required|date',
                'phone' => 'required|string|max:20',
                'email' => 'required|email|max:255',
                'nationality' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'city' => 'nullable|string|max:100',
                'address' => 'required|string|max:500',
                'lga' => 'required|string|max:100',
                'marital_status' => 'nullable|string|max:20',
                'religion' => 'nullable|string|max:50',
                'pob' => 'nullable|string|max:255',
            ]);
            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            $validated = $validator->validated();
            $applicant->fill($validated);
            $applicant->save();
            return response()->json(['success' => 'Personal Information saved successfully.']);
        } else {
            $validated = $request->validate([
                'surname' => 'required|string|max:255',
                'first_name' => 'required|string|max:255',
                'other_name' => 'nullable|string|max:255',
                'gender' => 'required|string|max:20',
                'dob' => 'required|date',
                'phone' => 'required|string|max:20',
                'email' => 'required|email|max:255',
                'nationality' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'city' => 'nullable|string|max:100',
                'address' => 'required|string|max:500',
                'lga' => 'required|string|max:100',
                'marital_status' => 'nullable|string|max:20',
                'religion' => 'nullable|string|max:50',
                'pob' => 'nullable|string|max:255',
            ]);
            $applicant->fill($validated);
            $applicant->save();
            return redirect()->back()->with('success', 'Personal Information saved successfully.');
        }
    }

    /**
     * Save SSCE Information section of the application form.
     */
    public function saveSsceInfo(Request $request)
    {
        $userId = session('id');
        $applicant = \App\Models\Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Applicant record not found.'], 404);
            }
            return redirect()->back()->with('error', 'Applicant record not found.');
        }

        if ($request->ajax()) {
            $rules = [
                'ssce_type_1' => 'required|string|max:50',
                'ssce_year_1' => 'required|string|max:4',
                'ssce_reg_number_1' => 'required|string|max:100',
                'ssce_center_1' => 'required|string|max:255',
            ];

            // Add validation for first sitting subjects and grades (first 5 are required)
            for ($i = 1; $i <= 9; $i++) {
                if ($i <= 5) {
                    $rules["subject_1_{$i}"] = 'required|string|max:100';
                    $rules["grade_1_{$i}"] = 'required|string|max:5';
                } else {
                    $rules["subject_1_{$i}"] = 'nullable|string|max:100';
                    $rules["grade_1_{$i}"] = 'nullable|string|max:5';
                }
            }

            // Add validation for second sitting (all optional)
            $rules['ssce_type_2'] = 'nullable|string|max:50';
            $rules['ssce_year_2'] = 'nullable|string|max:4';
            $rules['ssce_reg_number_2'] = 'nullable|string|max:100';
            $rules['ssce_center_2'] = 'nullable|string|max:255';

            for ($i = 1; $i <= 9; $i++) {
                $rules["subject_2_{$i}"] = 'nullable|string|max:100';
                $rules["grade_2_{$i}"] = 'nullable|string|max:5';
            }

            $validator = \Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            $validated = $validator->validated();

            // Create or update first sitting SSCE record
            $ssce = \App\Models\Ssce::firstOrCreate(
                [
                    'user_id' => $userId,
                    'username' => $applicant->username,
                    'sitting' => 1
                ],
                [
                    'type' => $validated['ssce_type_1'],
                    'year' => $validated['ssce_year_1'],
                    'number' => $validated['ssce_reg_number_1'],
                    'center_name' => $validated['ssce_center_1']
                ]
            );

            // Update first sitting SSCE record
            $ssce->update([
                'type' => $validated['ssce_type_1'],
                'year' => $validated['ssce_year_1'],
                'number' => $validated['ssce_reg_number_1'],
                'center_name' => $validated['ssce_center_1']
            ]);

            // Delete existing first sitting results to avoid duplicates
            \App\Models\SsceResult::where('ssce_id', $ssce->id)
                ->where('sitting', 1)
                ->delete();

            // Save first sitting subject results
            for ($i = 1; $i <= 9; $i++) {
                $subjectKey = "subject_1_{$i}";
                $gradeKey = "grade_1_{$i}";

                if (!empty($validated[$subjectKey]) && !empty($validated[$gradeKey])) {
                    \App\Models\SsceResult::create([
                        'user_id' => $userId,
                        'username' => $applicant->username,
                        'ssce_id' => $ssce->id,
                        'subject' => $validated[$subjectKey],
                        'grade' => $validated[$gradeKey],
                        'sitting' => 1,
                        'remark' => 'First Sitting'
                    ]);
                }
            }

            // Handle second sitting if provided
            if (!empty($validated['ssce_type_2'])) {
                $ssce2 = \App\Models\Ssce::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'username' => $applicant->username,
                        'sitting' => 2
                    ],
                    [
                        'type' => $validated['ssce_type_2'],
                        'year' => $validated['ssce_year_2'],
                        'number' => $validated['ssce_reg_number_2'],
                        'center_name' => $validated['ssce_center_2']
                    ]
                );

                // Delete existing second sitting results
                \App\Models\SsceResult::where('ssce_id', $ssce2->id)
                    ->where('sitting', 2)
                    ->delete();

                // Save second sitting subject results
                for ($i = 1; $i <= 9; $i++) {
                    $subjectKey = "subject_2_{$i}";
                    $gradeKey = "grade_2_{$i}";

                    if (!empty($validated[$subjectKey]) && !empty($validated[$gradeKey])) {
                        \App\Models\SsceResult::create([
                            'user_id' => $userId,
                            'username' => $applicant->username,
                            'ssce_id' => $ssce2->id,
                            'subject' => $validated[$subjectKey],
                            'grade' => $validated[$gradeKey],
                            'sitting' => 2,
                            'remark' => 'Second Sitting'
                        ]);
                    }
                }
            }

            return response()->json(['success' => 'SSCE Information saved successfully.']);
        } else {
            // Handle normal form submission similarly
            $rules = [
                'ssce_type_1' => 'required|string|max:50',
                'ssce_year_1' => 'required|string|max:4',
                'ssce_reg_number_1' => 'required|string|max:100',
                'ssce_center_1' => 'required|string|max:255',
            ];

            for ($i = 1; $i <= 9; $i++) {
                if ($i <= 5) {
                    $rules["subject_1_{$i}"] = 'required|string|max:100';
                    $rules["grade_1_{$i}"] = 'required|string|max:5';
                } else {
                    $rules["subject_1_{$i}"] = 'nullable|string|max:100';
                    $rules["grade_1_{$i}"] = 'nullable|string|max:5';
                }
            }

            $validated = $request->validate($rules);

            // Create or update SSCE record (non-AJAX version)
            $ssce = \App\Models\Ssce::firstOrCreate(
                [
                    'user_id' => $userId,
                    'username' => $applicant->username
                ],
                [
                    'type' => $validated['ssce_type_1'],
                    'year' => $validated['ssce_year_1'],
                    'number' => $validated['ssce_reg_number_1'],
                    'center_name' => $validated['ssce_center_1']
                ]
            );

            $ssce->update([
                'type' => $validated['ssce_type_1'],
                'year' => $validated['ssce_year_1'],
                'number' => $validated['ssce_reg_number_1'],
                'center_name' => $validated['ssce_center_1']
            ]);

            \App\Models\SsceResult::where('ssce_id', $ssce->id)->delete();

            for ($i = 1; $i <= 9; $i++) {
                $subjectKey = "subject_1_{$i}";
                $gradeKey = "grade_1_{$i}";

                if (!empty($validated[$subjectKey]) && !empty($validated[$gradeKey])) {
                    \App\Models\SsceResult::create([
                        'user_id' => $userId,
                        'username' => $applicant->username,
                        'ssce_id' => $ssce->id,
                        'subject' => $validated[$subjectKey],
                        'grade' => $validated[$gradeKey],
                        'remark' => 'First Sitting'
                    ]);
                }
            }

            return redirect()->back()->with('success', 'SSCE Information saved successfully.');
        }
    }

    public function saveDirectEntryInfo(Request $request)
    {
        $userId = session('id');
        if (!$userId) {
            return response()->json(['error' => 'User not authenticated'], 401);
        }

        $applicant = \App\Models\Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            return response()->json(['error' => 'Applicant not found'], 404);
        }

        // Validate Direct Entry data
        $validated = $request->validate([
            'de_qualification' => 'required|string|max:50',
            'de_institution' => 'required|string|max:255',
            'de_grad_year' => 'required|string|max:4',
            'de_grade' => 'required|string|max:50',
            'de_reg_number' => 'required|string|max:50',
            'de_credentials' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',  // 2MB max
        ]);

        // Handle file upload if present
        $credentialsPath = null;
        if ($request->hasFile('de_credentials')) {
            $file = $request->file('de_credentials');
            $filename = time() . '_de_credentials_' . $userId . '.' . $file->getClientOriginalExtension();
            $credentialsPath = $file->storeAs('uploads/de_credentials', $filename, 'public');
        }

        // Save or update Direct Entry qualification
        $deQualification = \App\Models\DEQualification::updateOrCreate(
            [
                'user_id' => $userId,
                'applicant_id' => $applicant->id,
            ],
            array_filter([
                'qualification_type' => $validated['de_qualification'],
                'institution' => $validated['de_institution'],
                'grad_year' => $validated['de_grad_year'],
                'grade' => $validated['de_grade'],
                'reg_number' => $validated['de_reg_number'],
                'credentials_path' => $credentialsPath,  // Only update if file was uploaded
            ], function ($value) {
                return $value !== null;  // Only include non-null values
            })
        );

        return response()->json(['success' => 'Direct Entry information saved successfully.']);
    }

    public function saveNextOfKinInfo(Request $request)
    {
        $userId = session('id');
        if (!$userId) {
            return response()->json(['error' => 'User not authenticated'], 401);
        }

        $applicant = \App\Models\Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            return response()->json(['error' => 'Applicant not found'], 404);
        }

        // Validate Next of Kin data
        $validated = $request->validate([
            'nok_name' => 'required|string|max:255',
            'nok_relationship' => 'required|string|max:50',
            'nok_phone' => 'required|string|max:20',
            'nok_email' => 'nullable|email|max:255',
            'nok_address' => 'required|string|max:500',
        ]);

        // Update Next of Kin information in applicant record
        $applicant->update([
            'n_name' => $validated['nok_name'],
            'n_relationship' => $validated['nok_relationship'],
            'n_phone' => $validated['nok_phone'],
            'n_email' => $validated['nok_email'],
            'n_address' => $validated['nok_address'],
        ]);

        return response()->json(['success' => 'Next of Kin information saved successfully.']);
    }

    public function saveSponsorInfo(Request $request)
    {
        $userId = session('id');
        if (!$userId) {
            return response()->json(['error' => 'User not authenticated'], 401);
        }

        $applicant = \App\Models\Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            return response()->json(['error' => 'Applicant not found'], 404);
        }

        // Validate Sponsor data
        $validated = $request->validate([
            's_name' => 'required|string|max:255',
            's_phone' => 'required|string|max:20',
            's_address' => 'required|string|max:500',
        ]);

        // Update Sponsor information in applicant record
        $applicant->update([
            's_name' => $validated['s_name'],
            's_phone' => $validated['s_phone'],
            's_address' => $validated['s_address'],
        ]);

        return response()->json(['success' => 'Sponsor information saved successfully!']);
    }

    public function saveDocuments(Request $request)
    {
        try {
            // Check if user is logged in
            $userId = session('id');
            if (!$userId) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Get applicant
            $applicant = Applicant::where('user_id', $userId)->first();
            if (!$applicant) {
                return response()->json(['error' => 'Applicant not found'], 404);
            }

            // Define required document types based on applicant mode
            $requiredDocs = ['passport_photo', 'jamb_result', 'ssce_result'];
            if (strtoupper($applicant->mode) === 'DE') {
                $requiredDocs[] = 'direct_entry_cert';
            }

            // Only validate if files are actually being uploaded
            if ($request->hasFile('documents')) {
                $validator = Validator::make($request->all(), [
                    'documents.*' => 'required|file|mimes:pdf,jpg,jpeg,png|max:400',  // 400KB max
                    'doc_types.*' => 'required|string',
                    'doc_labels.*' => 'required|string',
                ], [
                    'documents.*.required' => 'Document file is required.',
                    'documents.*.file' => 'Invalid file format.',
                    'documents.*.mimes' => 'Document must be PDF, JPG, JPEG, or PNG format.',
                    'documents.*.max' => 'Document size must not exceed 400KB.',
                    'doc_types.*.required' => 'Document type is required.',
                    'doc_labels.*.required' => 'Document label is required.',
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()], 422);
                }
            } else {
                // No files being uploaded, just return success if all required docs exist
                $existingDocs = DocumentUpload::where('user_id', $userId)
                    ->where('applicant_id', $applicant->id)
                    ->pluck('doc_type')
                    ->toArray();

                $missingRequired = array_diff($requiredDocs, $existingDocs);

                if (!empty($missingRequired)) {
                    $docLabels = [
                        'passport_photo' => 'Passport Photograph',
                        'jamb_result' => 'JAMB Result',
                        'ssce_result' => 'SSCE Result',
                        'direct_entry_cert' => 'Direct Entry Certificate',
                        'birth_certificate' => 'Birth Certificate'
                    ];

                    $missingLabels = array_map(function ($docType) use ($docLabels) {
                        return $docLabels[$docType] ?? $docType;
                    }, $missingRequired);

                    return response()->json([
                        'errors' => [
                            'required_documents' => 'Missing required documents: ' . implode(', ', $missingLabels)
                        ]
                    ], 422);
                } else {
                    return response()->json([
                        'success' => 'All required documents are already uploaded!'
                    ]);
                }
            }

            // Get existing documents for this applicant
            $existingDocs = DocumentUpload::where('user_id', $userId)
                ->where('applicant_id', $applicant->id)
                ->pluck('doc_type')
                ->toArray();

            // Get document types being uploaded in this request
            $uploadingDocs = $request->input('doc_types', []);

            // Combine existing and new document types
            $allDocTypes = array_unique(array_merge($existingDocs, $uploadingDocs));

            // Check if all required documents are covered
            $missingRequired = array_diff($requiredDocs, $allDocTypes);

            if (!empty($missingRequired)) {
                $docLabels = [
                    'passport_photo' => 'Passport Photograph',
                    'jamb_result' => 'JAMB Result',
                    'ssce_result' => 'SSCE Result',
                    'direct_entry_cert' => 'Direct Entry Certificate',
                    'birth_certificate' => 'Birth Certificate'
                ];

                $missingLabels = array_map(function ($docType) use ($docLabels) {
                    return $docLabels[$docType] ?? $docType;
                }, $missingRequired);

                return response()->json([
                    'errors' => [
                        'required_documents' => 'Missing required documents: ' . implode(', ', $missingLabels)
                    ]
                ], 422);
            }

            $documents = $request->file('documents');
            $docTypes = $request->input('doc_types', []);
            $docLabels = $request->input('doc_labels', []);
            $uploadedCount = 0;

            // If no documents to upload, we've already handled this case above
            if (!$documents || count($documents) === 0) {
                return response()->json(['success' => 'No new documents to upload.']);
            }

            // Process each document
            for ($i = 0; $i < count($documents); $i++) {
                $file = $documents[$i];
                $docType = $docTypes[$i];
                $docLabel = $docLabels[$i];

                // Additional file size check (400KB = 409600 bytes)
                if ($file->getSize() > 409600) {
                    return response()->json([
                        'errors' => [
                            'documents' => ["{$docLabel} exceeds 400KB limit. Current size: " . round($file->getSize() / 1024, 1) . 'KB']
                        ]
                    ], 422);
                }

                // Create dynamic filename based on label and timestamp
                $timestamp = now()->format('YmdHis');
                $extension = $file->getClientOriginalExtension();
                $sanitizedLabel = preg_replace('/[^A-Za-z0-9_-]/', '_', $docLabel);
                $fileName = "{$sanitizedLabel}_{$timestamp}.{$extension}";

                // Store file
                $filePath = $file->storeAs('uploads/documents', $fileName, 'public');

                if ($filePath) {
                    // Save or update document record
                    DocumentUpload::updateOrCreate(
                        [
                            'user_id' => $userId,
                            'applicant_id' => $applicant->id,
                            'doc_type' => $docType
                        ],
                        [
                            'file_path' => $filePath,
                            'original_name' => $fileName,
                            'mime_type' => $file->getMimeType(),
                            'size' => $file->getSize(),
                            'uploaded_at' => now(),
                        ]
                    );

                    $uploadedCount++;
                }
            }

            if ($uploadedCount > 0) {
                return response()->json([
                    'success' => "Successfully uploaded {$uploadedCount} document(s)!"
                ]);
            } else {
                return response()->json(['error' => 'No documents were uploaded'], 400);
            }
        } catch (Exception $e) {
            Log::error('Document upload error: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred while uploading documents'], 500);
        }
    }

    public function saveJambInfo(Request $request)
    {
        try {
            // Validate request
            $validator = Validator::make($request->all(), [
                'jamb_subject1' => 'required|string|max:255',
                'jamb_score1' => 'required|numeric|min:0|max:100',
                'jamb_subject2' => 'required|string|max:255',
                'jamb_score2' => 'required|numeric|min:0|max:100',
                'jamb_subject3' => 'required|string|max:255',
                'jamb_score3' => 'required|numeric|min:0|max:100',
                'jamb_subject4' => 'required|string|max:255',
                'jamb_score4' => 'required|numeric|min:0|max:100',
            ], [
                'jamb_subject*.required' => 'All JAMB subjects are required.',
                'jamb_score*.required' => 'All JAMB scores are required.',
                'jamb_score*.numeric' => 'JAMB scores must be numeric.',
                'jamb_score*.min' => 'JAMB scores must be at least 0.',
                'jamb_score*.max' => 'JAMB scores must not exceed 100.',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            // Check if user is logged in
            $userId = session('id');
            if (!$userId) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Get applicant
            $applicant = Applicant::where('user_id', $userId)->first();
            if (!$applicant) {
                return response()->json(['error' => 'Applicant not found'], 404);
            }

            // Check for duplicate subjects
            $subjects = [
                $request->jamb_subject1,
                $request->jamb_subject2,
                $request->jamb_subject3,
                $request->jamb_subject4
            ];

            if (count($subjects) !== count(array_unique($subjects))) {
                return response()->json([
                    'errors' => [
                        'duplicate_subjects' => 'Duplicate subjects are not allowed. Please select different subjects.'
                    ]
                ], 422);
            }

            // Delete existing JAMB records for this user
            Jamb::where('user_id', $userId)->delete();

            // Save new JAMB records
            $savedCount = 0;
            for ($i = 1; $i <= 4; $i++) {
                $subject = $request->input("jamb_subject{$i}");
                $score = $request->input("jamb_score{$i}");

                if ($subject && $score !== null) {
                    Jamb::create([
                        'user_id' => $userId,
                        'username' => $applicant->username,
                        'subject' => $subject,
                        'score' => $score,
                    ]);
                    $savedCount++;
                }
            }

            return response()->json([
                'success' => "Successfully saved {$savedCount} JAMB subjects and scores!"
            ]);
        } catch (Exception $e) {
            Log::error('JAMB save error: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred while saving JAMB information'], 500);
        }
    }

    /**
     * Check completion status of all application sections
     */
    public function checkCompletion(Request $request)
    {
        try {
            $userId = session('id');
            if (!$userId) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Check applicant basic info
            $applicant = DB::table('applicants')->where('user_id', $userId)->first();
            if (!$applicant) {
                return response()->json(['error' => 'Applicant record not found'], 404);
            }

            // Check each section completion
            $completion = [
                'personal_info' => $this->checkPersonalInfoCompletion($applicant),
                'ssce_info' => $this->checkSsceCompletion($userId),
                'documents' => $this->checkDocumentCompletion($userId),
                'next_of_kin' => $this->checkNextOfKinCompletion($applicant),
                'sponsor' => $this->checkSponsorCompletion($applicant)
            ];

            // Check mode-specific sections
            if (strtoupper($applicant->mode) === 'DE') {
                $completion['direct_entry'] = $this->checkDirectEntryCompletion($userId);
            } else {
                $completion['jamb_info'] = $this->checkJambCompletion($userId);
            }

            return response()->json($completion);
        } catch (Exception $e) {
            Log::error('Check completion error: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred while checking completion'], 500);
        }
    }

    /**
     * Submit final application and change status to Submitted
     */
    public function finalSubmit(Request $request)
    {
        try {
            $userId = session('id');
            if (!$userId) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Get applicant record
            $applicant = DB::table('applicants')->where('user_id', $userId)->first();
            if (!$applicant) {
                return response()->json(['error' => 'Applicant record not found'], 404);
            }

            // An admitted applicant may correct their application details, but
            // editing must never withdraw or downgrade the admission decision.
            // Keep accepting the final-submit request so the rest of the form
            // can be completed without changing the applicant's decision.
            if ($applicant->status === 'Submitted' && !(bool) $applicant->admitted) {
                return response()->json(['error' => 'Application has already been submitted'], 400);
            }

            // Final validation - ensure all sections are complete
            $completion = [
                'personal_info' => $this->checkPersonalInfoCompletion($applicant),
                'ssce_info' => $this->checkSsceCompletion($userId),
                'documents' => $this->checkDocumentCompletion($userId),
                'next_of_kin' => $this->checkNextOfKinCompletion($applicant),
                'sponsor' => $this->checkSponsorCompletion($applicant)
            ];

            // Check mode-specific sections
            if (strtoupper($applicant->mode) === 'DE') {
                $completion['direct_entry'] = $this->checkDirectEntryCompletion($userId);
            } else {
                $completion['jamb_info'] = $this->checkJambCompletion($userId);
            }

            // Find incomplete sections
            $incompleteSections = [];
            foreach ($completion as $section => $isComplete) {
                if (!$isComplete) {
                    $incompleteSections[] = ucwords(str_replace('_', ' ', $section));
                }
            }

            if (!empty($incompleteSections)) {
                return response()->json([
                    'errors' => [
                        'incomplete_sections' => 'The following sections are incomplete: ' . implode(', ', $incompleteSections)
                    ]
                ], 422);
            }

            // Preserve admission as the authoritative decision. Older records
            // may have admitted=1 while status was accidentally changed to
            // Submitted during an edit; normalize those records here too.
            $isAdmitted = strcasecmp((string) $applicant->status, 'Admitted') === 0
                || (bool) $applicant->admitted;

            // Update applicant status and set submission timestamp
            DB::table('applicants')
                ->where('user_id', $userId)
                ->update([
                    'status' => $isAdmitted ? 'Admitted' : 'Submitted',
                    'admitted' => $isAdmitted ? 1 : (int) $applicant->admitted,
                    'submitted_at' => now(),
                    'updated_at' => now()
                ]);


            return response()->json([
                'success' => 'Your application has been successfully submitted! Reference ID: ' . $applicant->username
            ]);
        } catch (Exception $e) {
            Log::error('Final submission error: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred during final submission'], 500);
        }
    }

    /**
     * Helper methods to check section completion
     */
    private function checkPersonalInfoCompletion($applicant)
    {
        return !empty($applicant->dob) &&
            !empty($applicant->phone) &&
            !empty($applicant->email) &&
            !empty($applicant->address) &&
            !empty($applicant->lga);
    }

    private function checkSsceCompletion($userId)
    {
        $ssceCount = DB::table('ssce')->where('user_id', $userId)->count();
        $resultsCount = DB::table('ssce_results')->where('user_id', $userId)->count();

        return $ssceCount > 0 && $resultsCount >= 5;  // At least one SSCE record and 5 subjects
    }

    private function checkJambCompletion($userId)
    {
        $jambCount = DB::table('jamb')->where('user_id', $userId)->count();
        return $jambCount >= 4;  // All 4 JAMB subjects
    }

    private function checkDirectEntryCompletion($userId)
    {
        $deCount = DB::table('de_qualifications')->where('user_id', $userId)->count();
        return $deCount > 0;
    }

    private function checkDocumentCompletion($userId)
    {
        // Get applicant to check mode for DE-specific documents
        $applicant = DB::table('applicants')->where('user_id', $userId)->first();

        // Check for required documents based on mode
        $requiredDocs = ['passport_photo', 'jamb_result', 'ssce_result'];

        // Add Direct Entry certificate if DE mode
        if ($applicant && strtoupper($applicant->mode) === 'DE') {
            $requiredDocs[] = 'direct_entry_cert';
        }

        $uploadedDocs = DB::table('document_uploads')
            ->where('user_id', $userId)
            ->pluck('doc_type')
            ->toArray();

        // Check if all required documents are uploaded
        foreach ($requiredDocs as $doc) {
            if (!in_array($doc, $uploadedDocs)) {
                return false;
            }
        }

        return true;
    }

    private function checkNextOfKinCompletion($applicant)
    {
        return !empty($applicant->n_name) &&
            !empty($applicant->n_relationship) &&
            !empty($applicant->n_phone) &&
            !empty($applicant->n_address);
    }

    private function checkSponsorCompletion($applicant)
    {
        return !empty($applicant->s_name) &&
            !empty($applicant->s_phone) &&
            !empty($applicant->s_address);
    }

    /**
     * Show applicant dashboard
     */
    public function dashboard(Request $request)
    {
        $userId = session('id');
        if (!$userId) {
            return redirect('/')->with('error', 'Please log in to access your dashboard.');
        }

        // Get applicant data with all related information
        $applicant = Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            return redirect('/')->with('error', 'Applicant record not found.');
        }

        // The admission flag is the durable decision marker used by the
        // admission-list importer. Normalize older records whose status was
        // accidentally changed while editing, so the dashboard and admission
        // letter remain consistent without changing any admission details.
        if ((bool) $applicant->admitted && strcasecmp((string) $applicant->status, 'Admitted') !== 0) {
            $applicant->forceFill([
                'status' => 'Admitted',
                'admitted' => 1,
            ])->save();
        }

        // Get JAMB information if UTME applicant
        $jambData = [];
        if (strtoupper($applicant->mode) === 'UTME') {
            $jambData = DB::table('jamb')->where('user_id', $userId)->get();
        }

        // Get DE qualification if DE applicant
        $deData = null;
        if (strtoupper($applicant->mode) === 'DE') {
            $deData = DB::table('de_qualifications')->where('user_id', $userId)->first();
        }

        // Get SSCE data
        $ssceData = DB::table('ssce')->where('user_id', $userId)->get();
        $ssceResults = [];
        foreach ($ssceData as $ssce) {
            $results = DB::table('ssce_results')->where('ssce_id', $ssce->id)->get();
            $ssceResults[$ssce->id] = $results;
        }

        // Get uploaded documents
        $documents = DB::table('document_uploads')
            ->where('user_id', $userId)
            ->where('applicant_id', $applicant->id)
            ->get();

        // Calculate application progress
        $progress = $this->calculateApplicationProgress($userId, $applicant);

        return view('dashboard', compact(
            'applicant',
            'jambData',
            'deData',
            'ssceData',
            'ssceResults',
            'documents',
            'progress'
        ));
    }

    // Allow an applicant to edit saved details without resetting an admission.
    public function changeApplicationStatus(Request $request)
    {
        $userId = session('id');
        if (!$userId) {
            return redirect('/')->with('error', 'Please log in to continue.');
        }

        $applicant = Applicant::where('user_id', $userId)->first();
        if (!$applicant) {
            return redirect('/')->with('error', 'Applicant record not found.');
        }

        $isAdmitted = strcasecmp((string) $applicant->status, 'Admitted') === 0
            || (bool) $applicant->admitted;

        if ($isAdmitted) {
            // Repair the legacy state (admitted flag set but status submitted)
            // without touching admission remarks, date, or academic placement.
            if (strcasecmp((string) $applicant->status, 'Admitted') !== 0) {
                $applicant->forceFill([
                    'status' => 'Admitted',
                    'admitted' => 1,
                ])->save();
            }

            return redirect('/application')->with('success', 'You may update your application details. Your admission remains confirmed.');
        }

        DB::table('applicants')->where('user_id', $userId)->update([
            'status' => 'Pending',
            'updated_at' => now(),
        ]);

        return redirect('/application')->with('success', 'Application edit enabled.');
    }

    /**
     * Download admission letter for admitted applicants
     */
    public function downloadAdmissionLetter(Request $request)
    {
        $userId = session('id');
        if (!$userId) {
            return redirect('/')->with('error', 'Please log in to access this feature.');
        }

        $applicant = DB::table('applicants')->where('user_id', $userId)->first();
        if (!$applicant) {
            return redirect('/')->with('error', 'Applicant record not found.');
        }

        // Check if applicant is admitted
        if ($applicant->status !== 'Admitted') {
            return redirect('/dashboard')->with('error', 'Admission letter is only available for admitted applicants.');
        }

        // Generate and download admission letter as PDF
        return $this->generateAdmissionLetter($applicant, 'pdf');
    }

    /**
     * Calculate application completion progress
     */
    private function calculateApplicationProgress($userId, $applicant)
    {
        $totalSections = 6;  // Personal, SSCE, JAMB/DE, Next of Kin, Sponsor, Documents
        $completedSections = 0;

        // Check each section completion
        if ($this->checkPersonalInfoCompletion($applicant))
            $completedSections++;
        if ($this->checkSsceCompletion($userId))
            $completedSections++;
        if ($this->checkNextOfKinCompletion($applicant))
            $completedSections++;
        if ($this->checkSponsorCompletion($applicant))
            $completedSections++;
        if ($this->checkDocumentCompletion($userId))
            $completedSections++;

        // Check mode-specific section
        if (strtoupper($applicant->mode) === 'DE') {
            if ($this->checkDirectEntryCompletion($userId))
                $completedSections++;
        } else {
            if ($this->checkJambCompletion($userId))
                $completedSections++;
        }

        return [
            'completed' => $completedSections,
            'total' => $totalSections,
            'percentage' => round(($completedSections / $totalSections) * 100, 1)
        ];
    }

    /**
     * Generate admission letter PDF
     */
    private function generateAdmissionLetter($applicant, $format = 'html')
    {
        // Create admission letter content
        $letterContent = $this->buildAdmissionLetterContent($applicant);

        if ($format === 'pdf') {
            // Generate PDF using dompdf
            $options = new Options();
            $options->set('defaultFont', 'Times');
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('chroot', public_path());
            $options->set('tempDir', sys_get_temp_dir());

            $dompdf = new Dompdf($options);

            // Get HTML content
            $admissionDate = $this->resolveAdmissionLetterDate($applicant);
            $html = view('admission-letter-pdf', compact('applicant', 'letterContent', 'admissionDate'))->render();

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Generate filename
            $filename = $applicant->username . '_ADMISSION_LETTER_' . date('Y-m-d') . '.pdf';
            $filename = str_replace(' ', '_', $filename);

            return $dompdf->stream($filename, ['Attachment' => false]);
        }

        // Return HTML view that can be printed as PDF
        return view('admission-letter', compact('applicant', 'letterContent'));
    }

    /**
     * Return a safe, real-world admission date for the letter.
     *
     * A few legacy applicant rows contain numeric/invalid values which PHP
     * interprets as dates in the 1960s/1970s. Never print those values on an
     * official letter; use the most recent reliable applicant timestamp.
     */
    private function resolveAdmissionLetterDate($applicant): Carbon
    {
        $rawAdmission = method_exists($applicant, 'getRawOriginal')
            ? $applicant->getRawOriginal('admission_date')
            : ($applicant->admission_date ?? null);

        $candidates = [
            $rawAdmission,
            $applicant->updated_at ?? null,
            $applicant->created_at ?? null,
        ];

        foreach ($candidates as $value) {
            if ($value === null || $value === '') {
                continue;
            }

            try {
                if (is_numeric($value)) {
                    $number = (float) $value;

                    // A four-digit year is occasionally stored by older imports.
                    if ($number >= 2000 && $number <= 2100 && floor($number) === $number) {
                        $date = Carbon::create((int) $number, 1, 1);
                    // Treat only plausible Unix timestamps as timestamps. Small
                    // Excel serials and zero values are legacy bad data.
                    } elseif ($number >= 946684800 && $number <= 4102444800) {
                        $date = Carbon::createFromTimestamp((int) $number);
                    } else {
                        continue;
                    }
                } else {
                    $date = $value instanceof Carbon ? $value->copy() : Carbon::parse($value);
                }

                if ($date->year >= 2000 && $date->year <= 2100) {
                    return $date;
                }
            } catch (Exception $e) {
                // Try the next reliable timestamp instead of failing the PDF.
                continue;
            }
        }

        return now();
    }

    /**
     * Build admission letter content
     */
    private function buildAdmissionLetterContent($applicant)
    {
        // Get program details
        $program = DB::table('program')->where('code', $applicant->program)->first();
        $faculty = DB::table('faculty')->where('code', $applicant->faculty)->first();
        $department = DB::table('department')->where('code', $applicant->department)->first();

        return [
            'letterhead' => 'UNIVERSITY OF MAIDUGURI',
            'title' => 'ADMISSION LETTER',
            'session' => $this->session,
            'admission_number' => 'UNIMAID/' . date('Y') . '/' . str_pad($applicant->id, 6, '0', STR_PAD_LEFT),
            'date' => date('F j, Y'),
            'program' => $program,
            'faculty' => $faculty,
            'department' => $department,
        ];
    }

    //
    private $session;

    public function __construct(Request $req)
    {
        // Module Data - Use system session from settings
        $this->session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
    }

    /**
     * Admin method to download admission letter for any applicant
     */
    public function adminDownloadAdmissionLetter($id)
    {
        if (!session()->has('log')) {
            return redirect('/')->with('error', 'Unauthorized access.');
        }

        try {
            // Find the applicant
            $applicant = Applicant::findOrFail($id);

            // Check if applicant is admitted
            if ($applicant->status !== 'Admitted') {
                return redirect()->back()->with('error', 'Admission letter is only available for admitted applicants.');
            }

            // Generate and download admission letter as PDF
            return $this->generateAdmissionLetter($applicant, 'pdf');
        } catch (Exception $e) {
            Log::error('Error generating admin admission letter', [
                'applicant_id' => $id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin')
            ]);

            return redirect()->back()->with('error', 'An error occurred while generating the admission letter.');
        }
    }

    public function index(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        //

        $session = '2024/2025';
        if ($req->has('_token')) {
            $data = $req->all();
            unset($data['_token']);
            $filteredData = array_filter($data);
            $query = DB::table('students');
            foreach ($filteredData as $key => $value) {
                $query->where($key, $value);
            }
            if (session('username') == 'su') {
                $data['data'] = $query->orderBy('id', 'DESC')->get();
            } else {
                $data['data'] = $query->orderBy('id', 'DESC')->get();
            }

            $data['dataq'] = $query->where($key, $value);
        } else {
            if (session('username') == 'su') {
                $data['data'] = DB::table('students')->where(['session_of_entry' => $session])->orderBy('id', 'DESC')->limit(100)->get();
            } else {
                $data['data'] = DB::table('students')->where(['session_of_entry' => $session])->orderBy('id', 'DESC')->limit(100)->get();
            }

            $data['dataq'] = DB::table('students')->where(['session_of_entry' => $session]);
        }
        $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
        $data['admitted'] = DB::table('students')->where(['session_of_entry' => $session])->select('id')->orderBy('id', 'DESC')->count('id');
        $data['not_paid'] = DB::table('students')->where(['session_of_entry' => $session, 'id_no' => 0])->select('id')->orderBy('id', 'DESC')->count('id');
        $data['session'] = DB::table('session')->select('title')->orderBy('title', 'ASC')->get();
        $data['sessions'] = $session;
        $data['page'] = 'registration';
        return view('main', $data);
    }

    public function applicant(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $defaultSession = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
        $perPage = 100;  // Items per page

        // Build base query
        $query = DB::table('applicants');

        // Apply filters if form is submitted
        if ($req->has('_token')) {
            $filters = $req->except(['_token', 'page']);
            $filteredData = array_filter($filters, function ($value) {
                return !is_null($value) && $value !== '';
            });

            foreach ($filteredData as $key => $value) {
                if ($key === 'search') {
                    // Global search across name fields
                    $query->where(function ($q) use ($value) {
                        $q
                            ->where('fullname', 'LIKE', "%{$value}%")
                            ->orWhere('surname', 'LIKE', "%{$value}%")
                            ->orWhere('first_name', 'LIKE', "%{$value}%")
                            ->orWhere('username', 'LIKE', "%{$value}%");
                    });
                } else {
                    $query->where($key, $value);
                }
            }
        } else {
            // Only use default session if no filters are applied
            $query->where(['session' => $defaultSession]);
        }

        // Determine the active session for statistics
        $session = isset($filters['session']) && !empty($filters['session']) ? $filters['session'] : $defaultSession;

        // Get paginated results
        $applicantsData = session('appointment') == 'DSO' ? $query->where('department', session('department'))->where('status', 'Admitted')->orderBy('id', 'DESC')->paginate($perPage) : $query->orderBy('id', 'DESC')->paginate($perPage);

        // Append query parameters to pagination links
        if ($req->has('_token')) {
            $applicantsData->appends($req->except(['_token']));
        }

        // Prepare data array
        // Get filters for dropdown population
        $filters = $req->except(['_token', 'page']);

        // Filter departments based on selected faculty
        $departments = DB::table('department')->where(['status' => '1']);
        if (!empty($filters['faculty'])) {
            $departments = $departments->where('faculty', $filters['faculty']);
        }
        $departments = $departments->select('code', 'title')->orderBy('title', 'ASC')->get();

        // Filter programs based on selected faculty and department
        $programs = DB::table('program')->where(['status' => '1']);
        if (!empty($filters['faculty'])) {
            $programs = $programs->where('faculty', $filters['faculty']);
        }
        if (!empty($filters['department'])) {
            $programs = $programs->where('department', $filters['department']);
        }
        $programs = $programs->select('code', 'title')->orderBy('title', 'ASC')->get();

        $data = [
            'data' => $applicantsData,
            'dataq' => $query,  // Keep for compatibility
            'faculty' => DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get(),
            'departments' => $departments,
            'programs' => $programs,
            'filters' => $filters,  // Pass filters to view for form repopulation
            'session' => DB::table('session')->select('title')->orderBy('title', 'ASC')->get(),
            'sessions' => $session,
            'page' => 'applicant',
            // Statistics
            'applicants' => DB::table('applicants')->where(['session' => $session]),
            'admitted' => DB::table('applicants')->where(['session' => $session, 'status' => 'Admitted']),
            'rejected' => DB::table('applicants')->where(['session' => $session, 'status' => 'Rejected']),
            'pending' => DB::table('applicants')->where(['session' => $session, 'status' => 'Pending']),
            'submitted' => DB::table('applicants')->where(['session' => $session, 'status' => 'Submitted']),
            'cleared' => DB::table('applicants')->where(['session' => $session, 'clearance' => 'Cleared']),
            // Filter values for form persistence
            'filters' => $req->except(['_token', 'page']),
        ];

        return view('main', $data);
    }

    public function admitted(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        //

        $session = '2024/2025';
        if ($req->has('_token')) {
            $data = $req->all();
            unset($data['_token']);
            $filteredData = array_filter($data);
            $query = Admitted::orderBy('fullname');
            foreach ($filteredData as $key => $value) {
                $query->where($key, $value);
            }
            if (session('username') == 'su') {
                $data['data'] = $query->get();
            } else {
                $data['data'] = $query->get();
            }

            $data['dataq'] = $query->where($key, $value);
        } else {
            if (session('username') == 'su') {
                $data['data'] = Admitted::where(['session' => $session])->orderBy('id', 'DESC')->limit(100)->get();
            } else {
                $data['data'] = Admitted::where(['session' => $session])->orderBy('id', 'DESC')->limit(100)->get();
            }

            $data['dataq'] = DB::table('admitted')->where(['session' => $session]);
        }
        $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
        $data['session'] = DB::table('session')->select('title')->orderBy('title', 'ASC')->get();
        $data['sessions'] = $session;
        $data['page'] = 'admitted';
        return view('main', $data);
    }

    public function application(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $userId = session('id');
        $applicant = Applicant::where('user_id', $userId)->first();

        // Load existing SSCE data if available
        $ssceData = null;
        $ssceData2 = null;
        $ssceResults = [];
        $ssceResults2 = [];

        if ($applicant) {
            // Load first sitting data
            $ssce = \App\Models\Ssce::where('user_id', $userId)
                ->where('sitting', 1)
                ->first();
            if ($ssce) {
                $ssceData = $ssce;
                $firstSittingResults = \App\Models\SsceResult::where('ssce_id', $ssce->id)
                    ->where('sitting', 1)
                    ->orderBy('created_at')
                    ->get();
                $ssceResults = $firstSittingResults->values();
            }

            // Load second sitting data
            $ssce2 = \App\Models\Ssce::where('user_id', $userId)
                ->where('sitting', 2)
                ->first();
            if ($ssce2) {
                $ssceData2 = $ssce2;
                $secondSittingResults = \App\Models\SsceResult::where('ssce_id', $ssce2->id)
                    ->where('sitting', 2)
                    ->orderBy('created_at')
                    ->get();
                $ssceResults2 = $secondSittingResults->values();
            }
        }

        // Load existing Direct Entry data if available
        $deData = null;
        if ($applicant) {
            $deQualification = \App\Models\DEQualification::where('user_id', $userId)
                ->where('applicant_id', $applicant->id)
                ->first();
            if ($deQualification) {
                $deData = $deQualification;
            }
        }

        // Pending applicants can continue their application. An admitted
        // applicant can also edit saved details, but admission remains intact.
        $canEditAdmitted = $applicant
            && (strcasecmp((string) $applicant->status, 'Admitted') === 0 || (bool) $applicant->admitted);
        if ($applicant && $applicant->status !== 'Pending' && !$canEditAdmitted) {
            return redirect('/applicant-dashboard');
        }

        return view('application', compact('applicant', 'ssceData', 'ssceData2', 'ssceResults', 'ssceResults2', 'deData'));
    }

    public function createStudent(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        User::updateOrCreate(
            ['username' => strtoupper($request->jamb_no)],
            [
                'password' => Hash::make(strtoupper($request->jamb_no)),
                'accType' => 'Student',
                'name' => strtoupper($request->first . ' ' . $request->surname . ' ' . $request->middle_name),
                'status' => '1'
            ]
        );
        $id = User::where('username', $request->jamb_no)->value('id');
        $f = DB::table('faculty')->where('code', $request->faculty)->value('no');
        $d = DB::table('department')->where('code', $request->department)->value('no');
        $session = DB::table('session')->where('status', '1')->value('title');
        Student::updateOrCreate(
            ['jamb_no' => strtoupper($request->jamb_no)],
            [
                'user_id' => strtoupper($id),
                'last_name' => strtoupper($request->surname),
                'first_name' => strtoupper($request->first_name),
                'other_name' => strtoupper($request->middle_name),
                'program' => strtoupper($request->program),
                'department' => strtoupper($request->department),
                'faculty' => strtoupper($request->faculty),
                'id_format' => '/' . str_pad($f, 2, '0', STR_PAD_LEFT) . '/' . str_pad($d, 2, '0', STR_PAD_LEFT) . '/',
                'gender' => strtoupper($request->gender),
                'session_of_entry' => $session,
                'mode_of_entry' => strtoupper($request->mode_of_entry),
                'level_of_entry' => strtoupper($request->level_of_entry),
                'level' => strtoupper($request->level_of_entry),
                'fullname' => strtoupper($request->first_name . ' ' . $request->surname . ' ' . $request->middle_name),
                'status' => '1'
            ]
        );
        return redirect()->back()->with('success', 'Done!!!');
    }

    public function updateStudent(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        if ($request->gender == 'M') {
            $gender = 'MALE';
        } elseif ($request->gender == 'F') {
            $gender = 'FEMALE';
        } else {
            return redirect()->back()->with('error', 'Gender Error');
        }
        if ($request->page == 'new') {
            Student::updateOrCreate(
                ['user_id' => strtoupper($request->id)],
                [
                    'last_name' => strtoupper($request->surname),
                    'first_name' => strtoupper($request->first_name),
                    'other_name' => strtoupper($request->middle_name),
                    'jamb_no' => strtoupper($request->jamb_no),
                    'gender' => strtoupper($request->gender),
                    'fullname' => strtoupper($request->first_name . ' ' . $request->surname . ' ' . $request->middle_name)
                ]
            );
            User::updateOrCreate(
                ['id' => strtoupper($request->id)],
                [
                    'username' => strtoupper($request->jamb_no),
                    'gender' => strtoupper($gender),
                ]
            );
        } else {
            $f = DB::table('faculty')->where('code', $request->faculty)->value('no');
            $d = DB::table('department')->where('code', $request->department)->value('no');
            Student::updateOrCreate(
                ['user_id' => strtoupper($request->id)],
                [
                    'last_name' => strtoupper($request->surname),
                    'first_name' => strtoupper($request->first_name),
                    'other_name' => strtoupper($request->middle_name),
                    'country' => strtoupper($request->country),
                    'lga_origin' => strtoupper($request->lga_origin),
                    'state_origin' => strtoupper($request->state_origin),
                    'kin_name' => strtoupper($request->kin_name),
                    'kin_phone' => strtoupper($request->kin_phone),
                    'gender' => strtoupper($request->gender),
                    'contact_phone' => strtoupper($request->contact_phone),
                    'level' => strtoupper($request->level),
                    'level_of_entry' => strtoupper($request->level_of_entry),
                    'mode_of_entry' => strtoupper($request->mode_of_entry),
                    'fullname' => strtoupper($request->first_name . ' ' . $request->surname . ' ' . $request->middle_name),
                    'faculty' => strtoupper($request->faculty),
                    'department' => strtoupper($request->department),
                    'program' => strtoupper($request->program),
                    'id_format' => '/' . str_pad($f, 2, '0', STR_PAD_LEFT) . '/' . str_pad($d, 2, '0', STR_PAD_LEFT) . '/',
                    'issue_date' => $request->issue_date,
                    'expire_date' => $request->expire_date,
                ]
            );
            $username = DB::table('students')->where('user_id', strtoupper($request->id))->value('username');
            DB::table('session_history')->where(['username' => $username, 'session' => session('system_session')])->update([
                'level' => strtoupper($request->level)
            ]);
            User::updateOrCreate(
                ['id' => strtoupper($request->id)],
                [
                    'gender' => strtoupper($gender),
                    'level' => strtoupper($request->level),
                    'faculty' => strtoupper($request->faculty),
                    'program' => strtoupper($request->program),
                ]
            );

            if ($request->file('passport_pic')) {
                $dot = $request->file('passport_pic')->getClientOriginalExtension();
                $request->file('passport_pic')->storeAs('passport_pic', $request->id . '.' . $dot, 'public');

                $applicant = Student::where(['user_id' => $request->id])->update([
                    'passport_pic' => $request->id . '.' . $dot
                ]);
            }

            if ($request->file('passport_sign')) {
                $dot = $request->file('passport_sign')->getClientOriginalExtension();
                $request->file('passport_sign')->storeAs('passport_sign', $request->id . '.' . $dot, 'public');

                $applicant = Student::where(['user_id' => $request->id])->update([
                    'passport_sign' => $request->id . '.' . $dot
                ]);
            }
        }
        return redirect()->back()->with('success', 'Done!!!');
    }

    /**
     * Process a profile photo and return a short-lived preview token.
     * The processed file is kept outside the student's permanent record until
     * the profile form is submitted.
     */
    public function previewProfilePhoto(Request $request, ProfilePhotoProcessor $photoProcessor)
    {
        if (!session()->has('log')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->validate([
            'picture' => 'nullable|file|image|mimes:jpeg,jpg,png|max:5120',
        ]);

        $student = Student::where('user_id', session('id'))->firstOrFail();
        $disk = Storage::disk('public');
        $disk->makeDirectory('picture/previews');

        // Remove abandoned previews so repeated attempts do not fill storage.
        foreach ($disk->files('picture/previews') as $file) {
            if ($disk->lastModified($file) < now()->subMinutes(30)->timestamp) {
                $disk->delete($file);
            }
        }

        $storedPicture = $student->picture;
        if (!$storedPicture) {
            $storedPicture = DocumentUpload::where('user_id', session('id'))
                ->where('doc_type', 'passport_photo')
                ->value('file_path');
        }

        $path = $request->hasFile('picture')
            ? $photoProcessor->process($request->file('picture'), 'picture/previews')
            : $photoProcessor->processStored($storedPicture, 'picture/previews');

        $token = Str::random(64);
        Cache::put('student.photo-preview.' . $token, [
            'student_id' => $student->id,
            'user_id' => session('id'),
            'path' => $path,
            'source' => $request->hasFile('picture') ? 'upload' : 'current',
        ], now()->addMinutes(15));

        return response()->json([
            'token' => $token,
            'preview' => 'data:image/jpeg;base64,' . base64_encode($disk->get($path)),
            'expires_in' => 900,
        ]);
    }

    /**
     * Generate the student's information-rich biodata PDF. The current
     * session's registered courses are included when they exist.
     */
    public function downloadStudentBioDataPdf(Request $request, ?string $studentId = null)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Student-facing biodata/course-registration prints must identify the
        // academic session explicitly. Administrator downloads for a selected
        // student retain the current session as a safe compatibility fallback.
        $selectedSession = trim((string) $request->query('session', ''));
        $sessionExists = $selectedSession !== ''
            && DB::table('session')->where('title', $selectedSession)->exists();
        if (!$studentId && !$sessionExists) {
            return redirect('/profile')->with('error', 'Select an academic session before printing your BIO Data/Course Registration.');
        }

        $student = $studentId
            ? Student::where('id', $studentId)->first()
            : Student::where('user_id', session('id'))->first();
        if (!$student) {
            return redirect('/profile')->with('error', 'Student profile could not be found.');
        }
        // Use the selected student's account when an administrator generates a PDF.
        $studentUserId = $student->user_id ?: session('id');

        $identity = strtoupper((string) ($student->username ?: session('username')));
        if (str_contains($identity, 'PG') || str_contains(strtoupper((string) session('faculty')), '.PG')) {
            return view('pdf/pg student info', ['id' => $student->id]);
        }

        $toDataUri = static function (?string $path): ?string {
            if (!$path || !is_file($path) || !is_readable($path)) {
                return null;
            }

            $mime = @mime_content_type($path) ?: 'image/jpeg';
            return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
        };

        $photoData = null;
        $photoCandidates = [];
        if (!empty($student->picture)) {
            $photoCandidates[] = public_path('storage/picture/' . $student->picture);
            $photoCandidates[] = public_path('storage/' . $student->picture);
        }

        $applicantDocuments = DocumentUpload::where('user_id', $studentUserId)->get()->keyBy('doc_type');
        $studentDocuments = StudentDocument::where('user_id', $studentUserId)->get()->keyBy('doc_type');
        $documentRecords = $applicantDocuments->merge($studentDocuments)->keyBy('doc_type');

        foreach (['passport_photo', 'passport_photograph'] as $passportType) {
            $passportPath = $documentRecords->get($passportType)?->file_path;
            if ($passportPath) {
                $photoCandidates[] = public_path('storage/' . $passportPath);
            }
        }
        foreach ($photoCandidates as $candidate) {
            $photoData = $toDataUri($candidate);
            if ($photoData) {
                break;
            }
        }

        $signatureData = !empty($student->signiture)
            ? $toDataUri(public_path('storage/signature/' . $student->signiture))
            : null;

        $programRow = DB::table('program')->where('code', $student->program)->first();
        $programTitle = $programRow?->title ?: $student->program;
        $facultyTitle = DB::table('faculty')->where('code', $student->faculty)->value('title') ?: $student->faculty;
        $departmentTitle = DB::table('department')->where('code', $student->department)->value('title') ?: $student->department;
        $siwesBank = $student->username
            ? DB::table('siwes')->where('username', $student->username)->first()
            : null;

        $bankDetails = [
            ['label' => 'Bank name', 'value' => $student->bank_name ?: ($siwesBank->bank_name ?? 'Not provided')],
            ['label' => 'Bank code', 'value' => $student->bank_code ?: ($siwesBank->bank_code ?? 'Not provided')],
            ['label' => 'Account number', 'value' => $student->account_number ?: ($siwesBank->account_number ?? 'Not provided')],
            ['label' => 'Sort code', 'value' => $student->sort_code ?: ($siwesBank->sort_code ?? 'Not provided')],
        ];

        $formatDate = static function ($value): string {
            if (empty($value) || $value === '1970-01-01') {
                return 'Not provided';
            }
            try {
                return \Carbon\Carbon::parse($value)->format('d/m/Y');
            } catch (\Throwable $e) {
                return (string) $value;
            }
        };

        $fullName = trim(implode(' ', array_filter([
            $student->first_name,
            $student->last_name,
            $student->other_name,
        ])));
        $currentSession = $sessionExists
            ? $selectedSession
            : (string) (session('system_session') ?: DB::table('session')->where('status', '1')->value('title'));
        $currentCourses = collect();
        if ($currentSession !== '' && $student->username) {
            $currentCourses = DB::table('student_course_registration')
                ->where('username', $student->username)
                ->where('session', $currentSession)
                ->orderBy('level')
                ->orderBy('semester')
                ->orderBy('code')
                ->get();

            $courseCodes = $currentCourses->pluck('code')->filter()->unique()->values();
            $courseTitles = $courseCodes->isNotEmpty()
                ? DB::table('course')->whereIn('code', $courseCodes)->pluck('title', 'code')
                : collect();
            $currentCourses->each(function ($course) use ($courseTitles) {
                $course->course_title = $courseTitles[$course->code] ?? $course->code;
            });
        }
        $courseGroups = $currentCourses->groupBy(function ($course) {
            return strtoupper(trim((string) ($course->semester ?: 'OTHER')));
        });

        $documentLabels = [
            'jamb_result' => 'JAMB result',
            'ssce_result' => 'SSCE result (1st sitting)',
            'ssce_result_2' => 'SSCE result (2nd sitting)',
            'birth_certificate' => 'Birth certificate',
            'nin_document' => 'NIN document',
            'jamb_admission' => 'JAMB admission letter',
            'primary_cert' => 'Primary school certificate',
            'indigine' => 'Indigene certificate',
            'direct_entry_cert' => 'Direct Entry certificate',
        ];
        $documentChecklist = [];
        foreach ($documentLabels as $type => $label) {
            $documentChecklist[] = [
                'label' => $label,
                'uploaded' => $documentRecords->has($type),
            ];
        }
        $documentChecklist[] = ['label' => 'Passport photograph', 'uploaded' => (bool) $photoData];
        $documentChecklist[] = ['label' => 'Digital signature', 'uploaded' => (bool) $signatureData];

        $hostel = $student->username
            ? DB::table('hostel')->where('occupant', $student->username)->orderByDesc('id')->first()
            : null;

        $sections = [
            'Personal information' => [
                ['label' => 'Full name', 'value' => $fullName ?: 'Not provided'],
                ['label' => 'Student ID', 'value' => $student->username ?: 'Not provided'],
                ['label' => 'JAMB number', 'value' => $student->jamb_no ?: 'Not provided'],
                ['label' => 'Gender', 'value' => $student->gender ?: 'Not provided'],
                ['label' => 'Date of birth', 'value' => $formatDate($student->date_of_birth)],
                ['label' => 'Marital status', 'value' => $student->marital_status ?: 'Not provided'],
                ['label' => 'Religion', 'value' => $student->religion ?: 'Not provided'],
                ['label' => 'Nationality', 'value' => $student->country ?: 'Not provided'],
                ['label' => 'State of origin', 'value' => $student->state_origin ?: 'Not provided'],
                ['label' => 'LGA of origin', 'value' => $student->lga_origin ?: 'Not provided'],
                ['label' => 'Blood group', 'value' => $student->blood_group ?: 'Not provided'],
                ['label' => 'Genotype', 'value' => $student->genotype ?: 'Not provided'],
            ],
            'Academic information' => [
                ['label' => 'Faculty', 'value' => $facultyTitle ?: 'Not provided'],
                ['label' => 'Department', 'value' => $departmentTitle ?: 'Not provided'],
                ['label' => 'Programme', 'value' => $programTitle ?: 'Not provided'],
                ['label' => 'Award', 'value' => $programRow?->award ?: 'Not provided'],
                ['label' => 'Mode of entry', 'value' => $student->mode_of_entry ?: 'Not provided'],
                ['label' => 'Entry session', 'value' => $student->session_of_entry ?: 'Not provided'],
                ['label' => 'Level at entry', 'value' => $student->level_of_entry ?: 'Not provided'],
                ['label' => 'Current level', 'value' => $student->level ?: 'Not provided'],
                ['label' => 'Programme duration', 'value' => $student->duration ? $student->duration . ' years' : 'Not provided'],
                ['label' => 'Registration date', 'value' => $formatDate($student->created_at)],
            ],
            'Contact information' => [
                ['label' => 'Phone', 'value' => $student->contact_phone ?: 'Not provided'],
                ['label' => 'Email', 'value' => $student->contact_email ?: 'Not provided'],
                ['label' => 'Current address', 'value' => $student->contact_address ?: 'Not provided'],
                ['label' => 'Permanent phone', 'value' => $student->home_phone ?: 'Not provided'],
                ['label' => 'Permanent email', 'value' => $student->home_email ?: 'Not provided'],
                ['label' => 'Permanent address', 'value' => $student->home_address ?: 'Not provided'],
            ],
            'Parent and sponsor information' => [
                ['label' => 'Father', 'value' => $student->father_name ?: 'Not provided'],
                ['label' => 'Father phone', 'value' => $student->father_phone ?: 'Not provided'],
                ['label' => 'Father address', 'value' => $student->father_address ?: 'Not provided'],
                ['label' => 'Mother', 'value' => $student->mother_name ?: 'Not provided'],
                ['label' => 'Mother phone', 'value' => $student->mother_phone ?: 'Not provided'],
                ['label' => 'Mother address', 'value' => $student->mother_address ?: 'Not provided'],
                ['label' => 'Sponsor type', 'value' => $student->sponsor_type ?: 'Not provided'],
                ['label' => 'Sponsor name', 'value' => $student->sponsor_name ?: 'Not provided'],
                ['label' => 'Sponsor phone', 'value' => $student->sponsor_phone ?: 'Not provided'],
                ['label' => 'Sponsor address', 'value' => $student->sponsor_address ?: 'Not provided'],
            ],
            'Next of kin' => [
                ['label' => 'Name', 'value' => $student->kin_name ?: 'Not provided'],
                ['label' => 'Phone', 'value' => $student->kin_phone ?: 'Not provided'],
                ['label' => 'Email', 'value' => $student->kin_email ?: 'Not provided'],
                ['label' => 'Address', 'value' => $student->kin_address ?: 'Not provided'],
            ],
        ];

        $logoData = $toDataUri(public_path('uploads/logo.png'));
        $html = View::make('pdf.student-bio-data', [
            'student' => $student,
            'fullName' => $fullName,
            'logoData' => $logoData,
            'photoData' => $photoData,
            'signatureData' => $signatureData,
            'sections' => $sections,
            'bankDetails' => $bankDetails,
            'documentChecklist' => $documentChecklist,
            'hostel' => $hostel,
            'currentSession' => $currentSession,
            'courseGroups' => $courseGroups,
            'currentCourseCount' => $currentCourses->count(),
            'facultyTitle' => $facultyTitle,
            'departmentTitle' => $departmentTitle,
            'programTitle' => $programTitle,
        ])->render();

        $options = new Options();
        $options->set([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Arial',
            'chroot' => [public_path(), storage_path('app/public'), base_path()],
            'tempDir' => storage_path('app/dompdf'),
            'fontCache' => storage_path('fonts'),
            'fontDir' => storage_path('fonts'),
        ]);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'student_biodata_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $student->username ?: $student->id) . '.pdf';
        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
    public function updateProfile(Request $request)
    {
        $createdFiles = [];
        $replacedFiles = [];
        try {
            $response = DB::transaction(function () use ($request, &$createdFiles, &$replacedFiles) {
                return $this->persistStudentProfile($request, $createdFiles, $replacedFiles);
            });
        } catch (\Throwable $exception) {
            foreach ($createdFiles as $path) {
                try { Storage::disk('public')->delete($path); } catch (\Throwable $ignored) {}
            }
            if ($exception instanceof ValidationException) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Please check the items below.', 'errors' => $exception->errors()], 422);
                }
                return redirect('/profile?mode=edit&required=1')->withInput()->withErrors($exception->errors());
            }
            if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface || $exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $exception;
            }
            Log::error('Student profile save failed', ['user_id' => session('id'), 'exception' => $exception]);
            $message = 'Your profile could not be saved. No changes were saved. Please try again. If this continues, contact ICT support.';
            return $request->expectsJson()
                ? response()->json(['message' => $message], 500)
                : redirect('/profile?mode=edit&required=1')->withInput()->with('error', $message);
        }
        // Keep old documents and the reusable photo preview until every database write succeeds.
        foreach ($replacedFiles as $path) {
            try { Storage::disk('public')->delete($path); } catch (\Throwable $exception) {
                Log::warning('Old profile file cleanup failed', ['user_id' => session('id')]);
            }
        }
        if ($replacedFiles && $request->filled('processed_photo_token')) {
            Cache::forget('student.photo-preview.' . $request->processed_photo_token);
        }
        return $response;
    }

    private function persistStudentProfile(Request $request, array &$createdFiles, array &$replacedFiles)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $isSubmit = $request->input('profile_action') === 'submit' || $request->boolean('submit_profile');

        $student = Student::where('user_id', session('id'))->lockForUpdate()->firstOrFail();
        // Match student login, access middleware and the admin completion filter.
        // The general settings session can already be ahead for new admissions.
        $profileSession = DB::table('session')->where('status', '1')->value('title');
        if (!$profileSession) {
            throw ValidationException::withMessages(['profile' => 'The current student session has not been set. Please contact ICT support before submitting your profile.']);
        }
        if (session('accType') === 'Student') {
            $submitted = $student->profile_status === 'submitted'
                && !empty($student->profile_submitted_at);
            abort_if(!$submitted && (int) SystemSettingsController::get('student_profile_update_enabled', '1') === 2, 403,
                'The student record update deadline has expired. Please contact Student Affairs.');
        }

        $required = $isSubmit ? 'required' : 'nullable';
        $modeInput = strtoupper(trim((string) $request->input('mode_of_entry', '')));
        if ($modeInput === 'DIRECT ENTRY') {
            $modeInput = 'DE';
        }
        if ($modeInput !== '') {
            $request->merge(['mode_of_entry' => $modeInput]);
        }

        $request->validate([
            // Student IDs in the UG database include legacy formats as well as
            // UUIDs; ownership is checked immediately below before updating.
            'id' => 'required|string|max:100',
            'jamb_no' => $required . '|string|max:100',
            'surname' => $required . '|string|max:100',
            'first_name' => $required . '|string|max:100',
            'gender' => $required . '|string|max:20',
            'date_of_birth' => $required . '|date',
            'place_of_birth' => $required . '|string|max:150',
            'country' => $required . '|string|max:100',
            'state_origin' => $required . '|string|max:100',
            'lga_origin' => $required . '|string|max:100',
            'marital_status' => $required . '|string|max:50',
            'maiden_name' => $required . '|string|max:150',
            'religion' => $required . '|string|max:100',
            'nin' => $required . '|string|max:30',
            'level' => $required . '|string|regex:/^[0-9]{3}$/',
            'home_address' => $required . '|string|max:500',
            'home_phone' => $required . '|string|max:30',
            'home_email' => $required . '|email|max:150',
            'contact_address' => $required . '|string|max:500',
            'contact_phone' => $required . '|string|max:30',
            'kin_name' => $required . '|string|max:150',
            'kin_address' => $required . '|string|max:500',
            'kin_phone' => $required . '|string|max:30',
            'kin_email' => $required . '|email|max:150',
            'sponsor_type' => $required . '|string|max:100',
            'sponsor_name' => $required . '|string|max:150',
            'sponsor_address' => $required . '|string|max:500',
            'sponsor_phone' => $required . '|string|max:30',
            'mother_name' => $required . '|string|max:150',
            'mother_address' => $required . '|string|max:500',
            'mother_phone' => $required . '|string|max:30',
            'father_name' => $required . '|string|max:150',
            'father_address' => $required . '|string|max:500',
            'father_phone' => $required . '|string|max:30',
            'mode_of_entry' => $required . '|in:UTME,DE',
            'picture' => 'nullable|file|image|mimes:jpeg,jpg,png|max:5120',
            'processed_photo_token' => 'nullable|string|max:100',
            'signiture' => 'nullable|file|image|mimes:png,jpeg,jpg|max:2048',
            'jamb_result' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'ssce_result' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'ssce_result_2' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'birth_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'direct_entry_cert' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'nin_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'jamb_admission' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'primary_cert' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            'indigine' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:400',
            // Bank details follow the same fields used by the SIWES form.
            'bank_name' => $required . '|string|max:255',
            'bank_code' => $required . '|string|max:20',
            'account_number' => $required . '|string|max:40',
            'sort_code' => 'nullable|string|max:40',
        ]);

        // If the browser reported that a document was selected but PHP
        // received no usable file at all, the request was commonly rejected
        // by an upload-size/server limit. Do not continue with a misleading
        // success redirect; return a visible explanation instead.
        if ($request->boolean('document_upload_attempt') && count($request->allFiles()) === 0) {
            throw ValidationException::withMessages(['documents' => 'The selected document did not reach the server. Choose the file again and retry. Documents must be PDF, JPG, JPEG or PNG and no larger than 400 KB.']);
        }

        $student = Student::where('id', $request->id)
            ->where('user_id', session('id'))
            ->firstOrFail();

        if ($isSubmit) {
            $this->ensureRequiredStudentDocuments($request, $student);
        }

        $selectedMode = $request->filled('mode_of_entry') ? strtoupper(trim((string) $request->input('mode_of_entry'))) : strtoupper(trim((string) $student->mode_of_entry));
        $selectedLevel = $request->filled('level')
            ? trim((string) $request->input('level'))
            : trim((string) $student->level);
        $isNigerian = in_array(strtoupper(trim((string) $request->input('country'))), ['NIGERIA', 'NIGERIAN'], true);
        $ninValue = trim((string) $request->input('nin', ''));
        $existingNin = trim((string) $student->nin);
        $existingNinCanonical = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $existingNin));

        // Profile editing is the authorised correction workflow: a student may
        // replace an incorrectly saved NIN here. The dedicated NIN validation
        // page remains a confirmation-only workflow and still requires the
        // value already recorded on the portal.
        $ninValueToStore = $ninValue !== ''
            ? ($isNigerian ? preg_replace('/\D+/', '', $ninValue) : strtoupper($ninValue))
            : ($existingNinCanonical !== '' ? $existingNinCanonical : null);

        if ($ninValue !== '') {
            if ($isNigerian && !preg_match('/^\d{11}$/', $ninValue)) {
                throw ValidationException::withMessages(['nin' => 'Enter a valid Nigerian NIN containing exactly 11 digits.']);
            }
            $canonicalNin = strtoupper(preg_replace('/[^A-Z0-9]/', '', $ninValue));
            $duplicateNin = Student::where('id', '!=', $student->id)
                ->whereNotNull('nin')
                ->whereRaw("UPPER(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(nin), ' ', ''), '-', ''), '/', ''), '.', '')) = ?", [$canonicalNin])
                ->exists();
            if ($duplicateNin) {
                throw ValidationException::withMessages(['nin' => 'This NIN is already linked to another student record. Check the number and try again.']);
            }
        }
        if ($isNigerian && ($isSubmit || $request->filled('state_origin') || $request->filled('lga_origin'))) {
            $locations = $this->nigeriaLocationMap();
            $stateKey = collect(array_keys($locations))->first(fn ($name) => strtoupper($name) === strtoupper(trim((string) $request->input('state_origin'))));
            if (!$stateKey) {
                throw ValidationException::withMessages(['state_origin' => 'Select a valid Nigerian state of origin.']);
            }
            $lga = trim((string) $request->input('lga_origin'));
            $validLga = collect($locations[$stateKey] ?? [])->first(fn ($name) => strtoupper($name) === strtoupper($lga));
            if (!$validLga) {
                throw ValidationException::withMessages(['lga_origin' => 'Select a valid LGA for the selected state.']);
            }
        }
        $pictureValue = null;
        $pictureWasNewUpload = false;
        if ($request->filled('processed_photo_token')) {
            $preview = Cache::get('student.photo-preview.' . $request->processed_photo_token);
            $disk = Storage::disk('public');
            if (!$preview || $preview['student_id'] !== $student->id || $preview['user_id'] !== session('id') || !$disk->exists($preview['path'])) {
                throw ValidationException::withMessages(['picture' => 'Your photo preview has expired. Process the photo again before saving.']);
            }
            if ($isSubmit && ($preview['source'] ?? null) !== 'upload') {
                throw ValidationException::withMessages(['picture' => 'Upload and prepare a new passport photograph. Your existing photo cannot be reused for this profile submission.']);
            }
            $pictureWasNewUpload = ($preview['source'] ?? null) === 'upload';
            $storedPath = 'picture/processed/' . Str::uuid() . '.jpg';
            $disk->makeDirectory('picture/processed');
            $createdFiles[] = $storedPath;
            if (!$disk->copy($preview['path'], $storedPath)) {
                throw ValidationException::withMessages(['picture' => 'Your photograph could not be saved. Please try again or contact ICT support.']);
            }
            $pictureValue = 'processed/' . basename($storedPath);
            $replacedFiles[] = $preview['path'];
        } elseif ($request->hasFile('picture')) {
            throw ValidationException::withMessages(['picture' => 'Process the selected photo and review the preview before saving.']);
        }

        if ($request->file('signiture')) {
            $dot = $request->file('signiture')->getClientOriginalExtension();
            $signatureName = session('id') . '_' . Str::uuid() . '.' . $dot;
            $createdFiles[] = 'signature/' . $signatureName;
            if (!$request->file('signiture')->storeAs('signature', $signatureName, 'public')) {
                throw ValidationException::withMessages(['signiture' => 'Your signature could not be saved. Please try again or contact ICT support.']);
            }

            Student::where(['id' => $student->id])->update([
                'signiture' => $signatureName
            ]);
        }

        if ($pictureValue) {
            $pictureUpdate = ['picture' => $pictureValue];
            if ($pictureWasNewUpload) {
                $pictureUpdate['profile_photo_updated_at'] = now();
            }
            Student::where(['id' => $student->id])->update($pictureUpdate);
        }

        Student::where('id', $student->id)->update(
            [
                'user_id' => session('id'),
                'last_name' => strtoupper((string) $request->surname),
                'first_name' => strtoupper((string) $request->first_name),
                'other_name' => strtoupper((string) $request->other_name),
                'fullname' => strtoupper($request->first_name . ' ' . $request->surname . ' ' . $request->other_name),
                'mode_of_entry' => $selectedMode,
                 // Level changes affect only the student master record. This
                 // profile workflow deliberately does not write session_history.
                 'level' => $selectedLevel,
                'gender' => strtoupper((string) $request->gender),
                'jamb_no' => $request->jamb_no,
                'date_of_birth' => strtoupper((string) $request->date_of_birth),
                'place_of_birth' => strtoupper((string) $request->place_of_birth),
                'country' => strtoupper((string) $request->country),
                'state_origin' => strtoupper((string) $request->state_origin),
                'lga_origin' => $request->lga_origin,
                'marital_status' => strtoupper((string) $request->marital_status),
                'maiden_name' => strtoupper((string) $request->maiden_name),
                'religion' => strtoupper((string) $request->religion),
                'nin' => $ninValueToStore,
                'health_status' => strtoupper((string) $request->health_status),
                'physical_challenge' => strtoupper((string) $request->physical_challenge),
                'hobbies' => strtoupper((string) $request->hobbies),
                'blood_group' => strtoupper((string) $request->blood_group),
                'room' => strtoupper((string) $request->room),
                'hall' => strtoupper((string) $request->hall),
                'games' => strtoupper((string) $request->games),
                'genotype' => strtoupper((string) $request->genotype),
                'highest_qualification' => strtoupper((string) $request->highest_qualification),
                'home_address' => strtoupper((string) $request->home_address),
                'home_phone' => strtoupper((string) $request->home_phone),
                'home_email' => strtolower((string) $request->home_email),
                'contact_address' => strtoupper((string) $request->contact_address),
                'contact_phone' => strtoupper((string) $request->contact_phone),
                'contact_email' => strtolower((string) $request->contact_email),
                'bank_name' => $request->filled('bank_name') ? strtoupper(trim($request->bank_name)) : null,
                'bank_code' => $request->filled('bank_code') ? trim($request->bank_code) : null,
                'account_number' => $request->filled('account_number') ? trim($request->account_number) : null,
                'sort_code' => $request->filled('sort_code') ? trim($request->sort_code) : null,
                'kin_name' => strtoupper((string) $request->kin_name),
                'kin_address' => strtoupper((string) $request->kin_address),
                'kin_phone' => strtoupper((string) $request->kin_phone),
                'kin_email' => strtolower((string) $request->kin_email),
                'sponsor_type' => strtoupper((string) $request->sponsor_type),
                'sponsor_name' => strtoupper((string) $request->sponsor_name),
                'sponsor_address' => strtoupper((string) $request->sponsor_address),
                'sponsor_phone' => strtoupper((string) $request->sponsor_phone),
                'sponsor_email' => strtolower((string) $request->sponsor_email),
                'mother_name' => strtoupper((string) $request->mother_name),
                'mother_address' => strtoupper((string) $request->mother_address),
                'mother_phone' => strtoupper((string) $request->mother_phone),
                'mother_email' => strtolower((string) $request->mother_email),
                'father_name' => strtoupper((string) $request->father_name),
                'father_address' => strtoupper((string) $request->father_address),
                'father_phone' => strtoupper((string) $request->father_phone),
                'father_email' => strtolower((string) $request->father_email),
                'update_profile' => 1
            ]
        );

        $this->saveStudentDocuments($request, $student, $createdFiles, $replacedFiles);

        // Mark the workflow only after document storage succeeds, so a failed
        // upload can never unlock a student accidentally.
        // A student who has already completed the mandatory profile update
        // may correct permitted details without being pushed back into draft
        // status. Academic level is still read-only and is never changed here.
        $keepSubmittedProfile = ($student->profile_status === 'submitted' && !empty($student->profile_submitted_at));
        $profileRemainsSubmitted = $isSubmit || $keepSubmittedProfile;
        Student::where('id', $student->id)->update([
            'profile_status' => $profileRemainsSubmitted ? 'submitted' : 'draft',
            'profile_submitted_at' => $profileRemainsSubmitted ? ($student->profile_submitted_at ?: now()) : null,
            'profile_last_updated_at' => now(),
            'profile_submission_session' => $profileRemainsSubmitted ? ($student->profile_submission_session ?: $profileSession) : null,
            // A profile submission confirms the student's existing level for
            // the session; the level itself remains unchanged here.
            'profile_level_session' => $isSubmit ? $profileSession : $student->profile_level_session,
        ]);

        // Keep the legacy SIWES record aligned when it already exists. We do
        // not create a SIWES application from the profile page; students who
        // have not started SIWES still retain their bank details on students.
        if ($student->username && DB::table('siwes')->where('username', $student->username)->exists()) {
            DB::table('siwes')->where('username', $student->username)->update([
                'bank_name' => $request->filled('bank_name') ? strtoupper(trim($request->bank_name)) : null,
                'bank_code' => $request->filled('bank_code') ? trim($request->bank_code) : null,
                'account_number' => $request->filled('account_number') ? trim($request->account_number) : null,
                'sort_code' => $request->filled('sort_code') ? trim($request->sort_code) : null,
                'updated_at' => now(),
            ]);
        }

        $request->session()->put('update_profile', 1);
        $request->session()->put('lga', $request->lga_origin);
        $request->session()->put('state', strtoupper((string) $request->state_origin));
        if (!empty($request->father_phone)) {
            $activeProfile = 1;
        } else {
            $activeProfile = 0;
        }
        $request->session()->put('activeProfile', $activeProfile);

        // return redirect('student-details-pdf');
        $destination = $isSubmit ? '/profile' : '/profile?mode=edit&required=1';
        $message = $isSubmit ? 'Profile submitted successfully.' : 'Your progress and uploaded files have been saved. Complete the remaining items, then submit your profile.';
        $request->session()->flash('success', $message);
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'redirect' => url($destination)])
            : redirect($destination);
    }

    public function updateNin(Request $request)
    {
        if (!session()->has('log') || session('accType') !== 'Student') {
            return redirect('/');
        }

        if ((string) SystemSettingsController::get('student_nin_verification_enabled', '1') === '0') {
            return redirect('/dash')->with('success', 'NIN verification is not currently required.');
        }

        $request->validate([
            'nin' => ['required', 'regex:/^\d{11}$/'],
        ], [
            'nin.required' => 'Enter your 11-digit National Identification Number (NIN).',
            'nin.regex' => 'The NIN must contain exactly 11 digits.',
        ]);

        $nin = trim((string) $request->input('nin'));
        $cycle = max(1, (int) SystemSettingsController::get('student_nin_update_version', 1));

        DB::transaction(function () use ($nin, $cycle) {
            $student = Student::where('user_id', session('id'))->lockForUpdate()->firstOrFail();
            $existingNin = trim((string) $student->nin);
            $existingNinCanonical = preg_replace('/\D+/', '', $existingNin);

            // This is a confirmation step. If a NIN is already recorded on
            // the portal, the value supplied here must match it exactly after
            // formatting is removed; it cannot be replaced from this page.
            if ($existingNinCanonical !== '' && $nin !== $existingNinCanonical) {
                throw ValidationException::withMessages([
                    'nin' => 'The NIN entered does not match the NIN already saved on your student record. Use the same NIN or contact Student Affairs for help.',
                ]);
            }

            $duplicate = Student::where('id', '!=', $student->id)
                ->whereRaw("REPLACE(REPLACE(REPLACE(TRIM(nin), ' ', ''), '-', ''), '/', '') = ?", [$nin])
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'nin' => 'This NIN is already linked to another student account. Check the number and try again.',
                ]);
            }

            $student->forceFill([
                // Preserve the authoritative stored value when one exists;
                // otherwise this is the student's first NIN registration.
                'nin' => $existingNinCanonical !== '' ? $existingNinCanonical : $nin,
                'nin_update_version' => $cycle,
                'nin_updated_at' => now(),
            ])->save();
        });

        return redirect('/dash')->with('success', 'Your NIN was recorded securely. You can now use the student portal.');
    }

    private function nigeriaLocationMap(): array
    {
        static $locations;
        if (is_array($locations)) {
            return $locations;
        }

        $source = @file_get_contents(resource_path('views/includes/nigeria-states-lgas.blade.php'));
        if (!$source || !preg_match('/var\\s+nigeriaLGAs\\s*=\\s*(\\{.*?\\});/s', $source, $matches)) {
            return $locations = [];
        }

        $locations = json_decode($matches[1], true);
        return is_array($locations) ? $locations : [];
    }

    private function hasNewUploadedPhotoPreview(Request $request, Student $student): bool
    {
        $token = trim((string) $request->input('processed_photo_token', ''));
        if ($token === '') {
            return false;
        }

        $preview = Cache::get('student.photo-preview.' . $token);
        $disk = Storage::disk('public');

        return is_array($preview)
            && ($preview['student_id'] ?? null) === $student->id
            && ($preview['user_id'] ?? null) === session('id')
            && ($preview['source'] ?? null) === 'upload'
            && !empty($preview['path'])
            && $disk->exists($preview['path']);
    }

    private function profilePhotoUpdatedForCurrentSubmission(Student $student): bool
    {
        if (empty($student->profile_photo_updated_at)) {
            return false;
        }

        if (empty($student->profile_submitted_at)) {
            return true;
        }

        return \Carbon\Carbon::parse($student->profile_photo_updated_at)
            ->greaterThan(\Carbon\Carbon::parse($student->profile_submitted_at));
    }
    private function ensureRequiredStudentDocuments(Request $request, Student $student): void
    {
        $disk = Storage::disk('public');
        $storedTypes = StudentDocument::where('user_id', session('id'))
            ->get(['doc_type', 'file_path'])
            ->filter(fn ($document) => !empty($document->file_path) && $disk->exists($document->file_path))
            ->pluck('doc_type')
            ->all();
        $applicantTypes = DocumentUpload::where('user_id', session('id'))
            ->get(['doc_type', 'file_path'])
            ->filter(fn ($document) => !empty($document->file_path) && $disk->exists($document->file_path))
            ->pluck('doc_type')
            ->all();
        $availableTypes = array_unique(array_merge($storedTypes, $applicantTypes));

        $required = [
            'jamb_result' => 'JAMB Result',
            'ssce_result' => 'SSCE Result (1st Sitting)',
            'birth_certificate' => 'Birth Certificate',
            'nin_document' => 'NIN Document',
            'jamb_admission' => 'JAMB Admission Letter',
            'indigine' => 'Indigene Certificate',
        ];

        $entryMode = strtoupper(trim((string) $request->input('mode_of_entry', $student->mode_of_entry)));
        if (in_array($entryMode, ['DE', 'DIRECT ENTRY'], true)) {
            $required['direct_entry_cert'] = 'Direct Entry Certificate';
        }

        $profileAlreadySubmitted = $student->profile_status === 'submitted'
            && !empty($student->profile_submitted_at);
        $hasStoredPhotoForCurrentSubmission = ($profileAlreadySubmitted || $this->profilePhotoUpdatedForCurrentSubmission($student))
            && !empty($student->picture)
            && $disk->exists('picture/' . $student->picture);
        $hasNewUploadedPhoto = $this->hasNewUploadedPhotoPreview($request, $student)
            || $hasStoredPhotoForCurrentSubmission;
        if (!$hasNewUploadedPhoto) {
            $required['picture'] = 'New Passport Photograph';
        }

        $storedSignatureIsValid = !empty($student->signiture)
            && Storage::disk('public')->exists('signature/' . $student->signiture);
        $newSignatureIsValid = $request->hasFile('signiture')
            && $request->file('signiture')->isValid();
        $hasSignature = $storedSignatureIsValid || $newSignatureIsValid;
        if (!$hasSignature) {
            $required['signiture'] = 'Digital Signature';
        }

        $missing = [];
        foreach ($required as $field => $label) {
            $hasNewFile = $field === 'picture'
                ? $this->hasNewUploadedPhotoPreview($request, $student)
                : ($request->hasFile($field) && $request->file($field)->isValid());
            $hasStoredFile = $field === 'picture'
                ? $hasStoredPhotoForCurrentSubmission
                : ($field === 'signiture' ? $hasSignature : in_array($field, $availableTypes, true));

            if (!$hasNewFile && !$hasStoredFile) {
                $missing[] = $label;
            }
        }

        if ($missing) {
            throw ValidationException::withMessages([
                'documents' => 'Please upload the following required documents: ' . implode(', ', $missing) . '.',
            ]);
        }
    }

    private function saveStudentDocuments(Request $request, Student $student, array &$createdFiles, array &$replacedFiles): void
    {
        $documentFields = [
            'jamb_result',
            'ssce_result',
            'ssce_result_2',
            'birth_certificate',
            'direct_entry_cert',
            'nin_document',
            'jamb_admission',
            'primary_cert',
            'indigine',
        ];
        $disk = Storage::disk('public');
        $directory = 'student-documents/' . session('id');

        // The public disk is backed by the attached storage volume in
        // production. Create the student's directory explicitly before the
        // first write so a missing mount subdirectory cannot be mistaken for
        // a successful save.
        try {
            $disk->makeDirectory($directory);
            $directoryPath = method_exists($disk, 'path') ? $disk->path($directory) : null;
            if (!$disk->exists($directory) || ($directoryPath && !is_writable($directoryPath))) {
                throw new \RuntimeException('The student document directory is not writable.');
            }
        } catch (\Throwable $exception) {
            Log::error('Student document directory unavailable', [
                'student_id' => $student->id,
                'user_id' => session('id'),
                'directory' => $directory,
                'exception' => $exception,
            ]);

            throw ValidationException::withMessages([
                'documents' => 'The document storage is temporarily unavailable. No file was saved. Please try again shortly or contact ICT support.',
            ]);
        }

        foreach ($documentFields as $docType) {
            // Symfony keeps an UploadedFile with an upload error in the
            // request file bag, but Laravel's hasFile() returns false for it.
            // Check the bag first so oversized, interrupted, or otherwise
            // rejected uploads never fall through as a silent success.
            if ($request->files->has($docType)) {
                $uploaded = $request->files->get($docType);
                // Empty file inputs are represented as null and are normal;
                // only an actual uploaded file with an error is actionable.
                if (is_object($uploaded) && method_exists($uploaded, 'isValid') && !$uploaded->isValid()) {
                    $errorCode = method_exists($uploaded, 'getError')
                        ? (int) $uploaded->getError()
                        : UPLOAD_ERR_NO_FILE;
                    $reason = match ($errorCode) {
                        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'the file is larger than the allowed limit',
                        UPLOAD_ERR_PARTIAL => 'the upload was interrupted before it finished',
                        UPLOAD_ERR_NO_TMP_DIR => 'the server temporary upload directory is unavailable',
                        UPLOAD_ERR_CANT_WRITE => 'the server could not write the uploaded file',
                        UPLOAD_ERR_EXTENSION => 'a server extension stopped the upload',
                        default => 'the file could not be read',
                    };

                    throw ValidationException::withMessages([
                        $docType => 'The ' . ucwords(str_replace('_', ' ', $docType)) . ' was not uploaded because ' . $reason . '. Please choose a PDF, JPG, JPEG, or PNG file of 400 KB or less and try again.',
                    ]);
                }
            }

            if (!$request->hasFile($docType)) {
                continue;
            }

            $file = $request->file($docType);
            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $fileName = $docType . '_' . Str::uuid() . ($extension ? '.' . $extension : '');
            $createdFiles[] = $directory . '/' . $fileName;
            try {
                $filePath = $file->storeAs($directory, $fileName, 'public');
            } catch (\Throwable $exception) {
                Log::error('Student document upload failed', [
                    'student_id' => $student->id,
                    'user_id' => session('id'),
                    'document_type' => $docType,
                    'directory' => $directory,
                    'exception' => $exception,
                ]);

                throw ValidationException::withMessages([
                    $docType => 'The ' . ucwords(str_replace('_', ' ', $docType)) . ' could not be saved to the document storage. No changes were made for this file. Please try again.',
                ]);
            }

            if (!$filePath) {
                throw ValidationException::withMessages([
                    $docType => 'The document could not be saved. Please try again.',
                ]);
            }

            $existing = StudentDocument::where('user_id', session('id'))
                ->where('doc_type', $docType)
                ->first();

            StudentDocument::updateOrCreate(
                [
                    'user_id' => (string) session('id'),
                    'doc_type' => $docType,
                ],
                [
                    'student_id' => $student->id,
                    'file_path' => $filePath,
                    'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'uploaded_at' => now(),
                ]
            );

            if ($existing && $existing->file_path !== $filePath) {
                $replacedFiles[] = $existing->file_path;
            }
        }
    }

    public function updateStudentLevel(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Level changes are now controlled by Academic Records. This legacy
        // endpoint remains for old links, but deliberately performs no write.
        return redirect()->back()->with('error', 'Academic level changes are managed by Academic Records and cannot be made from the student portal.');
    }

    public function deleteStudent(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        Student::where('id', $request->id)->delete();
        return redirect()->back()->with('success', 'Deleted successfully.');
    }

    public function resetStudent(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        Student::where('id', $request->id)->update([
            'id_no' => '0',
            'username' => null,
        ]);
        return redirect()->back()->with('success', 'Reset successfully');
    }

    public function electionStudent(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $status = DB::table('users')->where('id', $request->id)->select('status')->value('status');
        $id = DB::table('users')->where('id', $request->id)->select('id')->value('id');
        if ($id > 0) {
            if ($status == 1) {
                Student::where('user_id', $request->id)->update([
                    'vflag' => $request->vflag
                ]);
            } elseif ($status == 0) {
                return redirect()->back()->with('error', 'Inactive Student');
            } else {
                return redirect()->back()->with('error', 'Something went wrong');
            }
        } else {
            return redirect()->back()->with('error', 'Record Not Found!!!');
        }

        return redirect()->back()->with('success', 'Done!!!');
    }

    public function payment(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        //
        $data['page'] = 'payment';
        $isStaff = session('accType') === 'Staff';
        $audience = session('accType') === 'Alumni' ? 'alumni' : 'student';
        $data['isAlumni'] = $audience === 'alumni';
        $data['isStaff'] = $isStaff;
        $data['staff'] = null;
        if ($isStaff) {
            $data['staff'] = DB::table('staff')
                ->where('user_id', session('id'))
                ->select(
                    'id', 'user_id', 'username', 'name', 'phone',
                    'department', 'unit'
                )
                ->first();
            // Staff can use the same administrator-published optional services
            // as students. Identity-card payment remains available through the
            // same catalogue and is treated specially when generating cards.
            $data['optionalServices'] = collect(SystemSettingsController::getOptionalStudentServices('student'));
        } else {
            $data['optionalServices'] = collect(SystemSettingsController::getOptionalStudentServices($audience));
        }
        $data['data'] = DB::table('invoices')->where(['username' => session('id')])->orderBy('session', 'DESC')->orderBy('updated_at', 'DESC')->get();
        return view('main', $data);
    }

    public function schoolFees(Request $request)
    {
        if (!session()->has('payment')) {
            return redirect('/');
        }

        // Older new-student sessions were created before the login flow began
        // marking the payment-only session as authenticated. Repair that
        // trusted student session here so PayNow callbacks and RRR verification
        // do not send the student back to the login page.
        if (session('accType') === 'Student' && session()->has('id') && session()->has('username')) {
            $hasStudentAccount = DB::table('users')
                ->where('id', (string) session('id'))
                ->where('accType', 'Student')
                ->where('status', '1')
                ->exists()
                && DB::table('students')
                    ->where('user_id', (string) session('id'))
                    ->exists();
            if ($hasStudentAccount) {
                $request->session()->put('log', '1');
            }
        }

        $entry_session = DB::table('students')->where('user_id', session('id'))->select('session_of_entry')->value('session_of_entry');
        $system_session = DB::table('session')->where('status', '1')->value('title');
        if ($system_session == $entry_session) {
            return view('school-fees-modern');
        } else {
            return redirect('/dash');
        }
    }

    public function applicantFees(Request $request)
    {
        if (!session()->has('payment')) {
            return redirect('/');
        }

        $entry_session = DB::table('students')->where('user_id', session('id'))->select('session_of_entry')->value('session_of_entry');
        $system_session = DB::table('session')->where('status', '1')->value('title');
        $payment = DB::table('invoices')->where(['username' => session('id'), 'description' => 'POST UTME', 'session' => $system_session, 'status' => 'Paid'])->select('id')->value('id');
        // dd($payment);
        if ($payment > 0) {
            return redirect('/application');
        } else {
            return view('applicant fees');
        }
    }

    public function makePaymentt(Request $request)
    {
        // This legacy action used to assign an ID before a school-fee payment
        // was verified.  ID assignment is now performed only by the verified
        // invoice settlement flow in InvoicesController.
        return redirect('/school-fees')->with('error', 'Please complete and verify your school-fee payment before an ID number can be issued.');

        if (!session()->has('log')) {
            return redirect('/');
        }

        $flag = 0;
        // dd('test');
        $session = DB::table('session')->where('status', '1')->select('title')->value('title');
        $noo = Student::where(['user_id' => session('id'), 'session_of_entry' => $session, 'level_of_entry' => session('level_of_entry')])->select('id_no')->value('id_no');
        // dd(session('level_of_entry'));
        $std_s = Student::where(['user_id' => session('id'), 'session_of_entry' => $session, 'level_of_entry' => session('level_of_entry')])->select('session_of_entry')->value('session_of_entry');
        if ($noo == 0 && $std_s == $session) {
            // while($flag == 0){
            $data = Student::where(['user_id' => session('id'), 'session_of_entry' => $session, 'level_of_entry' => session('level_of_entry')])->select('id_format', 'department', 'session_of_entry')->get();
            foreach ($data as $row) {
                $id_format = $row->id_format;
                $department = $row->department;
                $ses = $row->session_of_entry;

                $lastId = Student::where(['session_of_entry' => $ses, 'department' => $department, 'level_of_entry' => session('level_of_entry')])->select('id_no')->orderBy('id_no', 'DESC')->limit(1)->value('id_no');
                if ($lastId < 1000 && session('level_of_entry') == '200') {
                    $lastId = 999;
                }
                $id_no = ++$lastId;
                $session = substr($ses, 2, 2);
                $lastId = str_pad($lastId, 4, '0', STR_PAD_LEFT);
                $id_number = $session . $id_format . $lastId;

                // echo $id_no;
                // die;
                $check = Student::where('username', $id_number)->select('id')->value('id');
                if ($check > 0) {
                    // dd($id_number);
                } else {
                    Student::where(['user_id' => session('id')])->where('id_no', 0)->update([
                        'username' => $id_number,
                        'id_no' => $id_no
                    ]);
                    $flag++;
                    $request->session()->put('id_no', $id_no);
                }
            }

            // }

            $request->session()->put('id_number', $id_number);
            return redirect('/dash')->with('success', $id_number . ' Just assigned to you as your ID Number');
        }
        return redirect('/dash')->with('error', 'Something Went Wrong With ID Number Generation');
    }

    public function makePayment(Request $request)
    {
        // Keep old links safe: never create or change an ID from this action.
        // The only trusted ID-assignment path is verified invoice settlement.
        return redirect('/school-fees')->with('error', 'Please complete and verify your school-fee payment before an ID number can be issued.');

        if (!session()->has('log')) {
            return redirect('/');
        }

        $session = DB::table('session')->where('status', '1')->select('title')->value('title');
        $student = Student::where([
            'user_id' => session('id'),
            'session_of_entry' => $session,
        ])->first();

        // Skip processing if student is null
        if (!$student) {
            //dd('1');
            $request->session()->put('error', 'Record Not Found...');
            return redirect('/logout');  // or you could redirect with a message if preferred
        }

        // If student already has an ID, redirect
        if ($student->id_no != 0) {
            //dd('3');
            $request->session()->put('error', 'ID number already assigned');
            return redirect('/logout');
        }

        $data = Student::where([
            'user_id' => session('id'),
            'session_of_entry' => $session,
        ])->select('id_format', 'department', 'session_of_entry')->first();

        if (!$data) {
            //dd('2');
            $request->session()->put('error', 'Student record not found');
            return redirect('/logout');
        }

        $id_format = $data->id_format;
        $department = $data->department;
        $ses = $data->session_of_entry;

        // Get all used IDs for this department/session/level
        $usedIds = Student::where([
            'session_of_entry' => $ses,
            'department' => $department,
        ])->pluck('id_no')->toArray();

        // dd($usedIds);

        // Find the first available ID
        $id_no = 1;
        while (in_array($id_no, $usedIds)) {
            $id_no++;

            // Safety check to prevent infinite loop
            if ($id_no > 9999) {  // Adjust max limit as needed
            //dd('4');
            $request->session()->put('error', 'No available ID numbers');
                return redirect('/logout');
            }
        }

        // Format the ID number
        $sessionShort = substr($ses, 2, 2);
        $paddedId = str_pad($id_no, 4, '0', STR_PAD_LEFT);
        $id_number = $sessionShort . $id_format . $paddedId;

        // Verify ID is unique
        $exists = Student::where('username', $id_number)->exists();
        if ($exists) {
            //dd($id_number);
            $request->session()->put('error', 'Generated ID already exists ' . $id_number);
            return redirect('/logout');
        }

        // Update student record
        $updated = Student::where(['user_id' => session('id')])
            ->where('id_no', 0)
            ->update([
                'username' => $id_number,
                'id_no' => $id_no
            ]);

        if (!$updated) {
            //dd('6');
            $request->session()->put('error', 'Failed to update student record');
            return redirect('/logout');
        }

        // Store in session
        $request->session()->put('id_no', $id_no);
        $request->session()->put('id_number', $id_number);

        return redirect('/dash')->with('success', $id_number . ' assigned as your ID Number');
    }

    public function uploadStudent(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $faculty = $request->faculty;
            $department = $request->department;
            $program = $request->program;
            $upload_type = $request->upload_type;

            // Load the uploaded file using Maatwebsite/Excel
            $import = new StudentImport($faculty, $department, $program, $upload_type);
            Excel::import($import, $file);
            // dd(session('studentImportMsg'));
            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect()->back()->with(session('studentImportStatus'), session('studentImportMsg'));
        }

        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }

    public function uploadAdmitted(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $faculty = $request->faculty;
            $department = $request->department;
            $program = $request->program;
            $upload_type = $request->upload_type;
            // dd($upload_type);

            // Load the uploaded file using Maatwebsite/Excel
            $import = new AdmittedImport($faculty, $department, $program, $upload_type);
            Excel::import($import, $file);

            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect()->back()->with('success', 'File imported successfully.');
        }

        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }

    public function uploadApplicant(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $faculty = $request->faculty;
            $department = $request->department;
            $program = $request->program;
            $session = \App\Http\Controllers\SystemSettingsController::getPostUtmeSession();
            // dd($upload_type);

            // Load the uploaded file using Maatwebsite/Excel
            $import = new ApplicantImport($faculty, $department, $program, $session);
            Excel::import($import, $file);

            // Now, $data contains all the rows from the Excel file with non-empty emails
            return redirect()->back()->with('success', 'File imported successfully.');
        }

        return redirect()->back()->with('error', 'File not found or other error occurred.');
    }

    public function admitStudentUploadPage(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        if (session('accType') !== 'Admin') {
            abort(403, 'Only administrators can upload an admission list.');
        }

        return view('main', [
            'page' => 'admit student upload',
            'title' => 'Admit applicants',
            'faculty' => DB::table('faculty')
                ->where('status', '1')
                ->select('code', 'title')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function admitStudentUpload(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        if (session('accType') !== 'Admin') {
            abort(403, 'Only administrators can upload an admission list.');
        }
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx,xls',
            'faculty' => 'required|string|max:50',
            'department' => 'required|string|max:50',
            'program' => 'required|string|max:50',
        ], [
            'faculty.required' => 'Select the faculty / college for this admission list.',
            'department.required' => 'Select the department for this admission list.',
            'program.required' => 'Select the programme for this admission list.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.admit-student-upload')
                ->withErrors($validator)
                ->withInput();
        }

        $faculty = trim((string) $request->input('faculty'));
        $department = trim((string) $request->input('department'));
        $program = trim((string) $request->input('program'));

        $validAcademicPath = DB::table('faculty')
            ->where('code', $faculty)
            ->where('status', '1')
            ->exists()
            && DB::table('department')
                ->where('code', $department)
                ->where('faculty', $faculty)
                ->where('status', '1')
                ->exists()
            && DB::table('program')
                ->where('code', $program)
                ->where('faculty', $faculty)
                ->where('department', $department)
                ->where('status', '1')
                ->exists();

        if (!$validAcademicPath) {
            return redirect()->route('admin.admit-student-upload')
                ->withInput()
                ->with('error', 'The selected faculty, department and programme do not form a valid academic path. Please select them again.');
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            // The published list is matched by JAMB number only. The selected
            // academic path is applied consistently to every matched row.
            $import = new AdmitStudentUploadImport($faculty, $department, $program);
            Excel::import($import, $file);

            $summary = $import->summary();
            $summary['academic'] = [
                'faculty' => DB::table('faculty')->where('code', $faculty)->value('title') ?: $faculty,
                'department' => DB::table('department')->where('code', $department)->value('title') ?: $department,
                'program' => DB::table('program')->where('code', $program)->value('title') ?: $program,
            ];
            $message = sprintf(
                'Admission list processed. %d checked, %d admitted, %d already admitted, %d not found, %d skipped, %d invalid.',
                $summary['checked'],
                $summary['admitted'],
                $summary['already_admitted'],
                $summary['not_found'],
                $summary['skipped'],
                $summary['invalid']
            );

            return redirect()->route('admin.admit-student-upload')
                ->with('success', $message)
                ->with('admission_upload_summary', $summary);
        }

        return redirect()->route('admin.admit-student-upload')->with('error', 'File not found or other error occurred.');
    }

    public function exportUsers(Request $request)
    {
        // Large all-student spreadsheets can take longer than PHP's 30-second
        // default. The live gateway allows up to 600 seconds for this request.
        set_time_limit(540);

        $data = $request->all();
        unset($data['_token'], $data['columns']);
        $filteredData = array_filter($data, function ($v) {
            return $v !== '' && $v !== 'all' && $v !== null;
        });

        $query = DB::table('students')
            ->join('faculty', 'students.faculty', '=', 'faculty.code')
            ->leftJoin('department', 'students.department', '=', 'department.code')
            ->join('program', 'students.program', '=', 'program.code')
            ->select(
                'students.username',
                'students.fullname',
                'students.first_name',
                'students.last_name',
                'students.other_name',
                'students.gender',
                'students.date_of_birth',
                'faculty.title as faculty_name',
                'department.title as department_name',
                'program.title as program_name',
                'students.level',
                'students.session_of_entry',
                'students.jamb_no',
                'students.mode_of_entry',
                'students.state_origin',
                'students.lga_origin',
                'students.country',
                'students.marital_status',
                'students.religion',
                'students.nin',
                'students.blood_group',
                'students.genotype',
                'students.highest_qualification',
                'students.place_of_birth',
                'students.contact_phone',
                'students.contact_email',
                'students.contact_address',
                'students.kin_name',
                'students.kin_phone',
                'students.kin_address',
                'students.kin_email',
                'students.sponsor_type',
                'students.sponsor_name',
                'students.sponsor_phone',
                'students.father_name',
                'students.father_phone',
                'students.mother_name',
                'students.mother_phone'
            );

        foreach ($filteredData as $key => $value) {
            $query->where('students.' . $key, $value);
        }

        // Laravel Excel chunks FromQuery exports with cursor-based pagination,
        // which requires a deterministic order to avoid skipped or repeated rows.
        $query->orderBy('students.username');

        $selectedColumns = $request->input('columns', []);
        // Keep large student exports from retaining every spreadsheet cell in PHP memory.
        // Use a dedicated cache store so clearing spreadsheet cells never flushes portal caches.
        $studentExportCachePath = storage_path('framework/student-export-cells');
        config([
            'cache.stores.student_export_cells' => [
                'driver' => 'file',
                'path' => $studentExportCachePath,
            ],
            'excel.cache.driver' => 'batch',
            'excel.cache.illuminate.store' => 'student_export_cells',
        ]);
        app(\Maatwebsite\Excel\SettingsProvider::class)->provide();
        return Excel::download(new UsersExport($query, $selectedColumns), 'student.xlsx');
    }

    public function exportCourses(Request $request)
    {
        $data = $request->all();
        unset($data['_token']);
        $code = $data['code'];
        // dd($code);

        $record = DB::table('student_course_registration')
            ->select('username', 'level')
            ->where('student_course_registration.code', $code)
            ->where('session', $data['session'])
            ->get();
        // dd($record);
        return Excel::download(new CoursesExport($record), $code . 'students.xlsx');
    }

    public function assignCourses()
    {
        // $student = DB::table('students')->select('program', 'level')->where(['user_id' => session('id')])->get();
        // foreach ($student as $row) {
        //     $data = DB::table('program_course_registration')->where(['program' => $this -> program, 'level' => $level])->get();
        //     foreach($data as $rows){
        //         $records['username'] = $ID;
        //         $records['code'] = $rows -> code;
        //         $records['unit'] = $rows -> unit;
        //         $records['semester'] = $rows -> semester;
        //         $records['session'] = $this -> session;
        //         $records['level'] = $rows -> level;
        //         $records['type'] = $rows -> type;
        //         try {
        //             DB::table('student_course_registration')->insert($records);
        //         } catch (QueryException $e) {
        //             if ($e->errorInfo[1] == 1062) {
        //                 DB::table('student_course_registration')->where(['username' => $ID, 'code' => $rows -> code, 'session' => $this -> session])->update($records);
        //             } else {

        //             }
        //         } catch (\Exception $e) {

        //         } finally {

        //         }
        //     }
        // }
    }

    public function add(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $student = Student::where('username', $req->username)->first();
        if (!$student || !$student->structure_id) {
            return redirect()->back()->with('error', 'The student has no curriculum structure assigned. Assign the correct structure before adding a course.');
        }
        $data = DB::table('program_course_registration')
            ->where(['program' => $student->program, 'code' => $req->code, 'structure_id' => $student->structure_id])
            ->limit(1)
            ->get();
        $flag = 0;
        foreach ($data as $row) {
            $datass['username'] = $req->username;
            $datass['session'] = $req->session;
            $datass['semester'] = $row->semester;
            $datass['type'] = $row->type;
            $datass['elective'] = $row->elective ?? null;
            $datass['code'] = $row->code;
            $datass['unit'] = $row->unit;
            $datass['level'] = $row->level;
            $flag = 1;
            DB::table('student_course_registration')->insert($datass);
            if (strtoupper(trim((string) $student->mode_of_entry)) === 'DE'
                && (int) $student->level === 200
                && trim((string) $student->session_of_entry) === trim((string) $req->session)) {
                $foundationCourses = DB::table('program_course_registration')
                    ->where('program', $student->program)
                    ->where('structure_id', $student->structure_id)
                    ->where('level', '100')
                    ->where('de', '1')
                    ->get();
                foreach ($foundationCourses as $foundationCourse) {
                    DB::table('student_course_registration')->updateOrInsert(
                        [
                            'username' => $student->username,
                            'code' => $foundationCourse->code,
                            'session' => $req->session,
                        ],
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
            return redirect()->back()->with('success', 'Record Created!!!');
        }
        return redirect()->back()->with('error', 'Course record not found!!!');
    }

    public function drop(Request $req)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        $id = DB::table('student_course_registration')->where('id', $req->id)->delete();

        return redirect()->back()->with('success', 'Record Deleted!!!');
    }

    /**
     * Admit an applicant
     */
    public function admitApplicant(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Validate input
        $request->validate([
            'applicant_id' => 'required|string|exists:applicants,id',
            'remarks' => 'nullable|string|max:1000',
        ]);

        try {
            // Find the applicant
            $applicant = Applicant::findOrFail($request->applicant_id);

            // Check if applicant is eligible for admission
            if (!in_array($applicant->status, ['Rejected', 'Submitted'])) {
                return redirect()->back()->with('error', 'This applicant cannot be admitted. Current status: ' . $applicant->status);
            }

            // Update applicant status to Admitted
            $applicant->update([
                'status' => 'Admitted',
                'admitted' => 1,
                'admission_date' => now(),
                'admission_remarks' => $request->remarks,
                'admitted_by' => session('username', 'Admin'),
            ]);

            // Log the admission action
            Log::info('Applicant admitted', [
                'applicant_id' => $applicant->id,
                'applicant_name' => $applicant->fullname,
                'admitted_by' => session('username', 'Admin'),
                'remarks' => $request->remarks,
                'timestamp' => now()
            ]);

            return redirect()->back()->with('success',
                $applicant->fullname . ' has been successfully admitted to '
                    . DB::table('program')->where('code', $applicant->program)->value('title') . '!');
        } catch (Exception $e) {
            Log::error('Error admitting applicant', [
                'applicant_id' => $request->applicant_id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin')
            ]);

            return redirect()->back()->with('error', 'An error occurred while processing the admission. Please try again.');
        }
    }

    /**
     * Clear an applicant
     */
    public function clearedApplicant(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Validate input
        $request->validate([
            'applicant_id' => 'required|string|exists:applicants,id',
            'program' => 'nullable|string|max:1000',
        ]);

        try {
            // Find the applicant
            $applicant = Applicant::findOrFail($request->applicant_id);

            // Check if applicant is eligible for admission
            if (!in_array($applicant->status, ['Admitted'])) {
                return redirect()->back()->with('error', 'This applicant cannot be admitted. Current status: ' . $applicant->status);
            }

            $user = User::updateOrCreate(
                ['username' => $applicant->username],
                [
                    'password' => Hash::make('umstad@2026'),
                    'accType' => 'Student',
                    'gender' => strtoupper($applicant->gender),
                    'name' => $applicant->fullname,
                    'status' => '0'
                ]
            );

            $f = $applicant->facultys->no;
            $d = $applicant->departments->no;
            $session = $applicant->session;

            Student::updateOrCreate(
                ['jamb_no' => $applicant->username],
                [
                    'user_id' => $user->id,
                    'last_name' => $applicant->surname,
                    'first_name' => $applicant->first_name,
                    'other_name' => $applicant->other_name,
                    'program' => $request->program,
                    'department' => $applicant->department,
                    'faculty' => $applicant->faculty,
                    'id_format' => '/' . str_pad($f, 2, '0', STR_PAD_LEFT) . '/' . str_pad($d, 2, '0', STR_PAD_LEFT) . '/',
                    'gender' => strtoupper($applicant->gender),
                    'session_of_entry' => $session,
                    'level_of_entry' => strtoupper($request->level),
                    'level' => strtoupper($request->level),
                    'mode_of_entry' => strtoupper($applicant->mode),
                    'state_origin' => $applicant->state,
                    'lga_origin' => $applicant->lga,
                    'contact_phone' => $applicant->phone,
                    'contact_email' => $applicant->email,
                    'contact_address' => $applicant->address,
                    'fullname' => $applicant->fullname,
                    'date_of_birth' => $applicant->dob,
                    'place_of_birth' => $applicant->pob,
                    'country' => $applicant->nationality,
                    'marital_status' => $applicant->marital_status,
                    'religion' => $applicant->religion,
                    'kin_name' => $applicant->n_name,
                    'kin_email' => $applicant->n_email,
                    'kin_phone' => $applicant->n_phone,
                    'kin_address' => $applicant->n_address,
                    'sponsor_name' => $applicant->s_name,
                    'sponsor_phone' => $applicant->s_phone,
                    'sponsor_address' => $applicant->s_address,
                    'status' => '1',
                    'school_fee' => '1'
                ]
            );

            // Update applicant status to Admitted
            $applicant->update([
                'clearance' => 'Cleared',
                'cleared_at' => now(),
                'cleared_by' => session('username', 'Admin'),
            ]);

            // Log the admission action
            Log::info('Applicant admitted', [
                'applicant_id' => $applicant->id,
                'applicant_name' => $applicant->fullname,
                'admitted_by' => session('username', 'Admin'),
                'remarks' => $request->remarks,
                'timestamp' => now()
            ]);

            return redirect()->back()->with('success',
                $applicant->fullname . ' has been successfully cleared to '
                    . DB::table('program')->where('code', $request->program)->value('title') . '!');
        } catch (Exception $e) {
            Log::error('Error Clearing applicant', [
                'applicant_id' => $request->applicant_id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin')
            ]);

            return redirect()->back()->with('error', 'An error occurred while processing the admission. Please try again.');
        }
    }

    /**
     * Reject an applicant
     */
    public function rejectClearingApplicant(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Validate input
        $request->validate([
            'applicant_id' => 'required|string|exists:applicants,id',
            'rejection_reason' => 'required|string|max:255',
            'remarks' => 'nullable|string|max:1000',
        ]);

        try {
            // Find the applicant
            $applicant = Applicant::findOrFail($request->applicant_id);

            // Check if applicant is eligible for rejection
            if (!in_array($applicant->status, ['Admitted', 'Submitted'])) {
                return redirect()->back()->with('error', 'This applicant cannot be rejected. Current status: ' . $applicant->status);
            }

            // Update applicant status to Rejected
            $applicant->update([
                'clearance' => 'Rejected',
                'rejection_date' => now(),
                'rejection_reason' => $request->rejection_reason,
                'rejection_remarks' => $request->remarks,
                'rejected_by' => session('username', 'Admin'),
            ]);

            // Log the rejection action
            Log::info('Applicant rejected', [
                'applicant_id' => $applicant->id,
                'applicant_name' => $applicant->fullname,
                'rejection_reason' => $request->rejection_reason,
                'rejected_by' => session('username', 'Admin'),
                'remarks' => $request->remarks,
                'timestamp' => now()
            ]);

            return redirect()->back()->with('success',
                $applicant->fullname . "'s application has been rejected. Reason: " . $request->rejection_reason);
        } catch (Exception $e) {
            Log::error('Error rejecting applicant', [
                'applicant_id' => $request->applicant_id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin')
            ]);

            return redirect()->back()->with('error', 'An error occurred while processing the rejection. Please try again.');
        }
    }

    /**
     * Reject an applicant
     */
    public function rejectApplicant(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        // Validate input
        $request->validate([
            'applicant_id' => 'required|string|exists:applicants,id',
            'rejection_reason' => 'required|string|max:255',
            'remarks' => 'nullable|string|max:1000',
        ]);

        try {
            // Find the applicant
            $applicant = Applicant::findOrFail($request->applicant_id);

            // Check if applicant is eligible for rejection
            if (!in_array($applicant->status, ['Admitted', 'Submitted'])) {
                return redirect()->back()->with('error', 'This applicant cannot be rejected. Current status: ' . $applicant->status);
            }

            // Update applicant status to Rejected
            $applicant->update([
                'status' => 'Rejected',
                'rejection_date' => now(),
                'rejection_reason' => $request->rejection_reason,
                'rejection_remarks' => $request->remarks,
                'rejected_by' => session('username', 'Admin'),
            ]);

            // Log the rejection action
            Log::info('Applicant rejected', [
                'applicant_id' => $applicant->id,
                'applicant_name' => $applicant->fullname,
                'rejection_reason' => $request->rejection_reason,
                'rejected_by' => session('username', 'Admin'),
                'remarks' => $request->remarks,
                'timestamp' => now()
            ]);

            return redirect()->back()->with('success',
                $applicant->fullname . "'s application has been rejected. Reason: " . $request->rejection_reason);
        } catch (Exception $e) {
            Log::error('Error rejecting applicant', [
                'applicant_id' => $request->applicant_id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin')
            ]);

            return redirect()->back()->with('error', 'An error occurred while processing the rejection. Please try again.');
        }
    }

    /**
     * View detailed applicant information
     */
    public function editApplicant($id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        abort_unless(strtoupper((string) session('accType')) === 'ADMIN' || strtoupper((string) session('username')) === 'ADMIN', 403);

        try {
            $applicant = Applicant::findOrFail($id);
            $jamb = Jamb::where('user_id', $applicant->user_id)->orderBy('created_at')->get();
            $ssce = Ssce::where('user_id', $applicant->user_id)->orderBy('sitting')->get();
            $ssceResults = SsceResult::where('user_id', $applicant->user_id)->orderBy('sitting')->orderBy('created_at')->get();
            $deQualification = DEQualification::where('user_id', $applicant->user_id)->first();
            $documents = DocumentUpload::where('user_id', $applicant->user_id)->orderBy('doc_type')->get();

            return view('main', [
                'page' => 'applicant-edit',
                'applicant' => $applicant,
                'jamb' => $jamb,
                'ssce' => $ssce,
                'ssceResults' => $ssceResults,
                'deQualification' => $deQualification,
                'documents' => $documents,
                'faculty' => DB::table('faculty')->where('status', '1')->select('code', 'title')->orderBy('title')->get(),
                'departments' => DB::table('department')->where('status', '1')->select('code', 'title', 'faculty')->orderBy('title')->get(),
                'programs' => DB::table('program')->where('status', '1')->select('code', 'title', 'faculty', 'department')->orderBy('title')->get(),
                'sessions' => DB::table('session')->select('title')->orderByDesc('title')->get(),
            ]);
        } catch (Exception $e) {
            Log::error('Error opening applicant editor', [
                'applicant_id' => $id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin'),
            ]);

            return redirect('/applicants')->with('error', 'Applicant could not be opened for editing.');
        }
    }

    /**
     * Update an applicant and every editable academic record in one transaction.
     * Related JAMB/SSCE rows are scoped to the applicant's user ID to prevent
     * accidental edits to another applicant's academic history.
     */
    public function updateApplicant(Request $request, $id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        abort_unless(strtoupper((string) session('accType')) === 'ADMIN' || strtoupper((string) session('username')) === 'ADMIN', 403);

        $applicant = Applicant::findOrFail($id);
        $validated = $request->validate([
            'username' => 'required|string|max:100',
            'surname' => 'required|string|max:100',
            'first_name' => 'required|string|max:100',
            'other_name' => 'nullable|string|max:100',
            'gender' => 'required|string|max:30',
            'nationality' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'lga' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'dob' => 'nullable|date',
            'pob' => 'nullable|string|max:150',
            'marital_status' => 'nullable|in:Single,Married,Divorced,Widowed,Other',
            'religion' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:1000',
            'faculty' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:50',
            'program' => 'nullable|string|max:80',
            'mode' => 'required|in:UTME,DE',
            'session' => 'nullable|string|max:30',
            'score' => 'nullable|numeric|min:0|max:1000',
            'status' => 'required|string|max:40',
            'clearance' => 'nullable|string|max:40',
            'action' => 'nullable|string|max:100',
            'admission_date' => 'nullable|date',
            'rejection_date' => 'nullable|date',
            'admitted' => 'nullable|boolean',
            'admission_remarks' => 'nullable|string|max:2000',
            'rejection_reason' => 'nullable|string|max:255',
            'rejection_remarks' => 'nullable|string|max:2000',
            'n_name' => 'nullable|string|max:150',
            'n_relationship' => 'nullable|string|max:100',
            'n_email' => 'nullable|email|max:150',
            'n_phone' => 'nullable|string|max:40',
            'n_address' => 'nullable|string|max:1000',
            's_name' => 'nullable|string|max:150',
            's_phone' => 'nullable|string|max:40',
            's_address' => 'nullable|string|max:1000',
            'de_qualification' => 'nullable|string|max:80',
            'de_institution' => 'nullable|string|max:255',
            'de_grad_year' => 'nullable|string|max:10',
            'de_grade' => 'nullable|string|max:80',
            'de_reg_number' => 'nullable|string|max:100',
            'jamb' => 'nullable|array',
            'jamb.*.id' => 'nullable|string|max:100',
            'jamb.*.subject' => 'nullable|string|max:100',
            'jamb.*.score' => 'nullable|numeric|min:0|max:400',
            'jamb.*.delete' => 'nullable|boolean',
            'ssce' => 'nullable|array',
            'ssce.*.id' => 'nullable|string|max:100',
            'ssce.*.type' => 'nullable|string|max:80',
            'ssce.*.year' => 'nullable|string|max:10',
            'ssce.*.number' => 'nullable|string|max:100',
            'ssce.*.center_name' => 'nullable|string|max:255',
            'ssce.*.remove' => 'nullable|boolean',
            'ssce_results' => 'nullable|array',
            'ssce_results.*' => 'nullable|array',
            'ssce_results.*.*.subject' => 'nullable|string|max:100',
            'ssce_results.*.*.grade' => 'nullable|string|max:20',
            'ssce_results.*.*.remark' => 'nullable|string|max:100',
            'document_files' => 'nullable|array',
            'document_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $clean = static fn ($value) => is_string($value) ? trim($value) : $value;

        try {
            DB::transaction(function () use ($applicant, $validated, $request, $clean) {
                $nameParts = array_filter([
                    $clean($validated['first_name'] ?? ''),
                    $clean($validated['surname'] ?? ''),
                    $clean($validated['other_name'] ?? ''),
                ]);

                $applicant->fill([
                    'username' => $clean($validated['username']),
                    'surname' => $clean($validated['surname']),
                    'first_name' => $clean($validated['first_name']),
                    'other_name' => $clean($validated['other_name'] ?? ''),
                    'fullname' => trim(implode(' ', $nameParts)),
                    'gender' => $clean($validated['gender']),
                    'nationality' => $clean($validated['nationality'] ?? ''),
                    'state' => $clean($validated['state'] ?? ''),
                    'lga' => $clean($validated['lga'] ?? ''),
                    'city' => $clean($validated['city'] ?? ''),
                    'dob' => $validated['dob'] ?? null,
                    'pob' => $clean($validated['pob'] ?? ''),
                    'marital_status' => $clean($validated['marital_status'] ?? '') ?: null,
                    'religion' => $clean($validated['religion'] ?? ''),
                    'phone' => $clean($validated['phone'] ?? ''),
                    'email' => $clean($validated['email'] ?? ''),
                    'address' => $clean($validated['address'] ?? ''),
                    'faculty' => $clean($validated['faculty'] ?? ''),
                    'department' => $clean($validated['department'] ?? ''),
                    'program' => $clean($validated['program'] ?? ''),
                    'mode' => strtoupper($clean($validated['mode'])),
                    'session' => $clean($validated['session'] ?? ''),
                    'score' => $validated['score'] ?? null,
                    'status' => $clean($validated['status']),
                    'clearance' => $clean($validated['clearance'] ?? ''),
                    'action' => $clean($validated['action'] ?? ''),
                    'admission_date' => $validated['admission_date'] ?? null,
                    'rejection_date' => $validated['rejection_date'] ?? null,
                    'admitted' => (bool) ($validated['admitted'] ?? false),
                    'admission_remarks' => $clean($validated['admission_remarks'] ?? ''),
                    'rejection_reason' => $clean($validated['rejection_reason'] ?? ''),
                    'rejection_remarks' => $clean($validated['rejection_remarks'] ?? ''),
                    'n_name' => $clean($validated['n_name'] ?? ''),
                    'n_relationship' => $clean($validated['n_relationship'] ?? ''),
                    'n_email' => $clean($validated['n_email'] ?? ''),
                    'n_phone' => $clean($validated['n_phone'] ?? ''),
                    'n_address' => $clean($validated['n_address'] ?? ''),
                    's_name' => $clean($validated['s_name'] ?? ''),
                    's_phone' => $clean($validated['s_phone'] ?? ''),
                    's_address' => $clean($validated['s_address'] ?? ''),
                ]);
                $applicant->save();

                User::where('id', $applicant->user_id)->update([
                    'username' => $applicant->username,
                    'name' => $applicant->fullname,
                ]);

                foreach ($validated['jamb'] ?? [] as $row) {
                    $rowId = $clean($row['id'] ?? '');
                    $subject = $clean($row['subject'] ?? '');
                    $score = $row['score'] ?? null;
                    $record = $rowId
                        ? Jamb::where('id', $rowId)->where('user_id', $applicant->user_id)->first()
                        : null;

                    if (!empty($row['delete'])) {
                        $record?->delete();
                        continue;
                    }
                    if ($subject === '' && ($score === null || $score === '')) {
                        continue;
                    }
                    if (!$record) {
                        $record = new Jamb(['user_id' => $applicant->user_id, 'username' => $applicant->username]);
                    }
                    $record->fill(['username' => $applicant->username, 'subject' => $subject, 'score' => $score]);
                    $record->save();
                }

                foreach ($validated['ssce'] ?? [] as $sitting => $row) {
                    $sitting = (int) $sitting;
                    if ($sitting < 1 || $sitting > 2) {
                        continue;
                    }
                    $rowId = $clean($row['id'] ?? '');
                    $record = $rowId
                        ? Ssce::where('id', $rowId)->where('user_id', $applicant->user_id)->first()
                        : Ssce::where('user_id', $applicant->user_id)->where('sitting', $sitting)->first();

                    if (!empty($row['remove'])) {
                        if ($record) {
                            SsceResult::where('ssce_id', $record->id)->delete();
                            $record->delete();
                        }
                        continue;
                    }

                    $headerHasData = collect(['type', 'year', 'number', 'center_name'])
                        ->contains(fn ($field) => $clean($row[$field] ?? '') !== '');
                    $resultRows = $validated['ssce_results'][$sitting] ?? [];
                    $hasResultData = collect($resultRows)->contains(fn ($result) => $clean($result['subject'] ?? '') !== '' || $clean($result['grade'] ?? '') !== '');
                    if (!$record && !$headerHasData && !$hasResultData) {
                        continue;
                    }
                    if (!$record) {
                        $record = new Ssce(['user_id' => $applicant->user_id, 'username' => $applicant->username, 'sitting' => $sitting]);
                    }
                    $record->fill([
                        'username' => $applicant->username,
                        'type' => $clean($row['type'] ?? ''),
                        'year' => $clean($row['year'] ?? ''),
                        'number' => $clean($row['number'] ?? ''),
                        'center_name' => $clean($row['center_name'] ?? ''),
                        'sitting' => $sitting,
                    ]);
                    $record->save();

                    SsceResult::where('ssce_id', $record->id)->delete();
                    foreach ($resultRows as $result) {
                        $subject = $clean($result['subject'] ?? '');
                        $grade = $clean($result['grade'] ?? '');
                        if ($subject === '' && $grade === '') {
                            continue;
                        }
                        SsceResult::create([
                            'user_id' => $applicant->user_id,
                            'username' => $applicant->username,
                            'ssce_id' => $record->id,
                            'subject' => $subject,
                            'grade' => $grade,
                            'remark' => $clean($result['remark'] ?? ''),
                            'sitting' => $sitting,
                        ]);
                    }
                }

                $deValues = [
                    'qualification_type' => $clean($validated['de_qualification'] ?? ''),
                    'institution' => $clean($validated['de_institution'] ?? ''),
                    'grad_year' => $clean($validated['de_grad_year'] ?? ''),
                    'grade' => $clean($validated['de_grade'] ?? ''),
                    'reg_number' => $clean($validated['de_reg_number'] ?? ''),
                ];
                if (strtoupper($applicant->mode) === 'DE' || collect($deValues)->contains(fn ($value) => $value !== '')) {
                    DEQualification::updateOrCreate(
                        ['user_id' => $applicant->user_id],
                        array_merge($deValues, ['applicant_id' => $applicant->id])
                    );
                }

                foreach ($request->file('document_files', []) as $docType => $file) {
                    if (!$file || !$file->isValid()) {
                        continue;
                    }
                    $existing = DocumentUpload::where('user_id', $applicant->user_id)
                        ->where('applicant_id', $applicant->id)
                        ->where('doc_type', $docType)
                        ->first();
                    $filePath = $file->storeAs('uploads/documents', $docType . '_' . Str::uuid() . '.' . $file->getClientOriginalExtension(), 'public');
                    DocumentUpload::updateOrCreate(
                        ['user_id' => $applicant->user_id, 'applicant_id' => $applicant->id, 'doc_type' => $docType],
                        [
                            'file_path' => $filePath,
                            'original_name' => $file->getClientOriginalName(),
                            'mime_type' => $file->getMimeType(),
                            'size' => $file->getSize(),
                            'uploaded_at' => now(),
                        ]
                    );
                    if ($existing?->file_path && $existing->file_path !== $filePath) {
                        Storage::disk('public')->delete($existing->file_path);
                    }
                }
            });

            return redirect()->route('admin.view-applicant', $applicant->id)->with('success', 'Applicant record and academic information updated successfully.');
        } catch (Exception $e) {
            Log::error('Applicant update failed', [
                'applicant_id' => $applicant->id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin'),
            ]);

            return back()->withInput()->with('error', 'The applicant record could not be updated. No changes were saved.');
        }
    }

    public function viewApplicantDetails($id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        try {
            // Find the applicant
            $applicant = Applicant::findOrFail($id);

            // Get related data
            $jamb = Jamb::where('user_id', $applicant->user_id)->first();
            $deQualification = DEQualification::where('user_id', $applicant->user_id)->first();
            $ssce = Ssce::where('user_id', $applicant->user_id)->get();
            $ssceResults = SsceResult::where('user_id', $applicant->user_id)->get();
            $documents = DocumentUpload::where('user_id', $applicant->user_id)->get();

            // Get program details
            $program = DB::table('program')->where('code', $applicant->program)->first();
            $faculty = DB::table('faculty')->where('code', $applicant->faculty)->first();
            $department = DB::table('department')->where('code', $applicant->department)->first();

            $data = [
                'page' => 'applicant-details',
                'applicant' => $applicant,
                'jamb' => $jamb,
                'deQualification' => $deQualification,
                'ssce' => $ssce,
                'ssceResults' => $ssceResults,
                'documents' => $documents,
                'program' => $program,
                'faculty' => $faculty,
                'department' => $department
            ];

            return view('main', $data);
        } catch (Exception $e) {
            Log::error('Error viewing applicant details', [
                'applicant_id' => $id,
                'error' => $e->getMessage(),
                'admin' => session('username', 'Admin')
            ]);

            return redirect()->back()->with('error', 'Applicant not found or an error occurred.');
        }
    }

    /**
     * Download applicant details as PDF
     */
    public function downloadApplicantPdf($id)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        $accountType = strtolower(trim((string) session('accType')));
        $applicant = null;

        // This endpoint is also linked from the applicant dashboard. An
        // applicant may download only their own record; staff/admin access is
        // still controlled by the route permission middleware.
        if ($accountType === 'applicant') {
            $applicant = Applicant::where('id', $id)
                ->where('user_id', session('id'))
                ->first();

            if (!$applicant) {
                abort(403, 'You can only download your own application record.');
            }
        } elseif (!in_array($accountType, ['staff', 'admin'], true)) {
            abort(403, 'This action is available to authorised staff only.');
        }

        try {
            // Find the applicant and related data
            $applicant = $applicant ?: Applicant::findOrFail($id);

            // Get JAMB information if UTME applicant
            $jambData = [];
            if (strtoupper($applicant->mode) === 'UTME') {
                $jambData = DB::table('jamb')->where('user_id', $applicant->user_id)->get();
            }

            // Get DE qualification if DE applicant
            $deQualification = null;
            if (strtoupper($applicant->mode) === 'DE') {
                $deQualification = DB::table('de_qualifications')->where('user_id', $applicant->user_id)->first();
            }

            // Get SSCE data - exactly matching dashboard method
            $ssceData = DB::table('ssce')->where('user_id', $applicant->user_id)->get();
            $ssceResults = [];
            \Log::info('SSCE Data for user ' . $applicant->user_id, ['count' => $ssceData->count(), 'data' => $ssceData->toArray()]);

            foreach ($ssceData as $ssce) {
                $results = DB::table('ssce_results')->where('ssce_id', $ssce->id)->get();
                $ssceResults[$ssce->id] = $results;
                \Log::info('SSCE Results for record ' . $ssce->id, ['count' => $results->count(), 'data' => $results->toArray()]);
            }

            $documents = DocumentUpload::where('user_id', $applicant->user_id)
                ->where('applicant_id', $applicant->id)
                ->get();

            // Get program, faculty, and department names
            $program = DB::table('program')->where('code', $applicant->program)->value('title');
            $faculty = DB::table('faculty')->where('code', $applicant->faculty)->value('title');
            $department = DB::table('department')->where('code', $applicant->department)->value('title');

            // Get logo as base64
            $logoPath = public_path('uploads/logo.png');
            $logoData = '';
            if (file_exists($logoPath)) {
                $logoType = pathinfo($logoPath, PATHINFO_EXTENSION);
                $logoData = 'data:image/' . $logoType . ';base64,' . base64_encode(file_get_contents($logoPath));
            }

            // Get applicant's passport photo if exists
            $passportPhoto = null;
            $passportDocument = $documents->firstWhere('doc_type', 'passport_photograph');
            if ($passportDocument) {
                $passportPhoto = storage_path('app/public/' . $passportDocument->file_path);
            }

            $data = [
                'applicant' => (object) array_merge($applicant->toArray(), [
                    'passport_photo' => $passportPhoto
                ]),
                'jambData' => $jambData,
                'deData' => $deQualification,
                'ssceData' => $ssceData,
                'ssceResults' => $ssceResults,
                'documents' => $documents,
                'program' => $program,
                'faculty' => $faculty,
                'department' => $department,
                'title' => 'Applicant Details - ' . $applicant->fullname,
                'logoData' => $logoData
            ];

            // Generate PDF
            $dompdf = new Dompdf();
            $options = new Options();
            $options->set([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'isPhpEnabled' => true,
                'defaultFont' => 'Arial',
                'debugKeepTemp' => true,
                'chroot' => base_path('public'),
                'logOutputFile' => storage_path('logs/dompdf.html'),
                'tempDir' => storage_path('app/dompdf'),
                'fontCache' => storage_path('fonts/'),
                'fontDir' => storage_path('fonts/')
            ]);
            $dompdf->setOptions($options);

            // Set the protocol and host for relative URLs
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'];
            $dompdf->getOptions()->set('chroot', [
                public_path(),
                base_path('public'),
                base_path('resources/views'),
                base_path('storage')
            ]);

            // Load the view and render it as HTML
            $html = View::make('Admin.applicant-pdf', $data)->render();

            // Load HTML to Dompdf
            $dompdf->loadHtml($html);

            // Set paper size and orientation
            $dompdf->setPaper('A4', 'portrait');

            // Render the HTML as PDF
            $dompdf->render();

            // Generate a unique filename
            $filename = 'applicant_' . $applicant->username . '_' . now()->format('Ymd_His') . '.pdf';

            // Stream the PDF to the browser (open in browser instead of download)
            return $dompdf->stream($filename, [
                'Attachment' => false
            ]);
        } catch (\Exception $e) {
            Log::error('Error generating applicant PDF', [
                'applicant_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'Error generating PDF: ' . $e->getMessage());
        }
    }

    /**
     * Get applicant statistics for admin dashboard
     */
    public function getApplicantStats()
    {
        return [
            'total' => Applicant::count(),
            'pending' => Applicant::where('status', 'Pending')->count(),
            'submitted' => Applicant::where('status', 'Submitted')->count(),
            'admitted' => Applicant::where('status', 'Admitted')->count(),
            'rejected' => Applicant::where('status', 'Rejected')->count(),
        ];
    }

    /**
     * Display SIWES page for students
     */
    public function siwes()
    {
        if (!session()->has('log')) {
            return redirect('/');
        }
        return view('main', ['page' => 'siwes']);
    }

    /**
     * Save SIWES information
     */
    public function saveSiwes(Request $request)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'period_of_attachment_from' => 'required|date',
                'period_of_attachment_to' => 'required|date',
                'placement_of_address' => 'required|string',
                'bank_code' => 'required|string',
                'bank_name' => 'required|string',
                'account_number' => 'required|string',
                'sort_code' => 'nullable|string',
                'siwes_year' => 'required|string',
                'student_email_address' => 'required|email',
                'remarks' => 'nullable|string',
            ]);

            // Get student username from session
            $username = session('id_number');

            // Check if SIWES record already exists for this student
            $existing = DB::table('siwes')->where('username', $username)->first();

            if ($existing) {
                // Update existing record
                DB::table('siwes')->where('username', $username)->update([
                    'period_of_attachment_from' => $validated['period_of_attachment_from'],
                    'period_of_attachment_to' => $validated['period_of_attachment_to'],
                    'placement_of_address' => strtoupper($validated['placement_of_address']),
                    'bank_code' => $validated['bank_code'],
                    'bank_name' => strtoupper($validated['bank_name']),
                    'account_number' => $validated['account_number'],
                    'sort_code' => $validated['sort_code'],
                    'siwes_year' => $validated['siwes_year'],
                    'student_email_address' => strtolower($validated['student_email_address']),
                    'remarks' => strtoupper($validated['remarks']),
                    'updated_at' => now(),
                ]);
            } else {
                // Insert new record with foreign key to students table
                DB::table('siwes')->insert([
                    'username' => $username,
                    'period_of_attachment_from' => $validated['period_of_attachment_from'],
                    'period_of_attachment_to' => $validated['period_of_attachment_to'],
                    'placement_of_address' => strtoupper($validated['placement_of_address']),
                    'bank_code' => $validated['bank_code'],
                    'bank_name' => strtoupper($validated['bank_name']),
                    'account_number' => $validated['account_number'],
                    'sort_code' => $validated['sort_code'],
                    'siwes_year' => $validated['siwes_year'],
                    'student_email_address' => strtolower($validated['student_email_address']),
                    'remarks' => strtoupper($validated['remarks']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            return redirect()->back()->with('success', 'SIWES information saved successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error saving SIWES information: ' . $e->getMessage());
        }
    }

    /**
     * Download SIWES information as PDF
     */
    public function downloadSiwes($id = null)
    {
        if (!session()->has('log')) {
            return redirect('/');
        }

        try {
            if ($id) {
                // Admin downloading for a specific student
                $student = DB::table('students')->where('id', $id)->first();
                $siwesData = DB::table('siwes')->where('username', $student->username)->first();
            } else {
                // Student downloading their own SIWES
                $student = Student::where('user_id', session('id'))->first();
                $siwesData = DB::table('siwes')->where('username', $student->username ?? session('id_number'))->first();
            }

            if (!$siwesData) {
                return redirect()->back()->with('error', 'No SIWES information found.');
            }

            $data = [
                'student' => $student,
                'siwesData' => $siwesData,
            ];

            // Generate PDF using Dompdf
            $pdf = new \Dompdf\Dompdf();
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $pdf->setOptions($options);

            // Set chroot to allow DomPDF to access public files
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'];
            $pdf->getOptions()->set('chroot', [
                public_path(),
                base_path('public'),
                base_path('resources/views'),
                base_path('storage')
            ]);

            $html = view('pdf.siwes-pdf', $data)->render();
            $pdf->loadHtml($html);
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();

            $filename = 'SIWES_' . $student->username . '_' . now()->format('Ymd_His') . '.pdf';

            return $pdf->stream($filename, ['Attachment' => false]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error generating PDF: ' . $e->getMessage());
        }
    }

    public function adminSiwes(Request $request)
    {
        $facultyFilter = $request->get('faculty', '');
        $departmentFilter = $request->get('department', '');
        $levelFilter = $request->get('level', '');
        $programFilter = $request->get('program', '');
        $siwesYearFilter = $request->get('siwes_year', '');

        $query = DB::table('siwes')
            ->join('students', 'siwes.username', '=', DB::raw('students.username COLLATE utf8mb4_unicode_ci'))
            ->join('program', 'students.program', '=', DB::raw('program.code COLLATE utf8mb4_unicode_ci'))
            ->select(
                'students.id',
                'students.first_name',
                'students.last_name',
                'students.other_name',
                'students.username as matric_number',
                'program.title as course_of_study',
                'students.level as level_of_study',
                'siwes.siwes_year',
                'siwes.student_email_address'
            );

        if ($facultyFilter && $facultyFilter != 'all') {
            $query->where('students.faculty', $facultyFilter);
        }
        if ($departmentFilter && $departmentFilter != 'all') {
            $query->where('students.department', $departmentFilter);
        }
        if ($levelFilter && $levelFilter != 'all') {
            $query->where('students.level', $levelFilter);
        }
        if ($programFilter && $programFilter != 'all') {
            $query->where('students.program', $programFilter);
        }
        if ($siwesYearFilter && $siwesYearFilter != 'all') {
            $query->where('siwes.siwes_year', $siwesYearFilter);
        }
        if(session('appointment') == 'SIWES DEPT'){
            $query->where('students.department', session('department'));
        }

        $data['data'] = $query->orderBy('students.last_name')->paginate(100);
        $data['faculty'] = DB::table('faculty')->where(['status' => '1'])->select('code', 'title')->orderBy('title', 'ASC')->get();
        $data['siwesYears'] = DB::table('siwes')->select('siwes_year')->distinct()->orderBy('siwes_year', 'desc')->get();

        return view('main', ['page' => 'admin siwes', 'faculty' => $data['faculty'], 'data' => $data['data'], 'siwesYears' => $data['siwesYears']]);
    }

    public function adminSiwesExport(Request $request)
    {
        $facultyFilter = $request->get('faculty', '');
        $departmentFilter = $request->get('department', '');
        $levelFilter = $request->get('level', '');
        $programFilter = $request->get('program', '');
        $siwesYearFilter = $request->get('siwes_year', '');

        $query = DB::table('siwes')
            ->join('students', 'siwes.username', '=', DB::raw('students.username COLLATE utf8mb4_unicode_ci'))
            ->join('program', 'students.program', '=', DB::raw('program.code COLLATE utf8mb4_unicode_ci'))
            ->select(
                'students.first_name',
                'students.last_name',
                'students.other_name',
                'students.username as matric_number',
                'program.title as course_of_study',
                'students.level as level_of_study',
                'siwes.siwes_year',
                'siwes.student_email_address'
            );

        if ($facultyFilter && $facultyFilter != 'all' && session('appointment') != 'SIWES DEPT') {
            $query->where('students.faculty', $facultyFilter);
        }
        if ($departmentFilter && $departmentFilter != 'all' && session('appointment') != 'SIWES DEPT') {
            $query->where('students.department', $departmentFilter);
        }
        if ($levelFilter && $levelFilter != 'all') {
            $query->where('students.level', $levelFilter);
        }
        if ($programFilter && $programFilter != 'all' && session('appointment') != 'SIWES DEPT') {
            $query->where('students.program', $programFilter);
        }
        if ($siwesYearFilter && $siwesYearFilter != 'all') {
            $query->where('siwes.siwes_year', $siwesYearFilter);
        }
        if(session('appointment') == 'SIWES DEPT'){
            $query->where('students.department', session('department'));
        }

        $siwesData = $query->orderBy('students.last_name')->get();

        $filename = 'SIWES_Master_List_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($siwesData) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['S/NO', 'NAME_OF_STUDENT', 'MATRIC_NUMBER', 'COURSE_OF_STUDY', 'LEVEL_OF_STUDY', 'SIWES_YEAR', 'STUDENT_EMAIL_ADDRESS']);

            $counter = 1;
            foreach ($siwesData as $student) {
                fputcsv($file, [
                    $counter++,
                    strtoupper($student->first_name . ' ' . $student->last_name . ' ' . $student->other_name),
                    strtoupper($student->matric_number),
                    strtoupper($student->course_of_study),
                    $student->level_of_study,
                    $student->siwes_year,
                    $student->student_email_address
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function adminSiwesView($id)
    {
        $siwes = DB::table('siwes')
            ->join('students', 'siwes.username', '=', DB::raw('students.username COLLATE utf8mb4_unicode_ci'))
            ->join('program', 'students.program', '=', DB::raw('program.code COLLATE utf8mb4_unicode_ci'))
            ->where('students.id', $id)
            ->select(
                'siwes.*',
                'students.*',
                'program.title as course_of_study',
                'students.username as matric_number',
                'students.picture'
            )
            ->first();

        if (!$siwes) {
            return redirect()->back()->with('error', 'SIWES record not found');
        }

        $page = 'admin siwes view';
        return view('main', compact('page', 'siwes'));
    }
}
