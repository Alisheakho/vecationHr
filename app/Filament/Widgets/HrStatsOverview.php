<?php

namespace App\Filament\Widgets;

use App\Enums\LeaveStatus;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Leave;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HrStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $today = now()->toDateString();

        return [
            Stat::make('إجمالي الموظفين النشطين', Employee::where('is_active', true)->count())
                ->icon('heroicon-o-users')
                ->color('primary'),
            Stat::make('في إجازة اليوم', Leave::where('status', LeaveStatus::Approved)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->count())
                ->icon('heroicon-o-calendar')
                ->color('info'),
            Stat::make('محالون لدراسة الوضع (>150 مرضي)', Employee::where('needs_status_review', true)->count())
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),
            Stat::make('عدد الفروع', Branch::count())
                ->icon('heroicon-o-building-office-2')
                ->color('success'),
        ];
    }
}
