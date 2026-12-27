@php
    $selectedSession = $nelfundSelectedSession;
    $sessionParams = ['session' => $selectedSession];
    $money = fn ($value) => '₦' . number_format((float) $value, 2);
    $serviceLabel = fn ($value) => $value === \App\Services\NelfundPaymentService::DESCRIPTION ? 'School fees' : ($value === 'HOSTEL-MAINTENANCE/FEES' ? 'Hostel accommodation' : ($value ?: 'Other payment'));
    $can = fn ($action) => \App\Support\PortalPermission::allows('/nelfund-officer', $action);
    $canPrint = $can('getpdf'); $canEdit = $can('update'); $canDelete = $can('delete'); $canBulkDelete = $can('bulk_delete');
    $pendingActions = $nelfundPendingInvoiceActions ?? [];
@endphp
@if($nelfundRecords->count())
    <div class="nf-table-wrap"><table class="nf-table nf-responsive-table nfm-table">
        <thead><tr>@if($canBulkDelete)<th class="nfm-select-col"><input type="checkbox" data-nfm-select-all aria-label="Select all removable payments on this page"></th>@endif<th>Student</th><th>Academic placement</th><th>Payment details</th><th class="nf-num">Amount</th><th>Updated</th><th>Actions</th></tr></thead>
        <tbody>
            @foreach($nelfundRecords as $record)
                @php
                    $studentName = $record->student_name ?: (preg_replace('/\s*\([^)]*\)\s*$/', '', (string) $record->name) ?: 'Student record');
                    $studentNumber = $record->student_number ?: $record->student_user_id;
                    $editable = $record->description === \App\Services\NelfundPaymentService::DESCRIPTION;
                    $displayAmount = (float) $record->base_amount > 0 ? $record->base_amount : $record->amount;
                    $pendingAction = $pendingActions[(int) $record->id] ?? null;
                @endphp
                <tr>
                    @if($canBulkDelete)<td class="nfm-select-col" data-label="Select">@if($editable && !$pendingAction)<input type="checkbox" data-nfm-select value="{{ $record->id }}" aria-label="Select {{ $studentName }}">@else<input type="checkbox" data-nfm-select value="{{ $record->id }}" aria-label="Select {{ $studentName }}" disabled title="This record is awaiting administrator approval">@endif</td>@endif
                    <td class="nf-person-col" data-label="Student"><span class="nf-cell-name">{{ $studentName }}</span><small class="nfm-student-id">{{ $studentNumber ?: 'ID not recorded' }}</small></td>
                    <td data-label="Academic placement"><span>{{ $record->program_title ?: $record->program ?: 'Not recorded' }}<small>{{ $record->faculty_title ?: $record->faculty }}{{ $record->level ? ' · '.$record->level.' level' : '' }}</small></span></td>
                    <td data-label="Payment details"><span><strong>{{ $record->rrr ?: 'No reference' }}</strong><small>{{ $record->session ?: 'Not recorded' }} · {{ $serviceLabel($record->description) }}</small></span></td>
                    <td class="nf-num" data-label="Amount"><strong class="nfm-amount">{{ $money($displayAmount) }}</strong></td>
                    <td data-label="Updated">{{ $record->updated_at ? \Illuminate\Support\Carbon::parse($record->updated_at)->format('d M Y') : '—' }}</td>
                    <td data-label="Actions"><div class="nfm-row-actions"
                        data-id="{{ $record->id }}" data-student="{{ $studentNumber }}" data-name="{{ $studentName }}" data-reference="{{ $record->rrr }}" data-session="{{ $record->session }}" data-level="{{ $record->level }}" data-amount="{{ $displayAmount }}">
                        @if($canPrint && $record->rrr)<a class="nf-btn nf-small" href="{{ route('nelfund-officer.receipt', ['rrr' => $record->rrr]) }}" target="_blank" rel="noopener" title="Print receipt"><i class="fas fa-print"></i><span>Receipt</span></a>@endif
                        @if($pendingAction)<span class="nf-pill nfm-pending-pill" title="This request must be reviewed by an administrator"><i class="fas fa-hourglass-half"></i> Awaiting approval</span>
                        @elseif($editable && $canEdit)<button class="nf-btn nf-small" type="button" data-nfm-action="edit" title="Edit payment"><i class="fas fa-edit"></i><span>Edit</span></button>@endif
                        @if(!$pendingAction && $editable && $canDelete)<button class="nf-btn nf-small nfm-danger-outline" type="button" data-nfm-action="delete" title="Remove payment"><i class="fas fa-trash-alt"></i><span>Remove</span></button>@endif
                        @if(!$editable && ($canEdit || $canDelete))<small>Managed by payment service</small>@endif
                    </div></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
    <footer class="nf-pagination nfm-pagination"><span>Showing {{ number_format($nelfundRecords->firstItem()) }}–{{ number_format($nelfundRecords->lastItem()) }} of {{ number_format($nelfundRecords->total()) }} records</span>{{ $nelfundRecords->onEachSide(1)->links('pagination::bootstrap-4') }}</footer>
@else
    <div class="nf-empty"><i class="fas fa-search"></i><strong>No matching payments</strong>Try a different academic session or change the filters.<div style="margin-top:12px"><a class="nf-btn nf-small" data-nfm-reset href="{{ route('nelfund-officer.manage', $sessionParams) }}">Clear filters</a></div></div>
@endif
