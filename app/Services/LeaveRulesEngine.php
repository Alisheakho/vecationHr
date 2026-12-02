<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\YearEndAction;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\Leave;
use App\Models\OfficialHoliday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveRulesEngine
{
    /**
     * تقييم إمكانية منح إجازة لموظف وفق كافة الشروط والأنظمة.
     */
    public function evaluate(
        Employee $employee,
        LeaveType $leaveType,
        Carbon $startDate,
        int $requestedDays,
        string $restLocation,
        bool $ministerApproved = false,
        bool $commanderApproved = false,
        ?int $wifeNumber = null,
        ?YearEndAction $yearEndAction = null,
        ?string $medicalCommitteeRef = null,
    ): LeaveEligibilityResult {
        $reasons = [];
        $warnings = [];
        $deductionBreakdown = [];
        $triggersStatusReview = false;

        if (! $employee->is_active) {
            $reasons[] = 'الموظف غير نشط حالياً في الخدمة.';
        }

        if (trim($restLocation) === '') {
            $reasons[] = 'يجب تحديد مكان الاستراحة التي سيقضي فيها الإجازة لسهولة الاستدعاء.';
        }

        if ($requestedDays <= 0) {
            $reasons[] = 'عدد الأيام المطلوبة يجب أن يكون أكبر من صفر.';
        }

        // حساب التواريخ وأيام العطل الأسبوعية والرسمية
        $calc = $this->calculateDates($leaveType, $startDate->copy(), max(1, $requestedDays));
        $endDate = $calc['endDate'];
        $returnDate = $calc['returnDate'];
        $countedDays = $calc['countedDays'];
        $excludedWeekends = $calc['excludedWeekends'];
        $excludedHolidays = $calc['excludedHolidays'];

        // التحقق من تداخل الإجازة مع نهاية السنة
        $crossesYearEnd = $startDate->year !== $endDate->year;
        if ($crossesYearEnd && $leaveType->deductsFromAnnualBalance()) {
            if ($yearEndAction === null) {
                $reasons[] = 'الإجازة تتداخل مع نهاية السنة (' . $startDate->year . ' / ' . $endDate->year . '). يرجى اختيار الإجراء: قطع الإجازة بنهاية السنة، أو الالتحاق، أو خصم الأيام الزائدة من العام الجديد.';
            } elseif ($yearEndAction === YearEndAction::Truncate || $yearEndAction === YearEndAction::Rejoin) {
                $dec31 = Carbon::create($startDate->year, 12, 31);
                $truncatedCalc = $this->calculateDatesUntil($leaveType, $startDate->copy(), $dec31);
                $endDate = $dec31;
                $returnDate = $this->nextWorkingDay($dec31->copy()->addDay());
                $countedDays = $truncatedCalc['countedDays'];
                $excludedWeekends = $truncatedCalc['excludedWeekends'];
                $excludedHolidays = $truncatedCalc['excludedHolidays'];
                $warnings[] = $yearEndAction === YearEndAction::Truncate
                    ? 'تم قطع الإجازة عند نهاية السنة (' . $dec31->toDateString() . ') واحتساب ' . $countedDays . ' يوماً فقط.'
                    : 'يلتزم الموظف بالالتحاق عند نهاية السنة (' . $dec31->toDateString() . ').';
            }
        }

        // التحقق من التداخل الزمني مع إجازات أخرى معتمدة
        $overlappingLeaves = Leave::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveStatus::Approved)
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->get();

        if ($overlappingLeaves->isNotEmpty()) {
            $onlyMedicalOverlaps = $overlappingLeaves->every(fn (Leave $l) => $l->leave_type === LeaveType::Medical);
            if ($leaveType === LeaveType::Emergency && $onlyMedicalOverlaps) {
                $warnings[] = 'الموظف مجاز صحياً في هذه الفترة؛ الإجازة الاضطرارية لا تقطع الإجازة الصحية وتكملان بعضهما.';
            } else {
                $first = $overlappingLeaves->first();
                $reasons[] = 'يوجد تداخل زمني مع إجازة أخرى معتمدة (' . $first->leave_type->getLabel() . ' من ' . $first->start_date->toDateString() . ' إلى ' . $first->end_date->toDateString() . ').';
            }
        }

        // التحقق من شروط كل نوع إجازة
        $availableAnnual = $this->getAvailableAnnualBalance($employee, $startDate);

        switch ($leaveType) {
            case LeaveType::Annual:
            case LeaveType::Emergency:
                if ($crossesYearEnd && $yearEndAction === YearEndAction::DeductNextYear) {
                    $dec31 = Carbon::create($startDate->year, 12, 31);
                    $thisYearDays = $this->calculateDatesUntil($leaveType, $startDate->copy(), $dec31)['countedDays'];
                    $nextYearDays = max(0, $countedDays - $thisYearDays);

                    if ($thisYearDays > $availableAnnual) {
                        $reasons[] = "الرصيد المتاح للسنة الحالية ({$availableAnnual} يوم) غير كافٍ لتغطية أيام نهاية السنة ({$thisYearDays} يوم).";
                    } else {
                        $deductionBreakdown = $this->buildAnnualDeductionBreakdown($employee, $startDate, $thisYearDays);
                        $nextYearBalance = EmployeeLeaveBalance::where('employee_id', $employee->id)
                            ->where('year', $startDate->year + 1)
                            ->first();
                        $nextYearAvailable = $nextYearBalance
                            ? $nextYearBalance->remaining_days
                            : ($employee->rank?->total_annual_entitlement ?? 0);

                        if ($nextYearDays > $nextYearAvailable) {
                            $reasons[] = "رصيد العام الجديد ({$nextYearAvailable} يوم) غير كافٍ لخصم ({$nextYearDays} يوم) منه.";
                        } else {
                            $deductionBreakdown[] = [
                                'year' => $startDate->year + 1,
                                'days' => $nextYearDays,
                                'note' => 'خصم من رصيد العام الجديد',
                            ];
                            $warnings[] = "سيتم خصم {$thisYearDays} يوم من الرصيد الحالي و {$nextYearDays} يوم من رصيد العام الجديد (" . ($startDate->year + 1) . ").";
                        }
                    }
                } else {
                    if ($countedDays > $availableAnnual) {
                        $reasons[] = "الرصيد السنوي المتاح ({$availableAnnual} يوم، شامل المرحل لآخر 5 سنوات) غير كافٍ لتغطية {$countedDays} يوم مطلوب.";
                    } else {
                        $deductionBreakdown = $this->buildAnnualDeductionBreakdown($employee, $startDate, $countedDays);
                    }
                }
                break;

            case LeaveType::CommanderGrant:
                if (! $commanderApproved) {
                    $reasons[] = 'إجازة القائد (10 أيام) تتطلب موافقة القائد.';
                }
                if ($availableAnnual > 0) {
                    $reasons[] = "لا يجوز منح إجازة القائد إلا لمن استنفذ رصيده السنوي بالكامل (الرصيد المتبقي حالياً: {$availableAnnual} يوم).";
                }
                $usedCommanderDays = (int) Leave::query()
                    ->where('employee_id', $employee->id)
                    ->where('leave_type', LeaveType::CommanderGrant)
                    ->where('status', LeaveStatus::Approved)
                    ->whereYear('start_date', $startDate->year)
                    ->sum('counted_days');

                if (($usedCommanderDays + $countedDays) > 10) {
                    $remaining = max(0, 10 - $usedCommanderDays);
                    $reasons[] = "تجاوز الحد الأقصى لإجازة القائد (10 أيام في السنة). المتبقي لهذا العام: {$remaining} يوم.";
                }
                break;

            case LeaveType::Incentive:
                if ($requestedDays !== 3) {
                    $reasons[] = 'مدة الإجازة التشجيعية محددة بـ 72 ساعة (3 أيام).';
                }
                $incentiveCount = Leave::query()
                    ->where('employee_id', $employee->id)
                    ->where('leave_type', LeaveType::Incentive)
                    ->where('status', LeaveStatus::Approved)
                    ->whereYear('start_date', $startDate->year)
                    ->count();

                if ($incentiveCount >= 2) {
                    $reasons[] = 'استنفذ الموظف الحد الأقصى للإجازة التشجيعية (مرتين في السنة).';
                }
                break;

            case LeaveType::Marriage:
                if ($requestedDays !== 7) {
                    $reasons[] = 'مدة إجازة الزواج محددة بأسبوع واحد (7 أيام) لكل زوجة ولا تخصم من الرصيد السنوي.';
                }
                if ($wifeNumber === null || $wifeNumber < 1 || $wifeNumber > 4) {
                    $reasons[] = 'يجب تحديد رقم الزوجة (من 1 إلى 4) لإجازة الزواج.';
                } else {
                    $alreadyGranted = Leave::query()
                        ->where('employee_id', $employee->id)
                        ->where('leave_type', LeaveType::Marriage)
                        ->where('status', LeaveStatus::Approved)
                        ->where('wife_number', $wifeNumber)
                        ->exists();
                    if ($alreadyGranted) {
                        $reasons[] = "تم منح إجازة زواج مسبقاً للزوجة رقم ({$wifeNumber}).";
                    }
                }
                break;

            case LeaveType::Hajj:
                if ($requestedDays !== 30) {
                    $reasons[] = 'إجازة الحج تمنح 30 يوماً دفعة واحدة فقط طوال فترة الخدمة.';
                }
                if ($employee->has_used_hajj_leave) {
                    $reasons[] = 'استفاد الموظف مسبقاً من إجازة الحج (تمنح مرة واحدة طوال فترة الخدمة).';
                }
                break;

            case LeaveType::MinisterExtra:
                if (! $ministerApproved) {
                    $reasons[] = 'الرصيد الإضافي يتطلب موافقة الوزير.';
                }
                if ($availableAnnual > 0) {
                    $reasons[] = "الرصيد الإضافي بموافقة الوزير يمنح فقط إذا انتهى الرصيد السنوي المتاح (المتبقي حالياً: {$availableAnnual} يوم).";
                }
                $cap = $employee->rank?->category?->ministerExtraCap() ?? 15;
                $usedMinisterDays = (int) Leave::query()
                    ->where('employee_id', $employee->id)
                    ->where('leave_type', LeaveType::MinisterExtra)
                    ->where('status', LeaveStatus::Approved)
                    ->whereYear('start_date', $startDate->year)
                    ->sum('counted_days');

                if (($usedMinisterDays + $countedDays) > $cap) {
                    $remaining = max(0, $cap - $usedMinisterDays);
                    $reasons[] = "تجاوز الحد الأقصى للرصيد الإضافي بموافقة الوزير ({$cap} يوم لرتبته). المتبقي: {$remaining} يوم.";
                }
                break;

            case LeaveType::Medical:
                $existingMedicalDays = $employee->total_medical_days;
                if (($existingMedicalDays + $countedDays) > 150) {
                    $triggersStatusReview = true;
                    $warnings[] = 'تنبيه هام: مجموع الإجازات المرضية من إدارة الخدمات الطبية سيتجاوز 150 يوماً (' . ($existingMedicalDays + $countedDays) . ' يوم)، وسيتم إحالة الموظف لدراسة وضعه.';
                }
                if ($employee->needs_status_review) {
                    $warnings[] = 'الموظف محال مسبقاً لدراسة وضعه بسبب تجاوز الإجازات المرضية 150 يوماً.';
                }
                break;

            case LeaveType::Compensatory:
                $compBalance = (float) $employee->compensatory_balance;
                if ($countedDays > $compBalance) {
                    $reasons[] = "رصيد الإجازات التعويضية / المجمعة غير كافٍ (الرصيد المتاح: {$compBalance} يوم).";
                }
                break;

            case LeaveType::LongTerm:
                if (! $ministerApproved) {
                    $reasons[] = 'الإجازة طويلة الأمد للعسكري تتطلب موافقة الوزير.';
                }
                $usedLongTerm = (int) $employee->long_term_used_days;
                if (($usedLongTerm + $countedDays) > 365) {
                    $remaining = max(0, 365 - $usedLongTerm);
                    $reasons[] = "تجاوز السقف الأقصى للإجازة طويلة الأمد (365 يوماً طوال فترة الخدمة). المتبقي: {$remaining} يوم.";
                }
                break;
        }

        return new LeaveEligibilityResult(
            eligible: empty($reasons),
            leaveType: $leaveType,
            startDate: $startDate,
            endDate: $endDate,
            returnDate: $returnDate,
            requestedDays: $requestedDays,
            countedDays: $countedDays,
            excludedWeekendDays: $excludedWeekends,
            excludedHolidayDays: $excludedHolidays,
            crossesYearEnd: $crossesYearEnd,
            yearEndAction: $yearEndAction,
            rejectionReasons: $reasons,
            warnings: $warnings,
            deductionBreakdown: $deductionBreakdown,
            triggersStatusReview: $triggersStatusReview,
        );
    }

    /**
     * تنفيذ وحفظ الإجازة بعد التحقق من أهليتها وتحديث الأرصدة.
     */
    public function grant(
        Employee $employee,
        LeaveType $leaveType,
        Carbon $startDate,
        int $requestedDays,
        string $restLocation,
        bool $ministerApproved = false,
        bool $commanderApproved = false,
        ?int $wifeNumber = null,
        ?YearEndAction $yearEndAction = null,
        ?string $medicalCommitteeRef = null,
        ?string $notes = null,
        ?int $approvedBy = null,
    ): Leave {
        $result = $this->evaluate(
            employee: $employee,
            leaveType: $leaveType,
            startDate: $startDate,
            requestedDays: $requestedDays,
            restLocation: $restLocation,
            ministerApproved: $ministerApproved,
            commanderApproved: $commanderApproved,
            wifeNumber: $wifeNumber,
            yearEndAction: $yearEndAction,
            medicalCommitteeRef: $medicalCommitteeRef,
        );

        if (! $result->eligible) {
            throw new \InvalidArgumentException(implode(' | ', $result->rejectionReasons));
        }

        return DB::transaction(function () use (
            $employee,
            $result,
            $restLocation,
            $ministerApproved,
            $commanderApproved,
            $wifeNumber,
            $medicalCommitteeRef,
            $notes,
            $approvedBy
        ) {
            $leave = Leave::create([
                'employee_id' => $employee->id,
                'leave_type' => $result->leaveType,
                'start_date' => $result->startDate,
                'end_date' => $result->endDate,
                'return_date' => $result->returnDate,
                'requested_days' => $result->requestedDays,
                'counted_days' => $result->countedDays,
                'rest_location' => $restLocation,
                'status' => LeaveStatus::Approved,
                'minister_approved' => $ministerApproved,
                'commander_approved' => $commanderApproved,
                'medical_committee_ref' => $medicalCommitteeRef,
                'wife_number' => $wifeNumber,
                'year_end_action' => $result->yearEndAction,
                'deduction_breakdown' => $result->deductionBreakdown,
                'notes' => $notes,
                'approved_by' => $approvedBy,
            ]);

            $this->applyBalanceSideEffects($employee, $result);

            return $leave;
        });
    }

    protected function applyBalanceSideEffects(Employee $employee, LeaveEligibilityResult $result): void
    {
        if ($result->leaveType->deductsFromAnnualBalance() && ! empty($result->deductionBreakdown)) {
            foreach ($result->deductionBreakdown as $item) {
                $year = (int) $item['year'];
                $days = (int) $item['days'];

                $balance = EmployeeLeaveBalance::firstOrCreate(
                    ['employee_id' => $employee->id, 'year' => $year],
                    [
                        'allocated_days' => $employee->rank?->total_annual_entitlement ?? 0,
                        'used_days' => 0,
                        'expires_at' => Carbon::create($year + 5, 12, 31),
                    ]
                );
                $balance->increment('used_days', $days);
            }
        }

        if ($result->leaveType === LeaveType::Hajj) {
            $employee->update(['has_used_hajj_leave' => true]);
        }

        if ($result->leaveType === LeaveType::Compensatory) {
            $employee->decrement('compensatory_balance', $result->countedDays);
        }

        if ($result->leaveType === LeaveType::LongTerm) {
            $employee->increment('long_term_used_days', $result->countedDays);
        }

        if ($result->leaveType === LeaveType::Medical && $result->triggersStatusReview) {
            $employee->update([
                'needs_status_review' => true,
                'status_review_note' => 'تجاوز مجموع الإجازات المرضية من إدارة الخدمات الطبية 150 يوماً.',
            ]);
        }
    }

    /**
     * استرجاع الأرصدة المخصومة عند حذف أو إلغاء إجازة معتمدة.
     */
    public function restoreBalanceSideEffects(Leave $leave): void
    {
        if ($leave->status !== LeaveStatus::Approved) {
            return;
        }

        $employee = $leave->employee;
        if (! $employee) {
            return;
        }

        DB::transaction(function () use ($leave, $employee) {
            if ($leave->leave_type->deductsFromAnnualBalance() && ! empty($leave->deduction_breakdown)) {
                foreach ($leave->deduction_breakdown as $item) {
                    $year = (int) ($item['year'] ?? 0);
                    $days = (int) ($item['days'] ?? 0);
                    if ($year <= 0 || $days <= 0) {
                        continue;
                    }

                    $balance = EmployeeLeaveBalance::where('employee_id', $employee->id)
                        ->where('year', $year)
                        ->first();
                    if ($balance) {
                        $balance->update(['used_days' => max(0, $balance->used_days - $days)]);
                    }
                }
            }

            if ($leave->leave_type === LeaveType::Compensatory) {
                $employee->increment('compensatory_balance', (float) $leave->counted_days);
            }

            if ($leave->leave_type === LeaveType::LongTerm) {
                $employee->update([
                    'long_term_used_days' => max(0, $employee->long_term_used_days - (int) $leave->counted_days),
                ]);
            }

            if ($leave->leave_type === LeaveType::Hajj) {
                $hasOtherHajj = Leave::query()
                    ->where('employee_id', $employee->id)
                    ->where('id', '!=', $leave->id)
                    ->where('leave_type', LeaveType::Hajj)
                    ->where('status', LeaveStatus::Approved)
                    ->exists();
                if (! $hasOtherHajj) {
                    $employee->update(['has_used_hajj_leave' => false]);
                }
            }
        });
    }

    public function getAvailableAnnualBalance(Employee $employee, Carbon $asOfDate): int
    {
        return (int) $employee->leaveBalances()
            ->whereDate('expires_at', '>=', $asOfDate)
            ->get()
            ->sum(fn (EmployeeLeaveBalance $b) => max(0, $b->allocated_days - $b->used_days));
    }

    protected function buildAnnualDeductionBreakdown(Employee $employee, Carbon $asOfDate, int $daysToDeduct): array
    {
        $balances = $employee->leaveBalances()
            ->whereDate('expires_at', '>=', $asOfDate)
            ->orderBy('year')
            ->get();

        $remaining = $daysToDeduct;
        $breakdown = [];

        foreach ($balances as $balance) {
            if ($remaining <= 0) {
                break;
            }
            $avail = $balance->remaining_days;
            if ($avail <= 0) {
                continue;
            }
            $take = min($avail, $remaining);
            $breakdown[] = [
                'year' => $balance->year,
                'days' => $take,
            ];
            $remaining -= $take;
        }

        return $breakdown;
    }

    /**
     * حساب تاريخ النهاية والعودة مع استبعاد العطل الأسبوعية والرسمية (إلا للمرضية/النقاهة).
     */
    public function calculateDates(LeaveType $leaveType, Carbon $startDate, int $requestedDays): array
    {
        if ($leaveType->includesHolidaysAndWeekends()) {
            $endDate = $startDate->copy()->addDays($requestedDays - 1);
            return [
                'endDate' => $endDate,
                'returnDate' => $endDate->copy()->addDay(),
                'countedDays' => $requestedDays,
                'excludedWeekends' => 0,
                'excludedHolidays' => 0,
            ];
        }

        $cursor = $startDate->copy();
        $counted = 0;
        $excludedWeekends = 0;
        $excludedHolidays = 0;
        $lastCountedDate = $startDate->copy();

        // حد أقصى للحماية من الحلقات اللانهائية
        $safety = 0;
        while ($counted < $requestedDays && $safety < 1500) {
            $safety++;
            if ($this->isWeekend($cursor)) {
                $excludedWeekends++;
            } elseif ($this->isOfficialHoliday($cursor)) {
                $excludedHolidays++;
            } else {
                $counted++;
                $lastCountedDate = $cursor->copy();
            }
            $cursor->addDay();
        }

        return [
            'endDate' => $lastCountedDate,
            'returnDate' => $this->nextWorkingDay($lastCountedDate->copy()->addDay()),
            'countedDays' => $counted,
            'excludedWeekends' => $excludedWeekends,
            'excludedHolidays' => $excludedHolidays,
        ];
    }

    protected function calculateDatesUntil(LeaveType $leaveType, Carbon $startDate, Carbon $untilDate): array
    {
        $cursor = $startDate->copy();
        $counted = 0;
        $excludedWeekends = 0;
        $excludedHolidays = 0;

        while ($cursor->lte($untilDate)) {
            if (! $leaveType->includesHolidaysAndWeekends() && $this->isWeekend($cursor)) {
                $excludedWeekends++;
            } elseif (! $leaveType->includesHolidaysAndWeekends() && $this->isOfficialHoliday($cursor)) {
                $excludedHolidays++;
            } else {
                $counted++;
            }
            $cursor->addDay();
        }

        return [
            'countedDays' => $counted,
            'excludedWeekends' => $excludedWeekends,
            'excludedHolidays' => $excludedHolidays,
        ];
    }

    protected function isWeekend(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY], true);
    }

    protected function isOfficialHoliday(Carbon $date): bool
    {
        return OfficialHoliday::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();
    }

    protected function nextWorkingDay(Carbon $date): Carbon
    {
        $cursor = $date->copy();
        $safety = 0;
        while (($this->isWeekend($cursor) || $this->isOfficialHoliday($cursor)) && $safety < 60) {
            $cursor->addDay();
            $safety++;
        }

        return $cursor;
    }
}
