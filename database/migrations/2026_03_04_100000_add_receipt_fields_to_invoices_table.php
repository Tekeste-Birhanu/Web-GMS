<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('receipt_number', 30)->nullable()->unique()->after('payment_reference');
            $table->timestamp('receipt_issued_at')->nullable()->after('receipt_number');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique(['receipt_number']);
            $table->dropColumn(['receipt_number', 'receipt_issued_at']);
        });
    }
};
