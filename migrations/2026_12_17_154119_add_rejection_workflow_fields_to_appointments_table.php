<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable();
            $table->foreignId('rejection_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_request_reason')->nullable();
            $table->timestamp('rejection_requested_at')->nullable();
            $table->string('rejection_request_status')->nullable();
            $table->index(
                ['status', 'rejection_request_status', 'rejection_requested_at'],
                'appointments_rejection_review_index',
            );
            $table->index(['status', 'reviewed_at'], 'appointments_rejected_archive_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_rejection_review_index');
            $table->dropIndex('appointments_rejected_archive_index');
            $table->dropForeign(['rejection_requested_by']);
            $table->dropColumn([
                'rejection_reason',
                'rejection_requested_by',
                'rejection_request_reason',
                'rejection_requested_at',
                'rejection_request_status',
            ]);
        });
    }
};
