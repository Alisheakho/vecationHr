<?php

namespace App\Filament\Resources;

use App\Enums\RankCategory;
use App\Filament\Resources\RankResource\Pages;
use App\Models\Rank;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RankResource extends Resource
{
    protected static ?string $model = Rank::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'الإعدادات الأساسية';

    protected static ?string $modelLabel = 'رتبة';

    protected static ?string $pluralModelLabel = 'الرتب ومدد الإجازة';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('اسم الرتبة / الفئة')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('category')
                ->label('التصنيف (لمكافأة الوزير)')
                ->options(RankCategory::class)
                ->required(),
            Forms\Components\Select::make('annual_leave_days')
                ->label('مدة الإجازة السنوية الأساسية')
                ->options([
                    45 => '45 يوماً',
                    30 => '30 يوماً',
                    20 => '20 يوماً',
                ])
                ->required(),
            Forms\Components\TextInput::make('extra_days')
                ->label('إضافة وقت حسب نوع الرتبة (أيام إضافية)')
                ->numeric()
                ->default(0)
                ->minValue(0)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الرتبة')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category')->label('التصنيف')->badge(),
                Tables\Columns\TextColumn::make('annual_leave_days')->label('الرصيد الأساسي')->suffix(' يوم'),
                Tables\Columns\TextColumn::make('extra_days')->label('إضافة وقت')->suffix(' يوم'),
                Tables\Columns\TextColumn::make('total_annual_entitlement')->label('الإجمالي السنوي')->suffix(' يوم')->weight('bold'),
                Tables\Columns\TextColumn::make('employees_count')->counts('employees')->label('عدد الموظفين'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRanks::route('/'),
        ];
    }
}
