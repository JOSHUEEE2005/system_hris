<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequestSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class EmployeeCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if(
            $user->hasPermission('employees.manage') || $user->roles()->where('slug', 'super-admin')->exists(),
            403,
        );
        abort_unless($user->roles()->whereIn('slug', ['employee', 'intern'])->exists(), 403);

        $validator = Validator::make($request->query(), [
            'year' => ['sometimes', 'integer', 'between:1900,2100'],
            'month' => ['sometimes', 'integer', 'between:1,12'],
        ]);
        abort_if($validator->fails(), 404);

        $data = $validator->validated();
        $monthStart = Carbon::createFromDate(
            (int) ($data['year'] ?? now()->year),
            (int) ($data['month'] ?? now()->month),
            1,
        )->startOfMonth();
        $user->loadMissing(['employee', 'intern']);

        $employee = $user->employee;
        $intern = $user->intern;
        $profileType = $user->worker_classification
            ? ($user->worker_classification === 'Intern' ? 'Intern' : 'Employee')
            : ($intern || $employee?->employment_type === 'Internship' ? 'Intern' : 'Employee');
        $startDate = $profileType === 'Intern'
            ? ($intern?->internship_start_date ?? $employee?->hire_date)
            : ($employee?->hire_date ?? $user->classification_effective_date);
        $endDate = $profileType === 'Intern'
            ? ($intern?->internship_end_date ?? $employee?->last_date)
            : $employee?->last_date;
        $hasAssignedContracts = $user->contractRecipients()->whereHas('contract')->exists();
        $events = collect();

        $monthEnd = $monthStart->copy()->endOfMonth();
        LeaveRequestSubmission::query()
            ->where('user_id', $user->id)
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->whereDate('end_date', '>=', $monthStart->toDateString())
            ->get(['leave_type', 'day_portion', 'start_date', 'end_date'])
            ->each(function (LeaveRequestSubmission $leaveRequest) use ($events, $monthStart, $monthEnd): void {
                $date = $leaveRequest->start_date->copy();
                if ($date->lt($monthStart)) {
                    $date = $monthStart->copy();
                }
                $lastDate = $leaveRequest->end_date->copy();
                if ($lastDate->gt($monthEnd)) {
                    $lastDate = $monthEnd->copy();
                }

                while ($date->lte($lastDate)) {
                    $events->push([
                        'date' => $date->toDateString(),
                        'date_label' => $date->format('M j, Y'),
                        'event_type' => $leaveRequest->leave_type.' leave'
                            .($leaveRequest->day_portion === 'half' ? ' (half day)' : ''),
                        'kind' => 'leave',
                        'label' => 'LEAVE',
                    ]);
                    $date->addDay();
                }
            });

        if ($hasAssignedContracts) {
            foreach ([
                [$startDate, 'start', $profileType === 'Intern' ? 'Internship start' : 'Employment start'],
                [$endDate, 'end', $profileType === 'Intern' ? 'Internship end' : 'End of employment'],
            ] as [$date, $kind, $eventType]) {
                if ($date) {
                    $events->push([
                        'date' => $date->toDateString(),
                        'date_label' => $date->format('M j, Y'),
                        'event_type' => $eventType,
                        'kind' => $kind,
                        'label' => $kind === 'start' ? 'START' : 'END',
                    ]);
                }
            }
        }

        $events = $events->sortBy('date')->values();

        return view('auth.employee-calendar', [
            'selectedMonth' => $monthStart,
            'previousMonth' => $monthStart->copy()->subMonth(),
            'nextMonth' => $monthStart->copy()->addMonth(),
            'profileType' => $profileType,
            'hasAssignedContracts' => $hasAssignedContracts,
            'events' => $events,
            'eventsByDate' => $events->groupBy('date'),
            'today' => now()->toDateString(),
            'minimumCalendarYear' => 1900,
            'maximumCalendarYear' => 2100,
        ]);
    }
}
