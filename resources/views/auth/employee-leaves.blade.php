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
        <form method="POST" action="{{ route('employee.leaves.store') }}" class="leave-document">
            @csrf

            <header class="leave-document-header">
                <div class="leave-document-wordmark">
                    <strong>GPCCI</strong>
                    <span>AHK · GERMAN-PHILIPPINE</span>
                </div>
                <div class="leave-document-title">
                    <h2>LEAVE REQUEST FORM</h2>
                    <p>German-Philippine Chamber of Commerce and Industry</p>
                </div>
            </header>

            @if ($errors->any())
                <div class="leave-form-errors" role="alert">
                    <strong>Please check the form and correct the highlighted information.</strong>
                </div>
            @endif

            <table class="leave-document-grid">
                <tbody>
                    <tr>
                        <td>
                            <span class="leave-document-label">{{ $profile['profile_type'] }} name</span>
                            <span class="leave-document-value">{{ $profile['employee_name'] }}</span>
                        </td>
                        <td>
                            <span class="leave-document-label">{{ $profile['profile_type'] }} no. / Date filed</span>
                            <span class="leave-document-value">{{ $profile['employee_number'] ?: '—' }} &nbsp; / &nbsp; {{ now()->format('F j, Y') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="leave-document-label">Designation</span>
                            <span class="leave-document-value">{{ $profile['designation'] ?: '—' }}</span>
                        </td>
                        <td>
                            <span class="leave-document-label">Department</span>
                            <span class="leave-document-value">{{ $profile['department'] ?: '—' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="leave-document-label">Employment status</span>
                            <span class="leave-document-value">{{ $profile['employment_status'] ?: '—' }}</span>
                        </td>
                        <td>
                            <span class="leave-document-label">Type of leave / Pay type <span class="leave-required">*</span></span>
                            <div class="leave-document-inline">
                                <select id="leave-type" name="leave_type" aria-label="Type of leave" required>
                                    <option value="">Select leave</option>
                                    @foreach (['Vacation', 'Sick', 'Overtime Offset'] as $leaveType)
                                        <option value="{{ $leaveType }}" @selected(old('leave_type') === $leaveType)>{{ $leaveType }}</option>
                                    @endforeach
                                </select>
                                <span aria-hidden="true">/</span>
                                <select id="pay-type" name="pay_type" aria-label="Pay type" required>
                                    <option value="">Select pay</option>
                                    @foreach (['Paid', 'Unpaid'] as $payType)
                                        <option value="{{ $payType }}" @selected(old('pay_type') === $payType)>{{ $payType }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('leave_type') <small class="leave-field-error">{{ $message }}</small> @enderror
                            @error('pay_type') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="leave-document-label">Coverage dates <span class="leave-required">*</span></span>
                            <div class="leave-document-inline">
                                <input id="leave-start-date" type="date" name="start_date" aria-label="First day of leave" value="{{ old('start_date') }}" required>
                                <span aria-hidden="true">–</span>
                                <input id="leave-end-date" type="date" name="end_date" aria-label="Last day of leave" value="{{ old('end_date') }}" required>
                            </div>
                            @error('start_date') <small class="leave-field-error">{{ $message }}</small> @enderror
                            @error('end_date') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </td>
                        <td>
                            <span class="leave-document-label">No. of days / Return date <span class="leave-required">*</span></span>
                            <div class="leave-document-inline">
                                <input id="leave-days" type="number" name="number_of_days" min="0.01" max="365" step="0.01" inputmode="decimal" aria-label="Number of days" value="{{ old('number_of_days') }}" placeholder="Days" required>
                                <span>days &nbsp; /</span>
                                <input id="leave-return-date" type="date" name="return_date" aria-label="Return date" value="{{ old('return_date') }}" required>
                            </div>
                            @error('number_of_days') <small class="leave-field-error">{{ $message }}</small> @enderror
                            @error('return_date') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <label class="leave-document-label" for="leave-urgent-mobile">Urgent contact mobile</label>
                            <input class="leave-document-input" id="leave-urgent-mobile" type="tel" name="urgent_contact_mobile" maxlength="30" value="{{ old('urgent_contact_mobile', $profile['contact_number']) }}">
                            @error('urgent_contact_mobile') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </td>
                        <td>
                            <label class="leave-document-label" for="leave-urgent-email">Urgent contact email</label>
                            <input class="leave-document-input" id="leave-urgent-email" type="email" name="urgent_contact_email" maxlength="150" value="{{ old('urgent_contact_email', $profile['email']) }}">
                            @error('urgent_contact_email') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </td>
                    </tr>
                </tbody>
            </table>

            <label class="leave-document-section-title" for="leave-reason">REASON FOR LEAVE / OVERTIME <span class="leave-required">*</span></label>
            <textarea class="leave-document-reason" id="leave-reason" name="reason" rows="4" maxlength="3000" required>{{ old('reason') }}</textarea>
            @error('reason') <small class="leave-field-error">{{ $message }}</small> @enderror

            <h3 class="leave-document-section-title">EMPLOYEE / INTERN CONFIRMATION</h3>
            <table class="leave-document-grid leave-confirmation-grid">
                <tbody>
                    <tr>
                        <td>
                            <span class="leave-document-label">Electronic signature</span>
                            <span class="leave-document-value">{{ $profile['employee_name'] }}</span>
                        </td>
                        <td>
                            <span class="leave-document-label">Confirmation <span class="leave-required">*</span></span>
                            <label class="leave-document-checkbox" for="signature-confirmed">
                                <input id="signature-confirmed" type="checkbox" name="signature_confirmed" value="1" @checked(old('signature_confirmed')) required>
                                <span>I confirm this request and the information provided.</span>
                            </label>
                            @error('signature_confirmed') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="leave-document-status">
                <strong>Request status:</strong> Not submitted · Filed {{ now()->format('F j, Y') }}
            </div>

            <h3 class="leave-document-section-title">FOR HR / IMMEDIATE SUPERIOR REVIEW</h3>
            <table class="leave-document-grid leave-review-grid">
                <tbody>
                    <tr>
                        <td>
                            <span class="leave-document-label">Leave balance / remarks</span>
                            <span class="leave-review-space"></span>
                        </td>
                        <td>
                            <span class="leave-document-label">Approval</span>
                            <span class="leave-review-value">☐ Approved &nbsp; ☐ Disapproved</span>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="leave-review-value">Noted by: __________________________</span></td>
                        <td><span class="leave-review-value">Approved by: __________________________</span></td>
                    </tr>
                </tbody>
            </table>

            <footer class="leave-document-footer">
                <button class="leave-submit-button" type="submit">Submit leave request</button>
            </footer>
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
