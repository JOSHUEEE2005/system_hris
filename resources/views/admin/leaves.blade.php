<x-admin-layout title="Leaves">
    <section class="sa-head"><h1>HR WORKSPACE</h1><strong>Leave requests</strong></section>

    @if (session('status'))
        <p class="leave-flash">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="leave-form-errors" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <header class="leave-admin-heading">
        <div>
            <p class="leave-eyebrow">REVIEW INBOX</p>
            <h2>Employee leave requests</h2>
            <p>An authorized HR manager or Super Admin can approve or disapprove each request.</p>
        </div>
        <span class="leave-admin-inbox-mark" aria-hidden="true">♙</span>
    </header>

    <section class="leave-admin-summary" aria-label="Leave request totals">
        <article><span>Awaiting review</span><strong>{{ $submittedCount }}</strong><small>New submissions</small></article>
        <article><span>Under review</span><strong>{{ $underReviewCount }}</strong><small>In progress</small></article>
        <article><span>Decided</span><strong>{{ $decidedCount }}</strong><small>Approved or disapproved</small></article>
    </section>

    <section class="sa-card leave-holiday-card" aria-labelledby="company-holidays-title">
        <header>
            <div><h2 id="company-holidays-title">Company holidays</h2><p>These dates are excluded from employee leave workday calculations.</p></div>
            @if ($canManageHolidays)
                <form method="POST" action="{{ route('admin.holidays.store') }}" class="leave-holiday-form">
                    @csrf
                    <label><span>Holiday date</span><input type="date" name="holiday_date" required></label>
                    <label><span>Holiday name</span><input type="text" name="name" maxlength="150" placeholder="e.g. Company holiday" required></label>
                    <button type="submit">Add holiday</button>
                </form>
            @endif
        </header>
        @if ($holidays->isEmpty())
            <p class="leave-holiday-empty">No company holidays have been added.</p>
        @else
            <ul class="leave-holiday-list">
                @foreach ($holidays as $holiday)
                    <li>
                        <span><strong>{{ $holiday->name }}</strong><small>{{ $holiday->holiday_date->format('M j, Y') }}</small></span>
                        @if ($canManageHolidays)
                            <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Remove {{ $holiday->name }}">Remove</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="sa-card leave-admin-list">
        <header class="leave-admin-list-heading">
            <div><h2>All submissions</h2><p>Requests appear here as soon as they are filed.</p></div>
            <span>{{ $leaveRequests->total() }} total</span>
        </header>
        @if ($leaveRequests->isEmpty())
            <div class="leave-admin-empty">
                <strong>No leave requests have been submitted.</strong>
                <p>New employee and intern submissions will appear here.</p>
            </div>
        @else
            <div class="leave-admin-table-wrap">
                <table class="leave-admin-table">
                    <thead>
                        <tr>
                            <th>Employee / intern</th>
                            <th>Leave</th>
                            <th>Coverage</th>
                            <th>Filed</th>
                            <th>Status</th>
                            @if ($canReviewLeaves)<th>Decision</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaveRequests as $leaveRequest)
                            @php
                                $statusLabel = match ($leaveRequest->status) {
                                    'Under Review' => 'Under review',
                                    'Approved' => 'Approved',
                                    'Disapproved' => 'Disapproved',
                                    default => 'Submitted',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $leaveRequest->employee_name }}</strong>
                                    <small>{{ $leaveRequest->profile_type }}@if ($leaveRequest->employee_number) · {{ $leaveRequest->employee_number }}@endif</small>
                                    @if ($leaveRequest->department)<small>{{ $leaveRequest->department }}</small>@endif
                                </td>
                                <td>{{ $leaveRequest->leave_type }}<small>{{ $leaveRequest->pay_type }}</small></td>
                                <td>{{ $leaveRequest->start_date->format('M j, Y') }} – {{ $leaveRequest->end_date->format('M j, Y') }}<small>{{ $leaveRequest->number_of_days }} days</small></td>
                                <td>{{ $leaveRequest->date_filed->format('M j, Y') }}</td>
                                <td><span class="leave-status-badge {{ strtolower(str_replace(' ', '-', $leaveRequest->status)) }}">{{ $statusLabel }}</span></td>
                                @if ($canReviewLeaves)
                                    <td>
                                        @if (in_array($leaveRequest->status, ['Submitted', 'Under Review'], true))
                                            <div class="leave-admin-actions">
                                                <form method="POST" action="{{ route('admin.leaves.approve', $leaveRequest->id) }}">
                                                    @csrf
                                                    <button class="leave-approve-button" type="submit">Approve</button>
                                                </form>
                                                <details class="leave-disapprove">
                                                    <summary>Disapprove</summary>
                                                    <form method="POST" action="{{ route('admin.leaves.disapprove', $leaveRequest->id) }}">
                                                        @csrf
                                                        <label>
                                                            <span>Reason for disapproval</span>
                                                            <textarea name="review_remarks" maxlength="3000" required></textarea>
                                                        </label>
                                                        <button type="submit">Confirm disapproval</button>
                                                    </form>
                                                </details>
                                            </div>
                                        @else
                                            <small>Decision recorded</small>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                            <tr class="leave-admin-detail-row">
                                <td colspan="{{ $canReviewLeaves ? 6 : 5 }}">
                                    <strong>Reason:</strong> {{ $leaveRequest->reason }}
                                    <span>· Return date: {{ $leaveRequest->return_date->format('M j, Y') }}</span>
                                    @if ($leaveRequest->review_remarks)<span>· Reviewer: {{ $leaveRequest->review_remarks }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($leaveRequests->hasPages())
                <div class="leave-admin-pagination">{{ $leaveRequests->links() }}</div>
            @endif
        @endif
        <p class="leave-admin-note">Pending paid Vacation and Sick requests reserve leave days. Disapproved requests release those days back to the employee.</p>
    </section>
</x-admin-layout>
