<x-admin-layout title="Home">
    <section class="sa-head">
        <h1>HOME</h1>
        <strong>Hi, {{ auth()->user()->name }}</strong>
    </section>

    <header class="employee-dashboard-heading">
        <div>
            <p class="employee-dashboard-eyebrow">{{ strtoupper($profileType) }} WORKSPACE</p>
            <h2>Your HR overview</h2>
            <p>Track contract progress and see what needs your attention.</p>
        </div>
        <div class="employee-profile-summary">
            <span class="employee-profile-initial" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span><strong>{{ $profileType }}</strong><small>{{ $departmentName ?? 'GPCCI' }}</small></span>
        </div>
    </header>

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
                <strong class="employee-progress-percent">{{ $progressPercent }}<span>%</span></strong>
            </div>
            <div
                class="employee-progress-track"
                role="progressbar"
                aria-label="Completed or approved contracts"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ $progressPercent }}"
            ><span style="width: {{ $progressPercent }}%"></span></div>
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
            <div class="employee-contract-list">
                @foreach ($recentContracts as $contract)
                    <a
                        class="employee-contract-row"
                        href="{{ route('admin.contracts') }}#contract-{{ $contract['id'] }}"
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
                    </a>
                @endforeach
            </div>
        @else
            <p class="employee-contract-empty">No contracts to display yet. Documents shared by HR will appear here.</p>
        @endif
    </section>

    <style>
        .sa-head{min-height:54px;margin-bottom:12px;padding-top:12px;padding-bottom:12px}
        .employee-dashboard-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 12px}
        .employee-dashboard-eyebrow{margin:0 0 4px;color:#71889a;font-size:10px;font-weight:800;letter-spacing:.13em}
        .employee-dashboard-heading h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:20px;letter-spacing:-.03em}
        .employee-dashboard-heading>div:first-child>p:last-child{margin:3px 0 0;color:#71889a;font-size:11px}
        .employee-profile-summary{display:flex;align-items:center;gap:8px;min-width:170px;border:1px solid #dfe6eb;border-radius:9px;background:#fff;padding:6px 9px}
        .employee-profile-initial{display:grid;width:29px;height:29px;flex:none;place-items:center;border-radius:50%;background:#e8f0f6;color:#07558a;font-size:12px;font-weight:800}
        .employee-profile-summary>span:last-child{display:grid;gap:2px}.employee-profile-summary strong{color:#173c56;font-size:10px}.employee-profile-summary small{color:#71889a;font-size:9px}
        .employee-dashboard-overview{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(250px,.85fr);align-items:stretch;gap:16px;margin-bottom:12px;padding:14px}
        .employee-progress-card{min-width:0;align-self:center}
        .employee-progress-header{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .employee-progress-header .employee-dashboard-eyebrow{margin-bottom:3px}.employee-progress-header h2,.employee-contracts-header h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:16px;letter-spacing:-.02em}
        .employee-progress-header p:not(.employee-dashboard-eyebrow){margin:3px 0 0;color:#71889a;font-size:10px}
        .employee-progress-percent{color:#07558a;font-family:Manrope,sans-serif;font-size:27px;line-height:1}.employee-progress-percent span{font-size:13px}
        .employee-progress-track{height:8px;margin:10px 0 8px;overflow:hidden;border-radius:999px;background:#e8edf1}.employee-progress-track span{display:block;height:100%;border-radius:inherit;background:#17835d;transition:width .25s ease}
        .employee-progress-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;padding-top:7px;border-top:1px solid #edf1f4}
        .employee-progress-stats>div{display:grid;grid-template-columns:8px minmax(0,1fr) auto;align-items:center;gap:5px;color:#526b7c;font-size:10px}
        .employee-progress-stats strong{color:#173c56;font-size:12px}
        .employee-status-dot{width:7px;height:7px;border-radius:50%;background:#94a3b8}.employee-status-dot.complete{background:#17835d}.employee-status-dot.action{background:#d39a1e}.employee-status-dot.review{background:#d46b2d}
        .employee-next-step{display:flex;min-width:0;flex-direction:column;align-items:flex-start;justify-content:center;border-left:1px solid #e5ebef;padding:5px 0 5px 15px}
        .employee-next-step .employee-dashboard-eyebrow{color:#07558a}
        .employee-next-step h2{margin:1px 0 0;color:#142c4e;font-family:Manrope,sans-serif;font-size:15px;line-height:1.35}
        .employee-next-step>p:not(.employee-dashboard-eyebrow){margin:5px 0 0;color:#71889a;font-size:10px;line-height:1.45}
        .employee-next-step-link{display:inline-flex;align-items:center;margin-top:8px;color:#07558a;font-size:10px;font-weight:800}
        .employee-next-step-link:hover{text-decoration:underline}
        .employee-contracts-card{padding:13px 15px}
        .employee-contracts-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:9px}
        .employee-contracts-header .employee-dashboard-eyebrow{margin-bottom:2px}.employee-contracts-header>span{color:#71889a;font-size:10px}
        .employee-contract-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .employee-contract-row{display:block;min-width:0;border:1px solid #e5ebef;border-radius:8px;background:#fff;padding:9px 10px;color:inherit;text-decoration:none;transition:border-color .15s ease,box-shadow .15s ease,transform .15s ease}
        .employee-contract-row:hover{transform:translateY(-1px);border-color:#b9cbd8;box-shadow:0 3px 10px #142c4e12}
        .employee-contract-row:focus-visible{outline:3px solid #0d5b88;outline-offset:2px}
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
        @media(max-width:850px){.employee-dashboard-overview{grid-template-columns:1fr}.employee-next-step{border-top:1px solid #e5ebef;border-left:0;padding:12px 0 0}}
        @media(max-width:640px){.sa-head{min-height:0;padding-top:11px;padding-bottom:11px}.employee-dashboard-heading{align-items:flex-start;flex-direction:column;gap:10px}.employee-profile-summary{width:100%}.employee-dashboard-overview,.employee-contracts-card{padding:12px}.employee-progress-stats{grid-template-columns:1fr;gap:8px}.employee-contract-list{grid-template-columns:1fr}}
        @media(prefers-reduced-motion:reduce){.employee-progress-track span{transition:none}}
    </style>
</x-admin-layout>
