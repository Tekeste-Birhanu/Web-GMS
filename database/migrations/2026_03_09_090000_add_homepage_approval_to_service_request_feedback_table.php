<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_request_feedback', function (Blueprint $table): void {
            $table->boolean('is_homepage_approved')->default(false)->after('submitted_at');
            $table->timestamp('homepage_approved_at')->nullable()->after('is_homepage_approved');
            $table->foreignId('homepage_approved_by')->nullable()->after('homepage_approved_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_request_feedback', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('homepage_approved_by');
            $table->dropColumn(['homepage_approved_at', 'is_homepage_approved']);
        });
    }
};

