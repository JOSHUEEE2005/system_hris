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
            <p>Review the balance impact, choose the final pay type, add remarks, then approve or disapprove.</p>
        </div>
        <span class="leave-admin-inbox-mark" aria-hidden="true">♙</span>
    </header>

    <section class="leave-admin-summary" aria-label="Leave request totals">
        <article><span>Awaiting review</span><strong>{{ $submittedCount }}</strong><small>New submissions</small></article>
        <article><span>Under review</span><strong>{{ $underReviewCount }}</strong><small>In progress</small></article>
        <article><span>Cancellation requests</span><strong>{{ $cancellationCount }}</strong><small>Need HR decision</small></article>
        <article><span>Decided</span><strong>{{ $decidedCount }}</strong><small>Approved, declined, or cancelled</small></article>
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
                                    'Cancelled' => 'Cancelled',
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
                                <td>
                                    <span class="leave-status-badge {{ strtolower(str_replace(' ', '-', $leaveRequest->status)) }}">{{ $statusLabel }}</span>
                                    @if ($leaveRequest->cancellation_status === 'Requested')
                                        <span class="leave-status-badge cancellation-requested">Cancellation requested</span>
                                    @elseif ($leaveRequest->cancellation_status === 'Denied')
                                        <span class="leave-status-badge cancellation-denied">Cancellation denied</span>
                                    @endif
                                </td>
                                @if ($canReviewLeaves)
                                    <td>
                                        @if ($leaveRequest->cancellation_status === 'Requested')
                                            <small>Cancellation decision needed.</small>
                                        @elseif (in_array($leaveRequest->status, ['Submitted', 'Under Review'], true))
                                            <small>Complete the review below.</small>
                                        @else
                                            <small>Decision recorded</small>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                            <tr class="leave-admin-detail-row">
                                <td colspan="{{ $canReviewLeaves ? 6 : 5 }}">
                                    <div class="leave-admin-request-details">
                                        <span><strong>Employee reason:</strong> {{ $leaveRequest->reason }}</span>
                                        <span>Return date: {{ $leaveRequest->return_date->format('M j, Y') }}</span>
                                        @if ($leaveRequest->reviewed_pay_type)
                                            <span>Final pay type: {{ $leaveRequest->reviewed_pay_type === 'Paid' ? 'With pay' : 'Without pay' }}</span>
                                        @endif
                                        @if ($leaveRequest->reviewedBy)
                                            <span>Reviewed by: {{ $leaveRequest->reviewedBy->name }}</span>
                                        @endif
                                        @if ($leaveRequest->review_remarks)
                                            <span>Reviewer remarks: {{ $leaveRequest->review_remarks }}</span>
                                        @endif
                                        @if ($leaveRequest->cancellation_requested_at)
                                            <span>Cancellation requested: {{ $leaveRequest->cancellation_requested_at->format('M j, Y g:i A') }}</span>
                                        @endif
                                        @if ($leaveRequest->cancellation_status)
                                            <span>Cancellation status: {{ $leaveRequest->cancellation_status }}</span>
                                        @endif
                                        @if ($leaveRequest->cancellationReviewedBy)
                                            <span>Cancellation reviewed by: {{ $leaveRequest->cancellationReviewedBy->name }}</span>
                                        @endif
                                        @if ($leaveRequest->cancellation_remarks)
                                            <span>Cancellation remarks: {{ $leaveRequest->cancellation_remarks }}</span>
                                        @endif
                                    </div>
                                    @if ($canReviewLeaves && $leaveRequest->cancellation_status === 'Requested')
                                        @php($cancellationPastStart = $leaveRequest->start_date->lte(today()))
                                        <form class="leave-cancellation-review-form" method="POST" action="{{ route('admin.leaves.cancellation.approve', $leaveRequest->id) }}">
                                            @csrf
                                            <h3>Employee cancellation request</h3>
                                            <p>Approving removes this leave from the calendar and returns any reserved paid days to the employee’s balance.</p>
                                            @if ($cancellationPastStart)
                                                <p class="leave-review-balance-warning">The leave has started. It can no longer be cancelled; deny this request to keep the leave record and balance accurate.</p>
                                            @endif
                                            <label>
                                                <span>HR remarks</span>
                                                <textarea name="cancellation_remarks" maxlength="3000">{{ old('cancellation_remarks') }}</textarea>
                                            </label>
                                            <div class="leave-cancellation-actions">
                                                <button class="leave-approve-button" type="submit" @disabled($cancellationPastStart)>Approve cancellation</button>
                                                <button class="leave-disapprove-button" type="submit" formaction="{{ route('admin.leaves.cancellation.deny', $leaveRequest->id) }}">Deny cancellation</button>
                                            </div>
                                        </form>
                                    @endif
                                    @if ($canReviewLeaves && in_array($leaveRequest->status, ['Submitted', 'Under Review'], true) && $leaveRequest->cancellation_status !== 'Requested')
                                        @php($balanceImpact = $leaveRequest->review_balance_impacts)
                                        <form class="leave-review-form" method="POST" action="{{ route('admin.leaves.approve', $leaveRequest->id) }}">
                                            @csrf
                                            <h3>Immediate superior review</h3>
                                            @if ($balanceImpact)
                                                <div class="leave-review-balances" aria-label="Calculated leave balance">
                                                    <div><span>Used leave</span><strong>{{ number_format($balanceImpact['used'], 2) }} days</strong></div>
                                                    <div><span>New balance · with pay</span><strong>{{ number_format($balanceImpact['new_balance_with_pay'], 2) }} days</strong></div>
                                                    <div><span>New balance · without pay</span><strong>{{ number_format($balanceImpact['new_balance_without_pay'], 2) }} days</strong></div>
                                                </div>
                                                <p class="leave-review-balance-note">
                                                    Shared Sick/Vacation allowance, calculated across {{ collect($balanceImpact['periods'])->pluck('label')->unique()->implode(', ') }}.
                                                </p>
                                                @if ($balanceImpact['over_limit'])
                                                    <p class="leave-review-balance-warning">With pay would exceed the allowance by {{ number_format($balanceImpact['over_by'], 2) }} days. Choose without pay or disapprove.</p>
                                                @endif
                                            @else
                                                <p class="leave-review-balance-warning">A balance cannot be calculated because this employee has no active leave classification.</p>
                                            @endif
                                            <div class="leave-review-fields">
                                                <label>
                                                    <span>Final pay type</span>
                                                    <select name="pay_type" required>
                                                        <option value="Paid" @selected(old('pay_type', $leaveRequest->pay_type) === 'Paid')>With pay</option>
                                                        <option value="Unpaid" @selected(old('pay_type', $leaveRequest->pay_type) === 'Unpaid')>Without pay</option>
                                                    </select>
                                                </label>
                                                <label>
                                                    <span>Remarks</span>
                                                    <textarea name="review_remarks" maxlength="3000">{{ old('review_remarks') }}</textarea>
                                                </label>
                                            </div>
                                            <div class="leave-review-actions">
                                                <button class="leave-approve-button" type="submit">Approve</button>
                                                <button class="leave-disapprove-button" type="submit" formaction="{{ route('admin.leaves.disapprove', $leaveRequest->id) }}">Disapprove</button>
                                            </div>
                                        </form>
                                    @endif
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
        <p class="leave-admin-note">Paid Vacation and Sick share the worker’s leave allowance. Requests reserve days while pending; approved cancellations release those reserved or used days. Approved requests marked without pay and disapproved requests do not consume that allowance.</p>
    </section>
</x-admin-layout>
