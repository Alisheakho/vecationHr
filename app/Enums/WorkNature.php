<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WorkNature: string implements HasLabel, HasColor
{
    case Administrative = 'administrative';
    case Shifts = 'shifts';
    case Guard = 'guard';
    case RemoteService = 'remote_service';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Administrative => 'إداري',
            self::Shifts => 'نوبات',
            self::Guard => 'حرس',
            self::RemoteService => 'نوبات إداري (خدمة بعيدة)',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Administrative => 'info',
            self::Shifts => 'warning',
            self::Guard => 'danger',
            self::RemoteService => 'success',
        };
    }

    /**
     * يحق للموظف تجميع الإجازات ضمن شروط المادة 20 و 21 إذا كان نوبات أو خدمة بعيدة أو حرس.
     */
    public function canAccumulateHolidayLeaves(): bool
    {
        return in_array($this, [self::Shifts, self::Guard, self::RemoteService], true);
    }
}
