<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HolidayWorkLog extends Model
{
    protected $fillable = [
        'employee_id',
        'work_date',
        'official_holiday_id',
        'days_earned',
        'reason',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'days_earned' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function officialHoliday(): BelongsTo
    {
        return $this->belongsTo(OfficialHoliday::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
