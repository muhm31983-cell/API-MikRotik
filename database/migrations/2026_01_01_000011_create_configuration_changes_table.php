<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuration_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('template_name');
            $table->longText('config_before')->nullable();
            $table->longText('config_after')->nullable();
            $table->enum('status', ['PENDING', 'APPLIED', 'ROLLED_BACK', 'FAILED'])->default('PENDING');
            $table->foreignId('applied_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuration_changes');
    }
};
