<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CompanyHoliday;
use App\Models\Employee;
use App\Models\Intern;
use App\Models\LeaveRequestSubmission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeaveRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RoleAndPermissionSeeder)->run();
    }

    public function test_intern_leave_form_prefills_profile_information(): void
    {
        $internUser = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee');
        Intern::create([
            'intern_no' => 'INT-100',
            'intern_name' => 'Taylor Park',
            'designation' => 'Communications Intern',
            'email' => $internUser->email,
            'internship_start_date' => '2026-01-01',
            'contact_number' => '09171234567',
            'user_id' => $internUser->id,
        ]);

        $this->actingAs($internUser)->get(route('employee.leaves'))
            ->assertOk()
            ->assertSee('Taylor Park')
            ->assertSee('INT-100')
            ->assertSee('Communications Intern')
            ->assertSee('Intern')
            ->assertSee('aria-label="Intern classification"', false)
            ->assertDontSee('name="employment_status"', false)
            ->assertSee('09171234567')
            ->assertSee('aria-label="Leave request form"', false)
            ->assertSee('leave-request-template.jpg')
            ->assertSee('aria-label="Reason for leave or overtime"', false)
            ->assertSee('New request')
            ->assertSee('My requests')
            ->assertSee('href="'.route('employee.leaves').'"', false);
    }

    public function test_employee_can_submit_a_request_and_download_their_pdf_copy(): void
    {
        $employee = Employee::create([
            'employee_no' => 'EMP-105',
            'first_name' => 'Jamie',
            'last_name' => 'Rivera',
            'position' => 'HR Analyst',
            'employment_status' => 'Regular',
        ]);
        $employeeUser = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'employee_id' => $employee->id,
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-01-01',
        ]);

        $this->actingAs($employeeUser)
            ->withHeader('referer', route('employee.leaves', ['tab' => 'file']))
            ->post(route('employee.leaves.store'), [
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-11',
                'day_portion' => 'full',
                'return_date' => '2026-12-14',
                'reason' => 'Personal matters.',
                'urgent_contact_mobile' => '09171234567',
                'urgent_contact_email' => 'urgent@example.com',
                'signature_confirmed' => '1',
            ])
            ->assertRedirect(route('employee.leaves', ['tab' => 'history']))
            ->assertSessionHas('status', 'Your leave request was submitted to HR and the Super Admin.');

        $submission = LeaveRequestSubmission::firstOrFail();
        $this->assertSame($employeeUser->id, $submission->user_id);
        $this->assertSame('Jamie Rivera', $submission->employee_name);
        $this->assertSame('EMP-105', $submission->employee_number);
        $this->assertSame('HR Analyst', $submission->designation);
        $this->assertSame('Regular', $submission->employment_status);
        $this->assertSame('Regular', $submission->worker_classification);
        $this->assertSame(2.0, (float) $submission->number_of_days);
        $this->assertSame(['2026-12-10' => 1, '2026-12-11' => 1], $submission->day_allocations);
        $this->assertSame('Submitted', $submission->status);
        $this->assertTrue($submission->signature_confirmed);

        $this->actingAs($employeeUser)->get(route('employee.leaves', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Submitted to HR')
            ->assertSee('Track request')
            ->assertSee('Download PDF');

        $pdf = $this->actingAs($employeeUser)->get(route('employee.leaves.download', $submission->id));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_downloaded_pdf_includes_the_saved_leave_review(): void
    {
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee');
        $reviewer = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');
        $remarks = str_repeat('Approved after confirming coverage. ', 8);
        $submission = LeaveRequestSubmission::create([
            'user_id' => $employee->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Jamie Rivera',
            'employment_status' => 'Regular',
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-01-01',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-01-01',
            'start_date' => '2026-01-12',
            'end_date' => '2026-01-13',
            'number_of_days' => 2,
            'day_allocations' => ['2026-01-12' => 1, '2026-01-13' => 1],
            'return_date' => '2026-01-14',
            'reason' => 'Personal matters.',
            'signature_name' => 'Jamie Rivera',
            'signature_confirmed' => true,
            'status' => 'Approved',
            'review_remarks' => $remarks,
            'reviewed_at' => '2026-01-05 10:00:00',
            'reviewed_pay_type' => 'Unpaid',
            'reviewed_by' => $reviewer->id,
            'review_balance_snapshot' => [
                'used' => 3.0,
                'new_balance_with_pay' => 8.0,
                'new_balance_without_pay' => 10.0,
                'over_limit' => false,
                'over_by' => 0.0,
                'periods' => [],
            ],
        ]);

        $pdf = $this->actingAs($employee)->get(route('employee.leaves.download', $submission->id));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $html = view('auth.leave-request-pdf', [
            'leaveRequest' => $submission->load('reviewedBy'),
            'reviewBalanceImpact' => $submission->review_balance_snapshot,
            'templateImage' => 'data:image/jpeg;base64,'.base64_encode('template'),
        ])->render();

        $this->assertStringContainsString('Shared leave allowance', $html);
        $this->assertStringContainsString('3.00 days', $html);
        $this->assertStringContainsString('10.00 days', $html);
        $this->assertStringContainsString('style="top:181pt;left:209pt"', $html);
        $this->assertStringContainsString('aria-label="Approved"', $html);
        $this->assertStringContainsString('aria-label="Without pay"', $html);
        $this->assertStringContainsString('HR Manager', $html);
        $this->assertStringContainsString('Review remarks (continued)', $html);
        $this->assertStringContainsString($remarks, $html);
    }

    public function test_leave_submissions_are_visible_to_hr_but_private_to_the_owner(): void
    {
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee');
        $otherEmployee = $this->createUser('Taylor Park', 'taylor@example.com', 'employee');
        $hrManager = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');
        $submission = LeaveRequestSubmission::create([
            'user_id' => $employee->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Jamie Rivera',
            'leave_type' => 'Sick',
            'pay_type' => 'Unpaid',
            'date_filed' => now()->toDateString(),
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'number_of_days' => 1,
            'return_date' => '2026-12-11',
            'reason' => 'Medical appointment.',
            'signature_name' => 'Jamie Rivera',
            'signature_confirmed' => true,
            'status' => 'Submitted',
        ]);

        $this->actingAs($hrManager)->get(route('admin.leaves'))
            ->assertOk()
            ->assertSee('Jamie Rivera')
            ->assertSee('Medical appointment.')
            ->assertSee('REVIEW INBOX')
            ->assertSee('Approve')
            ->assertSee('Disapprove');

        $this->actingAs($employee)->get(route('employee.leaves.download', $submission->id))->assertOk();
        $this->actingAs($otherEmployee)->get(route('employee.leaves.download', $submission->id))->assertNotFound();
        $this->actingAs($employee)->get(route('admin.leaves'))->assertForbidden();
    }

    public function test_hr_or_super_admin_can_decide_and_disapproval_releases_reserved_leave(): void
    {
        $hrManager = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');
        $superAdmin = $this->createUser('Super Admin', 'admin@example.com', 'super-admin');
        $employee = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);
        $createPendingRequest = function (string $date, string $leaveType) use ($employee): LeaveRequestSubmission {
            return LeaveRequestSubmission::create([
                'user_id' => $employee->id,
                'profile_type' => 'Intern',
                'employee_name' => 'Taylor Intern',
                'worker_classification' => 'Intern',
                'classification_effective_date' => '2026-01-01',
                'leave_type' => $leaveType,
                'pay_type' => 'Paid',
                'date_filed' => '2026-01-01',
                'start_date' => $date,
                'end_date' => $date,
                'number_of_days' => 1,
                'day_allocations' => [$date => 1],
                'return_date' => Carbon::parse($date)->addDay()->toDateString(),
                'reason' => 'Personal leave.',
                'signature_name' => 'Taylor Intern',
                'signature_confirmed' => true,
                'status' => 'Submitted',
            ]);
        };
        $approvedRequest = $createPendingRequest('2026-01-05', 'Vacation');
        $disapprovedRequest = $createPendingRequest('2026-01-06', 'Sick');

        $this->actingAs($hrManager)
            ->post(route('admin.leaves.approve', $approvedRequest->id), ['pay_type' => 'Paid'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Leave request approved.');
        $this->actingAs($superAdmin)
            ->post(route('admin.leaves.disapprove', $disapprovedRequest->id), [
                'review_remarks' => 'Please reschedule due to staffing.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Leave request disapproved. Its reserved days are available again.');

        $this->assertSame('Approved', $approvedRequest->fresh()->status);
        $this->assertNotNull($approvedRequest->fresh()->reviewed_at);
        $this->assertSame('Disapproved', $disapprovedRequest->fresh()->status);
        $this->assertSame('Please reschedule due to staffing.', $disapprovedRequest->fresh()->review_remarks);
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'leave_request.approved',
            'entity_type' => 'leave_request',
            'entity_id' => (string) $approvedRequest->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'leave_request.disapproved',
            'entity_type' => 'leave_request',
            'entity_id' => (string) $disapprovedRequest->id,
        ]);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($employee, Carbon::parse('2026-01-10'));
        $this->assertSame(1.0, $balance['used']);
        $this->assertSame(0.0, $balance['reserved']);
        $this->assertSame(1.0, $balance['remaining']);

        $this->actingAs($employee)->get(route('employee.leaves', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Disapproved')
            ->assertSee('Please reschedule due to staffing.');
    }

    public function test_reviewer_can_change_pay_type_but_paid_approval_cannot_exceed_the_allowance(): void
    {
        $hrManager = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');
        $employee = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $employee->id,
            'profile_type' => 'Intern',
            'employee_name' => 'Taylor Intern',
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-01-01',
            'start_date' => '2026-01-05',
            'end_date' => '2026-01-06',
            'number_of_days' => 2,
            'day_allocations' => ['2026-01-05' => 1, '2026-01-06' => 1],
            'return_date' => '2026-01-07',
            'reason' => 'Previously approved leave.',
            'signature_name' => 'Taylor Intern',
            'signature_confirmed' => true,
            'status' => 'Approved',
            'reviewed_pay_type' => 'Paid',
            'reviewed_by' => $hrManager->id,
            'reviewed_at' => now(),
        ]);
        $pendingRequest = LeaveRequestSubmission::create([
            'user_id' => $employee->id,
            'profile_type' => 'Intern',
            'employee_name' => 'Taylor Intern',
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
            'leave_type' => 'Sick',
            'pay_type' => 'Paid',
            'date_filed' => '2026-01-01',
            'start_date' => '2026-01-08',
            'end_date' => '2026-01-08',
            'number_of_days' => 1,
            'day_allocations' => ['2026-01-08' => 1],
            'return_date' => '2026-01-09',
            'reason' => 'Pending leave.',
            'signature_name' => 'Taylor Intern',
            'signature_confirmed' => true,
            'status' => 'Submitted',
        ]);

        $this->actingAs($hrManager)
            ->get(route('admin.leaves'))
            ->assertOk()
            ->assertSee('Used leave')
            ->assertSee('New balance · with pay')
            ->assertSee('2.00 days')
            ->assertSee('exceed the allowance by 1.00 days');

        $this->actingAs($hrManager)
            ->post(route('admin.leaves.approve', $pendingRequest->id), ['pay_type' => 'Paid'])
            ->assertSessionHasErrors('pay_type');
        $this->assertSame('Submitted', $pendingRequest->fresh()->status);

        $this->actingAs($hrManager)
            ->post(route('admin.leaves.approve', $pendingRequest->id), [
                'pay_type' => 'Unpaid',
                'review_remarks' => 'Approved without pay.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Leave request approved.');

        $pendingRequest->refresh();
        $this->assertSame('Approved', $pendingRequest->status);
        $this->assertSame('Paid', $pendingRequest->pay_type);
        $this->assertSame('Unpaid', $pendingRequest->reviewed_pay_type);
        $this->assertSame('Approved without pay.', $pendingRequest->review_remarks);
        $this->assertSame($hrManager->id, $pendingRequest->reviewed_by);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($employee, Carbon::parse('2026-01-10'));
        $this->assertSame(2.0, $balance['used']);
        $this->assertSame(0.0, $balance['reserved']);
        $this->assertSame(0.0, $balance['remaining']);

        $this->actingAs($employee)->get(route('employee.leaves', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Final pay type: Unpaid')
            ->assertSee('Reviewed by HR Manager')
            ->assertSee('Approved without pay.');
    }

    public function test_employee_cannot_decide_leave_requests(): void
    {
        $employee = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee');
        $submission = LeaveRequestSubmission::create([
            'user_id' => $employee->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Taylor Intern',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => now()->toDateString(),
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'number_of_days' => 1,
            'return_date' => '2026-12-11',
            'reason' => 'Personal leave.',
            'signature_name' => 'Taylor Intern',
            'signature_confirmed' => true,
            'status' => 'Submitted',
        ]);

        $this->actingAs($employee)->post(route('admin.leaves.approve', $submission->id))
            ->assertForbidden();

        $submission->update(['cancellation_status' => 'Requested']);
        $this->actingAs($employee)
            ->post(route('admin.leaves.cancellation.approve', $submission->id))
            ->assertForbidden();

        $this->assertSame('Submitted', $submission->fresh()->status);
        $this->assertSame('Requested', $submission->fresh()->cancellation_status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_employee_can_request_cancellation_and_hr_approval_restores_paid_balance(): void
    {
        Carbon::setTestNow('2026-01-02 09:00:00');
        $hrManager = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-01-01',
        ]);
        $otherEmployee = $this->createUser('Taylor Park', 'taylor@example.com', 'employee');

        $createRequest = function (string $status, string $date) use ($employee, $hrManager): LeaveRequestSubmission {
            return LeaveRequestSubmission::create([
                'user_id' => $employee->id,
                'profile_type' => 'Employee',
                'employee_name' => 'Jamie Rivera',
                'worker_classification' => 'Regular',
                'classification_effective_date' => '2026-01-01',
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'date_filed' => '2026-01-01',
                'start_date' => $date,
                'end_date' => $date,
                'number_of_days' => 1,
                'day_allocations' => [$date => 1],
                'return_date' => Carbon::parse($date)->addDay()->toDateString(),
                'reason' => 'Personal leave.',
                'signature_name' => 'Jamie Rivera',
                'signature_confirmed' => true,
                'status' => $status,
                'reviewed_pay_type' => $status === 'Approved' ? 'Paid' : null,
                'reviewed_by' => $status === 'Approved' ? $hrManager->id : null,
                'reviewed_at' => $status === 'Approved' ? now() : null,
            ]);
        };
        $approvedRequest = $createRequest('Approved', '2026-01-12');
        $pendingRequest = $createRequest('Submitted', '2026-01-13');
        $entitlements = app(\App\Services\LeaveEntitlementService::class);

        $balance = $entitlements->currentBalance($employee, Carbon::parse('2026-01-05'));
        $this->assertSame(1.0, $balance['used']);
        $this->assertSame(1.0, $balance['reserved']);
        $this->assertSame(13.0, $balance['remaining']);

        $this->actingAs($otherEmployee)
            ->post(route('employee.leaves.cancellation.request', $approvedRequest->id))
            ->assertNotFound();

        foreach ([$approvedRequest, $pendingRequest] as $submission) {
            $this->actingAs($employee)
                ->post(route('employee.leaves.cancellation.request', $submission->id))
                ->assertRedirect(route('employee.leaves', ['tab' => 'history']))
                ->assertSessionHas('status', 'Your cancellation request was sent to HR. The leave remains active until HR approves it.');
        }

        $this->assertSame('Approved', $approvedRequest->fresh()->status);
        $this->assertSame('Requested', $approvedRequest->fresh()->cancellation_status);
        $this->assertSame('Submitted', $pendingRequest->fresh()->status);
        $this->assertSame(13.0, $entitlements->currentBalance($employee, Carbon::parse('2026-01-05'))['remaining']);
        $this->actingAs($employee)
            ->get(route('employee.calendar', ['year' => 2026, 'month' => 1]))
            ->assertOk()
            ->assertSee('Vacation leave');

        $this->actingAs($employee)
            ->get(route('employee.leaves', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Cancellation awaiting HR')
            ->assertSee('Your leave remains active and counts against your balance until HR approves cancellation.')
            ->assertDontSee('Request cancellation');

        $this->actingAs($hrManager)
            ->get(route('admin.leaves'))
            ->assertOk()
            ->assertSee('Cancellation requests')
            ->assertSee('Approve cancellation');

        $this->actingAs($hrManager)
            ->post(route('admin.leaves.cancellation.approve', $approvedRequest->id), [
                'cancellation_remarks' => 'Approved before the leave date.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Cancellation approved. The leave has been removed and any reserved paid leave is available again.');

        $balance = $entitlements->currentBalance($employee, Carbon::parse('2026-01-05'));
        $this->assertSame('Cancelled', $approvedRequest->fresh()->status);
        $this->assertSame('Approved', $approvedRequest->fresh()->cancellation_status);
        $this->assertSame($hrManager->id, $approvedRequest->fresh()->cancellation_reviewed_by);
        $this->assertSame(0.0, $balance['used']);
        $this->assertSame(1.0, $balance['reserved']);
        $this->assertSame(14.0, $balance['remaining']);

        $this->actingAs($hrManager)
            ->post(route('admin.leaves.cancellation.approve', $pendingRequest->id))
            ->assertRedirect();

        $balance = $entitlements->currentBalance($employee, Carbon::parse('2026-01-05'));
        $this->assertSame('Cancelled', $pendingRequest->fresh()->status);
        $this->assertSame(0.0, $balance['used']);
        $this->assertSame(0.0, $balance['reserved']);
        $this->assertSame(15.0, $balance['remaining']);
        $this->actingAs($employee)
            ->get(route('employee.leaves', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Cancelled')
            ->assertSee('HR approved cancellation')
            ->assertDontSee('Request cancellation');
        $this->actingAs($employee)
            ->get(route('employee.calendar', ['year' => 2026, 'month' => 1]))
            ->assertOk()
            ->assertDontSee('Vacation leave');
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'leave_request.cancellation_approved',
            'entity_type' => 'leave_request',
            'entity_id' => (string) $approvedRequest->id,
        ]);

        Carbon::setTestNow();
    }

    public function test_leave_cancellation_must_be_requested_and_approved_before_it_starts(): void
    {
        Carbon::setTestNow('2026-01-02 09:00:00');
        $hrManager = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-01-01',
        ]);
        $createApprovedRequest = function (string $date) use ($employee, $hrManager): LeaveRequestSubmission {
            return LeaveRequestSubmission::create([
                'user_id' => $employee->id,
                'profile_type' => 'Employee',
                'employee_name' => 'Jamie Rivera',
                'worker_classification' => 'Regular',
                'classification_effective_date' => '2026-01-01',
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'date_filed' => '2026-01-01',
                'start_date' => $date,
                'end_date' => $date,
                'number_of_days' => 1,
                'day_allocations' => [$date => 1],
                'return_date' => Carbon::parse($date)->addDay()->toDateString(),
                'reason' => 'Personal leave.',
                'signature_name' => 'Jamie Rivera',
                'signature_confirmed' => true,
                'status' => 'Approved',
                'reviewed_pay_type' => 'Paid',
                'reviewed_by' => $hrManager->id,
                'reviewed_at' => now(),
            ]);
        };
        $requestedCancellation = $createApprovedRequest('2026-01-03');
        $sameDayLeave = $createApprovedRequest('2026-01-02');

        $this->actingAs($employee)
            ->post(route('employee.leaves.cancellation.request', $requestedCancellation->id))
            ->assertRedirect();

        Carbon::setTestNow('2026-01-03 09:00:00');
        $this->actingAs($employee)
            ->from(route('employee.leaves', ['tab' => 'history']))
            ->post(route('employee.leaves.cancellation.request', $sameDayLeave->id))
            ->assertSessionHasErrors('cancellation');

        $this->actingAs($hrManager)
            ->from(route('admin.leaves'))
            ->post(route('admin.leaves.cancellation.approve', $requestedCancellation->id))
            ->assertSessionHasErrors('cancellation');
        $this->assertSame('Approved', $requestedCancellation->fresh()->status);
        $this->assertSame('Requested', $requestedCancellation->fresh()->cancellation_status);

        $this->actingAs($hrManager)
            ->post(route('admin.leaves.cancellation.deny', $requestedCancellation->id), [
                'cancellation_remarks' => 'The leave has already started.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Cancellation denied. The leave request remains active.');

        $this->assertSame('Approved', $requestedCancellation->fresh()->status);
        $this->assertSame('Denied', $requestedCancellation->fresh()->cancellation_status);
        $this->assertSame('The leave has already started.', $requestedCancellation->fresh()->cancellation_remarks);
        $this->actingAs($employee)
            ->get(route('employee.leaves', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('HR declined the cancellation. Your leave request remains active.');
        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($employee, Carbon::parse('2026-01-03'));
        $this->assertSame(2.0, $balance['used']);
        $this->assertSame(13.0, $balance['remaining']);

        Carbon::setTestNow();
    }

    public function test_leave_submission_rejects_invalid_date_ranges(): void
    {
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee');

        $this->actingAs($employee)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), [
                'employment_status' => 'Regular',
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'start_date' => '2026-12-12',
                'end_date' => '2026-12-11',
                'day_portion' => 'full',
                'return_date' => '2026-12-13',
                'reason' => 'Personal matters.',
                'signature_confirmed' => '1',
            ])
            ->assertSessionHasErrors(['end_date']);

        $this->assertDatabaseCount('leave_request_submissions', 0);
    }

    public function test_half_day_is_computed_and_worker_classification_cannot_be_tampered_with(): void
    {
        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);

        $this->actingAs($intern)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), [
                'employment_status' => 'Regular',
                'leave_type' => 'Sick',
                'pay_type' => 'Paid',
                'start_date' => '2026-01-08',
                'end_date' => '2026-01-08',
                'day_portion' => 'half',
                'number_of_days' => '99',
                'return_date' => '2026-01-09',
                'reason' => 'Medical appointment.',
                'signature_confirmed' => '1',
            ])
            ->assertRedirect(route('employee.leaves', ['tab' => 'history']));

        $submission = LeaveRequestSubmission::firstOrFail();
        $this->assertSame('Intern', $submission->worker_classification);
        $this->assertSame('Intern', $submission->employment_status);
        $this->assertSame(0.5, (float) $submission->number_of_days);
        $this->assertSame(['2026-01-08' => 0.5], $submission->day_allocations);
    }

    public function test_preview_endpoint_reports_computed_days_and_over_limit_amount(): void
    {
        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $intern->id,
            'profile_type' => 'Intern',
            'employee_name' => 'Taylor Intern',
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-01-01',
            'start_date' => '2026-01-05',
            'end_date' => '2026-01-06',
            'number_of_days' => 2,
            'day_allocations' => ['2026-01-05' => 1, '2026-01-06' => 1],
            'return_date' => '2026-01-07',
            'reason' => 'Approved leave.',
            'signature_name' => 'Taylor Intern',
            'signature_confirmed' => true,
            'status' => 'Approved',
        ]);

        $this->actingAs($intern)->get(route('employee.leaves.preview', [
            'start_date' => '2026-01-08',
            'end_date' => '2026-01-09',
            'day_portion' => 'full',
            'leave_type' => 'Sick',
            'pay_type' => 'Paid',
        ]))
            ->assertOk()
            ->assertJsonPath('days', 2)
            ->assertJsonPath('over_limit', true)
            ->assertJsonPath('over_by', 2);
    }

    public function test_pending_paid_leave_reserves_balance_and_over_limit_requests_are_rejected(): void
    {
        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);
        $pending = LeaveRequestSubmission::create([
            'user_id' => $intern->id,
            'profile_type' => 'Intern',
            'employee_name' => 'Taylor Intern',
            'employment_status' => 'Intern',
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-01-01',
            'start_date' => '2026-01-05',
            'end_date' => '2026-01-06',
            'number_of_days' => 2,
            'day_allocations' => ['2026-01-05' => 1, '2026-01-06' => 1],
            'return_date' => '2026-01-07',
            'reason' => 'Pending request.',
            'signature_name' => 'Taylor Intern',
            'signature_confirmed' => true,
            'status' => 'Submitted',
        ]);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($intern, Carbon::parse('2026-01-10'));
        $this->assertSame(2.0, $balance['reserved']);

        $this->actingAs($intern)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), [
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'start_date' => '2026-01-08',
                'end_date' => '2026-01-09',
                'day_portion' => 'full',
                'return_date' => '2026-01-12',
                'reason' => 'Another request.',
                'signature_confirmed' => '1',
            ])
            ->assertSessionHasErrors('leave_allowance');

        $this->assertDatabaseCount('leave_request_submissions', 1);
        $pending->update(['status' => 'Disapproved']);
        $this->actingAs($intern)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), [
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'start_date' => '2026-01-08',
                'end_date' => '2026-01-09',
                'day_portion' => 'full',
                'return_date' => '2026-01-12',
                'reason' => 'Another request.',
                'signature_confirmed' => '1',
            ])
            ->assertRedirect(route('employee.leaves', ['tab' => 'history']));

        $this->assertDatabaseCount('leave_request_submissions', 2);
    }

    public function test_company_holidays_and_weekends_are_excluded_from_computed_days(): void
    {
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-01-01',
        ]);
        CompanyHoliday::create(['holiday_date' => '2026-12-11', 'name' => 'Company holiday']);

        $this->actingAs($employee)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), [
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-14',
                'day_portion' => 'full',
                'return_date' => '2026-12-15',
                'reason' => 'Personal matters.',
                'signature_confirmed' => '1',
            ])
            ->assertRedirect(route('employee.leaves', ['tab' => 'history']));

        $submission = LeaveRequestSubmission::firstOrFail();
        $this->assertSame(2.0, (float) $submission->number_of_days);
        $this->assertSame(['2026-12-10' => 1, '2026-12-14' => 1], $submission->day_allocations);
    }

    public function test_return_date_must_be_the_next_workday_after_weekends_and_company_holidays(): void
    {
        $employee = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-01-01',
        ]);
        CompanyHoliday::create(['holiday_date' => '2026-12-14', 'name' => 'Company holiday']);
        $request = [
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'start_date' => '2026-12-11',
            'end_date' => '2026-12-11',
            'day_portion' => 'full',
            'return_date' => '2026-12-14',
            'reason' => 'Personal matters.',
            'signature_confirmed' => '1',
        ];

        $this->actingAs($employee)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), $request)
            ->assertSessionHasErrors('return_date');
        $this->assertDatabaseCount('leave_request_submissions', 0);

        $request['return_date'] = '2026-12-15';
        $this->actingAs($employee)
            ->withHeader('referer', route('employee.leaves'))
            ->post(route('employee.leaves.store'), $request)
            ->assertRedirect(route('employee.leaves', ['tab' => 'history']));
    }

    public function test_hr_can_manage_the_company_holiday_calendar(): void
    {
        $hrManager = $this->createUser('HR Manager', 'hr@example.com', 'hr-manager');

        $this->actingAs($hrManager)->post(route('admin.holidays.store'), [
            'holiday_date' => '2026-12-11',
            'name' => 'Company holiday',
        ])->assertRedirect();
        $holiday = CompanyHoliday::whereDate('holiday_date', '2026-12-11')->firstOrFail();

        $this->actingAs($hrManager)->delete(route('admin.holidays.destroy', $holiday))
            ->assertRedirect();

        $this->assertDatabaseMissing('company_holidays', ['id' => $holiday->id]);
    }

    public function test_regular_entitlement_is_fifteen_days_for_the_year_even_after_midyear_promotion(): void
    {
        $regular = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-07-15',
        ]);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($regular, Carbon::parse('2026-12-01'));

        $this->assertSame(15.0, $balance['entitlement']);
        $this->assertSame(15.0, $balance['remaining']);
    }

    public function test_regular_and_consultant_cannot_submit_more_than_fifteen_days_in_a_year(): void
    {
        foreach (['Regular', 'Consultant'] as $classification) {
            $user = $this->createUser(
                $classification.' Worker',
                strtolower($classification).'@example.com',
                'employee',
                [
                    'worker_classification' => $classification,
                    'classification_effective_date' => '2026-01-01',
                ],
            );
            $allocations = [];
            $date = Carbon::parse('2026-01-05');
            while (count($allocations) < 15) {
                if (! $date->isWeekend()) {
                    $allocations[$date->toDateString()] = 1;
                }
                $date->addDay();
            }
            $usedStart = array_key_first($allocations);
            $usedEnd = array_key_last($allocations);
            LeaveRequestSubmission::create([
                'user_id' => $user->id,
                'profile_type' => 'Employee',
                'employee_name' => $classification.' Worker',
                'worker_classification' => $classification,
                'classification_effective_date' => '2026-01-01',
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'date_filed' => '2026-01-01',
                'start_date' => $usedStart,
                'end_date' => $usedEnd,
                'number_of_days' => 15,
                'day_allocations' => $allocations,
                'return_date' => $usedEnd,
                'reason' => 'Annual allowance used.',
                'signature_name' => $classification.' Worker',
                'signature_confirmed' => true,
                'status' => 'Approved',
            ]);

            $this->actingAs($user)
                ->withHeader('referer', route('employee.leaves'))
                ->post(route('employee.leaves.store'), [
                    'leave_type' => 'Sick',
                    'pay_type' => 'Paid',
                    'start_date' => '2026-02-02',
                    'end_date' => '2026-02-02',
                    'day_portion' => 'full',
                    'return_date' => '2026-02-03',
                    'reason' => 'Additional day.',
                    'signature_confirmed' => '1',
                ])
                ->assertSessionHasErrors('leave_allowance');
        }
    }

    public function test_consultant_has_a_separate_fifteen_day_annual_bucket(): void
    {
        $consultant = $this->createUser('Jordan Lee', 'jordan@example.com', 'employee', [
            'worker_classification' => 'Consultant',
            'classification_effective_date' => '2026-07-01',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $consultant->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Jordan Lee',
            'worker_classification' => 'Consultant',
            'classification_effective_date' => '2026-01-01',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-08-01',
            'start_date' => '2026-08-03',
            'end_date' => '2026-08-04',
            'number_of_days' => 2,
            'day_allocations' => ['2026-08-03' => 1, '2026-08-04' => 1],
            'return_date' => '2026-08-05',
            'reason' => 'Approved leave.',
            'signature_name' => 'Jordan Lee',
            'signature_confirmed' => true,
            'status' => 'Approved',
        ]);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($consultant, Carbon::parse('2026-12-01'));

        $this->assertSame(15.0, $balance['entitlement']);
        $this->assertSame(2.0, $balance['used']);
        $this->assertSame(13.0, $balance['remaining']);
    }

    public function test_probationary_allowance_is_eight_days_total_and_does_not_expire_after_six_months(): void
    {
        $probationary = $this->createUser('Morgan Lee', 'morgan@example.com', 'employee', [
            'worker_classification' => 'Probationary',
            'classification_effective_date' => '2026-01-15',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $probationary->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Morgan Lee',
            'worker_classification' => 'Probationary',
            'classification_effective_date' => '2026-01-15',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-02-01',
            'start_date' => '2026-02-02',
            'end_date' => '2026-02-11',
            'number_of_days' => 8,
            'day_allocations' => [
                '2026-02-02' => 1,
                '2026-02-03' => 1,
                '2026-02-04' => 1,
                '2026-02-05' => 1,
                '2026-02-06' => 1,
                '2026-02-09' => 1,
                '2026-02-10' => 1,
                '2026-02-11' => 1,
            ],
            'return_date' => '2026-02-12',
            'reason' => 'Approved leave.',
            'signature_name' => 'Morgan Lee',
            'signature_confirmed' => true,
            'status' => 'Approved',
        ]);

        $service = app(\App\Services\LeaveEntitlementService::class);
        $activeBalance = $service->currentBalance($probationary, Carbon::parse('2026-07-14'));
        $expiredBalance = $service->currentBalance($probationary, Carbon::parse('2026-07-15'));

        $this->assertSame(8.0, $activeBalance['entitlement']);
        $this->assertSame(8.0, $activeBalance['used']);
        $this->assertSame(0.0, $activeBalance['remaining']);
        $this->assertFalse($activeBalance['expired']);
        $this->assertSame(8.0, $expiredBalance['entitlement']);
        $this->assertSame(8.0, $expiredBalance['used']);
        $this->assertSame(0.0, $expiredBalance['remaining']);
        $this->assertFalse($expiredBalance['expired']);
    }

    public function test_probationary_allowance_is_not_reset_by_changing_its_effective_date(): void
    {
        $probationary = $this->createUser('Morgan Lee', 'morgan@example.com', 'employee', [
            'worker_classification' => 'Probationary',
            'classification_effective_date' => '2026-01-15',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $probationary->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Morgan Lee',
            'worker_classification' => 'Probationary',
            'classification_effective_date' => '2026-01-15',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-02-01',
            'start_date' => '2026-02-02',
            'end_date' => '2026-02-03',
            'number_of_days' => 2,
            'day_allocations' => ['2026-02-02' => 1, '2026-02-03' => 1],
            'return_date' => '2026-02-04',
            'reason' => 'Prior probationary leave.',
            'signature_name' => 'Morgan Lee',
            'signature_confirmed' => true,
            'status' => 'Approved',
        ]);
        $probationary->update(['classification_effective_date' => '2026-07-15']);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($probationary, Carbon::parse('2026-07-15'));

        $this->assertSame(8.0, $balance['entitlement']);
        $this->assertSame(2.0, $balance['used']);
        $this->assertSame(6.0, $balance['remaining']);
    }

    public function test_unpaid_leave_and_overtime_offset_do_not_use_the_paid_leave_allowance(): void
    {
        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);
        foreach ([
            ['Vacation', 'Unpaid'],
            ['Overtime Offset', 'Paid'],
        ] as [$leaveType, $payType]) {
            LeaveRequestSubmission::create([
                'user_id' => $intern->id,
                'profile_type' => 'Intern',
                'employee_name' => 'Taylor Intern',
                'worker_classification' => 'Intern',
                'leave_type' => $leaveType,
                'pay_type' => $payType,
                'date_filed' => '2026-01-01',
                'start_date' => '2026-01-05',
                'end_date' => '2026-01-06',
                'number_of_days' => 2,
                'day_allocations' => ['2026-01-05' => 1, '2026-01-06' => 1],
                'return_date' => '2026-01-07',
                'reason' => 'Not counted.',
                'signature_name' => 'Taylor Intern',
                'signature_confirmed' => true,
                'status' => 'Approved',
            ]);
        }

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($intern, Carbon::parse('2026-01-10'));

        $this->assertSame(0.0, $balance['used']);
        $this->assertSame(2.0, $balance['remaining']);
    }

    public function test_regular_allowance_resets_at_the_start_of_the_next_calendar_year(): void
    {
        $regular = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', [
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-07-15',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $regular->id,
            'profile_type' => 'Employee',
            'employee_name' => 'Jamie Rivera',
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2026-07-15',
            'leave_type' => 'Sick',
            'pay_type' => 'Paid',
            'date_filed' => '2026-12-01',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-02',
            'number_of_days' => 2,
            'day_allocations' => ['2026-12-01' => 1, '2026-12-02' => 1],
            'return_date' => '2026-12-03',
            'reason' => 'Approved leave.',
            'signature_name' => 'Jamie Rivera',
            'signature_confirmed' => true,
            'status' => 'Approved',
        ]);

        $balance = app(\App\Services\LeaveEntitlementService::class)
            ->currentBalance($regular, Carbon::parse('2027-01-01'));

        $this->assertSame(15.0, $balance['entitlement']);
        $this->assertSame(0.0, $balance['used']);
        $this->assertSame(15.0, $balance['remaining']);
    }

    public function test_legacy_approved_request_spanning_two_months_is_split_between_buckets(): void
    {
        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee', [
            'worker_classification' => 'Intern',
            'classification_effective_date' => '2026-01-01',
        ]);
        LeaveRequestSubmission::create([
            'user_id' => $intern->id,
            'profile_type' => 'Intern',
            'employee_name' => 'Taylor Intern',
            'employment_status' => 'Intern',
            'leave_type' => 'Vacation',
            'pay_type' => 'Paid',
            'date_filed' => '2026-01-28',
            'start_date' => '2026-01-30',
            'end_date' => '2026-02-02',
            'number_of_days' => 2,
            'return_date' => '2026-02-03',
            'reason' => 'Legacy request.',
            'signature_name' => 'Taylor Intern',
            'signature_confirmed' => true,
            'status' => 'Approved',
        ]);

        $service = app(\App\Services\LeaveEntitlementService::class);
        $january = $service->currentBalance($intern, Carbon::parse('2026-01-31'));
        $february = $service->currentBalance($intern, Carbon::parse('2026-02-01'));

        $this->assertSame(1.0, $january['used']);
        $this->assertSame(1.0, $february['used']);
    }

    private function createUser(string $name, string $email, string $roleSlug, array $attributes = []): User
    {
        $user = User::create(array_merge([
            'name' => $name,
            'email' => $email,
            'password_hash' => Hash::make('StrongPass123!'),
            'email_verified_at' => now(),
            'status' => 'Active',
        ], $attributes));
        $user->roles()->attach(Role::where('slug', $roleSlug)->firstOrFail());

        return $user;
    }
}
