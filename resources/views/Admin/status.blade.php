<div class="page-wrapper">
    <style>
        .status-workspace { --sw-ink:#17324d; --sw-muted:#637b93; --sw-line:#dce6ef; color:var(--sw-ink); display:flex; flex-direction:column; }
        .status-workspace .sw-report { order:1; }
        .status-workspace .sw-guidance { order:2; }
        .status-workspace .sw-actions { order:3; }
        .status-workspace .sw-hero { display:flex; align-items:center; justify-content:space-between; gap:1.25rem; padding:clamp(1.25rem,3vw,2rem); border-radius:1.1rem; color:#fff; background:linear-gradient(125deg,#123b65,#147eb5); box-shadow:0 14px 34px rgba(20,68,106,.16); }
        .status-workspace .sw-hero h1 { color:#fff; font-size:clamp(1.5rem,2.4vw,2rem); font-weight:750; margin:.25rem 0 .45rem; }
        .status-workspace .sw-hero p { color:rgba(255,255,255,.88); margin:0; max-width:760px; }
        .status-workspace .sw-eyebrow { text-transform:uppercase; letter-spacing:.12em; font-weight:700; font-size:.72rem; opacity:.8; }
        .status-workspace .sw-section { margin-top:1.25rem; }
        .status-workspace .sw-panel { height:100%; border:1px solid var(--sw-line); border-radius:1rem; background:#fff; box-shadow:0 8px 24px rgba(29,57,82,.055); overflow:hidden; }
        .status-workspace .sw-report .sw-panel { border-color:#bcdcf0; box-shadow:0 12px 30px rgba(19,104,151,.11); }
        .status-workspace .sw-report .sw-icon { color:#fff; background:#0879b4; }
        .status-workspace .sw-panel-head { display:flex; align-items:flex-start; gap:.85rem; padding:1.15rem 1.25rem; border-bottom:1px solid #e8eef4; }
        .status-workspace .sw-panel-head h2 { font-size:1.05rem; font-weight:750; margin:0 0 .2rem; color:var(--sw-ink); }
        .status-workspace .sw-panel-head p { margin:0; color:var(--sw-muted); font-size:.88rem; }
        .status-workspace .sw-icon { width:2.5rem; height:2.5rem; flex:0 0 2.5rem; display:grid; place-items:center; border-radius:.8rem; color:#0875ac; background:#eaf5fc; }
        .status-workspace .sw-panel-body { padding:1.15rem 1.25rem; }
        .status-workspace .sw-action-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.65rem; }
        .status-workspace .sw-action-grid .btn { min-height:2.75rem; display:flex; align-items:center; justify-content:flex-start; gap:.55rem; text-align:left; white-space:normal; border-radius:.7rem; font-weight:650; }
        .status-workspace .sw-note { padding:.85rem 1rem; border:1px solid #dbeaf5; border-radius:.75rem; color:#385d79; background:#f5faff; font-size:.9rem; }
        .status-workspace .sw-note ul { margin:.4rem 0 0; padding-left:1.15rem; }
        .status-workspace .sw-filter-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.85rem; align-items:end; }
        .status-workspace .sw-filter-grid label { display:block; margin-bottom:.35rem; color:#38536e; font-weight:650; font-size:.83rem; }
        .status-workspace .sw-filter-grid .form-control { min-height:2.8rem; border-color:#d5e0eb; border-radius:.7rem; }
        .status-workspace .sw-filter-submit { min-height:2.8rem; width:100%; border-radius:.7rem; font-weight:700; }
        @media (max-width: 992px) { .status-workspace .sw-filter-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
        @media (max-width: 640px) { .status-workspace .sw-hero { align-items:flex-start; } .status-workspace .sw-action-grid,.status-workspace .sw-filter-grid { grid-template-columns:1fr; } .status-workspace .sw-panel-body { padding:1rem; } }
    </style>
    <script>
        // Basic check if script is running
        console.log('Status page script initialized');

        // Check if jQuery is loaded
        if (typeof jQuery === 'undefined') {
            console.error('jQuery is not loaded!');
        } else {
            console.log('jQuery version:', jQuery.fn.jquery);
        }

        // Check if Bootstrap is loaded
        if (typeof bootstrap === 'undefined') {
            console.error('Bootstrap is not loaded!');
        } else {
            console.log('Bootstrap version:', bootstrap.Tooltip ? '5+' : 'Not found');
        }

        // Wait for document to be ready
        $(document).ready(function() {
            console.log('Document ready - status page loaded');

            // Debug: Check if button exists in DOM
            const $deleteBtn = $('#submitDeleteForm');
            if ($deleteBtn.length) {
                console.log('Delete button found in DOM');
            } else {
                console.log('Delete button not loaded yet - this is normal during initial page load');
            }

            // Initialize modal - only once
            if (!window.deleteModalInitDone) {
                const deleteModalEl = document.getElementById('deleteResults');
                if (!deleteModalEl) {
                    console.error('Delete modal element not found!');
                } else {
                    window.deleteModalInstance = new bootstrap.Modal(deleteModalEl);
                    console.log('Delete modal initialized successfully');
                }
                window.deleteModalInitDone = true;
            }

            // Debug modal events - attach only once
            if (!window.modalEventsAttached) {
                const modalEl = document.getElementById('deleteResults');
                if (modalEl) {
                    modalEl.addEventListener('show.bs.modal', function(event) {
                        console.log('Modal is about to be shown', event);
                    });

                    modalEl.addEventListener('shown.bs.modal', function(event) {
                        console.log('Modal is now shown', event);
                    });

                    window.modalEventsAttached = true;
                }
            }

            // Modal is already initialized in the code above
            // No need to reinitialize

            // Bootstrap will handle opening the modal via data-bs-toggle and data-bs-target
            // Add click handler for the submit button
            $(document).on('click', '#submitDeleteForm', function() {
                console.log('Submit button clicked');
                $('#deleteResultsForm').submit();
            });

            // Add debug styles for modal
            const style = document.createElement('style');
            style.textContent = `
        #deleteResults {
            z-index: 9999 !important;
        }
        #deleteResults .modal-dialog {
            max-width: 800px;
        }
    `;
            document.head.appendChild(style);

            // Debug: Log when document is ready
            console.log('Document ready - setting up form handler');

            // Handle form submission
            $('#deleteResultsForm').off('submit').on('submit', async function(e) {
                console.log('Form submit event triggered');
                e.preventDefault();
                console.log('Delete form submission started');

                // Prevent multiple clicks
                const $btn = $('#processDeleteBtn');
                console.log('Submit button found:', $btn.length > 0);
                $btn.prop('disabled', true);

                // Show we're starting the process
                const $progress = $('#deleteProgress');
                const $details = $('#deleteDetails');

                console.log('Progress element found:', $progress.length > 0);
                console.log('Details element found:', $details.length > 0);

                $progress.show();
                $details.html('<div class="alert alert-info">Starting deletion process...</div>');

                // Debug: Log form values
                console.log('Form values:', {
                    resultCodes: $('#resultCodes').val(),
                    session: $('#deleteSession').val(),
                    semester: $('#deleteSemester').val(),
                    confirmDelete: $('#confirmDelete').is(':checked')
                });

                try {
                    // Form validation
                    if (!$('#confirmDelete').is(':checked')) {
                        const msg = 'Please confirm that you understand this action cannot be undone.';
                        console.log('Validation failed:', msg);
                        alert(msg);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    const resultCodes = $('#resultCodes').val().trim();
                    const session = $('#deleteSession').val();
                    const semester = $('#deleteSemester').val();
                    const _token = $('input[name="_token"]').val(); // Get CSRF token

                    console.log('Form values:', {
                        resultCodes,
                        session,
                        semester
                    });

                    if (!resultCodes) {
                        const msg = 'Please enter at least one result code.';
                        console.log('Validation failed:', msg);
                        alert(msg);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    if (!session) {
                        const msg = 'Please select a session.';
                        console.log('Validation failed:', msg);
                        alert(msg);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    if (!semester) {
                        const msg = 'Please select a semester.';
                        console.log('Validation failed:', msg);
                        alert(msg);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    // Process batches
                    console.log('Starting batch processing');

                    // Prepare data
                    const codesArray = resultCodes.split(/[,\n]+/).map(code => code.trim()).filter(
                        code => code);
                    console.log('Codes to process:', codesArray);

                    if (codesArray.length === 0) {
                        const msg = 'Please enter at least one result code.';
                        console.log('Validation failed:', msg);
                        alert(msg);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    console.log(`Will process ${codesArray.length} code(s)`);
                    const totalCodes = codesArray.length;
                    // Show progress UI
                    $('#deleteDetails').empty();

                    // Initialize progress
                    let processed = 0;
                    let successCount = 0;
                    let failedCount = 0;
                    let failedCodes = [];

                    // Process deletion for a single code
                    const deleteCode = (code) => {
                        return $.ajax({
                            url: '/delete-result',
                            type: 'POST',
                            data: {
                                _token: _token, // Use the token from the form
                                code: code,
                                session: session,
                                semester: semester
                            },
                            dataType: 'json',
                            headers: {
                                'X-CSRF-TOKEN': _token
                            }
                        });
                    };

                    // Process a batch of codes
                    const processBatch = async (batch) => {
                        const results = [];
                        for (const code of batch) {
                            try {
                                const result = await deleteCode(code);
                                results.push({
                                    code,
                                    success: true,
                                    result
                                });
                            } catch (error) {
                                console.error('Error deleting code:', code, error);
                                results.push({
                                    code,
                                    success: false,
                                    error
                                });
                            }
                        }
                        return results;
                    };

                    console.log('Starting deletion for', codesArray.length, 'codes');
                    $('#deleteStatus').text(`Processing ${codesArray.length} codes...`);

                    // Process all codes in a single batch
                    const batchResults = await processBatch(codesArray);
                    console.log('Batch results:', batchResults);

                    // Process results
                    for (const {
                            code,
                            success,
                            result,
                            error
                        }
                        of batchResults) {
                        processed++;

                        if (success) {
                            const deleted = result.deleted_count || 0;
                            successCount += deleted;

                            if (result.message) {
                                $('#deleteDetails').append(
                                    `<div class="text-success">${code}: ${result.message}</div>`);
                            }
                        } else {
                            failedCount++;
                            failedCodes.push(code);
                            const errorMsg = error?.responseJSON?.error || error?.statusText ||
                                'Unknown error';
                            $('#deleteDetails').append(
                                `<div class="text-danger">${code}: ${errorMsg}</div>`);
                        }

                        // Update progress
                        const progress = Math.min(100, Math.floor((processed / codesArray.length) *
                            100));
                        const remaining = codesArray.length - processed;
                        const processingText = remaining > 0 ?
                            `Processing: ${processed}/${codesArray.length} (${progress}%) - ${remaining} remaining` :
                            `Completed: ${processed}/${codesArray.length} (100%)`;

                        $('#deleteProgressBar').css('width', progress + '%').attr('aria-valuenow',
                            progress);
                        $('#deleteStatus').text(processingText);

                        // Auto-scroll to bottom of details
                        const detailsDiv = document.getElementById('deleteDetails');
                        if (detailsDiv) {
                            detailsDiv.scrollTop = detailsDiv.scrollHeight;
                        }
                    }

                    // Show final result
                    let resultMessage =
                        `Processed ${processed} codes (${successCount} records deleted, ${failedCount} failed).`;
                    if (failedCount > 0) {
                        resultMessage += ' Failed codes: ' + failedCodes.join(', ');
                    }
                    $('#deleteDetails').prepend(
                        `<div class="alert ${failedCount > 0 ? 'alert-warning' : 'alert-success'}">${resultMessage}</div>`
                    );

                } catch (error) {
                    console.error('Error during deletion:', error);
                    const errorMsg = error?.responseJSON?.error || error?.statusText ||
                        'An unknown error occurred';
                    $('#deleteDetails').prepend(
                        `<div class="alert alert-danger">Error: ${errorMsg}</div>`
                    );
                } finally {
                    $btn.prop('disabled', false);
                }
            });

            // Clear form when modal is closed
            $('#deleteResults').on('hidden.bs.modal', function() {
                $('#resultCodes').val('');
                $('#confirmDelete').prop('checked', false);
                $('#deleteProgress').hide();
                $('#deleteProgressBar').css('width', '0%').attr('aria-valuenow', 0);
                $('#deleteStatus').text('Processing: 0/0 (0%)');
                $('#deleteDetails').empty();
                $('#processDeleteBtn').prop('disabled', false);
            });

            console.log('Event handlers initialized');

            // Result Status Modal Code
            // Initialize modal - only once
            if (!window.statusModalInitDone) {
                const statusModalEl = document.getElementById('resultStatus');
                if (statusModalEl) {
                    window.statusModalInstance = new bootstrap.Modal(statusModalEl);
                    console.log('Status modal initialized successfully');
                }
                window.statusModalInitDone = true;
            }

            // Add click handler for the status submit button
            $(document).on('click', '#submitStatusForm', function() {
                console.log('Status submit button clicked');
                $('#resultStatusForm').submit();
            });

            // Handle status form submission
            $('#resultStatusForm').off('submit').on('submit', async function(e) {
                console.log('Status form submit event triggered');
                e.preventDefault();
                console.log('Status form submission started');

                // Prevent multiple clicks
                const $btn = $('#submitStatusForm');
                console.log('Status submit button found:', $btn.length > 0);
                $btn.prop('disabled', true);

                // Show we're starting the process
                const $progress = $('#statusProgress');
                const $details = $('#statusUpdateDetails');

                console.log('Progress element found:', $progress.length > 0);
                console.log('Details element found:', $details.length > 0);

                $progress.show();
                $details.html('<div class="alert alert-info">Starting status update process...</div>');

                // Get form values
                const resultCodes = $('#statusResultCodes').val();
                const session = $('#statusSession').val();
                const semester = $('#statusSemester').val();
                const status = $('#statusValue').val();
                const _token = $('input[name="_token"]').val();

                // Debug: Log form values
                console.log('Form values:', {
                    resultCodes,
                    session,
                    semester,
                    status,
                    confirmStatusUpdate: $('#confirmStatusUpdate').is(':checked')
                });

                try {
                    // Form validation
                    if (!$('#confirmStatusUpdate').is(':checked')) {
                        const msg =
                            'Please confirm that you understand the implications of updating result status.';
                        console.log('Validation failed:', msg);
                        $('#statusUpdateDetails').html(`<div class="alert alert-danger">${msg}</div>`);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    if (!resultCodes) {
                        const msg = 'Please enter at least one result code.';
                        console.log('Validation failed:', msg);
                        $('#statusUpdateDetails').html(`<div class="alert alert-danger">${msg}</div>`);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    if (!session) {
                        const msg = 'Please select a session.';
                        console.log('Validation failed:', msg);
                        $('#statusUpdateDetails').html(`<div class="alert alert-danger">${msg}</div>`);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    if (!semester) {
                        const msg = 'Please select a semester.';
                        console.log('Validation failed:', msg);
                        $('#statusUpdateDetails').html(`<div class="alert alert-danger">${msg}</div>`);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    if (!status) {
                        const msg = 'Please select a status value.';
                        console.log('Validation failed:', msg);
                        $('#statusUpdateDetails').html(`<div class="alert alert-danger">${msg}</div>`);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    // Process batches
                    console.log('Starting batch processing for status update');

                    // Prepare data
                    const codesArray = resultCodes.split(/[,\n]+/).map(code => code.trim()).filter(
                        code => code);
                    console.log('Codes to process:', codesArray);

                    if (codesArray.length === 0) {
                        const msg = 'No valid result codes found.';
                        console.log('Validation failed:', msg);
                        $('#statusUpdateDetails').html(`<div class="alert alert-danger">${msg}</div>`);
                        $btn.prop('disabled', false);
                        return false;
                    }

                    // Update progress text
                    $('#statusUpdateStatus').text(`Will process ${codesArray.length} code(s)`);

                    // Track processed codes
                    let processed = 0;
                    let successCount = 0;
                    let failedCount = 0;
                    const failedCodes = [];

                    // Function to update status for a single code
                    const updateStatus = async (code) => {
                        try {
                            return await $.ajax({
                                url: '/update-result-status',
                                type: 'POST',
                                data: {
                                    _token: _token,
                                    code: code,
                                    session: session,
                                    semester: semester,
                                    status: status
                                },
                                dataType: 'json',
                                headers: {
                                    'X-CSRF-TOKEN': _token
                                }
                            });
                        } catch (err) {
                            return {
                                success: false,
                                error: err
                            };
                        }
                    };

                    // Process a batch of codes
                    const processBatch = async (batch) => {
                        const results = [];
                        for (const code of batch) {
                            try {
                                const response = await updateStatus(code);
                                results.push({
                                    code,
                                    success: response.success,
                                    result: response,
                                    error: null
                                });
                            } catch (error) {
                                results.push({
                                    code,
                                    success: false,
                                    result: null,
                                    error
                                });
                            }
                        }
                        return results;
                    };

                    console.log('Starting status update for', codesArray.length, 'codes');
                    $('#statusUpdateStatus').text(`Processing ${codesArray.length} codes...`);

                    // Process all codes in a single batch
                    const batchResults = await processBatch(codesArray);
                    console.log('Batch results:', batchResults);

                    // Process results
                    for (const {
                            code,
                            success,
                            result,
                            error
                        }
                        of batchResults) {
                        processed++;

                        if (success) {
                            const updated = result.updated_count || 0;
                            successCount += updated;

                            if (result.message) {
                                $('#statusUpdateDetails').append(
                                    `<div class="text-success">${code}: ${result.message}</div>`);
                            }
                        } else {
                            failedCount++;
                            failedCodes.push(code);
                            const errorMsg = error?.responseJSON?.error || error?.statusText ||
                                'Unknown error';
                            $('#statusUpdateDetails').append(
                                `<div class="text-danger">${code}: ${errorMsg}</div>`);
                        }

                        // Update progress
                        const progress = Math.min(100, Math.floor((processed / codesArray.length) *
                            100));
                        const remaining = codesArray.length - processed;
                        const processingText = remaining > 0 ?
                            `Processing: ${processed}/${codesArray.length} (${progress}%) - ${remaining} remaining` :
                            `Completed: ${processed}/${codesArray.length} (100%)`;

                        $('#statusProgressBar').css('width', progress + '%').attr('aria-valuenow',
                            progress);
                        $('#statusUpdateStatus').text(processingText);

                        // Auto-scroll to bottom of details
                        const detailsDiv = document.getElementById('statusUpdateDetails');
                        if (detailsDiv) {
                            detailsDiv.scrollTop = detailsDiv.scrollHeight;
                        }
                    }

                    // Show final result
                    let resultMessage =
                        `Processed ${processed} codes (${successCount} records updated, ${failedCount} failed).`;
                    if (failedCount > 0) {
                        resultMessage += ' Failed codes: ' + failedCodes.join(', ');
                    }
                    $('#statusUpdateDetails').prepend(
                        `<div class="alert ${failedCount > 0 ? 'alert-warning' : 'alert-success'}">${resultMessage}</div>`
                    );

                } catch (error) {
                    console.error('Error during status update:', error);
                    const errorMsg = error?.responseJSON?.error || error?.statusText ||
                        'An unknown error occurred';
                    $('#statusUpdateDetails').prepend(
                        `<div class="alert alert-danger">Error: ${errorMsg}</div>`
                    );
                } finally {
                    $btn.prop('disabled', false);
                }
            });

            // Clear form when modal is closed
            $('#resultStatus').on('hidden.bs.modal', function() {
                $('#statusResultCodes').val('');
                $('#confirmStatusUpdate').prop('checked', false);
                $('#statusProgress').hide();
                $('#statusProgressBar').css('width', '0%').attr('aria-valuenow', 0);
                $('#statusUpdateStatus').text('Processing: 0/0 (0%)');
                $('#statusUpdateDetails').empty();
                $('#submitStatusForm').prop('disabled', false);
            });
        });
    </script>

    <!-- [ Main Content ] start -->
    <main class="status-workspace">
        <section class="sw-hero">
            <div>
                <div class="sw-eyebrow"><i class="fas fa-graduation-cap me-1"></i> Academic records</div>
                <h1>Student status &amp; registration</h1>
                <p>Manage academic status, course registrations and result records from one workspace.</p>
            </div>
            <span class="badge rounded-pill bg-light text-primary px-3 py-2"><i class="fas fa-shield-alt me-1"></i> Staff workspace</span>
        </section>

        <section class="sw-section sw-guidance">
            <div class="sw-note"><strong><i class="fas fa-info-circle me-1"></i> Importing status records</strong>
                <ul>
                    <li>Upload each student’s status under the academic session and level the record belongs to.</li>
                    <li>Separate carryover course codes with commas, for example: <code>CMC101, GMC101, TMT304</code>.</li>
                </ul>
            </div>
        </section>

        <section class="sw-section sw-actions row g-3">
            <div class="col-lg-6">
                <div class="sw-panel">
                    <div class="sw-panel-head"><span class="sw-icon"><i class="fas fa-users-cog"></i></span><div><h2>Student records</h2><p>Import, prepare and update student registration data.</p></div></div>
                    <div class="sw-panel-body sw-action-grid">
                        <button type="button" class="btn btn-outline-primary uploadAction" data-bs-toggle="modal" data-bs-target="#import"><i class="fas fa-upload"></i> Import status</button>
                        <a href="{{ url('uploads/STATUS TEMPLATE UNIMAID.xlsx') }}" class="btn btn-outline-secondary" download="STATUS TEMPLATE.xlsx"><i class="fas fa-file-download"></i> Download template</a>
                        @if (strtoupper(session('username')) == 'SP11913' || strtoupper(session('username')) == 'SU')
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#promoteStudent"><i class="fas fa-user-plus"></i> Promote students</button>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#courseReg"><i class="fas fa-book"></i> Course registration</button>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#deCourse"><i class="fas fa-user-graduate"></i> DE course registration</button>
                            <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#reRegistration"><i class="fas fa-redo"></i> Re-registration</button>
                            <a href="/session history" class="btn btn-outline-secondary"><i class="fas fa-history"></i> Session history</a>
                            <a href="/student course registration" class="btn btn-outline-secondary"><i class="fas fa-list-alt"></i> Student course registrations</a>
                        @endif
                    </div>
                </div>
            </div>
            @if (strtoupper(session('username')) == 'SP11913' || strtoupper(session('username')) == 'SU')
                <div class="col-lg-6">
                    <div class="sw-panel">
                        <div class="sw-panel-head"><span class="sw-icon"><i class="fas fa-file-signature"></i></span><div><h2>Result actions</h2><p>Apply approved results or maintain their records.</p></div></div>
                        <div class="sw-panel-body sw-action-grid">
                            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#applyResult"><i class="fas fa-check-double"></i> Apply approved results</button>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#resultStatus"><i class="fas fa-sliders-h"></i> Update result status</button>
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteResults"><i class="fas fa-trash-alt"></i> Delete results</button>
                        </div>
                    </div>
                </div>
            @endif
        </section>

        <section class="sw-section sw-report">
            <div class="sw-panel">
                <div class="sw-panel-head"><span class="sw-icon"><i class="fas fa-file-pdf"></i></span><div><h2>Generate Status</h2><p>Choose a faculty, department or programme if needed, then select the session and level.</p></div><span class="badge rounded-pill bg-primary ms-auto">Main activity</span></div>
                <div class="sw-panel-body">
                    <form class="needs-validation" novalidate method="GET" action="/print-status-pdf">
                        <div class="sw-filter-grid">
                            <div><label for="facultyf">Faculty / college</label><select class="form-control searchable-select status-faculty-filter" data-placeholder="All faculties" name="faculty" id="facultyf"><option value="">All faculties</option>@foreach ($faculty as $roww)<option value="{{ $roww->code }}">{{ $roww->title }}</option>@endforeach</select></div>
                            <div><label for="departmentf">Department</label><select class="form-control searchable-select status-department-filter" data-placeholder="All departments" id="departmentf" name="department"><option value="">All departments</option>@foreach (($statusDepartments ?? collect()) as $departmentOption)<option value="{{ $departmentOption->code }}" data-faculty="{{ $departmentOption->faculty }}">{{ $departmentOption->title }}</option>@endforeach</select></div>
                            <div><label for="programf">Programme <span class="text-danger">*</span></label><select class="form-control searchable-select status-program-filter" data-placeholder="Choose a programme" id="programf" name="program" required><option value="">Choose a programme</option>@foreach (($statusPrograms ?? collect()) as $programOption)<option value="{{ $programOption->code }}" data-faculty="{{ $programOption->faculty }}" data-department="{{ $programOption->department }}">{{ $programOption->title }}</option>@endforeach</select></div>
                            <div><label for="statusSessionFilter">Academic session <span class="text-danger">*</span></label><select class="form-control" id="statusSessionFilter" name="session" required><option value="">Select session</option>@foreach ($session as $ses)<option value="{{ $ses->title }}">{{ $ses->title }}</option>@endforeach</select></div>
                            <div><label for="statusLevelFilter">Level</label><select class="form-control" id="statusLevelFilter" name="level" required><option value="">Select level</option>@for ($i = 1; $i <= 7; $i++)<option value="{{ $i * 100 }}">{{ $i * 100 }} level</option>@endfor</select></div>
                        </div>
                        <input type="hidden" name="type" value="FINAL">
                        <div class="d-flex justify-content-end mt-3"><button type="submit" class="btn btn-primary px-4 sw-filter-submit"><i class="fas fa-file-pdf me-2"></i>Generate Status</button></div>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>
<!-- [ Main Content ] end -->
</div>
<!-- Show modal content -->
<div id="import" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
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
                    <a href="{{ url('uploads/STATUS TEMPLATE UNIMAID.xlsx') }}" class="btn btn-sm btn-outline-primary"
                        download="STATUS TEMPLATE.xlsx"><i class="fas fa-download me-1"></i> Download status upload template</a>
                </div>

                <form class="form-group" action="upload status" method="POST" enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <div class="form-group">
                            <label for="faculty1">Faculty</label>
                            <select class="form-control faculty" id="faculty1" name="faculty" lang="1"
                                required>
                                <option value="">Select Option</option>
                                @foreach ($faculty as $row)
                                    <option value="{{ $row->code }}">{{ $row->title }}</option>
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
                            <label for="level">Level</label>
                            <select class="form-control" id="level" name="level">
                                <option value="">Select Option</option>
                                @for ($i = 1; $i <= 7; $i++)
                                    <option value="{{ $i * 100 }}">{{ $i * 100 }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="mode">Select Mode</label>
                            <select class="form-control" id="mode" name="mode">
                                <option value="">Select Option</option>
                                <option value="regular">Regular</option>
                                <option value="spill">Spill</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="file"></label>
                            <input type="file" name="file" id="file" accept=".xlsx, .xls"
                                class="form-control">
                        </div>
                        <!-- Details View End -->
                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Assign</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
<div id="courseReg" class="modal fade" tabindex="-1" aria-labelledby="courseRegLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div><h5 class="modal-title" id="courseRegLabel">Register first-year courses</h5><small class="text-muted">For students admitted at 100 level</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ url('/register-courses') }}" method="GET">
                <div class="modal-body">
                    <p class="text-muted">This creates the mapped 100-level core courses for eligible students in the selected faculty and entry session.</p>
                    <div class="mb-3"><label for="courseRegFaculty" class="form-label">Faculty / college</label><select class="form-select" id="courseRegFaculty" name="faculty" required><option value="">Select faculty</option>@foreach ($faculty as $row)<option value="{{ $row->code }}">{{ $row->title }}</option>@endforeach</select></div>
                    <div><label for="courseRegSession" class="form-label">Entry session</label><select class="form-select" id="courseRegSession" name="session" required><option value="">Select session</option>@foreach ($session as $row)<option value="{{ $row->title }}" {{ $row->title === ($currentSession ?? null) ? 'selected' : '' }}>{{ $row->title }}</option>@endforeach</select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-play me-1"></i> Start registration</button></div>
            </form>
        </div>
    </div>
</div>
<div id="deCourse" class="modal fade" tabindex="-1" aria-labelledby="deCourseLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div><h5 class="modal-title" id="deCourseLabel">Register Direct Entry courses</h5><small class="text-muted">For new DE students admitted at 200 level</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ url('/register-courses-new-student') }}" method="GET">
                <div class="modal-body">
                    <div class="alert alert-info mb-3">This registers 200-level core courses and every 100-level course marked <strong>Direct-entry foundation: Yes</strong> in the student’s programme mapping.</div>
                    <label for="deCourseSession" class="form-label">Entry session</label>
                    <select class="form-select" id="deCourseSession" name="session" required><option value="">Select session</option>@foreach ($session as $row)<option value="{{ $row->title }}" {{ $row->title === ($currentSession ?? null) ? 'selected' : '' }}>{{ $row->title }}</option>@endforeach</select>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-user-graduate me-1"></i> Start DE registration</button></div>
            </form>
        </div>
    </div>
</div>
<div id="applyResult" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="applyResultLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title" id="applyResultLabel"><i class="fas fa-check-double me-2"></i>Apply approved results</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form class="form-group" action="{{ url('/apply-result') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info small">
                        <strong>What this does:</strong> matches final VC-approved results to the exact student,
                        course, session and semester registration. A missing student result is marked F only when
                        that course already has a result in the same session, level and academic scope. If the
                        course has no result for that session and scope, its registrations are left unchanged.
                    </div>
                    <div class="form-group mb-3">
                        <label for="applySession" class="form-label">Academic session <span class="text-danger">*</span></label>
                        <select class="form-control" name="session" id="applySession" required>
                            <option value="">Select session</option>
                            @foreach ($session as $row)
                                <option value="{{ $row->title }}" {{ ($row->title === ($currentSession ?? null)) ? 'selected' : '' }}>{{ $row->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label for="facultyff" class="form-label">Faculty <span class="text-danger">*</span></label>
                        <select class="form-control faculty" lang="ff" name="faculty" id="facultyff" required>
                            <option value="">Select faculty</option>
                            @foreach ($faculty as $roww)
                                <option value="{{ $roww->code }}">{{ $roww->title }} ({{ $roww->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label for="departmentff" class="form-label">Department <span class="text-danger">*</span></label>
                        <select class="form-control department" lang="ff" id="departmentff" name="department" required>
                            <option value="">Select faculty first</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label for="applyLevel" class="form-label">Level <span class="text-danger">*</span></label>
                        <select class="form-control" name="levels" id="applyLevel" required>
                            <option value="">Select level</option>
                            @for ($i = 1; $i <= 8; $i++)
                                <option value="{{ $i * 100 }}">{{ $i * 100 }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="applyByDept" name="by_department" value="1">
                        <label class="form-check-label" for="applyByDept">
                            Match by department column
                            <small class="d-block text-muted">Use this only when the uploaded result department is reliable; otherwise the department’s active programmes are used.</small>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-play me-1"></i> Start reconciliation</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div id="promoteStudent" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Promote Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">

                <form class="form-group" action="/generate-status" method="GET" enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <div class="form-group">
                            <label for="faculty1">Faculty</label>
                            <select class="form-control faculty" id="faculty1p" name="faculty" lang="1p"
                                required>
                                <option value="">Select Option</option>
                                @foreach ($faculty as $row)
                                    <option value="{{ $row->code }}">{{ $row->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="department1">Department</label>
                            <select class="form-control department" id="department1p" name="department"
                                lang="1p" required>
                                <option value="">Select Faculty First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="program1p">Program</label>
                            <select class="form-control" id="program1p" name="program" lang="1p" required>
                                <option value="">Select Department First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="level">Level</label>
                            <select class="form-control" id="level" name="level">
                                <option value="">Select Option</option>
                                @for ($i = 1; $i <= 7; $i++)
                                    <option value="{{ $i * 100 }}">{{ $i * 100 }}</option>
                                @endfor
                            </select>
                        </div>
                        <!-- Details View End -->
                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Process</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<div id="reRegistration" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Re-Registration</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
            </div>
            <div class="card">

                <form class="form-group" action="/re-register" method="GET" enctype="multipart/form-data">
                    <div class="card-body">
                        <!-- Details View Start -->
                        @csrf
                        <div class="form-group">
                            <label for="faculty1">Faculty</label>
                            <select class="form-control faculty" id="faculty1re" name="faculty" lang="1re"
                                required>
                                <option value="">Select Option</option>
                                @foreach ($faculty as $row)
                                    <option value="{{ $row->code }}">{{ $row->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="department1">Department</label>
                            <select class="form-control department" id="department1re" name="department"
                                lang="1re" required>
                                <option value="">Select Faculty First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="program1re">Program</label>
                            <select class="form-control" id="program1re" name="program" lang="1re" required>
                                <option value="">Select Department First</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="level">Level</label>
                            <select class="form-control" id="level" name="level">
                                <option value="">Select Option</option>
                                @for ($i = 1; $i <= 7; $i++)
                                    <option value="{{ $i * 100 }}">{{ $i * 100 }}</option>
                                @endfor
                            </select>
                            <label for="session">Session</label>
                            <select class="form-control" id="session" name="session">
                                <option value="">Select Option</option>
                                @foreach ($session as $row)
                                    <option value="{{ $row->title }}">{{ $row->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <!-- Details View End -->
                        <button type="button" class="btn btn-info" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Re-Register</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<div id="deleteResults" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="deleteResultsLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="deleteResultsForm" action="javascript:void(0);">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteResultsLabel">Delete Results</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <strong>Warning!</strong> This action will permanently delete the selected results. This cannot
                        be undone.
                    </div>
                    <div class="form-group">
                        <label for="resultCodes">Enter Result Codes (one per line or comma-separated)</label>
                        <textarea class="form-control" id="resultCodes" name="resultCodes" rows="5"
                            placeholder="e.g. ABC123, XYZ456
    DEF789"></textarea>
                    </div>
                    <div class="form-group mt-3">
                        <label for="deleteSession">Session</label>
                        <select class="form-control" id="deleteSession" name="session" required>
                            <option value="">Select Session</option>
                            @foreach ($session as $row)
                                <option value="{{ $row->title }}">{{ $row->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mt-3">
                        <label for="deleteSemester">Semester</label>
                        <select class="form-control" name="semester" id="deleteSemester">
                            <option value="">Select Semester</option>
                            @include('partials.semester_options')
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="confirmDelete" name="confirmDelete"
                            required>
                        <label class="form-check-label" for="confirmDelete">
                            I understand that this action cannot be undone and I have verified the result codes
                        </label>
                    </div>

                    <div id="deleteProgress" style="display: none;">
                        <div class="progress mb-3">
                            <div id="deleteProgressBar"
                                class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                                style="width: 0%"></div>
                        </div>
                        <div id="deleteStatus" class="text-muted">Processing: 0/0 (0%)</div>
                        <div id="deleteDetails" class="small text-muted"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="submitDeleteForm" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i> Process Deletion
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Result Status Modal -->
<div id="resultStatus" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="resultStatusLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="resultStatusForm" action="javascript:void(0);">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="resultStatusLabel">
                        <i class="fas fa-edit me-2"></i> Update Result Status
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong>Info:</strong> This action will update the approval status of the selected results.
                    </div>
                    <div class="form-group">
                        <label for="statusResultCodes">Enter Result Codes (one per line or comma-separated)</label>
                        <textarea class="form-control" id="statusResultCodes" name="resultCodes" rows="5"
                            placeholder="e.g. ABC123, XYZ456
    DEF789"></textarea>
                    </div>
                    <div class="form-group mt-3">
                        <label for="statusSession">Session</label>
                        <select class="form-control" id="statusSession" name="session" required>
                            <option value="">Select Session</option>
                            @foreach ($session as $row)
                                <option value="{{ $row->title }}">{{ $row->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mt-3">
                        <label for="statusSemester">Semester</label>
                        <select class="form-control" id="statusSemester" name="semester" required>
                            <option value="">Select Semester</option>
                            @include('partials.semester_options')
                        </select>
                    </div>
                    <div class="form-group mt-3">
                        <label for="statusValue">Status</label>
                        <select class="form-control" id="statusValue" name="status" required>
                            <option value="">Select Status</option>
                            <option value="system">Lecturer Level</option>
                            <option value="lecturer">Departmental Level</option>
                            <option value="hod">Faculty Level</option>
                            <option value="dean">Course System Level</option>
                            <option value="cs">VC Level</option>
                            <option value="vc">Approve</option>
                        </select>
                    </div>
                    <div class="form-check mb-3 mt-3">
                        <input class="form-check-input" type="checkbox" id="confirmStatusUpdate"
                            name="confirmStatusUpdate" required>
                        <label class="form-check-label" for="confirmStatusUpdate">
                            I understand the implications of changing the approval status for these results
                        </label>
                    </div>

                    <div id="statusProgress" style="display: none;">
                        <div class="progress mb-3">
                            <div id="statusProgressBar"
                                class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                                style="width: 0%"></div>
                        </div>
                        <div id="statusUpdateStatus" class="text-muted">Processing: 0/0 (0%)</div>
                        <div id="statusUpdateDetails" class="small text-muted"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" id="submitStatusForm" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Update Status
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
