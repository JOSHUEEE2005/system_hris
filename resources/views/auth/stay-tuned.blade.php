<x-admin-layout title="Home">
    @php
        $openEmployeeContractId = session('open_employee_contract') ?? old('employee_dashboard_contract_id');
    @endphp

    <div class="employee-dashboard">
        <section class="sa-head employee-dashboard-hero">
            <div class="employee-dashboard-greeting">
                <h1>Hi, {{ auth()->user()->name }}</h1>
                <span>{{ $profileTitle }} · {{ $departmentName ?? 'GPCCI' }}</span>
            </div>
            <a class="employee-dashboard-hero-action" href="{{ route('admin.contracts') }}">
                @if ($needsAction > 0)
                    Review {{ $needsAction }} {{ $needsAction === 1 ? 'pending item' : 'pending items' }}
                @elseif ($awaitingHrReview > 0)
                    Track HR review
                @else
                    View my contracts
                @endif
            </a>
        </section>

        @if ($openEmployeeContractId)
            <span data-auto-open-employee-contract="{{ $openEmployeeContractId }}" hidden></span>
        @endif

        <p class="employee-dashboard-intro">Your work documents, next steps, and HR essentials in one place.</p>

        <section class="sa-card employee-dashboard-overview" aria-label="Contract overview">
        <div class="employee-progress-card" aria-labelledby="contract-progress-title">
            <div class="employee-progress-header">
                <div>
                    <p class="employee-dashboard-eyebrow">CONTRACT CHECKLIST</p>
                    <h2 id="contract-progress-title">Contract progress</h2>
                    <p>
                        @if ($totalContracts > 0)
                            {{ $completedContracts }} of {{ $totalContracts }} {{ $totalContracts === 1 ? 'contract is' : 'contracts are' }} complete or approved.
                        @else
                            No contracts have been assigned to you yet.
                        @endif
                    </p>
                </div>
                <strong class="employee-progress-percent" style="--progress: {{ $progressPercent }}%">
                    <span class="employee-progress-value">{{ $progressPercent }}<small>%</small></span>
                </strong>
            </div>
            <div
                class="employee-progress-track"
                role="progressbar"
                aria-label="Contract progress by status"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ $progressPercent }}"
                aria-valuetext="{{ $completedContracts }} complete, {{ $needsAction }} needs action, {{ $awaitingHrReview }} with HR"
            >
                @if ($totalContracts > 0)
                    @if ($completedContracts > 0)
                        <span class="employee-progress-segment complete" style="flex: {{ $completedContracts }} 1 0%"></span>
                    @endif
                    @if ($needsAction > 0)
                        <span class="employee-progress-segment action" style="flex: {{ $needsAction }} 1 0%"></span>
                    @endif
                    @if ($awaitingHrReview > 0)
                        <span class="employee-progress-segment review" style="flex: {{ $awaitingHrReview }} 1 0%"></span>
                    @endif
                @else
                    <span class="employee-progress-segment empty"></span>
                @endif
            </div>
            <div class="employee-progress-stats">
                <div><span class="employee-status-dot complete"></span><span>Complete</span><strong>{{ $completedContracts }}</strong></div>
                <div><span class="employee-status-dot action"></span><span>Needs your action</span><strong>{{ $needsAction }}</strong></div>
                <div><span class="employee-status-dot review"></span><span>With HR for review</span><strong>{{ $awaitingHrReview }}</strong></div>
            </div>
        </div>

        <aside class="employee-next-step" aria-labelledby="employee-next-step-title">
            <p class="employee-dashboard-eyebrow">NEXT STEP</p>
            @if ($needsAction > 0)
                <h2 id="employee-next-step-title">{{ $needsAction }} {{ $needsAction === 1 ? 'item needs' : 'items need' }} your attention</h2>
                <p>Review unread contracts, complete a file, or respond to HR feedback.</p>
            @elseif ($awaitingHrReview > 0)
                <h2 id="employee-next-step-title">Your submission is with HR</h2>
                <p>{{ $awaitingHrReview }} {{ $awaitingHrReview === 1 ? 'contract is' : 'contracts are' }} waiting for review.</p>
            @elseif ($totalContracts > 0)
                <h2 id="employee-next-step-title">You are all caught up</h2>
                <p>Your assigned contracts are complete. New documents from HR will appear here.</p>
            @else
                <h2 id="employee-next-step-title">No action needed</h2>
                <p>When HR assigns a contract, it will appear here with its status and next steps.</p>
            @endif
            <a class="employee-next-step-link" href="{{ route('admin.contracts') }}">Go to contracts</a>
        </aside>
        </section>

        <div class="employee-dashboard-lower">
            <section class="sa-card employee-contracts-card" aria-labelledby="employee-contracts-title">
            <header class="employee-contracts-header">
                <div>
                    <p class="employee-dashboard-eyebrow">DOCUMENTS</p>
                    <h2 id="employee-contracts-title">Recent contracts</h2>
                </div>
                @if ($totalContracts > 0)
                    <span>{{ $totalContracts }} {{ $totalContracts === 1 ? 'assigned contract' : 'assigned contracts' }}</span>
                @endif
            </header>

            @if ($recentContracts->isNotEmpty())
                <nav class="employee-contract-filters" aria-label="Filter recent contracts">
                    <button type="button" data-employee-contract-filter="all" aria-pressed="true">All</button>
                    <button type="button" data-employee-contract-filter="action" aria-pressed="false">Action required</button>
                    <button type="button" data-employee-contract-filter="review" aria-pressed="false">Waiting for HR</button>
                    <button type="button" data-employee-contract-filter="complete" aria-pressed="false">Complete</button>
                </nav>
                <div class="employee-contract-list" data-employee-contract-list>
                    @foreach ($recentContracts as $contract)
                        <button
                            class="employee-contract-row"
                            type="button"
                            data-employee-home-contract-open
                            data-employee-contract-status="{{ $contract['status_class'] }}"
                            aria-haspopup="dialog"
                            aria-controls="employee-contract-dialog-{{ $contract['id'] }}"
                            aria-expanded="false"
                            aria-label="Open contract: {{ $contract['title'] }}"
                        >
                            <div class="employee-contract-copy">
                                <div class="employee-contract-title-row">
                                    <h3>{{ $contract['title'] }}</h3>
                                    <span class="employee-contract-status {{ $contract['status_class'] }}">{{ $contract['status'] }}</span>
                                </div>
                                <p>{{ $contract['instructions'] }}@if ($contract['date']) <span>{{ $contract['date'] }}</span>@endif</p>
                                @if ($contract['feedback'])
                                    <p class="employee-contract-feedback"><strong>HR feedback:</strong> {{ $contract['feedback'] }}</p>
                                @endif
                                <span class="employee-contract-open-hint">Open contract <span aria-hidden="true">&rarr;</span></span>
                            </div>
                        </button>
                    @endforeach
                </div>
                <p class="employee-contract-filter-empty" data-employee-contract-filter-empty hidden>No contracts match this filter.</p>
            @else
                <p class="employee-contract-empty">No contracts to display yet. Documents shared by HR will appear here.</p>
            @endif
            </section>

            <div class="employee-dashboard-sidebar">
                <aside class="sa-card employee-action-center" aria-labelledby="employee-action-center-title">
            <header class="employee-action-center-header">
                <div>
                    <p class="employee-dashboard-eyebrow">PRIORITY QUEUE</p>
                    <h2 id="employee-action-center-title">Action center</h2>
                </div>
                @if ($needsAction > 0)
                    <span class="employee-action-count">{{ $needsAction }} {{ $needsAction === 1 ? 'item' : 'items' }}</span>
                @endif
            </header>

            @if ($needsAction > 0 && $actionContracts->isNotEmpty())
                <p class="employee-action-center-intro">Start with these contracts that need your attention.</p>
                <div class="employee-action-list">
                    @foreach ($actionContracts as $contract)
                        <button
                            class="employee-action-item"
                            type="button"
                            data-employee-home-contract-open
                            aria-haspopup="dialog"
                            aria-controls="employee-contract-dialog-{{ $contract['id'] }}"
                            aria-expanded="false"
                        >
                            <span class="employee-action-item-copy">
                                <strong>{{ $contract['title'] }}</strong>
                                <small>{{ $contract['status'] }}@if ($contract['date']) · {{ $contract['date'] }}@endif</small>
                            </span>
                            <span class="employee-action-item-arrow" aria-hidden="true">&rarr;</span>
                        </button>
                    @endforeach
                </div>
                @if ($needsAction > $actionContracts->count())
                    <p class="employee-action-more">There may be older items needing attention. View all contracts for the complete list.</p>
                @endif
            @elseif ($needsAction > 0)
                <p class="employee-action-center-message">You have {{ $needsAction }} {{ $needsAction === 1 ? 'contract' : 'contracts' }} to review. Open your contract list to see the next steps.</p>
            @elseif ($awaitingHrReview > 0 && $reviewContracts->isNotEmpty())
                <p class="employee-action-center-intro">Your submitted files are with HR. You can open a contract to review its details.</p>
                <div class="employee-action-list">
                    @foreach ($reviewContracts as $contract)
                        <button
                            class="employee-action-item"
                            type="button"
                            data-employee-home-contract-open
                            aria-haspopup="dialog"
                            aria-controls="employee-contract-dialog-{{ $contract['id'] }}"
                            aria-expanded="false"
                        >
                            <span class="employee-action-item-copy">
                                <strong>{{ $contract['title'] }}</strong>
                                <small>Waiting for HR{{ $contract['date'] ? ' · '.$contract['date'] : '' }}</small>
                            </span>
                            <span class="employee-action-item-arrow" aria-hidden="true">&rarr;</span>
                        </button>
                    @endforeach
                </div>
                @if ($awaitingHrReview > $reviewContracts->count())
                    <p class="employee-action-more">{{ $awaitingHrReview }} contracts are currently with HR.</p>
                @endif
            @elseif ($totalContracts > 0)
                <div class="employee-action-clear">
                    <span aria-hidden="true">✓</span>
                    <div><strong>You’re all caught up</strong><p>Your assigned contracts are complete. New documents from HR will appear here.</p></div>
                </div>
            @else
                <p class="employee-action-center-message">When HR shares a contract, it will appear here with its status and next steps.</p>
            @endif

            <a class="employee-action-center-link" href="{{ route('admin.contracts') }}">View all contracts <span aria-hidden="true">&rarr;</span></a>
                </aside>

                <section class="sa-card employee-milestones" aria-labelledby="employee-milestones-title">
                    <h2 id="employee-milestones-title">Onboarding milestones</h2>
                    <ol class="employee-milestone-list">
                        @foreach ($onboardingMilestones as $milestone)
                            <li class="employee-milestone {{ $milestone['state'] }}">
                                <span class="employee-milestone-marker" aria-hidden="true">
                                    @if ($milestone['state'] === 'complete')✓@elseif ($milestone['state'] === 'current')•@endif
                                </span>
                                <span class="employee-milestone-copy">
                                    <strong>{{ $milestone['title'] }}</strong>
                                    <small>{{ $milestone['description'] }}</small>
                                </span>
                                <span class="employee-milestone-status">
                                    {{ $milestone['state'] === 'complete' ? 'Complete' : ($milestone['state'] === 'current' ? 'In progress' : 'Upcoming') }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section class="sa-card employee-hr-operations" aria-labelledby="employee-hr-operations-title">
                    <p class="employee-dashboard-eyebrow">HR OPERATIONS</p>
                    <h2 id="employee-hr-operations-title">Your HR essentials</h2>
                    <p>Manage time away and keep important dates in view.</p>
                    <div class="employee-hr-links">
                        @if (auth()->user()->hasPermission('leave_requests.self_manage'))
                            <a href="{{ route('employee.leaves') }}"><span aria-hidden="true">◷</span>Leave requests <span aria-hidden="true">→</span></a>
                        @endif
                        <a href="{{ route('employee.calendar') }}"><span aria-hidden="true">▦</span>My calendar <span aria-hidden="true">→</span></a>
                    </div>
                </section>
            </div>
        </div>

        @foreach ($recentContracts as $contract)
        <dialog
            class="employee-contract-dialog"
            id="employee-contract-dialog-{{ $contract['id'] }}"
            aria-labelledby="employee-contract-dialog-title-{{ $contract['id'] }}"
        >
            <header class="contract-modal-header">
                <div>
                    <span class="contract-modal-eyebrow">CONTRACT DETAILS</span>
                    <h2 id="employee-contract-dialog-title-{{ $contract['id'] }}">{{ $contract['title'] }}</h2>
                    <p>{{ $contract['instructions'] }}@if ($contract['date']) | {{ $contract['date'] }}@endif</p>
                </div>
                <button class="contract-modal-close" type="button" data-close-employee-contract aria-label="Close dialog">×</button>
            </header>

            <div class="employee-contract-modal-layout">
                <section class="employee-contract-preview-pane" aria-label="Contract preview">
                    <div class="employee-contract-preview-toolbar">
                        <span>DOCUMENT PREVIEW</span>
                        @if ($contract['is_previewable'])
                            <a href="{{ route('admin.contracts.preview', [$contract['id'], 'track_open' => 1]) }}" target="_blank" rel="noopener">Open in new tab</a>
                        @endif
                    </div>
                    @if ($contract['is_previewable'])
                        <iframe
                            data-contract-preview
                            data-src="{{ route('admin.contracts.preview', [$contract['id'], 'track_open' => 1]) }}"
                            title="Preview of {{ $contract['title'] }}"
                            loading="lazy"
                        ></iframe>
                    @else
                        <div class="employee-contract-preview-unavailable">
                            <strong>{{ strtoupper(pathinfo($contract['filename'], PATHINFO_EXTENSION) ?: 'FILE') }}</strong>
                            <p>A preview is not available for this file type. Download the file to view it.</p>
                        </div>
                    @endif
                </section>

                <aside class="employee-contract-modal-details">
                    <span class="employee-contract-status {{ $contract['status_class'] }}">{{ $contract['status'] }}</span>
                    <p class="employee-contract-modal-filename">{{ $contract['filename'] }}</p>

                    @if ($contract['response_mode'] === 'requires_return')
                        <section class="contract-response-panel" aria-label="Contract response">
                            @if ($contract['recipient_status'] === 'Approved')
                                <p class="contract-response-message approved">Your submitted version is approved and is now your final copy.</p>
                            @elseif ($contract['recipient_status'] === 'Submitted')
                                <p class="contract-response-message pending">Your file was sent to HR. You can upload a replacement while it is under review.</p>
                                <a class="contract-action-secondary contract-own-response-link" href="{{ route('admin.contracts.response.own-download', $contract['id']) }}">Download your submitted file</a>
                            @elseif ($contract['recipient_status'] === 'Changes Requested')
                                <p class="contract-response-message revision">HR requested a revision. Update your file and send it back for another review.</p>
                                @if ($contract['feedback'])
                                    <div class="contract-feedback-note"><strong>HR feedback</strong><p>{{ $contract['feedback'] }}</p></div>
                                @endif
                                @if ($contract['has_returned_file'])
                                    <a class="contract-action-secondary contract-own-response-link" href="{{ route('admin.contracts.response.own-download', $contract['id']) }}">Download your previous submission</a>
                                @endif
                            @else
                                <p class="contract-response-message pending">This copy needs your completed file before HR can finalize it.</p>
                            @endif

                            @if ((string) session('open_employee_contract') === (string) $contract['id'] && session('status'))
                                <p class="contract-response-message approved" role="status">{{ session('status') }}</p>
                            @endif
                            @if ((string) old('employee_dashboard_contract_id') === (string) $contract['id'] && $errors->has('file'))
                                <p class="contract-response-message revision" role="alert">{{ $errors->first('file') }}</p>
                            @endif

                            @if ($contract['recipient_status'] !== 'Approved')
                                <form class="contract-response-form" method="POST" action="{{ route('admin.contracts.response.submit', $contract['id']) }}" enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="employee_dashboard_contract_id" value="{{ $contract['id'] }}">
                                    <label for="employee-contract-response-file-{{ $contract['id'] }}">{{ in_array($contract['recipient_status'], ['Submitted', 'Changes Requested'], true) ? 'Replace completed file' : 'Upload completed file' }}</label>
                                    <input id="employee-contract-response-file-{{ $contract['id'] }}" type="file" name="file" accept=".pdf,.doc,.docx,.odt" required>
                                    <small>PDF or Word is recommended. Maximum file size: 35 MB.</small>
                                    <button class="contract-action-primary" type="submit">{{ in_array($contract['recipient_status'], ['Submitted', 'Changes Requested'], true) ? 'Send updated file to HR' : 'Send to HR for review' }}</button>
                                </form>
                            @endif
                        </section>
                    @else
                        <p class="employee-contract-final-copy">This is a final copy. No response is required.</p>
                    @endif

                    <div class="employee-contract-downloads">
                        @if ($contract['is_template'])
                            <a class="contract-action-primary" href="{{ route('admin.contracts.download', [$contract['id'], 'format' => 'pdf']) }}">Download PDF</a>
                            <a class="contract-action-secondary" href="{{ route('admin.contracts.download', [$contract['id'], 'format' => 'docx']) }}">Download Word</a>
                            @if ($contract['has_original_pdf'])
                                <a class="contract-action-secondary" href="{{ route('admin.contracts.download', [$contract['id'], 'original' => 1]) }}">Download original PDF</a>
                            @endif
                        @else
                            <a class="contract-action-primary" href="{{ route('admin.contracts.download', $contract['id']) }}">Download contract</a>
                        @endif
                    </div>
                </aside>
            </div>
        </dialog>
        @endforeach

        <style>
        .employee-dashboard .sa-head.employee-dashboard-hero{position:relative;min-height:76px;margin-bottom:10px;padding:14px 18px;overflow:hidden;border:0;border-bottom:0;border-radius:8px;background:linear-gradient(112deg,#0d1d35 0%,#102746 74%,#0d2946 100%);box-shadow:none}
        .employee-dashboard-hero:after{position:absolute;top:-62px;right:110px;width:210px;height:210px;border:1px solid #d6b45a40;border-radius:38px;content:"";transform:rotate(45deg);pointer-events:none}
        .employee-dashboard-greeting{position:relative;z-index:1;display:grid;gap:6px}
        .employee-dashboard-greeting h1{color:#d5b86b;font-size:clamp(17px,2vw,22px);font-weight:800;letter-spacing:-.02em}
        .employee-dashboard-greeting>span{width:max-content;border:1px solid #ffffff20;border-radius:999px;background:#ffffff16;padding:4px 9px;color:#e8eef5;font-size:10px;font-weight:700}
        .employee-dashboard-hero-action{position:relative;z-index:1;display:inline-flex;min-height:34px;align-items:center;justify-content:center;border:1px solid #c9ab5d;border-radius:6px;padding:7px 12px;color:#e2c36e;font-size:10px;font-weight:800;text-decoration:none}
        .employee-dashboard-hero-action:hover{background:#d4b35a18}
        .employee-dashboard-intro{margin:0 0 10px;color:#63788a;font-size:11px}
        .employee-dashboard-eyebrow{margin:0 0 4px;color:#71889a;font-size:10px;font-weight:800;letter-spacing:.13em}
        .employee-dashboard-overview{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(250px,.85fr);align-items:stretch;gap:16px;margin-bottom:12px;padding:14px}
        .employee-progress-card{min-width:0;align-self:center}
        .employee-progress-header{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .employee-progress-header .employee-dashboard-eyebrow{margin-bottom:3px}.employee-progress-header h2,.employee-contracts-header h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:16px;letter-spacing:-.02em}
        .employee-progress-header p:not(.employee-dashboard-eyebrow){margin:3px 0 0;color:#71889a;font-size:10px}
        .employee-progress-percent{display:grid;width:58px;height:58px;flex:none;place-items:center;border-radius:50%;background:conic-gradient(#2e8b62 0 var(--progress),#cdb05f var(--progress) 100%);font-family:Manrope,sans-serif;font-size:14px;line-height:1}
        .employee-progress-value{display:flex;width:48px;height:48px;align-items:center;justify-content:center;gap:1px;border-radius:50%;background:#fff;color:#17835d}
        .employee-progress-value small{font-size:9px}
        .employee-progress-track{display:flex;height:8px;gap:3px;margin:10px 0 8px;overflow:hidden;border-radius:999px;background:#e8edf1}
        .employee-progress-segment{display:block;height:100%;min-width:0;border-radius:999px;transition:flex-grow .25s ease}
        .employee-progress-segment.empty{flex:1;background:#e8edf1}
        .employee-progress-segment.complete{background:#2e8b62}
        .employee-progress-segment.action{background:#cdb05f}
        .employee-progress-segment.review{background:#356b9b}
        .employee-progress-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;padding-top:7px;border-top:1px solid #edf1f4}
        .employee-progress-stats>div{display:grid;grid-template-columns:8px minmax(0,1fr) auto;align-items:center;gap:5px;color:#526b7c;font-size:10px}
        .employee-progress-stats strong{color:#173c56;font-size:12px}
        .employee-status-dot{width:7px;height:7px;border-radius:50%;background:#94a3b8}.employee-status-dot.complete{background:#2e8b62}.employee-status-dot.action{background:#cdb05f}.employee-status-dot.review{background:#356b9b}
        .employee-next-step{display:flex;min-width:0;flex-direction:column;align-items:flex-start;justify-content:center;border-left:1px solid #e5ebef;padding:5px 0 5px 15px}
        .employee-next-step .employee-dashboard-eyebrow{color:#07558a}
        .employee-next-step h2{margin:1px 0 0;color:#142c4e;font-family:Manrope,sans-serif;font-size:15px;line-height:1.35}
        .employee-next-step>p:not(.employee-dashboard-eyebrow){margin:5px 0 0;color:#71889a;font-size:10px;line-height:1.45}
        .employee-next-step-link{display:inline-flex;align-items:center;margin-top:8px;color:#07558a;font-size:10px;font-weight:800}
        .employee-next-step-link:hover{text-decoration:underline}
        .employee-dashboard-lower{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(250px,.82fr);align-items:start;gap:12px}
        .employee-dashboard-sidebar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));min-width:0;align-items:start;gap:12px}
        .employee-contracts-card{padding:13px 15px}
        .employee-action-center{display:flex;grid-column:1/-1;min-width:0;flex-direction:column;padding:14px}
        .employee-action-center-header{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .employee-action-center h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:15px;letter-spacing:-.02em}
        .employee-action-count{flex:none;border-radius:999px;background:#fff5df;padding:4px 8px;color:#805d10;font-size:9px;font-weight:800}
        .employee-action-center-intro,.employee-action-center-message{margin:6px 0 0;color:#71889a;font-size:10px;line-height:1.5}
        .employee-action-list{display:grid;gap:7px;margin-top:10px}
        .employee-action-item{display:flex;width:100%;min-width:0;align-items:center;justify-content:space-between;gap:10px;border:1px solid #e5ebef;border-radius:8px;background:#f9fbfc;padding:9px 10px;color:inherit;cursor:pointer;font:inherit;text-align:left;transition:border-color .15s ease,background .15s ease}
        .employee-action-item:hover{border-color:#b9cbd8;background:#f1f7fa}
        .employee-action-item:focus-visible{outline:3px solid #0d5b88;outline-offset:2px}
        .employee-action-item-copy{display:grid;min-width:0;gap:4px}
        .employee-action-item-copy strong{overflow:hidden;color:#173c56;font-size:10px;text-overflow:ellipsis;white-space:nowrap}
        .employee-action-item-copy small{color:#71889a;font-size:9px}
        .employee-action-item-arrow{flex:none;color:#07558a;font-size:14px;font-weight:800}
        .employee-action-more{margin:7px 0 0;color:#71889a;font-size:9px;line-height:1.45}
        .employee-action-clear{display:flex;align-items:flex-start;gap:9px;margin-top:12px;border:1px solid #d5ebdf;border-radius:9px;background:#f3faf6;padding:11px}
        .employee-action-clear>span{display:grid;width:20px;height:20px;flex:none;place-items:center;border-radius:50%;background:#17835d;color:#fff;font-size:12px;font-weight:800}
        .employee-action-clear strong{color:#17633b;font-size:10px}
        .employee-action-clear p{margin:3px 0 0;color:#5d7d6a;font-size:9px;line-height:1.45}
        .employee-action-center-link{display:inline-flex;align-items:center;gap:5px;margin-top:auto;padding-top:12px;color:#07558a;font-size:10px;font-weight:800}
        .employee-action-center-link:hover{text-decoration:underline}
        .employee-milestones{padding:13px 15px}
        .employee-milestones h2,.employee-hr-operations h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:14px;letter-spacing:-.02em}
        .employee-milestone-list{position:relative;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;margin:13px 0 0;padding:0;list-style:none}
        .employee-milestone-list:before{position:absolute;top:8px;right:13%;left:13%;height:2px;background:#e1e7eb;content:""}
        .employee-milestone{position:relative;display:flex;min-width:0;flex-direction:column;align-items:center;gap:5px;padding:0 4px;text-align:center}
        .employee-milestone-marker{position:relative;z-index:1;display:grid;width:17px;height:17px;place-items:center;border:2px solid #cbd4da;border-radius:50%;background:#fff;color:#fff;font-size:10px;font-weight:900;line-height:1}
        .employee-milestone.complete .employee-milestone-marker{border-color:#17835d;background:#17835d}
        .employee-milestone.current .employee-milestone-marker{border-color:#142c4e;background:#142c4e}
        .employee-milestone-copy{display:grid;min-width:0;gap:3px}
        .employee-milestone-copy strong{color:#173c56;font-size:9px;line-height:1.2}
        .employee-milestone-copy small{color:#71889a;font-size:8px;line-height:1.3}
        .employee-milestone-status{border-radius:999px;background:#f0f3f5;padding:3px 5px;color:#667987;font-size:7px;font-weight:800;white-space:nowrap}
        .employee-milestone.complete .employee-milestone-status{background:#edf8f1;color:#17633b}
        .employee-milestone.current .employee-milestone-status{background:#fff5df;color:#805d10}
        .employee-hr-operations{padding:13px 15px}
        .employee-hr-operations .employee-dashboard-eyebrow{margin-bottom:4px;color:#71889a}
        .employee-hr-operations>p:not(.employee-dashboard-eyebrow){margin:4px 0 10px;color:#71889a;font-size:10px;line-height:1.4}
        .employee-hr-links{display:grid;gap:6px}
        .employee-hr-links a{display:flex;align-items:center;gap:8px;border:1px solid #e5ebef;border-radius:7px;background:#fafcfd;padding:8px 9px;color:#173c56;font-size:10px;font-weight:700;text-decoration:none}
        .employee-hr-links a:hover{border-color:#b9cbd8;background:#f1f7fa}
        .employee-hr-links a span:first-child{color:#07558a;font-size:13px}
        .employee-hr-links a span:last-child{margin-left:auto;color:#07558a}
        .employee-contracts-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:9px}
        .employee-contracts-header .employee-dashboard-eyebrow{margin-bottom:2px}.employee-contracts-header>span{color:#71889a;font-size:10px}
        .employee-contract-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .employee-contract-row{display:block;width:100%;min-width:0;border:1px solid #e5ebef;border-radius:8px;background:#fff;padding:9px 10px;color:inherit;cursor:pointer;font:inherit;text-align:left;transition:border-color .15s ease,box-shadow .15s ease,transform .15s ease}
        .employee-contract-row[hidden]{display:none}
        .employee-contract-row:hover{transform:translateY(-1px);border-color:#b9cbd8;box-shadow:0 3px 10px #142c4e12}
        .employee-contract-row:focus-visible{outline:3px solid #0d5b88;outline-offset:2px}
        .employee-contract-filters{display:flex;flex-wrap:wrap;gap:5px;margin:-1px 0 8px;padding-bottom:7px;border-bottom:1px solid #e5ebef}
        .employee-contract-filters button{border:1px solid #dfe6eb;border-radius:999px;background:#f7f9fa;padding:4px 9px;color:#526b7c;cursor:pointer;font:inherit;font-size:9px}
        .employee-contract-filters button[aria-pressed=true]{border-color:#142c4e;background:#142c4e;color:#fff}
        .employee-contract-filters button:focus-visible{outline:2px solid #0d5b88;outline-offset:2px}
        .employee-contract-filter-empty{margin:0;padding:14px 0;color:#71889a;font-size:10px}
        .employee-contract-copy{min-width:0}
        .employee-contract-title-row{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
        .employee-contract-copy h3{margin:1px 0 0;color:#173c56;font-size:11px;font-weight:700;line-height:1.35}
        .employee-contract-copy>p{margin:4px 0 0;color:#71889a;font-size:9px;line-height:1.35}
        .employee-contract-copy>p span{margin-left:4px;color:#92a0a9}
        .employee-contract-copy .employee-contract-feedback{color:#a34816}
        .employee-contract-open-hint{display:inline-block;margin-top:6px;color:#07558a;font-size:9px;font-weight:800}
        .employee-contract-status{flex:none;border:1px solid transparent;border-radius:999px;padding:3px 7px;font-size:8px;font-weight:800;white-space:nowrap}
        .employee-contract-status.complete{border-color:#cfe8d8;background:#f1faf4;color:#17633b}
        .employee-contract-status.action{border-color:#f0dfb0;background:#fffaf0;color:#8a650b}
        .employee-contract-status.review,.employee-contract-status.revision{border-color:#f0d7c4;background:#fff6ef;color:#9a4c1b}
        .employee-contract-empty{margin:0;border-top:1px solid #edf1f4;padding:12px 0 2px;color:#71889a;font-size:11px}
        .employee-contract-dialog{width:min(1180px,calc(100vw - 32px));max-width:none;height:min(88vh,850px);max-height:calc(100vh - 32px);overflow:hidden;border:1px solid #dce6ee;border-radius:14px;background:#fff;padding:0;color:#173c56;box-shadow:0 24px 70px #082b4666}
        .employee-contract-dialog::backdrop{background:#0b2944aa;backdrop-filter:blur(3px)}
        .employee-contract-dialog[open]{position:fixed;top:50%;left:50%;display:flex;flex-direction:column;margin:0;transform:translate(-50%,-50%)}
        .employee-contract-dialog .contract-modal-header{flex:none;padding:14px 18px}
        .employee-contract-dialog .contract-modal-header h2{max-width:900px;overflow-wrap:anywhere;font-size:18px}
        .employee-contract-dialog .contract-modal-header p{font-size:10px}
        .employee-contract-modal-layout{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(290px,.78fr);flex:1;min-height:0}
        .employee-contract-preview-pane{display:flex;min-width:0;min-height:0;flex-direction:column;gap:8px;border-right:1px solid #e0e8ed;background:#f2f5f7;padding:12px}
        .employee-contract-preview-toolbar{display:flex;min-height:24px;align-items:center;justify-content:space-between;gap:12px;color:#71889a;font-size:9px;font-weight:800;letter-spacing:.1em}
        .employee-contract-preview-toolbar a{color:#07558a;font-size:10px;letter-spacing:normal;text-decoration:none}
        .employee-contract-preview-toolbar a:hover{text-decoration:underline}
        .employee-contract-preview-pane iframe{width:100%;min-height:0;flex:1;border:1px solid #dfe7ed;border-radius:8px;background:#fff}
        .employee-contract-preview-unavailable{display:grid;flex:1;align-content:center;justify-items:center;gap:10px;border:1px solid #dfe7ed;border-radius:8px;background:#fff;padding:24px;text-align:center}
        .employee-contract-preview-unavailable strong{display:grid;min-width:54px;min-height:54px;place-items:center;border-radius:12px;background:#e8f0f6;color:#07558a;font-size:12px}
        .employee-contract-preview-unavailable p{max-width:300px;margin:0;color:#71889a;font-size:11px;line-height:1.5}
        .employee-contract-modal-details{min-width:0;overflow-y:auto;padding:14px}
        .employee-contract-modal-details>.employee-contract-status{display:inline-flex;margin-bottom:8px;padding:5px 9px;font-size:10px}
        .employee-contract-modal-filename{margin:0;color:#71889a;font-size:10px;overflow-wrap:anywhere}
        .employee-contract-final-copy{margin:10px 0 0;border:1px solid #dfe7ed;border-radius:8px;background:#f8fafc;padding:10px;color:#526b7c;font-size:10px;line-height:1.5}
        .employee-contract-downloads{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;margin-top:11px}
        .employee-contract-dialog .contract-response-panel{margin-top:10px;padding:9px}
        .employee-contract-dialog .contract-response-form input[type=file]{font-size:9px}
        .employee-contract-dialog .contract-response-form small{line-height:1.4}
        @media(max-width:850px){.employee-dashboard-overview,.employee-dashboard-lower{grid-template-columns:1fr}.employee-next-step{border-top:1px solid #e5ebef;border-left:0;padding:12px 0 0}.employee-dashboard-sidebar{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}}
        @media(max-width:760px){.employee-contract-dialog{width:calc(100vw - 18px);height:calc(100vh - 18px);max-height:calc(100vh - 18px);border-radius:11px}.employee-contract-modal-layout{grid-template-columns:1fr;overflow-y:auto}.employee-contract-preview-pane{height:42vh;min-height:260px;border-right:0;border-bottom:1px solid #e0e8ed}.employee-contract-modal-details{overflow:visible}}
        @media(max-width:640px){.employee-dashboard .sa-head.employee-dashboard-hero{min-height:0;padding:12px;gap:8px}.employee-dashboard-hero:after{right:-70px}.employee-dashboard-hero-action{max-width:48%;font-size:9px;text-align:center}.employee-dashboard-intro{line-height:1.45}.employee-dashboard-overview,.employee-contracts-card{padding:12px}.employee-progress-stats{grid-template-columns:1fr;gap:8px}.employee-contract-list{grid-template-columns:1fr}.employee-dashboard-sidebar{grid-template-columns:1fr}.employee-hr-operations{grid-column:auto}.employee-milestone-status{font-size:7px;padding:3px 5px}.employee-contract-dialog .contract-modal-header{gap:10px;padding:12px}.employee-contract-dialog .contract-modal-header h2{font-size:16px}.employee-contract-modal-details{padding:12px}}
        @media(prefers-reduced-motion:reduce){.employee-progress-segment{transition:none}.employee-action-item{transition:none}}
        </style>
    </div>
</x-admin-layout>
