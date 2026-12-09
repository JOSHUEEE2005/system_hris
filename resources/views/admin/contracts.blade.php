<x-admin-layout title="Contracts">
    @php
        $previewableMimeTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $createdByMeCount = $canManageContracts
            ? $contracts->where('created_by', auth()->id())->count()
            : 0;
    @endphp

    <section class="sa-head">
        <h1>{{ $canManageContracts ? 'CONTRACTS AND FILES' : 'MY CONTRACTS' }}</h1>
        <strong>Hi, {{ auth()->user()->name }}</strong>
    </section>

    @if (session('status'))
        <p class="contract-flash contract-flash-success" role="status">{{ session('status') }}</p>
    @endif
    @if (session('warning'))
        <p class="contract-flash contract-flash-warning" role="alert">{{ session('warning') }}</p>
    @endif
    @if ($errors->any())
        <div class="contract-flash contract-flash-error" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <main class="contract-page {{ $canManageContracts ? 'contract-page-manager' : '' }}">
        <div class="contract-page-heading">
            <div>
                <h2>{{ $canManageContracts ? 'Contracts and files' : 'Contracts shared with you' }}</h2>
                <p>{{ $canManageContracts ? 'Create a contract or upload a file, then deliver it to a department or selected employees.' : 'Open or download contracts sent to you by HR. Your access is recorded automatically.' }}</p>
            </div>
        </div>

        @if ($canManageContracts)
            <div class="contract-toolbar">
                <label class="contract-search"><span aria-hidden="true">⌕</span><input id="contract-search" type="search" placeholder="Search contract or file name" aria-label="Search contracts"></label>
                <div class="contract-toolbar-actions">
                    <form class="contract-folder-create" method="POST" action="{{ route('admin.contracts.folders.store') }}">
                        @csrf
                        <label class="sr-only" for="contract-folder-name">New folder name</label>
                        <input id="contract-folder-name" name="name" value="{{ old('name') }}" maxlength="100" placeholder="New folder name" required>
                        <button class="contract-action-secondary" type="submit">＋ New Folder</button>
                    </form>
                    <button id="open-contract-modal" class="contract-primary-button" type="button">＋ <span>New Contract</span></button>
                </div>
            </div>
            @if ($errors->folder->any())
                <p class="contract-folder-error" role="alert">{{ $errors->folder->first('name') }}</p>
            @endif
            <nav class="contract-folder-filters" aria-label="Filter contracts by folder">
                <button class="contract-folder-filter" type="button" data-contract-folder-filter="all" aria-pressed="true">All contracts</button>
                <button class="contract-folder-filter contract-created-folder" type="button" data-contract-folder-filter="created-by-me" aria-pressed="false">
                    <span aria-hidden="true">▰</span> My created contracts <span class="contract-folder-count">{{ $createdByMeCount }}</span>
                </button>
                <button class="contract-folder-filter" type="button" data-contract-folder-filter="unfiled" aria-pressed="false">Unfiled</button>
                @foreach ($folders as $folder)
                    <button class="contract-folder-filter" type="button" data-contract-folder-filter="{{ $folder->id }}" aria-pressed="false">{{ $folder->name }}</button>
                @endforeach
            </nav>
        @elseif ($personalFolders->isNotEmpty())
            <p class="contract-personal-folder-label">Personal folder: {{ auth()->user()->name }}</p>
        @endif

        <div class="{{ $canManageContracts ? 'contract-manager-browser' : '' }}">
            <div class="{{ $canManageContracts ? 'contract-manager-content' : '' }}">
                @if ($contracts->isNotEmpty())
                    <div class="contract-section-heading-row">
                        <h3 class="contract-section-heading" @if ($canManageContracts) data-contract-view-heading @endif>{{ $canManageContracts ? 'Recently sent' : 'Recently sent to you' }}</h3>
                        @if ($canManageContracts && $contracts->count() > 4)
                            <button class="contract-show-all" type="button" data-contract-show-all aria-expanded="false">View all {{ $contracts->count() }} contracts</button>
                        @endif
                    </div>
                @endif
                @if ($contracts->isEmpty())
                    <div class="contract-empty">
                        <span class="contract-empty-icon" aria-hidden="true">▤</span>
                        <h3>{{ $canManageContracts ? 'No contracts yet' : 'Nothing has been shared with you yet' }}</h3>
                        <p>{{ $canManageContracts ? 'Add a contract to make it available in the selected employees’ portal.' : 'When HR sends you a contract, it will appear here.' }}</p>
                    </div>
                @else
                    <div class="contract-grid {{ $canManageContracts ? 'contract-grid-recent' : '' }}" id="contract-grid" @if ($canManageContracts) data-contract-limit="4" data-current-user-id="{{ auth()->id() }}" @endif>
                        @foreach ($contracts as $contract)
                    @php
                        $recipient = $canManageContracts ? null : $contract->recipients->first();
                        $hasApprovedResponse = $recipient?->status === 'Approved' && $recipient->returned_storage_path;
                        $isTemplate = $contract->content_html !== null && ! $hasApprovedResponse;
                        $displayFilename = $hasApprovedResponse ? $recipient->returned_filename : $contract->original_filename;
                        $displayMimeType = $hasApprovedResponse ? $recipient->returned_mime_type : $contract->mime_type;
                        $displayFileSize = $hasApprovedResponse ? $recipient->returned_file_size : $contract->file_size;
                        $isPreviewable = $isTemplate || in_array($displayMimeType, $previewableMimeTypes, true);
                        $isImage = str_starts_with($displayMimeType, 'image/');
                        $departmentName = $contract->department?->department_name;
                        $fileExtension = strtoupper(pathinfo($displayFilename, PATHINFO_EXTENSION) ?: 'FILE');
                        $recipientStatusLabel = match ($recipient?->status) {
                            'Opened' => 'Return needed',
                            'Submitted' => 'With HR for review',
                            'Changes Requested' => 'Revision requested',
                            'Approved' => 'Approved',
                            default => 'Action needed',
                        };
                        $recipientStatusClass = match ($recipient?->status) {
                            'Approved' => 'opened',
                            'Submitted' => 'review',
                            'Changes Requested' => 'revision',
                            default => $contract->response_mode === 'requires_return'
                                ? 'pending'
                                : ($recipient?->opened_at ? 'opened' : 'neutral'),
                        };
                    @endphp
                    <article
                        class="contract-card"
                        id="contract-{{ $contract->id }}"
                        data-contract-card
                        @if (! $canManageContracts)
                            data-employee-contract-card
                            role="button"
                            tabindex="0"
                            aria-haspopup="dialog"
                            aria-controls="employee-contract-details-dialog"
                            aria-expanded="false"
                            aria-label="Open contract details for {{ $contract->title }}"
                            data-employee-open-url="{{ route('admin.contracts.opened', $contract) }}"
                            data-employee-csrf-token="{{ csrf_token() }}"
                            data-employee-preview-url="{{ $isPreviewable ? route('admin.contracts.preview', [$contract, 'track_open' => 1]) : '' }}"
                        @endif
                        data-contract-index="{{ $loop->index }}"
                        data-folder-id="{{ $contract->folder_id ?? '' }}"
                        data-contract-created-by="{{ $contract->created_by ?? '' }}"
                        data-contract-response-mode="{{ $contract->response_mode }}"
                        data-recipient-user-ids="{{ $contract->recipients->pluck('user_id')->implode(',') }}"
                        data-search="{{ strtolower($contract->title.' '.$contract->original_filename.' '.($departmentName ?? '')) }}"
                        @if ($canManageContracts)
                            data-contract-delete-url="{{ route('admin.contracts.destroy', $contract) }}"
                        @endif
                    >
                        <div class="contract-preview">
                            @if ($canManageContracts && $isPreviewable && $isImage)
                                <img src="{{ route('admin.contracts.preview', $contract) }}" alt="Preview of {{ $contract->original_filename }}" loading="lazy">
                            @elseif ($canManageContracts && ($contract->mime_type === 'application/pdf' || $isTemplate))
                                <iframe src="{{ route('admin.contracts.preview', $contract) }}" title="Preview of {{ $contract->original_filename }}" loading="lazy"></iframe>
                            @else
                                <div class="contract-file-placeholder">
                                    <span>{{ $fileExtension }}</span>
                                    <strong>{{ $isPreviewable ? 'Preview available' : 'File preview' }}</strong>
                                    <small>{{ $isPreviewable ? ($canManageContracts ? 'Open preview to view this file' : 'Select this contract to preview it') : 'Download to view this file type' }}</small>
                                </div>
                            @endif
                        </div>
                        <div class="contract-card-body">
                            <div class="contract-title-row">
                                <div>
                                    @if ($canManageContracts)
                                        <h3>{{ $contract->title }}</h3>
                                    @else
                                        <div class="employee-contract-open-trigger">
                                            <span>{{ $contract->title }}</span>
                                            <small>View details and actions</small>
                                        </div>
                                    @endif
                                    <p class="contract-filename" title="{{ $displayFilename }}">{{ $displayFilename }}</p>
                                </div>
                                @if ($canManageContracts)
                                    <span class="contract-status-badge sent">Sent</span>
                                @else
                                    <span class="contract-status-badge {{ $contract->response_mode === 'requires_return' ? $recipientStatusClass : ($recipient->opened_at ? 'opened' : 'pending') }}">
                                        {{ $contract->response_mode === 'requires_return' ? $recipientStatusLabel : ($recipient->opened_at ? 'Opened' : 'Not opened') }}
                                    </span>
                                @endif
                            </div>
                            @if ($canManageContracts && $contract->folder)
                                <span class="contract-folder-label">{{ $contract->folder->name }}</span>
                            @endif
                            <div class="contract-card-meta">
                                <span>{{ $contract->sent_at?->format('M j, Y') ?? $contract->created_at?->format('M j, Y') }}</span>
                                <span>{{ number_format($displayFileSize / 1024, 0) }} KB</span>
                            </div>
                            @if ($canManageContracts)
                                <p class="contract-audience">
                                    {{ $contract->recipient_type === 'department' ? 'Department: '.($departmentName ?? 'Department removed') : ($contract->recipient_type === 'all' ? 'All active employees and interns' : 'Selected employees') }}
                                    <span>{{ $contract->recipients_count }} {{ $contract->recipients_count === 1 ? 'recipient' : 'recipients' }}</span>
                                </p>
                                <p class="contract-audience-mode">{{ $contract->response_mode === 'requires_return' ? 'Complete and return for HR review' : 'Final copy — no response needed' }}</p>
                                <div class="contract-receipt-track">
                                    <span>{{ $contract->opened_recipients_count }} opened</span>
                                    <span>{{ $contract->pending_recipients_count }} not opened</span>
                                </div>
                                <button class="contract-manage-open" type="button" data-contract-details-open>Open contract</button>
                                <div class="contract-recipient-status-list" data-contract-recipient-status-list>
                                    @foreach ($contract->recipients as $contractRecipient)
                                        <div
                                            class="contract-recipient-status"
                                            data-recipient-status-user="{{ $contractRecipient->user_id }}"
                                            data-recipient-removal-url="{{ route('admin.contracts.recipients.destroy', [$contract, $contractRecipient]) }}"
                                            hidden
                                        >
                                            <strong>{{ $contractRecipient->user?->name ?? 'Former user' }}</strong>
                                            <span class="{{ match (true) {
                                                $contractRecipient->status === 'Approved' => 'opened',
                                                $contractRecipient->status === 'Submitted' => 'review',
                                                $contractRecipient->status === 'Changes Requested' => 'revision',
                                                $contract->response_mode === 'requires_return' => 'pending',
                                                $contractRecipient->opened_at !== null => 'opened',
                                                default => 'neutral',
                                            } }}">
                                                {{ $contractRecipient->status === 'Approved' ? 'Approved' : ($contractRecipient->status === 'Submitted' ? 'Submitted for review' : ($contractRecipient->status === 'Changes Requested' ? 'Revision requested' : ($contractRecipient->opened_at ? 'Opened '.$contractRecipient->opened_at->format('M j, Y g:i A') : 'Not opened yet'))) }}
                                            </span>
                                            @if ($contract->response_mode === 'requires_return' && $contractRecipient->returned_storage_path)
                                                @if (in_array($contractRecipient->returned_mime_type, $previewableMimeTypes, true))
                                                    <a class="contract-review-download" href="{{ route('admin.contracts.response.preview', [$contract, $contractRecipient]) }}" target="_blank" rel="noopener">
                                                        <span class="contract-review-download-icon" aria-hidden="true">FILE</span>
                                                        <span class="contract-review-download-copy"><strong>View submitted file</strong><small>Open the version they sent to HR</small></span>
                                                        <span class="contract-review-download-action">OPEN</span>
                                                    </a>
                                                @else
                                                    <a class="contract-review-download" href="{{ route('admin.contracts.response.download', [$contract, $contractRecipient]) }}">
                                                        <span class="contract-review-download-icon" aria-hidden="true">FILE</span>
                                                        <span class="contract-review-download-copy"><strong>Download submitted file</strong><small>This file type cannot be previewed here</small></span>
                                                        <span class="contract-review-download-action">DOWNLOAD</span>
                                                    </a>
                                                @endif
                                            @endif
                                            @if ($contract->response_mode === 'requires_return' && $contractRecipient->review_feedback)
                                                <p class="contract-review-feedback"><strong>Feedback:</strong> {{ $contractRecipient->review_feedback }}</p>
                                            @endif
                                            @if ($contract->response_mode === 'requires_return' && $contractRecipient->status === 'Submitted')
                                                <div class="contract-review-actions">
                                                    <form method="POST" action="{{ route('admin.contracts.response.approve', [$contract, $contractRecipient]) }}">
                                                        @csrf
                                                        <button class="contract-action-primary" type="submit">Approve</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.contracts.response.changes', [$contract, $contractRecipient]) }}">
                                                        @csrf
                                                        <label class="sr-only" for="feedback-{{ $contractRecipient->id }}">Revision feedback for {{ $contractRecipient->user?->name ?? 'recipient' }}</label>
                                                        <textarea id="feedback-{{ $contractRecipient->id }}" name="feedback" maxlength="5000" placeholder="Explain what needs revision" required></textarea>
                                                        <button class="contract-action-secondary" type="submit">Request revision</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="contract-sender">Sent by {{ $contract->createdBy?->name ?? 'HR' }}</p>
                            @endif
                            <div class="contract-card-actions" data-contract-card-actions>
                                @if ($isPreviewable)
                                    <a class="contract-action-secondary" href="{{ route('admin.contracts.preview', [$contract, 'track_open' => 1]) }}" target="_blank" rel="noopener">Preview</a>
                                @endif
                                @if ($isTemplate)
                                    <a class="contract-action-primary" href="{{ route('admin.contracts.download', [$contract, 'format' => 'pdf']) }}">PDF</a>
                                    <a class="contract-action-secondary" href="{{ route('admin.contracts.download', [$contract, 'format' => 'docx']) }}">Word</a>
                                    @if ($contract->original_pdf_path)
                                        <a class="contract-action-secondary" href="{{ route('admin.contracts.download', [$contract, 'original' => 1]) }}">Original PDF</a>
                                        <a class="contract-action-secondary" href="{{ route('admin.contracts.preview', [$contract, 'original' => 1, 'track_open' => 1]) }}" target="_blank" rel="noopener">View original</a>
                                    @endif
                                @else
                                    <a class="contract-action-primary" href="{{ route('admin.contracts.download', $contract) }}">Download</a>
                                @endif
                                @if ($canManageContracts)
                                    @if (! $isTemplate && in_array(strtolower(pathinfo($contract->original_filename, PATHINFO_EXTENSION)), ['pdf', 'docx'], true))
                                        <form method="POST" action="{{ route('admin.contracts.convert-editor', $contract) }}">
                                            @csrf
                                            <button class="contract-action-secondary" type="submit">Convert & edit</button>
                                        </form>
                                    @endif
                                    @if ($isTemplate && $contract->original_pdf_path)
                                        <form method="POST" action="{{ route('admin.contracts.convert-editor', $contract) }}" onsubmit="return confirm('This replaces the current editable content with a fresh conversion of the original PDF and resets recipient opened statuses. Continue?')">
                                            @csrf
                                            <button class="contract-action-secondary" type="submit">Rebuild from Original</button>
                                        </form>
                                    @endif
                                    <button
                                        class="contract-action-secondary"
                                        type="button"
                                        data-contract-edit
                                        data-contract-id="{{ $contract->id }}"
                                        data-update-url="{{ route('admin.contracts.update', $contract) }}"
                                        data-delete-url="{{ route('admin.contracts.destroy', $contract) }}"
                                        data-title="{{ $contract->title }}"
                                        data-filename="{{ $contract->original_filename }}"
                                        data-recipient-type="{{ $contract->recipient_type }}"
                                        data-response-mode="{{ $contract->response_mode }}"
                                        data-source-type="{{ $isTemplate ? 'editor' : 'upload' }}"
                                        data-content-html="{{ $contract->content_html }}"
                                        data-department-id="{{ $contract->department_id ?? '' }}"
                                        data-recipient-ids="{{ $contract->recipients->pluck('user_id')->implode(',') }}"
                                        data-folder-id="{{ $contract->folder_id ?? '' }}"
                                    >Edit</button>
                                @endif
                                @if (! $canManageContracts && $recipient->opened_at)
                                    <span class="contract-opened-date">Opened {{ $recipient->opened_at->format('M j, Y g:i A') }}</span>
                                @endif
                            </div>
                            @if (! $canManageContracts && $contract->response_mode === 'requires_return')
                                <section class="contract-response-panel" aria-label="Contract response">
                                    @if ($recipient->status === 'Approved')
                                        <p class="contract-response-message approved">Your submitted version is approved and is now your final copy.</p>
                                    @elseif ($recipient->status === 'Submitted')
                                        <p class="contract-response-message pending">Your file was sent to HR. You can upload a replacement while it is under review.</p>
                                        <a class="contract-action-secondary contract-own-response-link" href="{{ route('admin.contracts.response.own-download', $contract) }}">Download your submitted file</a>
                                    @elseif ($recipient->status === 'Changes Requested')
                                        <p class="contract-response-message revision">HR requested a revision. Update your file and send it back for another review.</p>
                                        @if ($recipient->review_feedback)
                                            <div class="contract-feedback-note"><strong>HR feedback</strong><p>{{ $recipient->review_feedback }}</p></div>
                                        @endif
                                        @if ($recipient->returned_storage_path)
                                            <a class="contract-action-secondary contract-own-response-link" href="{{ route('admin.contracts.response.own-download', $contract) }}">Download your previous submission</a>
                                        @endif
                                    @else
                                        <p class="contract-response-message pending">This copy needs your completed file before HR can finalize it.</p>
                                    @endif
                                    @if ($recipient->status !== 'Approved')
                                        <form class="contract-response-form" method="POST" action="{{ route('admin.contracts.response.submit', $contract) }}" enctype="multipart/form-data">
                                            @csrf
                                            <input type="hidden" name="employee_contract_modal_id" value="{{ $contract->id }}">
                                            <label for="response-file-{{ $contract->id }}">{{ in_array($recipient->status, ['Submitted', 'Changes Requested'], true) ? 'Replace completed file' : 'Upload completed file' }}</label>
                                            <input id="response-file-{{ $contract->id }}" type="file" name="file" accept=".pdf,.doc,.docx,.odt" required>
                                            <small>PDF or Word is recommended. Maximum file size: 35 MB.</small>
                                            <button class="contract-action-primary" type="submit">{{ in_array($recipient->status, ['Submitted', 'Changes Requested'], true) ? 'Send updated file to HR' : 'Send to HR for review' }}</button>
                                        </form>
                                    @endif
                                </section>
                            @endif
                        </div>
                    </article>
                        @endforeach
                    </div>
                @endif
                @if ($canManageContracts)
                    <p id="contract-search-empty" class="contract-search-empty" hidden>No contracts match your search or folder selection.</p>
                @endif
            </div>

            @if ($canManageContracts)
                <section class="contract-personal-folders">
                    <h3>Employee contracts</h3>
                    <p>Select a recipient’s folder to see the contracts sent to them and their opening progress.</p>
                    <div class="contract-status-legend" aria-label="Contract status color key">
                        <span class="complete">Completed / approved</span>
                        <span class="employee-action">Waiting on employee</span>
                        <span class="hr-review">With HR / revision needed</span>
                    </div>
                    <button class="contract-personal-folder-item contract-personal-folder-all" type="button" data-personal-folder-filter="">
                        <span class="contract-personal-folder-name">All recipient folders</span>
                        <small>{{ $personalFolders->count() }} folders</small>
                    </button>
                    @php
                        $personalFoldersByDepartment = $personalFolders->groupBy(fn ($folder) =>
                            $folder->user?->department?->department_name
                                ?? $folder->user?->employee?->department?->department_name
                                ?? $folder->user?->intern?->department?->department_name
                                ?? 'Unassigned department'
                        )->sortKeys();
                    @endphp
                    <div class="contract-department-folder-groups">
                        @foreach ($personalFoldersByDepartment as $departmentName => $departmentFolders)
                            <section class="contract-department-folder-group" aria-labelledby="contract-department-{{ $loop->index }}">
                                <h4 id="contract-department-{{ $loop->index }}">
                                    {{ $departmentName }}
                                    <span>{{ $departmentFolders->count() }} {{ $departmentFolders->count() === 1 ? 'folder' : 'folders' }}</span>
                                </h4>
                                <nav class="contract-personal-folder-list" aria-label="{{ $departmentName }} contract folders">
                                    @foreach ($departmentFolders as $folder)
                                        @php
                                            $totalContracts = $folder->user?->contract_recipients_count ?? 0;
                                            $openedContracts = $folder->user?->opened_contract_recipients_count ?? 0;
                                            $completedContracts = $folder->user?->completed_contract_recipients_count ?? 0;
                                            $employeeActionContracts = $folder->user?->employee_action_contract_recipients_count ?? 0;
                                            $hrReviewContracts = $folder->user?->hr_review_contract_recipients_count ?? 0;
                                            $completedProgress = $totalContracts > 0 ? $completedContracts / $totalContracts * 100 : 0;
                                            $employeeActionProgress = $totalContracts > 0 ? $employeeActionContracts / $totalContracts * 100 : 0;
                                            $hrReviewProgress = $totalContracts > 0 ? $hrReviewContracts / $totalContracts * 100 : 0;
                                            $progress = (int) round($completedProgress);
                                        @endphp
                                        <button class="contract-personal-folder-item" type="button" data-personal-folder-filter="{{ $folder->user_id }}" data-personal-contracts-open aria-haspopup="dialog" aria-controls="personal-contracts-modal">
                                            <span class="contract-personal-folder-name">{{ $folder->user?->name ?? $folder->name }}</span>
                                            <small>{{ $totalContracts }} {{ $totalContracts === 1 ? 'contract' : 'contracts' }}</small>
                                            <span
                                                @class(['contract-personal-folder-progress', 'is-empty' => $totalContracts === 0])
                                                role="progressbar"
                                                aria-label="Completed contracts for {{ $folder->user?->name ?? $folder->name }}"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                                aria-valuenow="{{ $progress }}"
                                                style="--completed-progress: {{ number_format($completedProgress, 2, '.', '') }}%; --employee-action-progress: {{ number_format($employeeActionProgress, 2, '.', '') }}%; --hr-review-progress: {{ number_format($hrReviewProgress, 2, '.', '') }}%"
                                            >
                                                <span>{{ $progress }}%</span>
                                            </span>
                                            <small>{{ $openedContracts }} opened</small>
                                            <span class="contract-personal-folder-status-summary" aria-label="Contract status counts">
                                                @if ($completedContracts > 0)
                                                    <span class="complete">{{ $completedContracts }} complete</span>
                                                @endif
                                                @if ($employeeActionContracts > 0)
                                                    <span class="employee-action">{{ $employeeActionContracts }} employee action</span>
                                                @endif
                                                @if ($hrReviewContracts > 0)
                                                    <span class="hr-review">{{ $hrReviewContracts }} HR / revision</span>
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </nav>
                            </section>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>

    @unless ($canManageContracts)
        @if (session('open_employee_contract_modal') || old('employee_contract_modal_id'))
            <span data-auto-open-employee-contract-modal="{{ session('open_employee_contract_modal') ?? old('employee_contract_modal_id') }}" hidden></span>
        @endif

        <dialog class="employee-contract-details-dialog" id="employee-contract-details-dialog" aria-labelledby="employee-contract-details-title">
            <header class="contract-modal-header">
                <div>
                    <span class="contract-modal-eyebrow">CONTRACT DETAILS</span>
                    <h2 id="employee-contract-details-title">Contract</h2>
                    <p data-employee-contract-modal-meta></p>
                </div>
                <button class="contract-modal-close" type="button" data-close-employee-contract-modal aria-label="Close dialog">×</button>
            </header>
            <div class="employee-contract-details-layout">
                <section class="employee-contract-details-preview" aria-label="Contract preview">
                    <div class="employee-contract-preview-toolbar">
                        <span>DOCUMENT PREVIEW</span>
                        <a data-employee-contract-open-preview href="#" target="_blank" rel="noopener" hidden>Open preview in new tab</a>
                    </div>
                    <iframe data-employee-contract-preview title="Contract document preview" hidden></iframe>
                    <div class="employee-contract-preview-unavailable" data-employee-contract-no-preview hidden>
                        <strong>FILE</strong>
                        <p>This file type cannot be previewed here. Use the download option to view it.</p>
                    </div>
                </section>
                <aside class="employee-contract-details-actions">
                    <div class="employee-contract-details-status" data-employee-contract-modal-status></div>
                    <p class="contract-response-message revision" data-employee-contract-open-error role="alert" hidden>We couldn't mark this contract as opened. Please close it and try again.</p>
                    <div data-employee-contract-actions-slot></div>
                    <div data-employee-contract-response-slot></div>
                </aside>
            </div>
        </dialog>
    @endunless

    @if ($canManageContracts)
        <div id="personal-contracts-modal" class="contract-modal" hidden>
            <button class="contract-modal-backdrop" type="button" data-close-personal-contracts aria-label="Close dialog"></button>
            <section class="contract-modal-panel contract-recipient-contracts-panel" role="dialog" aria-modal="true" aria-labelledby="personal-contracts-title" aria-describedby="personal-contracts-description">
                <header class="contract-modal-header">
                    <div>
                        <span class="contract-modal-eyebrow">PERSONNEL FILE</span>
                        <h2 id="personal-contracts-title">Employee document archive</h2>
                        <p id="personal-contracts-description">Contracts and documents shared with this employee or intern.</p>
                    </div>
                    <button class="contract-modal-close" type="button" data-close-personal-contracts aria-label="Close">×</button>
                </header>
                <div class="contract-recipient-archive-tools">
                    <div class="contract-recipient-archive-summary" id="personal-contracts-summary" aria-label="Personnel file summary"></div>
                    <div class="contract-recipient-archive-controls">
                        <label class="contract-recipient-archive-search">
                            <span aria-hidden="true">⌕</span>
                            <input id="personal-contracts-search" type="search" placeholder="Search this file" aria-label="Search personnel file">
                        </label>
                        <nav class="contract-recipient-archive-filters" aria-label="Filter personnel file documents">
                            <button type="button" data-personal-contract-filter="all" aria-pressed="true">All</button>
                            <button type="button" data-personal-contract-filter="action" aria-pressed="false">Employee action</button>
                            <button type="button" data-personal-contract-filter="review" aria-pressed="false">HR review</button>
                            <button type="button" data-personal-contract-filter="complete" aria-pressed="false">Complete</button>
                        </nav>
                    </div>
                </div>
                <div class="contract-recipient-contract-list" id="personal-contracts-list" aria-live="polite"></div>
            </section>
        </div>

        <div id="contract-details-modal" class="contract-modal" hidden>
            <button class="contract-modal-backdrop" type="button" data-close-contract-details aria-label="Close dialog"></button>
            <section class="contract-modal-panel contract-details-preview-panel" role="dialog" aria-modal="true" aria-labelledby="contract-details-title" aria-describedby="contract-details-description">
                <header class="contract-modal-header">
                    <div>
                        <span class="contract-modal-eyebrow">CONTRACT DETAILS</span>
                        <h2 id="contract-details-title">Contract</h2>
                        <p id="contract-details-description">Review this contract and recipient activity.</p>
                    </div>
                    <button class="contract-modal-close" type="button" data-close-contract-details aria-label="Close">×</button>
                </header>
                <div class="contract-details-layout">
                    <section class="contract-details-preview" aria-label="Contract preview">
                        <div class="contract-details-preview-toolbar">
                            <span>DOCUMENT PREVIEW</span>
                            <a data-contract-details-preview-link href="#" target="_blank" rel="noopener" hidden>Open preview in new tab</a>
                        </div>
                        <iframe data-contract-details-preview title="Contract document preview" hidden></iframe>
                        <div class="contract-details-preview-unavailable" data-contract-details-preview-unavailable hidden>
                            <strong>FILE</strong>
                            <p>This file type cannot be previewed here. Use the contract options to download it.</p>
                        </div>
                    </section>
                    <aside class="contract-details-actions">
                        <section class="contract-details-section" aria-labelledby="contract-recipient-review-heading">
                            <h3 id="contract-recipient-review-heading">Recipient activity and submissions</h3>
                            <div id="contract-details-recipient-slot"></div>
                        </section>
                        <section class="contract-details-section" aria-labelledby="contract-options-heading">
                            <h3 id="contract-options-heading">Contract options</h3>
                            <div id="contract-details-actions-slot"></div>
                        </section>
                    </aside>
                </div>
            </section>
        </div>

        <div id="contract-modal" class="contract-modal" @if (! $errors->any()) hidden @endif>
            <button class="contract-modal-backdrop" type="button" data-close-contract-modal aria-label="Close dialog"></button>
            <section class="contract-modal-panel" role="dialog" aria-modal="true" aria-labelledby="contract-modal-title" aria-describedby="contract-modal-description">
                <header class="contract-modal-header">
                    <div>
                        <span class="contract-modal-eyebrow">CONTRACT MANAGEMENT</span>
                        <h2 id="contract-modal-title">Send a new contract</h2>
                        <p id="contract-modal-description">Create a contract or upload a file and choose who should receive it.</p>
                    </div>
                    <button class="contract-modal-close" type="button" data-close-contract-modal aria-label="Close">×</button>
                </header>
                <form class="contract-form" method="POST" action="{{ route('admin.contracts.store') }}" data-store-url="{{ route('admin.contracts.store') }}" data-current-source="new" enctype="multipart/form-data">
                    @csrf
                    <input id="contract-method" type="hidden" name="_method" value="PUT" disabled>
                    <input id="contract-record-id" type="hidden" name="contract_id" value="{{ old('contract_id') }}">
                    <input id="contract-source" type="hidden" name="contract_source" value="{{ old('contract_source', 'upload') }}">
                    @if ($errors->any())
                        <div class="contract-form-errors" role="alert">
                            <strong>Please review the following:</strong>
                            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="contract-form-field">
                        <label for="contract-title">Contract title <span>*</span></label>
                        <input id="contract-title" name="title" value="{{ old('title') }}" maxlength="200" placeholder="e.g. Employment agreement — 2026" required>
                    </div>
                    <div class="contract-form-field">
                        <label for="contract-folder">Folder</label>
                        <select id="contract-folder" name="folder_id">
                            <option value="">No folder</option>
                            @foreach ($folders as $folder)
                                <option value="{{ $folder->id }}" @selected(old('folder_id') == $folder->id)>{{ $folder->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset class="contract-document-mode">
                        <legend>Contract content</legend>
                        <label><input type="radio" name="contract_document_mode" value="upload" @checked(old('contract_source', 'upload') === 'upload')><span>Upload file</span></label>
                        <label><input type="radio" name="contract_document_mode" value="editor" @checked(old('contract_source') === 'editor')><span>Create contract</span></label>
                    </fieldset>
                    <div id="contract-upload-panel" class="contract-form-field">
                        <label id="contract-file-label" for="contract-file">Contract file <span>*</span></label>
                        <input id="contract-file" type="file" name="file" @required(old('contract_source', 'upload') === 'upload')>
                        <small id="contract-file-help">Any file type is accepted, up to 35 MB. PDF and common image files preview here; other types can be downloaded.</small>
                        <p id="contract-current-file" class="contract-current-file" hidden>Current file: <strong id="contract-current-filename"></strong></p>
                    </div>
                    <div id="contract-editor-panel" class="contract-form-field" hidden>
                        <label for="contract-editor">Write your contract <span>*</span></label>
                        <div class="contract-editor-toolbar" role="toolbar" aria-label="Contract formatting">
                            <button type="button" data-contract-command="bold" aria-label="Bold"><strong>B</strong></button>
                            <button type="button" data-contract-command="italic" aria-label="Italic"><em>I</em></button>
                            <button type="button" data-contract-command="underline" aria-label="Underline"><u>U</u></button>
                            <button type="button" data-contract-command="insertUnorderedList" aria-label="Bulleted list">• List</button>
                            <button type="button" data-contract-command="insertOrderedList" aria-label="Numbered list">1. List</button>
                            <label class="contract-table-size"><span>Rows</span><input id="contract-table-rows" type="number" min="1" max="10" value="3"></label>
                            <label class="contract-table-size"><span>Columns</span><input id="contract-table-columns" type="number" min="1" max="10" value="3"></label>
                            <button type="button" data-contract-insert-table>Insert table</button>
                            <button type="button" data-contract-insert-section="header">Add header</button>
                            <button type="button" data-contract-insert-section="footer">Add footer</button>
                            <select id="contract-editor-block" aria-label="Text style">
                                <option value="p">Paragraph</option>
                                <option value="h1">Heading 1</option>
                                <option value="h2">Heading 2</option>
                                <option value="h3">Heading 3</option>
                            </select>
                            <label for="contract-placeholder">Insert field</label>
                            <select id="contract-placeholder" aria-label="Insert personalized field">
                                <option value="">Choose field</option>
                                <option value="[User Full Name]">User Full Name</option>
                                <option value="[Work Email]">Work Email</option>
                                <option value="[Department]">Department</option>
                                <option value="[Employee ID]">Employee ID</option>
                                <option value="[Designation]">Designation / Position</option>
                                <option value="[Starting Date]">Starting Date</option>
                                <option value="[Period]">Period</option>
                                <option value="[Role]">Role</option>
                                <option value="[Status]">Status</option>
                            </select>
                        </div>
                        <div id="contract-editor" class="contract-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Contract text">{!! $oldContractContentHtml !!}</div>
                        <textarea id="contract-content-html" name="content_html" hidden>{{ old('content_html') }}</textarea>
                        <small>Personalized fields are filled for each recipient. You can download the finished contract as PDF or Word.</small>
                    </div>
                    <fieldset class="contract-recipient-fieldset">
                        <legend>Send to <span>*</span></legend>
                        <div class="contract-recipient-modes">
                            <label><input type="radio" name="recipient_type" value="department" @checked(old('recipient_type', 'department') === 'department')><span><strong>Department</strong><small>Send to active users in one department</small></span></label>
                            <label><input type="radio" name="recipient_type" value="individual" @checked(old('recipient_type') === 'individual')><span><strong>Selected employees</strong><small>Choose one or more recipients</small></span></label>
                            <label><input type="radio" name="recipient_type" value="all" @checked(old('recipient_type') === 'all')><span><strong>All active employees and interns</strong><small>Exclude HR and administrator accounts</small></span></label>
                        </div>
                        <div id="contract-all-choice" class="contract-target-panel" hidden>
                            <p class="contract-audience-note">This contract will be shared with every active employee and intern account.</p>
                        </div>
                        <div id="contract-department-choice" class="contract-target-panel">
                            <label for="contract-department">Department</label>
                            <select id="contract-department" name="department_id">
                                <option value="">Select department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->department_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="contract-individual-choice" class="contract-target-panel" hidden>
                            @if ($recipients->isNotEmpty())
                                <div class="contract-form-field">
                                    <label for="contract-recipient-search">Search employees by name, email, or department</label>
                                    <input id="contract-recipient-search" type="search" placeholder="Search employees..." autocomplete="off">
                                </div>
                                <div class="contract-recipient-list">
                                    @foreach ($recipients as $recipient)
                                        @php
                                            $recipientDepartment = $recipient->department?->department_name
                                                ?? $recipient->employee?->department?->department_name
                                                ?? $recipient->intern?->department?->department_name;
                                            $oldRecipientIds = (array) old('recipient_ids', []);
                                        @endphp
                                        <label data-contract-recipient-option data-search="{{ strtolower($recipient->name.' '.$recipient->email.' '.($recipientDepartment ?? '')) }}">
                                            <input type="checkbox" name="recipient_ids[]" value="{{ $recipient->id }}" @checked(in_array($recipient->id, $oldRecipientIds))>
                                            <span><strong>{{ $recipient->name }}</strong><small>{{ $recipient->email }}{{ $recipientDepartment ? ' · '.$recipientDepartment : '' }}</small></span>
                                        </label>
                                    @endforeach
                                </div>
                                <p id="contract-recipient-search-empty" class="contract-no-recipients" hidden>No employees match your search.</p>
                            @else
                                <div class="contract-recipient-list">
                                    <p class="contract-no-recipients">No active employee accounts are available.</p>
                                </div>
                            @endif
                        </div>
                    </fieldset>
                    <fieldset class="contract-response-mode">
                        <legend>What should recipients do? <span>*</span></legend>
                        <label>
                            <input type="radio" name="response_mode" value="as_is" @checked(old('response_mode', 'as_is') === 'as_is') required>
                            <span><strong>Final copy — no response needed</strong><small>Recipients can read or download it. Opening marks it as complete.</small></span>
                        </label>
                        <label>
                            <input type="radio" name="response_mode" value="requires_return" @checked(old('response_mode') === 'requires_return') required>
                            <span><strong>Complete and return for HR review</strong><small>Recipients upload their completed file. HR can approve it or request revisions.</small></span>
                        </label>
                    </fieldset>
                    <p class="contract-private-note">The file is kept in private storage and will only be available to HR and the selected recipients.</p>
                    <div class="contract-modal-actions">
                        <button id="contract-delete-button" class="contract-delete-button" type="submit" form="contract-delete-form" hidden>Delete contract</button>
                        <button class="contract-cancel-button" type="button" data-close-contract-modal>Cancel</button>
                        <button id="contract-submit-button" class="contract-primary-button" type="submit">Upload and send</button>
                    </div>
                </form>
                <form id="contract-delete-form" method="POST" action="{{ route('admin.contracts') }}" hidden>
                    @csrf
                    @method('DELETE')
                </form>
            </section>
        </div>
    @endif

</x-admin-layout>
