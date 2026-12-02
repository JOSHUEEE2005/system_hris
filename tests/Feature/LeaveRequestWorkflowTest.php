<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Intern;
use App\Models\LeaveRequestSubmission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'contact_number' => '09171234567',
            'user_id' => $internUser->id,
        ]);

        $this->actingAs($internUser)->get(route('employee.leaves'))
            ->assertOk()
            ->assertSee('Taylor Park')
            ->assertSee('INT-100')
            ->assertSee('Communications Intern')
            ->assertSee('Intern')
            ->assertSee('name="employment_status" value="Intern"', false)
            ->assertSee('name="employment_status" value="Intern" aria-label="Intern employment status" checked', false)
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
        ]);

        $this->actingAs($employeeUser)
            ->withHeader('referer', route('employee.leaves', ['tab' => 'file']))
            ->post(route('employee.leaves.store'), [
                'employment_status' => 'Probationary',
                'leave_type' => 'Vacation',
                'pay_type' => 'Paid',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-11',
                'number_of_days' => '2',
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
        $this->assertSame('Probationary', $submission->employment_status);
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
        ]);

        $this->actingAs($hrManager)->get(route('admin.leaves'))
            ->assertOk()
            ->assertSee('Jamie Rivera')
            ->assertSee('Medical appointment.')
            ->assertSee('REVIEW INBOX');

        $this->actingAs($employee)->get(route('employee.leaves.download', $submission->id))->assertOk();
        $this->actingAs($otherEmployee)->get(route('employee.leaves.download', $submission->id))->assertNotFound();
        $this->actingAs($employee)->get(route('admin.leaves'))->assertForbidden();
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
                'number_of_days' => '1',
                'return_date' => '2026-12-13',
                'reason' => 'Personal matters.',
                'signature_confirmed' => '1',
            ])
            ->assertSessionHasErrors(['end_date']);

        $this->assertDatabaseCount('leave_request_submissions', 0);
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
