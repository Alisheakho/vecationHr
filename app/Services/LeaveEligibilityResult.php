<?php

namespace App\Services;

use App\Enums\LeaveType;
use App\Enums\YearEndAction;
use Carbon\Carbon;

class LeaveEligibilityResult
{
    public function __construct(
        public readonly bool $eligible,
        public readonly LeaveType $leaveType,
        public readonly Carbon $startDate,
        public readonly Carbon $endDate,
        public readonly Carbon $returnDate,
        public readonly int $requestedDays,
        public readonly int $countedDays,
        public readonly int $excludedWeekendDays,
        public readonly int $excludedHolidayDays,
        public readonly bool $crossesYearEnd,
        public readonly ?YearEndAction $yearEndAction,
        public readonly array $rejectionReasons = [],
        public readonly array $warnings = [],
        public readonly array $deductionBreakdown = [],
        public readonly bool $triggersStatusReview = false,
    ) {}
}
