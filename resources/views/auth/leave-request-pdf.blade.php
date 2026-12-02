<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 38px; }
        body { color: #172d44; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .header { border-bottom: 3px solid #e4bb45; padding-bottom: 13px; }
        .header-table, .grid, .review-grid { width: 100%; border-collapse: collapse; }
        .wordmark { display: inline-block; border-left: 5px solid #e4bb45; padding: 5px 0 5px 10px; }
        .wordmark strong { display: block; color: #173c56; font-size: 15px; letter-spacing: .08em; }
        .wordmark span { display: block; margin-top: 3px; color: #60758a; font-size: 8px; font-weight: bold; letter-spacing: .16em; }
        .title { color: #142c4e; font-size: 19px; font-weight: bold; text-align: right; }
        .subtitle { color: #627588; font-size: 9px; text-align: right; }
        .identity { margin-top: 16px; }
        .grid td { width: 50%; padding: 8px 10px; border: 1px solid #d6e0e7; vertical-align: top; }
        .label { display: block; margin-bottom: 4px; color: #60758a; font-size: 8px; font-weight: bold; text-transform: uppercase; }
        .value { display: block; min-height: 13px; color: #172d44; font-size: 10px; }
        .section-title { margin: 18px 0 7px; padding: 7px 9px; background: #edf4f8; color: #155578; font-size: 9px; font-weight: bold; letter-spacing: .06em; text-transform: uppercase; }
        .reason { min-height: 66px; padding: 10px; border: 1px solid #d6e0e7; line-height: 1.6; white-space: pre-wrap; }
        .status { margin-top: 15px; padding: 10px 12px; border-left: 4px solid #d5a928; background: #fff8df; color: #654d13; }
        .review-grid td { height: 45px; width: 50%; padding: 9px; border: 1px solid #d6e0e7; color: #778899; vertical-align: top; }
        .footer { margin-top: 14px; color: #76899a; font-size: 8px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td><div class="wordmark"><strong>GPCCI</strong><span>AHK · GERMAN-PHILIPPINE</span></div></td>
                <td>
                    <div class="title">LEAVE REQUEST FORM</div>
                    <div class="subtitle">German-Philippine Chamber of Commerce and Industry</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="grid identity">
        <tr>
            <td><span class="label">{{ $leaveRequest->profile_type }} name</span><span class="value">{{ $leaveRequest->employee_name }}</span></td>
            <td><span class="label">{{ $leaveRequest->profile_type }} no. / Date filed</span><span class="value">{{ $leaveRequest->employee_number ?: '—' }} &nbsp; / &nbsp; {{ $leaveRequest->date_filed->format('F j, Y') }}</span></td>
        </tr>
        <tr>
            <td><span class="label">Designation</span><span class="value">{{ $leaveRequest->designation ?: '—' }}</span></td>
            <td><span class="label">Department</span><span class="value">{{ $leaveRequest->department ?: '—' }}</span></td>
        </tr>
        <tr>
            <td><span class="label">Employment status</span><span class="value">{{ $leaveRequest->employment_status ?: $leaveRequest->profile_type }}</span></td>
            <td><span class="label">Type of leave / Pay type</span><span class="value">{{ $leaveRequest->leave_type }} &nbsp; / &nbsp; {{ $leaveRequest->pay_type }}</span></td>
        </tr>
        <tr>
            <td><span class="label">Coverage dates</span><span class="value">{{ $leaveRequest->start_date->format('M j, Y') }} – {{ $leaveRequest->end_date->format('M j, Y') }}</span></td>
            <td><span class="label">No. of days / Return date</span><span class="value">{{ $leaveRequest->number_of_days }} days &nbsp; / &nbsp; {{ $leaveRequest->return_date->format('M j, Y') }}</span></td>
        </tr>
        <tr>
            <td><span class="label">Urgent contact mobile</span><span class="value">{{ $leaveRequest->urgent_contact_mobile ?: '—' }}</span></td>
            <td><span class="label">Urgent contact email</span><span class="value">{{ $leaveRequest->urgent_contact_email ?: '—' }}</span></td>
        </tr>
    </table>

    <div class="section-title">Reason for leave / overtime</div>
    <div class="reason">{{ $leaveRequest->reason }}</div>

    <div class="section-title">Employee / intern confirmation</div>
    <table class="grid">
        <tr>
            <td><span class="label">Electronic signature</span><span class="value">{{ $leaveRequest->signature_name }}</span></td>
            <td><span class="label">Confirmation</span><span class="value">Confirmed at submission</span></td>
        </tr>
    </table>

    <div class="status"><strong>Request status:</strong> {{ $leaveRequest->status }} · Filed {{ $leaveRequest->created_at->format('F j, Y \a\t g:i A') }}</div>

    <div class="section-title">For HR / immediate superior review</div>
    <table class="review-grid">
        <tr><td>Leave balance / remarks:</td><td>Approval: &nbsp; ☐ Approved &nbsp; ☐ Disapproved</td></tr>
        <tr><td>Noted by: __________________________</td><td>Approved by: __________________________</td></tr>
    </table>

    <div class="footer">This PDF is a copy of the request submitted through GPCCI HRIS.</div>
</body>
</html>
