<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\WorkNature;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    protected $attributes = [
        'is_active' => true,
        'compensatory_balance' => 0,
        'has_used_hajj_leave' => false,
        'long_term_used_days' => 0,
        'needs_status_review' => false,
    ];

    protected $fillable = [
        'self_number',
        'name',
        'residence',
        'branch_id',
        'rank_id',
        'job_title',
        'work_nature',
        'hire_date',
        'phone',
        'compensatory_balance',
        'has_used_hajj_leave',
        'long_term_used_days',
        'needs_status_review',
        'status_review_note',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'work_nature' => WorkNature::class,
            'hire_date' => 'date',
            'compensatory_balance' => 'decimal:2',
            'has_used_hajj_leave' => 'boolean',
            'long_term_used_days' => 'integer',
            'needs_status_review' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(EmployeeLeaveBalance::class)->orderBy('year');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class)->orderByDesc('start_date');
    }

    public function latestLeave(): HasOne
    {
        return $this->hasOne(Leave::class)
            ->where('status', LeaveStatus::Approved)
            ->latestOfMany('start_date');
    }

    public function holidayWorkLogs(): HasMany
    {
        return $this->hasMany(HolidayWorkLog::class)->orderByDesc('work_date');
    }

    /**
     * الرصيد السنوي المتبقي الصالح (الرصيد الحالي + المرحل بحد أقصى 5 سنوات).
     */
    public function getAvailableAnnualBalanceAttribute(): int
    {
        $today = Carbon::today();

        if ($this->relationLoaded('leaveBalances')) {
            return (int) $this->leaveBalances
                ->filter(fn (EmployeeLeaveBalance $b) => $b->expires_at && $b->expires_at->copy()->startOfDay()->gte($today))
                ->sum(fn (EmployeeLeaveBalance $b) => max(0, $b->allocated_days - $b->used_days));
        }

        return (int) $this->leaveBalances()
            ->whereDate('expires_at', '>=', $today)
            ->get()
            ->sum(fn (EmployeeLeaveBalance $b) => max(0, $b->allocated_days - $b->used_days));
    }

    /**
     * عدد الإجازات المأخوذة (المعتمدة).
     */
    public function getTakenLeavesCountAttribute(): int
    {
        if (array_key_exists('approved_leaves_count', $this->attributes)) {
            return (int) $this->attributes['approved_leaves_count'];
        }

        if ($this->relationLoaded('leaves')) {
            return $this->leaves
                ->where('status', LeaveStatus::Approved)
                ->count();
        }

        return $this->leaves()
            ->where('status', LeaveStatus::Approved)
            ->count();
    }

    /**
     * مجموع أيام الإجازات المأخوذة (المعتمدة).
     */
    public function getTakenLeavesDaysAttribute(): int
    {
        return (int) $this->leaves()
            ->where('status', LeaveStatus::Approved)
            ->sum('counted_days');
    }

    /**
     * مجموع أيام الإجازات المرضية من الخدمات الطبية.
     */
    public function getTotalMedicalDaysAttribute(): int
    {
        return (int) $this->leaves()
            ->where('status', LeaveStatus::Approved)
            ->where('leave_type', LeaveType::Medical)
            ->sum('counted_days');
    }
}
