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
        if (! Schema::hasTable('service_requests') || ! Schema::hasColumn('service_requests', 'priority')) {
            return;
        }

        try {
            Schema::table('service_requests', function (Blueprint $table) {
                $table->dropIndex('service_requests_status_priority_index');
            });
        } catch (Throwable $exception) {
            // Index might not exist in all environments.
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('priority');
        });

        try {
            Schema::table('service_requests', function (Blueprint $table) {
                $table->index('status');
            });
        } catch (Throwable $exception) {
            // Index may already exist.
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('service_requests') || Schema::hasColumn('service_requests', 'priority')) {
            return;
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('priority', 20)->default('medium')->after('status');
        });

        try {
            Schema::table('service_requests', function (Blueprint $table) {
                $table->dropIndex('service_requests_status_index');
            });
        } catch (Throwable $exception) {
            // Index may not exist in all environments.
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->index(['status', 'priority']);
        });
    }
};
