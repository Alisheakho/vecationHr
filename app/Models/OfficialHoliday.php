<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfficialHoliday extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_recurring',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_recurring' => 'boolean',
        ];
    }
}
