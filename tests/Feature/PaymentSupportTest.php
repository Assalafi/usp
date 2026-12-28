<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentComplaintController;
use App\Services\RemitaVerificationService;
use App\Support\PaymentClaimProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PaymentSupportTest extends TestCase
{
    private $controller;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'support_test', 'database.connections.support_test'=>[
            'driver'=>'sqlite', 'database'=>':memory:', 'prefix'=>'',
        ], 'cache.default'=>'array', 'session.driver'=>'array']);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach ([
            'system_settings'=>['key','value'],
            'session'=>['title','status'],
            'users'=>['name','phone','username'],
            'students'=>['user_id','username','fullname','contact_email','home_email','contact_phone','home_phone','faculty','department','program','level','session_of_entry'],
            'invoices'=>['username','name','email','phone','fees_type','description','amount','base_amount','surcharge_amount','amount_type','payment_method','rrr','orderId','serviceTypeId','faculty','department','program','level','session','status','rrr_status'],
        ] as $name => $columns) {
            Schema::create($name, function ($t) use ($columns) {
                $t->increments('id');
                foreach ($columns as $column) $t->string($column)->nullable();
                $t->timestamps();
            });
        }
        (require database_path('migrations/2026_12_26_000001_create_payment_complaints.php'))->up();
        (require database_path('migrations/2026_12_26_000002_add_payment_report_notices.php'))->up();
        DB::table('session')->insert(['title'=>'2026/2027','status'=>1]);
        DB::table('students')->insert(['user_id'=>41, 'username'=>'TEST/0041', 'fullname'=>'Test Student']);
        $this->controller = app(PaymentComplaintController::class);
        session(['log'=>1,'id'=>41,'accType'=>'Student','username'=>'Test Student']);
        view()->share('errors', new ViewErrorBag);
    }

    private function submit(string $reference, string $sponsor = 'NELFUND')
    {
        $request = Request::create('/payment-issues', 'POST', [
            'service_key'=>'school_fees','level'=>'200','session'=>'2026/2027','sponsor'=>$sponsor,
            'reference'=>$reference,'agreement'=>1,'amount_claimed'=>123.45,
            'student_note'=>'The payment is not showing in my payment history.',
        ]);
        $this->controller->store($request);
        return DB::table('payment_complaints')->where('reference', $reference)->first()->id;
    }

    public function test_finance_stage_totals_keep_the_other_filters_when_switching_status()
    {
        $new = $this->submit('#100001');
        $verified = $this->submit('#100002');
        $otherTerm = $this->submit('#100003');
        $otherService = $this->submit('#100004');
        $this->submit('123456789000', 'SELF');
        DB::table('payment_complaints')->where('id',$verified)->update(['status'=>'verified','amount_claimed'=>55000]);
        DB::table('payment_complaints')->where('id',$otherTerm)->update(['session'=>'2025/2026']);
        DB::table('payment_complaints')->where('id',$otherService)->update(['service_key'=>'other']);
        session(['accType'=>'Admin','id'=>55]);
        $params = ['status'=>'submitted','service'=>'school_fees','sponsor'=>'NELFUND','session'=>'2026/2027','search'=>'#10000'];
        $data = $this->controller->adminIndex(Request::create('/verify-payments','GET',$params))->getData();
        $this->assertEquals(1,$data['paymentComplaintRows']->total());
        $this->assertEquals($new,$data['paymentComplaintRows']->first()->id);
        $this->assertEquals(2,$data['paymentComplaintCounts']->sum());
        $this->assertEquals(1,$data['paymentComplaintCounts']->get('verified'));
        $html = view('Admin.verify payments', $data)->render();
        $this->assertStringContainsString('status=verified', $html);
        $this->assertStringContainsString('search=%2310000', $html);
        $this->assertStringNotContainsString('type="checkbox" name="ids[]"', $html);
        $params['status'] = 'verified';
        $verifiedList = $this->controller->adminIndex(Request::create('/verify-payments','GET',$params))->getData();
        $this->assertEquals($verified, $verifiedList['paymentComplaintRows']->first()->id);
        $this->assertStringContainsString('type="checkbox" name="ids[]"', view('Admin.verify payments',$verifiedList)->render());
        $params['search'] = 'No matching name';
        $empty = $this->controller->adminIndex(Request::create('/verify-payments','GET',$params))->getData();
        $this->assertStringContainsString('No matching reports', view('Admin.verify payments',$empty)->render());
    }

    public function test_reports_are_searchable_and_unverified_reports_cannot_be_posted()
    {
        $id = $this->submit('#123456');
        $this->submit('#123457');
        session(['accType'=>'Admin','id'=>55]);
        $list = $this->controller->adminIndex(Request::create('/verify-payments','GET',['search'=>'Report #'.$id, 'sponsor'=>'NELFUND']));
        $rows = $list->getData()['paymentComplaintRows'];
        $this->assertSame(1, $rows->total());
        $this->assertEquals($id, $rows->first()->id);
        $this->controller->approve(request(), $id);
        $this->controller->bulkApprove(Request::create('/', 'POST', ['ids'=>[$id]]));
        $this->assertSame(0, DB::table('invoices')->count());
        $this->assertSame('submitted', DB::table('payment_complaints')->where('id',$id)->value('status'));
    }

    public function test_payment_issue_message_is_required_and_at_least_twenty_characters()
    {
        $base = [
            'service_key'=>'school_fees', 'level'=>'200', 'session'=>'2026/2027',
            'sponsor'=>'NELFUND', 'reference'=>'#MESSAGE01', 'agreement'=>1,
        ];

        foreach ([null, str_repeat('x', 19)] as $message) {
            $payload = $base;
            if ($message !== null) $payload['student_note'] = $message;

            try {
                $this->controller->store(Request::create('/payment-issues', 'POST', $payload));
                $this->fail('A missing or short payment issue message should be rejected.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertArrayHasKey('student_note', $exception->errors());
            }
        }
    }

    public function test_payment_issue_form_includes_live_message_counter()
    {
        $html = view('Student.payment issues', $this->controller->studentIndex()->getData())->render();
        $this->assertStringContainsString('id="piMessageCount"', $html);
        $this->assertStringContainsString('minlength="20"', $html);
        $this->assertStringContainsString('updateMessageCount', $html);
    }

    public function test_long_tracking_id_survives_review_and_duplicate_actions()
    {
        $ref = '#123456/'.str_repeat('ABCD', 22);
        $id = $this->submit($ref);
        $this->submit($ref);
        $this->assertSame(1, DB::table('payment_complaints')->count());
        session(['accType'=>'Admin','id'=>55]);
        $this->controller->verify(Request::create('/', 'POST', ['checked_record'=>1,'amount'=>'63000']), $id);
        $this->controller->approve(request(), $id);
        $this->controller->reject(Request::create('/', 'POST', ['reason'=>'Please review.']), $id);
        $this->assertSame('approved', DB::table('payment_complaints')->value('status'));
        $this->assertSame($ref, DB::table('invoices')->value('orderId'));
        $this->assertLessThanOrEqual(20, strlen(DB::table('invoices')->value('rrr')));
        $this->assertSame(1, DB::table('invoices')->count());
    }

    public function test_mismatched_service_stays_under_review_and_cannot_be_approved()
    {
        $id = $this->submit('123456789010','SELF');
        $this->app->instance(RemitaVerificationService::class, new class {
            public function lookupReference($rrr, ...$args) {
                return ['state'=>'paid','rrr'=>$rrr,'serviceTypeId'=>'different-service','status'=>'00','amount'=>65000];
            }
        });
        session(['accType'=>'Admin','id'=>55]);
        $this->controller->verify(request(), $id);
        $this->controller->approve(request(), $id);
        $this->assertSame('under_review', DB::table('payment_complaints')->value('status'));
        $this->assertSame(0, DB::table('invoices')->count());
    }

    public function test_dashboard_expires_decisions_individually_but_keeps_open_reports_and_history()
    {
        $this->travelTo(now()->startOfSecond());
        $approved = $this->submit('#A01');
        $rejected = $this->submit('#B02');
        $pending = $this->submit('#C03');
        DB::table('payment_complaints')->where('id',$approved)->update(['status'=>'approved','approved_at'=>now()]);
        DB::table('payment_complaints')->where('id',$rejected)->update(['status'=>'rejected','rejected_at'=>now(),'rejection_reason'=>'Check your level.']);
        DB::table('payment_complaints')->where('id',$pending)->update(['status'=>'verified']);
        $dashboard = fn () => PaymentClaimProgress::forStudent('41', true);
        $this->travel(3 * 86400 - 1)->seconds();
        $this->assertCount(3, $dashboard());
        $html = view('payment-support.dashboard',['reports'=>$dashboard()])->render();
        $this->assertStringNotContainsString('Report progress', $html);
        $this->assertStringNotContainsString('Updated ', $html);
        $this->assertStringNotContainsString('Payment details', $html);
        $this->assertStringContainsString('View all', $html);
        $this->assertStringContainsString('#payment-history', $html);
        $this->assertStringContainsString('Correct and resend', $html);
        $this->assertSame(2, substr_count($html, '/dismiss'));
        $this->travel(1)->seconds();
        $this->assertFalse($dashboard()->contains('id', $approved));
        $this->travel(4 * 86400 - 1)->seconds();
        $this->assertTrue($dashboard()->contains('id', $rejected));
        $this->travel(1)->seconds();
        $this->assertEquals([$pending], $dashboard()->pluck('id')->all());
        $this->assertCount(3, PaymentClaimProgress::forStudent('41'));
        $this->travelBack();
    }

    public function test_payments_shows_the_dashboard_summary_beside_the_missing_payment_link()
    {
        $renderRow = fn () => view('payment-support.payment-row', [
            'reports' => PaymentClaimProgress::forStudent((string) session('id'), true),
        ])->render();
        $empty = $renderRow();
        $this->assertStringContainsString('Missing a payment?', $empty);
        $this->assertStringNotContainsString('ps-summary-text', $empty);
        $id = $this->submit('#123456');
        $open = $renderRow();
        $this->assertStringContainsString('Queue #1', $open);
        $this->assertStringContainsString('Under review', $open);
        $this->assertStringNotContainsString('Submitted', $open);
        $this->assertStringNotContainsString('/dismiss', $open);
        $this->assertStringNotContainsString('#123456', $open);
        session(['id'=>55,'accType'=>'Admin']);
        $this->controller->reject(Request::create('/', 'POST', ['reason'=>'Check your session.']), $id);
        session(['id'=>41,'accType'=>'Student']);
        $decision = $renderRow();
        $this->assertStringContainsString('Correct and resend', $decision);
        $this->assertStringContainsString('name="from" value="payment"', $decision);
        request()->merge(['from'=>'payment']);
        $this->assertSame(url('/payment'), $this->controller->dismiss($id)->getTargetUrl());
        $this->assertCount(0, PaymentClaimProgress::forStudent('41', true));
        $this->assertStringNotContainsString('Correct and resend', $renderRow());
        $this->assertCount(1, PaymentClaimProgress::forStudent('41'));
    }

    public function test_dismissal_belongs_to_the_student_and_only_hides_the_current_decision()
    {
        $id = $this->submit('#123456');
        $this->controller->dismiss($id);
        $this->assertNull(DB::table('payment_complaints')->value('dashboard_dismissed_at'));
        session(['id'=>55, 'accType'=>'Admin']);
        $this->controller->reject(Request::create('/', 'POST', ['reason'=>'Check the session.']), $id);
        session(['id'=>42,'accType'=>'Student']);
        $this->controller->dismiss($id);
        $this->assertCount(1, PaymentClaimProgress::forStudent('41', true));
        session(['id'=>41]);
        $this->controller->dismiss($id);
        $this->assertCount(0, PaymentClaimProgress::forStudent('41', true));
        $this->assertSame('rejected', PaymentClaimProgress::forStudent('41')->first()->status);
        session(['id'=>55,'accType'=>'Admin']);
        $this->controller->updateStatus(Request::create('/', 'POST', ['status'=>'under_review']), $id);
        $this->controller->reject(Request::create('/', 'POST', ['reason'=>'Confirm your level.']), $id);
        $this->assertSame('Confirm your level.', PaymentClaimProgress::forStudent('41', true)->first()->rejection_reason);
    }

    public function test_correction_is_prefilled_private_and_joins_the_back_of_the_queue()
    {
        $id = $this->submit('#123456');
        session(['id'=>55,'accType'=>'Admin']);
        $this->controller->reject(Request::create('/', 'POST', ['reason'=>'Correct the reference.']), $id);
        $data = [
            'service_key'=>'school_fees', 'level'=>'200','session'=>'2026/2027','sponsor'=>'NELFUND',
            'reference'=>'#123457','agreement'=>1,'correct'=>$id,
            'student_note'=>'I corrected the payment details for review.',
        ];
        session(['id'=>42,'accType'=>'Student']);
        $this->submit('#another');
        $this->app->instance('request', Request::create('/payment-issues?correct='.$id));
        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $this->controller->studentIndex());
        $send = fn () => $this->controller->store(Request::create('/payment-issues', 'POST', $data));
        try {
            $send();
            $this->fail('Another student cannot correct this report.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('correct', $e->errors());
        }
        session(['id'=>41]);
        $html = view('Student.payment issues', $this->controller->studentIndex()->getData())->render();
        $this->assertStringContainsString('value="#123456"', $html);
        $this->assertStringContainsString('Send corrected report', $html);
        $this->assertCount(1, PaymentClaimProgress::forStudent('41', true));
        $send();
        $dashboard = PaymentClaimProgress::forStudent('41', true);
        $this->assertCount(1, $dashboard);
        $this->assertSame('submitted', $dashboard->first()->status);
        $this->assertEquals(1, $dashboard->first()->ahead);
        $this->assertEquals($id, $dashboard->first()->resubmitted_from_id);
        $history = PaymentClaimProgress::forStudent('41');
        $this->assertCount(2, $history);
        $this->assertEquals($dashboard->first()->id, $history->firstWhere('id', $id)->corrected_by_id);
        session(['id'=>55,'accType'=>'Admin']);
        $original = view('Admin.verify payment detail', $this->controller->adminShow(request(), $id)->getData())->render();
        $this->assertStringContainsString(route('verify-payments.show', $dashboard->first()->id), $original);
        $this->assertStringNotContainsString('Reopen report', $original);
        $this->controller->updateStatus(Request::create('/', 'POST', ['status'=>'submitted']), $id);
        $this->assertSame('rejected', DB::table('payment_complaints')->where('id',$id)->value('status'));
        session(['id'=>41,'accType'=>'Student']);
        $this->assertStringNotContainsString('Correct and resend', view('payment-support.progress',['reports'=>$history])->render());
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $data['reference'] = '#456789';
        $this->controller->store(Request::create('/payment-issues', 'POST', $data));
    }

    private function loginFundOfficer(): void
    {
        Schema::create('staff', function ($table) {
            $table->increments('id');
            $table->string('username');
            $table->string('appointment');
        });
        DB::table('staff')->insert(['username'=>'OFFICER41', 'appointment'=>'NELFUND OFFICER']);
        session(['accType'=>'Staff','id'=>84,'username'=>'OFFICER41']);
    }

    public function test_officer_summary_follows_funding_and_opens_the_combined_session_queue()
    {
        // The funding overview checks the officer's separate export permission.
        Schema::create('rolls', function ($table) {
            $table->increments('id');
            foreach (['username', 'link', 'action', 'status'] as $column) $table->string($column);
        });
        $this->submit('#654321');
        $started = $this->submit('#654322');
        $previous = $this->submit('#654323');
        $this->submit('123456789010', 'SELF');
        DB::table('payment_complaints')->where('id', $started)->update(['status'=>'under_review']);
        DB::table('payment_complaints')->where('id', $previous)->update(['session'=>'2025/2026']);
        $this->loginFundOfficer();
        foreach (['2026/2027'=>2,'2025/2026'=>1,'all'=>3] as $term=>$expected) {
            $counts = PaymentClaimProgress::nelfundCounts($term);
            $html = view('Admin.nelfund-officer-overview-content', [
                'nelfundSelectedSession'=>$term, 'nelfundReportCounts'=>$counts,
                'nelfundSummary'=>(object)['records'=>0,'amount'=>0,'students'=>0],
                'nelfundServicesBreakdown'=>collect(), 'nelfundSessionBreakdown'=>collect(),
            ])->render();
            $this->assertStringContainsString('Funding summary', $html);
            $this->assertStringContainsString('Student payment reports', $html);
            $this->assertLessThan(strpos($html, 'Student payment reports'), strpos($html,'Funding summary'));
            $this->assertLessThan(strpos($html, 'Quick links'), strpos($html,'Student payment reports'));
            $this->assertMatchesRegularExpression('/Under review<\/span>\s*<strong>'.$expected.'<\/strong>/', $html);
            $request = Request::create('/', 'GET', ['session'=>$term,'status'=>'under_review']);
            $data = $this->controller->officerIndex($request)->getData();
            $this->assertEquals($expected, $data['reports']->total());
            $list = view('Admin.nelfund-officer-reports', $data)->render();
            $this->assertSame($expected, substr_count($list, 'ps-pill ps-under_review'));
            $this->assertStringNotContainsString('value="submitted"', $list);
        }
    }

    public function test_officer_queue_dashboard_and_detail_are_nelfund_only()
    {
        $rrr = $this->submit('123456789012', 'SELF');
        $pending = $this->submit('#123456');
        $other = $this->submit('#123457');
        DB::table('payment_complaints')->where('id',$other)->update(['session'=>'2025/2026','status'=>'approved']);
        $this->loginFundOfficer();
        $list = $this->controller->officerIndex(Request::create('/', 'GET', ['sponsor'=>'Self Sponsor','status'=>'waiting']));
        $data = $list->getData();
        $this->assertSame(1, $data['reports']->total());
        $this->assertEquals($pending, $data['reports']->first()->id);
        $this->assertEquals(1, $data['reports']->first()->position);
        $this->assertEquals(2, $data['counts']->sum());
        $this->assertEquals(1, PaymentClaimProgress::nelfundCounts('2026/2027')->sum());
        $summary = view('Admin.nelfund-report-summary', ['counts'=>$data['counts'],'term'=>'2026/2027'])->render();
        $this->assertStringContainsString('status=under_review', $summary);
        $this->assertSame('under_review', $data['filters']['status']);
        $this->assertStringContainsString('Under review', $summary);
        $this->assertStringContainsString('session=2026%2F2027', $summary);
        $html = view('Admin.nelfund-officer-reports', $data)->render();
        $this->assertStringContainsString('#123456', $html);
        $this->assertStringNotContainsString('123456789012', $html);
        $this->assertStringNotContainsString('bulk-approve', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('fa-clock', $summary);
        $this->assertStringContainsString('fa-clipboard-check', $summary);
        $search = $this->controller->officerIndex(Request::create('/', 'GET', ['search'=>'#123456','status'=>'approved']))->getData();
        $this->assertSame(1, $search['counts']->sum());
        $this->assertEquals(1, $search['counts']['under_review']);
        $this->assertTrue($search['reports']->isEmpty());
        $empty = view('Admin.nelfund-officer-reports', $search)->render();
        $this->assertStringContainsString('No matching reports', $empty);
        $this->assertStringContainsString('search=%23123456', $empty);
        $this->assertStringContainsString('status=under_review', $empty);
        $detail = view('Admin.verify payment detail', $this->controller->officerShow(request(), $pending)->getData())->render();
        $this->assertStringContainsString(route('nelfund-officer.reports.verify',$pending), $detail);
        $this->assertStringContainsString('Copy Tracking ID', $detail);
        $this->assertStringContainsString('name="checked_record"', $detail);
        $this->assertStringNotContainsString('/verify-payments/', $detail);
        $this->assertStringNotContainsString('Reject report', $detail);
        $this->assertStringNotContainsString('Save status', $detail);
        $this->assertStringNotContainsString('Approve payment', $detail);
        foreach (['officerShow','officerVerify'] as $method) {
            try {
                $this->controller->$method(request(), $rrr);
                $this->fail('A self-sponsored report must be out of scope.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
        $this->assertSame('submitted', DB::table('payment_complaints')->where('id',$rrr)->value('status'));
    }

    public function test_officer_verifies_once_without_posting_or_using_admin_actions()
    {
        $id = $this->submit('#123456');
        $this->loginFundOfficer();
        $check = Request::create('/', 'POST', ['checked_record'=>1,'amount'=>'42500.50','status'=>'approved']);
        $this->controller->officerVerify($check, $id);
        $this->controller->officerVerify(Request::create('/', 'POST', ['checked_record'=>1,'amount'=>'1']), $id);
        $row = DB::table('payment_complaints')->where('id',$id)->first();
        $this->assertSame('verified', $row->status);
        $this->assertEquals(84, $row->verified_by);
        $this->assertEquals(42500.50, $row->amount_claimed);
        $this->assertNull($row->invoice_id);
        $this->assertEquals(1, PaymentClaimProgress::nelfundCounts('all')->get('verified'));
        $detail = view('Admin.verify payment detail', $this->controller->officerShow(request(), $id)->getData())->render();
        $this->assertStringNotContainsString('Approve payment', $detail);
        $this->assertStringNotContainsString('Mark as verified', $detail);
        $this->assertStringNotContainsString('Save status', $detail);
        $this->assertStringNotContainsString('Reject report', $detail);
        foreach (['adminIndex','adminShow','verify','approve','reject','bulkApprove','updateStatus'] as $method) {
            try {
                $this->controller->$method($check, $id);
                $this->fail("The general $method action must not be available.");
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertSame(0, DB::table('invoices')->count());
        session(['accType'=>'Admin','id'=>55]);
        $this->controller->approve(request(), $id);
        $this->assertEquals(42500.50, DB::table('invoices')->value('amount'));
    }

    public function test_officer_must_confirm_the_record_and_enter_a_valid_amount()
    {
        $id = $this->submit('#123456');
        $this->loginFundOfficer();
        foreach ([['amount'=>'12000'], ['amount'=>'0','checked_record'=>1], ['amount'=>'15.567','checked_record'=>1]] as $data) {
            try {
                $this->controller->officerVerify(Request::create('/', 'POST', $data), $id);
                $this->fail('Verification cannot skip the record check or amount validation.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey(isset($data['checked_record']) ? 'amount' : 'checked_record', $e->errors());
            }
        }
        $this->assertSame('submitted', DB::table('payment_complaints')->where('id',$id)->value('status'));
        $this->assertSame(0, DB::table('invoices')->count());
    }

    public function test_officer_access_stops_when_the_appointment_is_removed()
    {
        $id = $this->submit('#123456');
        $this->loginFundOfficer();
        session(['appointment'=>'NELFUND OFFICER']);
        DB::table('staff')->update(['appointment'=>'OTHER']);
        foreach (['officerIndex','officerShow','officerVerify'] as $method) {
            try {
                $this->controller->$method(request(), $id);
                $this->fail('A former officer cannot access the reports.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
    }

    public function test_under_review_includes_new_and_previously_checked_reports_exactly_once()
    {
        $first = $this->submit('#123456');
        $second = $this->submit('123456789012', 'SELF');
        $other = $this->submit('#123457');
        DB::table('payment_complaints')->where('id', $second)->update(['status'=>'under_review']);
        DB::table('payment_complaints')->where('id', $other)->update(['status'=>'rejected','rejection_reason'=>'Check the session.']);
        $history = view('payment-support.progress', ['reports'=>PaymentClaimProgress::forStudent('41')])->render();
        $this->assertSame(2, substr_count($history, 'aria-current="step"'));
        $this->assertStringNotContainsString('ps-pill ps-submitted', $history);
        $this->assertSame(2, substr_count($history, 'ps-pill ps-under_review'));
        $this->assertStringContainsString('<dt>Submitted</dt>', $history);
        session(['id'=>55,'accType'=>'Admin']);
        foreach (['submitted','under_review'] as $filter) {
            $data = $this->controller->adminIndex(Request::create('/verify-payments','GET',['status'=>$filter]))->getData();
            $this->assertSame('under_review', $data['paymentComplaintFilters']['status']);
            $this->assertEquals([$first,$second], $data['paymentComplaintRows']->pluck('id')->all());
            $this->assertEquals(2, $data['paymentComplaintCounts']->get('under_review'));
            $this->assertEquals(3, $data['paymentComplaintCounts']->sum());
            $html = view('Admin.verify payments', $data)->render();
            $this->assertStringNotContainsString('New reports', $html);
            $this->assertStringNotContainsString('status=submitted', $html);
            $this->assertStringContainsString('status=under_review', $html);
        }
    }

    public function test_student_cannot_review_a_report()
    {
        $id = $this->submit('#123456');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->controller->adminShow(request(),$id);
    }

    public function test_progress_and_manual_review()
    {
        $id = $this->submit('#123456');
        $other = $this->submit('#123457');
        DB::table('payment_complaints')->where('id', $id)->update(['user_id'=>'42']);
        $reports = PaymentClaimProgress::forStudent('41', true);
        $this->assertCount(1, $reports);
        $this->assertEquals(1, $reports->first()->ahead);
        $this->assertStringContainsString('Queue #2', view('payment-support.dashboard',['reports'=>$reports])->render());
        $data = $this->controller->studentIndex()->getData();
        $this->assertStringContainsString('#123457', view('Student.payment issues',$data)->render());
        session(['accType'=>'Admin','id'=>55]);
        $this->controller->reject(Request::create('/', 'POST', ['reason'=>'Check the session.']), $id);
        $this->assertEquals(0, PaymentClaimProgress::forStudent('41',true)->first()->ahead);
        $this->assertStringContainsString('Check the session.',view('payment-support.dashboard',['reports'=>PaymentClaimProgress::forStudent('42',true)])->render());
        $this->assertStringContainsString('checked_record',view('Admin.verify payment detail',$this->controller->adminShow(request(), $other)->getData())->render());
        $this->controller->verify(Request::create('/', 'POST', ['checked_record'=>1,'amount'=>'55000']), $other);
        $this->assertStringContainsString('55,000.00',view('Admin.verify payments',$this->controller->adminIndex(request())->getData())->render());
        $this->controller->bulkApprove(Request::create('/', 'POST', ['ids'=>[$id,$other]]));
        $this->controller->approve(request(), $other);
        $this->assertSame(1,DB::table('invoices')->count());
        $this->assertEquals(55000,DB::table('invoices')->value('amount'));
        $this->assertSame('approved',PaymentClaimProgress::forStudent('41',true)->first()->status);
    }

    public function test_gateway_amount_and_service()
    {
        $id = $this->submit('012345678901','SELF');
        $service = collect($this->controller->studentIndex()->getData()['paymentComplaintServices'])->firstWhere('key','school_fees');
        $this->app->instance(RemitaVerificationService::class, new class($service['service_type_id']) {
            public $service;
            public function __construct($service) { $this->service = $service; }
            public function lookupReference($rrr, ...$args) {
                return ['state'=>'paid','rrr'=>$rrr,'serviceTypeId'=>$this->service,'status'=>'00','amount'=>65000];
            }
        });
        session(['accType'=>'Admin','id'=>55]);
        $this->controller->verify(request(),$id);
        $this->assertStringContainsString('65,000.00',view('Admin.verify payment detail',$this->controller->adminShow(request(), $id)->getData())->render());
        $this->controller->approve(request(),$id);
        $this->assertEquals(65000, DB::table('invoices')->value('amount'));
    }
}
