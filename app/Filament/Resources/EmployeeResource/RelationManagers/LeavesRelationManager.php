<?php

namespace App\Filament\Resources\EmployeeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LeavesRelationManager extends RelationManager
{
    protected static string $relationship = 'leaves';

    protected static ?string $title = 'سجل الإجازات المأخوذة';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('leave_type')->label('نوع الإجازة')->badge(),
                Tables\Columns\TextColumn::make('start_date')->label('البداية')->date('Y-m-d'),
                Tables\Columns\TextColumn::make('end_date')->label('النهاية')->date('Y-m-d'),
                Tables\Columns\TextColumn::make('counted_days')->label('الأيام المحتسبة')->suffix(' يوم'),
                Tables\Columns\TextColumn::make('rest_location')->label('مكان الاستراحة'),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
            ])
            ->actions([
                Tables\Actions\Action::make('printOrder')
                    ->label('طباعة أمر إجازة')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('print.leave-order', $record), shouldOpenInNewTab: true),
            ]);
    }
}
