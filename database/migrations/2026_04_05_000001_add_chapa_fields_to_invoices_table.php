<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('chapa_tx_ref', 120)->nullable()->unique()->after('payment_reference');
            $table->string('chapa_reference', 120)->nullable()->after('chapa_tx_ref');
            $table->timestamp('chapa_paid_verified_at')->nullable()->after('chapa_reference');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique(['chapa_tx_ref']);
            $table->dropColumn([
                'chapa_tx_ref',
                'chapa_reference',
                'chapa_paid_verified_at',
            ]);
        });
    }
};
