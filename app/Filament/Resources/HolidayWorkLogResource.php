<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HolidayWorkLogResource\Pages;
use App\Models\Employee;
use App\Models\HolidayWorkLog;
use App\Services\BalanceManagerService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HolidayWorkLogResource extends Resource
{
    protected static ?string $model = HolidayWorkLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'إدارة الإجازات';

    protected static ?string $modelLabel = 'سجل دوام عطلة';

    protected static ?string $pluralModelLabel = 'دوام العطل وتجميع الإجازات';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('employee_id')
                ->label('الموظف')
                ->relationship('employee', 'name')
                ->getOptionLabelFromRecordUsing(fn (Employee $record) => "{$record->name} ({$record->self_number}) - {$record->work_nature->getLabel()}")
                ->searchable(['name', 'self_number'])
                ->preload()
                ->required(),
            Forms\Components\DatePicker::make('work_date')
                ->label('تاريخ الدوام')
                ->required(),
            Forms\Components\Select::make('official_holiday_id')
                ->label('العطلة الرسمية (اختياري)')
                ->relationship('officialHoliday', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\TextInput::make('days_earned')
                ->label('الأيام التعويضية المكتسبة')
                ->numeric()
                ->default(1)
                ->minValue(0.5)
                ->step(0.5)
                ->required(),
            Forms\Components\TextInput::make('reason')
                ->label('السبب / طبيعة العمل (المادة 20 و 21)')
                ->placeholder('دوام عطلة رسمية / نوبات / حرس / خدمة بعيدة')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.self_number')->label('الرقم الذاتي')->searchable(),
                Tables\Columns\TextColumn::make('employee.name')->label('الموظف')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('employee.work_nature')->label('طبيعة الدوام')->badge(),
                Tables\Columns\TextColumn::make('work_date')->label('تاريخ الدوام')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('officialHoliday.name')->label('العطلة')->default('-'),
                Tables\Columns\TextColumn::make('days_earned')->label('أيام مكتسبة')->suffix(' يوم'),
                Tables\Columns\TextColumn::make('reason')->label('السبب')->limit(35),
            ])
            ->defaultSort('work_date', 'desc')
            ->actions([
                Tables\Actions\DeleteAction::make()
                    ->before(function (HolidayWorkLog $record) {
                        $record->employee?->decrement('compensatory_balance', (float) $record->days_earned);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageHolidayWorkLogs::route('/'),
        ];
    }
}
