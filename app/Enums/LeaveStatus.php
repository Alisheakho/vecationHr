<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeaveStatus: string implements HasLabel, HasColor
{
    case Approved = 'approved';
    case Pending = 'pending';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Approved => 'معتمدة',
            self::Pending => 'قيد المراجعة',
            self::Rejected => 'مرفوضة',
            self::Cancelled => 'ملغاة / مقطوعة',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Approved => 'success',
            self::Pending => 'warning',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }
}
