<?php

namespace App\Http\Controllers;

use App\Models\ContractRecipient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeDashboardController extends Controller
{
    private const PREVIEWABLE_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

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
            $hasApprovedResponse = $assignment->status === 'Approved' && $assignment->returned_storage_path;
            $previewMimeType = $hasApprovedResponse ? $assignment->returned_mime_type : $contract->mime_type;

            return [
                'id' => $contract->id,
                'title' => $contract->title,
                'date' => ($assignment->received_at ?? $contract->sent_at ?? $assignment->created_at)?->format('M j, Y'),
                'filename' => $hasApprovedResponse ? $assignment->returned_filename : $contract->original_filename,
                'is_template' => $contract->content_html !== null && ! $hasApprovedResponse,
                'is_previewable' => $hasApprovedResponse
                    ? in_array($previewMimeType, self::PREVIEWABLE_MIME_TYPES, true)
                    : ($contract->content_html !== null || in_array($previewMimeType, self::PREVIEWABLE_MIME_TYPES, true)),
                'has_original_pdf' => (bool) $contract->original_pdf_path,
                'has_returned_file' => (bool) $assignment->returned_storage_path,
                'response_mode' => $contract->response_mode,
                'recipient_status' => $assignment->status,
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
        $actionContracts = $recentContracts
            ->whereIn('status_class', ['action', 'revision'])
            ->take(3)
            ->values();
        $reviewContracts = $recentContracts
            ->where('status_class', 'review')
            ->take(3)
            ->values();
        $profileReady = (bool) ($user->worker_classification || $user->employee || $user->intern);
        $onboardingMilestones = [
            [
                'title' => 'Profile',
                'description' => $profileReady ? 'Your work profile is on file.' : 'HR is finishing your work profile.',
                'state' => $profileReady ? 'complete' : 'current',
            ],
            [
                'title' => 'Documents',
                'description' => match (true) {
                    $totalContracts === 0 => 'Documents shared by HR will appear here.',
                    $needsAction > 0 => 'Review or complete your assigned contracts.',
                    default => 'Your assigned contract tasks are complete.',
                },
                'state' => match (true) {
                    $totalContracts === 0 => 'upcoming',
                    $needsAction > 0 => 'current',
                    default => 'complete',
                },
            ],
            [
                'title' => 'HR review',
                'description' => match (true) {
                    $awaitingHrReview > 0 => 'Your submitted documents are with HR.',
                    $needsAction > 0 => 'Starts after you submit a document for review.',
                    $totalContracts > 0 => 'No contract reviews are outstanding.',
                    default => 'Starts when you submit a document for review.',
                },
                'state' => match (true) {
                    $awaitingHrReview > 0 => 'current',
                    $needsAction > 0 => 'upcoming',
                    $totalContracts > 0 => 'complete',
                    default => 'upcoming',
                },
            ],
        ];
        $profileType = $user->worker_classification
            ? ($user->worker_classification === 'Intern' ? 'Intern' : 'Employee')
            : ($user->intern || $user->employee?->employment_type === 'Internship' ? 'Intern' : 'Employee');
        $profileTitle = $profileType === 'Intern'
            ? ($user->intern?->designation ?? 'Intern')
            : ($user->employee?->position ?? 'Employee');

        return view('auth.stay-tuned', [
            'profileType' => $profileType,
            'profileTitle' => $profileTitle,
            'departmentName' => $user->department?->department_name
                ?? $user->employee?->department?->department_name
                ?? $user->intern?->department?->department_name,
            'totalContracts' => $totalContracts,
            'completedContracts' => $completedContracts,
            'awaitingHrReview' => $awaitingHrReview,
            'needsAction' => $needsAction,
            'progressPercent' => $progressPercent,
            'recentContracts' => $recentContracts,
            'actionContracts' => $actionContracts,
            'reviewContracts' => $reviewContracts,
            'onboardingMilestones' => $onboardingMilestones,
        ]);
    }
}
