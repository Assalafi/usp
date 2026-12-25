<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChangeOfCourseWorkspaceTest extends TestCase
{
    private function application()
    {
        return (object) [
            'id'=>42, 'application_no'=>'COC/TEST/42', 'student_name'=>'Sample Student',
            'username'=>'TEST/01', 'session'=>'2026/2027', 'status'=>'Approved',
            'current_department'=>'ART', 'new_department'=>'SCI', 'created_at'=>'2026-10-01',
            'copies'=>1, 'last_copy'=>'2026-11-01', 'payment_status'=>'Paid',
        ];
    }

    public function test_list_and_letters_render_with_and_without_matches(): void
    {
        $app = $this->application();
        foreach (['admin','downloads'] as $page) {
            $letters = $page === 'downloads';
            foreach ([0, 1] as $size) {
                $applications = new LengthAwarePaginator($size ? [$app] : [], $size ? 126 : 0, 15, 1);
                $counts = (object) array_fill_keys(['total','awaiting','downloaded','redownloaded','unpaid','processing','approved','rejected'], $size);
                $html = view('Admin.change of course '.$page, compact('applications','counts') + [
                    'canEdit'=>false, 'canExport'=>true, 'activeStage'=>$letters?'all':'',
                    'currentSession'=>'2026/2027', 'selectedSession'=>'2026/2027', 'search'=>'',
                    'department'=>'', 'sessions'=>collect(['2026/2027','2025/2026']),
                    'departments'=>collect(['ART'=>'Arts','SCI'=>'Environmental Management and Toxicology']),
                ])->render();
                $this->assertSame(1, substr_count($html,'<section data-cc-results'));
                $this->assertStringNotContainsString('/bulk-edit/', $html);
                if ($size) {
                    $this->assertStringContainsString('Sample Student', $html);
                    $this->assertStringContainsString('page=2', $html);
                    $this->assertSame((int)$letters, substr_count($html,'id="cc-all"'));
                } else {
                    $this->assertStringContainsString('No matching', $html);
                }
            }
        }
    }

    public function test_review_form_is_only_rendered_for_the_permitted_stage(): void
    {
        $application = $this->application();
        $application->status = 'Awaiting New HOD';
        $application->new_program = 'SCI';
        $application->current_program = 'ART';
        $application->new_faculty = 'SC';
        $application->current_faculty = 'AR';
        $application->student_applied_date = '2026-10-01';
        $application->amount = 1000;
        $application->rrr = 'TEST';
        $template = 'Admin.change of course details';
        $source = file_get_contents(view()->getFinder()->find($template));
        preg_match_all('/\$application->(\w+)/', $source, $fields);
        foreach ($fields[1] as $field) {
            $application->{$field} ??= null;
        }
        DB::shouldReceive('table')->with('faculty')->andReturnSelf();
        DB::shouldReceive('where')->andReturnSelf();
        DB::shouldReceive('first')->andReturn(null);
        $data = compact('application') + ['results'=>collect(), 'userRole'=>'Staff', 'canEdit'=>false,
            'canExport'=>false, 'historicalActionBlocked'=>false, 'currentDepartmentTitle'=>'Arts',
            'newDepartmentTitle'=>'Science', 'currentFacultyTitle'=>'Arts', 'newFacultyTitle'=>'Science',
            'currentProgramTitle'=>'Arts', 'newProgramTitle'=>'Science'];
        foreach ([true,false] as $allowed) {
            $html = view($template, ['canApproveNewHOD'=>$allowed]+$data)->render();
            $this->assertSame((int)$allowed, substr_count($html,'<form id="newHodForm"'));
            $this->assertStringNotContainsString('<form id="vcForm"', $html);
        }
        $editor = view('Admin.change of course bulk-edit', $data + ['faculties'=>collect()])->render();
        $this->assertStringContainsString('id="bulkEditForm"', $editor);
        $this->assertStringContainsString('Delete application', $editor);
        $this->assertStringContainsString('name="new_program"', $editor);
    }
}
