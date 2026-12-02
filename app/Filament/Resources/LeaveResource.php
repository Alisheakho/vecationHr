<?php

namespace App\Filament\Resources;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\YearEndAction;
use App\Filament\Resources\LeaveResource\Pages;
use App\Models\Employee;
use App\Models\Leave;
use App\Services\ExcelExportService;
use App\Services\LeaveRulesEngine;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LeaveResource extends Resource
{
    protected static ?string $model = Leave::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'إدارة الإجازات';

    protected static ?string $modelLabel = 'إجازة';

    protected static ?string $pluralModelLabel = 'سجل الإجازات';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['employee']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('بيانات طلب الإجازة')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('employee_id')
                        ->label('الموظف (بالاسم أو الرقم الذاتي)')
                        ->relationship('employee', 'name', modifyQueryUsing: fn (Builder $query) => $query->with('leaveBalances'))
                        ->getOptionLabelFromRecordUsing(fn (Employee $record) => "{$record->name} - الرقم الذاتي: {$record->self_number} (المتبقي: {$record->available_annual_balance} يوم)")
                        ->searchable(['name', 'self_number'])
                        ->preload()
                        ->live()
                        ->helperText(function (Forms\Get $get): ?string {
                            $empId = $get('employee_id');
                            if (! $empId) {
                                return null;
                            }
                            $emp = Employee::with('leaveBalances')->find($empId);
                            if (! $emp) {
                                return null;
                            }

                            return "الرصيد السنوي المتاح: {$emp->available_annual_balance} يوم | الرصيد التعويضي: {$emp->compensatory_balance} يوم";
                        })
                        ->required(),
                    Forms\Components\Select::make('leave_type')
                        ->label('نوع الإجازة')
                        ->options(LeaveType::class)
                        ->live()
                        ->required(),
                    Forms\Components\DatePicker::make('start_date')
                        ->label('تاريخ بداية الإجازة')
                        ->default(now())
                        ->required(),
                    Forms\Components\TextInput::make('requested_days')
                        ->label('عدد الأيام المطلوبة')
                        ->numeric()
                        ->minValue(1)
                        ->required(),
                    Forms\Components\TextInput::make('rest_location')
                        ->label('مكان الاستراحة (لسهولة الاستدعاء)')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
            Forms\Components\Section::make('الموافقات والخيارات الخاصة')
                ->columns(2)
                ->schema([
                    Forms\Components\Toggle::make('commander_approved')
                        ->label('موافقة القائد')
                        ->visible(fn (Forms\Get $get) => $get('leave_type') === LeaveType::CommanderGrant->value),
                    Forms\Components\Toggle::make('minister_approved')
                        ->label('موافقة الوزير')
                        ->visible(fn (Forms\Get $get) => in_array($get('leave_type'), [
                            LeaveType::MinisterExtra->value,
                            LeaveType::LongTerm->value,
                        ], true)),
                    Forms\Components\Select::make('wife_number')
                        ->label('رقم الزوجة (لإجازة الزواج)')
                        ->options([
                            1 => 'الزوجة الأولى',
                            2 => 'الزوجة الثانية',
                            3 => 'الزوجة الثالثة',
                            4 => 'الزوجة الرابعة',
                        ])
                        ->visible(fn (Forms\Get $get) => $get('leave_type') === LeaveType::Marriage->value),
                    Forms\Components\TextInput::make('medical_committee_ref')
                        ->label('مرجع إدارة الخدمات الطبية')
                        ->visible(fn (Forms\Get $get) => $get('leave_type') === LeaveType::Medical->value),
                    Forms\Components\Select::make('year_end_action')
                        ->label('إجراء تداخل نهاية السنة (إن وجد)')
                        ->options(YearEndAction::class)
                        ->nullable(),
                    Forms\Components\Textarea::make('notes')
                        ->label('ملاحظات')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.self_number')
                    ->label('الرقم الذاتي')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employee.name')
                    ->label('الموظف')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('leave_type')
                    ->label('نوع الإجازة')
                    ->badge(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('تاريخ البداية')
                    ->date('Y-m-d')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('تاريخ النهاية')
                    ->date('Y-m-d')
                    ->sortable(),
                Tables\Columns\TextColumn::make('return_date')
                    ->label('تاريخ الالتحاق')
                    ->date('Y-m-d')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('counted_days')
                    ->label('الأيام المحتسبة')
                    ->suffix(' يوم')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('rest_location')
                    ->label('مكان الاستراحة')
                    ->limit(25),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
            ])
            ->defaultSort('start_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('leave_type')
                    ->label('نوع الإجازة')
                    ->options(LeaveType::class),
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(LeaveStatus::class),
            ])
            ->headerActions([
                Tables\Actions\Action::make('exportExcel')
                    ->label('تصدير Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn () => auth()->user()?->can('export_reports') || auth()->user()?->hasRole('أدمن الموارد'))
                    ->action(fn () => app(ExcelExportService::class)->exportLeaves(
                        Leave::with(['employee.branch', 'employee.rank'])->latest('start_date')->get()
                    )),
                Tables\Actions\Action::make('printLeaves')
                    ->label('طباعة السجل')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn () => route('print.leaves'), shouldOpenInNewTab: true),
            ])
            ->actions([
                Tables\Actions\Action::make('printOrder')
                    ->label('أمر إجازة')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Leave $record) => route('print.leave-order', $record), shouldOpenInNewTab: true),
                Tables\Actions\DeleteAction::make()
                    ->before(fn (Leave $record) => app(LeaveRulesEngine::class)->restoreBalanceSideEffects($record)),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulkExport')
                    ->label('تصدير المحدد Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Collection $records) => app(ExcelExportService::class)->exportLeaves(
                        $records->load(['employee.branch', 'employee.rank'])
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeaves::route('/'),
            'create' => Pages\CreateLeave::route('/create'),
        ];
    }
}
