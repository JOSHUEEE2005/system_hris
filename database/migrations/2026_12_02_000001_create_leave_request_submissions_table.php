<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('leave_request_submissions')) {
            Schema::create('leave_request_submissions', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->string('profile_type', 20);
                $table->string('employee_number', 30)->nullable();
                $table->string('employee_name', 255);
                $table->string('designation', 150)->nullable();
                $table->string('department', 100)->nullable();
                $table->string('employment_status', 50)->nullable();
                $table->string('leave_type', 30);
                $table->string('pay_type', 20);
                $table->date('date_filed');
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('number_of_days', 6, 2);
                $table->date('return_date');
                $table->text('reason');
                $table->string('urgent_contact_mobile', 30)->nullable();
                $table->string('urgent_contact_email', 150)->nullable();
                $table->string('signature_name', 255);
                $table->boolean('signature_confirmed')->default(false);
                $table->string('status', 30)->default('Submitted');
                $table->text('review_remarks')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'date_filed']);
                $table->index(['user_id', 'date_filed']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_request_submissions');
    }
};
