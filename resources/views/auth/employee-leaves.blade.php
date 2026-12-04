<x-admin-layout title="Leaves">
    <section class="sa-head">
        <h1>LEAVES</h1>
        <strong>{{ $profile['profile_type'] }} leave requests</strong>
    </section>

    @if (session('status'))
        <p class="leave-flash" role="status">{{ session('status') }}</p>
    @endif
    @if ($tab === 'history' && $errors->any())
        <div class="leave-form-errors" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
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
        @if (! $profile['classification'] || ! $profile['classification_effective_date'])
            <div class="leave-form-errors" role="status">
                HR must set your worker classification and effective date before you can submit a leave request.
            </div>
        @else
        <section class="leave-entitlement-card" aria-label="Available paid leave">
            <div><span>PAID VACATION &amp; SICK LEAVE</span><strong>{{ number_format($balance['remaining'], 2) }} <small>days remaining</small></strong></div>
            <p>
                {{ $profile['classification'] }} allowance: {{ number_format($balance['entitlement'], 2) }} days for {{ $balance['period_label'] }}.
                {{ number_format($balance['used'], 2) }} approved days used and {{ number_format($balance['reserved'], 2) }} days reserved by pending requests.
                @if ($balance['expired'])
                    This allowance period has ended.
                @endif
            </p>
        </section>
        <form method="POST" action="{{ route('employee.leaves.store') }}" class="leave-paper-form" data-preview-url="{{ route('employee.leaves.preview') }}">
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

                    @php
                        $employmentMarks = ['Regular' => 22.1, 'Probationary' => 36, 'Consultant' => 51.6, 'Intern' => 65.6];
                    @endphp
                    @if (isset($employmentMarks[$profile['classification']]))
                        <span class="leave-paper-mark" style="left:{{ $employmentMarks[$profile['classification']] }}%;top:18.55%" aria-label="{{ $profile['classification'] }} classification">X</span>
                    @endif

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
                    <input class="leave-paper-control" style="left:66.9%;top:26.8%;width:30.6%;height:1.5%" type="text" id="leave-number-of-days" aria-label="Calculated number of working days" value="—" readonly>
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

            <div class="leave-request-options">
                <label for="leave-day-portion">Request duration</label>
                <select id="leave-day-portion" name="day_portion">
                    <option value="full" @selected(old('day_portion', 'full') === 'full')>Full day</option>
                    <option value="half" @selected(old('day_portion') === 'half')>Half day (single date)</option>
                </select>
                <p id="leave-calculation-status" aria-live="polite">Working days exclude weekends and company holidays.</p>
                <p>Return date is the next working day after your leave, excluding weekends and company holidays.</p>
            </div>
            <div id="leave-limit-warning" class="leave-limit-warning" role="alert" hidden>
                <strong>This request exceeds your remaining paid leave allowance and cannot be submitted.</strong>
                <p data-warning-copy></p>
            </div>

            <div class="leave-paper-consent">
                <label>
                    <input type="checkbox" name="signature_confirmed" value="1" @checked(old('signature_confirmed')) required>
                    <span>I confirm that the information provided is accurate and I am submitting this request.</span>
                </label>
                <button class="leave-submit-button" type="submit">Submit leave request</button>
            </div>
        </form>
        <script>
            (() => {
                const form = document.querySelector('.leave-paper-form');
                if (!form) return;

                const startDate = form.elements.namedItem('start_date');
                const endDate = form.elements.namedItem('end_date');
                const returnDate = form.elements.namedItem('return_date');
                const dayPortion = form.elements.namedItem('day_portion');
                const dayCount = document.getElementById('leave-number-of-days');
                const status = document.getElementById('leave-calculation-status');
                const warning = document.getElementById('leave-limit-warning');
                const warningCopy = warning.querySelector('[data-warning-copy]');
                const submitButton = form.querySelector('button[type="submit"]');
                const companyHolidays = new Set(@json($companyHolidayDates));
                let requestController;
                let requestVersion = 0;

                const updateReturnDate = () => {
                    if (!endDate.value) return;
                    const date = new Date(`${endDate.value}T12:00:00`);
                    const formatDate = (value) => `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
                    date.setDate(date.getDate() + 1);
                    while (date.getDay() === 0 || date.getDay() === 6 || companyHolidays.has(formatDate(date))) {
                        date.setDate(date.getDate() + 1);
                    }
                    returnDate.value = formatDate(date);
                };

                const updatePreview = async () => {
                    if (!startDate.value || !endDate.value) return;
                    requestController?.abort();
                    requestController = new AbortController();
                    const version = ++requestVersion;
                    const query = new URLSearchParams({
                        start_date: startDate.value,
                        end_date: endDate.value,
                        day_portion: dayPortion.value,
                        leave_type: form.querySelector('input[name="leave_type"]:checked')?.value || '',
                        pay_type: form.querySelector('input[name="pay_type"]:checked')?.value || '',
                    });

                    try {
                        const response = await fetch(`${form.dataset.previewUrl}?${query}`, {
                            headers: { Accept: 'application/json' },
                            signal: requestController.signal,
                        });
                        const result = await response.json();
                        if (version !== requestVersion) return;
                        if (!response.ok) throw new Error(result.message || 'Could not calculate the selected dates.');

                        dayCount.value = new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(result.days);
                        status.textContent = `${result.days} working day${result.days === 1 ? '' : 's'}; weekends and company holidays are excluded.`;
                        warning.hidden = !result.over_limit;
                        submitButton.disabled = result.over_limit;
                        if (result.over_limit) {
                            const periods = result.breakdown
                                .map((period) => `${period.period_label}: ${period.requested} requested, ${period.remaining} available after approved and pending requests`)
                                .join('; ');
                            warningCopy.textContent = `You are requesting ${result.over_by} day${result.over_by === 1 ? '' : 's'} beyond your limit. ${periods}`;
                        }
                    } catch (error) {
                        if (error.name === 'AbortError') return;
                        if (version !== requestVersion) return;
                        dayCount.value = '—';
                        status.textContent = error.message;
                        warning.hidden = true;
                        submitButton.disabled = false;
                    }
                };

                [startDate, dayPortion].forEach((field) => field.addEventListener('change', updatePreview));
                endDate.addEventListener('change', () => {
                    updateReturnDate();
                    updatePreview();
                });
                form.querySelectorAll('input[name="leave_type"], input[name="pay_type"]')
                    .forEach((field) => field.addEventListener('change', updatePreview));
                updateReturnDate();
                updatePreview();
            })();
        </script>
        @endif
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
                            $isFinal = in_array($leaveRequest->status, ['Approved', 'Disapproved', 'Cancelled'], true);
                            $isUnderReview = $leaveRequest->status === 'Under Review';
                            $canRequestCancellation = in_array($leaveRequest->status, ['Submitted', 'Under Review', 'Approved'], true)
                                && $leaveRequest->cancellation_status === null
                                && $leaveRequest->start_date->isAfter(today());
                            $finalizedAt = $leaveRequest->status === 'Cancelled'
                                ? $leaveRequest->cancellation_reviewed_at
                                : $leaveRequest->reviewed_at;
                            $finalReviewer = $leaveRequest->status === 'Cancelled'
                                ? $leaveRequest->cancellationReviewedBy
                                : $leaveRequest->reviewedBy;
                            $statusLabel = match ($leaveRequest->status) {
                                'Under Review' => 'Under review',
                                'Approved' => 'Approved',
                                'Disapproved' => 'Disapproved',
                                'Cancelled' => 'Cancelled',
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
                                        @if ($leaveRequest->cancellation_status === 'Requested')
                                            <span class="leave-status-badge cancellation-requested">Cancellation awaiting HR</span>
                                        @endif
                                    </div>
                                    <p>{{ $leaveRequest->start_date->format('M j, Y') }} – {{ $leaveRequest->end_date->format('M j, Y') }} <span>·</span> {{ $leaveRequest->number_of_days }} {{ (float) $leaveRequest->number_of_days === 1.0 ? 'day' : 'days' }}</p>
                                    <small>
                                        Filed {{ $leaveRequest->date_filed->format('M j, Y') }} ·
                                        {{ in_array($leaveRequest->status, ['Approved', 'Cancelled'], true) ? 'Final pay type: '.($leaveRequest->reviewed_pay_type ?? $leaveRequest->pay_type) : 'Requested pay type: '.$leaveRequest->pay_type }}
                                    </small>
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
                                                <small>
                                                    {{ $isFinal ? 'Updated '.($finalizedAt?->format('M j, Y g:i A') ?? 'by the reviewer') : 'A decision will appear here when available.' }}
                                                    @if ($isFinal && $finalReviewer) · Reviewed by {{ $finalReviewer->name }}@endif
                                                </small>
                                            </div>
                                        </li>
                                    </ol>
                                    @if ($leaveRequest->cancellation_status === 'Requested')
                                        <p class="leave-cancellation-note">Your leave remains active and counts against your balance until HR approves cancellation.</p>
                                    @elseif ($leaveRequest->cancellation_status === 'Denied')
                                        <p class="leave-cancellation-note denied">HR declined the cancellation. Your leave request remains active.</p>
                                    @elseif ($leaveRequest->status === 'Cancelled')
                                        <p class="leave-cancellation-note">HR approved cancellation{{ $leaveRequest->cancellationReviewedBy ? ' · '.$leaveRequest->cancellationReviewedBy->name : '' }}. Any reserved paid leave is available again.</p>
                                    @elseif (in_array($leaveRequest->status, ['Submitted', 'Under Review', 'Approved'], true) && ! $canRequestCancellation)
                                        <p class="leave-cancellation-note denied">Leave can only be cancelled before its start date.</p>
                                    @endif
                                    @if ($leaveRequest->review_remarks)
                                        <p class="leave-review-remarks"><strong>Reviewer remarks:</strong> {{ $leaveRequest->review_remarks }}</p>
                                    @endif
                                    @if ($leaveRequest->cancellation_remarks)
                                        <p class="leave-review-remarks"><strong>Cancellation review:</strong> {{ $leaveRequest->cancellation_remarks }}</p>
                                    @endif
                                </details>
                                @if ($canRequestCancellation)
                                    <form method="POST" action="{{ route('employee.leaves.cancellation.request', $leaveRequest->id) }}" onsubmit="return confirm('Send HR a request to cancel this leave? It will remain active until HR approves.');">
                                        @csrf
                                        <button class="leave-cancel-button" type="submit">Request cancellation</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</x-admin-layout>
