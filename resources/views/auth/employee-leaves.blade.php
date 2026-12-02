<x-admin-layout title="Leaves">
    <section class="sa-head">
        <h1>LEAVES</h1>
        <strong>{{ $profile['profile_type'] }} leave requests</strong>
    </section>

    <header class="leave-page-heading">
        <div>
            <p class="leave-eyebrow">EMPLOYEE SELF-SERVICE</p>
            <h2>Leave, made clearer.</h2>
            <p>Submit a request and follow its status from your workspace.</p>
        </div>
        <div class="leave-page-heading-mark" aria-hidden="true">✦</div>
    </header>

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
        <div class="leave-form-layout">
            <section class="sa-card leave-form-card" aria-labelledby="leave-form-title">
                <div class="leave-section-heading">
                    <div>
                        <p class="leave-eyebrow">REQUEST DETAILS</p>
                        <h2 id="leave-form-title">Leave request form</h2>
                        <p>Fields marked <span class="leave-required">*</span> are required.</p>
                    </div>
                    <span class="leave-date-filed">Filed {{ now()->format('M j, Y') }}</span>
                </div>

                @if ($errors->any())
                    <div class="leave-form-errors" role="alert">
                        <strong>Please check the form and correct the highlighted information.</strong>
                    </div>
                @endif

                <form method="POST" action="{{ route('employee.leaves.store') }}" class="leave-form">
                    @csrf

                    <section class="leave-form-section" aria-labelledby="leave-identity-title">
                        <div class="leave-form-section-heading">
                            <span>01</span>
                            <div>
                                <h3 id="leave-identity-title">Your details</h3>
                                <p>These details are taken from your HRIS profile.</p>
                            </div>
                        </div>
                        <dl class="leave-identity-grid">
                            <div><dt>{{ $profile['profile_type'] }} name</dt><dd>{{ $profile['employee_name'] }}</dd></div>
                            <div><dt>{{ $profile['profile_type'] }} number</dt><dd>{{ $profile['employee_number'] ?: 'Not on file' }}</dd></div>
                            <div><dt>Designation</dt><dd>{{ $profile['designation'] ?: 'Not on file' }}</dd></div>
                            <div><dt>Department</dt><dd>{{ $profile['department'] ?: 'Not on file' }}</dd></div>
                            <div><dt>Employment status</dt><dd>{{ $profile['employment_status'] ?: 'Not on file' }}</dd></div>
                            <div><dt>Official email</dt><dd>{{ $profile['email'] }}</dd></div>
                        </dl>
                    </section>

                    <section class="leave-form-section" aria-labelledby="leave-type-title">
                        <div class="leave-form-section-heading">
                            <span>02</span>
                            <div>
                                <h3 id="leave-type-title">Type of leave</h3>
                                <p>Choose the leave category and whether it is paid or unpaid.</p>
                            </div>
                        </div>
                        <div class="leave-field-grid">
                            <div class="leave-field">
                                <label for="leave-type">Leave category <span class="leave-required">*</span></label>
                                <select id="leave-type" name="leave_type" required>
                                    <option value="">Select a category</option>
                                    @foreach (['Vacation', 'Sick', 'Overtime Offset'] as $leaveType)
                                        <option value="{{ $leaveType }}" @selected(old('leave_type') === $leaveType)>{{ $leaveType }}</option>
                                    @endforeach
                                </select>
                                @error('leave_type') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                            <fieldset class="leave-field leave-choice-field">
                                <legend>Pay type <span class="leave-required">*</span></legend>
                                <div class="leave-choice-row">
                                    @foreach (['Paid', 'Unpaid'] as $payType)
                                        <label class="leave-choice">
                                            <input type="radio" name="pay_type" value="{{ $payType }}" @checked(old('pay_type') === $payType) required>
                                            <span>{{ $payType }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('pay_type') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </fieldset>
                        </div>
                    </section>

                    <section class="leave-form-section" aria-labelledby="leave-dates-title">
                        <div class="leave-form-section-heading">
                            <span>03</span>
                            <div>
                                <h3 id="leave-dates-title">Coverage and return</h3>
                                <p>Enter the dates and total leave days for your request.</p>
                            </div>
                        </div>
                        <div class="leave-field-grid leave-date-grid">
                            <div class="leave-field">
                                <label for="leave-start-date">First day of leave <span class="leave-required">*</span></label>
                                <input id="leave-start-date" type="date" name="start_date" value="{{ old('start_date') }}" required>
                                @error('start_date') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                            <div class="leave-field">
                                <label for="leave-end-date">Last day of leave <span class="leave-required">*</span></label>
                                <input id="leave-end-date" type="date" name="end_date" value="{{ old('end_date') }}" required>
                                @error('end_date') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                            <div class="leave-field">
                                <label for="leave-days">Number of days <span class="leave-required">*</span></label>
                                <input id="leave-days" type="number" name="number_of_days" min="0.01" max="365" step="0.01" inputmode="decimal" value="{{ old('number_of_days') }}" placeholder="e.g. 1 or 2.5" required>
                                @error('number_of_days') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                            <div class="leave-field">
                                <label for="leave-return-date">Return to work <span class="leave-required">*</span></label>
                                <input id="leave-return-date" type="date" name="return_date" value="{{ old('return_date') }}" required>
                                @error('return_date') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                        </div>
                    </section>

                    <section class="leave-form-section" aria-labelledby="leave-reason-title">
                        <div class="leave-form-section-heading">
                            <span>04</span>
                            <div>
                                <h3 id="leave-reason-title">Reason and urgent contact</h3>
                                <p>Urgent contact details are optional and used only if needed.</p>
                            </div>
                        </div>
                        <div class="leave-field">
                            <label for="leave-reason">Reason for leave <span class="leave-required">*</span></label>
                            <textarea id="leave-reason" name="reason" rows="4" maxlength="3000" placeholder="Briefly explain your request" required>{{ old('reason') }}</textarea>
                            @error('reason') <small class="leave-field-error">{{ $message }}</small> @enderror
                        </div>
                        <div class="leave-field-grid">
                            <div class="leave-field">
                                <label for="leave-urgent-mobile">Urgent contact mobile</label>
                                <input id="leave-urgent-mobile" type="tel" name="urgent_contact_mobile" maxlength="30" value="{{ old('urgent_contact_mobile', $profile['contact_number']) }}" placeholder="Mobile number">
                                @error('urgent_contact_mobile') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                            <div class="leave-field">
                                <label for="leave-urgent-email">Urgent contact email</label>
                                <input id="leave-urgent-email" type="email" name="urgent_contact_email" maxlength="150" value="{{ old('urgent_contact_email', $profile['email']) }}" placeholder="Email address">
                                @error('urgent_contact_email') <small class="leave-field-error">{{ $message }}</small> @enderror
                            </div>
                        </div>
                    </section>

                    <section class="leave-signature-section" aria-labelledby="leave-signature-title">
                        <div>
                            <p class="leave-eyebrow">ELECTRONIC SIGNATURE</p>
                            <h3 id="leave-signature-title">{{ $profile['employee_name'] }}</h3>
                            <p>Confirming below applies your name as your signature to this request.</p>
                        </div>
                        <label class="leave-confirmation">
                            <input type="checkbox" name="signature_confirmed" value="1" @checked(old('signature_confirmed')) required>
                            <span>I confirm that the information provided is accurate and I am submitting this request.</span>
                        </label>
                        @error('signature_confirmed') <small class="leave-field-error">{{ $message }}</small> @enderror
                    </section>

                    <div class="leave-form-footer">
                        <p>Your request will be sent to HR and the Super Admin. Their review process will be shown here as it progresses.</p>
                        <button class="leave-submit-button" type="submit">Submit leave request <span aria-hidden="true">→</span></button>
                    </div>
                </form>
            </section>

            <aside class="leave-info-card">
                <span class="leave-info-icon" aria-hidden="true">✓</span>
                <p class="leave-eyebrow">WHAT HAPPENS NEXT</p>
                <h2>Your request, in one place.</h2>
                <p>After you submit, HR and the Super Admin can review your request. Check <strong>My requests</strong> any time for the latest status and to download a copy of your form.</p>
                <a href="{{ route('employee.leaves', ['tab' => 'history']) }}">View my requests <span aria-hidden="true">→</span></a>
            </aside>
        </div>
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
