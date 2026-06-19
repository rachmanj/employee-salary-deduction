<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Project;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        Project::firstOrCreate(
            ['project_code' => '000H'],
            ['project_name' => 'Head Office', 'project_status' => true, 'synced_at' => now()]
        );

        Employee::firstOrCreate(
            ['nik' => '13100'],
            [
                'hero_employee_id' => '00000000-0000-0000-0000-000000000001',
                'fullname' => 'Demo Employee',
                'position_name' => 'Staff',
                'department_name' => 'HR',
                'project_code' => '000H',
                'is_active' => true,
                'synced_at' => now(),
            ]
        );
    }
}
