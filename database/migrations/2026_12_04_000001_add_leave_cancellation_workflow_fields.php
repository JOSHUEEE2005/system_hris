<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('leave_request_submissions', 'cancellation_status')) {
                $table->string('cancellation_status', 20)->nullable();
            }

            if (! Schema::hasColumn('leave_request_submissions', 'cancellation_requested_at')) {
                $table->timestamp('cancellation_requested_at')->nullable();
            }

            if (! Schema::hasColumn('leave_request_submissions', 'cancellation_reviewed_at')) {
                $table->timestamp('cancellation_reviewed_at')->nullable();
            }

            if (! Schema::hasColumn('leave_request_submissions', 'cancellation_reviewed_by')) {
                $table->integer('cancellation_reviewed_by')->nullable();
                $table->foreign('cancellation_reviewed_by')->references('id')->on('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('leave_request_submissions', 'cancellation_remarks')) {
                $table->text('cancellation_remarks')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            if (Schema::hasColumn('leave_request_submissions', 'cancellation_reviewed_by')) {
                $table->dropForeign(['cancellation_reviewed_by']);
                $table->dropColumn('cancellation_reviewed_by');
            }

            $columns = [
                'cancellation_status',
                'cancellation_requested_at',
                'cancellation_reviewed_at',
                'cancellation_remarks',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('leave_request_submissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
