<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CompanyHoliday;
use App\Models\LeaveRequestSubmission;
use App\Models\User;
use App\Services\LeaveEntitlementService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveEntitlementService $entitlements)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        $profile = $this->profileFor($user);
        $this->applyLegacyClassification($user, $profile);
        $tab = $request->query('tab', 'file');
        abort_unless(in_array($tab, ['file', 'history'], true), 404);

        return view('auth.employee-leaves', [
            'profile' => $profile,
            'balance' => $this->entitlements->currentBalance($user),
            'tab' => $tab,
            'leaveRequests' => $user->leaveRequestSubmissions()
                ->with(['reviewedBy', 'cancellationReviewedBy'])
                ->latest('date_filed')
                ->latest('id')
                ->get(),
            'companyHolidayDates' => CompanyHoliday::query()
                ->pluck('holiday_date')
                ->map(fn ($date): string => (string) $date)
                ->all(),
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);
        $profile = $this->profileFor($user);
        $this->applyLegacyClassification($user, $profile);

        if (! $user->worker_classification || ! $user->classification_effective_date) {
            return response()->json([
                'message' => 'HR must set your worker classification and effective date before you can submit a leave request.',
            ], 422);
        }

        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'day_portion' => ['required', 'in:full,half'],
            'leave_type' => ['required', 'in:Vacation,Sick,Overtime Offset'],
            'pay_type' => ['required', 'in:Paid,Unpaid'],
        ]);
        if (Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) > 365) {
            return response()->json(['message' => 'A leave request cannot cover more than 366 calendar dates.'], 422);
        }

        if ($data['day_portion'] === 'half' && $data['start_date'] !== $data['end_date']) {
            return response()->json(['message' => 'A half-day request must use one date.'], 422);
        }

        $holidayDates = CompanyHoliday::query()
            ->whereBetween('holiday_date', [$data['start_date'], $data['end_date']])
            ->pluck('holiday_date')
            ->map(fn ($date): string => (string) $date)
            ->all();
        $allocations = $this->entitlements->workingDayAllocations(
            $data['start_date'],
            $data['end_date'],
            $holidayDates,
            $data['day_portion'],
        );

        if ($allocations === []) {
            return response()->json([
                'message' => 'The selected dates contain no working days after weekends and company holidays are excluded.',
            ], 422);
        }

        $preview = $this->entitlements->preview(
            $user,
            $data['leave_type'],
            $data['pay_type'],
            $allocations,
        );

        return response()->json($preview);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        $data = $request->validate([
            'leave_type' => ['required', 'in:Vacation,Sick,Overtime Offset'],
            'pay_type' => ['required', 'in:Paid,Unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'day_portion' => ['required', 'in:full,half'],
            'return_date' => ['required', 'date', 'after:end_date'],
            'reason' => ['required', 'string', 'max:3000'],
            'urgent_contact_mobile' => ['nullable', 'string', 'max:30'],
            'urgent_contact_email' => ['nullable', 'email', 'max:150'],
            'signature_confirmed' => ['accepted'],
        ]);
        if (Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) > 365) {
            throw ValidationException::withMessages([
                'end_date' => 'A leave request cannot cover more than 366 calendar dates.',
            ]);
        }
        $returnHolidayDates = CompanyHoliday::query()
            ->where('holiday_date', '>', $data['end_date'])
            ->pluck('holiday_date')
            ->map(fn ($date): string => (string) $date)
            ->all();
        $expectedReturnDate = $this->entitlements->nextWorkingDay($data['end_date'], $returnHolidayDates);
        if (Carbon::parse($data['return_date'])->toDateString() !== $expectedReturnDate) {
            throw ValidationException::withMessages([
                'return_date' => 'Return date must be the next working day after your leave ends (weekends and company holidays are excluded).',
            ]);
        }

        $profile = $this->profileFor($user);
        $this->applyLegacyClassification($user, $profile);
        if (! $user->worker_classification || ! $user->classification_effective_date) {
            throw ValidationException::withMessages([
                'classification' => 'HR must set your worker classification and effective date before you can submit a leave request.',
            ]);
        }

        if ($data['day_portion'] === 'half' && $data['start_date'] !== $data['end_date']) {
            throw ValidationException::withMessages([
                'day_portion' => 'A half-day request must use one date.',
            ]);
        }

        $holidayDates = CompanyHoliday::query()
            ->whereBetween('holiday_date', [$data['start_date'], $data['end_date']])
            ->pluck('holiday_date')
            ->map(fn ($date): string => (string) $date)
            ->all();
        $allocations = $this->entitlements->workingDayAllocations(
            $data['start_date'],
            $data['end_date'],
            $holidayDates,
            $data['day_portion'],
        );
        if ($allocations === []) {
            throw ValidationException::withMessages([
                'start_date' => 'The selected dates contain no working days after weekends and company holidays are excluded.',
            ]);
        }

        $submission = DB::transaction(function () use ($user, $profile, $data, $allocations): LeaveRequestSubmission {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->applyLegacyClassification($lockedUser, $profile);
            if (! $lockedUser->worker_classification || ! $lockedUser->classification_effective_date) {
                throw ValidationException::withMessages([
                    'classification' => 'HR must set your worker classification and effective date before you can submit a leave request.',
                ]);
            }

            $preview = $this->entitlements->preview(
                $lockedUser,
                $data['leave_type'],
                $data['pay_type'],
                $allocations,
            );
            if ($preview['over_limit']) {
                throw ValidationException::withMessages([
                    'leave_allowance' => 'This request exceeds your remaining paid leave allowance and cannot be submitted.',
                ]);
            }

            return LeaveRequestSubmission::create([
                'user_id' => $lockedUser->id,
                'profile_type' => $profile['profile_type'],
                'employee_number' => $profile['employee_number'],
                'employee_name' => $profile['employee_name'],
                'designation' => $profile['designation'],
                'department' => $profile['department'],
                'employment_status' => $lockedUser->worker_classification,
                'worker_classification' => $lockedUser->worker_classification,
                'classification_effective_date' => $lockedUser->classification_effective_date,
                'leave_type' => $data['leave_type'],
                'pay_type' => $data['pay_type'],
                'date_filed' => now()->toDateString(),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'number_of_days' => $preview['days'],
                'day_portion' => $data['day_portion'],
                'day_allocations' => $allocations,
                'return_date' => $data['return_date'],
                'reason' => $data['reason'],
                'urgent_contact_mobile' => $data['urgent_contact_mobile'] ?? null,
                'urgent_contact_email' => $data['urgent_contact_email'] ?? null,
                'signature_name' => $profile['employee_name'],
                'signature_confirmed' => true,
                'status' => 'Submitted',
            ]);
        });

        return redirect()
            ->route('employee.leaves', ['tab' => 'history'])
            ->with('status', 'Your leave request was submitted to HR and the Super Admin.')
            ->with('submittedLeaveRequest', $submission->id);
    }

    public function requestCancellation(Request $request, int $leaveRequest): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        DB::transaction(function () use ($user, $leaveRequest): void {
            $submission = $user->leaveRequestSubmissions()
                ->lockForUpdate()
                ->findOrFail($leaveRequest);

            abort_unless(
                in_array($submission->status, ['Submitted', 'Under Review', 'Approved'], true),
                409,
                'This leave request cannot be cancelled.',
            );
            abort_unless($submission->cancellation_status === null, 409, 'A cancellation request has already been made.');
            if ($submission->start_date->lte(today())) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Leave can only be cancelled before its start date.',
                ]);
            }

            $submission->update([
                'cancellation_status' => 'Requested',
                'cancellation_requested_at' => now(),
                'cancellation_reviewed_at' => null,
                'cancellation_reviewed_by' => null,
                'cancellation_remarks' => null,
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'event_key' => 'leave_request.cancellation_requested',
                'entity_type' => 'leave_request',
                'entity_id' => (string) $submission->id,
            ]);
        });

        return redirect()
            ->route('employee.leaves', ['tab' => 'history'])
            ->with('status', 'Your cancellation request was sent to HR. The leave remains active until HR approves it.');
    }

    public function download(Request $request, int $leaveRequest): Response
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        $submission = $user->leaveRequestSubmissions()
            ->with('reviewedBy')
            ->findOrFail($leaveRequest);
        $reviewBalanceImpact = $submission->review_balance_snapshot;
        if (in_array($submission->status, ['Approved', 'Disapproved'], true)
            && ! is_array($reviewBalanceImpact)) {
            $reviewBalanceImpact = $this->entitlements->reviewBalanceImpacts($user, $submission);
        }
        $templateImagePath = public_path('images/leave-request-template.jpg');
        abort_unless(is_readable($templateImagePath), 500, 'The leave request form template is unavailable.');

        $templateImage = file_get_contents($templateImagePath);
        abort_if($templateImage === false, 500, 'The leave request form template could not be read.');

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $renderer = new Dompdf($options);
        $renderer->loadHtml(view('auth.leave-request-pdf', [
            'leaveRequest' => $submission,
            'reviewBalanceImpact' => $reviewBalanceImpact,
            'templateImage' => 'data:image/jpeg;base64,'.base64_encode($templateImage),
        ])->render());
        $renderer->setPaper('A4', 'portrait');
        $renderer->render();

        return response($renderer->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="leave-request-'.$submission->id.'.pdf"',
        ]);
    }

    public function adminIndex(): View
    {
        abort_unless(auth()->user()->hasPermission('leave_requests.view'), 403);

        $leaveRequests = LeaveRequestSubmission::query()
            ->with(['user', 'reviewedBy', 'cancellationReviewedBy'])
            ->latest('date_filed')
            ->latest('id')
            ->paginate(20);
        $leaveRequests->getCollection()->each(function (LeaveRequestSubmission $submission): void {
            if (in_array($submission->status, ['Submitted', 'Under Review'], true)
                && $submission->cancellation_status !== 'Requested') {
                $submission->setAttribute(
                    'review_balance_impacts',
                    $this->entitlements->reviewBalanceImpacts($submission->user, $submission),
                );
            }
        });

        return view('admin.leaves', [
            'leaveRequests' => $leaveRequests,
            'submittedCount' => LeaveRequestSubmission::where('status', 'Submitted')
                ->where(fn ($query) => $query->whereNull('cancellation_status')->orWhere('cancellation_status', '!=', 'Requested'))
                ->count(),
            'underReviewCount' => LeaveRequestSubmission::where('status', 'Under Review')
                ->where(fn ($query) => $query->whereNull('cancellation_status')->orWhere('cancellation_status', '!=', 'Requested'))
                ->count(),
            'cancellationCount' => LeaveRequestSubmission::where('cancellation_status', 'Requested')->count(),
            'decidedCount' => LeaveRequestSubmission::whereIn('status', ['Approved', 'Disapproved', 'Cancelled'])->count(),
            'holidays' => CompanyHoliday::query()->orderBy('holiday_date')->get(),
            'canManageHolidays' => auth()->user()->hasPermission('employees.manage'),
            'canReviewLeaves' => auth()->user()->hasPermission('leave_requests.approve'),
        ]);
    }

    public function approve(Request $request, int $leaveRequest): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('leave_requests.approve'), 403);
        $data = $request->validate([
            'pay_type' => ['required', 'in:Paid,Unpaid'],
            'review_remarks' => ['nullable', 'string', 'max:3000'],
        ]);

        return $this->decide(
            $request,
            $leaveRequest,
            'Approved',
            $data['pay_type'],
            isset($data['review_remarks']) ? trim($data['review_remarks']) : null,
        );
    }

    public function disapprove(Request $request, int $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'review_remarks' => ['required', 'string', 'max:3000'],
        ]);

        return $this->decide(
            $request,
            $leaveRequest,
            'Disapproved',
            null,
            trim($data['review_remarks']),
        );
    }

    public function approveCancellation(Request $request, int $leaveRequest): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('leave_requests.approve'), 403);
        $data = $request->validate([
            'cancellation_remarks' => ['nullable', 'string', 'max:3000'],
        ]);

        return $this->reviewCancellation(
            $request,
            $leaveRequest,
            'Approved',
            isset($data['cancellation_remarks']) ? trim($data['cancellation_remarks']) : null,
        );
    }

    public function denyCancellation(Request $request, int $leaveRequest): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('leave_requests.approve'), 403);
        $data = $request->validate([
            'cancellation_remarks' => ['required', 'string', 'max:3000'],
        ]);

        return $this->reviewCancellation(
            $request,
            $leaveRequest,
            'Denied',
            trim($data['cancellation_remarks']),
        );
    }

    private function reviewCancellation(
        Request $request,
        int $leaveRequest,
        string $decision,
        ?string $remarks,
    ): RedirectResponse {
        abort_unless($request->user()->hasPermission('leave_requests.approve'), 403);

        DB::transaction(function () use ($request, $leaveRequest, $decision, $remarks): void {
            $submission = LeaveRequestSubmission::query()
                ->lockForUpdate()
                ->findOrFail($leaveRequest);
            abort_unless($submission->cancellation_status === 'Requested', 409);
            abort_unless(
                in_array($submission->status, ['Submitted', 'Under Review', 'Approved'], true),
                409,
                'This leave request is no longer eligible for cancellation.',
            );

            User::query()->lockForUpdate()->findOrFail($submission->user_id);
            if ($decision === 'Approved' && $submission->start_date->lte(today())) {
                throw ValidationException::withMessages([
                    'cancellation' => 'A cancellation can only be approved before the leave start date.',
                ]);
            }

            $reviewedAt = now();
            $submission->update([
                'status' => $decision === 'Approved' ? 'Cancelled' : $submission->status,
                'cancellation_status' => $decision,
                'cancellation_reviewed_at' => $reviewedAt,
                'cancellation_reviewed_by' => $request->user()->id,
                'cancellation_remarks' => $remarks,
            ]);
            AuditLog::create([
                'actor_user_id' => $request->user()->id,
                'event_key' => $decision === 'Approved'
                    ? 'leave_request.cancellation_approved'
                    : 'leave_request.cancellation_denied',
                'entity_type' => 'leave_request',
                'entity_id' => (string) $submission->id,
            ]);
        });

        return back()->with(
            'status',
            $decision === 'Approved'
                ? 'Cancellation approved. The leave has been removed and any reserved paid leave is available again.'
                : 'Cancellation denied. The leave request remains active.',
        );
    }

    private function decide(
        Request $request,
        int $leaveRequest,
        string $status,
        ?string $reviewedPayType,
        ?string $remarks,
    ): RedirectResponse {
        abort_unless($request->user()->hasPermission('leave_requests.approve'), 403);

        DB::transaction(function () use ($request, $leaveRequest, $status, $reviewedPayType, $remarks): void {
            $submission = LeaveRequestSubmission::query()
                ->lockForUpdate()
                ->findOrFail($leaveRequest);
            abort_unless(in_array($submission->status, ['Submitted', 'Under Review'], true), 409);
            abort_unless($submission->cancellation_status !== 'Requested', 409, 'Resolve the cancellation request first.');

            $user = User::query()->lockForUpdate()->findOrFail($submission->user_id);
            $balanceImpact = $this->entitlements->reviewBalanceImpacts($user, $submission);
            if ($status === 'Approved' && $reviewedPayType === 'Paid'
                && in_array($submission->leave_type, ['Vacation', 'Sick'], true)) {
                if (! $balanceImpact) {
                    throw ValidationException::withMessages([
                        'pay_type' => 'A paid leave balance cannot be calculated until the worker classification is set.',
                    ]);
                }

                if ($balanceImpact['over_limit']) {
                    throw ValidationException::withMessages([
                        'pay_type' => 'Approving this with pay would exceed the available leave allowance by '
                            .$balanceImpact['over_by'].' days. Choose without pay or disapprove the request.',
                    ]);
                }
            }

            $reviewedAt = now();
            $submission->update([
                'status' => $status,
                'review_remarks' => $remarks,
                'reviewed_at' => $reviewedAt,
                'reviewed_pay_type' => $reviewedPayType,
                'reviewed_by' => $request->user()->id,
                'review_balance_snapshot' => $balanceImpact,
            ]);
            AuditLog::create([
                'actor_user_id' => $request->user()->id,
                'event_key' => $status === 'Approved' ? 'leave_request.approved' : 'leave_request.disapproved',
                'entity_type' => 'leave_request',
                'entity_id' => (string) $submission->id,
            ]);
        });

        return back()->with(
            'status',
            $status === 'Approved'
                ? 'Leave request approved.'
                : 'Leave request disapproved. Its reserved days are available again.',
        );
    }

    private function authorizeEmployeeSelfService(User $user): void
    {
        abort_unless(
            $user->hasPermission('leave_requests.self_manage')
                && $user->roles()->whereIn('slug', ['employee', 'intern'])->exists(),
            403,
        );
    }

    private function profileFor(User $user): array
    {
        $user->loadMissing(['department', 'employee.department', 'intern.department']);

        $employee = $user->employee;
        $intern = $user->intern;
        $isIntern = $user->worker_classification
            ? $user->worker_classification === 'Intern'
            : ($intern !== null || $employee?->employment_type === 'Internship');
        $name = trim((string) ($intern?->intern_name ?? $employee?->full_name ?? ''));
        if ($name === '') {
            $name = trim(implode(' ', array_filter([
                $employee?->first_name,
                $employee?->middle_name,
                $employee?->last_name,
            ]))) ?: $user->name;
        }
        $department = $intern?->department?->department_name
            ?? $employee?->department?->department_name
            ?? $user->department?->department_name;

        return [
            'profile_type' => $isIntern ? 'Intern' : 'Employee',
            'employee_number' => $intern?->intern_no ?? $employee?->employee_no,
            'employee_name' => $name,
            'designation' => $intern?->designation ?? $intern?->position ?? $employee?->position,
            'department' => $department,
            'employment_status' => $user->worker_classification ?? ($isIntern ? 'Intern' : null),
            'classification' => $user->worker_classification ?? ($isIntern ? 'Intern' : null),
            'classification_effective_date' => $user->classification_effective_date
                ?? $intern?->internship_start_date
                ?? $employee?->hire_date,
            'contact_number' => $intern?->contact_number
                ?? $employee?->gpcci_mobile_number
                ?? $employee?->contact_number,
            'email' => $user->email,
        ];
    }

    private function applyLegacyClassification(User $user, array $profile): void
    {
        if (! $user->worker_classification && $profile['classification']) {
            $user->worker_classification = $profile['classification'];
            $user->classification_effective_date = $profile['classification_effective_date'];
        }
    }
}
