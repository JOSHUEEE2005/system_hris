<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequestSubmission;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        $profile = $this->profileFor($user);
        $tab = $request->query('tab', 'file');
        abort_unless(in_array($tab, ['file', 'history'], true), 404);

        return view('auth.employee-leaves', [
            'profile' => $profile,
            'tab' => $tab,
            'leaveRequests' => $user->leaveRequestSubmissions()->latest('date_filed')->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        $data = $request->validate([
            'employment_status' => ['required', 'in:Regular,Probationary,Consultant,Intern'],
            'leave_type' => ['required', 'in:Vacation,Sick,Overtime Offset'],
            'pay_type' => ['required', 'in:Paid,Unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'number_of_days' => ['required', 'numeric', 'gt:0', 'max:365'],
            'return_date' => ['required', 'date', 'after_or_equal:end_date'],
            'reason' => ['required', 'string', 'max:3000'],
            'urgent_contact_mobile' => ['nullable', 'string', 'max:30'],
            'urgent_contact_email' => ['nullable', 'email', 'max:150'],
            'signature_confirmed' => ['accepted'],
        ]);

        $profile = $this->profileFor($user);
        $submission = LeaveRequestSubmission::create([
            'user_id' => $user->id,
            'profile_type' => $profile['profile_type'],
            'employee_number' => $profile['employee_number'],
            'employee_name' => $profile['employee_name'],
            'designation' => $profile['designation'],
            'department' => $profile['department'],
            'employment_status' => $data['employment_status'],
            'leave_type' => $data['leave_type'],
            'pay_type' => $data['pay_type'],
            'date_filed' => now()->toDateString(),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'number_of_days' => $data['number_of_days'],
            'return_date' => $data['return_date'],
            'reason' => $data['reason'],
            'urgent_contact_mobile' => $data['urgent_contact_mobile'] ?? null,
            'urgent_contact_email' => $data['urgent_contact_email'] ?? null,
            'signature_name' => $profile['employee_name'],
            'signature_confirmed' => true,
            'status' => 'Submitted',
        ]);

        return redirect()
            ->route('employee.leaves', ['tab' => 'history'])
            ->with('status', 'Your leave request was submitted to HR and the Super Admin.')
            ->with('submittedLeaveRequest', $submission->id);
    }

    public function download(Request $request, int $leaveRequest): Response
    {
        $user = $request->user();
        $this->authorizeEmployeeSelfService($user);

        $submission = $user->leaveRequestSubmissions()->findOrFail($leaveRequest);
        $templateImagePath = public_path('images/leave-request-template.jpg');
        abort_unless(is_readable($templateImagePath), 500, 'The leave request form template is unavailable.');

        $templateImage = file_get_contents($templateImagePath);
        abort_if($templateImage === false, 500, 'The leave request form template could not be read.');

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $renderer = new Dompdf($options);
        $renderer->loadHtml(view('auth.leave-request-pdf', [
            'leaveRequest' => $submission,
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

        return view('admin.leaves', [
            'leaveRequests' => LeaveRequestSubmission::query()
                ->latest('date_filed')
                ->latest('id')
                ->paginate(20),
            'submittedCount' => LeaveRequestSubmission::where('status', 'Submitted')->count(),
            'underReviewCount' => LeaveRequestSubmission::where('status', 'Under Review')->count(),
            'decidedCount' => LeaveRequestSubmission::whereIn('status', ['Approved', 'Disapproved'])->count(),
        ]);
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
        $isIntern = $intern !== null || $employee?->employment_type === 'Internship';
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
            'employment_status' => $isIntern ? 'Intern' : $employee?->employment_status,
            'contact_number' => $intern?->contact_number
                ?? $employee?->gpcci_mobile_number
                ?? $employee?->contact_number,
            'email' => $user->email,
        ];
    }
}
