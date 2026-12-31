<?php

namespace Tests\Feature;

use App\Services\NelfundPaymentService;
use App\Services\NelfundPaymentApprovalService;
use App\Http\Controllers\NelfundPaymentApprovalController;
use App\Http\Controllers\NelfundOfficerController;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NelfundPaymentMatchTest extends TestCase
{
    private const DESCRIPTION = NelfundPaymentService::DESCRIPTION;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'nelfund_match', 'database.connections.nelfund_match' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'cache.default' => 'array']);
        Cache::flush();

        foreach ([
            'system_settings' => ['key', 'value', 'category'],
            'session' => ['title', 'status'],
            'users' => ['username'],
            'students' => ['user_id', 'username', 'fullname', 'faculty', 'department', 'program', 'level', 'level_of_entry', 'session_of_entry'],
            'session_history' => ['username', 'program', 'level', 'session'],
            'program' => ['code', 'faculty', 'department'],
            'school_fees' => ['faculty', 'department', 'program', 'level', 'type', 'amount', 'status'],
            'invoices' => ['username', 'name', 'email', 'phone', 'fees_type', 'description', 'amount', 'base_amount', 'amount_type', 'payment_method', 'rrr', 'orderId', 'serviceTypeId', 'faculty', 'department', 'program', 'level', 'session', 'status', 'rrr_status'],
            'nelfund_activity_events' => ['action', 'invoice_id', 'actor_id', 'actor_username', 'actor_type', 'student_user_id', 'student_number', 'rrr', 'session', 'amount', 'details'],
        ] as $table => $columns) {
            Schema::create($table, function ($schema) use ($columns, $table) {
                $schema->increments('id');
                foreach ($columns as $column) $schema->string($column)->nullable();
                if ($table === 'invoices') $schema->unique('rrr');
                $schema->timestamps();
            });
        }
        DB::table('session')->insert(['title' => '2025/2026', 'status' => 1]);
        DB::table('users')->insert(['id' => 41, 'username' => '24/01/01/0001']);
        DB::table('students')->insert([
            'user_id' => 41, 'username' => '24/01/01/0001', 'fullname' => 'Test Student',
            'faculty' => 'F', 'department' => 'D', 'program' => 'P', 'level' => '100',
            'level_of_entry' => '100', 'session_of_entry' => '2025/2026',
        ]);
        DB::table('program')->insert(['code' => 'P', 'faculty' => 'F', 'department' => 'D']);
        DB::table('school_fees')->insert([
            'faculty' => 'F', 'department' => 'D', 'program' => 'P', 'level' => '100',
            'type' => 'NEW', 'amount' => '100000', 'status' => '1',
        ]);
        session(['username' => 'NELFUND', 'id' => 7, 'accType' => 'Staff']);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        (require database_path('migrations/2026_12_27_000001_create_nelfund_payment_action_requests.php'))->up();
    }

    private function reviewBatch(string $scope = 'all', array $filters = []): array
    {
        (require database_path('migrations/2026_12_28_000002_create_nelfund_review_batches.php'))->up();
        session(['log'=>true,'username'=>'reviewer','accType'=>'Admin','id'=>9]);
        $controller = app(\App\Http\Controllers\NelfundReviewBatchController::class);
        $response = $controller->prepare(Request::create('/','POST',compact('scope') + $filters));
        $batch = DB::table('nelfund_review_batches')->value('id');
        $this->assertSame(route('nelfund-batches.show',$batch), $response->getTargetUrl());
        return [$controller,$batch];
    }

    public function test_large_approval_snapshot_survives_reload_and_excludes_late_requests(): void
    {
        $service = app(NelfundPaymentApprovalService::class);
        for ($i=0; $i<16; $i++) {
            $ids = [];
            for ($j=0;$j<40;$j++) $ids[] = $this->paymentId("TEST-$i-$j");
            $service->queueBulkDelete($ids, 'Duplicate payments','NELFUND',7);
        }
        [$controller,$batch] = $this->reviewBatch();
        $service->queueDelete($this->paymentId('LATE'),'Late payment','NELFUND',7);
        $preview = $controller->records(Request::create('/'),$batch)->getData();
        $this->assertEquals(640,$preview->summary->payments);
        $this->assertEquals(640,$preview->summary->removals);
        $this->assertFalse($preview->started);
        $this->assertEquals(16,$preview->summary->requests);
        $controller->start(Request::create('/','POST',['confirm'=>true,'note'=>'Reviewed']),$batch);
        for ($i=0;$i<16;$i++) {
            $expected = $i ? $step->summary->next_id : $preview->summary->next_id;
            $step = $controller->step(Request::create('/','POST',compact('expected')),$batch,$service)->getData();
            if (!$i) {
                $duplicate = $controller->step(Request::create('/','POST',compact('expected')),$batch,$service)->getData();
                $this->assertNull($duplicate->id);
                $this->assertEquals(1,$duplicate->summary->approved);
            }
            $this->assertEquals(15-$i,$step->summary->waiting);
        }
        $this->assertEquals(640,$step->summary->applied);
        $this->assertNull($controller->step(Request::create('/','POST',compact('expected')),$batch,$service)->getData()->id);
        $this->assertEquals(1,DB::table('nelfund_payment_action_requests')->where('status','pending')->count());
        $this->assertEquals(640,DB::table('invoices')->where('status','Cancelled')->count());
    }

    public function test_batch_skips_stale_requests_and_never_reapplies_a_success(): void
    {
        $service = app(NelfundPaymentApprovalService::class);
        $first = $service->queueDelete($this->paymentId('OLD'),'Wrong credit','NELFUND',7);
        $second = $service->queueDelete($this->paymentId('NEW'),'Duplicate credit','NELFUND',7);
        [$controller,$batch] = $this->reviewBatch('selected',['ids'=>[$first,$second]]);
        $service->reject($first,'other',10,'Wrong payment');
        $controller->start(Request::create('/','POST',['confirm'=>true]),$batch);
        $this->assertEquals(1,$controller->step(Request::create('/','POST',['expected'=>$first]),$batch,$service)->getData()->summary->failed);
        $this->assertEquals(1,$controller->step(Request::create('/','POST',['expected'=>$second]),$batch,$service)->getData()->summary->approved);
        $retry = $controller->step(Request::create('/','POST',['retry'=>$second]),$batch,$service)->getData();
        $this->assertNull($retry->id);
        $this->assertEquals(1,$retry->summary->applied);
        session(['username'=>'OTHER','id'=>42]);
        $this->expectException(HttpExceptionInterface::class);
        $controller->records(Request::create('/'),$batch);
    }

    public function test_clean_review_honours_filters_ownership_and_preview_confirmation(): void
    {
        $service = app(NelfundPaymentApprovalService::class);
        $row = ['student'=>'24/01/01/0001','level'=>'100','reference'=>'CLEAN','amount'=>'45000'];
        $rows = app(NelfundPaymentService::class)->prepare([$row],'2025/2026','part')['rows'];
        $good = $service->queueCreate($rows,'upload','NELFUND',7);
        $service->queueCreate($rows,'single','NELFUND',7);
        $service->queueCreate($rows,'upload','reviewer',9);
        $rows[0]['warning'] = 'Review amount';
        $service->queueCreate($rows,'upload','NELFUND',7);
        [$controller,$batch] = $this->reviewBatch('clean',['source'=>'upload']);
        $preview = $controller->records(Request::create('/'),$batch)->getData();
        $this->assertCount(1,$preview->rows);
        $this->assertEquals($good,$preview->rows[0]->request_id);
        $this->assertEquals(45000,$preview->summary->proposed);
        $this->assertStringContainsString('nbAction',view('Admin.nelfund-batch',$controller->show($batch)->getData())->render());
        $this->assertStringContainsString('nqaBatch',view('Admin.nelfund-payment-approvals',
            $controller->index(Request::create('/'))->getData())->render());
        try {
            $controller->step(Request::create('/','POST',['expected'=>$good]),$batch,$service);
            $this->fail('Must confirm before posting');
        } catch (HttpExceptionInterface $e) {
            $this->assertEquals(409,$e->getStatusCode());
        }
        $this->assertEquals(0,DB::table('invoices')->count());
        $controller->start(Request::create('/','POST',['confirm'=>true]),$batch);
        $this->assertEquals(1,$controller->step(Request::create('/','POST',['expected'=>$good]),$batch,$service)->getData()->summary->approved);
        $this->assertEquals(1,DB::table('invoices')->count());
    }

    public function test_bad_row_rolls_back_the_whole_request_and_retry_is_safe(): void
    {
        $service = app(NelfundPaymentApprovalService::class);
        $row = ['student'=>'24/01/01/0001','level'=>'100','reference'=>'FIRST','amount'=>'45000'];
        $rows = app(NelfundPaymentService::class)->prepare([$row],'2025/2026','part')['rows'];
        $rows[] = ['student_id'=>9999,'reference'=>'SECOND'] + $rows[0];
        $id = $service->queueCreate($rows,'upload','NELFUND',7);
        [$controller,$batch] = $this->reviewBatch();
        $controller->start(Request::create('/','POST',['confirm'=>true]),$batch);
        foreach ([['expected'=>$id],['retry'=>$id]] as $data) {
            $response = $controller->step(Request::create('/','POST',$data),$batch,$service)->getData();
            $this->assertEquals(1,$response->summary->failed);
            $this->assertEquals(0,DB::table('invoices')->count());
            $this->assertEquals('pending',DB::table('nelfund_payment_action_requests')->value('status'));
        }
    }

    private function paymentId(string $reference): int
    {
        return DB::table('invoices')->insertGetId([
            'username'=>'41', 'name'=>'Test Student', 'fees_type'=>'nelfund', 'description'=>self::DESCRIPTION,
            'amount'=>'50000', 'base_amount'=>'50000', 'rrr'=>$reference, 'orderId'=>$reference,
            'session'=>'2025/2026', 'status'=>'Paid',
        ]);
    }

    public function test_officer_only_sees_own_requests_and_cannot_review(): void
    {
        Schema::create('staff', function ($table) {
            $table->increments('id');
            foreach (['username','appointment','unit','unit_id','name'] as $field) $table->string($field)->nullable();
        });
        DB::table('staff')->insert(['username'=>'NELFUND','appointment'=>'NELFUND OFFICER']);
        session(['log'=>true]);
        $queue = app(NelfundPaymentApprovalService::class);
        $id = $this->paymentId('TEST-1');
        $own = $queue->queueDelete($id,'Duplicate payment','NELFUND',7);
        $queue->queueDelete($id,'Another officer','OTHER',8);
        $controller = app(NelfundPaymentApprovalController::class);
        $request = Request::create('/nelfund-officer/approvals');
        $data = $controller->officer($request, app(NelfundOfficerController::class))->getData();
        $this->assertEquals(1, $data['counts']['pending']);
        $this->assertSame(1, $data['rows']->total());
        $this->assertStringNotContainsString('Approve selected',view('Admin.nelfund-payment-approvals',$data)->render());
        try {
            $controller->bulk($request,'approve',$queue);
            $this->fail('Officers cannot approve requests.');
        } catch (HttpExceptionInterface $e) {
            $this->assertSame(403,$e->getStatusCode());
        }
        session(['username'=>'admin','id'=>9,'accType'=>'Admin']);
        $controller->reject(Request::create('/','POST',['reason'=>'Reference missing']),$own,$queue);
        session(['username'=>'NELFUND','id'=>7,'accType'=>'Staff']);
        $history = $controller->officer(Request::create('/nelfund-officer/approvals?status=rejected'),app(NelfundOfficerController::class))->getData();
        $this->assertEquals(0, $history['counts']['pending'] ?? 0);
        $this->assertStringContainsString('Reference missing',view('Admin.nelfund-payment-approvals',$history)->render());
        $this->assertSame('Paid',DB::table('invoices')->value('status'));
    }

    public function test_admin_bulk_review_and_officer_decision_history(): void
    {
        $queue = app(NelfundPaymentApprovalService::class);
        $one = $this->paymentId('TEST-1');
        $two = $this->paymentId('TEST-2');
        $first = $queue->queueDelete($one,'Wrong record','NELFUND',7);
        $second = $queue->queueDelete($two,'Wrong record','NELFUND',7);
        $this->assertSame(2,DB::table('invoices')->where('status','Paid')->count());
        session(['log'=>true,'username'=>'reviewer','accType'=>'Admin','id'=>9]);
        $controller = app(NelfundPaymentApprovalController::class);
        $data = $controller->index(Request::create('/nelfund-approvals'))->getData();
        $html = view('Admin.nelfund-payment-approvals',$data)->render();
        $this->assertStringContainsString('Approve selected',$html);
        $this->assertStringContainsString('TEST-1',$html);
        $controller->bulk(Request::create('/','POST',['ids'=>[$first,$second]]),'approve',$queue);
        $this->assertSame(2,DB::table('invoices')->where('status','Cancelled')->count());
        $this->assertSame(2,DB::table('nelfund_payment_action_requests')->where('status','approved')->count());
        $this->expectException(HttpExceptionInterface::class);
        $queue->review([$first],'approve','reviewer',9,null);
    }

    public function test_admin_can_approve_removal_of_legacy_formatted_nelfund_record(): void
    {
        $id = DB::table('invoices')->insertGetId([
            'username' => '41', 'name' => 'Legacy student', 'fees_type' => ' NELFUND ',
            'description' => self::DESCRIPTION . '  ', 'amount' => '50000', 'base_amount' => '50000',
            'rrr' => 'LEGACY-001', 'session' => '2025/2026', 'status' => ' paid ',
        ]);
        $queue = app(NelfundPaymentApprovalService::class);
        $requestId = $queue->queueDelete($id, 'Duplicate legacy credit', 'NELFUND', 7);

        session(['log' => true, 'username' => 'admin', 'id' => 9, 'accType' => 'Admin']);
        $queue->review([$requestId], 'approve', 'admin', 9, null);

        $this->assertSame('Cancelled', DB::table('invoices')->where('id', $id)->value('status'));
        $this->assertSame('approved', DB::table('nelfund_payment_action_requests')->where('id', $requestId)->value('status'));
    }

    public function test_duplicate_removal_approval_is_idempotent(): void
    {
        $id = $this->paymentId('DUPLICATE-001');
        $queue = app(NelfundPaymentApprovalService::class);
        $first = $queue->queueDelete($id, 'Duplicate payment', 'NELFUND', 7);
        // Simulate a duplicate request created by an older version before the
        // queue guard was introduced.
        $second = DB::table('nelfund_payment_action_requests')->insertGetId([
            'action' => 'delete', 'source' => 'delete', 'invoice_id' => $id,
            'actor_id' => 7, 'actor_username' => 'NELFUND', 'status' => 'pending',
            'payload' => json_encode(['invoice_id' => $id, 'reason' => 'Duplicate payment']),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        session(['log' => true, 'username' => 'admin', 'id' => 9, 'accType' => 'Admin']);
        $queue->approve($first, 'admin', 9);
        $result = $queue->approve($second, 'admin', 9);

        $this->assertSame(0, $result['count']);
        $this->assertSame('Cancelled', DB::table('invoices')->where('id', $id)->value('status'));
        $this->assertSame('approved', DB::table('nelfund_payment_action_requests')->where('id', $second)->value('status'));
    }

    public function test_stale_bulk_decision_rolls_back_and_can_be_rejected_with_reason(): void
    {
        $queue = app(NelfundPaymentApprovalService::class);
        $one = $this->paymentId('TEST-1');
        $two = $this->paymentId('TEST-2');
        $first = $queue->queueDelete($one,'Wrong record','NELFUND',7);
        $second = $queue->queueDelete($two,'Wrong record','NELFUND',7);
        session(['username'=>'admin','id'=>9,'accType'=>'Admin']);
        DB::table('invoices')->where('id',$two)->update(['amount'=>'12500']);
        try {
            $queue->review([$first,$second],'approve','admin',9,null);
            $this->fail('Changed invoice should stop bulk review');
        } catch (HttpExceptionInterface $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame(2,DB::table('invoices')->where('status','Paid')->count());
        $this->assertSame(2,DB::table('nelfund_payment_action_requests')->where('status','pending')->count());
        $queue->review([$first,$second],'reject','admin',9,'Check the supporting documents');
        $this->assertSame(2,DB::table('nelfund_payment_action_requests')->where('status','rejected')
            ->where('reviewed_reason','Check the supporting documents')->count());
        $this->assertSame(2,DB::table('invoices')->where('status','Paid')->count());
    }

    public function test_upload_and_correction_are_only_applied_after_individual_decisions(): void
    {
        $queue = app(NelfundPaymentApprovalService::class);
        $row = ['student'=>'24/01/01/0001','level'=>'100','reference'=>'TEST-004','amount'=>'45000'];
        $batch = app(NelfundPaymentService::class)->prepare([$row],'2025/2026','part');
        $id = $queue->queueCreate($batch['rows'],'upload','NELFUND',7);
        $this->assertSame(0,DB::table('invoices')->count());
        session(['log'=>true,'username'=>'admin','id'=>9,'accType'=>'Admin']);
        $controller = app(NelfundPaymentApprovalController::class);
        $controller->approve(Request::create('/','POST'),$id,$queue);
        $invoice = DB::table('invoices')->first();
        $this->assertEquals(45000,$invoice->base_amount);
        $change = $queue->queueUpdate($invoice->id,[
            'session'=>'2025/2026','level'=>'100','amount'=>'55000','reference'=>'TEST-004','reason'=>'Corrected credit',
        ],'NELFUND',7);
        $this->assertEquals(45000,DB::table('invoices')->value('base_amount'));
        $controller->approve(Request::create('/','POST'),$change,$queue);
        $this->assertEquals(55000,DB::table('invoices')->value('base_amount'));
        $this->assertSame(1,DB::table('invoices')->count());
    }

    public function test_self_review_is_denied(): void
    {
        $queue = app(NelfundPaymentApprovalService::class);
        $id = $queue->queueDelete($this->paymentId('TEST-3'),'Wrong payment','NELFUND',7);
        $this->expectException(HttpExceptionInterface::class);
        $queue->review([$id],'approve','NELFUND',7,null);
    }

    public function test_exact_rrr_student_and_session_updates_the_existing_record(): void
    {
        $id = DB::table('invoices')->insertGetId([
            'username' => '41', 'name' => 'Test Student (24/01/01/0001)', 'fees_type' => 'nelfund',
            'description' => self::DESCRIPTION, 'amount' => '50000.00', 'base_amount' => '50000.00',
            'rrr' => 'RRR-001', 'session' => '2025/2026', 'status' => 'Paid',
        ]);

        $service = app(NelfundPaymentService::class);
        $batch = $service->prepare([[
            'row' => 2, 'student' => '24/01/01/0001', 'reference' => 'RRR-001', 'level' => '100', 'amount' => '75000',
        ]], '2025/2026', 'part');

        $this->assertCount(1, $batch['rows']);
        $this->assertSame($id, $batch['rows'][0]['existing_id']);
        $this->assertSame([], $batch['issues']);
        $service->post($batch['rows'][0], 'upload');
        $this->assertEquals(75000, DB::table('invoices')->where('id', $id)->value('base_amount'));
        $latest = $service->prepare([[
            'row' => 3, 'student' => '24/01/01/0001', 'reference' => 'RRR-001', 'level' => '100', 'amount' => '82000',
        ]], '2025/2026', 'full');
        $this->assertSame(82000.0, $latest['rows'][0]['amount']);
        $service->post($latest['rows'][0], 'upload');
        $this->assertEquals(82000, DB::table('invoices')->where('id', $id)->value('base_amount'));
        $this->assertSame(1, DB::table('invoices')->where('id', $id)->count());
    }

    public function test_same_rrr_for_another_student_is_still_rejected(): void
    {
        DB::table('invoices')->insert([
            'username' => '999', 'name' => 'Other student', 'fees_type' => 'nelfund',
            'description' => self::DESCRIPTION, 'amount' => '50000.00', 'base_amount' => '50000.00',
            'rrr' => 'RRR-002', 'session' => '2025/2026', 'status' => 'Paid',
        ]);

        $batch = app(NelfundPaymentService::class)->prepare([[
            'row' => 2, 'student' => '24/01/01/0001', 'reference' => 'RRR-002', 'level' => '100', 'amount' => '75000',
        ]], '2025/2026', 'part');

        $this->assertCount(0, $batch['rows']);
        $this->assertStringContainsString('Other student', $batch['issues'][0]['message']);
        $this->assertStringContainsString('2025/2026', $batch['issues'][0]['message']);
    }

    public function test_cancelled_rrr_is_released_for_a_new_payment_entry(): void
    {
        $cancelledId = DB::table('invoices')->insertGetId([
            'username' => '999', 'name' => 'Former student record', 'fees_type' => 'nelfund',
            'description' => self::DESCRIPTION, 'amount' => '50000.00', 'base_amount' => '50000.00',
            'rrr' => 'RRR-RELEASED', 'session' => '2024/2025', 'status' => 'Cancelled',
        ]);

        $service = app(NelfundPaymentService::class);
        $batch = $service->prepare([[
            'row' => 2, 'student' => '24/01/01/0001', 'reference' => 'RRR-RELEASED', 'level' => '100', 'amount' => '75000',
        ]], '2025/2026', 'part');

        $this->assertCount(1, $batch['rows']);
        $this->assertNull($batch['rows'][0]['existing_id']);
        $this->assertSame([], $batch['issues']);

        $newId = $service->post($batch['rows'][0], 'upload');
        $this->assertNotSame($cancelledId, $newId);
        $this->assertSame(1, DB::table('invoices')->where('rrr', 'RRR-RELEASED')->count());
        $this->assertSame('Cancelled', DB::table('invoices')->where('id', $cancelledId)->value('status'));
        $this->assertSame('RRR-RELEASEDdel1', DB::table('invoices')->where('id', $cancelledId)->value('rrr'));
        $this->assertSame('RRR-RELEASED', DB::table('nelfund_activity_events')->where('invoice_id', $cancelledId)->where('action', 'payment_reference_released')->value('rrr'));
        $this->assertSame('Paid', DB::table('invoices')->where('id', $newId)->value('status'));
    }

    public function test_removal_releases_unique_rrr_but_preserves_original_for_audit(): void
    {
        $id = $this->paymentId('RRR-TO-REMOVE');
        app(NelfundPaymentService::class)->remove($id, 'Duplicate NELFUND entry');

        $invoice = DB::table('invoices')->where('id', $id)->first();
        $this->assertSame('Cancelled', $invoice->status);
        $this->assertSame('RRR-TO-REMOVEdel1', $invoice->rrr);
        $this->assertSame('RRR-TO-REMOVE', $invoice->orderId);
        $this->assertSame('RRR-TO-REMOVE', DB::table('nelfund_activity_events')->where('action', 'payment_removed')->value('rrr'));
    }

    public function test_repeated_removal_pads_the_same_original_rrr_with_next_sequence(): void
    {
        $service = app(NelfundPaymentService::class);
        $firstId = $this->paymentId('RRR-REUSED');
        $service->remove($firstId, 'First correction');

        $secondId = DB::table('invoices')->insertGetId([
            'username' => '41', 'name' => 'Test Student', 'fees_type' => 'nelfund',
            'description' => self::DESCRIPTION, 'amount' => '50000', 'base_amount' => '50000',
            'rrr' => 'RRR-REUSED', 'session' => '2025/2026', 'status' => 'Paid',
        ]);
        $service->remove($secondId, 'Second correction');

        $this->assertSame('RRR-REUSEDdel1', DB::table('invoices')->where('id', $firstId)->value('rrr'));
        $this->assertSame('RRR-REUSEDdel2', DB::table('invoices')->where('id', $secondId)->value('rrr'));
    }
}
