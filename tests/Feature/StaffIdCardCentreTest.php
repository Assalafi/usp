<?php

namespace Tests\Feature;

use App\Http\Controllers\StaffController;
use App\Http\Middleware\AuditLog;
use App\Support\PortalPermission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffIdCardCentreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'card_test', 'database.connections.card_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'cache.default' => 'array']);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Cache::flush();
        $this->withoutMiddleware(AuditLog::class);
        foreach ([
            'staff' => ['username', 'name', 'staff_category', 'department', 'unit', 'unit_id', 'current_rank', 'designation_id', 'picture', 'phone', 'state', 'nationality', 'kin_name', 'kin_phone', 'appointment'],
            'department' => ['code', 'title'], 'units' => ['name'], 'designations' => ['name'],
            'staff_id_card_generations' => ['staff_id', 'generated_at', 'generated_by', 'collected_at', 'collected_by'],
            'pages' => ['link'], 'rolls' => ['username', 'link', 'action', 'status'],
        ] as $name => $columns) {
            Schema::create($name, function ($table) use ($columns) {
                $table->increments('id');
                foreach ($columns as $column) $table->string($column)->nullable();
                $table->timestamps();
            });
        }
        Schema::table('staff_id_card_generations', fn ($table) => $table->unique('staff_id'));
        DB::table('pages')->insert(['link' => '/student id card']);
        DB::table('department')->insert([['code' => 'CSC', 'title' => 'Computer Science'], ['code' => 'CSC', 'title' => 'Computer Science']]);
        DB::table('units')->insert(['id' => 1, 'name' => 'Registry']);
        DB::table('designations')->insert(['id' => 1, 'name' => 'Lecturer']);
        for ($i = 1; $i <= 31; $i++) {
            DB::table('staff')->insert(['id' => $i, 'username' => 'SP' . $i, 'name' => sprintf('Staff %02d', $i),
                'staff_category' => $i <= 20 ? 'TEACHING STAFF' : 'NON TEACHING STAFF', 'department' => 'CSC',
                'unit_id' => $i > 20 ? 1 : null, 'designation_id' => 1, 'picture' => $i <= 3 ? null : 'processed/photo 1.jpg']);
        }
        DB::table('staff_id_card_generations')->insert(['staff_id' => 5, 'generated_at' => '2026-12-01 12:00:00', 'generated_by' => 'Admin']);
        $this->withSession(['log' => true, 'username' => 'admin', 'accType' => 'Admin']);
        PortalPermission::flush();
    }

    public function test_staff_queue_has_correct_counts_and_does_not_duplicate_department_joins(): void
    {
        $this->getJson('/student-id-card/staff/data')->assertOk()->assertJsonCount(25, 'rows')
            ->assertJsonPath('summary.total', 31)->assertJsonPath('summary.generated', 1)
            ->assertJsonPath('summary.issues', 3)->assertJsonPath('pagination.last_page', 2);
        $this->getJson('/student-id-card/staff/data?page=2')->assertOk()->assertJsonCount(6, 'rows');
        $this->getJson('/student-id-card/staff/data?status=generated')->assertOk()->assertJsonCount(1, 'rows')
            ->assertJsonPath('pagination.total', 1)->assertJsonPath('pagination.last_page', 1)->assertJsonPath('summary.total', 31);
        $this->getJson('/student-id-card/staff/data?status=issues')->assertOk()->assertJsonCount(3, 'rows')->assertJsonPath('pagination.total', 3);
    }

    public function test_search_filters_units_and_photo_urls(): void
    {
        $this->getJson('/student-id-card/staff/data?search=SP31')->assertOk()->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.department_title', 'Registry');
        $this->getJson('/student-id-card/staff/data?unit=1')->assertOk()->assertJsonPath('pagination.total', 11);
        $this->getJson('/student-id-card/staff/data?category=TEACHING%20STAFF')->assertOk()->assertJsonPath('pagination.total', 20);
        $this->getJson('/student-id-card/staff/data?search=no-such-staff')->assertOk()->assertJsonCount(0, 'rows')->assertJsonPath('pagination.total', 0);
        $url = $this->getJson('/student-id-card/staff/data?search=SP31')->json('rows.0.picture_url');
        $this->assertStringContainsString('processed/photo%201.jpg', $url);
        $this->assertStringNotContainsString('%2520', $url);
        $this->getJson('/student-id-card/staff/options')->assertOk()->assertJsonCount(2, 'categories')->assertJsonCount(1, 'units');
    }

    public function test_page_access_does_not_grant_generation_permission(): void
    {
        DB::table('rolls')->insert(['username' => 'SP10', 'link' => '/student id card', 'action' => 'view', 'status' => 1]);
        $this->withSession(['log' => true, 'username' => 'SP10', 'accType' => 'Staff']);
        PortalPermission::flush();
        $this->getJson('/student-id-card/staff/data')->assertOk()->assertJsonPath('rows.0.can_generate', false);
        $this->getJson('/student-id-card/staff/options')->assertOk();
        $this->postJson('/student-id-card/staff/generate/5')->assertForbidden();
        $this->getJson('/student-id-card/staff/card/5')->assertForbidden();
    }

    public function test_missing_details_and_self_generation_are_blocked(): void
    {
        $this->postJson('/student-id-card/staff/generate/1')->assertStatus(422);
        $this->postJson('/student-id-card/staff/generate/31')->assertStatus(422);
        $this->postJson('/student-id-card/staff/generate/999')->assertNotFound();
        DB::table('rolls')->insert(['username' => 'SP10', 'link' => '/student id card', 'action' => 'view,idcard', 'status' => 1]);
        $this->withSession(['log' => true, 'username' => 'SP10', 'accType' => 'Staff']);
        PortalPermission::flush();
        $this->postJson('/student-id-card/staff/generate/10')->assertForbidden();
        $this->assertSame(1, DB::table('staff_id_card_generations')->count());
    }

    public function test_successful_generation_is_recorded_once_and_failure_is_not_recorded(): void
    {
        $relative = 'idcard-test-' . uniqid() . '.png';
        $path = storage_path('app/public/picture/' . $relative);
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j0ZkAAAAASUVORK5CYII='));
        try {
            DB::table('staff')->where('id', 31)->update(['picture' => $relative]);
            $mock = \Mockery::mock(StaffController::class);
            $mock->shouldReceive('downloadIdCard')->twice()->with('31', true)
                ->andReturn(response('%PDF-1.4 test', 200, ['Content-Type' => 'application/pdf']));
            $this->app->instance(StaffController::class, $mock);
            $this->postJson('/student-id-card/staff/generate/31')->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->postJson('/student-id-card/staff/generate/31')->assertOk();
            $this->assertSame(1, DB::table('staff_id_card_generations')->where('staff_id', 31)->count());
            DB::table('staff')->where('id', 30)->update(['picture' => $relative]);
            $mock->shouldReceive('downloadIdCard')->once()->with('30', true)->andReturn(redirect('/'));
            $this->postJson('/student-id-card/staff/generate/30')->assertStatus(500);
            $this->assertSame(0, DB::table('staff_id_card_generations')->where('staff_id', 30)->count());
        } finally {
            if (is_file($path)) unlink($path);
        }
    }

    public function test_generated_staff_card_can_be_marked_collected_once(): void
    {
        $this->postJson('/student-id-card/staff/collect/5')->assertOk()
            ->assertJsonPath('message', 'The staff card was marked as collected.');
        $this->assertDatabaseHas('staff_id_card_generations', [
            'staff_id' => 5,
            'collected_by' => 'admin',
        ], 'card_test');
        $this->postJson('/student-id-card/staff/collect/5')->assertStatus(422);
    }
}
