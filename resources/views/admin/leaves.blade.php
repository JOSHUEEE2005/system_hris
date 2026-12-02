<x-admin-layout title="Leaves">
    <section class="sa-head"><h1>HR WORKSPACE</h1><strong>Leave requests</strong></section>

    <header class="leave-admin-heading">
        <div>
            <p class="leave-eyebrow">REVIEW INBOX</p>
            <h2>Employee leave requests</h2>
            <p>Submitted requests are collected here for HR and Super Admin review.</p>
        </div>
        <span class="leave-admin-inbox-mark" aria-hidden="true">♙</span>
    </header>

    <section class="leave-admin-summary" aria-label="Leave request totals">
        <article><span>Awaiting review</span><strong>{{ $submittedCount }}</strong><small>New submissions</small></article>
        <article><span>Under review</span><strong>{{ $underReviewCount }}</strong><small>In progress</small></article>
        <article><span>Decided</span><strong>{{ $decidedCount }}</strong><small>Approved or disapproved</small></article>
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
                            </tr>
                            <tr class="leave-admin-detail-row">
                                <td colspan="5"><strong>Reason:</strong> {{ $leaveRequest->reason }} <span>· Return date: {{ $leaveRequest->return_date->format('M j, Y') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($leaveRequests->hasPages())
                <div class="leave-admin-pagination">{{ $leaveRequests->links() }}</div>
            @endif
        @endif
        <p class="leave-admin-note">This inbox records and displays submissions. Approval actions will be added after the review process is confirmed.</p>
    </section>
</x-admin-layout>
