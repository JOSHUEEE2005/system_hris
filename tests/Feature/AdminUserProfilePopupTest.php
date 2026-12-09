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

class AdminUserProfilePopupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RoleAndPermissionSeeder)->run();
    }

    public function test_clickable_employee_name_has_a_read_only_profile_payload(): void
    {
        $department = Department::firstOrCreate(['department_name' => 'Chamber Services']);
        $employee = Employee::create([
            'employee_no' => 'EMP-802',
            'first_name' => 'Jordan',
            'last_name' => 'Reyes',
            'position' => 'Operations Analyst',
            'email' => 'jordan.work@example.com',
            'personal_email' => 'jordan.personal@example.com',
            'contact_number' => '09170001111',
            'address' => '44 Sample Avenue',
            'employment_type' => 'Employment',
            'employment_status' => 'Active',
            'hire_date' => '2025-02-03',
            'salary' => 999999.99,
            'sss_number' => 'SENSITIVE-SSS-802',
            'department_id' => $department->id,
        ]);
        $user = $this->createUser('Jordan Reyes', 'jordan@example.com', [
            'employee_id' => $employee->id,
            'worker_classification' => 'Regular',
            'classification_effective_date' => '2025-02-03',
        ]);
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('directory-profile-dialog', false)
            ->assertSee('data-user-profile=', false);

        $profile = collect($this->profilePayloads($response->getContent()))
            ->firstWhere('name', 'Jordan Reyes');

        $this->assertNotNull($profile);
        $this->assertSame('Employee', $profile['type']);
        $this->assertSame('Operations Analyst', $profile['position']);
        $this->assertSame('Chamber Services', $profile['department']);
        $this->assertSame('Regular', $profile['classification']);
        $this->assertSame('Active', $profile['status']);
        $this->assertSame('jordan.personal@example.com', $this->profileField($profile, 'Personal email'));
        $this->assertSame('09170001111', $this->profileField($profile, 'Phone'));
        $this->assertArrayNotHasKey('salary', $profile);
        $this->assertStringNotContainsString('SENSITIVE-SSS-802', json_encode($profile));
    }

    public function test_clickable_intern_name_includes_internship_and_education_details(): void
    {
        $department = Department::firstOrCreate(['department_name' => 'Dual Training']);
        $user = $this->createUser('Alex Intern', 'alex@example.com', [
            'worker_classification' => 'Intern',
        ]);
        Intern::create([
            'intern_no' => 'INT-803',
            'intern_name' => 'Alex Morgan',
            'designation' => 'Training Intern',
            'email' => 'alex.work@example.com',
            'internship_start_date' => '2026-01-12',
            'internship_end_date' => '2026-06-30',
            'department_id' => $department->id,
            'contact_number' => '09170002222',
            'university' => 'Example University',
            'course' => 'Human Resources',
            'degree_expected' => 'Bachelor of Arts',
            'user_id' => $user->id,
        ]);
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $profile = collect($this->profilePayloads($response->getContent()))
            ->firstWhere('name', 'Alex Morgan');

        $this->assertNotNull($profile);
        $this->assertSame('Intern', $profile['type']);
        $this->assertSame('INT-803', $this->profileField($profile, 'Intern number'));
        $this->assertSame('Example University', $this->profileField($profile, 'University'));
        $this->assertSame('Human Resources', $this->profileField($profile, 'Course'));
    }

    private function profilePayloads(string $html): array
    {
        preg_match_all('/data-user-profile="([^"]*)"/', $html, $matches);

        return array_map(
            static fn (string $encoded): array => json_decode(
                html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                true,
                512,
                JSON_THROW_ON_ERROR,
            ),
            $matches[1],
        );
    }

    private function profileField(array $profile, string $label): ?string
    {
        foreach ($profile['sections'] as $section) {
            foreach ($section['fields'] as $field) {
                if ($field['label'] === $label) {
                    return $field['value'];
                }
            }
        }

        return null;
    }

    private function createUser(string $name, string $email, array $attributes = []): User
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

    private function createAdmin(): User
    {
        $admin = User::create([
            'name' => 'HR Admin',
            'email' => 'hr-admin@example.com',
            'password_hash' => Hash::make('StrongPass123!'),
            'status' => 'Active',
        ]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        return $admin;
    }
}
