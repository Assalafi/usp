<?php

namespace Tests\Unit;

use App\Http\Controllers\RecruitmentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecruitmentApplicantWorkspaceTest extends TestCase
{
    private $access;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.recruitment_api_key'=>'fixture-only']);
        $this->access=(object)['username'=>'SPTEST','can_access'=>1,'can_export'=>1,'can_view_cv'=>0,'departments'=>'["Accounting"]','posts'=>'["LECTURER I"]'];
        $query=\Mockery::mock();
        $query->shouldReceive('whereRaw')->with('LOWER(TRIM(username)) = ?', ['sptest'])->andReturnSelf();
        $query->shouldReceive('first')->andReturnUsing(function () { return $this->access; });
        DB::shouldReceive('table')->with('recruitment_access')->andReturn($query);
        session(['log'=>true,'accType'=>'Staff','username'=>'SPTEST']);
    }

    private function controller(): RecruitmentController
    {
        return new RecruitmentController(Request::create('/recruitment/data'));
    }

    public function test_counts_and_application_rows_use_the_same_recruitment_scope(): void
    {
        Http::fake(['employee.umstad.online/*'=>Http::response(['success'=>true,'data'=>['total_count'=>3,'applications'=>[[
            'applicant_id'=>'test-id','application_number'=>'TEST/1','status'=>'NEW','personal'=>['first_name'=>'Sample','middle_name'=>'Middle','last_name'=>'Applicant'],'job'=>['title'=>'LECTURER I','department_name'=>'Accounting'],
        ]]]])]);
        $count=$this->controller()->data(Request::create('/recruitment/data','GET',['count_only'=>1,'length'=>1,'status'=>'NEW']));
        $this->assertSame(['count'=>3],$count->getData(true));
        $rows=$this->controller()->data(Request::create('/recruitment/data','GET',['length'=>25,'department'=>'Outside scope']));
        $this->assertStringContainsString('Sample Middle Applicant',$rows->getData(true)['data'][0]['applicant']);
        $this->assertStringNotContainsString('download-cv',$rows->getData(true)['data'][0]['actions']);
        Http::assertSent(function ($request) {
            parse_str(parse_url($request->url(),PHP_URL_QUERY),$params);
            return ($params['department']??[])===['Accounting'] && ($params['post']??[])===['LECTURER I'] && ($params['status']??'')==='NEW';
        });
        Http::assertSent(function ($request) {
            parse_str(parse_url($request->url(),PHP_URL_QUERY),$params);
            return ($params['department']??[])===['__none__'];
        });
    }

    public function test_an_upstream_failure_is_not_reported_as_an_empty_applicant_list(): void
    {
        Http::fake(['employee.umstad.online/*'=>Http::response([],503)]);
        $response=$this->controller()->data(Request::create('/recruitment/data'));
        $this->assertSame(502,$response->getStatusCode());
        $this->assertArrayHasKey('error',$response->getData(true));
        $this->access->can_access=0;
        $this->assertSame(403,$this->controller()->data(Request::create('/recruitment/data'))->getStatusCode());
        Http::assertSentCount(1);
    }

    public function test_export_keeps_search_and_staff_scope(): void
    {
        Http::fake(['employee.umstad.online/*'=>Http::response(['success'=>true,'data'=>['total_count'=>1,'applications'=>[['application_number'=>'TEST/1']]]])]);
        $method=new \ReflectionMethod(RecruitmentController::class,'getFilteredApplicants');
        $method->setAccessible(true);
        $rows=$method->invoke($this->controller(),Request::create('/recruitment/export/excel','POST',['search'=>'Sample Applicant','status'=>'NEW']));
        $this->assertCount(1,$rows);
        Http::assertSent(function ($request) {
            parse_str(parse_url($request->url(),PHP_URL_QUERY),$params);
            return ($params['search']??'')==='Sample Applicant' && ($params['department']??[])===['Accounting'] && ($params['post']??[])===['LECTURER I'];
        });
    }
}
