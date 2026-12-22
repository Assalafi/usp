<?php

namespace Tests\Unit;

use App\Http\Controllers\NelfundOfficerController;
use App\Services\NelfundReceiptArchive;
use App\Support\PortalPermission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use ZipArchive;

class NelfundReceiptArchiveTest extends TestCase
{
    public function test_bulk_receipt_routes_require_the_existing_receipt_permission(): void
    {
        foreach (['plan', 'download'] as $action) {
            $resolved = PortalPermission::resolve(Request::create('/nelfund-officer/receipt/bulk/' . $action, 'GET'));
            $this->assertSame(['link' => '/nelfund-officer', 'action' => 'getpdf'], $resolved);
        }
    }

    public function test_receipt_filter_scope_never_contains_self_sponsored_pending_or_refund_records(): void
    {
        config(['database.default' => 'nelfund_receipt_test', 'database.connections.nelfund_receipt_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('nelfund_receipt_test');
        Schema::create('invoices', function (Blueprint $table) {
            $table->increments('id');
            foreach (['status','fees_type','description','session','faculty','department','program','level','updated_at','rrr','name','username'] as $column) {
                $table->string($column)->nullable();
            }
        });
        $base = ['status'=>'Paid','fees_type'=>'nelfund','description'=>'UNIVERSITY OF MAIDUGURI-1000127 FEES',
            'session'=>'2025/2026','faculty'=>'ENG','department'=>'CPE','program'=>'CPE','level'=>'200',
            'updated_at'=>'2026-12-01 12:00:00','rrr'=>'123456789012','name'=>'Sample Student','username'=>'42'];
        foreach ([
            [], ['status'=>'Success'], ['fees_type'=>'self'], ['status'=>'Pending'],
            ['description'=>'REFUND'], ['session'=>'2024/2025'], ['program'=>'EE'], ['level'=>'300'],
        ] as $changes) {
            DB::table('invoices')->insert(array_merge($base, $changes));
        }
        $controller = new NelfundOfficerController();
        $method = new \ReflectionMethod($controller, 'recordQuery');
        $method->setAccessible(true);
        $request = Request::create('/nelfund-officer/receipt/bulk/plan', 'GET', [
            'session'=>'2025/2026','faculty'=>'ENG','department'=>'CPE','program'=>'CPE','level'=>'200',
            'fees_type'=>'self','status'=>'Pending','service'=>'UNIVERSITY OF MAIDUGURI-1000127 FEES',
        ]);
        $this->assertSame([1,2], $method->invoke($controller, $request)->orderBy('i.id')->pluck('i.id')->all());
    }

    public function test_bulk_plan_covers_all_filtered_records_in_bounded_parts_and_checks_permission(): void
    {
        config(['database.default' => 'nelfund_receipt_plan_test', 'database.connections.nelfund_receipt_plan_test' => [
            'driver'=>'sqlite','database'=>':memory:','prefix'=>'',
        ], 'cache.default'=>'array']);
        DB::purge('nelfund_receipt_plan_test');
        foreach ([
            'invoices'=>['status','fees_type','description','session','faculty','department','program','level','rrr','name','username','base_amount','amount','payment_method','created_at','updated_at'],
            'students'=>['user_id','username','fullname'],
            'faculty'=>['code','title','status'],
            'department'=>['code','title','faculty','status'],
            'program'=>['code','title','department','faculty','status'],
            'staff'=>['username','name','appointment','unit','unit_id'],
            'rolls'=>['username','link','action','status'],
            'nelfund_activity_events'=>['action','invoice_id','actor_id','actor_username','actor_type','student_user_id','student_number','rrr','session','amount','details','created_at'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $blueprint) use ($columns) {
                $blueprint->increments('id');
                foreach ($columns as $column) $blueprint->string($column)->nullable();
            });
        }
        DB::connection()->getPdo()->sqliteCreateCollation('utf8mb4_unicode_ci', 'strcasecmp');
        $base=['status'=>'Paid','fees_type'=>'nelfund','description'=>'UNIVERSITY OF MAIDUGURI-1000127 FEES','session'=>'2025/2026',
            'faculty'=>'ENG','department'=>'CPE','program'=>'CPE','level'=>'200','username'=>'42','name'=>'SAMPLE STUDENT','base_amount'=>'104500','amount'=>'104500'];
        for ($i=1; $i<=NelfundReceiptArchive::BATCH_SIZE + 2; $i++) {
            DB::table('invoices')->insert($base + ['rrr'=>'TEST' . $i]);
        }
        DB::table('invoices')->insert(array_merge($base,['fees_type'=>'self','rrr'=>'SELF-PAYMENT']));
        DB::table('invoices')->insert(array_merge($base,['description'=>'REFUND','rrr'=>'REFUND']));
        DB::table('invoices')->insert(array_merge($base,['session'=>'2024/2025','rrr'=>'OTHER-SESSION']));
        DB::table('staff')->insert(['username'=>'SPTEST','name'=>'Test officer','appointment'=>'NELFUND OFFICER','unit'=>'Bursary']);
        DB::table('rolls')->insert(['username'=>'NELFUND OFFICER','link'=>'/nelfund-officer','action'=>'view','status'=>'1']);
        $this->withSession(['log'=>true,'username'=>'SPTEST','accType'=>'Staff']);
        PortalPermission::flush();
        $controller = new NelfundOfficerController();
        $request = Request::create('/nelfund-officer/receipt/bulk/plan','GET',['session'=>'2025/2026','faculty'=>'ENG','page'=>3,'per_page'=>25]);
        try {
            $controller->receiptBulkPlan($request);
            $this->fail('Page-only access must not grant receipt download permission.');
        } catch (HttpException $e) {
            $this->assertSame(403,$e->getStatusCode());
        }
        DB::table('rolls')->update(['action'=>'view,getpdf']);
        PortalPermission::flush();
        $plan = $controller->receiptBulkPlan($request)->getData(true);
        $this->assertSame(NelfundReceiptArchive::BATCH_SIZE + 2,$plan['total']);
        $this->assertCount(2,$plan['parts']);
        $this->assertSame(NelfundReceiptArchive::BATCH_SIZE,$plan['parts'][0]['count']);
        $this->assertSame(2,$plan['parts'][1]['count']);
        $downloadRequest = Request::create($plan['parts'][1]['url'],'GET');
        $response = $controller->receiptBulkDownload($downloadRequest,app(NelfundReceiptArchive::class));
        $path = $response->getFile()->getPathname();
        $zip = new ZipArchive();
        try {
            $this->assertTrue($zip->open($path));
            $this->assertSame(2,$zip->numFiles);
            $this->assertSame('application/zip',$response->headers->get('Content-Type'));
            $event = DB::table('nelfund_activity_events')->first();
            $this->assertSame('receipts_bulk_downloaded',$event->action);
            $this->assertSame(2,json_decode($event->details,true)['record_count']);
        } finally {
            $zip->close();
            if (is_file($path)) unlink($path);
        }
    }

    public function test_zip_contains_a_separate_pdf_for_every_invoice_even_with_duplicate_references(): void
    {
        $base = [
            'rrr'=>'SAMPLE/REFERENCE', 'student_user_id'=>42, 'student_number'=>'TEST/01/0001',
            'student_name'=>'SAMPLE STUDENT', 'name'=>'Sample Student', 'program_title'=>'Computer Engineering',
            'program'=>'CPE', 'description'=>'UNIVERSITY OF MAIDUGURI-1000127 FEES', 'session'=>'2025/2026',
            'amount'=>104500.00, 'base_amount'=>104500.00, 'updated_at'=>'2026-12-01 12:00:00',
        ];
        $path = app(NelfundReceiptArchive::class)->create(collect([
            (object) (['id'=>1] + $base), (object) (['id'=>2] + $base),
        ]));
        $zip = new ZipArchive();
        try {
            $this->assertTrue($zip->open($path));
            $this->assertSame(2, $zip->numFiles);
            foreach ([1,2] as $id) {
                $pdf = $zip->getFromName('receipt_SAMPLE_REFERENCE_' . $id . '.pdf');
                $this->assertIsString($pdf);
                $this->assertStringStartsWith('%PDF-', $pdf);
                $this->assertGreaterThan(1000, strlen($pdf));
            }
            // Optional visual sample: generated only on explicit test opt-in.
            if (getenv('NELFUND_RECEIPT_VISUAL_SAMPLE') === '1') {
                $directory = base_path('tmp/pdfs');
                if (!is_dir($directory)) mkdir($directory, 0755, true);
                file_put_contents($directory . '/nelfund-receipt-sample.pdf', $zip->getFromName('receipt_SAMPLE_REFERENCE_1.pdf'));
            }
        } finally {
            $zip->close();
            if (is_file($path)) unlink($path);
        }
    }
}
