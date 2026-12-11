<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OfficialHolidayResource\Pages;
use App\Models\OfficialHoliday;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OfficialHolidayResource extends Resource
{
    protected static ?string $model = OfficialHoliday::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'الإعدادات الأساسية';

    protected static ?string $modelLabel = 'عطلة رسمية';

    protected static ?string $pluralModelLabel = 'العطل الرسمية';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('اسم العطلة الرسمية')
                ->required()
                ->maxLength(255),
            Forms\Components\DatePicker::make('start_date')
                ->label('تاريخ البداية')
                ->required(),
            Forms\Components\DatePicker::make('end_date')
                ->label('تاريخ النهاية')
                ->required()
                ->afterOrEqual('start_date'),
            Forms\Components\Toggle::make('is_recurring')
                ->label('متكررة سنوياً'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('العطلة')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('start_date')->label('من')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('end_date')->label('إلى')->date('Y-m-d')->sortable(),
                Tables\Columns\IconColumn::make('is_recurring')->label('متكررة')->boolean(),
            ])
            ->defaultSort('start_date', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageOfficialHolidays::route('/'),
        ];
    }
}
