<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\YearEndAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'return_date',
        'requested_days',
        'counted_days',
        'rest_location',
        'status',
        'minister_approved',
        'commander_approved',
        'medical_committee_ref',
        'wife_number',
        'year_end_action',
        'deduction_breakdown',
        'notes',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'leave_type' => LeaveType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'return_date' => 'date',
            'requested_days' => 'integer',
            'counted_days' => 'integer',
            'status' => LeaveStatus::class,
            'minister_approved' => 'boolean',
            'commander_approved' => 'boolean',
            'wife_number' => 'integer',
            'year_end_action' => YearEndAction::class,
            'deduction_breakdown' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
