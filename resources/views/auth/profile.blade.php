<x-admin-layout title="My Profile">
    <section class="sa-head">
        <h1>PROFILE</h1>
        <strong>My Profile</strong>
    </section>

    <style>
        .employee-profile-hero{display:flex;align-items:center;gap:18px;margin-bottom:20px;padding:24px;border:1px solid #e0e8ed;border-radius:14px;background:linear-gradient(115deg,#fff 0%,#f2f8fb 100%);box-shadow:0 3px 12px #142c4e0d}
        .employee-profile-avatar{display:grid;width:64px;height:64px;flex:none;place-items:center;border-radius:50%;background:#142c4e;color:#fff;font-size:23px;font-weight:800}
        .employee-profile-hero h2{margin:0 0 5px;color:#142c4e;font-size:23px}
        .employee-profile-hero p{margin:0;color:#6b8190;font-size:13px}
        .employee-profile-badge{margin-left:auto;padding:7px 12px;border:1px solid #dce8ee;border-radius:999px;background:#fff;color:#15577d;font-size:11px;font-weight:800;white-space:nowrap}
        .employee-profile-note{margin:-4px 0 20px;color:#718596;font-size:12px}
        .employee-profile-sections{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .employee-profile-card{min-width:0;padding:20px;border:1px solid #e5ebef;border-radius:12px;background:#fff;box-shadow:0 3px 12px #142c4e0a}
        .employee-profile-card h2{margin:0 0 14px;color:#07558a;font-size:14px;font-weight:800}
        .employee-profile-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 18px;margin:0}
        .employee-profile-field{min-width:0;padding:12px 0;border-top:1px solid #edf1f3}
        .employee-profile-field dt{margin-bottom:5px;color:#7890a3;font-size:10px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
        .employee-profile-field dd{margin:0;overflow-wrap:anywhere;color:#193c57;font-size:13px;font-weight:600;line-height:1.45}
        @media(max-width:700px){.employee-profile-sections{grid-template-columns:1fr}}
        @media(max-width:500px){.employee-profile-hero{gap:12px;padding:17px}.employee-profile-avatar{width:50px;height:50px;font-size:19px}.employee-profile-hero h2{font-size:19px}.employee-profile-badge{padding:6px 9px;font-size:10px}.employee-profile-card{padding:16px}.employee-profile-fields{grid-template-columns:1fr}}
    </style>

    <section class="employee-profile-hero" aria-label="Profile summary">
        <div class="employee-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</div>
        <div>
            <h2>{{ $name }}</h2>
            <p>{{ $position ?: $profileType }}@if ($departmentName) <span aria-hidden="true">·</span> {{ $departmentName }}@endif</p>
        </div>
        <span class="employee-profile-badge">{{ $classification ?: $profileType }}</span>
    </section>

    <p class="employee-profile-note">This page shows your profile information. Contact HR if any details need to be updated.</p>

    <div class="employee-profile-sections">
        @foreach ($sections as $section)
            <section class="employee-profile-card" aria-label="{{ $section['title'] }}">
                <h2>{{ $section['title'] }}</h2>
                <dl class="employee-profile-fields">
                    @foreach ($section['fields'] as $field)
                        <div class="employee-profile-field">
                            <dt>{{ $field['label'] }}</dt>
                            <dd>{{ $field['value'] ?: 'Not on file' }}</dd>
                        </div>
                    @endforeach
                    @if ($loop->first && $classificationEffectiveDate)
                        <div class="employee-profile-field">
                            <dt>Classification effective</dt>
                            <dd>{{ $classificationEffectiveDate }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        @endforeach
    </div>
</x-admin-layout>
