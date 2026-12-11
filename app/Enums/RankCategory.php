<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RankCategory: string implements HasLabel
{
    case Officer = 'officer';
    case NonOfficer = 'non_officer';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Officer => 'ضابط (رصيد إضافي 30 يوماً بموافقة الوزير)',
            self::NonOfficer => 'غير ضابط / صف ضابط / فرد / موظف (رصيد إضافي 15 يوماً)',
        };
    }

    public function ministerExtraCap(): int
    {
        return match ($this) {
            self::Officer => 30,
            self::NonOfficer => 15,
        };
    }
}
