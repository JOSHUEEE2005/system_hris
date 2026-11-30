<?php

namespace App\Http\Controllers;

use App\Models\ContractRecipient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_if(
            $user->hasPermission('employees.manage') || $user->roles()->where('slug', 'super-admin')->exists(),
            403,
        );

        $user->loadMissing(['department', 'employee.department', 'intern.department']);

        $assignments = $user->contractRecipients()
            ->with('contract')
            ->whereHas('contract')
            ->latest('created_at')
            ->get();

        $getState = static function (ContractRecipient $assignment): string {
            if ($assignment->contract->response_mode === 'requires_return') {
                return match ($assignment->status) {
                    'Approved' => 'complete',
                    'Submitted' => 'review',
                    default => 'action',
                };
            }

            return $assignment->opened_at ? 'complete' : 'action';
        };

        $totalContracts = $assignments->count();
        $completedContracts = $assignments->filter(fn (ContractRecipient $assignment): bool => $getState($assignment) === 'complete')->count();
        $awaitingHrReview = $assignments->filter(fn (ContractRecipient $assignment): bool => $getState($assignment) === 'review')->count();
        $needsAction = $totalContracts - $completedContracts - $awaitingHrReview;
        $progressPercent = $totalContracts > 0 ? (int) round($completedContracts / $totalContracts * 100) : 0;

        $recentContracts = $assignments->take(5)->map(function (ContractRecipient $assignment) use ($getState): array {
            $contract = $assignment->contract;
            $state = $getState($assignment);
            $isReturnRequired = $contract->response_mode === 'requires_return';

            return [
                'id' => $contract->id,
                'title' => $contract->title,
                'date' => ($assignment->received_at ?? $contract->sent_at ?? $assignment->created_at)?->format('M j, Y'),
                'instructions' => $isReturnRequired ? 'Complete and return for HR review' : 'Final copy',
                'status' => match (true) {
                    $state === 'complete' && $isReturnRequired => 'Approved',
                    $state === 'complete' => 'Complete',
                    $state === 'review' => 'Waiting for HR',
                    $assignment->status === 'Changes Requested' => 'Revision requested',
                    $assignment->opened_at === null => 'Not opened',
                    default => 'Needs your action',
                },
                'status_class' => match (true) {
                    $state === 'complete' => 'complete',
                    $state === 'review' => 'review',
                    $assignment->status === 'Changes Requested' => 'revision',
                    default => 'action',
                },
                'feedback' => $assignment->status === 'Changes Requested' ? $assignment->review_feedback : null,
            ];
        })->values();

        return view('auth.stay-tuned', [
            'profileType' => $user->intern || $user->employee?->employment_type === 'Internship' ? 'Intern' : 'Employee',
            'departmentName' => $user->department?->department_name
                ?? $user->employee?->department?->department_name
                ?? $user->intern?->department?->department_name,
            'totalContracts' => $totalContracts,
            'completedContracts' => $completedContracts,
            'awaitingHrReview' => $awaitingHrReview,
            'needsAction' => $needsAction,
            'progressPercent' => $progressPercent,
            'recentContracts' => $recentContracts,
        ]);
    }
}
