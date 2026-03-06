<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('part_requests', function (Blueprint $table): void {
            $table->foreignId('received_by')->nullable()->after('handled_by')->constrained('users')->nullOnDelete();
            $table->text('receipt_note')->nullable()->after('decision_note');
            $table->timestamp('received_at')->nullable()->after('handled_at');
        });
    }

    public function down(): void
    {
        Schema::table('part_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn(['receipt_note', 'received_at']);
        });
    }
};
