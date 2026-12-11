<?php

namespace App\Models;

use App\Enums\RankCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rank extends Model
{
    protected $fillable = [
        'name',
        'category',
        'annual_leave_days',
        'extra_days',
    ];

    protected function casts(): array
    {
        return [
            'category' => RankCategory::class,
            'annual_leave_days' => 'integer',
            'extra_days' => 'integer',
        ];
    }

    public function getTotalAnnualEntitlementAttribute(): int
    {
        return $this->annual_leave_days + $this->extra_days;
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
