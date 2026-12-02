<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 0; }
        html, body { width: 595.28pt; height: 841.89pt; margin: 0; padding: 0; }
        .form-page { position: relative; width: 595.28pt; height: 841.89pt; overflow: hidden; color: #111; font-family: DejaVu Sans, sans-serif; }
        .template { position: absolute; top: 0; left: 0; width: 595.28pt; height: 841.89pt; }
        .value, .mark, .mask, .reason { position: absolute; z-index: 1; }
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
    </style>
</head>
<body>
    @php
        $employmentChoice = $leaveRequest->profile_type === 'Intern'
            ? 'Intern'
            : $leaveRequest->employment_status;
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
        @if (isset($leaveMarks[$leaveRequest->pay_type]))
            <span class="mark" style="top:181pt;left:{{ $leaveMarks[$leaveRequest->pay_type] }}pt">X</span>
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
    </main>
</body>
</html>
