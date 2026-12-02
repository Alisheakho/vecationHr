<?php

namespace App\Filament\Pages;

use App\Enums\LeaveType;
use App\Enums\YearEndAction;
use App\Models\Employee;
use App\Services\LeaveRulesEngine;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class LeaveEligibilityTester extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'إدارة الإجازات';

    protected static ?string $title = 'اختبار إمكانية منح إجازة';

    protected static ?string $navigationLabel = 'اختبار منح إجازة';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.leave-eligibility-tester';

    public ?array $data = [];

    public ?array $evaluationResult = null;

    public ?array $employeeSummary = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user?->hasRole('أدمن الموارد') || $user?->can('test_leave_eligibility') || $user?->can('create_leaves');
    }

    public function mount(): void
    {
        $this->form->fill([
            'leave_type' => LeaveType::Annual->value,
            'start_date' => now()->toDateString(),
            'requested_days' => 5,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الاختبار')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('self_number')
                            ->label('الرقم الذاتي للموظف')
                            ->placeholder('مثال: 1001')
                            ->required(),
                        Forms\Components\Select::make('leave_type')
                            ->label('نوع الإجازة')
                            ->options(LeaveType::class)
                            ->live()
                            ->required(),
                        Forms\Components\TextInput::make('requested_days')
                            ->label('عدد الأيام المطلوبة')
                            ->numeric()
                            ->minValue(1)
                            ->required(),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('تاريخ بداية الإجازة')
                            ->required(),
                        Forms\Components\TextInput::make('rest_location')
                            ->label('مكان الاستراحة (للاستدعاء)')
                            ->placeholder('العنوان التفصيلي للاستراحة')
                            ->required()
                            ->columnSpan(2),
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
                            ->label('رقم الزوجة')
                            ->options([1 => 'الأولى', 2 => 'الثانية', 3 => 'الثالثة', 4 => 'الرابعة'])
                            ->visible(fn (Forms\Get $get) => $get('leave_type') === LeaveType::Marriage->value),
                        Forms\Components\TextInput::make('medical_committee_ref')
                            ->label('مرجع الخدمات الطبية')
                            ->visible(fn (Forms\Get $get) => $get('leave_type') === LeaveType::Medical->value),
                        Forms\Components\Select::make('year_end_action')
                            ->label('إجراء تداخل نهاية السنة (إن وجد)')
                            ->options(YearEndAction::class)
                            ->nullable(),
                    ]),
            ])
            ->statePath('data');
    }

    public function testEligibility(): void
    {
        $state = $this->form->getState();

        $employee = Employee::with(['rank', 'branch', 'leaveBalances'])
            ->where('self_number', trim($state['self_number']))
            ->first();

        if (! $employee) {
            $this->employeeSummary = null;
            $this->evaluationResult = [
                'eligible' => false,
                'rejectionReasons' => ["لم يتم العثور على موظف بالرقم الذاتي ({$state['self_number']})."],
                'warnings' => [],
            ];
            return;
        }

        $this->employeeSummary = [
            'id' => $employee->id,
            'name' => $employee->name,
            'self_number' => $employee->self_number,
            'rank' => $employee->rank?->name ?? '-',
            'branch' => $employee->branch?->name ?? '-',
            'work_nature' => $employee->work_nature?->getLabel() ?? '-',
            'available_annual' => $employee->available_annual_balance,
            'compensatory_balance' => (float) $employee->compensatory_balance,
            'long_term_remaining' => max(0, 365 - $employee->long_term_used_days),
            'medical_total' => $employee->total_medical_days,
            'needs_status_review' => $employee->needs_status_review,
        ];

        $leaveType = LeaveType::from($state['leave_type']);
        $yearEndAction = isset($state['year_end_action']) && $state['year_end_action'] !== null
            ? YearEndAction::from($state['year_end_action'])
            : null;

        $result = app(LeaveRulesEngine::class)->evaluate(
            employee: $employee,
            leaveType: $leaveType,
            startDate: Carbon::parse($state['start_date']),
            requestedDays: (int) $state['requested_days'],
            restLocation: (string) $state['rest_location'],
            ministerApproved: (bool) ($state['minister_approved'] ?? false),
            commanderApproved: (bool) ($state['commander_approved'] ?? false),
            wifeNumber: isset($state['wife_number']) ? (int) $state['wife_number'] : null,
            yearEndAction: $yearEndAction,
            medicalCommitteeRef: $state['medical_committee_ref'] ?? null,
        );

        $this->evaluationResult = [
            'eligible' => $result->eligible,
            'leave_type_label' => $result->leaveType->getLabel(),
            'start_date' => $result->startDate->toDateString(),
            'end_date' => $result->endDate->toDateString(),
            'return_date' => $result->returnDate->toDateString(),
            'requested_days' => $result->requestedDays,
            'counted_days' => $result->countedDays,
            'excluded_weekends' => $result->excludedWeekendDays,
            'excluded_holidays' => $result->excludedHolidayDays,
            'crosses_year_end' => $result->crossesYearEnd,
            'rejectionReasons' => $result->rejectionReasons,
            'warnings' => $result->warnings,
            'deductionBreakdown' => $result->deductionBreakdown,
        ];
    }

    public function grantLeaveNow(): void
    {
        if (! ($this->evaluationResult['eligible'] ?? false) || ! $this->employeeSummary) {
            return;
        }

        $state = $this->form->getState();
        $employee = Employee::with('rank')->findOrFail($this->employeeSummary['id']);
        $leaveType = LeaveType::from($state['leave_type']);
        $yearEndAction = isset($state['year_end_action']) && $state['year_end_action'] !== null
            ? YearEndAction::from($state['year_end_action'])
            : null;

        try {
            $leave = app(LeaveRulesEngine::class)->grant(
                employee: $employee,
                leaveType: $leaveType,
                startDate: Carbon::parse($state['start_date']),
                requestedDays: (int) $state['requested_days'],
                restLocation: (string) $state['rest_location'],
                ministerApproved: (bool) ($state['minister_approved'] ?? false),
                commanderApproved: (bool) ($state['commander_approved'] ?? false),
                wifeNumber: isset($state['wife_number']) ? (int) $state['wife_number'] : null,
                yearEndAction: $yearEndAction,
                medicalCommitteeRef: $state['medical_committee_ref'] ?? null,
                approvedBy: auth()->id(),
            );
        } catch (\InvalidArgumentException $e) {
            Notification::make()
                ->title('تعذر منح الإجازة')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            $this->testEligibility();

            return;
        }

        Notification::make()
            ->title('تم اعتماد ومنح الإجازة بنجاح')
            ->body("رقم الإجازة: #{$leave->id} للموظف {$employee->name}")
            ->success()
            ->send();

        $this->testEligibility();
    }
}
