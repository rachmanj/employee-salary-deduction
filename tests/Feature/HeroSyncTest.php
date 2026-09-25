<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Project;
use App\Models\SyncLog;
use App\Services\HeroApiService;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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

    public function test_employee_sync_runs_in_a_single_transaction(): void
    {
        Employee::create([
            'nik' => 'STALE-NOT-IN-PAYLOAD',
            'fullname' => 'Stale Employee',
            'is_active' => true,
        ]);

        $employeeCount = 200;
        $data = [];

        for ($i = 1; $i <= $employeeCount; $i++) {
            $nik = sprintf('EMP%04d', $i);
            $data[] = [
                'id' => $i,
                'nik' => $nik,
                'employee' => ['id' => $i, 'fullname' => "Employee {$i}"],
                'position' => ['position_name' => 'Staff'],
                'department' => ['department_name' => 'HQ'],
                'project' => ['project_code' => 'PRJ1'],
                'is_active' => true,
            ];
        }

        Http::fake([
            'hero.test/*' => Http::response([
                'status' => 'success',
                'data' => $data,
            ], 200),
        ]);

        // NOTE: Illuminate\Database\Events\TransactionCommitted (as suggested in the
        // task) fires on *every* commit() call, including the per-row savepoints that
        // Eloquent's Builder::createOrFirst()/withSavepointIfNeeded() opens automatically
        // whenever it detects an already-open transaction (Laravel 10+; see
        // vendor/laravel/framework/.../Eloquent/Builder.php, ~line 1957). Because
        // RefreshDatabase already wraps every test in its own outer transaction, that
        // event fires ~200 times regardless of this fix (once per row's own defensive
        // savepoint), so raw event *counting* can't prove "one transaction" here.
        // DB::listen() has the mirror problem: BEGIN/COMMIT/SAVEPOINT are native PDO
        // calls that never go through the query logger, so statement counts are
        // identical before and after the fix.
        //
        // The event *does* carry the connection, and Laravel decrements the level
        // before firing it, so we can still isolate the one commit that returns the
        // connection to the ambient (pre-sync) transaction level -- that is the single
        // outer transaction opened by upsertEmployees() for the whole batch. Every
        // other commit is a per-row savepoint release that lands one level above.
        $baselineLevel = DB::connection()->transactionLevel();
        $outerCommits = 0;
        $totalCommits = 0;

        Event::listen(TransactionCommitted::class, function (TransactionCommitted $event) use (&$outerCommits, &$totalCommits, $baselineLevel) {
            $totalCommits++;
            if ($event->connection->transactionLevel() === $baselineLevel) {
                $outerCommits++;
            }
        });

        $results = (new HeroApiService)->sync('employees');

        $this->assertSame(
            1,
            $outerCommits,
            'upsertEmployees() should commit exactly one outer transaction for the whole batch, regardless of employee count.'
        );
        $this->assertGreaterThan(
            $outerCommits,
            $totalCommits,
            'Sanity check: per-row savepoint commits from createOrFirst() should still be happening underneath the one outer transaction.'
        );
        $this->assertSame(
            $baselineLevel,
            DB::connection()->transactionLevel(),
            'The sync transaction must be fully committed before returning.'
        );
        $this->assertSame($employeeCount, $results['employees']);

        $this->assertDatabaseCount('employees', $employeeCount + 1);
        $this->assertDatabaseHas('employees', [
            'nik' => 'STALE-NOT-IN-PAYLOAD',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('employees', [
            'nik' => 'EMP0001',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('employees', [
            'nik' => 'EMP0200',
            'is_active' => true,
        ]);
    }
}
