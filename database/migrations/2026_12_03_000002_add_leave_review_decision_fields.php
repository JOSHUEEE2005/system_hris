<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('leave_request_submissions', 'reviewed_pay_type')) {
                $table->string('reviewed_pay_type', 20)->nullable();
            }

            if (! Schema::hasColumn('leave_request_submissions', 'reviewed_by')) {
                $table->integer('reviewed_by')->nullable();
                $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            if (Schema::hasColumn('leave_request_submissions', 'reviewed_by')) {
                $table->dropForeign(['reviewed_by']);
                $table->dropColumn('reviewed_by');
            }

            if (Schema::hasColumn('leave_request_submissions', 'reviewed_pay_type')) {
                $table->dropColumn('reviewed_pay_type');
            }
        });
    }
};
