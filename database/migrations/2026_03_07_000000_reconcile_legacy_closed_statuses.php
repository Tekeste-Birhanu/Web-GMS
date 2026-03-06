<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $requestIds = DB::table('service_requests as sr')
                ->leftJoin('invoices as i', 'i.service_request_id', '=', 'sr.id')
                ->where('sr.status', 'closed')
                ->where(function ($query): void {
                    $query->whereNull('i.id')
                        ->orWhere('i.status', '!=', 'paid');
                })
                ->pluck('sr.id');

            if ($requestIds->isEmpty()) {
                return;
            }

            DB::table('service_requests')
                ->whereIn('id', $requestIds->all())
                ->update([
                    'status' => 'approved',
                    'closed_at' => null,
                    'updated_at' => now(),
                ]);

            DB::table('service_request_histories')
                ->whereIn('service_request_id', $requestIds->all())
                ->where('to_status', 'closed')
                ->update(['to_status' => 'approved']);

            DB::table('service_request_histories')
                ->whereIn('service_request_id', $requestIds->all())
                ->where('from_status', 'closed')
                ->update(['from_status' => 'approved']);
        });
    }

    public function down(): void
    {
        // Intentionally not reversible.
    }
};
