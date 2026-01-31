<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Unique within workflow
            $table->string('handler'); // Fully qualified class name
            $table->json('config')->nullable(); // Job-specific configuration
            $table->json('dependencies')->nullable(); // Array of job names this depends on
            $table->json('conditions')->nullable(); // Conditional execution rules
            $table->unsignedInteger('priority')->default(0);
            $table->unsignedInteger('timeout')->default(300); // seconds
            $table->unsignedInteger('max_retries')->default(3);
            $table->string('retry_strategy')->default('exponential'); // fixed, exponential, linear
            $table->unsignedInteger('retry_delay')->default(60); // base delay in seconds
            $table->timestamps();

            $table->unique(['workflow_id', 'name']);
            $table->index('handler');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_jobs');
    }
};
