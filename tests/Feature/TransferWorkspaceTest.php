<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransferWorkspaceTest extends TestCase
{
    private function record()
    {
        $record = (object) [
            'id'=>42, 'application_no'=>'IUT/TEST/42', 'surname'=>'Sample', 'first_name'=>'Applicant',
            'middle_name'=>'', 'session'=>'2026/2027', 'status'=>'Approved', 'payment_status'=>'Paid',
            'new_department'=>'SCI', 'new_faculty'=>'SC', 'new_program'=>'SCI',
            'registration_number'=>'TEST/01', 'present_institution'=>'Example University of Science and Technology',
            'transfer_type'=>'abroad', 'email'=>'example@example.test', 'created_at'=>'2026-10-01',
            'student_applied_date'=>'2026-10-01', 'amount'=>0, 'phone'=>'', 'rrr'=>'',
        ];
        // Simulate nullable fields in legacy records without needing the portal database.
        foreach (['details','bulk-edit'] as $page) {
            $path = view()->getFinder()->find('Admin.inter university transfer '.$page);
            preg_match_all('/\$application->(\w+)/', file_get_contents($path), $fields);
            foreach ($fields[1] as $field) {
                $record->{$field} ??= null;
            }
        }

        return $record;
    }

    private function listing(bool $letters, int $size, bool $edit = false): string
    {
        $applications = new LengthAwarePaginator($size ? [$this->record()] : [], $size ? 126 : 0, 25, 1);
        return view('Admin.inter university transfer admin', compact('applications','letters') + [
            'canEdit'=>$edit, 'stage'=>$letters?'Approved':'', 'currentSession'=>'2026/2027',
            'selectedSession'=>'2026/2027', 'search'=>'', 'department'=>'', 'paymentStatus'=>'',
            'sessions'=>collect([(object)['title'=>'2026/2027']]), 'transferType'=>'',
            'departments'=>collect(['SCI'=>'Environmental Management and Toxicology']),
            'totals'=>collect(['Approved'=>$size]), 'programTitles'=>collect(['SCI'=>'Science']),
        ])->render();
    }

    public function test_admin_and_approved_letter_queues(): void
    {
        foreach ([false,true] as $letters) {
            $html = $this->listing($letters, 1);
            $this->assertStringContainsString('Sample Applicant', $html);
            $this->assertStringContainsString('page=2', $html);
            $this->assertStringNotContainsString('/bulk-edit/', $html);
            $this->assertSame((int)$letters, substr_count($html,'id="cc-all"'));
            $this->assertStringContainsString('No matching', $this->listing($letters, 0));
        }
        $this->assertStringContainsString('/bulk-edit/42', $this->listing(false,1,true));
    }

    private function recordData()
    {

        return [
            'application'=>$this->record(), 'userRole'=>'Staff', 'newFacultyTitle'=>'Science',
            'newProgramTitle'=>'Science', 'newDepartmentTitle'=>'Environmental Management and Toxicology',
            'historicalActionMessage'=>'Read only', 'canEdit'=>false, 'specialProgram'=>false,
            'transferLevelOptions'=>['100','200','300'], 'canApproveHOD'=>false,
        ];
    }

    public function test_review_actions_require_permission_and_the_correct_stage(): void
    {
        $data = $this->recordData();
        $record = $data['application'];
        $record->status = 'Awaiting UNIMAID HOD';
        $template = 'Admin.inter university transfer details';
        $this->assertStringNotContainsString('id="hodForm"',view($template,$data)->render());
        $data['canApproveHOD'] = true;
        $html = view($template,$data)->render();
        $this->assertStringContainsString('id="hodForm"', $html);
        $this->assertStringNotContainsString('id="vcForm"', $html);
        $this->assertStringNotContainsString('id="hodForm"',view($template,['historicalActionBlocked'=>true,'historicalActionMessage'=>'Read only']+$data)->render());
        $medical = view($template,['specialProgram'=>true,'transferLevelOptions'=>['200','400']]+$data)->render();
        $this->assertStringNotContainsString('id="hodForm"', $medical);
        $this->assertStringContainsString('Provost', $medical);
        $this->assertStringNotContainsString('/bulk-edit/', $html);
        $record->status = 'Awaiting UNIMAID Dean';
        $this->assertStringNotContainsString('id="hodForm"',view($template,$data)->render());
    }

    public function test_edit_and_programme_levels(): void
    {
        $data = $this->recordData() + [
            'faculties'=>collect(), 'departments'=>collect(), 'programs'=>collect(),
            'programLevels'=>collect(['SCI'=>['100','200','300']]),
        ];
        $html = view('Admin.inter university transfer bulk-edit',$data)->render();
        $this->assertStringContainsString('id="bulkEditForm"',$html);
        $this->assertStringContainsString('name="new_program"',$html);
        $this->assertStringContainsString('value="abroad" selected',$html);
        $this->assertStringNotContainsString('id="cc-reset"',$html);
    }

    /** Use a small in-memory selection in place of the portal's MySQL tables. */
    private function exportRows(array $selection, array $approved, string $format)
    {
        $this->withSession(['log'=>true,'accType'=>'Staff','appointment'=>'HOD','department'=>'SCI']);
        $mock = \Mockery::mock();
        DB::shouldReceive('table')->with('inter_university_transfer')->once()->andReturn($mock);
        $mock->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $mock->shouldReceive('where')->with('new_department','SCI')->once()->andReturnSelf();
        $mock->shouldReceive('where')->with('status','Approved')->once()->andReturnSelf();
        $mock->shouldReceive('whereIn')->with('id',$selection)->once()->andReturnSelf();
        $mock->shouldReceive('orderBy')->andReturnSelf();
        $mock->shouldReceive('get')->once()->andReturn(collect($approved));

        $req = \Illuminate\Http\Request::create('/inter-university-transfer/admin/letters','POST',[
            'ids'=>$selection,'format'=>$format,
        ]);
        return app(\App\Http\Controllers\InterUniversityTransferController::class)->downloadSelection($req);
    }

    public function test_mixed_or_out_of_scope_selection_is_not_partially_exported(): void
    {
        try {
            $this->exportRows([42,43],[$this->record()],'zip');
            $this->fail('The second record was not approved in the officer queue.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function test_csv_contains_selected_record_and_escapes_spreadsheet_formulas(): void
    {
        $row = $this->record();
        $row->surname = '=TEST';
        $response = $this->exportRows([42],[$row],'csv');
        ob_start();
        try {
            $response->sendContent();
            $csv = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $this->assertStringContainsString("'=TEST", $csv);
        $this->assertStringContainsString($row->application_no, $csv);
        $this->assertCount(2, explode("\n",trim($csv)));
    }

    public function test_zip_contains_one_pdf_per_approved_record(): void
    {
        if (!class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('The ZIP extension is not installed.');
        }
        $row = $this->record();
        $other = clone $row;
        $other->id=43;
        $other->application_no='IUT/TEST/43';
        $row->vc_date = $other->vc_date = '2026-11-15';
        foreach (['faculty','department','program'] as $table) {
            DB::shouldReceive('table')->with($table)->andReturnSelf();
        }
        DB::shouldReceive('where')->andReturnSelf();
        DB::shouldReceive('first')->andReturn((object)['title'=>'Science']);
        $response = $this->exportRows([42,43],[$row,$other],'zip');
        $file = $response->getFile()->getPathname();
        $archive = new \ZipArchive();
        try {
            $this->assertTrue($archive->open($file));
            $this->assertEquals(2,$archive->numFiles);
            foreach ([0,1] as $index) {
                $this->assertStringNotContainsString('/', $archive->getNameIndex($index));
                $this->assertStringStartsWith('%PDF-', $archive->getFromIndex($index));
            }
            $archive->close();
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
