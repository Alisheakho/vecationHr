<?php

namespace App\Filament\Resources\HolidayWorkLogResource\Pages;

use App\Filament\Resources\HolidayWorkLogResource;
use App\Models\HolidayWorkLog;
use App\Services\BalanceManagerService;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageHolidayWorkLogs extends ManageRecords
{
    protected static string $resource = HolidayWorkLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->mutateFormDataUsing(function (array $data): array {
                    $data['approved_by'] = auth()->id();
                    return $data;
                })
                ->after(function (HolidayWorkLog $record) {
                    app(BalanceManagerService::class)->addCompensatoryDays($record->employee, (float) $record->days_earned);
                }),
        ];
    }
}
