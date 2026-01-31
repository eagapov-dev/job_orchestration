<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Distributed locks for preventing race conditions
        Schema::create('workflow_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner'); // UUID of the process holding the lock
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('expires_at');
        });

        // Event sourcing log for audit trail
        Schema::create('workflow_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workflow_run_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('job_execution_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type'); // job.started, job.completed, job.failed, workflow.started, etc.
            $table->json('payload');
            $table->json('metadata')->nullable(); // Additional context
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['workflow_run_id', 'occurred_at']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_events');
        Schema::dropIfExists('workflow_locks');
    }
};
