<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_executions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workflow_run_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('workflow_job_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending'); // pending, queued, running, completed, failed, skipped
            $table->unsignedInteger('attempt')->default(1);
            $table->json('input')->nullable(); // Input data for this execution
            $table->json('output')->nullable(); // Output data from this execution
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->json('error_trace')->nullable();
            $table->string('worker_id')->nullable(); // For distributed tracking
            $table->timestamps();

            $table->index(['workflow_run_id', 'status']);
            $table->index(['workflow_job_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_executions');
    }
};
