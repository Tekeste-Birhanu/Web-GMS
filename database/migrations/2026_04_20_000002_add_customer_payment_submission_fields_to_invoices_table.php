<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('customer_payment_method', 40)->nullable()->after('payment_method');
            $table->string('customer_payment_reference', 120)->nullable()->after('customer_payment_method');
            $table->string('customer_payment_proof_path')->nullable()->after('customer_payment_reference');
            $table->timestamp('customer_payment_submitted_at')->nullable()->after('customer_payment_proof_path');
            $table->string('customer_payment_status', 20)->nullable()->after('customer_payment_submitted_at');
            $table->foreignId('customer_payment_reviewed_by')->nullable()->after('customer_payment_status')->constrained('users')->nullOnDelete();
            $table->timestamp('customer_payment_reviewed_at')->nullable()->after('customer_payment_reviewed_by');
            $table->text('customer_payment_rejection_reason')->nullable()->after('customer_payment_reviewed_at');

            $table->index('customer_payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['customer_payment_reviewed_by']);
            $table->dropIndex(['customer_payment_status']);
            $table->dropColumn([
                'customer_payment_method',
                'customer_payment_reference',
                'customer_payment_proof_path',
                'customer_payment_submitted_at',
                'customer_payment_status',
                'customer_payment_reviewed_by',
                'customer_payment_reviewed_at',
                'customer_payment_rejection_reason',
            ]);
        });
    }
};
