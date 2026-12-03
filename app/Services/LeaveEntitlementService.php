<?php

namespace App\Services;

use App\Models\LeaveRequestSubmission;
use App\Models\CompanyHoliday;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;

class LeaveEntitlementService
{
    private const COUNTED_LEAVE_TYPES = ['Vacation', 'Sick'];

    public function workingDayAllocations(string $startDate, string $endDate, array $holidayDates, string $dayPortion): array
    {
        $allocations = [];
        $holidays = array_fill_keys($holidayDates, true);

        foreach (CarbonPeriod::create(Carbon::parse($startDate), Carbon::parse($endDate)) as $date) {
            $dateKey = $date->toDateString();
            if ($date->isWeekend() || isset($holidays[$dateKey])) {
                continue;
            }

            $allocations[$dateKey] = $dayPortion === 'half' ? 0.5 : 1.0;
        }

        return $allocations;
    }

    public function nextWorkingDay(string $lastLeaveDate, array $holidayDates): string
    {
        $holidays = array_fill_keys($holidayDates, true);
        $date = Carbon::parse($lastLeaveDate)->addDay();

        while ($date->isWeekend() || isset($holidays[$date->toDateString()])) {
            $date->addDay();
        }

        return $date->toDateString();
    }

    public function currentBalance(User $user, ?Carbon $asOf = null): ?array
    {
        $classification = $user->worker_classification;
        $effectiveDate = $user->classification_effective_date;
        if (! $classification || ! $effectiveDate) {
            return null;
        }

        $asOf ??= now();
        $effectiveDate = Carbon::parse($effectiveDate);
        $period = $this->periodFor($classification, $effectiveDate, $asOf);
        $usage = $this->usage($user, $classification, $period['start'], $period['end']);
        $remaining = max(0.0, round($period['entitlement'] - $usage['used'] - $usage['reserved'], 2));

        return [
            'classification' => $classification,
            'period_label' => $period['label'],
            'entitlement' => $period['entitlement'],
            'used' => $usage['used'],
            'reserved' => $usage['reserved'],
            'remaining' => $remaining,
            'expired' => $period['expired'],
        ];
    }

