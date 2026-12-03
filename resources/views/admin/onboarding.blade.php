<x-admin-layout title="Onboarding">
    <section class="sa-head"><h1>SUPER ADMIN</h1><strong>Onboarding</strong></section>
    @if (session('status'))<p class="mt-4 rounded bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="mt-4 rounded bg-red-50 p-3 text-sm text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <article class="sa-card mt-4">
        <h2 class="sa-section-title">Pending applications</h2>
        <p class="sa-muted">Confirm each applicant’s worker classification before approval.</p>
        @forelse ($pending as $request)
            <div class="mt-4 rounded-lg border p-4">
                <div class="flex justify-between"><strong>{{ $request->user->name }}</strong><span class="text-xs text-amber-600">Pending review</span></div>
                <p class="sa-muted">{{ $request->user->email }} · {{ $request->contact_number ?: 'No contact number' }}</p>
                <form class="mt-3 grid gap-2 md:grid-cols-4" method="POST" action="{{ route('admin.onboarding.approve', $request) }}" data-onboarding-form>
                    @csrf
                    <select class="rounded border p-2 text-sm" name="worker_classification" aria-label="Worker classification" required data-worker-classification>
                        @foreach (['Probationary', 'Regular', 'Consultant', 'Intern'] as $classification)
                            <option value="{{ $classification }}" @selected(old('worker_classification', 'Probationary') === $classification)>{{ $classification }}</option>
                        @endforeach
                    </select>
                    <input class="rounded border p-2 text-sm" name="employee_no" placeholder="Employee no." data-employee-no>
                    <input class="rounded border p-2 text-sm" name="intern_no" placeholder="Intern no." data-intern-no disabled>
                    <select class="rounded border p-2 text-sm" name="department_id"><option value="">Department</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->department_name }}</option>@endforeach</select>
                    <input class="rounded border p-2 text-sm" name="position" placeholder="Position / designation">
                    <input class="rounded border p-2 text-sm" type="date" name="hire_date" aria-label="Hire or internship start date">
                    <input class="rounded border p-2 text-sm" type="date" name="classification_effective_date" aria-label="Classification effective date" required>
                    <label class="text-xs md:col-span-4"><input type="checkbox" name="confirmed_identity" value="1" required> I verified the applicant identity and email.</label>
                    <button class="rounded bg-emerald-600 px-3 py-2 text-sm font-bold text-white md:col-span-4">Approve application</button>
                </form>
            </div>
        @empty
            <p class="mt-4 text-sm text-slate-500">No pending applications.</p>
        @endforelse
    </article>
    <script>
        document.querySelectorAll('[data-onboarding-form]').forEach((form) => {
            const classification = form.querySelector('[data-worker-classification]');
            const employeeNumber = form.querySelector('[data-employee-no]');
            const internNumber = form.querySelector('[data-intern-no]');
            const updateProfileFields = () => {
                const isIntern = classification.value === 'Intern';
                employeeNumber.disabled = isIntern;
                employeeNumber.required = !isIntern;
                internNumber.disabled = !isIntern;
                internNumber.required = isIntern;
                employeeNumber.value = isIntern ? '' : employeeNumber.value;
                internNumber.value = isIntern ? internNumber.value : '';
            };
            classification.addEventListener('change', updateProfileFields);
            updateProfileFields();
        });
    </script>
</x-admin-layout>
