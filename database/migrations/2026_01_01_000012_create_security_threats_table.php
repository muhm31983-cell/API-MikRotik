<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_threats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('mikrotik_devices')->onDelete('cascade');
            $table->string('threat_type'); // Failed Login, Brute Force, Port Scan, Connection Spike
            $table->enum('severity', ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])->default('MEDIUM');
            $table->string('source_ip')->nullable();
            $table->text('description');
            $table->json('indicators')->nullable();
            $table->enum('status', ['UNREVIEWED', 'CONFIRMED', 'MITIGATED', 'FALSE_POSITIVE'])->default('UNREVIEWED');
            $table->string('action_taken')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_threats');
    }
};