    public function preview(
        User $user,
        string $leaveType,
        string $payType,
        array $dayAllocations,
    ): array {
        $totalDays = round(array_sum($dayAllocations), 2);
        $countsAgainstLimit = $payType === 'Paid' && in_array($leaveType, self::COUNTED_LEAVE_TYPES, true);
        $buckets = [];

        if (! $countsAgainstLimit || ! $user->worker_classification || ! $user->classification_effective_date) {
            return [
                'days' => $totalDays,
                'counts_against_limit' => false,
                'over_limit' => false,
                'over_by' => 0,
                'breakdown' => [],
            ];
        }

        foreach ($dayAllocations as $date => $days) {
            $period = $this->periodFor(
                $user->worker_classification,
                Carbon::parse($user->classification_effective_date),
                Carbon::parse($date),
            );
            $key = $period['key'];
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'period' => $period,
                    'requested' => 0,
                ];
            }
            $buckets[$key]['requested'] += $days;
        }

        $breakdown = [];
        $totalOverBy = 0.0;
        foreach ($buckets as $bucket) {
            $period = $bucket['period'];
            $usage = $this->usage($user, $user->worker_classification, $period['start'], $period['end']);
            $remaining = max(0.0, round($period['entitlement'] - $usage['used'] - $usage['reserved'], 2));
            $overBy = max(0.0, round($bucket['requested'] - $remaining, 2));
            $totalOverBy += $overBy;
            $breakdown[] = [
                'period_label' => $period['label'],
                'entitlement' => $period['entitlement'],
                'used' => $usage['used'],
                'reserved' => $usage['reserved'],
                'remaining' => $remaining,
                'requested' => round($bucket['requested'], 2),
                'over_by' => $overBy,
            ];
        }

        return [
            'days' => $totalDays,
            'counts_against_limit' => true,
            'over_limit' => $totalOverBy > 0,
            'over_by' => round($totalOverBy, 2),
            'breakdown' => $breakdown,
        ];
    }

    public function reviewBalanceImpacts(User $user, LeaveRequestSubmission $submission): ?array
    {
        $classification = $submission->worker_classification ?? $user->worker_classification;
        $effectiveDate = $submission->classification_effective_date ?? $user->classification_effective_date;
        if (! $classification || ! $effectiveDate) {
            return null;
        }

        $startDate = Carbon::parse($submission->start_date);
        $endDate = Carbon::parse($submission->end_date);
        $allocations = $submission->day_allocations;
        if (! is_array($allocations) || $allocations === []) {
            $holidayDates = CompanyHoliday::query()
                ->whereBetween('holiday_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->pluck('holiday_date')
                ->map(fn ($date): string => (string) $date)
                ->all();
            $allocations = $this->workingDayAllocations(
                $startDate->toDateString(),
                $endDate->toDateString(),
                $holidayDates,
                $submission->day_portion ?? 'full',
            );
        }
        if ($allocations === [] && (float) $submission->number_of_days > 0) {
            $allocations = [$startDate->toDateString() => (float) $submission->number_of_days];
        }

        $buckets = [];
        foreach ($allocations as $date => $days) {
            $period = $this->periodFor(
                $classification,
                Carbon::parse($effectiveDate),
                Carbon::parse($date),
            );
            $key = $period['key'];
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'period' => $period,
                    'requested' => 0.0,
                ];
            }
            $buckets[$key]['requested'] += (float) $days;
        }
        if ($buckets === []) {
            return null;
        }

        $countsAgainstLimit = in_array($submission->leave_type, self::COUNTED_LEAVE_TYPES, true);
        $periods = [];
        $usedTotal = 0.0;
        $paidBalanceTotal = 0.0;
        $unpaidBalanceTotal = 0.0;
        $overByTotal = 0.0;

        foreach ($buckets as $bucket) {
            $period = $bucket['period'];
            $usage = $this->usage(
                $user,
                $classification,
                $period['start'],
                $period['end'],
                $submission->id,
            );
            $unpaidBalance = round($period['entitlement'] - $usage['used'] - $usage['reserved'], 2);
            $paidBalance = round(
                $unpaidBalance - ($countsAgainstLimit ? $bucket['requested'] : 0),
                2,
            );
            $overBy = $countsAgainstLimit ? max(0.0, round(-$paidBalance, 2)) : 0.0;

            $usedTotal += $usage['used'];
            $paidBalanceTotal += max(0.0, $paidBalance);
            $unpaidBalanceTotal += max(0.0, $unpaidBalance);
            $overByTotal += $overBy;
            $periods[] = [
                'label' => $period['label'],
                'used' => $usage['used'],
                'new_balance_with_pay' => max(0.0, $paidBalance),
                'new_balance_without_pay' => max(0.0, $unpaidBalance),
                'over_by' => $overBy,
            ];
        }

        return [
            'periods' => $periods,
            'used' => round($usedTotal, 2),
            'new_balance_with_pay' => round($paidBalanceTotal, 2),
            'new_balance_without_pay' => round($unpaidBalanceTotal, 2),
            'over_limit' => $overByTotal > 0,
            'over_by' => round($overByTotal, 2),
        ];
    }

    private function periodFor(string $classification, Carbon $effectiveDate, Carbon $date): array
    {
        if ($date->lt($effectiveDate)) {
            return [
                'key' => 'before-classification-'.$effectiveDate->toDateString(),
                'start' => $date->copy()->startOfDay(),
                'end' => $date->copy()->endOfDay(),
                'label' => 'Before '.$classification.' classification',
                'entitlement' => 0.0,
                'expired' => true,
            ];
        }

        if ($classification === 'Intern') {
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            return [
                'key' => 'intern-'.$start->toDateString(),
                'start' => $start,
                'end' => $end,
                'label' => $start->format('F Y'),
                'entitlement' => 2.0,
                'expired' => false,
            ];
        }

        if ($classification === 'Probationary') {
            $start = Carbon::create(1900, 1, 1)->startOfDay();
            $end = Carbon::create(9999, 12, 31)->endOfDay();

            return [
                'key' => 'probationary-total',
                'start' => $start,
                'end' => $end,
                'label' => 'Total probationary allowance',
                'entitlement' => 8.0,
                'expired' => false,
            ];
        }

        $start = $date->copy()->startOfYear();
        $end = $date->copy()->endOfYear();

        return [
            'key' => 'annual-'.$date->year,
            'start' => $start,
            'end' => $end,
            'label' => (string) $date->year,
            'entitlement' => 15.0,
            'expired' => false,
        ];
    }

    private function usage(
        User $user,
        string $classification,
        Carbon $start,
        Carbon $end,
        ?int $excludeSubmissionId = null,
    ): array
    {
        $statuses = ['Approved', 'Submitted', 'Under Review'];
        $submissions = LeaveRequestSubmission::query()
            ->where('user_id', $user->id)
            ->whereIn('status', $statuses)
            ->where(function ($query): void {
                $query->where(function ($approvedQuery): void {
                    $approvedQuery->where('status', 'Approved')
                        ->where(function ($payTypeQuery): void {
                            $payTypeQuery->where('reviewed_pay_type', 'Paid')
                                ->orWhere(function ($legacyQuery): void {
                                    $legacyQuery->whereNull('reviewed_pay_type')
                                        ->where('pay_type', 'Paid');
                                });
                        });
                })->orWhere(function ($pendingQuery): void {
                    $pendingQuery->whereIn('status', ['Submitted', 'Under Review'])
                        ->where('pay_type', 'Paid');
                });
            })
            ->whereIn('leave_type', self::COUNTED_LEAVE_TYPES)
            ->when(
                $excludeSubmissionId !== null,
                fn ($query) => $query->where('id', '!=', $excludeSubmissionId),
            )
            ->where(function ($query) use ($classification): void {
                $query->where('worker_classification', $classification)
                    ->orWhere(function ($legacyQuery) use ($classification): void {
                        $legacyQuery->whereNull('worker_classification')
                            ->where('employment_status', $classification);
                    });
            })
            ->get(['status', 'day_allocations', 'start_date', 'end_date', 'number_of_days']);
        $holidayDates = array_fill_keys(
            CompanyHoliday::query()->pluck('holiday_date')->map(fn ($date): string => (string) $date)->all(),
            true,
        );

        $usage = ['used' => 0.0, 'reserved' => 0.0];
        foreach ($submissions as $submission) {
            if (is_array($submission->day_allocations) && $submission->day_allocations !== []) {
                foreach ($submission->day_allocations as $date => $days) {
                    if (Carbon::parse($date)->betweenIncluded($start, $end)) {
                        $key = $submission->status === 'Approved' ? 'used' : 'reserved';
                        $usage[$key] += (float) $days;
                    }
                }

                continue;
            }

            $key = $submission->status === 'Approved' ? 'used' : 'reserved';
            $usage[$key] += $this->legacyUsageInPeriod($submission, $start, $end, $holidayDates);
        }

        return [
            'used' => round($usage['used'], 2),
            'reserved' => round($usage['reserved'], 2),
        ];
    }

    private function legacyUsageInPeriod(
        LeaveRequestSubmission $submission,
        Carbon $periodStart,
        Carbon $periodEnd,
        array $holidayDates,
    ): float {
        $requestStart = Carbon::parse($submission->start_date);
        $requestEnd = Carbon::parse($submission->end_date);
        if ($requestEnd->lt($periodStart) || $requestStart->gt($periodEnd)) {
            return 0.0;
        }

        $totalWorkingDays = 0;
        $periodWorkingDays = 0;
        foreach (CarbonPeriod::create($requestStart, $requestEnd) as $date) {
            $dateKey = $date->toDateString();
            if ($date->isWeekend() || isset($holidayDates[$dateKey])) {
                continue;
            }
            $totalWorkingDays++;
            if ($date->betweenIncluded($periodStart, $periodEnd)) {
                $periodWorkingDays++;
            }
        }

        if ($totalWorkingDays === 0) {
            return 0.0;
        }

        return round((float) $submission->number_of_days * $periodWorkingDays / $totalWorkingDays, 2);
    }
}
