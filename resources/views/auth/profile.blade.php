<x-admin-layout title="My Profile">
    <section class="sa-head">
        <h1>MY PROFILE</h1>
        <strong>Personal profile</strong>
    </section>

    <style>
        .employee-profile-page{display:grid;gap:18px}
        .employee-profile-identity{display:flex;align-items:center;gap:18px;padding:24px;border:1px solid #dfe8ee;border-radius:14px;background:linear-gradient(115deg,#fff 0%,#f2f8fb 100%);box-shadow:0 4px 16px #142c4e0b}
        .employee-profile-avatar{display:grid;width:68px;height:68px;flex:none;place-items:center;border:4px solid #fff;border-radius:18px;background:linear-gradient(145deg,#142c4e,#176b8d);box-shadow:0 4px 12px #142c4e22;color:#fff;font-size:21px;font-weight:800;letter-spacing:.04em}
        .employee-profile-identity-copy{min-width:0}
        .employee-profile-eyebrow{margin:0 0 6px;color:#0b658d;font-size:10px;font-weight:800;letter-spacing:.13em}
        .employee-profile-identity h2{margin:0 0 6px;color:#142c4e;font-size:clamp(20px,2.2vw,27px);letter-spacing:-.03em}
        .employee-profile-identity-copy>p:last-child{margin:0;color:#6b8190;font-size:13px;line-height:1.5}
        .employee-profile-identity-state{display:flex;flex:none;flex-direction:column;align-items:flex-end;gap:8px;margin-left:auto}
        .employee-profile-badge,.employee-profile-status{display:inline-flex;align-items:center;gap:7px;min-height:30px;padding:6px 11px;border:1px solid #dce7ed;border-radius:999px;background:#fff;color:#15577d;font-size:11px;font-weight:800;white-space:nowrap}
        .employee-profile-status{color:#496373}
        .employee-profile-status i{width:7px;height:7px;border-radius:50%;background:#94a3b8}
        .employee-profile-status.is-active i{background:#21a675}
        .employee-profile-highlights{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        .employee-profile-highlight{min-width:0;padding:14px 16px;border:1px solid #e3eaf0;border-left:3px solid #e4bb45;border-radius:10px;background:#fff;box-shadow:0 3px 10px #142c4e08}
        .employee-profile-highlight dt{margin-bottom:7px;color:#7890a3;font-size:9px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}
        .employee-profile-highlight dd{margin:0;overflow-wrap:anywhere;color:#193c57;font-size:14px;font-weight:700;line-height:1.4}
        .employee-profile-notice{display:flex;align-items:flex-start;gap:10px;margin:0;padding:12px 14px;border:1px solid #e7edf1;border-radius:9px;background:#f8fbfc;color:#62798a}
        .employee-profile-notice-mark{display:grid;width:20px;height:20px;flex:none;place-items:center;border-radius:50%;background:#e5f0f5;color:#16577a;font-size:12px;font-weight:800}
        .employee-profile-notice p{margin:0;font-size:11px;line-height:1.55}
        .employee-profile-notice strong{color:#254a63}
        .employee-profile-sections{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .employee-profile-card{min-width:0;padding:20px;border:1px solid #e3eaf0;border-radius:12px;background:#fff;box-shadow:0 4px 14px #142c4e08}
        .employee-profile-card header{display:flex;align-items:flex-start;gap:11px;margin-bottom:12px}
        .employee-profile-section-number{display:grid;width:32px;height:32px;flex:none;place-items:center;border-radius:9px;background:#edf5f8;color:#14618a;font-size:10px;font-weight:800}
        .employee-profile-card h2{margin:1px 0 4px;color:#142c4e;font-size:14px;font-weight:800}
        .employee-profile-card header p{margin:0;color:#8193a0;font-size:11px;line-height:1.4}
        .employee-profile-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 20px;margin:0}
        .employee-profile-field{min-width:0;padding:12px 0;border-top:1px solid #edf1f3}
        .employee-profile-field dt{margin-bottom:5px;color:#7890a3;font-size:9px;font-weight:800;letter-spacing:.055em;text-transform:uppercase}
        .employee-profile-field dd{margin:0;overflow-wrap:anywhere;color:#193c57;font-size:12px;font-weight:600;line-height:1.5}
        .employee-profile-field dd.is-empty{color:#9aa8b2;font-weight:500}
        @media(max-width:900px){.employee-profile-highlights{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){.employee-profile-sections{grid-template-columns:1fr}}
        @media(max-width:500px){.employee-profile-identity{flex-wrap:wrap;align-items:flex-start;gap:12px;padding:16px}.employee-profile-avatar{width:52px;height:52px;border-radius:14px;font-size:17px}.employee-profile-identity-state{flex-direction:row;align-items:center;gap:6px;margin-left:64px;margin-top:-4px}.employee-profile-badge,.employee-profile-status{min-height:26px;padding:5px 8px;font-size:9px}.employee-profile-highlights{gap:8px}.employee-profile-highlight{padding:12px}.employee-profile-highlight dd{font-size:12px}.employee-profile-card{padding:16px}.employee-profile-fields{grid-template-columns:1fr}}
    </style>

    <div class="employee-profile-page">
        <section class="employee-profile-identity" aria-label="Profile summary">
            <div class="employee-profile-avatar" aria-hidden="true">{{ $initials }}</div>
            <div class="employee-profile-identity-copy">
                <p class="employee-profile-eyebrow">{{ strtoupper($profileType) }} PROFILE</p>
                <h2>{{ $name }}</h2>
                <p>
                    {{ $position ?: 'Position not on file' }}
                    @if ($departmentName)
                        <span aria-hidden="true">·</span> {{ $departmentName }}
                    @endif
                </p>
            </div>
            <div class="employee-profile-identity-state">
                <span class="employee-profile-badge">{{ $classification ?: $profileType }}</span>
                <span @class(['employee-profile-status', 'is-active' => strtolower((string) $profileStatus) === 'active'])><i aria-hidden="true"></i>{{ $profileStatus ?: 'Status not on file' }}</span>
            </div>
        </section>

        <dl class="employee-profile-highlights" aria-label="Profile highlights">
            <div class="employee-profile-highlight">
                <dt>{{ $profileType === 'Intern' ? 'Intern number' : 'Employee number' }}</dt>
                <dd>{{ $profileNumber ?: 'Not on file' }}</dd>
            </div>
            <div class="employee-profile-highlight">
                <dt>Department</dt>
                <dd>{{ $departmentName ?: 'Not on file' }}</dd>
            </div>
            <div class="employee-profile-highlight">
                <dt>Current status</dt>
                <dd>{{ $profileStatus ?: 'Not on file' }}</dd>
            </div>
            <div class="employee-profile-highlight">
                <dt>{{ $profileType === 'Intern' ? 'Internship start' : 'Start date' }}</dt>
                <dd>{{ $startDate ?: 'Not on file' }}</dd>
            </div>
        </dl>

        <aside class="employee-profile-notice">
            <span class="employee-profile-notice-mark" aria-hidden="true">i</span>
            <p><strong>Need to update something?</strong> This profile is view-only. Contact HR to correct or update your information.</p>
        </aside>

        <div class="employee-profile-sections">
            @foreach ($sections as $section)
                <section class="employee-profile-card" aria-label="{{ $section['title'] }}">
                    <header>
                        <span class="employee-profile-section-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h2>{{ $section['title'] }}</h2>
                            <p>{{ $section['description'] }}</p>
                        </div>
                    </header>
                    <dl class="employee-profile-fields">
                        @foreach ($section['fields'] as $field)
                            <div class="employee-profile-field">
                                <dt>{{ $field['label'] }}</dt>
                                <dd @class(['is-empty' => ! $field['value']])>{{ $field['value'] ?: 'Not on file' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </div>
</x-admin-layout>
