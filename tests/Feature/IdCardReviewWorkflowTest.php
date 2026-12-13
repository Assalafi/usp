<?php

namespace Tests\Feature;

use App\Http\Controllers\StudentIdCardController;
use App\Http\Controllers\StaffIdCardCentreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IdCardReviewWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'review_test', 'database.connections.review_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'cache.default' => 'array', 'session.driver' => 'array']);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach ([
            'students' => ['user_id','username','id_no','session_of_entry'],
            'staff' => ['user_id','username'],
            'session' => ['title','status'],
            'invoices' => ['username','description','status','session','serviceTypeId','rrr'],
            'student_id_card_generations' => ['student_id','session','username','source','invoice_id','generated_at','collected_at','verification_status','verification_comment','verified_by','verified_at','approval_status','approval_comment','approved_by','approved_at','resubmitted_at'],
            'staff_id_card_generations' => ['staff_id','generated_by','generated_at','verification_status','verification_comment','verified_by','verified_at','approval_status','approval_comment','approved_by','approved_at'],
        ] as $name => $columns) {
            Schema::create($name, function ($table) use ($columns) {
                $table->increments('id');
                foreach ($columns as $column) $table->string($column)->nullable();
                $table->timestamps();
            });
        }
        DB::table('students')->insert(['id'=>1,'user_id'=>101,'username'=>'TEST/1','id_no'=>'1','session_of_entry'=>'2025/2026']);
        DB::table('staff')->insert(['id'=>1,'user_id'=>102,'username'=>'TESTSTAFF']);
        DB::table('session')->insert(['title'=>'2026/2027','status'=>'1']);
        foreach ([101,102] as $user) DB::table('invoices')->insert(['username'=>$user,'description'=>'ID CARDS','status'=>'Paid','session'=>'2026/2027']);
        session(['log'=>true,'accType'=>'Admin','id'=>9,'username'=>'admin']);
    }

    private function review(string $stage, string $decision, ?string $comment = null)
    {
        return app(StudentIdCardController::class)->review(new Request([
            'student_id'=>1,'session'=>'2026/2027','decision'=>$decision,'comment'=>$comment,
        ]), $stage);
    }

    public function test_verification_is_required_and_rejection_requires_a_comment(): void
    {
        $this->assertSame(422, $this->review('approve','approved')->getStatusCode());
        $this->assertSame(422, $this->review('verify','rejected')->getStatusCode());
        $this->assertSame(200, $this->review('verify','verified')->getStatusCode());
        $this->assertSame('verified', app(StudentIdCardController::class)->studentStatusForUser(101)['stage']);
        $this->assertSame(200, $this->review('approve','approved')->getStatusCode());
        $this->assertSame('approved', app(StudentIdCardController::class)->studentStatusForUser(101)['stage']);
        $this->assertNull(DB::table('student_id_card_generations')->value('generated_at'));
    }

    public function test_rejection_is_visible_and_student_resubmission_returns_to_verification(): void
    {
        $this->assertSame(200, $this->review('verify','verified')->getStatusCode());
        $this->assertSame(200, $this->review('approve','rejected','Replace the unclear photo.')->getStatusCode());
        $controller = app(StudentIdCardController::class);
        $this->assertSame('Replace the unclear photo.', $controller->studentStatusForUser(101)['comment']);
        session(['accType'=>'Student','id'=>101]);
        $this->assertSame(200, $controller->resubmit(new Request())->getStatusCode());
        $this->assertSame('awaiting', $controller->studentStatusForUser(101)['stage']);
        $this->assertSame(422, $controller->resubmit(new Request())->getStatusCode());
    }

    public function test_unpaid_or_unregistered_students_cannot_be_reviewed(): void
    {
        DB::table('students')->where('id',1)->update(['id_no'=>'0']);
        $this->assertNull(app(StudentIdCardController::class)->studentStatusForUser(101));
        $this->assertSame(422, $this->review('verify','verified')->getStatusCode());
        DB::table('students')->where('id',1)->update(['id_no'=>'1']);
        DB::table('invoices')->where('username',101)->update(['status'=>'Pending']);
        $this->assertSame(422, $this->review('verify','verified')->getStatusCode());
    }

    public function test_generated_card_remains_ready_and_cannot_be_rejected(): void
    {
        $this->review('verify','verified');
        $this->review('approve','approved');
        DB::table('student_id_card_generations')->update(['generated_at'=>now()]);
        $this->assertSame(422, $this->review('approve','rejected','Change photo.')->getStatusCode());
        $this->assertSame('ready', app(StudentIdCardController::class)->studentStatusForUser(101)['stage']);
        DB::table('student_id_card_generations')->update(['collected_at'=>now()]);
        $this->assertSame('collected', app(StudentIdCardController::class)->studentStatusForUser(101)['stage']);
    }

    public function test_staff_review_does_not_mark_the_card_as_printed(): void
    {
        $controller = app(StaffIdCardCentreController::class);
        $this->assertSame(422, $controller->review(new Request(['staff_id'=>1,'decision'=>'approved']), 'approve')->getStatusCode());
        $this->assertSame(200, $controller->review(new Request(['staff_id'=>1,'decision'=>'verified']), 'verify')->getStatusCode());
        $this->assertSame(200, $controller->review(new Request(['staff_id'=>1,'decision'=>'approved']), 'approve')->getStatusCode());
        $this->assertNull(DB::table('staff_id_card_generations')->value('generated_at'));
    }
}
