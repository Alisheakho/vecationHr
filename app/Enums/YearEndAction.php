<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum YearEndAction: string implements HasLabel
{
    case Truncate = 'truncate';
    case Rejoin = 'rejoin';
    case DeductNextYear = 'deduct_next_year';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Truncate => 'قطع الإجازة بنهاية السنة',
            self::Rejoin => 'الالتحاق بالدوام',
            self::DeductNextYear => 'خصم الأيام الزائدة من العام الجديد',
        };
    }
}
