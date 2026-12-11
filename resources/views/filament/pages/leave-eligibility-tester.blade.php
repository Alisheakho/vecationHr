<x-filament-panels::page>
    <form wire:submit="testEligibility" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-wrap gap-3">
            <x-filament::button type="submit" icon="heroicon-o-magnifying-glass" size="lg">
                اختبار إمكانية منح الإجازة
            </x-filament::button>

            @if(($evaluationResult['eligible'] ?? false) && $employeeSummary)
                <x-filament::button
                    type="button"
                    wire:click="grantLeaveNow"
                    color="success"
                    icon="heroicon-o-check-circle"
                    size="lg"
                >
                    اعتماد وتسجيل الإجازة الآن
                </x-filament::button>
            @endif
        </div>
    </form>

    @if($employeeSummary)
        <x-filament::section heading="ملخص بيانات الموظف" class="mt-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div><span class="font-bold">الاسم:</span> {{ $employeeSummary['name'] }}</div>
                <div><span class="font-bold">الرقم الذاتي:</span> {{ $employeeSummary['self_number'] }}</div>
                <div><span class="font-bold">الرتبة:</span> {{ $employeeSummary['rank'] }}</div>
                <div><span class="font-bold">الفرع:</span> {{ $employeeSummary['branch'] }}</div>
                <div><span class="font-bold">طبيعة الدوام:</span> {{ $employeeSummary['work_nature'] }}</div>
                <div><span class="font-bold">الرصيد السنوي المتبقي:</span> {{ $employeeSummary['available_annual'] }} يوم</div>
                <div><span class="font-bold">الرصيد التعويضي:</span> {{ $employeeSummary['compensatory_balance'] }} يوم</div>
                <div><span class="font-bold">المتبقي من طويلة الأمد:</span> {{ $employeeSummary['long_term_remaining'] }} يوم</div>
            </div>
        </x-filament::section>
    @endif

    @if($evaluationResult)
        <div class="mt-6">
            @if($evaluationResult['eligible'])
                <div class="p-6 rounded-xl border border-success-500 bg-success-50 dark:bg-success-950/30 space-y-4">
                    <div class="flex items-center gap-2 text-success-700 dark:text-success-400 text-lg font-bold">
                        <x-heroicon-o-check-circle class="w-6 h-6" />
                        <span>النتيجة: متاح — يحق للموظف الحصول على هذه الإجازة</span>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        <div><span class="font-bold">النوع:</span> {{ $evaluationResult['leave_type_label'] }}</div>
                        <div><span class="font-bold">من تاريخ:</span> {{ $evaluationResult['start_date'] }}</div>
                        <div><span class="font-bold">إلى تاريخ:</span> {{ $evaluationResult['end_date'] }}</div>
                        <div><span class="font-bold">تاريخ الالتحاق:</span> {{ $evaluationResult['return_date'] }}</div>
                        <div><span class="font-bold">الأيام المحتسبة:</span> {{ $evaluationResult['counted_days'] }} يوم</div>
                        <div><span class="font-bold">عطل أسبوعية مستثناة:</span> {{ $evaluationResult['excluded_weekends'] }} يوم</div>
                        <div><span class="font-bold">عطل رسمية مستثناة:</span> {{ $evaluationResult['excluded_holidays'] }} يوم</div>
                    </div>

                    @if(!empty($evaluationResult['deductionBreakdown']))
                        <div class="text-sm">
                            <span class="font-bold">تفاصيل الخصم من الرصيد:</span>
                            <ul class="list-disc list-inside mt-1">
                                @foreach($evaluationResult['deductionBreakdown'] as $item)
                                    <li>سنة {{ $item['year'] }}: {{ $item['days'] }} يوم {{ $item['note'] ?? '' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @else
                <div class="p-6 rounded-xl border border-danger-500 bg-danger-50 dark:bg-danger-950/30 space-y-3">
                    <div class="flex items-center gap-2 text-danger-700 dark:text-danger-400 text-lg font-bold">
                        <x-heroicon-o-x-circle class="w-6 h-6" />
                        <span>النتيجة: مرفوض — تعذر منح الإجازة</span>
                    </div>
                    <ul class="list-disc list-inside text-danger-700 dark:text-danger-300 text-sm space-y-1">
                        @foreach($evaluationResult['rejectionReasons'] as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!empty($evaluationResult['warnings']))
                <div class="mt-4 p-4 rounded-xl border border-warning-500 bg-warning-50 dark:bg-warning-950/30 text-warning-800 dark:text-warning-300 text-sm">
                    <div class="font-bold mb-1">تنبيهات وملاحظات:</div>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($evaluationResult['warnings'] as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
