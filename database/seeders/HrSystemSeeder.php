<?php

namespace Database\Seeders;

use App\Enums\RankCategory;
use App\Enums\WorkNature;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\OfficialHoliday;
use App\Models\Rank;
use App\Models\User;
use App\Services\BalanceManagerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class HrSystemSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'view_employees',
            'create_employees',
            'edit_employees',
            'delete_employees',
            'manage_balances',
            'view_leaves',
            'create_leaves',
            'approve_leaves',
            'delete_leaves',
            'test_leave_eligibility',
            'manage_branches_ranks',
            'manage_holidays',
            'manage_holiday_work',
            'export_reports',
            'manage_users_roles',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $adminRole = Role::firstOrCreate(['name' => 'أدمن الموارد']);
        $adminRole->syncPermissions($permissions);

        $hrStaffRole = Role::firstOrCreate(['name' => 'موظف موارد بشرية']);
        $hrStaffRole->syncPermissions([
            'view_employees',
            'create_employees',
            'edit_employees',
            'view_leaves',
            'create_leaves',
            'test_leave_eligibility',
            'export_reports',
        ]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@hr.local'],
            ['name' => 'أدمن الموارد', 'password' => Hash::make('password')]
        );
        $admin->assignRole($adminRole);

        $staff = User::firstOrCreate(
            ['email' => 'staff@hr.local'],
            ['name' => 'موظف الموارد', 'password' => Hash::make('password')]
        );
        $staff->assignRole($hrStaffRole);

        $branch1 = Branch::firstOrCreate(['code' => 'HR'], ['name' => 'فرع شؤون الأفراد']);
        $branch2 = Branch::firstOrCreate(['code' => 'OPS'], ['name' => 'فرع العمليات']);
        $branch3 = Branch::firstOrCreate(['code' => 'MED'], ['name' => 'فرع الخدمات الطبية']);

        $rankSenior = Rank::firstOrCreate(
            ['name' => 'ضابط قيادي'],
            ['category' => RankCategory::Officer, 'annual_leave_days' => 45, 'extra_days' => 0]
        );
        $rankOfficer = Rank::firstOrCreate(
            ['name' => 'ضابط'],
            ['category' => RankCategory::Officer, 'annual_leave_days' => 30, 'extra_days' => 0]
        );
        $rankNco = Rank::firstOrCreate(
            ['name' => 'صف ضابط'],
            ['category' => RankCategory::NonOfficer, 'annual_leave_days' => 30, 'extra_days' => 0]
        );
        $rankSoldier = Rank::firstOrCreate(
            ['name' => 'فرد / إداري'],
            ['category' => RankCategory::NonOfficer, 'annual_leave_days' => 20, 'extra_days' => 0]
        );

        OfficialHoliday::firstOrCreate(
            ['name' => 'عطلة رأس السنة الميلادية', 'start_date' => '2026-01-01'],
            ['end_date' => '2026-01-01', 'is_recurring' => true]
        );
        OfficialHoliday::firstOrCreate(
            ['name' => 'عطلة عيد الفطر', 'start_date' => '2026-03-20'],
            ['end_date' => '2026-03-22', 'is_recurring' => false]
        );

        $balanceService = app(BalanceManagerService::class);

        $emp1 = Employee::firstOrCreate(
            ['self_number' => '1001'],
            [
                'name' => 'أحمد محمد العلي',
                'residence' => 'دمشق - المزة',
                'branch_id' => $branch1->id,
                'rank_id' => $rankSenior->id,
                'job_title' => 'رئيس شعبة التنظيم',
                'work_nature' => WorkNature::Administrative,
                'hire_date' => '2015-03-01',
                'phone' => '0991112233',
            ]
        );
        $balanceService->setEmployeeYearBalance($emp1, 2025, 45);
        $balanceService->setEmployeeYearBalance($emp1, 2026, 45);

        $emp2 = Employee::firstOrCreate(
            ['self_number' => '1002'],
            [
                'name' => 'خالد يوسف الحسن',
                'residence' => 'حلب - الحمدانية',
                'branch_id' => $branch2->id,
                'rank_id' => $rankNco->id,
                'job_title' => 'مراقب نوبات',
                'work_nature' => WorkNature::Shifts,
                'hire_date' => '2019-07-15',
                'phone' => '0992223344',
                'compensatory_balance' => 4,
            ]
        );
        $balanceService->setEmployeeYearBalance($emp2, 2026, 30);

        $emp3 = Employee::firstOrCreate(
            ['self_number' => '1003'],
            [
                'name' => 'سامر ابراهيم المحمود',
                'residence' => 'حمص - الوعر',
                'branch_id' => $branch3->id,
                'rank_id' => $rankSoldier->id,
                'job_title' => 'عنصر حرس',
                'work_nature' => WorkNature::Guard,
                'hire_date' => '2021-01-10',
                'phone' => '0993334455',
            ]
        );
        $balanceService->setEmployeeYearBalance($emp3, 2026, 20);
    }
}
