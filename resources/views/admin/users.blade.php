<x-admin-layout title="Users">
    <section class="sa-head"><h1>SUPER ADMIN</h1><strong>Hi, {{ auth()->user()->name }}</strong></section>

    @if (session('status'))
        <p class="mt-4 rounded bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded bg-red-50 p-3 text-sm text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    @php
        $userDepartment = fn ($user) => $user->department?->department_name
            ?? $user->employee?->department?->department_name
            ?? $user->intern?->department?->department_name;
        $directoryGroups = [
            'Chamber Services' => $users->filter(fn ($user) => $user->status === 'Active' && $userDepartment($user) === 'Chamber Services'),
            'Dual Training' => $users->filter(fn ($user) => $user->status === 'Active' && $userDepartment($user) === 'Dual Training'),
            'Government Affairs' => $users->filter(fn ($user) => $user->status === 'Active' && $userDepartment($user) === 'Government Affairs'),
            'Trade Promotions' => $users->filter(fn ($user) => $user->status === 'Active' && $userDepartment($user) === 'Trade Promotions'),
            'Communications' => $users->filter(fn ($user) => $user->status === 'Active' && in_array($userDepartment($user), ['Communications', 'Comms'], true)),
            'Internal Org' => $users->filter(fn ($user) => $user->status === 'Active' && in_array($userDepartment($user), ['Internal Org', 'Internal Organization'], true)),
            'Unassigned Interns' => $users->filter(fn ($user) => $user->status === 'Active'
                && $user->intern !== null
                && $user->intern->department_id === null),
            'Pending Applicants' => $users->where('status', 'Pending'),
        ];
        $directoryTotal = $users->count();
    @endphp

    <div class="sa-user-layout">
        <article class="sa-card">
            <div class="mb-4 flex items-end justify-between gap-3">
                <div><h2 class="sa-section-title mb-1">User Directories Total ({{ $directoryTotal }})</h2><p class="sa-muted">Browse all employees by department and employment type.</p></div>
                @if ($canManageUsers && $canManageEmployees)
                    <button id="open-user-modal" class="sa-primary inline-flex items-center gap-2" type="button">+ Add new user</button>
                @endif
            </div>
            <div class="sa-directory-toolbar">
                <input id="directory-search" aria-label="Search users" placeholder="Search by name, ID, or email">
                <select id="directory-department" aria-label="Filter department"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->department_name }}">{{ $department->department_name }}</option>@endforeach</select>
                <select id="directory-role" aria-label="Filter role"><option value="">All roles</option>@foreach($roles as $role)<option value="{{ $role->name }}">{{ $role->name }}</option>@endforeach</select>
                <select id="directory-status" aria-label="Filter status"><option value="">All statuses</option><option>Active</option><option>Pending</option><option>Disabled</option></select>
            </div>
            <div class="sa-directory-groups">
                @foreach($directoryGroups as $groupName => $groupUsers)
                    @if($groupUsers->isNotEmpty())
                        <section class="sa-directory-group" data-directory-group>
                            <div class="sa-group-title"><span>⌄ {{ $groupName }}</span><span>{{ $groupUsers->count() }} {{ $groupUsers->count() === 1 ? 'user' : 'users' }}</span></div>
                            <table class="sa-table"><tbody>
                                @foreach($groupUsers as $record)
                                    @php
                                        $profileIsIntern = $record->intern !== null
                                            || $record->worker_classification === 'Intern'
                                            || ($record->worker_classification === null && $record->employee?->employment_type === 'Internship');
                                        $employeeProfileName = $record->employee?->full_name ?: trim(implode(' ', array_filter([
                                            $record->employee?->first_name,
                                            $record->employee?->middle_name,
                                            $record->employee?->last_name,
                                        ])));
                                        $profileName = $profileIsIntern
                                            ? ($record->intern?->intern_name ?: $employeeProfileName ?: $record->name)
                                            : ($employeeProfileName ?: $record->name);
                                        $profileNumber = $record->intern?->intern_no ?? $record->employee?->employee_no;
                                        $profileDepartment = $userDepartment($record) ?? 'Not on file';
                                        $profilePosition = $record->intern?->designation
                                            ?: $record->intern?->position
                                            ?: $record->employee?->position;
                                        $profileStatus = $record->intern?->internship_status
                                            ?: $record->employee?->employment_status
                                            ?: $record->employee?->status
                                            ?: $record->status;
                                        $profileStartDate = $profileIsIntern
                                            ? ($record->intern?->internship_start_date?->format('M j, Y') ?? $record->employee?->hire_date?->format('M j, Y'))
                                            : $record->employee?->hire_date?->format('M j, Y');
                                        $profileEndDate = $profileIsIntern
                                            ? ($record->intern?->internship_end_date?->format('M j, Y') ?? $record->employee?->last_date?->format('M j, Y'))
                                            : $record->employee?->last_date?->format('M j, Y');
                                        $profileFields = [
                                            ['label' => 'Work email', 'value' => $record->intern?->email ?: $record->employee?->email ?: $record->email],
                                            ['label' => 'Personal email', 'value' => $record->intern?->personal_email ?: $record->employee?->personal_email],
                                            ['label' => 'Phone', 'value' => $record->intern?->contact_number ?: $record->employee?->contact_number],
                                            ['label' => 'Address', 'value' => $record->intern?->address ?: $record->employee?->address],
                                        ];
                                        $workFields = [
                                            ['label' => $profileIsIntern ? 'Intern number' : 'Employee number', 'value' => $profileNumber],
                                            ['label' => 'Worker classification', 'value' => $record->worker_classification ?: ($profileIsIntern ? 'Intern' : 'Not assigned')],
                                            ['label' => 'Position', 'value' => $profilePosition],
                                            ['label' => 'Department', 'value' => $profileDepartment],
                                            ['label' => $profileIsIntern ? 'Internship status' : 'Employment status', 'value' => $profileStatus],
                                            ['label' => 'Supervisor', 'value' => $record->intern?->immediate_supervisor ?: $record->employee?->immediate_supervisor],
                                            ['label' => $profileIsIntern ? 'Internship start' : 'Start date', 'value' => $profileStartDate],
                                            ['label' => $profileIsIntern ? 'Internship end' : 'Last date', 'value' => $profileEndDate],
                                            ['label' => 'Classification effective', 'value' => $record->classification_effective_date?->format('M j, Y')],
                                        ];
                                        if (! $profileIsIntern) {
                                            $workFields[] = ['label' => 'Employment type', 'value' => $record->employee?->employment_type];
                                            $workFields[] = ['label' => 'Regularized date', 'value' => $record->employee?->regularized_date?->format('M j, Y')];
                                        }
                                        $directoryProfile = [
                                            'type' => $profileIsIntern ? 'Intern' : 'Employee',
                                            'name' => $profileName ?: $record->name,
                                            'position' => $profilePosition,
                                            'department' => $profileDepartment,
                                            'classification' => $record->worker_classification ?: ($profileIsIntern ? 'Intern' : 'Not assigned'),
                                            'status' => $profileStatus,
                                            'highlights' => [
                                                ['label' => $profileIsIntern ? 'Intern number' : 'Employee number', 'value' => $profileNumber],
                                                ['label' => 'Department', 'value' => $profileDepartment],
                                                ['label' => 'Current status', 'value' => $profileStatus],
                                                ['label' => $profileIsIntern ? 'Internship start' : 'Start date', 'value' => $profileStartDate],
                                            ],
                                            'sections' => [
                                                ['title' => 'Contact information', 'fields' => $profileFields],
                                                ['title' => $profileIsIntern ? 'Internship details' : 'Employment details', 'fields' => $workFields],
                                            ],
                                        ];
                                        if ($record->intern) {
                                            $directoryProfile['sections'][] = [
                                                'title' => 'Education',
                                                'fields' => [
                                                    ['label' => 'University', 'value' => $record->intern->university],
                                                    ['label' => 'Course', 'value' => $record->intern->course],
                                                    ['label' => 'Expected degree', 'value' => $record->intern->degree_expected],
                                                ],
                                            ];
                                        }
                                        $editProfileData = [
                                            'profile_type' => $record->intern ? 'intern' : 'employee',
                                            'email' => $record->email,
                                            'role_id' => $record->roles->first()?->id,
                                            'status' => $record->status,
                                            'worker_classification' => $record->worker_classification,
                                            'classification_effective_date' => $record->classification_effective_date?->format('Y-m-d'),
                                            'department_id' => $record->intern
                                                ? $record->intern->department_id
                                                : ($record->employee?->department_id ?? $record->department_id),
                                        ];
                                        if ($record->intern) {
                                            $editProfileData += [
                                                'intern_no' => $record->intern->intern_no,
                                                'intern_name' => $record->intern->intern_name,
                                                'designation' => $record->intern->designation,
                                                'period' => $record->intern->period,
                                                'birth_date' => $record->intern->birth_date?->format('Y-m-d'),
                                                'internship_start_date' => $record->intern->internship_start_date?->format('Y-m-d'),
                                                'internship_end_date' => $record->intern->internship_end_date?->format('Y-m-d'),
                                                'gender' => $record->intern->gender,
                                                'position' => $record->intern->position,
                                                'immediate_supervisor' => $record->intern->immediate_supervisor,
                                                'personal_email' => $record->intern->personal_email,
                                                'intern_address' => $record->intern->address,
                                                'intern_contact_number' => $record->intern->contact_number,
                                                'university' => $record->intern->university,
                                                'course' => $record->intern->course,
                                                'degree_expected' => $record->intern->degree_expected,
                                                'internship_status' => $record->intern->internship_status,
                                            ];
                                        } elseif ($record->employee) {
                                            $editProfileData += [
                                                'employee_no' => $record->employee->employee_no,
                                                'first_name' => $record->employee->first_name,
                                                'middle_name' => $record->employee->middle_name,
                                                'last_name' => $record->employee->last_name,
                                                'nationality' => $record->employee->nationality,
                                                'gender' => $record->employee->gender,
                                                'position' => $record->employee->position,
                                                'immediate_supervisor' => $record->employee->immediate_supervisor,
                                                'personal_email' => $record->employee->personal_email,
                                                'period' => $record->employee->period,
                                                'birth_date' => $record->employee->birth_date?->format('Y-m-d'),
                                                'hire_date' => $record->employee->hire_date?->format('Y-m-d'),
                                                'regularized_date' => $record->employee->regularized_date?->format('Y-m-d'),
                                                'employment_status' => $record->employee->employment_status,
                                                'last_date' => $record->employee->last_date?->format('Y-m-d'),
                                                'sss_number' => $record->employee->sss_number,
                                                'tin_number' => $record->employee->tin_number,
                                                'hdmf_number' => $record->employee->hdmf_number,
                                                'philhealth_number' => $record->employee->philhealth_number,
                                                'address' => $record->employee->address,
                                                'contact_number' => $record->employee->contact_number,
                                                'place_of_birth' => $record->employee->place_of_birth,
                                                'emergency_contact_person' => $record->employee->emergency_contact_person,
                                                'emergency_contact_number' => $record->employee->emergency_contact_number,
                                                'hmo_status' => $record->employee->hmo_status,
                                                'ecu' => $record->employee->ecu,
                                                'mobile_subscription' => $record->employee->mobile_subscription,
                                                'gpcci_mobile_number' => $record->employee->gpcci_mobile_number,
                                                'sick_leave_days' => $record->employee->sick_leave_days,
                                                'birthday_leave_days' => $record->employee->birthday_leave_days,
                                                'vacation_leave_days' => $record->employee->vacation_leave_days,
                                                'business_card' => $record->employee->business_card ? '1' : '0',
                                            ];
                                        }
                                    @endphp
                                    <tr data-directory-row data-search="{{ strtolower($record->name.' '.$record->email.' '.($record->employee?->employee_no ?? $record->intern?->intern_no ?? '').' '.($userDepartment($record) ?? '')) }}" data-department="{{ $userDepartment($record) ?? 'Pending Applicants' }}" data-role="{{ $record->roles->pluck('name')->implode(',') }}" data-status="{{ $record->status }}">
                                        <td>
                                            <button class="sa-user-profile-trigger" type="button" aria-haspopup="dialog" aria-controls="directory-profile-dialog" data-user-profile="{{ json_encode($directoryProfile, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                                                <strong>{{ $record->name }}</strong><span class="sa-muted">{{ $record->email }}</span>
                                            </button>
                                        </td>
                                        <td>{{ $userDepartment($record) ?? 'Pending Applicants' }}</td>
                                        <td>{{ $record->intern?->intern_no ?? $record->employee?->employee_no ?? '—' }}</td>
                                        <td><span class="sa-badge {{ strtolower($record->status) }}">{{ $record->status }}</span></td>
                                        <td>
                                            @if ($canManageUsers)
                                                <div class="sa-user-actions">
                                                    @if ($canManageEmployees && ($record->employee || $record->intern))
                                                        <button class="sa-user-edit" type="button" data-edit-user
                                                            data-edit-user-id="{{ $record->id }}"
                                                            data-update-url="{{ route('admin.users.profile.update', $record) }}"
                                                            data-user="{{ json_encode($editProfileData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                                                            Edit
                                                        </button>
                                                    @endif
                                                    <form method="POST" action="{{ route('admin.users.destroy', $record) }}" data-user-delete data-user-name="{{ $record->name }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="sa-user-delete" type="submit">Delete</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody></table>
                        </section>
                    @endif
                @endforeach
            </div>
            <p id="directory-empty" class="sa-directory-empty" hidden>No users match the selected filters.</p>
        </article>

        <aside class="sa-user-aside">
            <article class="sa-card"><h2 class="sa-section-title">Pending Applicants</h2><ul class="sa-list">@forelse($users->where('status','Pending')->take(5) as $user)<li class="flex justify-between gap-2"><span>{{ $user->name }}</span><strong class="text-amber-600">(review)</strong></li>@empty<li>No pending applicants.</li>@endforelse</ul></article>
            <article class="sa-card"><h2 class="sa-section-title">Status Report</h2><div class="mx-auto my-3 h-24 w-24 rounded-full" style="background: conic-gradient(#1760df 0 65%, #22a8f3 65% 82%, #9d54d8 82% 100%);"></div><ul class="sa-list"><li class="flex justify-between">Active Users <strong>{{ $users->where('status','Active')->count() }}</strong></li><li class="flex justify-between">Pending <strong>{{ $users->where('status','Pending')->count() }}</strong></li><li class="flex justify-between">Disabled <strong>{{ $users->where('status','Disabled')->count() }}</strong></li></ul></article>
        </aside>
    </div>
    <dialog id="directory-profile-dialog" class="directory-profile-dialog" aria-labelledby="directory-profile-name">
        <div class="directory-profile-panel">
            <button class="directory-profile-close" type="button" aria-label="Close profile" data-close-directory-profile>×</button>
            <header class="directory-profile-header">
                <div class="directory-profile-avatar" aria-hidden="true" data-directory-profile-avatar></div>
                <div class="directory-profile-identity">
                    <p data-directory-profile-type></p>
                    <h2 id="directory-profile-name" data-directory-profile-name></h2>
                    <span data-directory-profile-subtitle></span>
                </div>
            </header>
            <div class="directory-profile-badges">
                <span data-directory-profile-classification></span>
                <span data-directory-profile-status></span>
            </div>
            <dl class="directory-profile-highlights" aria-label="Profile highlights" data-directory-profile-highlights></dl>
            <div class="directory-profile-sections" data-directory-profile-sections></div>
            <p class="directory-profile-note">Profile details are read-only. Use the Edit action in the directory to make authorized updates.</p>
        </div>
    </dialog>
    <style>
        .sa-user-profile-trigger{display:grid;gap:2px;max-width:100%;border:0;background:transparent;padding:0;color:inherit;text-align:left;cursor:pointer}
        .sa-user-profile-trigger strong{color:#173b59;font-size:11px}
        .sa-user-profile-trigger:hover strong{text-decoration:underline;text-underline-offset:2px}
        .sa-user-profile-trigger:focus-visible{border-radius:4px;outline:2px solid #1681b4;outline-offset:3px}
        .directory-profile-dialog{width:min(820px,calc(100vw - 28px));max-width:none;max-height:min(86vh,780px);margin:auto;overflow-y:auto;border:1px solid #d6e1e9;border-radius:16px;background:#f6f9fb;padding:0;color:#173b59;box-shadow:0 28px 80px #081f32a6}
        .directory-profile-dialog::backdrop{background:#081f32a8;backdrop-filter:blur(3px)}
        .directory-profile-panel{position:relative;padding:26px}
        .directory-profile-close{position:absolute;top:16px;right:16px;z-index:1;display:grid;width:36px;height:36px;place-items:center;border:1px solid #d4e0e8;border-radius:9px;background:#fff;color:#486277;font-size:24px;line-height:1;cursor:pointer}
        .directory-profile-close:hover{border-color:#0d5b88;color:#0d5b88}
        .directory-profile-header{display:flex;align-items:center;gap:16px;padding:20px 54px 20px 20px;border:1px solid #dce7ed;border-radius:13px;background:linear-gradient(115deg,#fff,#edf6fa)}
        .directory-profile-avatar{display:grid;width:60px;height:60px;flex:none;place-items:center;border:3px solid #fff;border-radius:16px;background:linear-gradient(145deg,#142c4e,#176b8d);box-shadow:0 4px 12px #142c4e22;color:#fff;font-size:18px;font-weight:800;letter-spacing:.04em}
        .directory-profile-identity{min-width:0}
        .directory-profile-identity>p{margin:0 0 5px;color:#0b658d;font-size:9px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .directory-profile-identity h2{margin:0 0 4px;color:#142c4e;font-size:22px;letter-spacing:-.025em;overflow-wrap:anywhere}
        .directory-profile-identity>span{color:#6b8190;font-size:12px}
        .directory-profile-badges{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}
        .directory-profile-badges span{display:inline-flex;align-items:center;gap:7px;min-height:28px;padding:5px 10px;border:1px solid #dce7ed;border-radius:999px;background:#fff;color:#315d78;font-size:10px;font-weight:800}
        .directory-profile-badges [data-directory-profile-status]::before{width:7px;height:7px;border-radius:50%;background:#94a3b8;content:''}
        .directory-profile-badges [data-directory-profile-status].is-active::before{background:#21a675}
        .directory-profile-highlights{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0 0 14px}
        .directory-profile-highlight{min-width:0;padding:12px;border:1px solid #e1e9ee;border-left:3px solid #e4bb45;border-radius:9px;background:#fff}
        .directory-profile-highlight dt{margin-bottom:5px;color:#7890a3;font-size:8px;font-weight:800;letter-spacing:.07em;text-transform:uppercase}
        .directory-profile-highlight dd{margin:0;overflow-wrap:anywhere;color:#193c57;font-size:12px;font-weight:700}
        .directory-profile-sections{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .directory-profile-section{min-width:0;padding:16px;border:1px solid #e1e9ee;border-radius:11px;background:#fff}
        .directory-profile-section h3{margin:0 0 10px;color:#07558a;font-size:13px;font-weight:800}
        .directory-profile-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 14px;margin:0}
        .directory-profile-field{min-width:0;padding:9px 0;border-top:1px solid #edf1f3}
        .directory-profile-field dt{margin-bottom:4px;color:#7890a3;font-size:8px;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
        .directory-profile-field dd{margin:0;overflow-wrap:anywhere;color:#193c57;font-size:11px;font-weight:600;line-height:1.45}
        .directory-profile-field dd.is-empty{color:#9aa8b2;font-weight:500}
        .directory-profile-note{margin:14px 0 0;color:#75899a;font-size:10px;line-height:1.5}
        @media(max-width:700px){.directory-profile-sections{grid-template-columns:1fr}}
        @media(max-width:500px){.directory-profile-panel{padding:14px}.directory-profile-header{gap:11px;padding:15px 44px 15px 14px}.directory-profile-avatar{width:48px;height:48px;border-radius:13px;font-size:15px}.directory-profile-identity h2{font-size:17px}.directory-profile-highlights{grid-template-columns:repeat(2,minmax(0,1fr))}.directory-profile-fields{grid-template-columns:1fr}.directory-profile-section{padding:13px}}
    </style>
    @if ($canManageEmployees)
        <section class="sa-card worker-classification-card">
            <header>
                <div><h2 class="sa-section-title">Worker classifications</h2><p class="sa-muted">Set each worker’s leave policy and the date that policy started. Account status and existing history remain unchanged.</p></div>
            </header>
            <div class="worker-classification-table-wrap">
                <table class="sa-table worker-classification-table">
                    <thead><tr><th>Worker</th><th>Profile</th><th>Classification</th><th>Effective date</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($users->filter(fn ($record) => $record->employee || $record->intern) as $record)
                            <tr>
                                <td><strong>{{ $record->name }}</strong><br><span class="sa-muted">{{ $record->email }}</span></td>
                                <td>{{ $record->intern ? 'Intern profile' : 'Employee profile' }}</td>
                                <td colspan="3">
                                    <form class="worker-classification-form" method="POST" action="{{ route('admin.users.classification.update', $record) }}">
                                        @csrf
                                        @method('PUT')
                                        <select name="worker_classification" aria-label="Classification for {{ $record->name }}">
                                            <option value="">Unassigned</option>
                                            @foreach (['Intern', 'Probationary', 'Regular', 'Consultant'] as $classification)
                                                <option value="{{ $classification }}" @selected($record->worker_classification === $classification)>{{ $classification }}</option>
                                            @endforeach
                                        </select>
                                        <input type="date" name="classification_effective_date" aria-label="Classification effective date for {{ $record->name }}" value="{{ $record->classification_effective_date?->format('Y-m-d') ?? $record->intern?->internship_start_date?->format('Y-m-d') ?? $record->employee?->hire_date?->format('Y-m-d') }}">
                                        <button type="submit">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="worker-classification-note">Intern: 2 paid leave days each calendar month · Probationary: 8 days for the six-month term · Regular/Consultant: up to 15 days per calendar year.</p>
        </section>
    @endif
    @if ($canManageEmployees && $canManageUsers)
        <div id="user-modal" class="sa-modal" @if (!$errors->any()) hidden @endif>
            <div class="sa-modal-backdrop" data-close-user-modal></div>
            <section class="sa-modal-panel" role="dialog" aria-modal="true" aria-labelledby="user-modal-title" aria-describedby="user-modal-description">
                <div class="sa-modal-header">
                    <div><span class="sa-modal-eyebrow">USER DIRECTORY</span><h2 id="user-modal-title" data-modal-title>Add a new user</h2><p id="user-modal-description" data-modal-description>Create an employee profile and its sign-in account together.</p></div>
                    <button class="sa-modal-close" type="button" data-close-user-modal aria-label="Close">×</button>
                </div>
                <form id="user-profile-form" class="sa-modal-form" method="POST" action="{{ route('admin.users.with-employee.store') }}">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" data-edit-method disabled>
                    @if ($errors->any())
                        <div class="sa-modal-error" role="alert">
                            <strong>Please review the following:</strong>
                            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <fieldset class="sa-profile-type">
                        <legend>Profile type</legend>
                        <label><input type="radio" name="profile_type" value="employee" @checked(old('profile_type', 'employee') === 'employee')><span>Employee</span></label>
                        <label><input type="radio" name="profile_type" value="intern" @checked(old('profile_type') === 'intern')><span>Intern</span></label>
                    </fieldset>
                    <div class="sa-modal-grid sa-common-profile-fields">
                        <div class="sa-field"><label for="modal-department">Department <span>*</span></label><select id="modal-department" name="department_id" required><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->department_name === 'Internal Org' ? 'Internal Organization' : $department->department_name }}</option>@endforeach</select></div>
                        <div class="sa-field"><label for="modal-email"><span data-email-label>Office email address</span> <span>*</span></label><input id="modal-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="150" required><small>Used as the account sign-in email.</small></div>
                        <div class="sa-field"><label for="modal-gender">Gender</label><select id="modal-gender" name="gender"><option value="">Select gender</option><option value="Male" @selected(old('gender') === 'Male')>Male</option><option value="Female" @selected(old('gender') === 'Female')>Female</option></select></div>
                        <div class="sa-field"><label for="modal-position">Position <span>*</span></label><input id="modal-position" name="position" value="{{ old('position') }}" maxlength="100" required></div>
                        <div class="sa-field"><label for="modal-period">Period</label><input id="modal-period" name="period" value="{{ old('period') }}" maxlength="100"></div>
                        <div class="sa-field"><label for="modal-supervisor">HOD / immediate supervisor</label><input id="modal-supervisor" name="immediate_supervisor" value="{{ old('immediate_supervisor') }}" maxlength="200"></div>
                        <div class="sa-field"><label for="modal-personal-email">Personal email</label><input id="modal-personal-email" type="email" name="personal_email" value="{{ old('personal_email') }}" maxlength="150"></div>
                        <div class="sa-field"><label for="modal-birth-date"><span data-birth-label>Birth date</span></label><input id="modal-birth-date" type="date" name="birth_date" value="{{ old('birth_date') }}" data-birth-date></div>
                        <div class="sa-field sa-derived-field"><label>Age</label><output data-age-output>—</output></div>
                    </div>
                    <section class="sa-modal-section" data-profile-section="employee" aria-labelledby="employee-details-heading">
                        <div class="sa-modal-section-heading"><span>01</span><div><h3 id="employee-details-heading">Employee details</h3><p>Employee record, employment dates, benefits, and contact information.</p></div></div>
                        <div class="sa-modal-grid">
                            <div class="sa-field"><label for="modal-employee-no">Employee number <span>*</span></label><input id="modal-employee-no" name="employee_no" value="{{ old('employee_no') }}" maxlength="20" data-required="employee"></div>
                            <div class="sa-field"><label for="modal-last-name">Last name <span>*</span></label><input id="modal-last-name" name="last_name" value="{{ old('last_name') }}" maxlength="100" data-required="employee"></div>
                            <div class="sa-field"><label for="modal-first-name">First name <span>*</span></label><input id="modal-first-name" name="first_name" value="{{ old('first_name') }}" maxlength="100" data-required="employee"></div>
                            <div class="sa-field"><label for="modal-middle-name">Middle name</label><input id="modal-middle-name" name="middle_name" value="{{ old('middle_name') }}" maxlength="100"></div>
                            <div class="sa-field"><label for="modal-nationality">Nationality</label><input id="modal-nationality" name="nationality" value="{{ old('nationality') }}" maxlength="100"></div>
                            <div class="sa-field"><label for="modal-full-name">Full name</label><input id="modal-full-name" value="{{ old('full_name') }}" readonly data-full-name></div>
                            <div class="sa-field"><label for="modal-hire-date">Starting date <span>*</span></label><input id="modal-hire-date" type="date" name="hire_date" value="{{ old('hire_date') }}" data-required="employee" data-tenure-date></div>
                            <div class="sa-field sa-create-only" data-create-only><label for="modal-worker-classification">Worker classification <span>*</span></label><select id="modal-worker-classification" name="worker_classification" data-required="employee"><option value="">Select classification</option>@foreach(['Probationary', 'Regular', 'Consultant'] as $classification)<option value="{{ $classification }}" @selected(old('worker_classification', 'Probationary') === $classification)>{{ $classification }}</option>@endforeach</select></div>
                            <div class="sa-field sa-create-only" data-create-only><label for="modal-classification-date">Classification effective date <span>*</span></label><input id="modal-classification-date" type="date" name="classification_effective_date" value="{{ old('classification_effective_date', old('hire_date')) }}" data-required="employee"></div>
                            <div class="sa-field"><label for="modal-regularized-date">Date regularized</label><input id="modal-regularized-date" type="date" name="regularized_date" value="{{ old('regularized_date') }}"></div>
                            <div class="sa-field sa-derived-field"><label>Tenure in months / years</label><output data-tenure-output>—</output></div>
                            <div class="sa-field"><label for="modal-employment-status">Employment status <span>*</span></label><select id="modal-employment-status" name="employment_status" data-required="employee"><option value="">Select status</option>@foreach(['Active', 'Resigned', 'Active OIO', 'Active project based', 'Active agency'] as $employmentStatus)<option value="{{ $employmentStatus }}" @selected(old('employment_status', 'Active') === $employmentStatus)>{{ $employmentStatus }}</option>@endforeach</select></div>
                            <div class="sa-field"><label for="modal-end-employment">End of employment</label><input id="modal-end-employment" type="date" name="last_date" value="{{ old('last_date') }}" data-tenure-end></div>
                            <div class="sa-field sa-derived-field"><label>Years with GPCCI</label><output data-years-output>—</output></div>
                            <div class="sa-field"><label for="modal-national-id-sss">SSS</label><input id="modal-national-id-sss" name="sss_number" value="{{ old('sss_number') }}" maxlength="50"></div>
                            <div class="sa-field"><label for="modal-national-id-tin">TIN</label><input id="modal-national-id-tin" name="tin_number" value="{{ old('tin_number') }}" maxlength="50"></div>
                            <div class="sa-field"><label for="modal-national-id-hdmf">HDMF</label><input id="modal-national-id-hdmf" name="hdmf_number" value="{{ old('hdmf_number') }}" maxlength="50"></div>
                            <div class="sa-field"><label for="modal-national-id-philhealth">PhilHealth</label><input id="modal-national-id-philhealth" name="philhealth_number" value="{{ old('philhealth_number') }}" maxlength="50"></div>
                            <div class="sa-field sa-field-wide"><label for="modal-employee-address">Address</label><input id="modal-employee-address" name="address" value="{{ old('address') }}" maxlength="10000"></div>
                            <div class="sa-field"><label for="modal-employee-contact">Contact number</label><input id="modal-employee-contact" name="contact_number" value="{{ old('contact_number') }}" maxlength="30"></div>
                            <div class="sa-field"><label for="modal-place-of-birth">Place of birth</label><input id="modal-place-of-birth" name="place_of_birth" value="{{ old('place_of_birth') }}" maxlength="255"></div>
                            <div class="sa-field"><label for="modal-emergency-person">Emergency contact person</label><input id="modal-emergency-person" name="emergency_contact_person" value="{{ old('emergency_contact_person') }}" maxlength="200"></div>
                            <div class="sa-field"><label for="modal-emergency-number">Emergency contact number</label><input id="modal-emergency-number" name="emergency_contact_number" value="{{ old('emergency_contact_number') }}" maxlength="30"></div>
                            <div class="sa-field"><label for="modal-hmo">HMO</label><select id="modal-hmo" name="hmo_status"><option value="">Select HMO status</option>@foreach(['Yes', 'No', 'N/A', 'Upon regularization'] as $hmoStatus)<option value="{{ $hmoStatus }}" @selected(old('hmo_status') === $hmoStatus)>{{ $hmoStatus }}</option>@endforeach</select></div>
                            <div class="sa-field"><label for="modal-ecu">ECU</label><input id="modal-ecu" name="ecu" value="{{ old('ecu') }}" maxlength="100"></div>
                            <div class="sa-field"><label for="modal-mobile-subscription">Mobile subscription</label><select id="modal-mobile-subscription" name="mobile_subscription"><option value="">Select subscription</option>@foreach(['Yes 1499 subs', 'Yes 1799 subs', 'Yes 799 subs'] as $subscription)<option value="{{ $subscription }}" @selected(old('mobile_subscription') === $subscription)>{{ $subscription }}</option>@endforeach</select></div>
                            <div class="sa-field"><label for="modal-gpcci-mobile">GPCCI-issued mobile number</label><input id="modal-gpcci-mobile" name="gpcci_mobile_number" value="{{ old('gpcci_mobile_number') }}" maxlength="30"></div>
                            <div class="sa-field"><label for="modal-sick-leave">Sick leave days / year</label><input id="modal-sick-leave" type="number" min="0" step="0.5" name="sick_leave_days" value="{{ old('sick_leave_days') }}"></div>
                            <div class="sa-field"><label for="modal-birthday-leave">Birthday leave days / year</label><input id="modal-birthday-leave" type="number" min="0" step="0.5" name="birthday_leave_days" value="{{ old('birthday_leave_days') }}"></div>
                            <div class="sa-field"><label for="modal-vacation-leave">Vacation leave days / year</label><input id="modal-vacation-leave" type="number" min="0" step="0.5" name="vacation_leave_days" value="{{ old('vacation_leave_days') }}"></div>
                            <div class="sa-field"><label for="modal-business-card">Business card</label><select id="modal-business-card" name="business_card"><option value="0" @selected(old('business_card', '0') === '0')>No</option><option value="1" @selected(old('business_card') === '1')>Yes</option></select></div>
                        </div>
                    </section>
                    <section class="sa-modal-section" data-profile-section="intern" aria-labelledby="intern-details-heading">
                        <div class="sa-modal-section-heading"><span>01</span><div><h3 id="intern-details-heading">Intern details</h3><p>Internship dates, education details, and contact information.</p></div></div>
                        <div class="sa-modal-grid">
                            <div class="sa-field"><label for="modal-intern-no">Intern number <span>*</span></label><input id="modal-intern-no" name="intern_no" value="{{ old('intern_no') }}" maxlength="30" data-required="intern"></div>
                            <div class="sa-field"><label for="modal-intern-name">Intern name <span>*</span></label><input id="modal-intern-name" name="intern_name" value="{{ old('intern_name') }}" maxlength="255" data-required="intern"></div>
                            <div class="sa-field"><label for="modal-intern-designation">Designation <span>*</span></label><input id="modal-intern-designation" name="designation" value="{{ old('designation') }}" maxlength="150" data-required="intern"></div>
                            <div class="sa-field"><label for="modal-intern-start">Starting date <span>*</span></label><input id="modal-intern-start" type="date" name="internship_start_date" value="{{ old('internship_start_date') }}" data-required="intern" data-tenure-date></div>
                            <div class="sa-field"><label for="modal-intern-end">End of internship</label><input id="modal-intern-end" type="date" name="internship_end_date" value="{{ old('internship_end_date') }}" data-tenure-end></div>
                            <div class="sa-field sa-derived-field"><label>Tenure in months</label><output data-tenure-output>—</output></div>
                            <div class="sa-field"><label for="modal-intern-address">Address</label><input id="modal-intern-address" name="intern_address" value="{{ old('intern_address') }}" maxlength="10000"></div>
                            <div class="sa-field"><label for="modal-intern-contact">Contact number</label><input id="modal-intern-contact" name="intern_contact_number" value="{{ old('intern_contact_number') }}" maxlength="30"></div>
                            <div class="sa-field"><label for="modal-university">University</label><input id="modal-university" name="university" value="{{ old('university') }}" maxlength="200"></div>
                            <div class="sa-field"><label for="modal-course">Course</label><input id="modal-course" name="course" value="{{ old('course') }}" maxlength="200"></div>
                            <div class="sa-field"><label for="modal-degree-expected">Degree expected</label><input id="modal-degree-expected" name="degree_expected" value="{{ old('degree_expected') }}" maxlength="200"></div>
                            <div class="sa-field"><label for="modal-internship-status">Internship status / remarks <span>*</span></label><select id="modal-internship-status" name="internship_status" data-required="intern"><option value="">Select status</option>@foreach(['Finished', 'Pre terminated', 'Active', 'Cancelled'] as $internStatus)<option value="{{ $internStatus }}" @selected(old('internship_status', 'Active') === $internStatus)>{{ $internStatus }}</option>@endforeach</select></div>
                        </div>
                    </section>
                    <section class="sa-modal-section sa-account-section" aria-labelledby="account-details-heading">
                        <div class="sa-modal-section-heading"><span>02</span><div><h3 id="account-details-heading">Account access</h3><p>Create the employee or intern sign-in account.</p></div></div>
                        <div class="sa-modal-grid">
                            <div class="sa-field"><label for="modal-role">Access role <span>*</span></label><select id="modal-role" name="role_id" required><option value="">Select role</option>@foreach($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id', $roles->firstWhere('slug', 'employee')?->id) == $role->id)>{{ $role->name }}</option>@endforeach</select></div>
                            <div class="sa-field sa-edit-only" data-edit-only hidden><label for="modal-user-status">Account status <span>*</span></label><select id="modal-user-status" name="status" disabled required><option>Pending</option><option>Active</option><option>Disabled</option></select></div>
                            <div class="sa-field sa-create-only" data-create-only><label for="modal-password">Initial password <span>*</span></label><input id="modal-password" type="password" name="password" autocomplete="new-password" minlength="12" required><small>Use at least 12 characters.</small></div>
                            <div class="sa-field sa-create-only" data-create-only><label for="modal-password-confirmation">Confirm password <span>*</span></label><input id="modal-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></div>
                        </div>
                    </section>
                    <div class="sa-modal-actions"><button class="sa-modal-secondary" type="button" data-close-user-modal>Cancel</button><button class="sa-primary" type="submit" data-submit-label>Create user</button></div>
                </form>
            </section>
        </div>
    @endif
    <style>
        .worker-classification-card{margin:16px 0;padding:18px}.worker-classification-card>header{margin-bottom:12px}.worker-classification-card .sa-section-title{margin-bottom:4px}.worker-classification-table-wrap{overflow-x:auto}.worker-classification-table{min-width:740px}.worker-classification-form{display:grid;grid-template-columns:minmax(140px,1fr) minmax(145px,.8fr) auto;gap:8px}.worker-classification-form select,.worker-classification-form input{min-height:34px;border:1px solid #ccd8e1;border-radius:7px;background:#fff;padding:6px 9px;color:#294c65;font:inherit;font-size:11px}.worker-classification-form button{border:0;border-radius:7px;background:#0d5b88;padding:0 12px;color:#fff;font-size:10px;font-weight:800;cursor:pointer}.worker-classification-note{margin:11px 0 0;color:#71889a;font-size:10px}
        .sa-modal{position:fixed;inset:0;z-index:50;display:grid;place-items:center;padding:20px}.sa-modal[hidden]{display:none}.sa-modal-backdrop{position:absolute;inset:0;background:rgba(8,31,50,.64);backdrop-filter:blur(3px)}.sa-modal-panel{position:relative;width:min(1080px,100%);max-height:calc(100vh - 40px);overflow:auto;border:1px solid #dce6ee;border-radius:16px;background:#fff;box-shadow:0 28px 80px rgba(8,31,50,.3)}.sa-modal-header{position:sticky;top:0;z-index:1;display:flex;justify-content:space-between;gap:18px;padding:22px 28px;background:linear-gradient(120deg,#0d5b88,#1676a8);color:#fff}.sa-modal-eyebrow{display:block;margin-bottom:5px;color:#c5e8fa;font-size:10px;font-weight:800;letter-spacing:.14em}.sa-modal-header h2{margin:0;color:#fff;font-size:22px;font-weight:800;letter-spacing:-.02em}.sa-modal-header p{margin:5px 0 0;color:#e0f2fc;font-size:13px}.sa-modal-close{display:grid;width:36px;height:36px;flex:none;place-items:center;border:1px solid #ffffff55;border-radius:9px;background:#ffffff12;color:#fff;font-size:25px;line-height:1;cursor:pointer}.sa-modal-close:hover{background:#ffffff28}.sa-modal-form{padding:22px 28px 26px}.sa-profile-type{display:flex;gap:10px;margin:0 0 22px;padding:0;border:0}.sa-profile-type legend{padding:0 0 8px;color:#294c65;font-size:12px;font-weight:700}.sa-profile-type label{display:flex;min-width:120px;align-items:center;gap:8px;border:1px solid #ccd8e1;border-radius:8px;padding:10px 12px;color:#294c65;font-size:12px;font-weight:700;cursor:pointer}.sa-profile-type label:has(input:checked){border-color:#1681b4;background:#e8f4fa;color:#0d5b88}.sa-modal-section{margin-top:24px;padding-top:22px;border-top:1px solid #e8eef3}.sa-modal-section-heading{display:flex;align-items:center;gap:11px;margin-bottom:16px}.sa-modal-section-heading>span{display:grid;width:30px;height:30px;flex:none;place-items:center;border-radius:9px;background:#e8f4fa;color:#0d5b88;font-size:11px;font-weight:800}.sa-modal-section-heading h3{margin:0;color:#173c56;font-size:14px;font-weight:800}.sa-modal-section-heading p{margin:2px 0 0;color:#71869a;font-size:11px}.sa-modal-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 18px}.sa-field{display:flex;min-width:0;flex-direction:column;gap:6px}.sa-field-wide{grid-column:1/-1}.sa-field label{color:#294c65;font-size:12px;font-weight:700}.sa-field label span{color:#d25555}.sa-field small{color:#8294a3;font-size:10px;font-weight:400}.sa-field input,.sa-field select,.sa-derived-field output{width:100%;min-height:40px;border:1px solid #ccd8e1;border-radius:8px;background:#fff;padding:9px 11px;color:#173c56;font-size:13px;outline:none;transition:border-color .15s,box-shadow .15s}.sa-derived-field output{background:#f4f8fa;color:#49687d}.sa-field input:focus,.sa-field select:focus{border-color:#1681b4;box-shadow:0 0 0 3px #1681b41c}.sa-account-section{border-top:1px solid #e8eef3}.sa-modal-error{margin-bottom:20px;border:1px solid #fecaca;border-radius:9px;background:#fef2f2;padding:12px 14px;color:#991b1b;font-size:12px}.sa-modal-error ul{margin:5px 0 0;padding-left:18px}.sa-modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:24px;padding-top:18px;border-top:1px solid #e8eef3}.sa-modal-secondary,.sa-primary{min-height:40px;border-radius:8px;padding:9px 17px;font-size:12px;font-weight:800;cursor:pointer}.sa-modal-secondary{border:1px solid #cbd7e0;background:#fff;color:#35566e}.sa-modal-secondary:hover{background:#f5f8fa}.sa-primary{border:1px solid #0d5b88;background:#0d5b88;color:#fff;box-shadow:0 2px 5px #0d5b8830}.sa-primary:hover{background:#094a70}.sa-primary:disabled{opacity:.65;cursor:wait}@media(max-width:600px){.sa-modal{padding:10px}.sa-modal-panel{max-height:calc(100vh - 20px);border-radius:12px}.sa-modal-header{padding:18px}.sa-modal-form{padding:18px}.sa-modal-grid{grid-template-columns:1fr}.sa-field-wide{grid-column:auto}.sa-modal-actions{position:sticky;bottom:-18px;margin:20px -18px -18px;padding:14px 18px;background:#fff}}
        .sa-user-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.sa-user-actions form{margin:0}.sa-user-edit,.sa-user-delete{border:1px solid #c6d9e6;border-radius:7px;background:#fff;padding:6px 11px;color:#0d5b88;font-size:11px;font-weight:800;cursor:pointer}.sa-user-edit:hover{border-color:#0d5b88;background:#eaf5fb}.sa-user-delete{border-color:#f0c4c4;color:#b42318}.sa-user-delete:hover{border-color:#b42318;background:#fff1f0}.sa-edit-only[hidden]{display:none}.sa-profile-type input:disabled+span{cursor:default}
    </style>
    <script>
        (() => {
            const search = document.getElementById('directory-search');
            const department = document.getElementById('directory-department');
            const role = document.getElementById('directory-role');
            const status = document.getElementById('directory-status');
            const empty = document.getElementById('directory-empty');
            const groups = [...document.querySelectorAll('[data-directory-group]')];
            const userDeleteForms = [...document.querySelectorAll('[data-user-delete]')];
            const directoryProfileDialog = document.getElementById('directory-profile-dialog');
            const directoryProfileTriggers = [...document.querySelectorAll('[data-user-profile]')];
            const directoryProfileSections = directoryProfileDialog?.querySelector('[data-directory-profile-sections]');
            const directoryProfileHighlights = directoryProfileDialog?.querySelector('[data-directory-profile-highlights]');
            let directoryProfileTrigger = null;

            const createProfileField = (field) => {
                const wrapper = document.createElement('div');
                wrapper.className = 'directory-profile-field';

                const label = document.createElement('dt');
                label.textContent = field.label || 'Detail';

                const value = document.createElement('dd');
                const displayValue = field.value === null || field.value === undefined || field.value === ''
                    ? 'Not on file'
                    : String(field.value);
                value.textContent = displayValue;
                value.classList.toggle('is-empty', displayValue === 'Not on file');

                wrapper.append(label, value);

                return wrapper;
            };

            directoryProfileTriggers.forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    if (!directoryProfileDialog || !directoryProfileSections || !directoryProfileHighlights) return;

                    const profile = JSON.parse(trigger.dataset.userProfile || '{}');
                    const name = profile.name || 'User profile';
                    const nameParts = name.trim().split(/\s+/).filter(Boolean);
                    const avatar = directoryProfileDialog.querySelector('[data-directory-profile-avatar]');
                    const statusBadge = directoryProfileDialog.querySelector('[data-directory-profile-status]');
                    const subtitle = [profile.position, profile.department]
                        .filter((value) => value && value !== 'Not on file')
                        .join(' · ');

                    directoryProfileDialog.querySelector('[data-directory-profile-name]').textContent = name;
                    directoryProfileDialog.querySelector('[data-directory-profile-type]').textContent = `${profile.type || 'User'} profile`;
                    directoryProfileDialog.querySelector('[data-directory-profile-subtitle]').textContent = subtitle || 'Position and department not on file';
                    directoryProfileDialog.querySelector('[data-directory-profile-classification]').textContent = profile.classification || 'Not assigned';
                    statusBadge.textContent = profile.status || 'Status not on file';
                    statusBadge.classList.toggle('is-active', String(profile.status).toLowerCase() === 'active');
                    avatar.textContent = nameParts.slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase() || 'U';

                    directoryProfileHighlights.replaceChildren();
                    (profile.highlights || []).forEach((field) => {
                        const highlight = createProfileField(field);
                        highlight.className = 'directory-profile-highlight';
                        directoryProfileHighlights.append(highlight);
                    });

                    directoryProfileSections.replaceChildren();
                    (profile.sections || []).forEach((sectionData) => {
                        const section = document.createElement('section');
                        section.className = 'directory-profile-section';

                        const heading = document.createElement('h3');
                        heading.textContent = sectionData.title || 'Profile details';
                        section.append(heading);

                        const fields = document.createElement('dl');
                        fields.className = 'directory-profile-fields';
                        (sectionData.fields || []).forEach((field) => fields.append(createProfileField(field)));
                        section.append(fields);
                        directoryProfileSections.append(section);
                    });

                    directoryProfileTrigger = trigger;
                    directoryProfileDialog.showModal();
                });
            });

            directoryProfileDialog?.querySelector('[data-close-directory-profile]')?.addEventListener('click', () => {
                directoryProfileDialog.close();
            });
            directoryProfileDialog?.addEventListener('click', (event) => {
                if (event.target === directoryProfileDialog) directoryProfileDialog.close();
            });
            directoryProfileDialog?.addEventListener('close', () => {
                directoryProfileTrigger?.focus();
                directoryProfileTrigger = null;
            });

            userDeleteForms.forEach((form) => {
                form.addEventListener('submit', (event) => {
                    const name = form.dataset.userName || 'this user';
                    if (!window.confirm(`Are you sure you want to delete ${name}?`)) {
                        event.preventDefault();
                    }
                });
            });

            const filterDirectory = () => {
                const query = search.value.trim().toLowerCase();
                let visibleRows = 0;

                groups.forEach((group) => {
                    let groupRows = 0;
                    group.querySelectorAll('[data-directory-row]').forEach((row) => {
                        const matches = (!query || row.dataset.search.includes(query))
                            && (!department.value || row.dataset.department === department.value)
                            && (!role.value || row.dataset.role.split(',').includes(role.value))
                            && (!status.value || row.dataset.status === status.value);
                        row.hidden = !matches;
                        if (matches) groupRows++;
                    });
                    group.hidden = groupRows === 0;
                    visibleRows += groupRows;
                });

                empty.hidden = visibleRows !== 0;
            };

            [search, department, role, status].forEach((control) => control.addEventListener('input', filterDirectory));
            [department, role, status].forEach((control) => control.addEventListener('change', filterDirectory));

            const modal = document.getElementById('user-modal');
            const openModal = document.getElementById('open-user-modal');
            const form = document.getElementById('user-profile-form');
            const profileTypeInputs = [...document.querySelectorAll('input[name="profile_type"]')];
            const profileSections = [...document.querySelectorAll('[data-profile-section]')];
            const createOnlyFields = [...document.querySelectorAll('[data-create-only]')];
            const editOnlyFields = [...document.querySelectorAll('[data-edit-only]')];
            const editMethod = document.querySelector('[data-edit-method]');
            const modalTitle = document.querySelector('[data-modal-title]');
            const modalDescription = document.querySelector('[data-modal-description]');
            const submitLabel = document.querySelector('[data-submit-label]');
            const emailLabel = document.querySelector('[data-email-label]');
            const birthLabel = document.querySelector('[data-birth-label]');
            const firstName = document.getElementById('modal-first-name');
            const middleName = document.getElementById('modal-middle-name');
            const lastName = document.getElementById('modal-last-name');
            const fullName = document.querySelector('[data-full-name]');
            const birthDate = document.querySelector('[data-birth-date]');
            const ageOutput = document.querySelector('[data-age-output]');
            const createAction = form?.action || '';
            const oldInput = @json(old());
            const editUserIdOnLoad = @json(session('edit_user_id'));

            const selectedProfileType = () => profileTypeInputs.find((input) => input.checked)?.value || 'employee';
            const updateProfileType = () => {
                const profileType = selectedProfileType();
                profileSections.forEach((section) => {
                    const active = section.dataset.profileSection === profileType;
                    section.hidden = !active;
                    section.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !active;
                        field.required = active && field.dataset.required === profileType;
                    });
                });
                if (emailLabel) emailLabel.textContent = profileType === 'intern' ? 'Email address' : 'Office email address';
                if (birthLabel) birthLabel.textContent = profileType === 'intern' ? 'Birthday' : 'Birth date';
            };
            const updateFullName = () => {
                if (!(fullName instanceof HTMLInputElement)) return;
                fullName.value = [firstName?.value, middleName?.value, lastName?.value]
                    .map((part) => part?.trim() || '')
                    .filter(Boolean)
                    .join(' ');
            };
            const parseDate = (value) => {
                if (!value) return null;
                const [year, month, day] = value.split('-').map(Number);
                return new Date(year, month - 1, day);
            };
            const completeMonthsBetween = (start, end) => {
                let months = (end.getFullYear() - start.getFullYear()) * 12 + end.getMonth() - start.getMonth();
                if (end.getDate() < start.getDate()) months--;
                return Math.max(0, months);
            };
            const updateDateSummaries = () => {
                const birth = parseDate(birthDate?.value);
                if (birth && ageOutput) {
                    const today = new Date();
                    let age = today.getFullYear() - birth.getFullYear();
                    if (today.getMonth() < birth.getMonth()
                        || (today.getMonth() === birth.getMonth() && today.getDate() < birth.getDate())) age--;
                    ageOutput.textContent = age >= 0 ? String(age) : '—';
                } else if (ageOutput) {
                    ageOutput.textContent = '—';
                }

                const profileType = selectedProfileType();
                const startInput = document.querySelector(profileType === 'intern'
                    ? '[data-profile-section="intern"] [data-tenure-date]'
                    : '[data-profile-section="employee"] [data-tenure-date]');
                const endInput = document.querySelector(`[data-profile-section="${profileType}"] [data-tenure-end]`);
                const start = parseDate(startInput?.value);
                const end = endInput?.value
                    ? parseDate(endInput.value)
                    : new Date();
                const output = document.querySelector(`[data-profile-section="${profileType}"] [data-tenure-output]`);
                if (start && end && output) {
                    const months = completeMonthsBetween(start, end);
                    output.textContent = profileType === 'intern'
                        ? `${months} months`
                        : `${months} months (${(months / 12).toFixed(1)} years)`;
                } else if (output) {
                    output.textContent = '—';
                }

                const yearsOutput = document.querySelector('[data-years-output]');
                const employeeHireDate = parseDate(document.querySelector('[data-profile-section="employee"] [data-tenure-date]')?.value);
                const employeeEndDate = parseDate(document.querySelector('[data-profile-section="employee"] [data-tenure-end]')?.value);
                if (yearsOutput && employeeHireDate) {
                    yearsOutput.textContent = `${(completeMonthsBetween(employeeHireDate, employeeEndDate || new Date()) / 12).toFixed(1)} years`;
                } else if (yearsOutput) {
                    yearsOutput.textContent = '—';
                }
            };
            const closeModal = () => {
                if (!modal) return;
                modal.hidden = true;
                document.body.style.overflow = '';
                openModal?.focus();
            };
            const setFieldValue = (name, value) => {
                const field = form?.elements.namedItem(name);
                if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) {
                    field.value = value === null || value === undefined ? '' : String(value);
                }
            };
            const setEditMode = (editing) => {
                if (!form) return;
                form.action = editing ? form.action : createAction;
                if (editMethod) editMethod.disabled = !editing;
                profileTypeInputs.forEach((input) => { input.disabled = editing; });
                createOnlyFields.forEach((wrapper) => {
                    wrapper.hidden = editing;
                    wrapper.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = editing;
                        field.required = !editing;
                    });
                });
                editOnlyFields.forEach((wrapper) => {
                    wrapper.hidden = !editing;
                    wrapper.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !editing;
                        field.required = editing;
                    });
                });
                if (modalTitle) modalTitle.textContent = editing ? 'Edit user profile' : 'Add a new user';
                if (modalDescription) modalDescription.textContent = editing
                    ? 'Update this user’s account and HR profile details.'
                    : 'Create an employee profile and its sign-in account together.';
                if (submitLabel) submitLabel.textContent = editing ? 'Save changes' : 'Create user';
            };
            const populateEditForm = (button, previousInput = {}) => {
                if (!modal || !form) return;
                form.reset();
                form.action = button.dataset.updateUrl || createAction;
                setEditMode(true);
                const data = JSON.parse(button.dataset.user || '{}');
                const profileType = data.profile_type === 'intern' ? 'intern' : 'employee';
                profileTypeInputs.forEach((input) => { input.checked = input.value === profileType; });
                updateProfileType();
                Object.entries(data).forEach(([name, value]) => setFieldValue(name, value));
                Object.entries(previousInput).forEach(([name, value]) => {
                    if (!['_token', '_method', 'password', 'password_confirmation', 'profile_type'].includes(name)) {
                        setFieldValue(name, value);
                    }
                });
                modal.hidden = false;
                document.body.style.overflow = 'hidden';
                updateFullName();
                updateDateSummaries();
                modal.querySelector('[data-edit-only] select')?.focus();
            };
            profileTypeInputs.forEach((input) => input.addEventListener('change', () => {
                updateProfileType();
                updateDateSummaries();
            }));
            [firstName, middleName, lastName].forEach((input) => input?.addEventListener('input', updateFullName));
            [birthDate, ...document.querySelectorAll('[data-tenure-date], [data-tenure-end]')]
                .forEach((input) => input?.addEventListener('input', updateDateSummaries));
            [birthDate, ...document.querySelectorAll('[data-tenure-date], [data-tenure-end]')]
                .forEach((input) => input?.addEventListener('change', updateDateSummaries));
            updateProfileType();
            updateFullName();
            updateDateSummaries();
            if (modal && openModal) {
                setEditMode(false);
                updateProfileType();
                if (!modal.hidden) {
                    document.body.style.overflow = 'hidden';
                    modal.querySelector('input:not([type="hidden"])')?.focus();
                }
                openModal.addEventListener('click', () => {
                    form?.reset();
                    setEditMode(false);
                    modal.hidden = false;
                    document.body.style.overflow = 'hidden';
                    updateProfileType();
                    updateFullName();
                    updateDateSummaries();
                    modal.querySelector('input:not([type="hidden"])')?.focus();
                });
                document.querySelectorAll('[data-edit-user]').forEach((button) => {
                    button.addEventListener('click', () => populateEditForm(button));
                });
                if (editUserIdOnLoad) {
                    const button = document.querySelector(`[data-edit-user-id="${editUserIdOnLoad}"]`);
                    if (button) populateEditForm(button, oldInput);
                }
                modal.querySelectorAll('[data-close-user-modal]').forEach((control) => control.addEventListener('click', closeModal));
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && !modal.hidden) closeModal();
                });
                modal.querySelector('form')?.addEventListener('submit', (event) => {
                    if (!event.currentTarget.checkValidity()) return;
                    const submit = event.currentTarget.querySelector('button[type="submit"]');
                    submit.disabled = true;
                    submit.textContent = editMethod?.disabled ? 'Creating…' : 'Saving…';
                });
            }
        })();
    </script>
</x-admin-layout>
