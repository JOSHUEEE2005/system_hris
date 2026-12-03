<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('worker_classification', 30)->nullable();
            $table->date('classification_effective_date')->nullable();
        });

        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            $table->string('worker_classification', 30)->nullable()->after('employment_status');
            $table->date('classification_effective_date')->nullable()->after('worker_classification');
            $table->string('day_portion', 10)->default('full')->after('number_of_days');
            $table->json('day_allocations')->nullable()->after('day_portion');
        });

        Schema::create('company_holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 150);
            $table->integer('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        foreach (DB::table('interns')->whereNotNull('user_id')->get(['user_id', 'internship_start_date']) as $intern) {
            $userCreatedAt = DB::table('users')->where('id', $intern->user_id)->value('created_at');
            DB::table('users')->where('id', $intern->user_id)->whereNull('worker_classification')->update([
                'worker_classification' => 'Intern',
                'classification_effective_date' => $intern->internship_start_date
                    ?? ($userCreatedAt ? substr($userCreatedAt, 0, 10) : now()->toDateString()),
            ]);
        }

        foreach (DB::table('users')
            ->join('employees', 'employees.id', '=', 'users.employee_id')
            ->whereNull('users.worker_classification')
            ->get([
                'users.id',
                'employees.employment_status',
                'employees.employment_type',
                'employees.hire_date',
                'employees.regularized_date',
            ]) as $employee) {
            $classification = $employee->employment_type === 'Internship'
                ? 'Intern'
                : (in_array($employee->employment_status, ['Probationary', 'Regular', 'Consultant'], true)
                    ? $employee->employment_status
                    : null);

            if ($classification !== null) {
                DB::table('users')->where('id', $employee->id)->update([
                    'worker_classification' => $classification,
                    'classification_effective_date' => $classification === 'Regular'
                        ? ($employee->regularized_date ?? $employee->hire_date)
                        : $employee->hire_date,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_holidays');

        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            $table->dropColumn([
                'worker_classification',
                'classification_effective_date',
                'day_portion',
                'day_allocations',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['worker_classification', 'classification_effective_date']);
        });
    }
};
