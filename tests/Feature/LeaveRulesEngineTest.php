<?php

namespace Tests\Feature;

use App\Enums\LeaveType;
use App\Enums\RankCategory;
use App\Enums\WorkNature;
use App\Enums\YearEndAction;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\OfficialHoliday;
use App\Models\Rank;
use App\Services\LeaveRulesEngine;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRulesEngineTest extends TestCase
{
    use RefreshDatabase;

    private LeaveRulesEngine $engine;

    private Branch $branch;

    private Rank $officerRank;

    private Rank $soldierRank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = app(LeaveRulesEngine::class);
        $this->branch = Branch::create(['name' => 'فرع الاختبار', 'code' => 'TST']);
        $this->officerRank = Rank::create([
            'name' => 'ضابط',
            'category' => RankCategory::Officer,
            'annual_leave_days' => 30,
            'extra_days' => 0,
        ]);
        $this->soldierRank = Rank::create([
            'name' => 'فرد',
            'category' => RankCategory::NonOfficer,
            'annual_leave_days' => 20,
            'extra_days' => 0,
        ]);
    }

    private function makeEmployee(Rank $rank, string $selfNumber = '5001'): Employee
    {
        return Employee::create([
            'self_number' => $selfNumber,
            'name' => 'موظف اختبار',
            'residence' => 'دمشق',
            'branch_id' => $this->branch->id,
            'rank_id' => $rank->id,
            'job_title' => 'إداري',
            'work_nature' => WorkNature::Administrative,
        ]);
    }

    public function test_rest_location_is_required(): void
    {
        $emp = $this->makeEmployee($this->officerRank);
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 30,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);

        $res = $this->engine->evaluate($emp, LeaveType::Annual, Carbon::parse('2026-05-03'), 3, '');
        $this->assertFalse($res->eligible);
        $this->assertNotEmpty($res->rejectionReasons);
    }

    public function test_weekends_and_official_holidays_excluded_for_annual_but_included_for_medical(): void
    {
        $emp = $this->makeEmployee($this->officerRank);
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 30,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);
        OfficialHoliday::create([
            'name' => 'عطلة رسمية',
            'start_date' => '2026-05-05',
            'end_date' => '2026-05-05',
        ]);

        // 2026-05-03 is Sunday, 5 days requested -> Sun(3), Mon(4), Tue(5 is holiday->skip), Wed(6), Thu(7), Fri(8->weekend), Sat(9->weekend), Sun(10)
        $annualRes = $this->engine->evaluate($emp, LeaveType::Annual, Carbon::parse('2026-05-03'), 5, 'دمشق');
        $this->assertTrue($annualRes->eligible);
        $this->assertSame(5, $annualRes->countedDays);
        $this->assertSame(1, $annualRes->excludedHolidayDays);
        $this->assertSame(2, $annualRes->excludedWeekendDays);
        $this->assertSame('2026-05-10', $annualRes->endDate->toDateString());

        $medRes = $this->engine->evaluate($emp, LeaveType::Medical, Carbon::parse('2026-05-03'), 5, 'دمشق');
        $this->assertTrue($medRes->eligible);
        $this->assertSame(5, $medRes->countedDays);
        $this->assertSame(0, $medRes->excludedHolidayDays);
        $this->assertSame(0, $medRes->excludedWeekendDays);
        $this->assertSame('2026-05-07', $medRes->endDate->toDateString());
    }

    public function test_carry_over_expires_after_five_years_and_deducts_fifo(): void
    {
        $emp = $this->makeEmployee($this->officerRank);
        // Expired (2020 expires 2025-12-31)
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2020,
            'allocated_days' => 10,
            'used_days' => 0,
            'expires_at' => Carbon::create(2025, 12, 31),
        ]);
        // Valid carry-over (2023 expires 2028-12-31)
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2023,
            'allocated_days' => 5,
            'used_days' => 0,
            'expires_at' => Carbon::create(2028, 12, 31),
        ]);
        // Current (2026)
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 30,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);

        $this->assertSame(35, $this->engine->getAvailableAnnualBalance($emp, Carbon::parse('2026-06-01')));

        $leave = $this->engine->grant($emp, LeaveType::Annual, Carbon::parse('2026-06-01'), 7, 'دمشق');
        $this->assertCount(2, $leave->deduction_breakdown);
        $this->assertSame(2023, $leave->deduction_breakdown[0]['year']);
        $this->assertSame(5, $leave->deduction_breakdown[0]['days']);
        $this->assertSame(2026, $leave->deduction_breakdown[1]['year']);
        $this->assertSame(2, $leave->deduction_breakdown[1]['days']);
    }

    public function test_commander_and_minister_extra_require_exhausted_annual_balance(): void
    {
        $emp = $this->makeEmployee($this->officerRank);
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 5,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);

        // Still has 5 days -> CommanderGrant rejected
        $res1 = $this->engine->evaluate($emp, LeaveType::CommanderGrant, Carbon::parse('2026-06-01'), 5, 'دمشق', commanderApproved: true);
        $this->assertFalse($res1->eligible);

        // Exhaust annual balance
        $emp->leaveBalances()->update(['used_days' => 5]);

        $res2 = $this->engine->evaluate($emp, LeaveType::CommanderGrant, Carbon::parse('2026-06-01'), 10, 'دمشق', commanderApproved: true);
        $this->assertTrue($res2->eligible);

        // Minister extra: officer cap = 30, non-officer cap = 15
        $res3 = $this->engine->evaluate($emp, LeaveType::MinisterExtra, Carbon::parse('2026-07-01'), 30, 'دمشق', ministerApproved: true);
        $this->assertTrue($res3->eligible);

        $soldier = $this->makeEmployee($this->soldierRank, '5002');
        $res4 = $this->engine->evaluate($soldier, LeaveType::MinisterExtra, Carbon::parse('2026-07-01'), 20, 'دمشق', ministerApproved: true);
        $this->assertFalse($res4->eligible);
    }

    public function test_incentive_marriage_hajj_long_term_and_medical_150_rules(): void
    {
        $emp = $this->makeEmployee($this->officerRank);

        // Incentive: 3 days (72h), max 2/year
        $this->engine->grant($emp, LeaveType::Incentive, Carbon::parse('2026-01-04'), 3, 'دمشق');
        $this->engine->grant($emp, LeaveType::Incentive, Carbon::parse('2026-02-01'), 3, 'دمشق');
        $thirdIncentive = $this->engine->evaluate($emp, LeaveType::Incentive, Carbon::parse('2026-03-01'), 3, 'دمشق');
        $this->assertFalse($thirdIncentive->eligible);

        // Marriage: 7 days per wife
        $this->engine->grant($emp, LeaveType::Marriage, Carbon::parse('2026-04-05'), 7, 'دمشق', wifeNumber: 1);
        $dupWife = $this->engine->evaluate($emp, LeaveType::Marriage, Carbon::parse('2026-05-03'), 7, 'دمشق', wifeNumber: 1);
        $this->assertFalse($dupWife->eligible);
        $secondWife = $this->engine->evaluate($emp, LeaveType::Marriage, Carbon::parse('2026-05-03'), 7, 'دمشق', wifeNumber: 2);
        $this->assertTrue($secondWife->eligible);

        // Hajj: 30 days once per career
        $this->engine->grant($emp, LeaveType::Hajj, Carbon::parse('2026-06-01'), 30, 'مكة');
        $secondHajj = $this->engine->evaluate($emp->fresh(), LeaveType::Hajj, Carbon::parse('2027-06-01'), 30, 'مكة');
        $this->assertFalse($secondHajj->eligible);

        // Medical > 150 days triggers status review, and Emergency does not conflict with Medical (when balance is available)
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 10,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);
        $this->engine->grant($emp, LeaveType::Medical, Carbon::parse('2026-08-01'), 155, 'دمشق', medicalCommitteeRef: 'MED-1');
        $this->assertTrue($emp->fresh()->needs_status_review);

        $emergencyDuringMed = $this->engine->evaluate($emp->fresh(), LeaveType::Emergency, Carbon::parse('2026-08-10'), 3, 'دمشق');
        $this->assertTrue($emergencyDuringMed->eligible);

        // Long term: 365 days career cap
        $longTerm = $this->engine->evaluate($emp->fresh(), LeaveType::LongTerm, Carbon::parse('2027-01-03'), 366, 'دمشق', ministerApproved: true);
        $this->assertFalse($longTerm->eligible);
    }

    public function test_year_end_crossing_requires_action_and_supports_truncate(): void
    {
        $emp = $this->makeEmployee($this->officerRank);
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 30,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);

        $noAction = $this->engine->evaluate($emp, LeaveType::Annual, Carbon::parse('2026-12-28'), 10, 'دمشق');
        $this->assertFalse($noAction->eligible);

        $truncated = $this->engine->evaluate($emp, LeaveType::Annual, Carbon::parse('2026-12-28'), 10, 'دمشق', yearEndAction: YearEndAction::Truncate);
        $this->assertTrue($truncated->eligible);
        $this->assertSame('2026-12-31', $truncated->endDate->toDateString());
    }

    public function test_emergency_leave_requires_and_deducts_from_annual_balance_and_restores_on_delete(): void
    {
        $emp = $this->makeEmployee($this->soldierRank, '5099');
        EmployeeLeaveBalance::create([
            'employee_id' => $emp->id,
            'year' => 2026,
            'allocated_days' => 20,
            'used_days' => 0,
            'expires_at' => Carbon::create(2031, 12, 31),
        ]);

        // Requesting more than available balance (25 > 20) must be rejected
        $tooLong = $this->engine->evaluate($emp, LeaveType::Emergency, Carbon::parse('2026-06-01'), 25, 'دمشق');
        $this->assertFalse($tooLong->eligible);
        $this->assertNotEmpty($tooLong->rejectionReasons);

        // Requesting within balance (5 <= 20) succeeds and deducts 5 days
        $leave = $this->engine->grant($emp, LeaveType::Emergency, Carbon::parse('2026-06-01'), 5, 'دمشق');
        $this->assertSame(15, $this->engine->getAvailableAnnualBalance($emp->fresh(), Carbon::parse('2026-06-01')));
        $this->assertSame(15, $emp->fresh()->available_annual_balance);

        // Requesting remaining 16 (> 15) must be rejected
        $exceedsRemaining = $this->engine->evaluate($emp->fresh(), LeaveType::Emergency, Carbon::parse('2026-07-01'), 16, 'دمشق');
        $this->assertFalse($exceedsRemaining->eligible);

        // Restoring balance when leave is deleted returns available balance to 20
        $this->engine->restoreBalanceSideEffects($leave);
        $this->assertSame(20, $emp->fresh()->available_annual_balance);
    }
}
