<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BalanceManagerService
{
    /**
     * تهيئة أو تحديث الرصيد السنوي لموظف معين لسنة محددة.
     */
    public function setEmployeeYearBalance(
        Employee $employee,
        int $year,
        ?int $customAllocatedDays = null,
        ?string $notes = null,
    ): EmployeeLeaveBalance {
        $allocated = $customAllocatedDays ?? ($employee->rank?->total_annual_entitlement ?? 30);

        return EmployeeLeaveBalance::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'year' => $year,
            ],
            [
                'allocated_days' => $allocated,
                'expires_at' => Carbon::create($year + 5, 12, 31),
                'notes' => $notes,
            ]
        );
    }

    /**
     * وضع أو تحديث الرصيد السنوي لجميع الموظفين النشطين لسنة محددة حسب رتبهم.
     */
    public function initializeOrUpdateAllEmployees(int $year, ?Collection $employees = null): int
    {
        $targets = $employees ?? Employee::with('rank')->where('is_active', true)->get();
        $count = 0;

        foreach ($targets as $employee) {
            $this->setEmployeeYearBalance($employee, $year);
            $count++;
        }

        return $count;
    }

    /**
     * إضافة أو خصم أيام تعويضية للموظف عند الدوام في عطلة رسمية أو تجميع الإجازات (المادة 20 و 21).
     */
    public function addCompensatoryDays(Employee $employee, float $days): void
    {
        $employee->increment('compensatory_balance', $days);
    }
}
