<?php

namespace App\Services;

use App\Http\Controllers\SystemSettingsController;
use App\Support\NelfundActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/** Posting rules for NELFUND school-fee credits. Never writes other sponsors' records. */
final class NelfundPaymentService
{
    public const DESCRIPTION = 'UNIVERSITY OF MAIDUGURI-1000127 FEES';
    public const PAID = ['Paid', 'Successful', 'Success'];
    // Spreadsheet imports are capped by rows as well as the controller's file-size rule.
    // The reader still validates one sheet and a maximum of 50 columns before processing.
    public const MAX_UPLOAD = 100000;
    public const MAX_UPLOAD_FILE_KB = 51200; // 50 MB
    public const LOOKUP_CHUNK = 1000;
    public const MAX_MANUAL = 250;
    public const CHUNK = 50;

    public function readWorkbook($file): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $sheets = $reader->listWorksheetInfo($file->getRealPath());
        if (!$sheets || $sheets[0]['totalRows'] > self::MAX_UPLOAD + 1 || $sheets[0]['totalColumns'] > 50) {
            throw ValidationException::withMessages(['file' => 'Use one worksheet containing at most 100,000 payment rows and 50 columns.']);
        }
        if (method_exists($reader, 'setReadDataOnly')) $reader->setReadDataOnly(true);
        if (method_exists($reader, 'setLoadSheetsOnly')) $reader->setLoadSheetsOnly($sheets[0]['worksheetName']);
        $book = $reader->load($file->getRealPath());
        try {
            $sheet = $book->getSheet(0);
            $values = $sheet->toArray(null, false, false, false);
            $header = array_map(fn ($v) => preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $v))), array_shift($values) ?? []);
            // Legacy admin columns: ID, three descriptive columns, level, amount, reference.
            $aliases = [
                'student' => ['studentid', 'studentnumber', 'studentidnumber', 'idnumber', 'matricno', 'matricnumber', 'matriculationnumber', 'username', 'id'],
                'level' => ['level', 'studentlevel'], 'amount' => ['amount', 'amountpaid', 'paymentamount'],
                'reference' => ['reference', 'paymentreference', 'rrr', 'ref', 'transactionreference'],
            ];
            $columns = [];
            foreach ($aliases as $key => $names) {
                foreach ($header as $index => $name) if (in_array($name, $names, true)) { $columns[$key] = $index; break; }
            }
            if (count($columns) !== 4 && count($header) >= 7) $columns = ['student' => 0, 'level' => 4, 'amount' => 5, 'reference' => 6];
            if (count($columns) !== 4) throw ValidationException::withMessages(['file' => 'Use the provided template or the existing seven-column admin payment workbook.']);
            $rows = [];
            foreach ($values as $index => $cells) {
                $row = ['row' => $index + 2];
                foreach ($columns as $key => $col) $row[$key] = trim((string) ($cells[$col] ?? ''));
                if (collect(array_intersect_key($row, $columns))->contains(fn ($value) => $value !== '')) $rows[] = $row;
            }
            return $rows;
        } finally { $book->disconnectWorksheets(); }
    }

    public function students(string $search, ?string $session = null): array
    {
        $search = trim($search);
        if (mb_strlen($search) < 2) return [];
        $escape = fn ($value) => addcslashes($value, '%_\\');
        $prefix = $escape($search).'%';
        $words = array_slice(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 5);
        $base = DB::table('students')->where('user_id', '>', 0)->whereNotNull('username')->where('username', '!=', '')
            ->select('username', 'fullname', 'program', 'faculty', 'department', 'level', 'session_of_entry', 'level_of_entry');
        // Try the indexed prefix first. Only use a contains search if more
        // matches are needed, and resolve academic titles after limiting rows.
        $isId = preg_match('/[0-9\/]/', $search) === 1;
        $column = $isId ? 'username' : 'fullname';
        $rows = (clone $base)->where($column, 'like', $prefix)->orderBy($column)->limit(15)->get();
        if ($rows->count() < 15 && mb_strlen($search) >= 3) {
            $fallback = (clone $base)->whereNotIn('username', $rows->pluck('username'));
            if ($isId) $fallback->where('username', 'like', '%'.$escape($search).'%');
            else foreach ($words as $word) $fallback->where('fullname', 'like', '%'.$escape($word).'%');
            $rows = $rows->concat($fallback->orderBy($column)->limit(15-$rows->count())->get());
        }
        $key = fn ($program, $faculty, $department) => strtoupper(trim((string) $program).'|'.trim((string) $faculty).'|'.trim((string) $department));
        $titles = DB::table('program')->whereIn('code',$rows->pluck('program')->filter()->unique())
            ->orderByDesc('status')->orderBy('id')->get(['code','faculty','department','title'])
            ->unique(fn ($program) => $key($program->code,$program->faculty,$program->department))
            ->keyBy(fn ($program) => $key($program->code,$program->faculty,$program->department));

        $history = $session && $rows->isNotEmpty()
            ? DB::table('session_history')->where('session', $session)->whereIn('username', $rows->pluck('username'))
                ->orderByDesc('id')->get(['username', 'level'])->unique('username')->keyBy('username') : collect();
        return $rows->map(function ($student) use ($session, $history, $titles, $key) {
            $student->program_title = $titles->get($key($student->program,$student->faculty,$student->department))->title ?? $student->program;
            $student->session_level = $session && $session === (string) $student->session_of_entry
                ? $student->level_of_entry : ($history->get($student->username)->level ?? null);
            unset($student->faculty,$student->department);
            return $student;
        })->all();
    }

    /** Validate the whole batch in bounded queries; errors do not become credits. */
    public function prepare(array $rows, string $session, string $type, ?int $exceptId = null): array
    {
        if (!DB::table('session')->where('title', $session)->exists()) throw ValidationException::withMessages(['session' => 'Select a valid academic session.']);
        if (!in_array($type, ['full', 'part'], true)) throw ValidationException::withMessages(['type' => 'Select a payment type.']);
        $service = SystemSettingsController::getRemitaServiceType('school_fees', config('services.remita.school_fees_key', ''));
        if (trim((string) $service) === '') throw ValidationException::withMessages(['session' => 'The school-fee payment service is not configured.']);
        $normal = fn ($value) => strtoupper(trim((string) $value));
        $students = [];
        $refs = [];
        $existing = [];
        $studentNumbers = collect($rows)->pluck('student')->map($normal)->filter()->unique()->values();
        foreach ($studentNumbers->chunk(self::LOOKUP_CHUNK) as $numbers) {
            $matches = DB::table('students as s')->leftJoin('users as u', 'u.id', '=', 's.user_id')
                ->where('s.user_id', '>', 0)->where(fn ($q) => $q->whereIn('s.username', $numbers)->orWhereIn('u.username', $numbers))
                ->get(['s.id', 's.user_id', 's.username', 's.fullname', 's.faculty', 's.department', 's.program', 's.level', 's.level_of_entry', 's.session_of_entry', 'u.username as account_username']);
            foreach ($matches as $student) {
                foreach (array_unique([$normal($student->username), $normal($student->account_username)]) as $key) {
                    if ($key === '') continue;
                    if (isset($students[$key]) && $students[$key] && $students[$key]->id !== $student->id) $students[$key] = false;
                    elseif (!array_key_exists($key, $students)) $students[$key] = $student;
                }
            }
        }
        foreach (collect($rows)->pluck('reference')->map($normal)->filter()->unique()->chunk(self::LOOKUP_CHUNK) as $chunk) {
            $matches = DB::table('invoices')
                ->whereIn('rrr', $chunk)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->get(['id', 'rrr', 'username', 'name', 'session', 'level', 'amount', 'base_amount', 'status', 'fees_type', 'description']);
            foreach ($matches as $match) {
                // Only a cancelled NELFUND credit releases its RRR. A
                // cancelled invoice for another service remains a conflict.
                if ($this->isReleasedNelfundCancellation($match)) continue;
                $refs[$normal($match->rrr)] = true;
                if ($match->fees_type === 'nelfund' && $match->description === self::DESCRIPTION) {
                    $existing[$normal($match->rrr)] = $match;
                }
            }
        }
        $uniqueStudents = collect($students)->filter()->unique('id')->values();
        $histories = [];
        $funded = [];
        foreach ($uniqueStudents->chunk(self::LOOKUP_CHUNK) as $chunk) {
            foreach (DB::table('session_history')->where('session', $session)->whereIn('username', $chunk->pluck('username'))->orderByDesc('id')->get(['username','program','level']) as $history) {
                $histories[$normal($history->username)] ??= $history;
            }
            foreach (DB::table('invoices')->whereIn('username', $chunk->pluck('user_id'))->where('session', $session)->where('fees_type', 'nelfund')
                ->where('description', self::DESCRIPTION)->whereIn('status', self::PAID)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->groupBy('username')->selectRaw('username, COUNT(*) as records, SUM(COALESCE(NULLIF(base_amount,0),amount,0)) as amount')->get() as $funding) $funded[(string) $funding->username] = $funding;
        }
        $programmes = DB::table('program')->select('code','faculty','department')->distinct()->get()->groupBy('code');
        $fees = DB::table('school_fees')->where('status', '1')->get(['faculty','department','program','level','type','amount'])
            ->groupBy(fn ($f) => implode('|', [$f->faculty,$f->department,$f->program,$f->level,$f->type]));
        $seen = []; $seenStudents = []; $prepared = []; $issues = [];
        foreach ($rows as $index => $row) {
            $number = $normal($row['student'] ?? ''); $reference = trim((string) ($row['reference'] ?? ''));
            $rowNumber = (int) ($row['row'] ?? $index + 1);
            $student = $students[$number] ?? null;
            $match = $existing[$normal($reference)] ?? null;
            $sameRecord = $match
                && $student
                && (string) $match->username === (string) $student->user_id
                && (string) $match->session === (string) $session;
            $error = null; $warning = null;
            if (!$student) $error = 'Student number was not found or matches more than one record.';
            elseif (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]{0,19}$/D', $reference)) $error = 'Enter a unique payment reference of up to 20 characters.';
            elseif (isset($seen[$normal($reference)])) $error = 'This payment reference is repeated in this batch.';
            elseif (isset($refs[$normal($reference)]) && !$sameRecord) $error = $this->referenceConflictMessage($reference, $match);
            if (!$error) {
                $history = $histories[$normal($student->username)] ?? null;
                $new = $session === trim((string) $student->session_of_entry);
                $academicType = $new ? 'NEW' : 'RETURNING';
                $historyLevel = $new ? $student->level_of_entry : ($history->level ?? null);
                $provided = trim((string) ($row['level'] ?? ''));
                $level = trim((string) ($historyLevel ?: $provided));
                if (!in_array($level, ['100','200','300','400','500','600','700'], true)) $error = 'Enter a valid level for the selected session (100 to 700).';
                elseif ($provided !== '' && $provided !== $level) $error = 'The entered level differs from the student\'s entry/session level ('.$level.').';
                elseif ($student->session_of_entry && strcmp($session, $student->session_of_entry) < 0) $error = 'The payment session predates the student\'s admission.';
                $program = ($history->program ?? null) ?: $student->program;
                $faculty = $student->faculty; $department = $student->department;
                if ($program !== $student->program) {
                    $matches = $programmes->get($program, collect());
                    $programMatch = $matches->first(fn ($p) => $p->faculty === $faculty && $p->department === $department) ?: ($matches->count() === 1 ? $matches->first() : null);
                    if (!$programMatch) $error = 'The programme recorded for this session could not be matched uniquely.';
                    else { $faculty = $programMatch->faculty; $department = $programMatch->department; }
                }
                $schedule = (float) ($fees->get(implode('|', [$faculty,$department,$program,$level,$academicType]), collect())->max('amount') ?? 0);
                $rawAmount = str_replace([',', ' '], '', trim((string) ($row['amount'] ?? '')));
                $amount = $type === 'full'
                    ? ($sameRecord && is_numeric($rawAmount) && (float) $rawAmount > 0 ? (float) $rawAmount : $schedule)
                    : (is_numeric($rawAmount) ? (float) $rawAmount : 0);
                $prior = $funded[(string) $student->user_id] ?? null;
                if (!$error && $type === 'full' && $prior && !$sameRecord) $error = 'This student already has NELFUND funding for this session. Use part payment or edit the existing record.';
                if (!$error && $type === 'full' && isset($seenStudents[(string) $student->user_id]) && !$sameRecord) $error = 'This student already has a full-payment row in this batch.';
                if (!$error && (round($amount, 2) <= 0 || $amount > 100000000 || !is_finite($amount))) $error = $type === 'full' ? 'No valid school-fee amount was found.' : 'Enter a positive payment amount (maximum ₦100,000,000).';
                if (!$error && $type === 'full' && !$sameRecord && $rawAmount !== '' && (!is_numeric($rawAmount) || (float) $rawAmount != 0)) $error = 'For calculated full payments, leave amount blank or enter zero.';
                if (!$error && $type === 'part' && !$sameRecord && ($prior || isset($seenStudents[(string) $student->user_id]))) $warning = 'Additional funding for this student in this session.';
                if (!$error && $type === 'part' && $schedule > 0 && $amount > $schedule) $warning = 'Entered amount exceeds the fee schedule. Check the funding document.';
            }
            if ($error) { $issues[] = ['row'=>$rowNumber,'student'=>$number,'reference'=>$reference,'message'=>$error]; continue; }
            $seen[$normal($reference)] = true; $seenStudents[(string) $student->user_id] = true;
            $prepared[] = ['row'=>$rowNumber, 'existing_id'=>$sameRecord ? (int) $match->id : null, 'student_id'=>(int) $student->id, 'student_user_id'=>(string) $student->user_id,
                'student'=>$student->username, 'name'=>$student->fullname, 'reference'=>$reference, 'session'=>$session,
                'level'=>$level, 'faculty'=>$faculty, 'department'=>$department, 'program'=>$program, 'amount'=>round($amount,2),
                'service_type_id'=>$service, 'type'=>$type, 'warning'=>$warning];
        }
        return ['rows'=>$prepared,'issues'=>$issues];
    }

    public function post(array $row, string $source): int
    {
        return DB::transaction(function () use ($row, $source) {
            $this->assertAudit();
            $student = DB::table('students')->where('id', $row['student_id'])->where('user_id', $row['student_user_id'])->lockForUpdate()->first();
            if (!$student) throw ValidationException::withMessages(['student'=>'Student record changed. Review the payment again.']);
            if (!empty($row['existing_id'])) {
                $existing = DB::table('invoices')->where('id', $row['existing_id'])->lockForUpdate()->first();
                abort_unless($existing
                    && $this->normalReference($existing->rrr) === $this->normalReference($row['reference'])
                    && (string) $existing->username === (string) $row['student_user_id']
                    && (string) $existing->session === (string) $row['session']
                    && (string) $existing->fees_type === 'nelfund'
                    && (string) $existing->description === self::DESCRIPTION, 422,
                    'The existing NELFUND record no longer matches this student and session.');
                $fields = $this->fields($row);
                unset($fields['orderId']);
                DB::table('invoices')->where('id', $existing->id)->update($fields + [
                    'name' => $student->fullname.' ('.$student->username.')',
                    'status' => 'Paid',
                    'payment_method' => 'Upload',
                    'updated_at' => now(),
                ]);
                NelfundActivity::record('payment_updated', (int) $existing->id, array_merge(
                    $this->auditFields($row),
                    ['source'=>$source, 'upload_type'=>$row['type'], 'matched_existing'=>true,
                     'before'=>['amount'=>$existing->base_amount ?: $existing->amount],
                     'after'=>['amount'=>$row['amount']]]
                ));
                return (int) $existing->id;
            }
            // Older cancelled rows kept their original RRR before references
            // were released on removal. Move those legacy values aside now,
            // inside the same transaction, so the unique invoices.rrr index
            // permits the new payment record to be posted safely.
            $this->releaseCancelledReferences((string) $row['reference']);
            // Cancelled invoices are retained as audit records. Treat their
            // references as released, while preserving the global duplicate
            // guard for every active/non-cancelled invoice.
            $referenceRecords = DB::table('invoices')->where('rrr', $row['reference'])
                ->get(['status', 'fees_type', 'description']);
            if ($referenceRecords->contains(fn ($invoice) => !$this->isReleasedNelfundCancellation($invoice))) {
                throw ValidationException::withMessages(['reference' => $this->referenceConflictMessage($row['reference'])]);
            }
            if ($row['type'] === 'full' && DB::table('invoices')->where('username', $row['student_user_id'])->where('session', $row['session'])->where('fees_type','nelfund')->where('description',self::DESCRIPTION)->whereIn('status',self::PAID)->exists()) throw ValidationException::withMessages(['student'=>'The student already has funding for this session.']);
            $id = DB::table('invoices')->insertGetId(array_merge($this->fields($row), [
                'username'=>$row['student_user_id'], 'name'=>$student->fullname.' ('.$student->username.')', 'phone'=>'nelfund', 'email'=>'nelfund',
                'fees_type'=>'nelfund', 'amount_type'=>'nelfund', 'description'=>self::DESCRIPTION, 'payment_method'=>'Upload',
                'status'=>'Paid', 'created_at'=>now(), 'updated_at'=>now(),
            ]));
            NelfundActivity::record($source === 'upload' ? 'payment_imported' : 'payment_created', $id, array_merge($this->auditFields($row), ['source'=>$source,'upload_type'=>$row['type']]));
            return $id;
        }, 3);
    }

    public function editableQuery()
    {
        // Historical imports contain harmless casing/trailing-space differences.
        // Use the same normalized eligibility rule for officer edits/removals
        // and administrator approvals so a queued request cannot become
        // impossible to approve merely because of legacy formatting.
        return DB::table('invoices')
            ->whereRaw('LOWER(TRIM(COALESCE(fees_type, ""))) = ?', ['nelfund'])
            ->whereRaw('TRIM(COALESCE(description, "")) = ?', [self::DESCRIPTION])
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('paid','successful','success')");
    }

    public function update(int $id, array $input): void
    {
        DB::transaction(function () use ($id, $input) {
            $this->assertAudit();
            $invoice = $this->editableQuery()->where('id',$id)->lockForUpdate()->first();
            abort_unless($invoice, 404, 'This payment is not available for editing.');
            $student = DB::table('students')->where('user_id',$invoice->username)->first(['username']);
            if (!$student) throw ValidationException::withMessages(['student'=>'The linked student record was not found.']);
            $batch = $this->prepare([['student'=>$student->username,'reference'=>$input['reference'],'level'=>$input['level'] ?? '', 'amount'=>$input['amount']]], $input['session'], 'part', $id);
            if (!$batch['rows']) throw ValidationException::withMessages(['payment'=>$batch['issues'][0]['message']]);
            $row = $batch['rows'][0];
            $fields = $this->fields($row);
            // Keep the original service and placement when only correcting the amount/reference.
            unset($fields['serviceTypeId']);
            if ((string) $invoice->session === (string) $row['session'] && (string) $invoice->level === (string) $row['level']) {
                unset($fields['faculty'], $fields['department'], $fields['program']);
            }
            // Do not overwrite an independently stored gateway order identifier.
            if ((string) $invoice->orderId !== (string) $invoice->rrr) unset($fields['orderId']);
            DB::table('invoices')->where('id',$id)->update($fields + ['updated_at'=>now()]);
            NelfundActivity::record('payment_updated',$id,array_merge($this->auditFields($row),['reason'=>$input['reason'],'before'=>array_intersect_key((array) $invoice,$fields),'after'=>$fields]));
        },3);
    }

    public function remove(int $id, string $reason): void
    {
        DB::transaction(function () use ($id, $reason) {
            $this->assertAudit();
            $invoice = $this->editableQuery()->where('id',$id)->lockForUpdate()->first();
            abort_unless($invoice,404,'This payment has already been removed or cannot be removed here.');
            $releasedReference = $this->cancelReference((string) $invoice->rrr);
            DB::table('invoices')->where('id',$id)->update(['rrr'=>$releasedReference,'status'=>'Cancelled','rrr_status'=>'CANCELLED','updated_at'=>now()]);
            NelfundActivity::record('payment_removed',$id,['student_user_id'=>$invoice->username,'student_number'=>DB::table('students')->where('user_id',$invoice->username)->value('username'), 'rrr'=>$invoice->rrr,'released_rrr'=>$releasedReference,'session'=>$invoice->session,'amount'=>(float) $invoice->base_amount > 0 ? $invoice->base_amount : $invoice->amount,'reason'=>$reason,'previous_status'=>$invoice->status]);
        },3);
    }

    public function removeMany(array $ids, string $reason): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        abort_unless($ids, 422, 'Select at least one payment to remove.');

        return DB::transaction(function () use ($ids, $reason) {
            $this->assertAudit();
            $invoices = $this->editableQuery()->whereIn('id', $ids)->lockForUpdate()->get();
            abort_unless($invoices->count() === count($ids), 422, 'One or more selected payments are already removed or cannot be removed here.');

            foreach ($invoices as $invoice) {
                $releasedReference = $this->cancelReference((string) $invoice->rrr);
                DB::table('invoices')->where('id', $invoice->id)->update([
                    'rrr' => $releasedReference,
                    'status' => 'Cancelled',
                    'rrr_status' => 'CANCELLED',
                    'updated_at' => now(),
                ]);
                NelfundActivity::record('payment_removed', $invoice->id, [
                    'student_user_id' => $invoice->username,
                    'student_number' => DB::table('students')->where('user_id', $invoice->username)->value('username'),
                    'rrr' => $invoice->rrr,
                    'released_rrr' => $releasedReference,
                    'session' => $invoice->session,
                    'amount' => (float) $invoice->base_amount > 0 ? $invoice->base_amount : $invoice->amount,
                    'reason' => $reason,
                    'previous_status' => $invoice->status,
                    'bulk' => true,
                ]);
            }

            return $invoices->count();
        }, 3);
    }

    /**
     * Give a cancelled invoice a unique internal reference so its original
     * RRR can be reused without violating the unique invoices.rrr index.
     * The original remains in the payment_removed audit event; orderId stays
     * untouched for any legacy integrations that use it.
     */
    private function cancelReference(string $originalReference, bool $removalAlreadyLogged = false): string
    {
        $removals = Schema::hasTable('nelfund_activity_events')
            ? (int) DB::table('nelfund_activity_events')->where('action', 'payment_removed')
                ->where('rrr', $originalReference)->count()
            : 0;
        $sequence = max(1, $removals + ($removalAlreadyLogged ? 0 : 1));

        do {
            $suffix = 'del' . $sequence;
            // invoices.rrr is varchar(20); trim only the archived copy when
            // needed, leaving the source reference intact in audit history.
            $prefixLength = max(0, 20 - strlen($suffix));
            $reference = substr($originalReference, 0, $prefixLength) . $suffix;
            $sequence++;
        } while (DB::table('invoices')->where('rrr', $reference)->exists());

        return $reference;
    }

    /** Release legacy cancelled rows that still hold the requested RRR. */
    private function releaseCancelledReferences(string $originalReference): void
    {
        $rows = DB::table('invoices')->where('rrr', $originalReference)
            ->whereRaw('LOWER(TRIM(COALESCE(fees_type, ""))) = ?', ['nelfund'])
            ->whereRaw('UPPER(TRIM(COALESCE(description, ""))) = ?', [strtoupper(self::DESCRIPTION)])
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('cancelled','canceled')")
            ->lockForUpdate()->get(['id', 'username', 'session', 'amount', 'base_amount']);

        foreach ($rows as $row) {
            $releasedReference = $this->cancelReference($originalReference, true);
            DB::table('invoices')->where('id', $row->id)->update([
                'rrr' => $releasedReference,
                'updated_at' => now(),
            ]);
            NelfundActivity::record('payment_reference_released', (int) $row->id, [
                'student_user_id' => $row->username,
                'rrr' => $originalReference,
                'released_rrr' => $releasedReference,
                'session' => $row->session,
                'amount' => (float) $row->base_amount > 0 ? $row->base_amount : $row->amount,
                'reason' => 'Released from a previously cancelled invoice so the reference can be reused.',
            ]);
        }
    }

    private function isReleasedNelfundCancellation(object $invoice): bool
    {
        return in_array(strtolower(trim((string) ($invoice->status ?? ''))), ['cancelled', 'canceled'], true)
            && strtolower(trim((string) ($invoice->fees_type ?? ''))) === 'nelfund'
            && strtoupper(trim((string) ($invoice->description ?? ''))) === strtoupper(self::DESCRIPTION);
    }

    private function fields(array $row): array
    {
        return ['rrr'=>$row['reference'],'orderId'=>$row['reference'],'session'=>$row['session'],'level'=>$row['level'],
            'faculty'=>$row['faculty'],'department'=>$row['department'],'program'=>$row['program'],'serviceTypeId'=>$row['service_type_id'],
            'amount'=>number_format($row['amount'],2,'.',''),'base_amount'=>$row['amount']];
    }

    private function auditFields(array $row): array
    {
        return ['student_user_id'=>$row['student_user_id'],'student_number'=>$row['student'],'rrr'=>$row['reference'],'session'=>$row['session'],'amount'=>$row['amount']];
    }

    /** Explain a duplicate reference with the existing payment owner and context. */
    private function referenceConflictMessage(string $reference, ?object $match = null): string
    {
        if (!$match) {
            $match = DB::table('invoices')
                ->whereRaw("UPPER(TRIM(COALESCE(rrr, ''))) = ?", [$this->normalReference($reference)])
                ->orderByDesc('id')->first([
                    'id', 'rrr', 'username', 'name', 'session', 'level', 'amount', 'base_amount', 'status',
                ]);
        }
        if (!$match) return 'This payment reference is already recorded for another payment. Check the student and session.';
        $owner = DB::table('students')->where(function ($query) use ($match) {
            $query->where('user_id', $match->username)->orWhere('username', $match->username);
        })->first(['username', 'fullname', 'level', 'session_of_entry']);
        $name = trim((string) ($match->name ?: ($owner->fullname ?? 'another student')));
        $studentNumber = trim((string) ($owner->username ?? $match->username ?? 'unknown ID'));
        $session = trim((string) ($match->session ?: ($owner->session_of_entry ?? 'unknown session')));
        $level = trim((string) ($match->level ?: ($owner->level ?? 'unknown level')));
        $amount = (float) (($match->base_amount ?? 0) ?: ($match->amount ?? 0));
        $status = trim((string) ($match->status ?? 'Unknown'));
        $record = $match->id ? 'Payment record #' . $match->id : 'Existing payment';
        return 'This payment reference is already used by ' . $name . ' (' . $studentNumber . '). '
            . 'Session: ' . $session . '; level: ' . $level . '; amount: NGN ' . number_format($amount, 2) . '; status: ' . $status . '. '
            . $record . ' — check the student and session before continuing.';
    }

    private function normalReference($value): string
    {
        return strtoupper(trim((string) $value));
    }

    private function assertAudit(): void
    {
        if (!Schema::hasTable('nelfund_activity_events')) throw new RuntimeException('NELFUND audit storage is not available.');
    }
}
