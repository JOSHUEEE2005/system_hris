<x-admin-layout title="Leaves">
    <section class="sa-head">
        <h1>LEAVES</h1>
        <strong>{{ $profile['profile_type'] }} leave requests</strong>
    </section>

    @if (session('status'))
        <p class="leave-flash" role="status">{{ session('status') }}</p>
    @endif

    <nav class="leave-tabs" aria-label="Leave request pages">
        <a class="{{ $tab === 'file' ? 'active' : '' }}" href="{{ route('employee.leaves', ['tab' => 'file']) }}">New request</a>
        <a class="{{ $tab === 'history' ? 'active' : '' }}" href="{{ route('employee.leaves', ['tab' => 'history']) }}">
            My requests
            @if ($leaveRequests->isNotEmpty())
                <span>{{ $leaveRequests->count() }}</span>
            @endif
        </a>
    </nav>

    @if ($tab === 'file')
        @php
            $employmentChoice = $profile['profile_type'] === 'Intern'
                ? 'Intern'
                : $profile['employment_status'];
        @endphp
        <form method="POST" action="{{ route('employee.leaves.store') }}" class="leave-paper-form">
            @csrf

            @if ($errors->any())
                <div class="leave-form-errors" role="alert">
                    <strong>Please correct the following before submitting:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="leave-paper-viewport">
                <div class="leave-paper" role="group" aria-label="Leave request form">
                    <img class="leave-paper-background" src="{{ asset('images/leave-request-template.jpg') }}" alt="">

                    <span class="leave-paper-value" style="left:76.8%;top:5.2%;width:20.8%">{{ $profile['employee_number'] }}</span>
                    <span class="leave-paper-value" style="left:76.8%;top:7.55%;width:20.8%">{{ now()->format('F j, Y') }}</span>
                    <span class="leave-paper-value" style="left:19.85%;top:11.5%;width:47.05%">{{ $profile['employee_name'] }}</span>
                    <span class="leave-paper-value" style="left:19.85%;top:13.85%;width:47.05%">{{ $profile['designation'] }}</span>
                    <span class="leave-paper-value" style="left:19.85%;top:16.2%;width:47.05%">{{ $profile['department'] }}</span>

                    <label class="leave-paper-option" style="left:21.2%;top:18.55%;width:12.5%;height:2.22%">
                        <input type="radio" name="employment_status" value="Regular" aria-label="Regular employment status" @checked(old('employment_status', $employmentChoice) === 'Regular') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:35.1%;top:18.55%;width:14.8%;height:2.22%">
                        <input type="radio" name="employment_status" value="Probationary" aria-label="Probationary employment status" @checked(old('employment_status', $employmentChoice) === 'Probationary') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:50.7%;top:18.55%;width:12.8%;height:2.22%">
                        <input type="radio" name="employment_status" value="Consultant" aria-label="Consultant employment status" @checked(old('employment_status', $employmentChoice) === 'Consultant') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:64.7%;top:18.55%;width:13.3%;height:2.22%">
                        <input type="radio" name="employment_status" value="Intern" aria-label="Intern employment status" @checked(old('employment_status', $employmentChoice) === 'Intern') required>
                        <span aria-hidden="true"></span>
                    </label>

                    <label class="leave-paper-option" style="left:19.8%;top:21.35%;width:13.2%;height:2.22%">
                        <input type="radio" name="pay_type" value="Paid" aria-label="Paid" @checked(old('pay_type') === 'Paid') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:33.85%;top:21.35%;width:14.5%;height:2.22%">
                        <input type="radio" name="pay_type" value="Unpaid" aria-label="Unpaid" @checked(old('pay_type') === 'Unpaid') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:49.4%;top:21.35%;width:13.2%;height:2.22%">
                        <input type="radio" name="leave_type" value="Vacation" aria-label="Vacation leave" @checked(old('leave_type') === 'Vacation') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:63.6%;top:21.35%;width:12.8%;height:2.22%">
                        <input type="radio" name="leave_type" value="Sick" aria-label="Sick leave" @checked(old('leave_type') === 'Sick') required>
                        <span aria-hidden="true"></span>
                    </label>
                    <label class="leave-paper-option" style="left:76.75%;top:21.35%;width:19.5%;height:2.22%">
                        <input type="radio" name="leave_type" value="Overtime Offset" aria-label="Overtime offset leave" @checked(old('leave_type') === 'Overtime Offset') required>
                        <span aria-hidden="true"></span>
                    </label>

                    <input class="leave-paper-control" style="left:19.85%;top:26.8%;width:17.2%;height:1.5%" type="date" name="start_date" aria-label="First day of leave" value="{{ old('start_date') }}" required>
                    <span class="leave-paper-separator" style="left:37.2%;top:26.8%">–</span>
                    <input class="leave-paper-control" style="left:39.2%;top:26.8%;width:16.8%;height:1.5%" type="date" name="end_date" aria-label="Last day of leave" value="{{ old('end_date') }}" required>
                    <input class="leave-paper-control" style="left:66.9%;top:26.8%;width:30.6%;height:1.5%" type="number" name="number_of_days" min="0.01" max="365" step="0.01" inputmode="decimal" aria-label="Number of days" value="{{ old('number_of_days') }}" required>
                    <input class="leave-paper-control" style="left:19.85%;top:29.1%;width:36.3%;height:1.5%" type="date" name="return_date" aria-label="Return date" value="{{ old('return_date') }}" required>

                    <span class="leave-paper-patch" style="left:2.4%;top:33.45%;width:11%;height:1.8%" aria-hidden="true"></span>
                    <textarea class="leave-paper-reason" style="left:2.55%;top:33.65%;width:94.8%;height:6.25%" name="reason" aria-label="Reason for leave or overtime" maxlength="3000" required>{{ old('reason') }}</textarea>

                    <input class="leave-paper-control" style="left:46.2%;top:41.5%;width:19.5%;height:1.5%" type="tel" name="urgent_contact_mobile" aria-label="Urgent contact mobile" maxlength="30" value="{{ old('urgent_contact_mobile', $profile['contact_number']) }}">
                    <input class="leave-paper-control" style="left:71.6%;top:41.5%;width:8.6%;height:1.5%" type="email" name="urgent_contact_email" aria-label="Urgent contact email" maxlength="150" value="{{ old('urgent_contact_email', $profile['email']) }}">

                    <span class="leave-paper-patch" style="left:2.4%;top:46%;width:12.5%;height:1.8%" aria-hidden="true"></span>
                    <span class="leave-paper-value leave-paper-signature-label" style="left:2.7%;top:46.25%;width:17%">{{ $profile['profile_type'] }}'s Signature</span>
                    <span class="leave-paper-value" style="left:23.25%;top:46.25%;width:43.5%">{{ $profile['employee_name'] }}</span>
                </div>
            </div>

            <div class="leave-paper-consent">
                <label>
                    <input type="checkbox" name="signature_confirmed" value="1" @checked(old('signature_confirmed')) required>
                    <span>I confirm that the information provided is accurate and I am submitting this request.</span>
                </label>
                <button class="leave-submit-button" type="submit">Submit leave request</button>
            </div>
        </form>
    @else
        <section class="leave-history-section" aria-labelledby="leave-history-title">
            <header class="leave-history-heading">
                <div>
                    <p class="leave-eyebrow">YOUR SUBMISSIONS</p>
                    <h2 id="leave-history-title">My leave requests</h2>
                    <p>Track each request and keep a copy of the form you submitted.</p>
                </div>
                <a class="leave-history-new-button" href="{{ route('employee.leaves', ['tab' => 'file']) }}">+ New request</a>
            </header>

            @if ($leaveRequests->isEmpty())
                <div class="leave-empty-state">
                    <span aria-hidden="true">◷</span>
                    <h3>No leave requests yet</h3>
                    <p>When you file a request, its status and PDF copy will appear here.</p>
                    <a href="{{ route('employee.leaves', ['tab' => 'file']) }}">Create a leave request</a>
                </div>
            @else
                <div class="leave-submission-list">
                    @foreach ($leaveRequests as $leaveRequest)
                        @php
                            $isFinal = in_array($leaveRequest->status, ['Approved', 'Disapproved'], true);
                            $isUnderReview = $leaveRequest->status === 'Under Review';
                            $statusLabel = match ($leaveRequest->status) {
                                'Under Review' => 'Under review',
                                'Approved' => 'Approved',
                                'Disapproved' => 'Disapproved',
                                default => 'Submitted to HR',
                            };
                        @endphp
                        <article class="leave-submission-card" id="leave-request-{{ $leaveRequest->id }}">
                            <div class="leave-submission-main">
                                <div class="leave-submission-icon" aria-hidden="true">{{ $leaveRequest->leave_type === 'Sick' ? '+' : '◷' }}</div>
                                <div class="leave-submission-copy">
                                    <div class="leave-submission-title">
                                        <h3>{{ $leaveRequest->leave_type }} leave</h3>
                                        <span class="leave-status-badge {{ strtolower(str_replace(' ', '-', $leaveRequest->status)) }}">{{ $statusLabel }}</span>
                                    </div>
                                    <p>{{ $leaveRequest->start_date->format('M j, Y') }} – {{ $leaveRequest->end_date->format('M j, Y') }} <span>·</span> {{ $leaveRequest->number_of_days }} {{ (float) $leaveRequest->number_of_days === 1.0 ? 'day' : 'days' }}</p>
                                    <small>Filed {{ $leaveRequest->date_filed->format('M j, Y') }} · {{ $leaveRequest->pay_type }}</small>
                                </div>
                            </div>
                            <div class="leave-submission-actions">
                                <a class="leave-download-button" href="{{ route('employee.leaves.download', $leaveRequest->id) }}">Download PDF</a>
                                <details class="leave-progress">
                                    <summary>Track request</summary>
                                    <ol class="leave-progress-steps">
                                        <li class="complete">
                                            <span></span>
                                            <div><strong>Submitted</strong><small>Sent to HR and the Super Admin · {{ $leaveRequest->created_at->format('M j, Y g:i A') }}</small></div>
                                        </li>
                                        <li class="{{ $isUnderReview || $isFinal ? 'complete' : 'current' }}">
                                            <span></span>
                                            <div><strong>{{ $isUnderReview ? 'Under review' : 'HR review' }}</strong><small>{{ $isFinal ? 'Review completed' : ($isUnderReview ? 'Your request is being reviewed.' : 'Waiting for the review process to begin.') }}</small></div>
                                        </li>
                                        <li class="{{ $isFinal ? 'complete' : '' }}">
                                            <span></span>
                                            <div>
                                                <strong>{{ $isFinal ? $statusLabel : 'Decision' }}</strong>
                                                <small>{{ $isFinal ? 'Updated '.($leaveRequest->reviewed_at?->format('M j, Y g:i A') ?? 'by the reviewer') : 'A decision will appear here when available.' }}</small>
                                            </div>
                                        </li>
                                    </ol>
                                    @if ($leaveRequest->review_remarks)
                                        <p class="leave-review-remarks"><strong>Reviewer remarks:</strong> {{ $leaveRequest->review_remarks }}</p>
                                    @endif
                                </details>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</x-admin-layout>
