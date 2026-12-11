<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Leave;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function exportEmployees(Collection $employees): StreamedResponse
    {
        $filename = 'employees-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($employees) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'الرقم الذاتي',
                'الاسم',
                'الرتبة',
                'الفرع',
                'المسمى الوظيفي',
                'طبيعة الدوام',
                'مكان الإقامة',
                'الرصيد السنوي المتبقي',
                'الرصيد التعويضي',
                'عدد الإجازات المأخوذة',
                'أيام الإجازات المأخوذة',
                'تاريخ آخر إجازة (بداية)',
                'تاريخ آخر إجازة (نهاية)',
                'إحالة لدراسة الوضع',
            ]));

            /** @var Employee $emp */
            foreach ($employees as $emp) {
                $latest = $emp->latestLeave;
                $writer->addRow(Row::fromValues([
                    $emp->self_number,
                    $emp->name,
                    $emp->rank?->name ?? '-',
                    $emp->branch?->name ?? '-',
                    $emp->job_title,
                    $emp->work_nature?->getLabel() ?? '-',
                    $emp->residence,
                    $emp->available_annual_balance,
                    (float) $emp->compensatory_balance,
                    $emp->taken_leaves_count,
                    $emp->taken_leaves_days,
                    $latest?->start_date?->toDateString() ?? '-',
                    $latest?->end_date?->toDateString() ?? '-',
                    $emp->needs_status_review ? 'نعم (تجاوز 150 يوم مرضي)' : 'لا',
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportLeaves(Collection $leaves): StreamedResponse
    {
        $filename = 'leaves-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($leaves) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'الرقم الذاتي',
                'اسم الموظف',
                'الفرع',
                'الرتبة',
                'نوع الإجازة',
                'تاريخ البداية',
                'تاريخ النهاية',
                'تاريخ الالتحاق',
                'الأيام المطلوبة',
                'الأيام المحتسبة',
                'مكان الاستراحة',
                'الحالة',
                'ملاحظات',
            ]));

            /** @var Leave $leave */
            foreach ($leaves as $leave) {
                $writer->addRow(Row::fromValues([
                    $leave->employee?->self_number ?? '-',
                    $leave->employee?->name ?? '-',
                    $leave->employee?->branch?->name ?? '-',
                    $leave->employee?->rank?->name ?? '-',
                    $leave->leave_type?->getLabel() ?? '-',
                    $leave->start_date?->toDateString() ?? '-',
                    $leave->end_date?->toDateString() ?? '-',
                    $leave->return_date?->toDateString() ?? '-',
                    $leave->requested_days,
                    $leave->counted_days,
                    $leave->rest_location,
                    $leave->status?->getLabel() ?? '-',
                    $leave->notes ?? '',
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
