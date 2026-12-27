<?php

namespace Tests\Feature;

use App\Services\NelfundPaymentService;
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
            Schema::create($table, function ($schema) use ($columns) {
                $schema->increments('id');
                foreach ($columns as $column) $schema->string($column)->nullable();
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
        $this->assertStringContainsString('another payment', $batch['issues'][0]['message']);
    }
}
