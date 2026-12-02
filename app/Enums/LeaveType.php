<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeaveType: string implements HasLabel, HasColor
{
    case Annual = 'annual';
    case CommanderGrant = 'commander_grant';
    case Incentive = 'incentive';
    case Marriage = 'marriage';
    case Hajj = 'hajj';
    case MinisterExtra = 'minister_extra';
    case Medical = 'medical';
    case Compensatory = 'compensatory';
    case LongTerm = 'long_term';
    case Emergency = 'emergency';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Annual => 'إجازة سنوية (اعتيادية)',
            self::CommanderGrant => 'إجازة القائد (10 أيام)',
            self::Incentive => 'إجازة تشجيعية (72 ساعة)',
            self::Marriage => 'إجازة زواج (أسبوع)',
            self::Hajj => 'إجازة حج (30 يوماً)',
            self::MinisterExtra => 'رصيد إضافي بموافقة الوزير',
            self::Medical => 'إجازة مرضية / نقاهة (خدمات طبية)',
            self::Compensatory => 'إجازة تعويضية / مجمعة',
            self::LongTerm => 'إجازة طويلة الأمد (سقفها سنة)',
            self::Emergency => 'إجازة اضطرارية',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Annual => 'primary',
            self::CommanderGrant => 'warning',
            self::Incentive => 'success',
            self::Marriage => 'info',
            self::Hajj => 'success',
            self::MinisterExtra => 'warning',
            self::Medical => 'danger',
            self::Compensatory => 'info',
            self::LongTerm => 'gray',
            self::Emergency => 'danger',
        };
    }

    /**
     * هل تحسب العطل الأسبوعية والرسمية ضمن أيام هذه الإجازة؟
     * الإجازة المرضية أو النقاهة تحسب فيها أيام العطل، أما البقية فلا تحسب.
     */
    public function includesHolidaysAndWeekends(): bool
    {
        return $this === self::Medical;
    }

    /**
     * هل تخصم هذه الإجازة من الرصيد السنوي؟
     */
    public function deductsFromAnnualBalance(): bool
    {
        return in_array($this, [self::Annual, self::Emergency], true);
    }
}
