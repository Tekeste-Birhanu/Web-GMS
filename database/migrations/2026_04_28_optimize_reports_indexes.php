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
        // Add indexes for reports page optimization
        Schema::table('service_requests', function (Blueprint $table) {
            $table->index(['created_at'], 'idx_service_requests_created_at');
            $table->index(['status', 'updated_at'], 'idx_service_requests_status_updated');
            $table->index(['status', 'closed_at'], 'idx_service_requests_status_closed');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['paid_at'], 'idx_invoices_paid_at');
            $table->index(['status', 'paid_at'], 'idx_invoices_status_paid_at');
            $table->index(['issued_at'], 'idx_invoices_issued_at');
        });

        Schema::table('service_request_feedback', function (Blueprint $table) {
            $table->index(['created_at'], 'idx_feedback_created_at');
            $table->index(['rating'], 'idx_feedback_rating');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['created_at'], 'idx_users_created_at');
        });

        Schema::table('service_request_histories', function (Blueprint $table) {
            $table->index(['created_at'], 'idx_histories_created_at');
            $table->index(['to_status', 'created_at'], 'idx_histories_status_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex('idx_service_requests_created_at');
            $table->dropIndex('idx_service_requests_status_updated');
            $table->dropIndex('idx_service_requests_status_closed');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('idx_invoices_paid_at');
            $table->dropIndex('idx_invoices_status_paid_at');
            $table->dropIndex('idx_invoices_issued_at');
        });

        Schema::table('service_request_feedback', function (Blueprint $table) {
            $table->dropIndex('idx_feedback_created_at');
            $table->dropIndex('idx_feedback_rating');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_created_at');
        });

        Schema::table('service_request_histories', function (Blueprint $table) {
            $table->dropIndex('idx_histories_created_at');
            $table->dropIndex('idx_histories_status_created');
        });
    }
};
