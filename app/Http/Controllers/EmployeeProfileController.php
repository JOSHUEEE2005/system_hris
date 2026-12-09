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

        if ($isIntern && $intern) {
            $name = $intern->intern_name ?: $user->name;
            $position = $intern->designation ?: $intern->position;
            $departmentName = $intern->department?->department_name ?? $departmentName;
            $sections = [
                [
                    'title' => 'Contact details',
                    'fields' => [
                        ['label' => 'Work email', 'value' => $intern->email ?: $user->email],
                        ['label' => 'Personal email', 'value' => $intern->personal_email],
                        ['label' => 'Phone', 'value' => $intern->contact_number],
                        ['label' => 'Address', 'value' => $intern->address],
                    ],
                ],
                [
                    'title' => 'Work details',
                    'fields' => [
                        ['label' => 'Intern number', 'value' => $intern->intern_no],
                        ['label' => 'Worker classification', 'value' => $classification],
                        ['label' => 'Position', 'value' => $position],
                        ['label' => 'Department', 'value' => $departmentName],
                        ['label' => 'Supervisor', 'value' => $intern->immediate_supervisor],
                        ['label' => 'Status', 'value' => $intern->internship_status],
                        ['label' => 'Internship start', 'value' => $intern->internship_start_date?->format('M j, Y')],
                        ['label' => 'Internship end', 'value' => $intern->internship_end_date?->format('M j, Y')],
                    ],
                ],
                [
                    'title' => 'Education',
                    'fields' => [
                        ['label' => 'University', 'value' => $intern->university],
                        ['label' => 'Course', 'value' => $intern->course],
                        ['label' => 'Expected degree', 'value' => $intern->degree_expected],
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
                ?: $user->name;
            $position = $employee?->position;
            $departmentName = $employee?->department?->department_name ?? $departmentName;
            $sections = [
                [
                    'title' => 'Contact details',
                    'fields' => [
                        ['label' => 'Work email', 'value' => $employee?->email ?: $user->email],
                        ['label' => 'Personal email', 'value' => $employee?->personal_email],
                        ['label' => 'Phone', 'value' => $employee?->contact_number],
                        ['label' => 'Address', 'value' => $employee?->address],
                    ],
                ],
                [
                    'title' => 'Work details',
                    'fields' => [
                        ['label' => 'Employee number', 'value' => $employee?->employee_no],
                        ['label' => 'Worker classification', 'value' => $classification],
                        ['label' => 'Position', 'value' => $position],
                        ['label' => 'Department', 'value' => $departmentName],
                        ['label' => 'Employment type', 'value' => $employee?->employment_type],
                        ['label' => 'Employment status', 'value' => $employee?->employment_status ?: $employee?->status],
                        ['label' => 'Supervisor', 'value' => $employee?->immediate_supervisor],
                        ['label' => 'Hire date', 'value' => $employee?->hire_date?->format('M j, Y')],
                        ['label' => 'Regularized date', 'value' => $employee?->regularized_date?->format('M j, Y')],
                    ],
                ],
            ];
        }

        return view('auth.profile', [
            'name' => $name,
            'profileType' => $profileType,
            'position' => $position,
            'departmentName' => $departmentName,
            'classification' => $classification,
            'classificationEffectiveDate' => $user->classification_effective_date?->format('M j, Y'),
            'sections' => $sections,
        ]);
    }
}
