<?php

namespace App\Filament\Resources\EmployeeResource\RelationManagers;

use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LeaveBalancesRelationManager extends RelationManager
{
    protected static string $relationship = 'leaveBalances';

    protected static ?string $title = 'أرصدة الإجازات السنوية والمرحلة (حتى 5 سنوات)';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('year')
                ->label('السنة')
                ->numeric()
                ->default(now()->year)
                ->required(),
            Forms\Components\TextInput::make('allocated_days')
                ->label('الرصيد المخصص')
                ->numeric()
                ->required(),
            Forms\Components\TextInput::make('used_days')
                ->label('المستهلك')
                ->numeric()
                ->default(0)
                ->required(),
            Forms\Components\DatePicker::make('expires_at')
                ->label('تاريخ انتهاء الترحيل (بحد أقصى 5 سنوات)')
                ->default(fn () => Carbon::create(now()->year + 5, 12, 31))
                ->required(),
            Forms\Components\TextInput::make('notes')
                ->label('ملاحظات')
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('year')->label('السنة')->sortable(),
                Tables\Columns\TextColumn::make('allocated_days')->label('المخصص')->suffix(' يوم'),
                Tables\Columns\TextColumn::make('used_days')->label('المستهلك')->suffix(' يوم'),
                Tables\Columns\TextColumn::make('remaining_days')->label('المتبقي')->suffix(' يوم')->badge()->color('success'),
                Tables\Columns\TextColumn::make('expires_at')->label('صالح حتى')->date('Y-m-d'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
