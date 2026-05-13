<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'password_set_at')) {
            return;
        }

        DB::table('users')
            ->whereNull('password_set_at')
            ->where('role', 'customer')
            ->whereNull('auth_provider')
            ->whereNotNull('password')
            ->update([
                'password_set_at' => DB::raw('created_at'),
            ]);
    }

    public function down(): void
    {
        // no-op
    }
};
