<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('department:id,department_name');

        $employee = $user->employee()
            ->select([
                'id',
                'employee_no',
                'first_name',
                'middle_name',
                'last_name',
                'full_name',
                'email',
                'contact_number',
                'address',
                'hire_date',
                'regularized_date',
                'immediate_supervisor',
                'employment_status',
                'employment_type',
                'department_id',
                'position',
                'personal_email',
                'status',
                'last_date',
            ])
            ->with('department:id,department_name')
            ->first();

        $intern = $user->intern()
            ->select([
                'id',
                'intern_no',
                'intern_name',
                'designation',
                'email',
                'internship_start_date',
                'internship_end_date',
                'department_id',
                'position',
                'immediate_supervisor',
                'address',
                'contact_number',
                'personal_email',
                'university',
                'course',
                'degree_expected',
                'internship_status',
            ])
            ->with('department:id,department_name')
            ->first();

        $isIntern = $user->worker_classification === 'Intern'
            || ($user->worker_classification === null
                && ($intern !== null || $employee?->employment_type === 'Internship'));
        $profileType = $isIntern ? 'Intern' : 'Employee';
        $departmentName = $user->department?->department_name;
        $classification = $user->worker_classification ?? ($isIntern ? 'Intern' : null);
        $profileNumber = null;
        $profileStatus = null;
        $startDate = null;
        $endDate = null;

        if ($isIntern && $intern) {
            $name = $intern->intern_name ?: (trim((string) $user->name) ?: 'User');
            $position = $intern->designation ?: $intern->position;
            $departmentName = $intern->department?->department_name ?? $departmentName;
            $profileNumber = $intern->intern_no;
            $profileStatus = $intern->internship_status;
            $startDate = $intern->internship_start_date?->format('M j, Y');
            $endDate = $intern->internship_end_date?->format('M j, Y');
            $sections = [
                [
                    'title' => 'Contact information',
                    'description' => 'How HR can reach you.',
                    'fields' => [
                        ['label' => 'Work email', 'value' => $intern->email ?: $user->email],
                        ['label' => 'Personal email', 'value' => $intern->personal_email],
                        ['label' => 'Phone', 'value' => $intern->contact_number],
                        ['label' => 'Address', 'value' => $intern->address],
                    ],
                ],
                [
                    'title' => 'Internship details',
                    'description' => 'Your role, team, and placement dates.',
                    'fields' => [
                        ['label' => 'Intern number', 'value' => $intern->intern_no],
                        ['label' => 'Worker classification', 'value' => $classification],
                        ['label' => 'Position', 'value' => $position],
                        ['label' => 'Department', 'value' => $departmentName],
                        ['label' => 'Supervisor', 'value' => $intern->immediate_supervisor],
                        ['label' => 'Status', 'value' => $intern->internship_status],
                        ['label' => 'Internship start', 'value' => $startDate],
                        ['label' => 'Internship end', 'value' => $endDate],
                        ['label' => 'Classification effective', 'value' => $user->classification_effective_date?->format('M j, Y')],
                    ],
                ],
                [
                    'title' => 'Education',
                    'description' => 'Academic information on file.',
                    'fields' => [
                        ['label' => 'University', 'value' => $intern->university],
                        ['label' => 'Course', 'value' => $intern->course],
                        ['label' => 'Expected degree', 'value' => $intern->degree_expected],
                    ],
                ],
            ];
        } elseif ($isIntern) {
            $name = $employee?->full_name
                ?: trim(implode(' ', array_filter([
                    $employee?->first_name,
                    $employee?->middle_name,
                    $employee?->last_name,
                ])))
                ?: (trim((string) $user->name) ?: 'User');
            $position = $employee?->position;
            $departmentName = $employee?->department?->department_name ?? $departmentName;
            $profileNumber = $employee?->employee_no;
            $profileStatus = $employee?->employment_status ?: $employee?->status;
            $startDate = $employee?->hire_date?->format('M j, Y');
            $endDate = $employee?->last_date?->format('M j, Y');
            $sections = [
                [
                    'title' => 'Contact information',
                    'description' => 'How HR can reach you.',
                    'fields' => [
                        ['label' => 'Work email', 'value' => $employee?->email ?: $user->email],
                        ['label' => 'Personal email', 'value' => $employee?->personal_email],
                        ['label' => 'Phone', 'value' => $employee?->contact_number],
                        ['label' => 'Address', 'value' => $employee?->address],
                    ],
                ],
                [
                    'title' => 'Internship details',
                    'description' => 'Your role, team, and placement dates.',
                    'fields' => [
                        ['label' => 'Intern number', 'value' => $profileNumber],
                        ['label' => 'Worker classification', 'value' => $classification],
                        ['label' => 'Position', 'value' => $position],
                        ['label' => 'Department', 'value' => $departmentName],
                        ['label' => 'Supervisor', 'value' => $employee?->immediate_supervisor],
                        ['label' => 'Status', 'value' => $profileStatus],
                        ['label' => 'Internship start', 'value' => $startDate],
                        ['label' => 'Internship end', 'value' => $endDate],
                        ['label' => 'Classification effective', 'value' => $user->classification_effective_date?->format('M j, Y')],
                    ],
                ],
            ];
        } else {
            $name = $employee?->full_name
                ?: trim(implode(' ', array_filter([
                    $employee?->first_name,
                    $employee?->middle_name,
                    $employee?->last_name,
                ])))
                ?: (trim((string) $user->name) ?: 'User');
            $position = $employee?->position;
            $departmentName = $employee?->department?->department_name ?? $departmentName;
            $profileNumber = $employee?->employee_no;
            $profileStatus = $employee?->employment_status ?: $employee?->status;
            $startDate = $employee?->hire_date?->format('M j, Y');
            $endDate = $employee?->last_date?->format('M j, Y');
            $sections = [
                [
                    'title' => 'Contact information',
                    'description' => 'How HR can reach you.',
                    'fields' => [
                        ['label' => 'Work email', 'value' => $employee?->email ?: $user->email],
                        ['label' => 'Personal email', 'value' => $employee?->personal_email],
                        ['label' => 'Phone', 'value' => $employee?->contact_number],
                        ['label' => 'Address', 'value' => $employee?->address],
                    ],
                ],
                [
                    'title' => 'Employment details',
                    'description' => 'Your role, team, and employment information.',
                    'fields' => [
                        ['label' => 'Employee number', 'value' => $profileNumber],
                        ['label' => 'Worker classification', 'value' => $classification],
                        ['label' => 'Position', 'value' => $position],
                        ['label' => 'Department', 'value' => $departmentName],
                        ['label' => 'Employment type', 'value' => $employee?->employment_type],
                        ['label' => 'Employment status', 'value' => $profileStatus],
                        ['label' => 'Supervisor', 'value' => $employee?->immediate_supervisor],
                        ['label' => 'Hire date', 'value' => $startDate],
                        ['label' => 'Regularized date', 'value' => $employee?->regularized_date?->format('M j, Y')],
                        ['label' => 'Last date', 'value' => $endDate],
                        ['label' => 'Classification effective', 'value' => $user->classification_effective_date?->format('M j, Y')],
                    ],
                ],
            ];
        }

        $nameParts = array_values(array_filter(preg_split('/\s+/', trim((string) $name)) ?: []));
        $initials = mb_strtoupper(
            mb_substr($nameParts[0] ?? 'U', 0, 1)
            . (count($nameParts) > 1 ? mb_substr($nameParts[count($nameParts) - 1], 0, 1) : ''),
        );

        return view('auth.profile', [
            'name' => $name,
            'initials' => $initials,
            'profileType' => $profileType,
            'position' => $position,
            'departmentName' => $departmentName,
            'classification' => $classification,
            'profileNumber' => $profileNumber,
            'profileStatus' => $profileStatus,
            'startDate' => $startDate,
            'sections' => $sections,
        ]);
    }
}
