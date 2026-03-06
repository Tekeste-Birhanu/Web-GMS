<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Legacy note:
        // This migration originally converted "approved" to "closed" during a short-lived workflow.
        // The current workflow keeps "approved" as a pre-pickup state and closes only after payment/pickup.
        // We intentionally keep this migration as a no-op for fresh installs.
    }

    public function down(): void
    {
        // No-op.
    }
};
