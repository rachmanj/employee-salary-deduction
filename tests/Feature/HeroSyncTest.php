<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Project;
use App\Models\SyncLog;
use App\Services\HeroApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HeroSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.hero.url' => 'http://hero.test']);
    }

    public function test_department_rename_updates_existing_row_instead_of_duplicate(): void
    {
        Department::create([
            'hero_department_id' => 13,
            'department_name' => 'Payroll',
            'department_status' => true,
        ]);

        Http::fake([
            'hero.test/*' => Http::response([
                'data' => [
                    ['id' => 13, 'department_name' => 'Payroll & Benefit', 'department_status' => true],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('departments');

        $this->assertDatabaseCount('departments', 1);
        $this->assertDatabaseHas('departments', [
            'hero_department_id' => 13,
            'department_name' => 'Payroll & Benefit',
        ]);
    }

    public function test_project_recode_updates_existing_row_instead_of_duplicate(): void
    {
        Project::create([
            'hero_project_id' => 7,
            'project_code' => 'OLD',
            'project_name' => 'Old Name',
            'project_status' => true,
        ]);

        Http::fake([
            'hero.test/*' => Http::response([
                'data' => [
                    ['id' => 7, 'project_code' => 'NEW', 'project_name' => 'New Name', 'project_status' => true],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('projects');

        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseHas('projects', [
            'hero_project_id' => 7,
            'project_code' => 'NEW',
            'project_name' => 'New Name',
        ]);
    }

    public function test_department_sync_creates_new_row(): void
    {
        Http::fake([
            'hero.test/*' => Http::response([
                'data' => [
                    ['id' => 13, 'department_name' => 'Payroll', 'department_status' => true],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('departments');

        $this->assertDatabaseCount('departments', 1);
        $this->assertDatabaseHas('departments', [
            'hero_department_id' => 13,
        ]);
    }

    public function test_department_sync_skips_items_without_id(): void
    {
        Http::fake([
            'hero.test/*' => Http::response([
                'data' => [
                    ['department_name' => 'No Id'],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('departments');

        $this->assertDatabaseCount('departments', 0);
    }

    public function test_employee_sync_deactivates_employees_missing_from_active_response(): void
    {
        Employee::create([
            'nik' => 'STALE001',
            'fullname' => 'Former Employee',
            'is_active' => true,
        ]);

        Employee::create([
            'nik' => 'ACTIVE001',
            'fullname' => 'Current Employee',
            'is_active' => true,
        ]);

        Http::fake([
            'hero.test/*' => Http::response([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 101,
                        'nik' => 'ACTIVE001',
                        'employee' => ['fullname' => 'Current Employee'],
                        'position' => ['position_name' => 'Staff'],
                        'project' => ['project_code' => 'PRJ1'],
                        'is_active' => true,
                    ],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('employees');

        $this->assertDatabaseCount('employees', 2);
        $this->assertDatabaseHas('employees', [
            'nik' => 'STALE001',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('employees', [
            'nik' => 'ACTIVE001',
            'is_active' => true,
        ]);
    }

    public function test_employee_sync_log_includes_deactivated_count_when_stragglers_exist(): void
    {
        Employee::create([
            'nik' => 'STALE001',
            'fullname' => 'Former Employee',
            'is_active' => true,
        ]);

        Http::fake([
            'hero.test/*' => Http::response([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 101,
                        'nik' => 'ACTIVE001',
                        'employee' => ['fullname' => 'Current Employee'],
                        'position' => ['position_name' => 'Staff'],
                        'project' => ['project_code' => 'PRJ1'],
                        'is_active' => true,
                    ],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('employees');

        $log = SyncLog::where('resource', 'employees')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('deactivated 1', $log->message);
    }

    public function test_employee_sync_log_omits_deactivated_when_none_to_deactivate(): void
    {
        Http::fake([
            'hero.test/*' => Http::response([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 101,
                        'nik' => 'ACTIVE001',
                        'employee' => ['fullname' => 'Current Employee'],
                        'position' => ['position_name' => 'Staff'],
                        'project' => ['project_code' => 'PRJ1'],
                        'is_active' => true,
                    ],
                ],
            ], 200),
        ]);

        (new HeroApiService)->sync('employees');

        $log = SyncLog::where('resource', 'employees')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('deactivated', $log->message);
        $this->assertSame('Synced 1 employees', $log->message);
    }
}
