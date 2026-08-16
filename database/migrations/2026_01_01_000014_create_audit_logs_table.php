<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('user_name')->nullable();
            $table->string('ip_address')->nullable();
            $table->foreignId('device_id')->nullable()->constrained('mikrotik_devices')->onDelete('set null');
            $table->string('action'); // CREATE_DEVICE, APPLY_CONFIG, RESTORE_BACKUP, ACK_ALERT
            $table->string('module'); // Devices, Configuration, Alerts, Users
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('result')->default('SUCCESS'); // SUCCESS, FAILED
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
