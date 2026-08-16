<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('user_query')->nullable();

            // Normalized telemetry snapshot (JSON blob sent to Gemini)
            $table->json('telemetry_snapshot')->nullable();

            // Gemini raw response
            $table->json('gemini_response')->nullable();

            // Parsed analysis fields
            $table->string('status')->default('normal'); // normal, anomaly_detected, critical
            $table->string('severity')->nullable();       // low, medium, high, critical
            $table->text('problem')->nullable();
            $table->json('evidence')->nullable();
            $table->json('baseline_comparison')->nullable();
            $table->json('root_cause_hypothesis')->nullable();
            $table->float('confidence')->nullable();
            $table->string('risk')->nullable();
            $table->json('recommended_actions')->nullable();
            $table->json('verification_steps')->nullable();
            $table->boolean('requires_human_approval')->default(false);

            // Command execution fields (after human approval)
            $table->string('approval_status')->default('pending'); // pending, approved, rejected, not_required
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->json('executed_commands')->nullable();
            $table->json('execution_results')->nullable();
            $table->string('execution_status')->nullable(); // success, failed, partial
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->text('verification_result')->nullable();

            $table->string('gemini_error')->nullable(); // if Gemini call failed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_analyses');
    }
};
