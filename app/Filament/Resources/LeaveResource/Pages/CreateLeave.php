<?php

namespace App\Filament\Resources\LeaveResource\Pages;

use App\Enums\LeaveType;
use App\Enums\YearEndAction;
use App\Filament\Resources\LeaveResource;
use App\Models\Employee;
use App\Services\LeaveRulesEngine;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLeave extends CreateRecord
{
    protected static string $resource = LeaveResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $employee = Employee::with('rank')->findOrFail($data['employee_id']);
        $leaveType = $data['leave_type'] instanceof LeaveType
            ? $data['leave_type']
            : LeaveType::from($data['leave_type']);
        $yearEndAction = isset($data['year_end_action']) && $data['year_end_action'] !== null
            ? ($data['year_end_action'] instanceof YearEndAction ? $data['year_end_action'] : YearEndAction::from($data['year_end_action']))
            : null;

        try {
            return app(LeaveRulesEngine::class)->grant(
                employee: $employee,
                leaveType: $leaveType,
                startDate: Carbon::parse($data['start_date']),
                requestedDays: (int) $data['requested_days'],
                restLocation: (string) $data['rest_location'],
                ministerApproved: (bool) ($data['minister_approved'] ?? false),
                commanderApproved: (bool) ($data['commander_approved'] ?? false),
                wifeNumber: isset($data['wife_number']) ? (int) $data['wife_number'] : null,
                yearEndAction: $yearEndAction,
                medicalCommitteeRef: $data['medical_committee_ref'] ?? null,
                notes: $data['notes'] ?? null,
                approvedBy: auth()->id(),
            );
        } catch (\InvalidArgumentException $e) {
            Notification::make()
                ->title('تعذر منح الإجازة')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            $this->halt();
        }
    }
}
