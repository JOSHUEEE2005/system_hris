<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Intern;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RoleAndPermissionSeeder)->run();
    }

    public function test_employee_sees_their_own_standard_profile_without_sensitive_hr_fields(): void
    {
        $department = Department::firstOrCreate(['department_name' => 'People Operations']);
        $employee = Employee::create([
            'employee_no' => 'EMP-401',
            'first_name' => 'Morgan',
            'last_name' => 'Lee',
            'email' => 'morgan.work@example.com',
            'personal_email' => 'morgan.personal@example.com',
            'contact_number' => '09171112222',
            'address' => '12 Sample Street',
            'hire_date' => '2025-03-10',
            'regularized_date' => '2025-09-10',
            'immediate_supervisor' => 'Jordan Manager',
            'employment_status' => 'Regular',
            'employment_type' => 'Employment',
            'department_id' => $department->id,
            'position' => 'People Analyst',
            'salary' => 987654.32,
            'sss_number' => 'SENSITIVE-SSS-401',
            'tin_number' => 'SENSITIVE-TIN-401',
            'emergency_contact_person' => 'Private Contact 401',
        ]);
        $user = $this->createEmployeeUser('Morgan Lee', 'morgan@example.com', [
            'employee_id' => $employee->id,
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2025-03-10',
        ]);
        $otherEmployee = Employee::create([
            'employee_no' => 'EMP-402',
            'first_name' => 'Other',
            'last_name' => 'Person',
        ]);
        $this->createEmployeeUser('Other Person', 'other@example.com', ['employee_id' => $otherEmployee->id]);

        $this->actingAs($user)->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Morgan Lee')
            ->assertSee('People Analyst')
            ->assertSee('People Operations')
            ->assertSee('EMP-401')
            ->assertSee('morgan.personal@example.com')
            ->assertSee('09171112222')
            ->assertSee('12 Sample Street')
            ->assertSee('Jordan Manager')
            ->assertSee('Regular')
            ->assertSee('Classification effective')
            ->assertSee('href="'.route('employee.profile').'"', false)
            ->assertDontSee('987654.32')
            ->assertDontSee('SENSITIVE-SSS-401')
            ->assertDontSee('SENSITIVE-TIN-401')
            ->assertDontSee('Private Contact 401')
            ->assertDontSee('Other Person');
    }

    public function test_intern_sees_their_own_profile_and_education_details(): void
    {
        $department = Department::firstOrCreate(['department_name' => 'Communications']);
        $user = $this->createEmployeeUser('Taylor Intern', 'taylor@example.com', [
            'worker_classification' => 'Intern',
        ]);
        Intern::create([
            'intern_no' => 'INT-204',
            'intern_name' => 'Taylor Park',
            'designation' => 'Communications Intern',
            'email' => 'taylor.work@example.com',
            'birth_date' => '2002-04-15',
            'internship_start_date' => '2026-01-05',
            'internship_end_date' => '2026-06-30',
            'department_id' => $department->id,
            'immediate_supervisor' => 'Casey Supervisor',
            'contact_number' => '09173334444',
            'university' => 'Sample University',
            'course' => 'Communication Arts',
            'degree_expected' => 'Bachelor of Arts',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Taylor Park')
            ->assertSee('Communications Intern')
            ->assertSee('Communications')
            ->assertSee('INT-204')
            ->assertSee('Sample University')
            ->assertSee('Communication Arts')
            ->assertSee('Bachelor of Arts')
            ->assertSee('Casey Supervisor')
            ->assertSee('Internship start')
            ->assertSee('Internship end')
            ->assertDontSee('2002-04-15');
    }

    public function test_legacy_intern_employee_record_uses_internship_labels(): void
    {
        $department = Department::firstOrCreate(['department_name' => 'Internal Org']);
        $employee = Employee::create([
            'employee_no' => 'INT-509',
            'first_name' => 'Jamie',
            'last_name' => 'Intern',
            'position' => 'Information Technology Intern',
            'department_id' => $department->id,
            'employment_type' => 'Employment',
            'employment_status' => 'Active',
            'hire_date' => '2026-10-17',
            'last_date' => '2027-04-17',
        ]);
        $user = $this->createEmployeeUser('Jamie Intern', 'jamie@example.com', [
            'employee_id' => $employee->id,
            'worker_classification' => 'Intern',
        ]);

        $this->actingAs($user)->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Jamie Intern')
            ->assertSee('Information Technology Intern')
            ->assertSee('Intern number')
            ->assertSee('INT-509')
            ->assertSee('Internship start')
            ->assertSee('Oct 17, 2026')
            ->assertSee('Internship end')
            ->assertSee('Apr 17, 2027')
            ->assertDontSee('Employment type')
            ->assertDontSee('Employee number');
    }

    public function test_admin_profile_page_has_no_sidebar_link(): void
    {
        $user = User::create([
            'name' => 'HR Administrator',
            'email' => 'hr@example.com',
            'password_hash' => Hash::make('StrongPass123!'),
            'status' => 'Active',
        ]);
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $this->actingAs($user)->get(route('employee.profile'))
            ->assertOk()
            ->assertDontSee('href="'.route('employee.profile').'"', false)
            ->assertSee('HR Administrator');
    }

    private function createEmployeeUser(string $name, string $email, array $attributes = []): User
    {
        $user = User::create($attributes + [
            'name' => $name,
            'email' => $email,
            'password_hash' => Hash::make('StrongPass123!'),
            'status' => 'Active',
        ]);
        $user->roles()->attach(Role::where('slug', 'employee')->firstOrFail());

        return $user;
    }
}
