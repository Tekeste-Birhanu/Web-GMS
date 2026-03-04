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
        if (! Schema::hasTable('service_requests') || Schema::hasColumn('service_requests', 'vehicle_id')) {
            return;
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('created_by')->constrained('vehicles')->nullOnDelete();
            $table->index('vehicle_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('service_requests') || ! Schema::hasColumn('service_requests', 'vehicle_id')) {
            return;
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropIndex('service_requests_vehicle_id_index');
            $table->dropColumn('vehicle_id');
        });
    }
};
