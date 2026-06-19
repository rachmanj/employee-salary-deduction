<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'deductions.view',
            'deductions.manage',
            'payroll.view',
            'payroll.manage',
            'admin.sync',
            'admin.api-keys',
            'admin.users',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => config('roles.super_admin')]);
        $admin = Role::firstOrCreate(['name' => config('roles.admin')]);
        $hrStaff = Role::firstOrCreate(['name' => config('roles.hr_staff')]);
        $viewer = Role::firstOrCreate(['name' => config('roles.viewer')]);

        $superAdmin->syncPermissions($permissions);
        $admin->syncPermissions([
            'deductions.view',
            'deductions.manage',
            'payroll.view',
            'payroll.manage',
            'admin.sync',
            'admin.users',
        ]);
        $hrStaff->syncPermissions([
            'deductions.view',
            'deductions.manage',
            'payroll.view',
            'payroll.manage',
        ]);
        $viewer->syncPermissions(['deductions.view', 'payroll.view']);

        $superAdminUser = User::updateOrCreate(
            ['email' => 'superadmin@emp-adv.local'],
            [
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'password' => Hash::make('password'),
                'project_code' => '000H',
                'email_verified_at' => now(),
            ]
        );

        $superAdminUser->syncRoles([config('roles.super_admin')]);

        $adminUser = User::updateOrCreate(
            ['email' => 'admin@emp-adv.local'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'project_code' => '000H',
                'email_verified_at' => now(),
            ]
        );

        $adminUser->syncRoles([config('roles.admin')]);
    }
}
