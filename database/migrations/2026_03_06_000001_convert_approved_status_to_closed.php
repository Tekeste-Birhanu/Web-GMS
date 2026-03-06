<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('service_requests')
                ->where('status', 'approved')
                ->update([
                    'status' => 'closed',
                    'closed_at' => DB::raw('COALESCE(closed_at, updated_at)'),
                    'updated_at' => now(),
                ]);

            DB::table('service_request_histories')
                ->where('to_status', 'approved')
                ->update(['to_status' => 'closed']);

            DB::table('service_request_histories')
                ->where('from_status', 'approved')
                ->update(['from_status' => 'closed']);
        });
    }

    public function down(): void
    {
        // Intentionally left blank: this data migration is not safely reversible.
    }
};
