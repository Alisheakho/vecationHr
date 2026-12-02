<?php

namespace App\Filament\Resources;

use App\Enums\LeaveStatus;
use App\Enums\WorkNature;
use App\Filament\Resources\EmployeeResource\Pages;
use App\Filament\Resources\EmployeeResource\RelationManagers;
use App\Models\Employee;
use App\Services\BalanceManagerService;
use App\Services\ExcelExportService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'شؤون الموظفين';

    protected static ?string $modelLabel = 'موظف';

    protected static ?string $pluralModelLabel = 'الموظفون';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['branch', 'rank', 'latestLeave', 'leaveBalances'])
            ->withCount([
                'leaves as approved_leaves_count' => fn (Builder $query) => $query->where('status', LeaveStatus::Approved),
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('البيانات الأساسية والوظيفية')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('self_number')
                        ->label('الرقم الذاتي')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(50),
                    Forms\Components\TextInput::make('name')
                        ->label('الاسم الكامل')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('residence')
                        ->label('مكان الإقامة')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Select::make('branch_id')
                        ->label('الفرع التابع له')
                        ->relationship('branch', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('rank_id')
                        ->label('الرتبة / الفئة')
                        ->relationship('rank', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\TextInput::make('job_title')
                        ->label('المسمى الوظيفي')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Select::make('work_nature')
                        ->label('طبيعة الدوام')
                        ->options(WorkNature::class)
                        ->required(),
                    Forms\Components\DatePicker::make('hire_date')
                        ->label('تاريخ المباشرة'),
                    Forms\Components\TextInput::make('phone')
                        ->label('رقم الهاتف (للاستدعاء)')
                        ->tel()
                        ->maxLength(30),
                ]),
            Forms\Components\Section::make('الأرصدة الخاصة وحالة الخدمة')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('compensatory_balance')
                        ->label('رصيد الأيام التعويضية / المجمعة')
                        ->numeric()
                        ->default(0)
                        ->step(0.5),
                    Forms\Components\TextInput::make('long_term_used_days')
                        ->label('المستهلك من الإجازة طويلة الأمد (من 365)')
                        ->numeric()
                        ->default(0),
                    Forms\Components\Toggle::make('has_used_hajj_leave')
                        ->label('استفاد من إجازة الحج (30 يوم)')
                        ->inline(false),
                    Forms\Components\Toggle::make('is_active')
                        ->label('نشط في الخدمة')
                        ->default(true)
                        ->inline(false),
                    Forms\Components\Toggle::make('needs_status_review')
                        ->label('محال لدراسة وضعه (>150 يوم مرضي)')
                        ->inline(false),
                    Forms\Components\Textarea::make('status_review_note')
                        ->label('ملاحظة دراسة الوضع')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('self_number')
                    ->label('الرقم الذاتي')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('rank.name')
                    ->label('الرتبة')
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('الفرع')
                    ->sortable(),
                Tables\Columns\TextColumn::make('job_title')
                    ->label('المسمى الوظيفي')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('work_nature')
                    ->label('طبيعة الدوام')
                    ->badge(),
                Tables\Columns\TextColumn::make('residence')
                    ->label('مكان الإقامة')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('available_annual_balance')
                    ->label('الرصيد المتبقي')
                    ->suffix(' يوم')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('compensatory_balance')
                    ->label('تعويضي')
                    ->suffix(' يوم')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('taken_leaves_count')
                    ->label('عدد الإجازات')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('latestLeave.start_date')
                    ->label('بداية آخر إجازة')
                    ->date('Y-m-d')
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('latestLeave.end_date')
                    ->label('نهاية آخر إجازة')
                    ->date('Y-m-d')
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('needs_status_review')
                    ->label('دراسة وضع')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label('الفرع')
                    ->relationship('branch', 'name'),
                Tables\Filters\SelectFilter::make('rank_id')
                    ->label('الرتبة')
                    ->relationship('rank', 'name'),
                Tables\Filters\SelectFilter::make('work_nature')
                    ->label('طبيعة الدوام')
                    ->options(WorkNature::class),
                Tables\Filters\TernaryFilter::make('needs_status_review')
                    ->label('محال لدراسة وضعه'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('initializeBalances')
                    ->label('وضع / تحديث الرصيد لكل الموظفين')
                    ->icon('heroicon-o-calculator')
                    ->color('warning')
                    ->visible(fn () => auth()->user()?->can('manage_balances') || auth()->user()?->hasRole('أدمن الموارد'))
                    ->form([
                        Forms\Components\TextInput::make('year')
                            ->label('السنة')
                            ->numeric()
                            ->default(now()->year)
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $count = app(BalanceManagerService::class)->initializeOrUpdateAllEmployees((int) $data['year']);
                        Notification::make()
                            ->title("تم وضع/تحديث الرصيد السنوي لـ {$count} موظف للسنة {$data['year']}")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('exportExcel')
                    ->label('تصدير Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn () => auth()->user()?->can('export_reports') || auth()->user()?->hasRole('أدمن الموارد'))
                    ->action(function () {
                        $employees = Employee::with(['rank', 'branch', 'latestLeave', 'leaveBalances', 'leaves'])->get();
                        return app(ExcelExportService::class)->exportEmployees($employees);
                    }),
                Tables\Actions\Action::make('printEmployees')
                    ->label('طباعة')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn () => route('print.employees'), shouldOpenInNewTab: true),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulkSetBalance')
                    ->label('تحديث الرصيد للمحددين')
                    ->icon('heroicon-o-calculator')
                    ->visible(fn () => auth()->user()?->can('manage_balances') || auth()->user()?->hasRole('أدمن الموارد'))
                    ->form([
                        Forms\Components\TextInput::make('year')
                            ->label('السنة')
                            ->numeric()
                            ->default(now()->year)
                            ->required(),
                        Forms\Components\TextInput::make('custom_days')
                            ->label('عدد الأيام (اتركه فارغاً للاعتماد على الرتبة)')
                            ->numeric()
                            ->nullable(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $service = app(BalanceManagerService::class);
                        $custom = isset($data['custom_days']) && $data['custom_days'] !== '' ? (int) $data['custom_days'] : null;
                        foreach ($records as $employee) {
                            $service->setEmployeeYearBalance($employee, (int) $data['year'], $custom);
                        }
                        Notification::make()
                            ->title('تم تحديث أرصدة الموظفين المحددين بنجاح')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\BulkAction::make('bulkExport')
                    ->label('تصدير المحددين Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Collection $records) => app(ExcelExportService::class)->exportEmployees(
                        $records->load(['rank', 'branch', 'latestLeave', 'leaveBalances', 'leaves'])
                    )),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LeaveBalancesRelationManager::class,
            RelationManagers\LeavesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'view' => Pages\ViewEmployee::route('/{record}'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
