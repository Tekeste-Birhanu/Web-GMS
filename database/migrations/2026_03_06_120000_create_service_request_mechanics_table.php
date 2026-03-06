<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_request_mechanics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_lead')->default(false);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            $table->unique(['service_request_id', 'user_id']);
            $table->index(['user_id', 'is_lead']);
        });

        $now = now();

        $existingAssignments = DB::table('service_requests')
            ->whereNotNull('assigned_mechanic_id')
            ->select(['id', 'assigned_mechanic_id', 'created_by', 'assigned_at'])
            ->get();

        if ($existingAssignments->isNotEmpty()) {
            DB::table('service_request_mechanics')->insert(
                $existingAssignments->map(static fn ($assignment): array => [
                    'service_request_id' => $assignment->id,
                    'user_id' => $assignment->assigned_mechanic_id,
                    'assigned_by' => $assignment->created_by,
                    'is_lead' => true,
                    'assigned_at' => $assignment->assigned_at ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_mechanics');
    }
};
