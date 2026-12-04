<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 0; }
        html, body { width: 595.28pt; height: 841.89pt; margin: 0; padding: 0; }
        .form-page { position: relative; width: 595.28pt; height: 841.89pt; overflow: hidden; color: #111; font-family: DejaVu Sans, sans-serif; }
        .template { position: absolute; top: 0; left: 0; width: 595.28pt; height: 841.89pt; }
        .value, .mark, .mask, .reason, .review-remarks { position: absolute; z-index: 1; }
        .value { overflow: hidden; color: #111; font-size: 8pt; line-height: 1; white-space: nowrap; }
        .employee-number { top: 44pt; left: 458pt; width: 121pt; }
        .date-filed { top: 63.5pt; left: 458pt; width: 121pt; }
        .employee-name { top: 96.5pt; left: 119pt; width: 278pt; }
        .designation { top: 116.2pt; left: 119pt; width: 278pt; }
        .department { top: 135.9pt; left: 119pt; width: 278pt; }
        .coverage-dates { top: 225pt; left: 119pt; width: 214pt; }
        .number-of-days { top: 225pt; left: 399pt; width: 178pt; }
        .return-date { top: 244pt; left: 119pt; width: 214pt; }
        .mark { color: #111; font-size: 10pt; font-weight: bold; line-height: 1; }
        .reason-mask { top: 282pt; left: 14.5pt; width: 66pt; height: 15.5pt; background: #fff; }
        .reason { top: 282pt; left: 15pt; width: 564pt; height: 53pt; overflow: hidden; padding-top: 2.5pt; box-sizing: border-box; color: #111; font-size: 8pt; line-height: 17.7pt; white-space: pre-wrap; }
        .urgent-mobile { top: 348.5pt; left: 275pt; width: 116pt; }
        .urgent-email { top: 348.5pt; left: 426pt; width: 50pt; }
        .signature-mask { top: 388pt; left: 14.5pt; width: 76pt; height: 15pt; background: #fff; }
        .signature-label { top: 390pt; left: 16.3pt; width: 80pt; }
        .signature-name { top: 389pt; left: 139pt; width: 258pt; }
        .review-balance-mask { top: 490pt; left: 16.5pt; width: 96pt; height: 34pt; background: #fff; }
        .review-balance-label { top: 493pt; left: 17pt; width: 95pt; color: #b22; font-size: 7pt; font-style: italic; }
        .review-balance-value { top: 493pt; width: 82pt; text-align: center; }
        .review-used-balance { left: 119pt; }
        .review-new-balance { left: 221pt; }
        .review-remarks { top: 472pt; left: 344pt; width: 235pt; height: 72pt; overflow: hidden; white-space: pre-wrap; font-size: 8pt; line-height: 17.7pt; }
        .reviewer-name { top: 611pt; left: 120pt; width: 276pt; }
        .approval-mark { top: 557pt; }
        .review-remarks-continuation { page-break-before: always; width: 595.28pt; min-height: 841.89pt; padding: 48pt; box-sizing: border-box; color: #111; font-family: DejaVu Sans, sans-serif; }
        .review-remarks-continuation h1 { margin: 0 0 18pt; font-size: 14pt; }
        .review-remarks-continuation p { margin: 0; font-size: 10pt; line-height: 1.5; white-space: pre-wrap; word-wrap: break-word; }
    </style>
</head>
<body>
    @php
        $employmentChoice = $leaveRequest->employment_status
            ?: ($leaveRequest->profile_type === 'Intern' ? 'Intern' : null);
        $payChoice = $leaveRequest->status === 'Approved'
            ? ($leaveRequest->reviewed_pay_type ?: $leaveRequest->pay_type)
            : $leaveRequest->pay_type;
        $isFinalDecision = in_array($leaveRequest->status, ['Approved', 'Disapproved'], true);
        $reviewRemarks = (string) ($leaveRequest->review_remarks ?? '');
        $remarksNeedContinuation = \Illuminate\Support\Str::length($reviewRemarks) > 180;
        $remarksOnForm = $remarksNeedContinuation
            ? \Illuminate\Support\Str::limit($reviewRemarks, 150, '... (continued on next page)')
            : $reviewRemarks;
        $balanceKey = $leaveRequest->status === 'Approved' && $payChoice === 'Paid'
            ? 'new_balance_with_pay'
            : 'new_balance_without_pay';
        $newBalance = is_array($reviewBalanceImpact) ? ($reviewBalanceImpact[$balanceKey] ?? null) : null;
        $reviewerName = optional($leaveRequest->reviewedBy)->name;
    @endphp
    <main class="form-page">
        <img class="template" src="{{ $templateImage }}" alt="">

        <span class="value employee-number">{{ $leaveRequest->employee_number }}</span>
        <span class="value date-filed">{{ $leaveRequest->date_filed->format('F j, Y') }}</span>
        <span class="value employee-name">{{ $leaveRequest->employee_name }}</span>
        <span class="value designation">{{ $leaveRequest->designation }}</span>
        <span class="value department">{{ $leaveRequest->department }}</span>

        @if (in_array($employmentChoice, ['Regular', 'Probationary', 'Consultant', 'Intern'], true))
            @php
                $employmentMarks = [
                    'Regular' => 126,
                    'Probationary' => 209,
                    'Consultant' => 302,
                    'Intern' => 385,
                ];
            @endphp
            <span class="mark" style="top:157pt;left:{{ $employmentMarks[$employmentChoice] }}pt">X</span>
        @endif

        @php
            $leaveMarks = [
                'Paid' => 126,
                'Unpaid' => 209,
            ];
            $categoryMarks = [
                'Vacation' => 302,
                'Sick' => 386,
                'Overtime Offset' => 464,
            ];
        @endphp
        @if (isset($leaveMarks[$payChoice]))
            <span class="mark" style="top:181pt;left:{{ $leaveMarks[$payChoice] }}pt">X</span>
        @endif
        @if (isset($categoryMarks[$leaveRequest->leave_type]))
            <span class="mark" style="top:181pt;left:{{ $categoryMarks[$leaveRequest->leave_type] }}pt">X</span>
        @endif

        <span class="value coverage-dates">{{ $leaveRequest->start_date->format('M j, Y') }} – {{ $leaveRequest->end_date->format('M j, Y') }}</span>
        <span class="value number-of-days">{{ $leaveRequest->number_of_days }}</span>
        <span class="value return-date">{{ $leaveRequest->return_date->format('M j, Y') }}</span>

        <span class="mask reason-mask"></span>
        <div class="reason">{{ $leaveRequest->reason }}</div>

        <span class="value urgent-mobile">{{ $leaveRequest->urgent_contact_mobile }}</span>
        <span class="value urgent-email">{{ $leaveRequest->urgent_contact_email }}</span>

        <span class="mask signature-mask"></span>
        <span class="value signature-label">{{ $leaveRequest->profile_type }}'s Signature</span>
        <span class="value signature-name">{{ $leaveRequest->signature_name }}</span>

        @if ($isFinalDecision && is_array($reviewBalanceImpact))
            <span class="mask review-balance-mask"></span>
            <span class="value review-balance-label">Shared leave allowance</span>
            <span class="value review-balance-value review-used-balance">{{ number_format((float) ($reviewBalanceImpact['used'] ?? 0), 2) }} days</span>
            @if ($newBalance !== null)
                <span class="value review-balance-value review-new-balance">{{ number_format((float) $newBalance, 2) }} days</span>
            @endif
        @endif

        @if ($reviewRemarks !== '')
            <div class="review-remarks">{{ $remarksOnForm }}</div>
        @endif

        @if ($leaveRequest->status === 'Approved')
            <span class="mark approval-mark" style="left:125pt" aria-label="Approved">X</span>
            @if ($payChoice === 'Paid')
                <span class="mark approval-mark" style="left:302pt" aria-label="With pay">X</span>
            @elseif ($payChoice === 'Unpaid')
                <span class="mark approval-mark" style="left:387pt" aria-label="Without pay">X</span>
            @endif
        @elseif ($leaveRequest->status === 'Disapproved')
            <span class="mark approval-mark" style="left:208pt" aria-label="Disapproved">X</span>
        @endif

        @if ($reviewerName)
            <span class="value reviewer-name">
                {{ $reviewerName }}@if ($leaveRequest->reviewed_at) · {{ $leaveRequest->reviewed_at->format('M j, Y') }}@endif
            </span>
        @endif
    </main>
    @if ($remarksNeedContinuation)
        <section class="review-remarks-continuation">
            <h1>Review remarks (continued)</h1>
            <p>{{ $reviewRemarks }}</p>
        </section>
    @endif
</body>
</html>
