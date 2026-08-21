<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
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
}
