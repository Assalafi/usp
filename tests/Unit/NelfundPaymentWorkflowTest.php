<?php

namespace Tests\Unit;

use App\Services\NelfundPaymentService;
use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class NelfundPaymentWorkflowTest extends TestCase
{
    public function test_each_management_operation_resolves_to_its_own_permission(): void
    {
        $cases = [
            ['GET', '/nelfund-officer/manage', 'view'],
            ['GET', '/nelfund-officer/students', 'create'],
            ['GET', '/nelfund-officer/students/bulk', 'bulk_create'],
            ['GET', '/nelfund-officer/manage/data', 'view'],
            ['GET', '/nelfund-officer/overview/data', 'view'],
            ['GET', '/nelfund-officer/activity/data', 'view'],
            ['GET', '/nelfund-officer/template', 'upload'],
            ['POST', '/nelfund-officer/preview/single', 'create'],
            ['POST', '/nelfund-officer/commit/single', 'create'],
            ['POST', '/nelfund-officer/preview/bulk', 'bulk_create'],
            ['POST', '/nelfund-officer/commit/bulk', 'bulk_create'],
            ['POST', '/nelfund-officer/preview/upload', 'upload'],
            ['POST', '/nelfund-officer/commit/upload', 'upload'],
            ['PATCH', '/nelfund-officer/payments/123', 'update'],
            ['DELETE', '/nelfund-officer/payments/123', 'delete'],
            ['DELETE', '/nelfund-officer/payments/bulk', 'bulk_delete'],
        ];
        foreach ($cases as [$method,$path,$action]) {
            $this->assertSame(['link'=>'/nelfund-officer','action'=>$action], PortalPermission::resolve(Request::create($path,$method)));
        }
    }

    public function test_legacy_and_compact_workbooks_preserve_reference_text(): void
    {
        $layouts = [
            [['Student ID','Level','Amount','Reference'],['24/01/01/0001','200','12500','0001234567890123']],
            [['Student ID','Name','Faculty','Department','Level','Amount','Reference'],['24/01/01/0001','Example','','','200','12500','0001234567890123']],
        ];
        foreach ($layouts as $layout) {
            $path = tempnam(sys_get_temp_dir(),'nelfund-test-');
            $book = new Spreadsheet();
            try {
                $sheet = $book->getActiveSheet();
                foreach ($layout as $index=>$row) {
                    foreach ($row as $column=>$value) {
                        $sheet->setCellValueExplicitByColumnAndRow($column+1,$index+1,$value,'s');
                    }
                }
                (new Xlsx($book))->save($path);
                $file = new UploadedFile($path,'payments.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true);
                $records = app(NelfundPaymentService::class)->readWorkbook($file);
                $this->assertCount(1,$records);
                $this->assertSame('24/01/01/0001',$records[0]['student']);
                $this->assertSame('0001234567890123',$records[0]['reference']);
                $this->assertSame('200',$records[0]['level']);
                $this->assertSame('12500',$records[0]['amount']);
            } finally {
                $book->disconnectWorksheets();
                unlink($path);
            }
        }
    }
}
