<x-admin-layout title="Home">
    <section class="sa-head">
        <h1>HOME</h1>
        <strong>Hi, {{ auth()->user()->name }}</strong>
    </section>

    <header class="employee-dashboard-heading">
        <div>
            <p class="employee-dashboard-eyebrow">{{ strtoupper($profileType) }} WORKSPACE</p>
            <h2>Your HR overview</h2>
            <p>Track your contract progress and see what needs your attention.</p>
        </div>
        <div class="employee-profile-summary">
            <span class="employee-profile-initial" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span><strong>{{ $profileType }}</strong><small>{{ $departmentName ?? 'GPCCI' }}</small></span>
        </div>
    </header>

    <div class="employee-dashboard-overview">
        <section class="sa-card employee-progress-card" aria-labelledby="contract-progress-title">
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
        </section>

        <aside class="sa-card employee-next-step" aria-labelledby="employee-next-step-title">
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
    </div>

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
                    <article class="employee-contract-row">
                        <div class="employee-contract-copy">
                            <h3>{{ $contract['title'] }}</h3>
                            <p>{{ $contract['instructions'] }}@if ($contract['date']) <span>| {{ $contract['date'] }}</span>@endif</p>
                            @if ($contract['feedback'])
                                <p class="employee-contract-feedback"><strong>HR feedback:</strong> {{ $contract['feedback'] }}</p>
                            @endif
                        </div>
                        <span class="employee-contract-status {{ $contract['status_class'] }}">{{ $contract['status'] }}</span>
                    </article>
                @endforeach
            </div>
        @else
            <p class="employee-contract-empty">No contracts to display yet. Documents shared by HR will appear here.</p>
        @endif
    </section>

    <style>
        .sa-head{margin-bottom:12px}
        .employee-dashboard-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 12px}
        .employee-dashboard-eyebrow{margin:0 0 5px;color:#71889a;font-size:10px;font-weight:800;letter-spacing:.13em}
        .employee-dashboard-heading h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:21px;letter-spacing:-.03em}
        .employee-dashboard-heading>div:first-child>p:last-child{margin:5px 0 0;color:#71889a;font-size:12px}
        .employee-profile-summary{display:flex;align-items:center;gap:9px;min-width:180px;border:1px solid #dfe6eb;border-radius:9px;background:#fff;padding:7px 10px}
        .employee-profile-initial{display:grid;width:31px;height:31px;flex:none;place-items:center;border-radius:50%;background:#e8f0f6;color:#07558a;font-size:12px;font-weight:800}
        .employee-profile-summary>span:last-child{display:grid;gap:2px}.employee-profile-summary strong{color:#173c56;font-size:11px}.employee-profile-summary small{color:#71889a;font-size:10px}
        .employee-dashboard-overview{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(240px,.85fr);align-items:start;gap:12px;margin-bottom:12px}
        .employee-progress-card,.employee-next-step{padding:14px 16px}
        .employee-progress-header{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .employee-progress-header .employee-dashboard-eyebrow{margin-bottom:3px}.employee-progress-header h2,.employee-contracts-header h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:17px;letter-spacing:-.02em}
        .employee-progress-header p:not(.employee-dashboard-eyebrow){margin:4px 0 0;color:#71889a;font-size:10px}
        .employee-progress-percent{color:#07558a;font-family:Manrope,sans-serif;font-size:29px;line-height:1}.employee-progress-percent span{font-size:14px}
        .employee-progress-track{height:8px;margin:9px 0 8px;overflow:hidden;border-radius:999px;background:#e8edf1}.employee-progress-track span{display:block;height:100%;border-radius:inherit;background:#17835d;transition:width .25s ease}
        .employee-progress-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;padding-top:7px;border-top:1px solid #edf1f4}
        .employee-progress-stats>div{display:grid;grid-template-columns:8px minmax(0,1fr) auto;align-items:center;gap:6px;color:#526b7c;font-size:10px}
        .employee-progress-stats strong{color:#173c56;font-size:13px}
        .employee-status-dot{width:7px;height:7px;border-radius:50%;background:#94a3b8}.employee-status-dot.complete{background:#17835d}.employee-status-dot.action{background:#d39a1e}.employee-status-dot.review{background:#d46b2d}
        .employee-next-step{align-self:start;border-top:3px solid #0d5b88}
        .employee-next-step h2{margin:1px 0 0;color:#142c4e;font-family:Manrope,sans-serif;font-size:16px;line-height:1.35}
        .employee-next-step>p:not(.employee-dashboard-eyebrow){margin:5px 0 0;color:#71889a;font-size:10px;line-height:1.45}
        .employee-next-step-link{display:inline-flex;align-items:center;gap:6px;margin-top:8px;color:#07558a;font-size:10px;font-weight:800}
        .employee-next-step-link:hover{text-decoration:underline}
        .employee-contracts-card{padding:14px 16px}
        .employee-contracts-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:3px}
        .employee-contracts-header .employee-dashboard-eyebrow{margin-bottom:3px}.employee-contracts-header>span{color:#71889a;font-size:10px}
        .employee-contract-list{display:grid}
        .employee-contract-row{display:flex;align-items:center;justify-content:space-between;gap:14px;border-top:1px solid #edf1f4;padding:7px 0}
        .employee-contract-copy{min-width:0}
        .employee-contract-copy h3{margin:0;color:#173c56;font-size:12px;font-weight:700}
        .employee-contract-copy>p{margin:2px 0 0;color:#71889a;font-size:10px;line-height:1.35}.employee-contract-copy>p span{color:#92a0a9}
        .employee-contract-copy .employee-contract-feedback{color:#a34816}
        .employee-contract-status{flex:none;border:1px solid transparent;border-radius:999px;padding:4px 8px;font-size:9px;font-weight:800;white-space:nowrap}
        .employee-contract-status.complete{border-color:#cfe8d8;background:#f1faf4;color:#17633b}
        .employee-contract-status.action{border-color:#f0dfb0;background:#fffaf0;color:#8a650b}
        .employee-contract-status.review,.employee-contract-status.revision{border-color:#f0d7c4;background:#fff6ef;color:#9a4c1b}
        .employee-contract-empty{margin:0;border-top:1px solid #edf1f4;padding:12px 0 2px;color:#71889a;font-size:11px}
        @media(max-width:850px){.employee-dashboard-overview{grid-template-columns:1fr}.employee-next-step{width:100%}}
        @media(max-width:560px){.employee-dashboard-heading{align-items:flex-start;flex-direction:column;gap:12px}.employee-profile-summary{width:100%}.employee-progress-card,.employee-next-step,.employee-contracts-card{padding:15px}.employee-progress-stats{grid-template-columns:1fr;gap:9px}.employee-contract-row{align-items:flex-start;flex-direction:column;gap:7px}.employee-contract-status{align-self:flex-start}}
        @media(prefers-reduced-motion:reduce){.employee-progress-track span{transition:none}}
    </style>
</x-admin-layout>
