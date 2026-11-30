<x-admin-layout title="Home">
    <section class="sa-head">
        <h1>HOME</h1>
        <strong>Hi, {{ auth()->user()->name }}</strong>
    </section>

    <section class="employee-home-welcome" aria-labelledby="employee-home-title">
        <div>
            <p class="employee-home-eyebrow">{{ strtoupper($profileType) }} WORKSPACE</p>
            <h2 id="employee-home-title">Your HR journey, at a glance.</h2>
            <p>See your contract progress and find the next step from HR, all in one place.</p>
        </div>
        <div class="employee-home-profile">
            <span>MY PROFILE</span>
            <strong>{{ $profileType }}</strong>
            <small>{{ $departmentName ?? 'German-Philippine Chamber of Commerce and Industry' }}</small>
        </div>
    </section>

    <section class="sa-card employee-home-progress" aria-labelledby="contract-progress-title">
        <div class="employee-progress-header">
            <div>
                <p class="employee-home-eyebrow">YOUR CHECKLIST</p>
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
            <div class="complete"><strong>{{ $completedContracts }}</strong><span>Complete</span></div>
            <div class="action"><strong>{{ $needsAction }}</strong><span>Needs your action</span></div>
            <div class="review"><strong>{{ $awaitingHrReview }}</strong><span>With HR for review</span></div>
        </div>
    </section>

    <div class="employee-home-columns">
        <section class="sa-card employee-home-contracts" aria-labelledby="employee-contracts-title">
            <header class="employee-home-section-heading">
                <div>
                    <p class="employee-home-eyebrow">YOUR DOCUMENTS</p>
                    <h2 id="employee-contracts-title">Recent contracts</h2>
                </div>
                @if ($totalContracts > 0)
                    <a href="{{ route('admin.contracts') }}">View all <span aria-hidden="true">→</span></a>
                @endif
            </header>

            @if ($recentContracts->isNotEmpty())
                <div class="employee-contract-list">
                    @foreach ($recentContracts as $contract)
                        <article class="employee-contract-item">
                            <span class="employee-contract-icon" aria-hidden="true">DOC</span>
                            <div class="employee-contract-copy">
                                <h3>{{ $contract['title'] }}</h3>
                                <p>{{ $contract['instructions'] }}@if ($contract['date']) <span>· {{ $contract['date'] }}</span>@endif</p>
                                @if ($contract['feedback'])
                                    <p class="employee-contract-feedback"><strong>HR feedback:</strong> {{ $contract['feedback'] }}</p>
                                @endif
                            </div>
                            <span class="employee-contract-status {{ $contract['status_class'] }}">{{ $contract['status'] }}</span>
                        </article>
                    @endforeach
                </div>
                <a class="employee-contracts-link" href="{{ route('admin.contracts') }}">Open my contracts <span aria-hidden="true">↗</span></a>
            @else
                <div class="employee-contract-empty">
                    <span aria-hidden="true">✓</span>
                    <h3>Nothing to review yet</h3>
                    <p>When HR shares a contract with you, it will appear here with any actions or approval updates.</p>
                </div>
            @endif
        </section>

        <aside class="employee-home-next-step">
            <article class="sa-card">
                <p class="employee-home-eyebrow">NEXT STEP</p>
                @if ($needsAction > 0)
                    <h2>{{ $needsAction }} {{ $needsAction === 1 ? 'item needs' : 'items need' }} your attention</h2>
                    <p>Open the contract list to review unread documents, complete a file, or respond to HR feedback.</p>
                @elseif ($awaitingHrReview > 0)
                    <h2>Your submission is with HR</h2>
                    <p>{{ $awaitingHrReview }} {{ $awaitingHrReview === 1 ? 'contract is' : 'contracts are' }} waiting for HR to review. You can check back here for an update.</p>
                @elseif ($totalContracts > 0)
                    <h2>You’re all caught up</h2>
                    <p>Your assigned contracts are complete. Any new documents from HR will appear here.</p>
                @else
                    <h2>You’re all set for now</h2>
                    <p>There are no contract tasks waiting for you. New documents from HR will show up here.</p>
                @endif
                <a class="employee-next-step-link" href="{{ route('admin.contracts') }}">Go to contracts <span aria-hidden="true">→</span></a>
            </article>

            <article class="sa-card employee-status-guide">
                <h2>What the statuses mean</h2>
                <p><span class="employee-status-dot complete"></span><strong>Complete</strong> — opened or approved.</p>
                <p><span class="employee-status-dot action"></span><strong>Needs your action</strong> — open, complete, or revise.</p>
                <p><span class="employee-status-dot review"></span><strong>With HR</strong> — submitted and waiting for review.</p>
            </article>
        </aside>
    </div>

    <style>
        .employee-home-welcome{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:16px;border-radius:12px;background:linear-gradient(115deg,#142c4e,#07558a);padding:24px 28px;color:#fff;box-shadow:0 6px 18px #142c4e1c}
        .employee-home-welcome>div:first-child{max-width:620px}.employee-home-eyebrow{margin:0 0 7px;color:#638299;font-size:9px;font-weight:800;letter-spacing:.14em}.employee-home-welcome .employee-home-eyebrow{color:#f3c64e}.employee-home-welcome h2{margin:0;color:#fff;font-family:Manrope,sans-serif;font-size:clamp(23px,3vw,34px);letter-spacing:-.04em}.employee-home-welcome>div:first-child>p:last-child{max-width:500px;margin:9px 0 0;color:#e1ebf3;font-size:12px;line-height:1.6}
        .employee-home-profile{display:grid;min-width:190px;gap:5px;border:1px solid #ffffff3b;border-radius:10px;background:#ffffff12;padding:13px 15px}.employee-home-profile span{color:#d7e5ef;font-size:8px;font-weight:800;letter-spacing:.12em}.employee-home-profile strong{font-family:Manrope,sans-serif;font-size:17px}.employee-home-profile small{color:#d7e5ef;font-size:10px}
        .employee-home-progress{margin-bottom:16px;padding:19px 21px}.employee-progress-header{display:flex;align-items:center;justify-content:space-between;gap:12px}.employee-progress-header .employee-home-eyebrow{margin-bottom:4px}.employee-progress-header h2,.employee-home-section-heading h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:18px;letter-spacing:-.025em}.employee-progress-header p:not(.employee-home-eyebrow){margin:5px 0 0;color:#71889a;font-size:11px}.employee-progress-percent{color:#07558a;font-family:Manrope,sans-serif;font-size:30px;line-height:1}.employee-progress-percent span{font-size:15px}.employee-progress-track{height:11px;margin:14px 0 12px;overflow:hidden;border-radius:999px;background:#e8eef3}.employee-progress-track span{display:block;height:100%;border-radius:inherit;background:linear-gradient(90deg,#0d8c77,#39b9aa);transition:width .3s ease}.employee-progress-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.employee-progress-stats>div{display:flex;align-items:center;gap:8px;border-radius:7px;background:#f6f8fa;padding:8px 10px}.employee-progress-stats strong{color:#142c4e;font-size:15px}.employee-progress-stats span{color:#5d7180;font-size:10px;font-weight:700}.employee-progress-stats .complete{background:#effaf4}.employee-progress-stats .complete strong{color:#16804b}.employee-progress-stats .action{background:#fff8e6}.employee-progress-stats .action strong{color:#9a6b00}.employee-progress-stats .review{background:#fff2e9}.employee-progress-stats .review strong{color:#c05413}
        .employee-home-columns{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(240px,.85fr);align-items:start;gap:16px}.employee-home-contracts{min-width:0}.employee-home-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}.employee-home-section-heading .employee-home-eyebrow{margin-bottom:3px}.employee-home-section-heading>a{color:#07558a;font-size:10px;font-weight:800;white-space:nowrap}.employee-home-section-heading>a:hover,.employee-contracts-link:hover,.employee-next-step-link:hover{text-decoration:underline}
        .employee-contract-list{display:grid}.employee-contract-item{display:flex;min-width:0;align-items:center;gap:10px;border-bottom:1px solid #edf1f4;padding:11px 0}.employee-contract-icon{display:grid;width:36px;height:36px;flex:none;place-items:center;border-radius:9px;background:#eaf2f8;color:#07558a;font-size:8px;font-weight:900;letter-spacing:.04em}.employee-contract-copy{min-width:0;flex:1}.employee-contract-copy h3{overflow:hidden;margin:0;color:#173c56;font-size:11px;font-weight:800;text-overflow:ellipsis;white-space:nowrap}.employee-contract-copy>p{margin:4px 0 0;color:#708493;font-size:9px;line-height:1.45}.employee-contract-copy>p span{color:#92a0a9}.employee-contract-copy .employee-contract-feedback{color:#a34816}.employee-contract-status{flex:none;border-radius:999px;padding:5px 8px;font-size:8px;font-weight:800;white-space:nowrap}.employee-contract-status.complete{background:#dcfce7;color:#166534}.employee-contract-status.action{background:#fef3c7;color:#92400e}.employee-contract-status.review,.employee-contract-status.revision{background:#ffedd5;color:#9a3412}.employee-contracts-link,.employee-next-step-link{display:inline-flex;align-items:center;gap:7px;margin-top:12px;border-radius:7px;background:#0d5b88;padding:9px 12px;color:#fff;font-size:10px;font-weight:800}.employee-contract-empty{padding:27px 12px;text-align:center}.employee-contract-empty>span{display:inline-grid;width:34px;height:34px;place-items:center;border-radius:50%;background:#e8f7ef;color:#16804b;font-size:16px}.employee-contract-empty h3{margin:9px 0 4px;color:#173c56;font-size:13px}.employee-contract-empty p{max-width:350px;margin:0 auto;color:#71889a;font-size:10px;line-height:1.6}
        .employee-home-next-step{display:grid;gap:12px}.employee-home-next-step>.sa-card{padding:16px}.employee-home-next-step>.sa-card:first-child{border-top:3px solid #f1c34b}.employee-home-next-step h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:15px;line-height:1.35}.employee-home-next-step p:not(.employee-home-eyebrow){margin:8px 0 0;color:#71889a;font-size:10px;line-height:1.6}.employee-status-guide h2{margin-bottom:11px}.employee-status-guide p{display:flex;align-items:center;gap:6px;margin:8px 0!important;font-size:9px!important}.employee-status-guide p strong{color:#315d78}.employee-status-dot{width:7px;height:7px;flex:none;border-radius:50%;background:#94a3b8}.employee-status-dot.complete{background:#16a34a}.employee-status-dot.action{background:#eab308}.employee-status-dot.review{background:#ea580c}
        @media(max-width:850px){.employee-home-columns{grid-template-columns:1fr}.employee-home-next-step{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:560px){.employee-home-welcome{align-items:flex-start;flex-direction:column;padding:19px}.employee-home-profile{width:100%}.employee-progress-stats{grid-template-columns:1fr}.employee-home-next-step{grid-template-columns:1fr}.employee-contract-item{align-items:flex-start;flex-wrap:wrap}.employee-contract-copy{flex-basis:calc(100% - 50px)}.employee-contract-status{margin-left:46px}.employee-home-progress{padding:16px}}
        @media(prefers-reduced-motion:reduce){.employee-progress-track span{transition:none}}
    </style>
</x-admin-layout>
