<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('leave_request_submissions', 'review_balance_snapshot')) {
                $table->json('review_balance_snapshot')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_request_submissions', function (Blueprint $table): void {
            if (Schema::hasColumn('leave_request_submissions', 'review_balance_snapshot')) {
                $table->dropColumn('review_balance_snapshot');
            }
        });
    }
};
